<?php
/**
 * B2B Security Bootstrap — public_html/b2b/security.php
 *
 * Every B2B entrypoint MUST require this file before any output.
 * It provides: HTTPS enforcement, hardened session cookies, namespaced
 * session, and the shared CSRF helper.
 *
 * Created by T1. Extended by T5 (idle/absolute timeout) and T6 (headers).
 *
 * CSRF Checklist for new endpoints:
 *  - Every <form method="POST"> must include:
 *    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token()) ?>">
 *  - Every POST handler must call:
 *    verify_csrf_token($_POST['csrf_token'] ?? '') or return 403/re-render.
 *  - GET forms (search/filter) are EXEMPT — GETs must remain idempotent.
 */

// --- 1. HTTPS redirect (T1) ---
// Skip on localhost for local dev (Windows / XAMPP).
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$isLocalhost = in_array($serverName, ['localhost', '127.0.0.1'], true);

if (!$isLocalhost) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    if (!$isHttps) {
        $redirectUrl = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header('Location: ' . $redirectUrl, true, 301);
        exit;
    }
}

// --- 2. HTTP security headers (T6) ---
// Emitted on every response; some (HSTS) only make sense over HTTPS.
if (!$isLocalhost) {
    header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
// CSP: 'unsafe-inline' in style-src needed until all inline style="" attrs are migrated to CSS.
// script-src 'self' requires all JS to be in external files (login.js, etc.).
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src https://fonts.gstatic.com https://cdnjs.cloudflare.com; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

// --- 3. Session hardening (T1) ---
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '1800');

    session_name('AVB2BSESSID');
    session_start();
}

// --- 3. Load CSRF helper (T1/T3) ---
require_once dirname(__DIR__) . '/csrf_helper.php';

// --- 4. Load audit logger (T8) ---
require_once __DIR__ . '/audit.php';
