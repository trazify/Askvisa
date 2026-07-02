<?php
/**
 * CPS Admin — Customer Overview Dashboard
 * public_html/cps-admin/dashboard.php
 *
 * Standalone admin panel on dedicated subdomain.
 * No dependency on b2b/crm — uses its own auth, DB helpers, and styles.
 */
require_once __DIR__ . '/auth.php';
cpsRequireLogin();

$db    = cpsGetDB();
$admin = cpsGetAdmin();
$csrf  = generate_csrf_token();

/* ─── AJAX: Order detail ──────────────────────────────────────── */
if (isset($_GET['ajax']) && $_GET['ajax'] === 'order_detail' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    try {
        $stmt = $db->prepare("
            SELECT vo.*, c.country_name,
                   ba.company_name AS agent_company,
                   ba.contact_person AS agent_contact
            FROM visa_orders vo
            JOIN countries c ON c.id = vo.country_id
            LEFT JOIN b2b_agents ba ON ba.id = vo.agent_id
            WHERE vo.id = ?
        ");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) { echo json_encode(['success' => false, 'message' => 'Not found']); exit; }

        $appStmt = $db->prepare("SELECT * FROM applicants WHERE order_id = ? ORDER BY applicant_no");
        $appStmt->execute([$id]);
        $applicants = $appStmt->fetchAll();

        foreach ($applicants as &$app) {
            $ansStmt = $db->prepare("
                SELECT aa.answer_text, aa.answer_type, cq.label, cq.field_key, cq.field_type
                FROM applicant_answers aa
                JOIN country_questions cq ON cq.id = aa.question_id
                WHERE aa.applicant_id = ?
                ORDER BY cq.sort_order
            ");
            $ansStmt->execute([$app['id']]);
            $app['answers'] = $ansStmt->fetchAll();

            $fileStmt = $db->prepare("
                SELECT af.id, af.file_path, af.file_type,
                       COALESCE(cq.label,
                           CASE af.file_type
                               WHEN 'passport_front' THEN 'Passport Front Page'
                               WHEN 'passport_back'  THEN 'Passport Back Page'
                               ELSE 'Document'
                           END
                       ) AS label,
                       COALESCE(cq.field_key, af.file_type, 'document') AS field_key
                FROM applicant_files af
                LEFT JOIN country_questions cq ON cq.id = af.question_id
                WHERE af.applicant_id = ?
            ");
            $fileStmt->execute([$app['id']]);
            $app['files'] = $fileStmt->fetchAll();

            $seenPaths = [];
            foreach ($app['files'] as $existingFile) {
                $existingPath = (string) ($existingFile['file_path'] ?? '');
                if ($existingPath !== '') {
                    $seenPaths[$existingPath] = true;
                }
            }

            foreach ($app['answers'] as $answer) {
                $answerText = (string) ($answer['answer_text'] ?? '');
                $fieldType = (string) ($answer['field_type'] ?? '');
                $looksLikeFile = $fieldType === 'file'
                    || str_contains($answerText, 'fetch_file.php')
                    || preg_match('/\.(jpe?g|png|webp|gif|pdf)(\?.*)?$/i', $answerText);

                if (!$looksLikeFile || $answerText === '' || isset($seenPaths[$answerText])) {
                    continue;
                }

                $app['files'][] = [
                    'id' => null,
                    'file_path' => $answerText,
                    'file_type' => $fieldType === 'file' ? '' : $fieldType,
                    'label' => $answer['label'] ?? '',
                    'field_key' => $answer['field_key'] ?? '',
                ];
                $seenPaths[$answerText] = true;
            }
        }
        unset($app);

        $payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY created_at DESC LIMIT 1");
        $payStmt->execute([$id]);
        $payment = $payStmt->fetch();

        echo json_encode(['success' => true, 'order' => $order, 'applicants' => $applicants, 'payment' => $payment ?: null]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ─── AJAX: Update visa_status ───────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    header('Content-Type: application/json');
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF invalid']); exit;
    }
    $id      = intval($_POST['order_id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $allowed = ['initiated', 'in_review', 'approved', 'rejected', 'submitted'];
    if (!$id || !in_array($status, $allowed, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid params']); exit;
    }
    try {
        $db->prepare("UPDATE visa_orders SET visa_status = ? WHERE id = ?")->execute([$status, $id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ─── AJAX: Change Password ───────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    header('Content-Type: application/json');
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF invalid']); exit;
    }
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    
    if (strlen($newPass) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']); exit;
    }
    if ($newPass !== $confirmPass) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match.']); exit;
    }
    
    try {
        // Fetch current admin password hash
        $stmt = $db->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$admin['id']]);
        $row = $stmt->fetch();
        
        if (!$row || !password_verify($currentPass, $row['password'])) {
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']); exit;
        }
        
        // Hash and update
        $newHash = password_hash($newPass, PASSWORD_BCRYPT);
        $db->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$newHash, $admin['id']]);
        echo json_encode(['success' => true, 'message' => 'Password changed successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

/* ─── Filters ─────────────────────────────────────────────────── */
$source  = $_GET['source']  ?? '';
$status  = $_GET['status']  ?? '';
$country = $_GET['country'] ?? '';
$search  = trim($_GET['search'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 25;

$where  = ['1=1'];
$params = [];
if ($source === 'chatbot') { $where[] = 'vo.agent_id IS NULL'; }
elseif ($source === 'form') { $where[] = 'vo.agent_id IS NOT NULL'; }
if ($status)  { $where[] = 'vo.visa_status = ?'; $params[] = $status; }
if ($country) { $where[] = 'vo.country_id = ?';  $params[] = $country; }
if ($search)  {
    $where[]  = '(vo.id LIKE ? OR vo.email LIKE ? OR vo.phone LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereStr = implode(' AND ', $where);
$offset   = ($page - 1) * $perPage;

/* ─── Stats ────────────────────────────────────────────────────── */
try {
    $s = $db->query("
        SELECT COUNT(*) AS total,
               SUM(CASE WHEN agent_id IS NULL THEN 1 ELSE 0 END) AS chatbot_count,
               SUM(CASE WHEN agent_id IS NOT NULL THEN 1 ELSE 0 END) AS form_count,
               SUM(CASE WHEN visa_status IN ('initiated','in_review') THEN 1 ELSE 0 END) AS processing,
               SUM(CASE WHEN visa_status = 'approved' THEN 1 ELSE 0 END) AS approved,
               SUM(CASE WHEN visa_status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
               COALESCE(SUM(CASE WHEN payment_status='paid' THEN total_amount ELSE 0 END),0) AS total_revenue
        FROM visa_orders
    ")->fetch();
} catch (Exception $e) {
    $s = ['total'=>0,'chatbot_count'=>0,'form_count'=>0,'processing'=>0,'approved'=>0,'rejected'=>0,'total_revenue'=>0];
}

/* ─── Paginated orders ─────────────────────────────────────────── */
try {
    $cStmt = $db->prepare("SELECT COUNT(*) FROM visa_orders vo WHERE $whereStr");
    $cStmt->execute($params);
    $total = $cStmt->fetchColumn();

    $dStmt = $db->prepare("
        SELECT vo.id, vo.email, vo.phone, vo.visa_status, vo.payment_status,
               vo.total_amount, vo.currency, vo.created_at, vo.agent_id, vo.visa_type,
               c.country_name,
               ba.company_name AS agent_company,
               (SELECT COALESCE(
                       (SELECT CONCAT(aa_fn.answer_text, ' ', aa_ln.answer_text)
                        FROM applicants ap
                        JOIN applicant_answers aa_fn ON aa_fn.applicant_id = ap.id
                          AND aa_fn.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'first_name' LIMIT 1)
                        JOIN applicant_answers aa_ln ON aa_ln.applicant_id = ap.id
                          AND aa_ln.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key = 'last_name' LIMIT 1)
                        WHERE ap.order_id = vo.id LIMIT 1),
                       (SELECT aa.answer_text
                        FROM applicants ap
                        JOIN applicant_answers aa ON aa.applicant_id = ap.id
                          AND aa.question_id = (SELECT id FROM country_questions WHERE country_id = vo.country_id AND field_key IN ('full_name', 'name') LIMIT 1)
                        WHERE ap.order_id = vo.id LIMIT 1)
                )) AS customer_name,
               (SELECT COUNT(*) FROM applicants WHERE order_id = vo.id) AS applicant_count
        FROM visa_orders vo
        JOIN countries c ON c.id = vo.country_id
        LEFT JOIN b2b_agents ba ON ba.id = vo.agent_id
        WHERE $whereStr
        ORDER BY vo.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $dStmt->execute($params);
    $orders = $dStmt->fetchAll();
} catch (Exception $e) {
    $orders = []; $total = 0;
}

$pages = max(1, ceil($total / $perPage));

try {
    $countries = $db->query("SELECT id, country_name FROM countries WHERE is_active = 1 ORDER BY country_name")->fetchAll();
} catch (Exception $e) {
    $countries = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CPS Admin — Customer Overview</title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- ═══ SIDEBAR ═══ -->
<div class="layout">
  <aside class="sidebar">
    <div class="sb-brand">
      <div class="sb-logo-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
      </div>
      <div>
        <div class="sb-name">CPS Admin</div>
        <div class="sb-tagline">AskVisa Operations</div>
      </div>
    </div>

    <nav class="sb-nav">
      <div class="sb-section-label">Dashboard</div>
      <a href="dashboard.php" class="sb-link active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        All Customers
      </a>
      <a href="dashboard.php?source=chatbot" class="sb-link <?= $source==='chatbot'?'active-chatbot':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        Via Chatbot
        <span class="sb-count"><?= number_format($s['chatbot_count']) ?></span>
      </a>
      <a href="dashboard.php?source=form" class="sb-link <?= $source==='form'?'active-form':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Via Manual Form
        <span class="sb-count"><?= number_format($s['form_count']) ?></span>
      </a>

      <div class="sb-section-label" style="margin-top:16px;">Status Filters</div>
      <a href="dashboard.php?status=initiated"  class="sb-link <?= $status==='initiated'?'active':'' ?>">
        <span class="sb-dot" style="background:#f59e0b;"></span>Initiated
      </a>
      <a href="dashboard.php?status=in_review"  class="sb-link <?= $status==='in_review'?'active':'' ?>">
        <span class="sb-dot" style="background:#3b82f6;"></span>In Review
      </a>
      <a href="dashboard.php?status=approved"   class="sb-link <?= $status==='approved'?'active':'' ?>">
        <span class="sb-dot" style="background:#22c55e;"></span>Approved
      </a>
      <a href="dashboard.php?status=rejected"   class="sb-link <?= $status==='rejected'?'active':'' ?>">
        <span class="sb-dot" style="background:#ef4444;"></span>Rejected
      </a>
    </nav>

    <div class="sb-footer">
      <div class="sb-admin-info">
        <div class="sb-avatar"><?= strtoupper(substr($admin['username'], 0, 1)) ?></div>
        <div>
          <div class="sb-admin-name"><?= htmlspecialchars($admin['username']) ?></div>
          <div class="sb-admin-role">Administrator</div>
        </div>
      </div>
      <a href="javascript:void(0)" onclick="openPasswordModal()" class="sb-logout-btn" style="margin-bottom: 6px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="14" height="14" style="opacity:0.7;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Change Password
      </a>
      <a href="logout.php" class="sb-logout-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="15" height="15"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
      </a>
    </div>
  </aside>

  <!-- ═══ MAIN CONTENT ═══ -->
  <main class="main">
    <div class="topbar">
      <div>
        <h1 class="page-title">Customer Records</h1>
        <p class="page-sub">All visa applications across Chatbot &amp; Manual Form channels</p>
      </div>
      <div class="topbar-right">
        <div class="live-badge">
          <span class="live-dot"></span>Live Data
        </div>
        <span class="topbar-date"><?= date('d M Y, h:i A') ?></span>
      </div>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
      <a href="dashboard.php" class="stat-card stat-default">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num"><?= number_format($s['total']) ?></div>
          <div class="stat-lbl">Total Customers</div>
        </div>
      </a>
      <a href="dashboard.php?source=chatbot" class="stat-card stat-purple">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num"><?= number_format($s['chatbot_count']) ?></div>
          <div class="stat-lbl">Via Chatbot</div>
        </div>
      </a>
      <a href="dashboard.php?source=form" class="stat-card stat-orange">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num"><?= number_format($s['form_count']) ?></div>
          <div class="stat-lbl">Via Manual Form</div>
        </div>
      </a>
      <a href="dashboard.php?status=initiated" class="stat-card stat-yellow">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num"><?= number_format($s['processing']) ?></div>
          <div class="stat-lbl">Processing</div>
        </div>
      </a>
      <a href="dashboard.php?status=approved" class="stat-card stat-green">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num"><?= number_format($s['approved']) ?></div>
          <div class="stat-lbl">Approved</div>
        </div>
      </a>
      <div class="stat-card stat-teal" style="cursor:default;">
        <div class="stat-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div class="stat-body">
          <div class="stat-num" style="font-size:1.5rem;">₹<?= number_format($s['total_revenue'], 0) ?></div>
          <div class="stat-lbl">Revenue (Paid)</div>
        </div>
      </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar">
      <form method="GET" class="filter-form">
        <input type="hidden" name="source" value="<?= htmlspecialchars($source) ?>">
        <div class="filter-search-wrap">
          <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="15" height="15"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="search" class="filter-input" id="searchInput"
                 placeholder="Order #, email, phone…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="country" class="filter-select">
          <option value="">All Countries</option>
          <?php foreach ($countries as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $country == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['country_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select">
          <option value="">All Statuses</option>
          <option value="initiated"  <?= $status==='initiated'  ? 'selected':'' ?>>Initiated</option>
          <option value="submitted"  <?= $status==='submitted'  ? 'selected':'' ?>>Submitted</option>
          <option value="in_review"  <?= $status==='in_review'  ? 'selected':'' ?>>In Review</option>
          <option value="approved"   <?= $status==='approved'   ? 'selected':'' ?>>Approved</option>
          <option value="rejected"   <?= $status==='rejected'   ? 'selected':'' ?>>Rejected</option>
        </select>
        <button type="submit" class="btn-filter">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="14" height="14"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
          Filter
        </button>
        <?php if ($search || $country || $status): ?>
          <a href="dashboard.php?source=<?= htmlspecialchars($source) ?>" class="btn-clear">Clear</a>
        <?php endif; ?>
        <span class="result-count"><?= number_format($total) ?> result<?= $total != 1 ? 's' : '' ?></span>
      </form>
    </div>

    <!-- TABLE -->
    <div class="table-card">
      <?php if (empty($orders)): ?>
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="48" height="48" style="color:var(--muted);margin-bottom:16px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          <div>No records found matching the current filters.</div>
        </div>
      <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Source</th>
              <th>Customer</th>
              <th>Country / Visa</th>
              <th>Pax</th>
              <th>Visa Status</th>
              <th>Payment</th>
              <th>Amount</th>
              <th>B2B Agent</th>
              <th>Submitted</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o):
              $isBot = ($o['agent_id'] === null); ?>
            <tr class="order-row" data-id="<?= $o['id'] ?>">
              <td><strong class="order-id">#<?= $o['id'] ?></strong></td>
              <td>
                <?php if ($isBot): ?>
                  <span class="src-badge src-chatbot"><span class="src-dot"></span>Chatbot</span>
                <?php else: ?>
                  <span class="src-badge src-form"><span class="src-dot"></span>Manual</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="cust-name"><?= htmlspecialchars($o['customer_name'] ?: ($o['email'] ?: '—')) ?></div>
                <?php if ($o['email']): ?>
                  <div class="cust-meta"><?= htmlspecialchars($o['email']) ?></div>
                <?php endif; ?>
                <?php if ($o['phone']): ?>
                  <div class="cust-meta"><?= htmlspecialchars($o['phone']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="country-name"><?= htmlspecialchars($o['country_name']) ?></div>
                <?php if ($o['visa_type']): ?>
                  <div class="visa-type-label" title="<?= htmlspecialchars($o['visa_type']) ?>">
                    <?= htmlspecialchars($o['visa_type']) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td class="center"><?= $o['applicant_count'] ?></td>
              <td><?= cpsStatusBadge($o['visa_status']) ?></td>
              <td><?= cpsStatusBadge($o['payment_status']) ?></td>
              <td class="amount-cell">
                <span class="currency"><?= htmlspecialchars($o['currency'] ?: 'INR') ?></span>
                <?= number_format($o['total_amount'], 2) ?>
              </td>
              <td>
                <?php if ($o['agent_company']): ?>
                  <span class="agent-name"><?= htmlspecialchars($o['agent_company']) ?></span>
                <?php else: ?>
                  <span class="public-tag">Public</span>
                <?php endif; ?>
              </td>
              <td class="date-cell">
                <div><?= date('d M Y', strtotime($o['created_at'])) ?></div>
                <div class="time-val"><?= date('h:i A', strtotime($o['created_at'])) ?></div>
              </td>
              <td onclick="event.stopPropagation();">
                <button class="btn-view" onclick="openModal(<?= $o['id'] ?>)">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  View
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <?php if ($pages > 1): ?>
      <div class="pagination">
        <span class="pg-info">Page <?= $page ?> of <?= $pages ?></span>
        <?php
          $qBase = $_GET; unset($qBase['page']);
          for ($i = 1; $i <= $pages; $i++):
            if ($pages > 10 && abs($i - $page) > 3 && $i > 2 && $i < $pages - 1) {
              if ($i === 3 || $i === $pages - 2) echo '<span class="pg-ellipsis">…</span>';
              continue;
            }
        ?>
          <a href="?<?= http_build_query(array_merge($qBase, ['page' => $i])) ?>"
             class="pg-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
</div>

<!-- ═══ ORDER DETAIL MODAL ═══ -->
<div class="modal-backdrop" id="modalBackdrop" style="display:none;" onclick="closeModalOnBackdrop(event)">
  <div class="modal-box" id="modalBox">
    <div class="modal-head">
      <h2 id="modalTitle">Order Details</h2>
      <button class="modal-close-btn" onclick="closeModal()" aria-label="Close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body" id="modalBody">
      <div class="modal-loading">
        <div class="modal-spinner"></div>
        <div>Loading…</div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ CHANGE PASSWORD MODAL ═══ -->
<div class="modal-backdrop" id="passwordModalBackdrop" style="display:none;" onclick="closePasswordModalOnBackdrop(event)">
  <div class="modal-box" style="max-width: 400px;">
    <div class="modal-head">
      <h2>Change Password</h2>
      <button class="modal-close-btn" onclick="closePasswordModal()" aria-label="Close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <form id="changePasswordForm" onsubmit="submitChangePassword(event)" style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; flex-direction: column; gap: 6px;">
          <label for="current_password" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted);">Current Password</label>
          <input type="password" id="current_password" name="current_password" required class="pass-input">
        </div>
        <div style="display: flex; flex-direction: column; gap: 6px;">
          <label for="new_password" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted);">New Password (min 6 chars)</label>
          <input type="password" id="new_password" name="new_password" required minlength="6" class="pass-input">
        </div>
        <div style="display: flex; flex-direction: column; gap: 6px;">
          <label for="confirm_password" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted);">Confirm New Password</label>
          <input type="password" id="confirm_password" name="confirm_password" required minlength="6" class="pass-input">
        </div>
        <div id="passMsg" style="font-size: 0.82rem; font-weight: 600; text-align: center; display: none; padding: 8px; border-radius: 8px;"></div>
        <button type="submit" class="btn-filter" style="width: 100%; justify-content: center; padding: 12px; font-size: 0.88rem;">
          Update Password
        </button>
      </form>
    </div>
  </div>
</div>

<script>
const CSRF = <?= json_encode($csrf) ?>;

/* Row clicks */
document.querySelectorAll('.order-row').forEach(r =>
  r.addEventListener('click', () => openModal(+r.dataset.id))
);

function openModal(id) {
  const back  = document.getElementById('modalBackdrop');
  const body  = document.getElementById('modalBody');
  const title = document.getElementById('modalTitle');

  title.textContent = `Order #${id}`;
  body.innerHTML = '<div class="modal-loading"><div class="modal-spinner"></div><div>Loading customer data…</div></div>';
  back.style.display = 'flex';
  document.body.style.overflow = 'hidden';

  fetch(`dashboard.php?ajax=order_detail&id=${id}`)
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        body.innerHTML = `<div class="modal-loading" style="color:#f87171">Error: ${esc(data.message || 'Could not load.')}</div>`;
        return;
      }
      renderModal(data);
    })
    .catch(() => {
      body.innerHTML = '<div class="modal-loading" style="color:#f87171">Network error. Please try again.</div>';
    });
}

function closeModal() {
  document.getElementById('modalBackdrop').style.display = 'none';
  document.body.style.overflow = '';
}

function closeModalOnBackdrop(e) {
  if (e.target === document.getElementById('modalBackdrop')) closeModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function renderModal(data) {
  const o     = data.order;
  const isBot = !o.agent_id;
  const src   = isBot
    ? '<span class="src-badge src-chatbot"><span class="src-dot"></span>Chatbot</span>'
    : '<span class="src-badge src-form"><span class="src-dot"></span>Manual Form</span>';
  const buildFileUrl = (file) => file.id
    ? `fetch_document.php?file_id=${encodeURIComponent(file.id)}`
    : `fetch_document.php?path=${encodeURIComponent(file.file_path || '')}`;

  let html = `
    <div class="m-section-title">Order Overview</div>
    <div class="m-info-grid">
      <div class="m-info"><div class="m-label">Order #</div><div class="m-val">#${esc(String(o.id))}</div></div>
      <div class="m-info"><div class="m-label">Source</div><div class="m-val">${src}</div></div>
      <div class="m-info"><div class="m-label">Country</div><div class="m-val">${esc(o.country_name)}</div></div>
      <div class="m-info"><div class="m-label">Visa Type</div><div class="m-val">${esc(o.visa_type || '—')}</div></div>
      <div class="m-info"><div class="m-label">Email</div><div class="m-val"><a href="mailto:${esc(o.email)}" style="color:#60a5fa">${esc(o.email || '—')}</a></div></div>
      <div class="m-info"><div class="m-label">Phone</div><div class="m-val">${esc(o.phone || '—')}</div></div>
      <div class="m-info"><div class="m-label">Payment</div><div class="m-val">${statusBadge(o.payment_status)}</div></div>
      <div class="m-info"><div class="m-label">Amount</div><div class="m-val m-amount">${esc(o.currency||'INR')} ${parseFloat(o.total_amount||0).toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div>
      <div class="m-info"><div class="m-label">Submitted</div><div class="m-val">${fmtDate(o.created_at)}</div></div>
      ${!isBot ? `<div class="m-info"><div class="m-label">B2B Agent</div><div class="m-val">${esc(o.agent_company||'—')}</div></div>` : ''}
    </div>

    <div class="m-section-title">Update Status</div>
    <div class="m-status-row">
      <span>Current:</span> ${statusBadge(o.visa_status)}
      <select class="m-status-select" data-order="${o.id}" onchange="updateStatus(this)">
        <option value="">— Change to… —</option>
        <option value="initiated">Initiated</option>
        <option value="submitted">Submitted</option>
        <option value="in_review">In Review</option>
        <option value="approved">✓ Approved</option>
        <option value="rejected">✗ Rejected</option>
      </select>
      <span id="statusMsg" style="font-size:.82rem;font-weight:600;"></span>
    </div>
  `;

  if (data.payment) {
    const p = data.payment;
    html += `
      <div class="m-section-title">Payment Record</div>
      <div class="m-info-grid">
        <div class="m-info"><div class="m-label">Provider</div><div class="m-val">${esc(p.provider)}</div></div>
        <div class="m-info"><div class="m-label">Payment ID</div><div class="m-val m-mono">${esc(p.provider_payment_id)}</div></div>
        <div class="m-info"><div class="m-label">Amount</div><div class="m-val">${esc(p.currency)} ${parseFloat(p.amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div>
        <div class="m-info"><div class="m-label">Status</div><div class="m-val">${statusBadge(p.status)}</div></div>
        <div class="m-info"><div class="m-label">Date</div><div class="m-val">${fmtDate(p.created_at)}</div></div>
      </div>
    `;
  }

  data.applicants.forEach(app => {
    html += `<div class="m-section-title">Applicant #${app.applicant_no} — ${statusBadge(app.visa_status)}</div>`;
    if (app.answers?.length) {
      html += '<table class="m-ans-table">';
      app.answers.forEach(ans => {
        const isFile = ans.field_type === 'file';
        html += `<tr>
          <td class="m-ans-label">${esc(ans.label || ans.field_key)}</td>
          <td class="m-ans-val">${isFile ? '<em style="opacity:.5">(File)</em>' : esc(ans.answer_text || '—')}</td>
        </tr>`;
      });
      html += '</table>';
    } else {
      html += '<p style="color:var(--sub);font-size:.86rem;margin-top:8px;">No answers recorded.</p>';
    }
    if (app.files?.length) {
      html += '<div style="margin-top:16px;display:flex;flex-direction:column;gap:16px;">';
      app.files.forEach(f => {
        const name = (f.file_path||'').split(/[/\\]/).pop() || 'Document';
        const displayLabel = f.label || f.field_key || name;
        const isImg = (f.file_type || '').startsWith('image/') || /\.(jpe?g|png|webp|gif)$/i.test(f.file_path || '');
        const isPdf = f.file_type === 'application/pdf' || /\.pdf$/i.test(f.file_path || '');
        const fileUrl = buildFileUrl(f);
        
        html += `<div class="m-file-preview-card" style="border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; background:var(--border-light); display:flex; flex-direction:column; gap:12px;">
          <div style="font-weight:600; font-size:0.86rem; display:flex; justify-content:space-between; align-items:center;">
            <span style="color:var(--text); display:flex; align-items:center; gap:6px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;color:var(--slate-500);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
              ${esc(displayLabel)}
            </span>
            <a href="${fileUrl}" target="_blank" class="btn-sm" style="padding:4px 10px; font-size:0.78rem;">
              Open Fullscreen
            </a>
          </div>`;
          
        if (isImg) {
          html += `<div style="text-align:center; background:#fff; border-radius:var(--radius-sm); padding:12px; border:1px solid var(--border); display:flex; justify-content:center; align-items:center; overflow:hidden;">
            <img src="${fileUrl}" alt="${esc(displayLabel)}" style="max-width:100%; max-height:400px; border-radius:4px; object-fit:contain; box-shadow:var(--shadow-sm);" />
          </div>`;
        } else if (isPdf) {
          html += `<div style="background:#fff; border-radius:var(--radius-sm); border:1px solid var(--border); overflow:hidden; height:450px;">
            <iframe src="${fileUrl}#toolbar=0" style="width:100%; height:100%; border:none;"></iframe>
          </div>`;
        } else {
          html += `<div style="padding:16px; text-align:center; background:#fff; border-radius:var(--radius-sm); border:1px solid var(--border); color:var(--sub); font-size:0.84rem;">
            No inline preview available for this file format. Click "Open Fullscreen" to download.
          </div>`;
        }
        html += `</div>`;
      });
      html += '</div>';
    }
  });

  document.getElementById('modalBody').innerHTML = html;
}

function updateStatus(sel) {
  const newStatus = sel.value;
  if (!newStatus) return;
  const orderId = sel.dataset.order;
  const msg = document.getElementById('statusMsg');
  msg.style.color = 'var(--sub)'; msg.textContent = 'Saving…';

  const fd = new FormData();
  fd.append('action', 'update_status');
  fd.append('order_id', orderId);
  fd.append('status', newStatus);
  fd.append('csrf_token', CSRF);

  fetch('dashboard.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        msg.style.color = '#22c55e'; msg.textContent = '✓ Updated';
        const row = document.querySelector(`tr.order-row[data-id="${orderId}"]`);
        if (row) { const td = row.querySelectorAll('td')[5]; if (td) td.innerHTML = statusBadge(newStatus); }
        sel.value = '';
      } else {
        msg.style.color = '#f87171'; msg.textContent = '✗ ' + (d.message || 'Failed');
      }
    })
    .catch(() => { msg.style.color = '#f87171'; msg.textContent = '✗ Network error'; });
}

function esc(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function fmtDate(s) {
  if (!s) return '—';
  try {
    const d = new Date(s.replace(' ','T'));
    return d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}) + ' ' +
           d.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit'});
  } catch(e) { return s; }
}

function statusBadge(status) {
  if (!status) return '<span style="opacity:.4">—</span>';
  const cls = 'status-pill status-' + status.replace(/_/g,'-');
  const txt = status.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
  return `<span class="${esc(cls)}"><span class="status-dot"></span>${esc(txt)}</span>`;
}

function openPasswordModal() {
  document.getElementById('passwordModalBackdrop').style.display = 'flex';
  document.body.style.overflow = 'hidden';
  document.getElementById('changePasswordForm').reset();
  const msg = document.getElementById('passMsg');
  msg.style.display = 'none';
}

function closePasswordModal() {
  document.getElementById('passwordModalBackdrop').style.display = 'none';
  document.body.style.overflow = '';
}

function closePasswordModalOnBackdrop(e) {
  if (e.target === document.getElementById('passwordModalBackdrop')) closePasswordModal();
}

function submitChangePassword(e) {
  e.preventDefault();
  const currentPass = document.getElementById('current_password').value;
  const newPass = document.getElementById('new_password').value;
  const confirmPass = document.getElementById('confirm_password').value;
  const msg = document.getElementById('passMsg');
  
  if (newPass !== confirmPass) {
    msg.style.display = 'block';
    msg.style.background = 'rgba(220,38,38,0.08)';
    msg.style.color = 'var(--red)';
    msg.textContent = 'New passwords do not match!';
    return;
  }
  
  msg.style.display = 'block';
  msg.style.background = 'rgba(100,116,139,0.08)';
  msg.style.color = 'var(--sub)';
  msg.textContent = 'Updating...';
  
  const fd = new FormData();
  fd.append('action', 'change_password');
  fd.append('current_password', currentPass);
  fd.append('new_password', newPass);
  fd.append('confirm_password', confirmPass);
  fd.append('csrf_token', CSRF);
  
  fetch('dashboard.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        msg.style.background = 'rgba(22,163,74,0.08)';
        msg.style.color = 'var(--green)';
        msg.textContent = data.message;
        setTimeout(() => {
          closePasswordModal();
        }, 1500);
      } else {
        msg.style.background = 'rgba(220,38,38,0.08)';
        msg.style.color = 'var(--red)';
        msg.textContent = data.message;
      }
    })
    .catch(() => {
      msg.style.background = 'rgba(220,38,38,0.08)';
      msg.style.color = 'var(--red)';
      msg.textContent = 'Network error. Please try again.';
    });
}
</script>
</body>
</html>
