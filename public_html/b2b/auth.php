<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config.php';

function getDB()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
    return $pdo;
}

function login($email, $password)
{
    require_once __DIR__ . '/rate_limit.php';

    $email = trim((string) $email);
    if ($email === '' || $password === '') {
        return false;
    }

    // T4: Rate limit check
    $limCheck = rateLimitCheck($email);
    if (!$limCheck['allowed']) {
        return 'locked_out';
    }

    $db = getDB();
    $authenticated = false;
    $agentId = null;
    $agentName = '';
    $agencyName = '';

    // T4: Timing equalization baseline
    $startTime = microtime(true);

    // Primary schema used in existing production flow.
    try {
        $stmt = $db->prepare('SELECT id, company_name, contact_person, email, password_hash, status FROM b2b_agents WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $agent = $stmt->fetch();
        if ($agent && password_verify($password, $agent['password_hash']) && ($agent['status'] ?? '') === 'active') {
            $authenticated = true;
            $agentId = (int) $agent['id'];
            $agentName = $agent['contact_person'] ?: $agent['company_name'];
            $agencyName = $agent['company_name'];
        }
    } catch (PDOException $e) {
        // Fall through to legacy schema below.
    }

    // Legacy/alternate schema fallback.
    if (!$authenticated) {
        try {
            $stmt = $db->prepare('SELECT * FROM agents WHERE email = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$email]);
            $agent = $stmt->fetch();
            if ($agent && password_verify($password, $agent['password_hash'])) {
                $authenticated = true;
                $agentId = (int) $agent['id'];
                $agentName = $agent['contact_name'] ?? ($agent['agency_name'] ?? '');
                $agencyName = $agent['agency_name'] ?? '';
            }
        } catch (PDOException $e) {
            // Fall through
        }
    }

    // T4: Equalize processing time for unknown/non-matching accounts
    $elapsed = (microtime(true) - $startTime) * 1000000;
    $targetDelay = 200000; // 200ms target delay
    if ($elapsed < $targetDelay) {
        usleep(random_int((int)($targetDelay - $elapsed), (int)($targetDelay - $elapsed + 100000)));
    }

    if ($authenticated) {
        // T2: Regenerate session ID to prevent fixation
        session_regenerate_id(true);

        $_SESSION['agent_id'] = $agentId;
        $_SESSION['b2b_agent_id'] = $agentId;
        $_SESSION['agent_name'] = $agentName;
        $_SESSION['agency_name'] = $agencyName;
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();

        rateLimitRecord($email, true);
        auditLog('login_success', 'agent', $agentId);

        return true;
    } else {
        rateLimitRecord($email, false);
        auditLog('login_failed', 'agent', 0, ['email' => $email]);
        return false;
    }
}

function logout()
{
    session_destroy();
    header('Location: ../login.php');
    exit;
}

function requireLogin()
{
    if (empty($_SESSION['agent_id'])) {
        header('Location: ../login.php');
        exit;
    }

    // T5: Idle session timeout (30 minutes) & absolute timeout (8 hours)
    $now = time();
    $idleTimeout = 1800; // 30 minutes in seconds
    $absoluteTimeout = 28800; // 8 hours in seconds

    if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity'] > $idleTimeout)) {
        session_destroy();
        header('Location: ../login.php?expired=1');
        exit;
    }

    if (isset($_SESSION['login_at']) && ($now - $_SESSION['login_at'] > $absoluteTimeout)) {
        session_destroy();
        header('Location: ../login.php?expired=absolute');
        exit;
    }

    $_SESSION['last_activity'] = $now;
}

function requireAdmin()
{
    requireLogin();
    $agent = getAgent();
    $adminEmails = array_map('trim', explode(',', getenv('AVB2B_ADMIN_EMAILS') ?: ''));

    // Fetch email of current logged-in agent to verify admin rights
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT email FROM b2b_agents WHERE id = ?');
        $stmt->execute([$agent['id']]);
        $email = $stmt->fetchColumn();
    } catch (\PDOException $e) {
        $email = '';
    }

    if (!$email || !in_array($email, $adminEmails, true)) {
        error_log('Access denied to admin endpoint for agent ID: ' . $agent['id'] . ' (email: ' . $email . ')');
        http_response_code(403);
        echo '<!DOCTYPE html><html><body><h1>403 Forbidden</h1><p>Access restricted to administrators.</p></body></html>';
        exit;
    }
}

function getAgent()
{
    return [
        'id' => $_SESSION['agent_id'] ?? null,
        'name' => $_SESSION['agent_name'] ?? '',
        'agency' => $_SESSION['agency_name'] ?? ''
    ];
}

function getAgentStats($agentId)
{
    $db = getDB();
    $stats = ['total' => 0, 'processing' => 0, 'approved' => 0, 'rejected' => 0];
    $stmt = $db->prepare('SELECT visa_status, COUNT(*) as cnt FROM visa_orders WHERE agent_id = ? GROUP BY visa_status');
    $stmt->execute([$agentId]);
    while ($row = $stmt->fetch()) {
        $stats['total'] += $row['cnt'];
        if ($row['visa_status'] === 'initiated' || $row['visa_status'] === 'in_review') {
            $stats['processing'] += $row['cnt'];
        } elseif ($row['visa_status'] === 'approved') {
            $stats['approved'] = $row['cnt'];
        } elseif ($row['visa_status'] === 'rejected') {
            $stats['rejected'] = $row['cnt'];
        }
    }
    return $stats;
}

