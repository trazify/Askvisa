<?php

require '../db.php';

header("Content-Type: application/json");

/* ======================
   SECURITY
====================== */

$key = $_GET['key'] ?? '';
if (MOBILE_API_KEY === '' || !hash_equals(MOBILE_API_KEY, $key)) {

    http_response_code(403);

    echo json_encode([
        "error" => "Unauthorized"
    ]);

    exit;
}

/* ======================
   VALIDATE ORDER ID
====================== */

$order_id =
    $_GET['order_id'] ?? null;

if (
    !$order_id ||
    !ctype_digit($order_id)
) {

    echo json_encode([
        "error" => "Invalid order ID"
    ]);

    exit;
}

/* ======================
   FETCH ORDER
====================== */

$orderStmt = $pdo->prepare("
    SELECT
        vo.id,
        vo.created_at,
        c.country_code
    FROM visa_orders vo
    JOIN countries c
        ON c.id = vo.country_id
    WHERE vo.id = ?
    LIMIT 1
");

$orderStmt->execute([
    $order_id
]);

$order =
    $orderStmt->fetch(
        PDO::FETCH_ASSOC
    );

if (!$order) {

    echo json_encode([
        "error" => "Order not found"
    ]);

    exit;
}

/* ======================
   FETCH FIRST APPLICANT
====================== */

$appStmt = $pdo->prepare("
    SELECT
        id,
        applicant_no,
        applicant_email,
        applicant_phone
    FROM applicants
    WHERE order_id = ?
    ORDER BY applicant_no ASC
    LIMIT 1
");

$appStmt->execute([
    $order_id
]);

$applicant =
    $appStmt->fetch(
        PDO::FETCH_ASSOC
    );

if (!$applicant) {

    echo json_encode([
        "error" => "Applicant not found"
    ]);

    exit;
}

/* ======================
   FETCH IMPORTANT ANSWERS
====================== */

$ansStmt = $pdo->prepare("
    SELECT
        cq.label,
        aa.answer_text
    FROM applicant_answers aa
    JOIN country_questions cq
        ON cq.id = aa.question_id
    WHERE aa.applicant_id = ?
");

$ansStmt->execute([
    $applicant['id']
]);

$answers =
    $ansStmt->fetchAll(
        PDO::FETCH_ASSOC
    );

/* ======================
   HELPER
====================== */

function getAnswer($answers, $startsWith) {

    foreach ($answers as $a) {

        if (
            stripos(
                $a['label'],
                $startsWith
            ) === 0
        ) {

            return trim(
                $a['answer_text']
            );
        }
    }

    return "";
}

/* ======================
   EXTRACT REQUIRED DATA
====================== */

$firstName =
    getAnswer(
        $answers,
        "First Name"
    );

$familyName =
    getAnswer(
        $answers,
        "Family Name"
    );

$passport =
    getAnswer(
        $answers,
        "Passport No."
    );

/* ======================
   FINAL OUTPUT
====================== */

echo json_encode([
    "success" => true,

    "order_id" =>
        (int)$order['id'],

    "country" =>
        $order['country_code'],

    "submitted_at" =>
        $order['created_at'],

    "passport" =>
        $passport,

    "name" =>
        trim(
            $firstName . ' ' . $familyName
        ),

    "email" =>
        $applicant['applicant_email'],

    "phone" =>
        $applicant['applicant_phone']
],
JSON_PRETTY_PRINT);
