<?php
/**
 * B2B Logout endpoint — POST-only, CSRF-protected.
 *
 * Created by T14. Replaces the broken GET-based ?logout=1 pattern.
 */

require_once __DIR__ . '/security.php';

// T14: Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '<!DOCTYPE html><html><body><h1>405 Method Not Allowed</h1><p>Use POST to log out.</p></body></html>';
    exit;
}

// T3/T14: Verify CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><body><h1>403 Forbidden</h1><p>Invalid CSRF token.</p></body></html>';
    exit;
}

// T8: Audit the logout event (must fire before session is cleared)
auditLog('logout', 'agent', $_SESSION['agent_id'] ?? 0);

// Destroy the session
$_SESSION = [];

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

header('Location: login.php?loggedout=1');
exit;
