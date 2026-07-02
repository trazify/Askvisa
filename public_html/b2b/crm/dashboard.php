<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();
$stats = getAgentStats($agent['id']);
$recent = getRecentOrders($agent['id'], 10);
$countries = getCountries();
$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Dashboard — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>
<body>
  <div class="layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <h2>Dashboard</h2>
        <a href="new-order.php" class="btn-primary">+ New Application</a>
      </div>

      <!-- STATS -->
      <div class="stat-row">
        <a href="orders.php" class="stat-card">
          <div class="stat-num"><?= $stats['total'] ?></div>
          <div class="stat-label">Total Orders</div>
        </a>
        <a href="orders.php?status=initiated" class="stat-card stat-yellow">
          <div class="stat-num"><?= $stats['processing'] ?></div>
          <div class="stat-label">Processing</div>
        </a>
        <a href="orders.php?status=approved" class="stat-card stat-green">
          <div class="stat-num"><?= $stats['approved'] ?></div>
          <div class="stat-label">Approved</div>
        </a>
        <a href="orders.php?status=rejected" class="stat-card stat-red">
          <div class="stat-num"><?= $stats['rejected'] ?></div>
          <div class="stat-label">Rejected</div>
        </a>
      </div>

      <!-- RECENT ORDERS -->
      <div class="card">
        <div class="card-head">
          <h3>Recent Orders</h3>
          <a href="orders.php" class="link">View All →</a>
        </div>
        <?php if (empty($recent)): ?>
          <div class="empty">No orders yet. <a href="new-order.php">Create your first application</a>.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order #</th>
                  <th>Customer</th>
                  <th>Country</th>
                  <th>Pax</th>
                  <th>Status</th>
                  <th>Amount</th>
                  <th>Date</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $o): ?>
                <tr>
                  <td data-label="Order #"><strong>#<?= $o['id'] ?></strong></td>
                  <td data-label="Customer">
                    <?php 
                      $cust = $o['customer_name'] ?: $o['email'];
                      if (strlen($cust) > 30) {
                          $cust = substr($cust, 0, 27) . '...';
                      }
                      echo htmlspecialchars($cust);
                    ?>
                  </td>
                  <td data-label="Country"><?= htmlspecialchars($o['country_name']) ?></td>
                  <td data-label="Pax"><?= $o['applicant_count'] ?></td>
                  <td data-label="Status"><?= statusBadge($o['visa_status']) ?></td>
                  <td data-label="Amount"><?= $o['currency'] ?> <?= number_format($o['total_amount'], 2) ?></td>
                  <td data-label="Date"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                  <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

    </main>
  </div>
</body>
</html>

