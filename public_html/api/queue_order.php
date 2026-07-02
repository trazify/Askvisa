<?php

require '../db.php';

header("Content-Type: application/json");

/* ======================
   VALIDATE
====================== */

$order_id = $_POST['order_id'] ?? null;

if (!$order_id || !ctype_digit($order_id)) {

    echo json_encode([
        "success" => false,
        "error" => "Missing order id"
    ]);

    exit;
}

/* ======================
   FETCH ORDER
====================== */

$stmt = $pdo->prepare("
    SELECT
        vo.id,
        c.country_code
    FROM visa_orders vo
    JOIN countries c
        ON c.id = vo.country_id
    WHERE vo.id = ?
");

$stmt->execute([$order_id]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {

    echo json_encode([
        "success" => false,
        "error" => "Order not found"
    ]);

    exit;
}

/* ======================
   CHECK EXISTING QUEUE
====================== */

$q = $pdo->prepare("
    SELECT *
    FROM automation_queue
    WHERE order_id = ?
");

$q->execute([$order_id]);

$existing = $q->fetch(PDO::FETCH_ASSOC);

/* ======================
   IF FAILED → RETRY
====================== */

if ($existing) {

    // ONLY retry failed jobs
    if ($existing['status'] === 'failed') {

        $retry = $pdo->prepare("
            UPDATE automation_queue
            SET
                status = 'pending',
                assigned_bot = NULL
            WHERE order_id = ?
        ");

        $retry->execute([$order_id]);

        echo json_encode([
            "success" => true,
            "message" => "Retry queued"
        ]);

        exit;
    }

    // block everything else
    echo json_encode([
        "success" => false,
        "error" => "Already queued"
    ]);

    exit;
}

/* ======================
   INSERT NEW QUEUE
====================== */

$insert = $pdo->prepare("
    INSERT INTO automation_queue
    (
        order_id,
        country_code,
        status
    )
    VALUES
    (
        ?, ?, 'pending'
    )
");

$insert->execute([
    $order['id'],
    $order['country_code']
]);

echo json_encode([
    "success" => true
]);