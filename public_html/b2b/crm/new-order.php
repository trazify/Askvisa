<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config_countries.php';
requireLogin();
$agent = getAgent();
$countries = getCountries();
$currentPage = 'new-order';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>New Application — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>

<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <main class="main">
      <div class="topbar">
        <h2>New Visa Application</h2>
      </div>

      <div class="new-order-wrap">
        <div class="card">
          <h3 style="margin-bottom:4px">Select Country</h3>
          <p class="card-sub">Choose a destination to start the visa application process.</p>

          <div class="country-list">
            <?php foreach ($countries as $c): ?>
              <?php
              $isManual = isManualCountry($c['country_name']);
              $url = $isManual 
                ? "manual-form.php?country=" . urlencode($c['country_name'])
                : "../../index.php?country=" . urlencode($c['country_name']) . "&source=b2b&agent_id=" . $agent['id'] . "&auto_open=chat";
              $target = $isManual ? "_self" : "_blank";
              ?>
              <a href="<?= $url ?>" target="<?= $target ?>" class="country-option">
                <span class="co-name"><?= htmlspecialchars($c['country_name']) ?></span>
                <span class="co-arrow">→</span>
              </a>
            <?php endforeach; ?>
          </div>

          <?php if (empty($countries)): ?>
            <div class="empty">No active countries available.</div>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3 style="margin-bottom:4px">How it works</h3>
          <p class="card-sub">Quick steps to process a visa application.</p>
          <ol class="steps-list">
            <li><strong>Select a country</strong> — Opens the visa application form</li>
            <li><strong>Fill applicant details</strong> — Name, passport, travel info</li>
            <li><strong>Upload documents</strong> — Passport scans, photos</li>
            <li><strong>Pay & submit</strong> — Payment processes the application</li>
            <li><strong>Track here</strong> — Order appears in your dashboard</li>
          </ol>
        </div>
      </div>
    </main>
  </div>
</body>
</html>