<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
$agent = getAgent();

$orderId = intval($_GET['id'] ?? 0);
$order = getOrderDetail($orderId, $agent['id']);
if (!$order) {
    header('Location: orders.php');
    exit;
}
$currentPage = 'orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Order #<?= $order['id'] ?> — <?= htmlspecialchars($agent['agency']) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
  <?php if (strtolower($order['payment_status'] ?? '') !== 'paid'): ?>
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <?php endif; ?>
</head>
<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <main class="main">
      <div class="topbar">
        <div>
          <a href="orders.php" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Back to Orders
          </a>
          <h2>Order #<?= $order['id'] ?></h2>
        </div>
      </div>

      <!-- ORDER HEADER -->
      <div class="detail-header">
        <div class="dh-item"><span class="dh-label">Country</span><span class="dh-value"><?= htmlspecialchars($order['country_name']) ?></span></div>
        <div class="dh-item"><span class="dh-label">Visa Status</span><span class="dh-value"><?= statusBadge($order['visa_status']) ?></span></div>
        <div class="dh-item"><span class="dh-label">Payment</span><span class="dh-value"><?= statusBadge($order['payment_status']) ?></span></div>
        <div class="dh-item"><span class="dh-label">Amount</span><span class="dh-value"><?= $order['currency'] ?> <?= number_format($order['total_amount'], 2) ?></span></div>
        <div class="dh-item"><span class="dh-label">Date</span><span class="dh-value"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span></div>
        <div class="dh-item"><span class="dh-label">Email</span><span class="dh-value"><?= htmlspecialchars($order['email']) ?></span></div>
      </div>

      <?php if (strtolower($order['payment_status'] ?? '') !== 'paid' && floatval($order['total_amount']) > 0): ?>
      <!-- PAY NOW BANNER -->
      <div class="pay-now-banner" id="payNowBanner">
        <div class="pay-now-info">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
          <div>
            <div class="pay-now-title">Payment Pending</div>
            <div class="pay-now-sub">Complete payment of <strong><?= htmlspecialchars($order['currency'] ?: 'INR') ?> <?= number_format($order['total_amount'], 2) ?></strong> via Razorpay to process this application.</div>
          </div>
        </div>
        <button
          id="payNowBtn"
          class="btn-pay-now"
          data-order-id="<?= $order['id'] ?>"
          data-amount="<?= htmlspecialchars($order['total_amount']) ?>"
          data-currency="<?= htmlspecialchars($order['currency'] ?: 'INR') ?>"
          data-email="<?= htmlspecialchars($order['email'] ?? '') ?>"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          Pay <?= htmlspecialchars($order['currency'] ?: 'INR') ?> <?= number_format($order['total_amount'], 2) ?>
        </button>
      </div>
      <?php endif; ?>

      <!-- APPLICANTS -->
      <?php foreach ($order['applicants'] as $app): ?>
      <div class="card">
        <div class="card-head">
          <h3>Applicant #<?= $app['applicant_no'] ?></h3>
          <?= statusBadge($app['visa_status']) ?>
        </div>
        <table class="detail-table">
          <?php foreach ($app['answers'] as $ans): ?>
          <tr>
            <td class="dt-label"><?= htmlspecialchars($ans['label']) ?></td>
            <td>
              <?php if ($ans['field_type'] === 'file'): ?>
                <em>(File uploaded)</em>
              <?php else: ?>
                <?= htmlspecialchars($ans['answer_text']) ?>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>

        <?php if (!empty($app['files'])): ?>
        <div class="files-section">
          <h4>Uploaded Documents</h4>
          <div class="files-list">
            <?php foreach ($app['files'] as $file): ?>
              <a href="fetch_document.php?file_id=<?= (int)$file['id'] ?>" class="file-item">
                <span>— <?= htmlspecialchars(basename($file['file_path'])) ?></span>
                <span class="file-type"><?= htmlspecialchars($file['file_type']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>

      <!-- PAYMENT -->
      <?php if ($order['payment']): ?>
      <div class="card">
        <div class="card-head"><h3>Payment Details</h3></div>
        <table class="detail-table">
          <tr><td class="dt-label">Provider</td><td><?= htmlspecialchars($order['payment']['provider']) ?></td></tr>
          <tr><td class="dt-label">Payment ID</td><td><?= htmlspecialchars($order['payment']['provider_payment_id']) ?></td></tr>
          <tr><td class="dt-label">Amount</td><td><?= $order['payment']['currency'] ?> <?= number_format($order['payment']['amount'], 2) ?></td></tr>
          <tr><td class="dt-label">Status</td><td><?= statusBadge($order['payment']['status']) ?></td></tr>
          <tr><td class="dt-label">Date</td><td><?= date('d M Y, h:i A', strtotime($order['payment']['created_at'])) ?></td></tr>
        </table>
      </div>
      <?php endif; ?>
    </main>
  </div>

<?php if (strtolower($order['payment_status'] ?? '') !== 'paid' && floatval($order['total_amount']) > 0): ?>
<script>
(function () {
  const btn = document.getElementById('payNowBtn');
  if (!btn) return;

  btn.addEventListener('click', async function () {
    btn.disabled = true;
    btn.textContent = 'Creating payment…';

    try {
      // Step 1: Create Razorpay order on server
      const res = await fetch('create_razorpay_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_id: parseInt(btn.dataset.orderId) })
      });
      const data = await res.json();

      if (!data.success) {
        alert('Error: ' + (data.message || 'Could not initiate payment.'));
        resetBtn();
        return;
      }

      // Step 2: Open Razorpay checkout
      const options = {
        key:        data.key,
        amount:     Math.round(data.amount * 100), // paise
        currency:   data.currency,
        name:       'AskVisa B2B',
        description: 'Visa Application Payment — Order #' + data.order_id,
        order_id:   data.razorpay_order_id,
        prefill: {
          email: data.customer_email || ''
        },
        theme: { color: '#dc2626' },

        handler: async function (response) {
          btn.textContent = 'Verifying payment…';
          btn.disabled = true;

          // Step 3: Verify with server
          const form = new FormData();
          form.append('razorpay_payment_id', response.razorpay_payment_id);
          form.append('razorpay_order_id',   response.razorpay_order_id);
          form.append('razorpay_signature',  response.razorpay_signature);
          form.append('order_id',            data.order_id);

          const verifyRes = await fetch('verify_razorpay.php', {
            method: 'POST',
            body:   form
          });
          const verifyData = await verifyRes.json();

          if (verifyData.success) {
            // Reload page to show updated payment status
            window.location.reload();
          } else {
            alert('Payment verification failed: ' + (verifyData.message || 'Please contact support.'));
            resetBtn();
          }
        },

        modal: {
          ondismiss: function () {
            resetBtn();
          }
        }
      };

      const rzp = new Razorpay(options);

      rzp.on('payment.failed', function (response) {
        alert('Payment failed: ' + (response.error.description || 'Unknown error'));
        resetBtn();
      });

      rzp.open();

    } catch (err) {
      console.error(err);
      alert('An unexpected error occurred. Please try again.');
      resetBtn();
    }

    function resetBtn () {
      btn.disabled = false;
      btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg> Pay ${btn.dataset.currency} ${parseFloat(btn.dataset.amount).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
    }
  });
})();
</script>
<?php endif; ?>

</body>
</html>


