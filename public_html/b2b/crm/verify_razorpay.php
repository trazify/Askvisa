<?php
/**
 * b2b/crm/verify_razorpay.php
 * Verifies Razorpay payment signature and marks the B2B order as paid.
 */
require_once __DIR__ . '/../auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$agent = getAgent();

$razorpayPaymentId = $_POST['razorpay_payment_id'] ?? '';
$razorpayOrderId   = $_POST['razorpay_order_id']   ?? '';
$razorpaySignature = $_POST['razorpay_signature']   ?? '';
$orderId           = intval($_POST['order_id']      ?? 0);

if (!$razorpayPaymentId || !$razorpayOrderId || !$razorpaySignature || !$orderId) {
    echo json_encode(['success' => false, 'message' => 'Missing required payment fields']);
    exit;
}

// ── Validate session binding (prevent payment swap attacks) ──────────────────
if (
    !isset($_SESSION['b2b_razorpay']['razorpay_order_id']) ||
    $_SESSION['b2b_razorpay']['razorpay_order_id'] !== $razorpayOrderId ||
    intval($_SESSION['b2b_razorpay']['order_id']) !== $orderId
) {
    echo json_encode(['success' => false, 'message' => 'Payment order mismatch. Possible tampering detected.']);
    exit;
}

// ── Verify Razorpay HMAC signature ───────────────────────────────────────────
require_once __DIR__ . '/../../config.php';
$rzpKeySecret      = RAZORPAY_KEY_SECRET;
$generatedSig      = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $rzpKeySecret);

if (!hash_equals($generatedSig, $razorpaySignature)) {
    error_log("B2B Razorpay signature mismatch for order $orderId");
    echo json_encode(['success' => false, 'message' => 'Payment verification failed. Invalid signature.']);
    exit;
}

// ── Signature valid — update DB ───────────────────────────────────────────────
$db   = getDB();

try {
    $db->beginTransaction();

    // Confirm the order belongs to this agent and is unpaid
    $stmt = $db->prepare('SELECT id, total_amount, currency, payment_status FROM visa_orders WHERE id = ? AND agent_id = ? FOR UPDATE');
    $stmt->execute([$orderId, $agent['id']]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Order not found or access denied');
    }

    if (strtolower($order['payment_status']) === 'paid') {
        // Already paid — idempotent success
        $db->rollBack();
        unset($_SESSION['b2b_razorpay']);
        echo json_encode(['success' => true, 'message' => 'Order already marked as paid', 'order_id' => $orderId]);
        exit;
    }

    // 1. Update order payment_status
    $upd = $db->prepare("UPDATE visa_orders SET payment_status = 'paid' WHERE id = ?");
    $upd->execute([$orderId]);

    // 2. Insert payment record
    $amount   = floatval($_SESSION['b2b_razorpay']['amount']);
    $currency = $_SESSION['b2b_razorpay']['currency'];

    $ins = $db->prepare("
        INSERT INTO payments (order_id, provider, provider_payment_id, amount, currency, status)
        VALUES (?, 'razorpay', ?, ?, ?, 'success')
    ");
    $ins->execute([$orderId, $razorpayPaymentId, $amount, $currency]);

    $db->commit();

    // Clear session data
    unset($_SESSION['b2b_razorpay']);

    echo json_encode([
        'success'  => true,
        'message'  => 'Payment verified successfully',
        'order_id' => $orderId,
    ]);
} catch (Exception $e) {
    $db->rollBack();
    error_log('B2B Razorpay verify error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Payment update error: ' . $e->getMessage()]);
}
