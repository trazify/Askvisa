/**
 * Shared AskVisa B2B CRM scripts — public_html/b2b/crm/script.js
 *
 * Mobile hamburger sidebar toggle, overlay close, and CSP-compliant logout.
 */
document.addEventListener('DOMContentLoaded', () => {

  // ── Mobile Hamburger Toggle ──────────────────────────────
  const sidebar  = document.getElementById('crmSidebar');
  const overlay  = document.getElementById('crmSidebarOverlay');
  const toggleBtn = document.getElementById('sb-hamburger-btn');

  function openSidebar() {
    sidebar.classList.add('mobile-active');
    overlay.classList.add('active');
    document.body.classList.add('sb-open');
    const menuIcon  = toggleBtn.querySelector('.icon-menu');
    const closeIcon = toggleBtn.querySelector('.icon-close');
    if (menuIcon)  menuIcon.style.display  = 'none';
    if (closeIcon) closeIcon.style.display = 'block';
  }

  function closeSidebar() {
    sidebar.classList.remove('mobile-active');
    overlay.classList.remove('active');
    document.body.classList.remove('sb-open');
    const menuIcon  = toggleBtn.querySelector('.icon-menu');
    const closeIcon = toggleBtn.querySelector('.icon-close');
    if (menuIcon)  menuIcon.style.display  = 'block';
    if (closeIcon) closeIcon.style.display = 'none';
  }

  if (toggleBtn && sidebar && overlay) {
    toggleBtn.addEventListener('click', () => {
      if (sidebar.classList.contains('mobile-active')) {
        closeSidebar();
      } else {
        openSidebar();
      }
    });

    overlay.addEventListener('click', closeSidebar);

    // Close sidebar when a nav link is tapped on mobile
    sidebar.querySelectorAll('.sb-nav a').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 768) closeSidebar();
      });
    });
  }

  // ── CSP-compliant Secure POST Logout ────────────────────
  const logoutLink = document.getElementById('sb-logout-link');
  const logoutForm = document.getElementById('logout-form');
  if (logoutLink && logoutForm) {
    logoutLink.addEventListener('click', (e) => {
      e.preventDefault();
      logoutForm.submit();
    });
  }
});
