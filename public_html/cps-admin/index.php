<?php
/**
 * CPS Admin — Login Page
 * public_html/cps-admin/index.php
 *
 * Authenticates against the `admins` table using its own
 * CPSADMINSESSID session. Not linked from anywhere in the B2B portal.
 */
require_once __DIR__ . '/auth.php';

// Already logged in → go straight to dashboard
if (!empty($_SESSION['cps_admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$expired = isset($_GET['expired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (cpsLogin($username, $password)) {
            header('Location: dashboard.php');
            exit;
        } else {
            // Constant-time sleep to blunt brute-force
            usleep(random_int(180000, 320000));
            $error = 'Invalid username or password.';
        }
    }
}

$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CPS Admin — Secure Login</title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

    :root {
      --bg:       #0a0f1e;
      --card:     #0f172a;
      --border:   rgba(255,255,255,0.07);
      --red:      #dc2626;
      --red-glow: rgba(220,38,38,0.22);
      --text:     #f1f5f9;
      --sub:      #64748b;
      --muted:    #334155;
      --ease:     cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
      font-family: 'Inter', system-ui, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      -webkit-font-smoothing: antialiased;
      position: relative;
      overflow: hidden;
    }

    /* Ambient glow orbs */
    body::before, body::after {
      content: '';
      position: fixed;
      border-radius: 50%;
      filter: blur(90px);
      opacity: 0.18;
      pointer-events: none;
    }
    body::before {
      width: 480px; height: 480px;
      background: radial-gradient(circle, #dc2626, transparent 70%);
      top: -120px; left: -120px;
    }
    body::after {
      width: 360px; height: 360px;
      background: radial-gradient(circle, #7c3aed, transparent 70%);
      bottom: -80px; right: -80px;
    }

    .login-wrap {
      width: 100%;
      max-width: 420px;
      position: relative;
      z-index: 1;
    }

    .brand {
      text-align: center;
      margin-bottom: 36px;
    }
    .brand-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 56px;
      height: 56px;
      background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
      border-radius: 14px;
      margin-bottom: 16px;
      box-shadow: 0 12px 28px -6px var(--red-glow);
    }
    .brand-name {
      font-size: 1.55rem;
      font-weight: 800;
      letter-spacing: -0.04em;
      color: var(--text);
    }
    .brand-name span {
      background: linear-gradient(90deg, #dc2626, #f87171);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    .brand-sub {
      font-size: 0.82rem;
      color: var(--sub);
      margin-top: 6px;
      font-weight: 500;
    }

    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 36px;
      box-shadow:
        0 24px 64px -12px rgba(0,0,0,0.6),
        0 0 0 1px rgba(255,255,255,0.04),
        inset 0 1px 0 rgba(255,255,255,0.05);
    }

    .card-title {
      font-size: 1.15rem;
      font-weight: 700;
      letter-spacing: -0.02em;
      margin-bottom: 6px;
    }
    .card-sub {
      font-size: 0.82rem;
      color: var(--sub);
      margin-bottom: 28px;
    }

    .field { margin-bottom: 18px; }
    label {
      display: block;
      font-size: 0.8rem;
      font-weight: 600;
      color: #94a3b8;
      margin-bottom: 7px;
      letter-spacing: 0.02em;
    }
    .input-wrap {
      position: relative;
    }
    .input-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--sub);
      pointer-events: none;
    }
    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 13px 14px 13px 42px;
      background: rgba(255,255,255,0.04);
      border: 1px solid var(--border);
      border-radius: 10px;
      color: var(--text);
      font-size: 0.9rem;
      font-family: inherit;
      outline: none;
      transition: border-color 0.18s var(--ease), box-shadow 0.18s var(--ease), background 0.18s;
    }
    input[type="text"]:focus,
    input[type="password"]:focus {
      border-color: rgba(220,38,38,0.5);
      box-shadow: 0 0 0 3px var(--red-glow);
      background: rgba(255,255,255,0.06);
    }
    input::placeholder { color: var(--muted); }

    .error-box {
      display: flex;
      align-items: center;
      gap: 10px;
      background: rgba(220,38,38,0.08);
      border: 1px solid rgba(220,38,38,0.2);
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 0.84rem;
      color: #fca5a5;
      margin-bottom: 20px;
      animation: shake 0.35s var(--ease);
    }
    @keyframes shake {
      0%,100% { transform: translateX(0); }
      20%     { transform: translateX(-6px); }
      60%     { transform: translateX(6px); }
    }
    .expired-box {
      background: rgba(245,158,11,0.08);
      border-color: rgba(245,158,11,0.2);
      color: #fcd34d;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 0.84rem;
    }

    .btn-login {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 0.92rem;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      letter-spacing: 0.01em;
      margin-top: 8px;
      position: relative;
      overflow: hidden;
      transition: all 0.18s var(--ease);
      box-shadow: 0 8px 20px -4px rgba(220,38,38,0.35);
    }
    .btn-login::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.08) 0%, transparent 100%);
    }
    .btn-login:hover {
      transform: translateY(-1px);
      box-shadow: 0 12px 28px -4px rgba(220,38,38,0.45);
    }
    .btn-login:active {
      transform: translateY(0);
    }

    .security-note {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      margin-top: 20px;
      font-size: 0.74rem;
      color: var(--muted);
    }
    .security-note svg { flex-shrink: 0; }
  </style>
</head>
<body>
<div class="login-wrap">

  <div class="brand">
    <div class="brand-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="26" height="26">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
      </svg>
    </div>
    <div class="brand-name">CPS <span>Admin</span></div>
    <div class="brand-sub">Customer Processing System — Restricted Access</div>
  </div>

  <div class="card">
    <div class="card-title">Administrator Login</div>
    <div class="card-sub">Enter your admin credentials to continue.</div>

    <?php if ($expired): ?>
    <div class="expired-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Session expired due to inactivity. Please log in again.
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="error-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off" id="loginForm">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

      <div class="field">
        <label for="username">Username</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <input type="text" id="username" name="username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 placeholder="Admin username" autocomplete="off" required>
        </div>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" id="password" name="password"
                 placeholder="••••••••" autocomplete="new-password" required>
        </div>
      </div>

      <button type="submit" class="btn-login" id="loginBtn">
        Sign In to Admin Panel
      </button>
    </form>

    <div class="security-note">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="13" height="13"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Access is logged. Unauthorised attempts are recorded.
    </div>
  </div>

</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function () {
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.textContent = 'Authenticating…';
});
</script>
</body>
</html>
