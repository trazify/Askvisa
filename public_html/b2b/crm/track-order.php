<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();

$search = trim($_GET['search'] ?? '');
$result = ['orders' => [], 'total' => 0];

if ($search !== '') {
    $result = getAllOrders($agent['id'], [
        'search' => $search,
        'country' => '',
        'status' => '',
        'page' => 1,
    ]);
}

$currentPage = 'track';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Track Order — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>
<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <h2>Track Order</h2>
      </div>

      <!-- SEARCH -->
      <div class="card">
        <div class="card-head">
          <h3>Search Your Orders</h3>
        </div>
        <p class="card-sub">Enter an Order ID, customer name, or email to find the application status.</p>
        <form method="GET" class="track-form">
          <input type="text" name="search" placeholder="Order #, customer name, or email..." value="<?= htmlspecialchars($search) ?>" class="filter-input" style="flex:1; min-width:0;" autofocus>
          <div class="filter-actions">
            <button type="submit" class="btn-primary">Search</button>
            <?php if ($search !== ''): ?>
              <a href="track-order.php" class="btn-sm">Clear</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- RESULTS -->
      <?php if ($search !== ''): ?>
      <div class="card" style="padding:0; overflow:hidden;">
        <?php if (empty($result['orders'])): ?>
          <div class="empty" style="padding:40px;">
            No orders found for "<strong><?= htmlspecialchars($search) ?></strong>". Try a different search term.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order #</th>
                  <th>Customer</th>
                  <th>Country</th>
                  <th>Pax</th>
                  <th>Visa Status</th>
                  <th>Payment</th>
                  <th>Date</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($result['orders'] as $o): ?>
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
                  <td data-label="Visa Status"><?= statusBadge($o['visa_status']) ?></td>
                  <td data-label="Payment"><?= statusBadge($o['payment_status']) ?></td>
                  <td data-label="Date"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                  <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <!-- EMPTY STATE -->
      <div class="card" style="text-align:center; padding:48px 24px;">
        <div style="color:var(--muted); margin-bottom:16px;">
          <svg style="width:48px;height:48px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </div>
        <h3 style="margin-bottom:8px;">Search for any order</h3>
        <p class="card-sub" style="max-width:400px; margin:0 auto;">Enter an Order ID number, customer name, or email address above to track the application status.</p>
      </div>
      <?php endif; ?>

    </main>
  </div>
</body>
</html>
