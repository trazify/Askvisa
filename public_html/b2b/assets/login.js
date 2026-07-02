/**
 * Login page utilities — public_html/b2b/assets/login.js
 *
 * Extracted from inline <script> in login.php by T6 to satisfy
 * Content-Security-Policy script-src 'self' (no 'unsafe-inline').
 */

function togglePw() {
  const p = document.getElementById('password');
  const icon = document.getElementById('eye-icon');
  if (p.type === 'password') {
    p.type = 'text';
    icon.className = 'fa-solid fa-eye-slash';
  } else {
    p.type = 'password';
    icon.className = 'fa-solid fa-eye';
  }
}

// Bind via addEventListener (CSP-compliant — no inline onclick)
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('pw-toggle');
  if (btn) {
    btn.addEventListener('click', togglePw);
  }
});
