<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();
$currentPage = 'pricing';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Pricing — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>
<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <h2>Agent Pricing</h2>
      </div>

      <!-- PRICING OVERVIEW -->
      <div class="card">
        <div class="card-head">
          <h3>How Pricing Works</h3>
        </div>
        <p class="card-sub">AskVisa B2B pricing is destination-specific and volume-based. Your rates are shared during onboarding and reflected in each order.</p>

        <div class="info-grid">
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
            </div>
            <div>
              <strong>Destination-wise Rates</strong>
              <p>Each country has fixed agent pricing for tourist, business, and other visa types.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            </div>
            <div>
              <strong>Volume Benefits</strong>
              <p>Higher monthly processing volume unlocks better rates and priority handling.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            </div>
            <div>
              <strong>Transparent Billing</strong>
              <p>No hidden fees. Payment amount shown at checkout matches your negotiated rate.</p>
            </div>
          </div>
          <div class="info-item">
            <div class="info-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <div>
              <strong>Invoice Support</strong>
              <p>GST-compliant invoices generated automatically for every completed order.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Agent Rate Card</h3>
        </div>
        <p class="card-sub">Your destination-wise rates for visa processing. Rates are per applicant.</p>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Destination</th>
                <th>Visa Type</th>
                <th>Processing Time</th>
                <th>Agent Rate</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Tourist Visa - Bangalore Jurisdiction</td>
                <td data-label="Processing Time">7 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Business Visa - Delhi Jurisdiction</td>
                <td data-label="Processing Time">6 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Arrival Card</td>
                <td data-label="Processing Time">1 working day</td>
                <td data-label="Agent Rate"><strong>₹590</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Tourist Visa - Delhi Jurisdiction</td>
                <td data-label="Processing Time">6 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Tourist Visa - Kolkata Jurisdiction</td>
                <td data-label="Processing Time">8 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Business Visa - Kolkata Jurisdiction</td>
                <td data-label="Processing Time">8 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Singapore</strong></td>
                <td data-label="Visa Type">Tourist Visa - Mumbai Jurisdiction</td>
                <td data-label="Processing Time">10 working days</td>
                <td data-label="Agent Rate"><strong>₹3,516</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Dubai (UAE)</strong></td>
                <td data-label="Visa Type">Tourist Visa - 30 Days (Single Entry)</td>
                <td data-label="Processing Time">4 working days</td>
                <td data-label="Agent Rate"><strong>₹7,129</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Dubai (UAE)</strong></td>
                <td data-label="Visa Type">Tourist Visa - Express - 30 Days (Single Entry)</td>
                <td data-label="Processing Time">2 working days</td>
                <td data-label="Agent Rate"><strong>₹8,400</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Dubai (UAE)</strong></td>
                <td data-label="Visa Type">Tourist Visa - Superfast - 30 Days (Single Entry)</td>
                <td data-label="Processing Time">1 working day</td>
                <td data-label="Agent Rate"><strong>₹16,000</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Thailand</strong></td>
                <td data-label="Visa Type">Tourist 60-day</td>
                <td data-label="Processing Time">2–4 working days</td>
                <td data-label="Agent Rate">Shared on onboarding</td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Malaysia</strong></td>
                <td data-label="Visa Type">eNTRI / eVISA</td>
                <td data-label="Processing Time">2–3 working days</td>
                <td data-label="Agent Rate">Shared on onboarding</td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Vietnam</strong></td>
                <td data-label="Visa Type">Tourist Visa - Single Entry</td>
                <td data-label="Processing Time">5 working days</td>
                <td data-label="Agent Rate"><strong>₹2,648</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Vietnam</strong></td>
                <td data-label="Visa Type">Tourist Visa - 2 Days (Express)</td>
                <td data-label="Processing Time">2 working days</td>
                <td data-label="Agent Rate"><strong>₹4,999</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Vietnam</strong></td>
                <td data-label="Visa Type">Tourist Visa - 1 Day (Express)</td>
                <td data-label="Processing Time">1 working day</td>
                <td data-label="Agent Rate"><strong>₹6,999</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Vietnam</strong></td>
                <td data-label="Visa Type">Tourist Visa (Same Day Express) - Apply before 1pm</td>
                <td data-label="Processing Time">1 working day</td>
                <td data-label="Agent Rate"><strong>₹14,770</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Hong Kong</strong></td>
                <td data-label="Visa Type">PAR - Standard Processing</td>
                <td data-label="Processing Time">5 working days</td>
                <td data-label="Agent Rate"><strong>₹2,999</strong></td>
              </tr>
              <tr>
                <td data-label="Destination"><strong>Hong Kong</strong></td>
                <td data-label="Visa Type">PAR - Express Processing</td>
                <td data-label="Processing Time">2 working days</td>
                <td data-label="Agent Rate"><strong>₹4,999</strong></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- CTA -->
      <div class="card" style="text-align:center; padding:32px;">
        <h3 style="margin-bottom:8px;">Need a custom rate card?</h3>
        <p class="card-sub" style="margin-bottom:20px;">Contact our B2B team for volume pricing and custom commercial discussions.</p>
        <div class="cta-actions">
          <a href="mailto:partnerships@askvisa.in?subject=B2B%20Pricing%20Inquiry" class="btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            Email B2B Team
          </a>
          <a href="https://wa.me/917880789486?text=Hi%2C%20I%27d%20like%20to%20discuss%20B2B%20pricing" target="_blank" rel="noopener" class="btn-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            WhatsApp
          </a>
        </div>
      </div>

    </main>
  </div>
</body>
</html>
