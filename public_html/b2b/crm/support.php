<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();
$currentPage = 'support';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Support — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>
<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <h2>Support</h2>
      </div>

      <!-- CONTACT CHANNELS -->
      <div class="card">
        <div class="card-head">
          <h3>Contact Our B2B Team</h3>
        </div>
        <p class="card-sub">Our B2B operations team is available to help with order issues, document queries, and escalations.</p>

        <div class="info-grid">
          <div class="info-item info-item-highlight">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </div>
            <div>
              <strong>WhatsApp — Fastest Response</strong>
              <p>For urgent queries, order escalations, and quick updates.</p>
              <a href="https://wa.me/917880789486" target="_blank" rel="noopener" class="btn-primary" style="margin-top:12px; font-size:0.82rem; padding:8px 18px;">Chat on WhatsApp</a>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <div>
              <strong>Email</strong>
              <p>For detailed queries, documentation, and formal requests.</p>
              <a href="mailto:partnerships@askvisa.in" style="color:var(--red); font-weight:600; text-decoration:none; font-size:0.88rem;">partnerships@askvisa.in</a>
            </div>
          </div>
        </div>
      </div>

      <!-- COMMON REQUESTS -->
      <div class="card">
        <div class="card-head">
          <h3>What We Can Help With</h3>
        </div>
        <div class="info-grid">
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
            </div>
            <div>
              <strong>Order Escalation</strong>
              <p>Priority processing or status escalation for urgent applications.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <div>
              <strong>Document Corrections</strong>
              <p>Re-upload or correct submitted documents after order placement.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            </div>
            <div>
              <strong>Payment & Invoices</strong>
              <p>Payment issues, refund queries, or invoice generation requests.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </div>
            <div>
              <strong>Account & Access</strong>
              <p>Login issues, password resets, or account settings changes.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
            </div>
            <div>
              <strong>New Destinations</strong>
              <p>Request processing for a country not yet listed on the platform.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            </div>
            <div>
              <strong>Volume Pricing</strong>
              <p>Discuss custom rates based on your monthly processing volume.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- RESPONSE TIMES -->
      <div class="card">
        <div class="card-head">
          <h3>Response Times</h3>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Channel</th>
                <th>Typical Response</th>
                <th>Best For</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td data-label="Channel"><strong>WhatsApp</strong></td>
                <td data-label="Typical Response">Under 30 minutes</td>
                <td data-label="Best For">Urgent queries, quick status checks</td>
              </tr>
              <tr>
                <td data-label="Channel"><strong>Email</strong></td>
                <td data-label="Typical Response">Within 4 hours</td>
                <td data-label="Best For">Detailed requests, documentation</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</body>
</html>