function getRecentOrders($agentId, $limit = 10)
{
    $db = getDB();
    $limit = intval($limit);
    $stmt = $db->prepare("
        SELECT vo.*, c.country_name,
               (SELECT COALESCE(
                       (SELECT CONCAT(aa_fn.answer_text, ' ', aa_ln.answer_text)
                        FROM applicants ap
                        JOIN applicant_answers aa_fn ON aa_fn.applicant_id = ap.id AND aa_fn.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'first_name' LIMIT 1)
                        JOIN applicant_answers aa_ln ON aa_ln.applicant_id = ap.id AND aa_ln.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'last_name' LIMIT 1)
                        WHERE ap.order_id = vo.id
                        LIMIT 1),
                       (SELECT aa.answer_text
                        FROM applicants ap
                        JOIN applicant_answers aa ON aa.applicant_id = ap.id AND aa.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key IN ('full_name', 'name') LIMIT 1)
                        WHERE ap.order_id = vo.id
                        LIMIT 1)
                )) as customer_name,
               (SELECT COUNT(*) FROM applicants WHERE order_id = vo.id) as applicant_count
        FROM visa_orders vo
        JOIN countries c ON c.id = vo.country_id
        WHERE vo.agent_id = ?
        ORDER BY vo.created_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$agentId]);
    return $stmt->fetchAll();
}

function getAllOrders($agentId, $filters = [])
{
    $db = getDB();
    $where = ['vo.agent_id = ?'];
    $params = [$agentId];

    if (!empty($filters['country'])) {
        $where[] = 'vo.country_id = ?';
        $params[] = $filters['country'];
    }
    if (!empty($filters['status'])) {
        $where[] = 'vo.visa_status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['search'])) {
        $where[] = '(vo.id LIKE ? OR vo.email LIKE ?)';
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }

    $page = max(1, intval($filters['page'] ?? 1));
    $perPage = 20;
    $offset = ($page - 1) * $perPage;

    $whereStr = implode(' AND ', $where);

    // Count
    $countStmt = $db->prepare("SELECT COUNT(*) FROM visa_orders vo WHERE $whereStr");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();

    // Data
    $stmt = $db->prepare("
        SELECT vo.*, c.country_name,
               (SELECT COALESCE(
                       (SELECT CONCAT(aa_fn.answer_text, ' ', aa_ln.answer_text)
                        FROM applicants ap
                        JOIN applicant_answers aa_fn ON aa_fn.applicant_id = ap.id AND aa_fn.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'first_name' LIMIT 1)
                        JOIN applicant_answers aa_ln ON aa_ln.applicant_id = ap.id AND aa_ln.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'last_name' LIMIT 1)
                        WHERE ap.order_id = vo.id
                        LIMIT 1),
                       (SELECT aa.answer_text
                        FROM applicants ap
                        JOIN applicant_answers aa ON aa.applicant_id = ap.id AND aa.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key IN ('full_name', 'name') LIMIT 1)
                        WHERE ap.order_id = vo.id
                        LIMIT 1)
                )) as customer_name,
               (SELECT COUNT(*) FROM applicants WHERE order_id = vo.id) as applicant_count
        FROM visa_orders vo
        JOIN countries c ON c.id = vo.country_id
        WHERE $whereStr
        ORDER BY vo.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);

    return [
        'orders' => $stmt->fetchAll(),
        'total' => $total,
        'page' => $page,
        'pages' => ceil($total / $perPage)
    ];
}

function getOrderDetail($orderId, $agentId)
{
    $db = getDB();
    $stmt = $db->prepare('
        SELECT vo.*, c.country_name
        FROM visa_orders vo
        JOIN countries c ON c.id = vo.country_id
        WHERE vo.id = ? AND vo.agent_id = ?
    ');
    $stmt->execute([$orderId, $agentId]);
    $order = $stmt->fetch();
    if (!$order)
        return null;

    // Applicants
    $appStmt = $db->prepare('SELECT * FROM applicants WHERE order_id = ?');
    $appStmt->execute([$orderId]);
    $order['applicants'] = $appStmt->fetchAll();

    // Answers per applicant
    foreach ($order['applicants'] as &$app) {
        $ansStmt = $db->prepare('
            SELECT aa.*, cq.label, cq.field_key, cq.field_type
            FROM applicant_answers aa
            JOIN country_questions cq ON cq.id = aa.question_id
            WHERE aa.applicant_id = ?
            ORDER BY cq.sort_order
        ');
        $ansStmt->execute([$app['id']]);
        $app['answers'] = $ansStmt->fetchAll();

        $fileStmt = $db->prepare('SELECT * FROM applicant_files WHERE applicant_id = ?');
        $fileStmt->execute([$app['id']]);
        $app['files'] = $fileStmt->fetchAll();
    }

    // Payment
    $payStmt = $db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY created_at DESC LIMIT 1');
    $payStmt->execute([$orderId]);
    $order['payment'] = $payStmt->fetch();

    return $order;
}

function getCountries()
{
    $db = getDB();
    return $db->query('SELECT * FROM countries WHERE is_active = 1 ORDER BY country_name')->fetchAll();
}

function statusBadge($status)
{
    $statusClass = 'status-' . str_replace('_', '-', strtolower($status));
    $statusText = ucfirst(str_replace('_', ' ', $status));
    return '<span class="status-badge-pill ' . $statusClass . '"><span class="status-badge-dot"></span>' . $statusText . '</span>';
}

