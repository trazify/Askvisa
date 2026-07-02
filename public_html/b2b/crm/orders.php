<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();
$countries = getCountries();

$filters = [
    'country' => $_GET['country'] ?? '',
    'status'  => $_GET['status'] ?? '',
    'search'  => $_GET['search'] ?? '',
    'page'    => $_GET['page'] ?? 1,
];
$result = getAllOrders($agent['id'], $filters);
$currentPage = 'orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>All Orders — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
</head>
<body>
  <div class="layout">
    <!-- SIDEBAR -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main">
      <div class="topbar">
        <h2>All Orders <span class="count">(<?= $result['total'] ?>)</span></h2>
        <a href="new-order.php" class="btn-primary">+ New Application</a>
      </div>

      <!-- FILTERS -->
      <div class="filter-bar">
        <form method="GET" class="filter-form">
          <input type="text" name="search" placeholder="Search by Order # or Email..." value="<?= htmlspecialchars($filters['search']) ?>" class="filter-input">
          <select name="country" class="filter-select">
            <option value="">All Countries</option>
            <?php foreach ($countries as $c): ?>
              <option value="<?= $c['id'] ?>" <?= $filters['country'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['country_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="status" class="filter-select">
            <option value="">All Statuses</option>
            <option value="initiated" <?= $filters['status'] === 'initiated' ? 'selected' : '' ?>>Initiated</option>
            <option value="in_review" <?= $filters['status'] === 'in_review' ? 'selected' : '' ?>>In Review</option>
            <option value="approved" <?= $filters['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
          <div class="filter-actions">
            <button type="submit" class="btn-filter">Filter</button>
            <?php if ($filters['search'] || $filters['country'] || $filters['status']): ?>
              <a href="orders.php" class="btn-clear">Clear</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- TABLE -->
      <div class="card" style="padding:0">
        <?php if (empty($result['orders'])): ?>
          <div class="empty" style="padding:32px">No orders found.</div>
        <?php else: ?>
          <table class="data-table">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>Country</th>
                <th>Pax</th>
                <th>Visa Status</th>
                <th>Payment</th>
                <th>Amount</th>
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
                <td data-label="Amount"><?= $o['currency'] ?> <?= number_format($o['total_amount'], 2) ?></td>
                <td data-label="Date"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn-sm">View</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <!-- PAGINATION -->
          <?php if ($result['pages'] > 1): ?>
          <div class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
              <a href="?<?= http_build_query(array_merge($filters, ['page' => $i])) ?>" class="pg-btn <?= $i == $result['page'] ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
</body>
</html>
