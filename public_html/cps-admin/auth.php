<?php
/**
 * CPS Admin — Standalone Auth Bootstrap
 * public_html/cps-admin/auth.php
 *
 * Completely independent from the B2B agent session.
 * Uses its own session name (CPSADMINSESSID) and authenticates
 * against the `admins` table (same DB, different user class).
 *
 * Include this at the top of every cps-admin page.
 */

// ── 1. Detect environment ─────────────────────────────────────────
$_cpsServerName = $_SERVER['SERVER_NAME'] ?? '';
$_cpsIsLocal    = in_array($_cpsServerName, ['localhost', '127.0.0.1'], true);
// Note: HTTPS enforcement is handled by .htaccess RewriteRule


// ── 2. Security headers ────────────────────────────────────────────
// HSTS only after SSL is confirmed active on this subdomain

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

// ── 3. Session — separate name, isolated from B2B agent cookies ───
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure',   $_cpsIsLocal ? '0' : '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime',  '3600');

    // CRITICAL: different session name keeps admin cookies separate from B2B agents
    session_name('CPSADMINSESSID');
    session_start();
}

// ── 4. Load shared config + CSRF helper ───────────────────────────
$_cpsRoot = dirname(__DIR__);  // = public_html/
require_once $_cpsRoot . '/config.php';
require_once $_cpsRoot . '/csrf_helper.php';

// ── 5. DB connection ──────────────────────────────────────────────
function cpsGetDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// ── 6. Auth helpers ───────────────────────────────────────────────
function cpsRequireLogin(): void
{
    if (empty($_SESSION['cps_admin_id'])) {
        header('Location: index.php');
        exit;
    }

    // Idle timeout: 60 minutes
    $now = time();
    if (isset($_SESSION['cps_last_activity']) && ($now - $_SESSION['cps_last_activity'] > 3600)) {
        session_destroy();
        header('Location: index.php?expired=1');
        exit;
    }
    $_SESSION['cps_last_activity'] = $now;
}

function cpsGetAdmin(): array
{
    return [
        'id'       => $_SESSION['cps_admin_id']   ?? null,
        'username' => $_SESSION['cps_username']   ?? 'Admin',
    ];
}

function cpsLogin(string $username, string $password): bool
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return false;
    }

    try {
        $db   = cpsGetDB();
        $stmt = $db->prepare('SELECT id, username, password FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row  = $stmt->fetch();

        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['cps_admin_id']      = (int)$row['id'];
            $_SESSION['cps_username']      = $row['username'];
            $_SESSION['cps_last_activity'] = time();
            return true;
        }
    } catch (\PDOException $e) {
        error_log('[CPS Auth] DB error: ' . $e->getMessage());
    }
    return false;
}

function cpsStatusBadge(string $status): string
{
    $cls = 'status-badge-pill status-' . str_replace('_', '-', strtolower($status));
    $txt = ucfirst(str_replace('_', ' ', $status));
    return '<span class="' . $cls . '"><span class="status-badge-dot"></span>' . htmlspecialchars($txt) . '</span>';
}
