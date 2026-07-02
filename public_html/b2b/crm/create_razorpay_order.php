<?php
/**
 * b2b/crm/create_razorpay_order.php
 * Creates a Razorpay payment order for an existing B2B visa order.
 * The order must belong to the logged-in agent and must NOT be already paid.
 */
require_once __DIR__ . '/../auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$agent  = getAgent();
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$orderId = intval($input['order_id'] ?? 0);

if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

// Load the order — ensure it belongs to this agent
$db    = getDB();
$stmt  = $db->prepare('SELECT * FROM visa_orders WHERE id = ? AND agent_id = ?');
$stmt->execute([$orderId, $agent['id']]);
$order = $stmt->fetch();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

if (strtolower($order['payment_status'] ?? '') === 'paid') {
    echo json_encode(['success' => false, 'message' => 'Order is already paid']);
    exit;
}

$amount   = floatval($order['total_amount']);
$currency = strtoupper($order['currency'] ?: 'INR');

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment amount']);
    exit;
}

// ── Razorpay credentials from config ────────────────────────────────────────
require_once __DIR__ . '/../../config.php';
$rzpKeyId     = RAZORPAY_KEY_ID;
$rzpKeySecret = RAZORPAY_KEY_SECRET;

// ── Create Razorpay order via REST API ───────────────────────────────────────
$receipt = 'B2B_' . $orderId . '_' . time();

$payload = [
    'amount'          => intval(round($amount * 100)), // paise
    'currency'        => $currency,
    'receipt'         => $receipt,
    'payment_capture' => 1,
    'notes'           => [
        'b2b_order_id' => $orderId,
        'agent_id'     => $agent['id'],
        'type'         => 'b2b_visa',
    ],
];

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($rzpKeyId . ':' . $rzpKeySecret),
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($httpCode !== 200) {
    error_log("B2B Razorpay API Error: HTTP $httpCode — $response — $curlErr");
    echo json_encode(['success' => false, 'message' => 'Failed to initiate payment. Please try again.']);
    exit;
}

$rzpData = json_decode($response, true);

// Store Razorpay order ID in session so verify step can validate it
$_SESSION['b2b_razorpay'] = [
    'razorpay_order_id' => $rzpData['id'],
    'order_id'          => $orderId,
    'amount'            => $amount,
    'currency'          => $currency,
];

echo json_encode([
    'success'           => true,
    'razorpay_order_id' => $rzpData['id'],
    'amount'            => $amount,
    'currency'          => $currency,
    'key'               => $rzpKeyId,
    'order_id'          => $orderId,
    'customer_email'    => $order['email'] ?? '',
]);
