<?php
// Load .env file if it exists (checks root and parent directories)
$dotenv_loaded = false;
$env_search_paths = [
    __DIR__ . '/.env',
    dirname(__DIR__) . '/.env',
    '/home/u261509590/domains/askvisa.in/.env'
];
foreach ($env_search_paths as $path) {
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($key, $val) = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val);
                // Remove surrounding quotes if any
                $val = trim($val, '"\'');
                putenv("$key=$val");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
        $dotenv_loaded = true;
        break;
    }
}

// Database Credentials
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'u261509590_askvisa_group';

// Resolve database user
$env_user = getenv('DB_USER');
$db_user = 'u261509590_askvisa';
if ($env_user !== false && $env_user !== '') {
    if ($env_user !== 'root' || $dotenv_loaded) {
        $db_user = $env_user;
    }
}

// Resolve database password
$env_pass = getenv('DB_PASS');
$db_pass = 'a+3oYU3>JflH';
if ($env_pass !== false) {
    $db_pass = $env_pass;
}

define('DB_HOST', $db_host);
define('DB_NAME', $db_name);
define('DB_USER', $db_user);
define('DB_PASS', $db_pass);
define('DB_CHARSET', 'utf8mb4');

// Payment Gateway Credentials (Razorpay)
// SECURITY WARNING: Hardcoded credentials should only be used in local development.
// In production, use environment variables.
$rzp_key = getenv('RAZORPAY_KEY_ID');
$rzp_secret = getenv('RAZORPAY_KEY_SECRET');

// Fallback for local development
if (!$rzp_key) {
    $rzp_key = 'rzp_test_SA4dsulyUy16xi';
    $rzp_secret = '76XrXqfEBKWkin3CNvAeGA6J';
}

define('RAZORPAY_KEY_ID', $rzp_key);
define('RAZORPAY_KEY_SECRET', $rzp_secret);

// SMTP Configuration
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'info@askvisa.in');

// T18: SMTP password — prefer env var, fall back to hardcoded for now.
// Set SMTP_PASS in your hosting env vars, then remove the fallback.
$smtp_pass = getenv('SMTP_PASS') !== false ? getenv('SMTP_PASS') : 'Fly@any1234';
define('SMTP_PASS', $smtp_pass);

define('SMTP_FROM_EMAIL', 'info@askvisa.in');
define('SMTP_FROM_NAME', 'Ask Visa Portal');

$mobile_api_key = getenv('MOBILE_API_KEY');
define('MOBILE_API_KEY', $mobile_api_key !== false ? $mobile_api_key : '');
