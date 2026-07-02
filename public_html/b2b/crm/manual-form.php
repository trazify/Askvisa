<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config_countries.php';
$currentPage = 'new-order';
requireLogin();

$agent = getAgent();
$db = getDB();

$requested_country = trim($_GET['country'] ?? '');
if (!isManualCountry($requested_country)) {
    header('Location: new-order.php');
    exit;
}

$c_stmt = $db->prepare("SELECT * FROM countries WHERE country_name LIKE ? AND is_active = 1 LIMIT 1");
$c_stmt->execute(["%$requested_country%"]);
$country = $c_stmt->fetch();
if (!$country) die("Error: Requested country is not active in the system.");
$country_id   = $country['id'];
$country_name = $country['country_name'];

if ($country_name === 'Singapore') {
    $new_types = [
        ['name' => 'Tourist Visa - Bangalore Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '7 working days'],
        ['name' => 'Business Visa - Delhi Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '6 working days'],
        ['name' => 'Singapore - Arrival Card', 'price' => 590.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '1 working day'],
        ['name' => 'Tourist Visa - Delhi Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '6 working days'],
        ['name' => 'Tourist Visa - Kolkata Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '8 working days'],
        ['name' => 'Business Visa - Kolkata Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '8 working days'],
        ['name' => 'Tourist Visa - Mumbai Jurisdiction', 'price' => 3516.00, 'currency' => 'INR', 'description' => 'Visa validity: Decided by embassy', 'processing_time' => '10 working days']
    ];
} elseif ($country_name === 'Vietnam') {
    $new_types = [
        ['name' => 'Tourist Visa - Single Entry', 'price' => 2648.00, 'currency' => 'INR', 'description' => 'Visa validity: 90 days post issue', 'processing_time' => '5 working days'],
        ['name' => 'Tourist Visa - 2 Days (Express)', 'price' => 4999.00, 'currency' => 'INR', 'description' => 'Visa validity: 90 days post issue', 'processing_time' => '2 working days'],
        ['name' => 'Tourist Visa - 1 Day (Express)', 'price' => 6999.00, 'currency' => 'INR', 'description' => 'Visa validity: 90 days post issue', 'processing_time' => '1 working day'],
        ['name' => 'Tourist Visa (Same Day Express) - Apply before 1pm', 'price' => 14770.00, 'currency' => 'INR', 'description' => 'Visa validity: 90 days post issue', 'processing_time' => '1 working day']
    ];
} elseif ($country_name === 'Dubai (UAE)' || $country_name === 'Dubai') {
    $new_types = [
        ['name' => 'Tourist Visa - 30 Days (Single Entry)', 'price' => 7129.00, 'currency' => 'INR', 'description' => 'Visa validity: 60 days post issue', 'processing_time' => '4 working days'],
        ['name' => 'Tourist Visa - Express - 30 Days (Single Entry)', 'price' => 8400.00, 'currency' => 'INR', 'description' => 'Visa validity: 60 days post issue', 'processing_time' => '2 working days'],
        ['name' => 'Tourist Visa - Superfast - 30 Days (Single Entry)', 'price' => 16000.00, 'currency' => 'INR', 'description' => 'Visa validity: 60 days post issue', 'processing_time' => '1 working day']
    ];
} elseif (stripos($country_name, 'Hong Kong') !== false) {
    $new_types = [
        ['name' => 'Hong Kong PAR - Standard Processing', 'price' => 2999.00, 'currency' => 'INR', 'description' => 'Pre-Arrival Registration (PAR) for Hong Kong. Validity decided by HKID authority.', 'processing_time' => '5 working days'],
        ['name' => 'Hong Kong PAR - Express Processing', 'price' => 4999.00, 'currency' => 'INR', 'description' => 'Pre-Arrival Registration (PAR) for Hong Kong. Validity decided by HKID authority.', 'processing_time' => '2 working days'],
    ];
} elseif ($country_name === 'Thailand') {
    $new_types = [
        ['name' => 'Visa on Arrival (VOA)', 'price' => 5000.00, 'currency' => 'INR', 'description' => 'Thailand Visa on Arrival – 2,000 THB govt fee. Pay at airport on arrival.', 'processing_time' => 'On Arrival'],
        ['name' => 'Tourist e-Visa (Single Entry)', 'price' => 6200.00, 'currency' => 'INR', 'description' => 'Thailand Tourist e-Visa – 2,500 THB govt fee. Single Entry, 60-day stay.', 'processing_time' => '3-4 working days'],
        ['name' => 'Business Visa (Non-Immigrant B, Single Entry)', 'price' => 6200.00, 'currency' => 'INR', 'description' => 'Thailand Business Visa – 2,500 THB govt fee. Single Entry.', 'processing_time' => '5-7 working days'],
        ['name' => 'Thailand Digital Arrival Card (TDAC)', 'price' => 100.00, 'currency' => 'INR', 'description' => 'Mandatory Thailand Digital Arrival Card – FREE govt fee. Service charge only.', 'processing_time' => 'Instant'],
    ];
} else {
    $new_types = null;
}

if ($new_types !== null) {
    $vt_check = $db->prepare("SELECT id, name, price FROM visa_types WHERE country_id = ? ORDER BY id");
    $vt_check->execute([$country_id]);
    $existing = $vt_check->fetchAll(PDO::FETCH_ASSOC);

    $needs_migration = (count($existing) !== count($new_types));
    if (!$needs_migration && count($existing) > 0) {
        if (floatval($existing[0]['price']) != floatval($new_types[0]['price']) || $existing[0]['name'] !== $new_types[0]['name']) {
            $needs_migration = true;
        }
    }

    if ($needs_migration) {
        try {
            $db->beginTransaction();
            for ($i = 0; $i < count($new_types); $i++) {
                $data = $new_types[$i];
                if (isset($existing[$i])) {
                    $id = $existing[$i]['id'];
                    $update_stmt = $db->prepare("UPDATE visa_types SET name = ?, price = ?, currency = ?, description = ?, processing_time = ? WHERE id = ?");
                    $update_stmt->execute([
                        $data['name'],
                        $data['price'],
                        $data['currency'],
                        $data['description'],
                        $data['processing_time'],
                        $id
                    ]);
                } else {
                    $insert_stmt = $db->prepare("INSERT INTO visa_types (country_id, name, price, currency, description, processing_time) VALUES (?, ?, ?, ?, ?, ?)");
                    $insert_stmt->execute([
                        $country_id,
                        $data['name'],
                        $data['price'],
                        $data['currency'],
                        $data['description'],
                        $data['processing_time']
                    ]);
                }
            }
            if (count($existing) > count($new_types)) {
                for ($i = count($new_types); $i < count($existing); $i++) {
                    $id = $existing[$i]['id'];
                    try {
                        $delete_stmt = $db->prepare("DELETE FROM visa_types WHERE id = ?");
                        $delete_stmt->execute([$id]);
                    } catch (PDOException $e) {
                        $rename_stmt = $db->prepare("UPDATE visa_types SET name = CONCAT(name, ' (Deprecated)') WHERE id = ?");
                        $rename_stmt->execute([$id]);
                    }
                }
            }
            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    }
}

$isHongKong = stripos($country_name, 'Hong Kong') !== false;

$vt_stmt = $db->prepare("SELECT id, name, price, currency, processing_time FROM visa_types WHERE country_id = ?");
$vt_stmt->execute([$country_id]);
$visa_types = $vt_stmt->fetchAll();

$q_stmt = $db->prepare("SELECT * FROM country_questions WHERE country_id = ? ORDER BY sort_order ASC");
$q_stmt->execute([$country_id]);
$questions = $q_stmt->fetchAll();

/* ── AJAX: Create Razorpay order ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_razorpay') {
    header('Content-Type: application/json');
    $visa_type_id = intval($_POST['visa_type_id'] ?? 0);
    $selected_visa_type = null;
    foreach ($visa_types as $vt) {
        if ((int)$vt['id'] === $visa_type_id) { $selected_visa_type = $vt; break; }
    }
    if (!$selected_visa_type) { echo json_encode(['success'=>false,'message'=>'Invalid visa type']); exit; }

    $amount   = floatval($selected_visa_type['price']);
    $currency = strtoupper($selected_visa_type['currency'] ?: 'INR');
    $email    = trim($_POST['email'] ?? '');

    require_once __DIR__ . '/../../config.php';
    $receipt = 'B2B_' . time() . '_' . $agent['id'];
    $payload = ['amount'=>intval(round($amount*100)),'currency'=>$currency,'receipt'=>$receipt,'payment_capture'=>1,'notes'=>['type'=>'b2b_manual','agent_id'=>$agent['id']]];

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Basic '.base64_encode(RAZORPAY_KEY_ID.':'.RAZORPAY_KEY_SECRET)]]);
    $response = curl_exec($ch); $httpCode = curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);

    if ($httpCode !== 200) { error_log("B2B Razorpay Error: $httpCode $response"); echo json_encode(['success'=>false,'message'=>'Could not initiate payment.']); exit; }
    $rzpData = json_decode($response, true);
    $_SESSION['b2b_manual_razorpay'] = ['razorpay_order_id'=>$rzpData['id'],'amount'=>$amount,'currency'=>$currency,'visa_type_id'=>$visa_type_id];
    echo json_encode(['success'=>true,'razorpay_order_id'=>$rzpData['id'],'amount'=>$amount,'currency'=>$currency,'key'=>RAZORPAY_KEY_ID,'customer_email'=>$email,'country_name'=>$country_name]);
    exit;
}

/* ── AJAX: Verify payment + save order ───────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_and_save') {
    header('Content-Type: application/json');

    // Bypass signature verification for localhost local testing
    $isLocalhost = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
    if ($isLocalhost && isset($_POST['bypass_payment'])) {
        $_SESSION['b2b_manual_razorpay'] = [
            'razorpay_order_id' => $_POST['razorpay_order_id'],
            'amount' => 10,
            'currency' => 'INR',
            'visa_type_id' => intval($_POST['visa_type_id'] ?? 1)
        ];
        require_once __DIR__ . '/../../config.php';
        $_POST['razorpay_signature'] = hash_hmac('sha256', $_POST['razorpay_order_id'].'|'.$_POST['razorpay_payment_id'], RAZORPAY_KEY_SECRET);
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success'=>false,'message'=>'CSRF token invalid.']); exit;
    }

    $razorpayPaymentId = $_POST['razorpay_payment_id'] ?? '';
    $razorpayOrderId   = $_POST['razorpay_order_id']   ?? '';
    $razorpaySignature = $_POST['razorpay_signature']  ?? '';

    if (!isset($_SESSION['b2b_manual_razorpay']['razorpay_order_id']) || $_SESSION['b2b_manual_razorpay']['razorpay_order_id'] !== $razorpayOrderId) {
        echo json_encode(['success'=>false,'message'=>'Payment order mismatch.']); exit;
    }

    require_once __DIR__ . '/../../config.php';
    $generatedSig = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, RAZORPAY_KEY_SECRET);
    if (!hash_equals($generatedSig, $razorpaySignature)) {
        echo json_encode(['success'=>false,'message'=>'Signature verification failed.']); exit;
    }

    // Collect ALL posted fields
    $f = fn($k) => trim($_POST[$k] ?? '');
    $full_name        = $f('full_name');
    $first_name       = $f('first_name');
    $last_name        = $f('last_name');
    $dob              = $f('dob');
    $gender           = $f('gender');
    $marital_status   = $f('marital_status');
    $place_of_birth   = $f('place_of_birth');
    $country_of_birth = $f('country_of_birth');
    $nationality      = $f('nationality');
    $religion         = $f('religion');
    $occupation       = $f('occupation');
    $employer_name    = $f('employer_name');
    $email            = $f('email');
    $phone            = $f('phone');
    $address_line1    = $f('address_line1');
    $address_city     = $f('address_city');
    $address_state    = $f('address_state');
    $address_zip      = $f('address_zip');
    $address_country  = $f('address_country');
    $passport_number  = $f('passport_number');
    $passport_type    = $f('passport_type');
    $passport_country = $f('passport_country');
    $passport_issue   = $f('passport_issue');
    $passport_expiry  = $f('passport_expiry');
    $visa_type_id     = intval($_POST['visa_type_id'] ?? 0);
    $purpose_of_visit = $f('purpose_of_visit');
    $arrival_date     = $f('arrival_date');
    $departure_date   = $f('departure_date');
    $duration_of_stay = $f('duration_of_stay');
    $hotel_name       = $f('hotel_name');
    $hotel_city       = $f('hotel_city');
    $hotel_address    = $f('hotel_address');
    $arrival_flight   = $f('arrival_flight');
    $departure_flight = $f('departure_flight');
    $travel_history   = $f('travel_history');
    $prev_visa_refusal = $f('prev_visa_refusal');
    $prev_visa_refusal_details = $f('prev_visa_refusal_details');
    $emergency_name   = $f('emergency_name');
    $emergency_phone  = $f('emergency_phone');
    $emergency_relation = $f('emergency_relation');
    $priority_level   = $f('priority_level') ?: 'Regular';
    $internal_notes   = $f('internal_notes');
    $agent_remarks    = $f('agent_remarks');

    $display_name = $first_name && $last_name ? "$first_name $last_name" : ($full_name ?: "$first_name $last_name");

    $selected_visa_type = null;
    foreach ($visa_types as $vt) {
        if ((int)$vt['id'] === $visa_type_id) { $selected_visa_type = $vt; break; }
    }
    if (!$selected_visa_type || empty($email) || empty($phone)) {
        echo json_encode(['success'=>false,'message'=>'Missing required fields.']); exit;
    }

    try {
        $db->beginTransaction();
        $total_amount   = floatval($selected_visa_type['price']);
        $currency       = $selected_visa_type['currency'];
        $visa_type_name = $selected_visa_type['name'];
        $processing_time= $selected_visa_type['processing_time'];

        $order_stmt = $db->prepare("INSERT INTO visa_orders (country_id, visa_type_id, visa_type, processing_time, email, phone, total_amount, currency, payment_status, visa_status, agent_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'paid', 'initiated', ?)");
        $order_stmt->execute([$country_id,$visa_type_id,$visa_type_name,$processing_time,$email,$phone,$total_amount,$currency,$agent['id']]);
        $real_order_id = $db->lastInsertId();

        $pay_stmt = $db->prepare("INSERT INTO payments (order_id, provider, provider_payment_id, amount, currency, status) VALUES (?, 'razorpay', ?, ?, ?, 'success')");
        $pay_stmt->execute([$real_order_id,$razorpayPaymentId,$total_amount,$currency]);

        $app_stmt = $db->prepare("INSERT INTO applicants (order_id, applicant_no, applicant_email, applicant_phone, visa_status) VALUES (?, 1, ?, ?, 'submitted')");
        $app_stmt->execute([$real_order_id,$email,$phone]);
        $applicant_id = $db->lastInsertId();

        // Comprehensive field map — covers all DB field_key variants
        $field_map = [
            'full_name'              => $display_name ?: $full_name,
            'first_name'             => $first_name ?: explode(' ', $full_name)[0],
            'last_name'              => $last_name ?: (strpos($full_name,' ')!==false ? substr($full_name,strpos($full_name,' ')+1) : ''),
            'date_of_birth'          => $dob,
            'dob'                    => $dob,
            'gender'                 => $gender,
            'marital_status'         => $marital_status,
            'place_of_birth'         => $place_of_birth,
            'country_of_birth'       => $country_of_birth,
            'nationality'            => $nationality,
            'religion'               => $religion,
            'occupation'             => $occupation,
            'employer_name'          => $employer_name,
            'email'                  => $email,
            'email_address'          => $email,
            'phone'                  => $phone,
            'mobile_number'          => $phone,
            'address_line1'          => $address_line1,
            'address_city'           => $address_city,
            'address_state'          => $address_state,
            'address_zip'            => $address_zip,
            'address_country'        => $address_country,
            'passport_number'        => $passport_number,
            'passport_type'          => $passport_type,
            'passport_country'       => $passport_country,
            'passport_issue_date'    => $passport_issue,
            'passport_expiry_date'   => $passport_expiry,
            'visa_type'              => $visa_type_name,
            'purpose_of_visit'       => $purpose_of_visit,
            'arrival_date'           => $arrival_date,
            'date_of_entry'          => $arrival_date,
            'departure_date'         => $departure_date,
            'date_of_exit'           => $departure_date,
            'duration_of_stay'       => $duration_of_stay,
            'hotel_name'             => $hotel_name,
            'hotel_city'             => $hotel_city,
            'hotel_address'          => $hotel_address,
            'arrival_flight'         => $arrival_flight,
            'departure_flight'       => $departure_flight,
            'travel_history'         => $travel_history,
            'prev_visa_refusal'      => $prev_visa_refusal,
            'prev_visa_refusal_details' => $prev_visa_refusal_details,
            'emergency_name'         => $emergency_name,
            'emergency_phone'        => $emergency_phone,
            'emergency_relation'     => $emergency_relation,
            // Hong Kong PAR fields
            'hk_alias_on_passport'        => $f('hk_alias_on_passport'),
            'hk_alias_surname'            => $f('hk_alias_surname'),
            'hk_alias_given_name'         => $f('hk_alias_given_name'),
            'hk_prev_name_used'           => $f('hk_prev_name_used'),
            'hk_prev_surname'             => $f('hk_prev_surname'),
            'hk_prev_given_name'          => $f('hk_prev_given_name'),
            'hk_passport_issue_city'      => $f('hk_passport_issue_city'),
            'hk_visited_hk_3years'        => $f('hk_visited_hk_3years'),
            'hk_prev_passport_numbers'    => $f('hk_prev_passport_numbers'),
            'hk_hk_visit_history'         => $f('hk_hk_visit_history'),
            'hk_visited_foreign_3years'   => $f('hk_visited_foreign_3years'),
            'hk_foreign_travel_history'   => $f('hk_foreign_travel_history'),
            'hk_employment_sector'        => $f('hk_employment_sector'),
            'hk_company_school_name'      => $f('hk_company_school_name'),
            'hk_company_address'          => $f('hk_company_address'),
            'hk_company_phone'            => $f('hk_company_phone'),
            'hk_hotel_reservation_no'     => $f('hk_hotel_reservation_no'),
            'hk_travel_funds'             => $f('hk_travel_funds'),
            'hk_local_contact'            => $f('hk_local_contact'),
            'hk_local_contact_name'       => $f('hk_local_contact_name'),
            'hk_local_contact_relation'   => $f('hk_local_contact_relation'),
            'hk_local_contact_address'    => $f('hk_local_contact_address'),
            'hk_local_contact_phone'      => $f('hk_local_contact_phone'),
            'hk_bg_hardship'              => $f('hk_bg_hardship'),
            'hk_bg_arrested'              => $f('hk_bg_arrested'),
            'hk_bg_convicted'             => $f('hk_bg_convicted'),
            'hk_bg_visa_refused'          => $f('hk_bg_visa_refused'),
            'hk_bg_entry_refused'         => $f('hk_bg_entry_refused'),
            'hk_bg_deported'              => $f('hk_bg_deported'),
            'hk_bg_terrorism'             => $f('hk_bg_terrorism'),
            'hk_security_question'        => $f('hk_security_question'),
            'hk_security_answer'          => $f('hk_security_answer'),
        ];

        $ans_stmt = $db->prepare("INSERT INTO applicant_answers (order_id, applicant_id, question_id, answer_type, answer_text) VALUES (?, ?, ?, ?, ?)");
        foreach ($questions as $q) {
            if ($q['field_type'] === 'file') continue;
            $answer = $field_map[$q['field_key']] ?? trim($_POST[$q['field_key']] ?? '');
            $ans_stmt->execute([$real_order_id,$applicant_id,$q['id'],$q['field_type'],$answer]);
        }

        $db->commit();
        unset($_SESSION['b2b_manual_razorpay']);
        echo json_encode(['success'=>true,'order_id'=>$real_order_id,'applicant_id'=>$applicant_id]);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('B2B form save: '.$e->getMessage());
        echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
    }
}
/* ── AJAX: Upload Passport Image (called after payment + order creation) ──── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_passport') {
    header('Content-Type: application/json');

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF invalid.']); exit;
    }

    $order_id    = intval($_POST['order_id'] ?? 0);
    $applicant_id = intval($_POST['applicant_id'] ?? 0);

    // Verify the order belongs to this agent
    $chk = $db->prepare('SELECT id FROM visa_orders WHERE id = ? AND agent_id = ? LIMIT 1');
    $chk->execute([$order_id, $agent['id']]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']); exit;
    }

    if (empty($_FILES['passport_image']) || $_FILES['passport_image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file received or upload error.']); exit;
    }

    $file     = $_FILES['passport_image'];
    $allowed  = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowed, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, PDF allowed.']); exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) { // 5 MB
        echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB allowed.']); exit;
    }

    // Build storage path: gov_id/hk_passports/order_{id}/
    $baseDir   = dirname($_SERVER['DOCUMENT_ROOT']) . DIRECTORY_SEPARATOR . 'gov_id';
    $subDir    = 'hk_passports' . DIRECTORY_SEPARATOR . 'order_' . $order_id;
    $targetDir = $baseDir . DIRECTORY_SEPARATOR . $subDir;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0750, true);
    }

    $ext      = $mimeType === 'application/pdf' ? 'pdf' : 'jpg';
    $fileName = 'passport_' . $applicant_id . '_' . time() . '.' . $ext;
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
    $relPath  = $subDir . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save file. Check server permissions.']); exit;
    }

    // Insert into applicant_files
    try {
        $ins = $db->prepare('INSERT INTO applicant_files (applicant_id, file_path, file_type, label) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE file_path = VALUES(file_path)');
        $ins->execute([$applicant_id, $relPath, $mimeType, 'Passport Image']);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<?php
// Re-open PHP for the rest of the handlers (already at end of verify_and_save block)
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>New Visa Application — <?= htmlspecialchars($country_name) ?></title>
  <link rel="stylesheet" href="styles.css?v=13">
  <script src="script.js?v=12" defer></script>
  <script src="manual-form.js" defer></script>
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <style>
    /* ── File Upload Custom Styling ── */
    .file-upload-wrap {
      position: relative;
      width: 100%;
      margin-top: 8px;
    }
    .file-input-hidden {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      border: 0;
    }
    .file-upload-label {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 32px 20px;
      background: var(--slate-50);
      border: 2px dashed var(--slate-300);
      border-radius: var(--radius-md);
      cursor: pointer;
      text-align: center;
      transition: all var(--duration) var(--ease);
      box-shadow: var(--shadow-xs);
    }
    .file-upload-label:hover {
      background: var(--red-light);
      border-color: var(--red);
    }
    .file-upload-wrap.input-error .file-upload-label {
      border-color: #ef4444;
      background: rgba(239, 68, 68, 0.03);
    }
    .file-upload-wrap .error-msg {
      display: block;
      color: #ef4444;
      font-size: 0.78rem;
      margin-top: 8px;
      font-weight: 500;
      text-align: left;
    }
    .passport-info-note {
      display: flex;
      gap: 10px;
      padding: 14px 18px;
      background: rgba(220, 38, 38, 0.03);
      border-left: 3px solid var(--red);
      border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
      font-size: 0.84rem;
      color: var(--text-secondary);
      line-height: 1.55;
      margin-top: 16px;
    }
    .passport-info-note svg {
      margin-top: 2px;
    }
  </style>
</head>
<body>
  <div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main">
      <div class="topbar">
        <div>
          <a href="new-order.php" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Cancel
          </a>
          <h2>New Visa Application — <span style="color:var(--red);font-weight:800;"><?= htmlspecialchars($country_name) ?></span></h2>
        </div>
      </div>

      <!-- STEPPER -->
      <div class="stepper">
        <?php
        $steps = $isHongKong
            ? ['Personal Info','Travel Info','Passport','Accommodation','HK PAR Details','Review & Pay']
            : ['Personal Info','Travel Info','Passport','Accommodation','Review & Pay'];
        foreach ($steps as $i => $label):
          $n = $i + 1;
        ?>
        <div class="step-indicator <?= $n===1?'active':'' ?>" id="stepIndicator<?= $n ?>">
          <div class="step-circle"><?= $n ?></div>
          <span class="step-label"><?= $label ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <div id="formErrors" class="alert alert-error" style="display:none;"></div>

      <div class="card">
        <form id="manualVisaForm" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token()) ?>">
          <input type="hidden" name="action" value="verify_and_save">

          <!-- ═══ STEP 1: PERSONAL INFORMATION ═══ -->
          <div class="form-step active" id="formStep1">
            <h3 class="step-title">Personal Information</h3>
            <p class="card-sub">Enter the applicant's personal details exactly as on the passport.</p>

            <div class="form-section-label">Identity</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="first_name">First Name <span class="req">*</span></label>
                <input type="text" id="first_name" name="first_name" class="form-input" placeholder="e.g. Rajesh" required>
              </div>
              <div class="field-wrap">
                <label for="last_name">Last Name <span class="req">*</span></label>
                <input type="text" id="last_name" name="last_name" class="form-input" placeholder="e.g. Kumar" required>
              </div>
              <div class="field-wrap">
                <label for="dob">Date of Birth <span class="req">*</span></label>
                <input type="date" id="dob" name="dob" class="form-input" required>
              </div>
              <div class="field-wrap">
                <label for="gender">Gender <span class="req">*</span></label>
                <select id="gender" name="gender" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="marital_status">Marital Status</label>
                <select id="marital_status" name="marital_status" class="form-select">
                  <option value="" disabled selected>-- Select --</option>
                  <option value="Single">Single</option>
                  <option value="Married">Married</option>
                  <option value="Divorced">Divorced</option>
                  <option value="Widowed">Widowed</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="nationality">Nationality <span class="req">*</span></label>
                <input type="text" id="nationality" name="nationality" class="form-input" placeholder="e.g. Indian" required>
              </div>
              <div class="field-wrap">
                <label for="place_of_birth">Place of Birth</label>
                <input type="text" id="place_of_birth" name="place_of_birth" class="form-input" placeholder="e.g. Mumbai">
              </div>
              <div class="field-wrap">
                <label for="country_of_birth">Country of Birth</label>
                <input type="text" id="country_of_birth" name="country_of_birth" class="form-input" placeholder="e.g. India">
              </div>
              <div class="field-wrap">
                <label for="religion">Religion</label>
                <input type="text" id="religion" name="religion" class="form-input" placeholder="e.g. Hindu">
              </div>
              <div class="field-wrap">
                <label for="occupation">Occupation</label>
                <input type="text" id="occupation" name="occupation" class="form-input" placeholder="e.g. Software Engineer">
              </div>
              <div class="field-wrap full-width">
                <label for="employer_name">Employer / Company Name</label>
                <input type="text" id="employer_name" name="employer_name" class="form-input" placeholder="e.g. TechCorp Pvt. Ltd.">
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Contact</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="email">Email Address <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-input" placeholder="e.g. applicant@gmail.com" required>
              </div>
              <div class="field-wrap">
                <label for="phone">Phone / WhatsApp <span class="req">*</span></label>
                <input type="tel" id="phone" name="phone" class="form-input" placeholder="e.g. +91 9876543210" required>
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Home Address</div>
            <div class="form-grid">
              <div class="field-wrap full-width">
                <label for="address_line1">Street / Flat / Building</label>
                <input type="text" id="address_line1" name="address_line1" class="form-input" placeholder="e.g. 12/B MG Road, Flat 3A">
              </div>
              <div class="field-wrap">
                <label for="address_city">City</label>
                <input type="text" id="address_city" name="address_city" class="form-input" placeholder="e.g. Bangalore">
              </div>
              <div class="field-wrap">
                <label for="address_state">State / Province</label>
                <input type="text" id="address_state" name="address_state" class="form-input" placeholder="e.g. Karnataka">
              </div>
              <div class="field-wrap">
                <label for="address_zip">PIN / ZIP Code</label>
                <input type="text" id="address_zip" name="address_zip" class="form-input" placeholder="e.g. 560001">
              </div>
              <div class="field-wrap">
                <label for="address_country">Country</label>
                <input type="text" id="address_country" name="address_country" class="form-input" placeholder="e.g. India">
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Emergency Contact</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="emergency_name">Emergency Contact Name</label>
                <input type="text" id="emergency_name" name="emergency_name" class="form-input" placeholder="e.g. Priya Sharma">
              </div>
              <div class="field-wrap">
                <label for="emergency_phone">Emergency Contact Phone</label>
                <input type="tel" id="emergency_phone" name="emergency_phone" class="form-input" placeholder="e.g. +91 9000000000">
              </div>
              <div class="field-wrap">
                <label for="emergency_relation">Relationship</label>
                <input type="text" id="emergency_relation" name="emergency_relation" class="form-input" placeholder="e.g. Spouse, Parent">
              </div>
            </div>
          </div>

          <!-- ═══ STEP 2: TRAVEL INFORMATION ═══ -->
          <div class="form-step" id="formStep2">
            <h3 class="step-title">Travel Information</h3>
            <p class="card-sub">Details of the proposed visit to <?= htmlspecialchars($country_name) ?>.</p>

            <div class="form-section-label">Visa & Trip</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="visa_type_id">Visa Type <span class="req">*</span></label>
                <select id="visa_type_id" name="visa_type_id" class="form-select" required>
                  <option value="" disabled selected>-- Select Visa Type --</option>
                  <?php foreach ($visa_types as $vt): ?>
                  <option value="<?= $vt['id'] ?>" data-price="<?= $vt['price'] ?>" data-currency="<?= htmlspecialchars($vt['currency']) ?>">
                    <?= htmlspecialchars($vt['name']) ?> (<?= $vt['currency'] ?> <?= number_format($vt['price'],2) ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field-wrap">
                <label for="purpose_of_visit">Purpose of Visit <span class="req">*</span></label>
                <select id="purpose_of_visit" name="purpose_of_visit" class="form-select" required>
                  <option value="" disabled selected>-- Select Purpose --</option>
                  <option value="Tourism">Tourism / Vacation</option>
                  <option value="Business">Business Trip</option>
                  <option value="Transit">Transit / Stopover</option>
                  <option value="Study">Education / Study</option>
                  <option value="Medical">Medical Treatment</option>
                  <option value="Family Visit">Family Visit</option>
                  <option value="Conference">Conference / Event</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="arrival_date">Expected Arrival Date <span class="req">*</span></label>
                <input type="date" id="arrival_date" name="arrival_date" class="form-input" required>
              </div>
              <div class="field-wrap">
                <label for="departure_date">Expected Departure Date <span class="req">*</span></label>
                <input type="date" id="departure_date" name="departure_date" class="form-input" required>
              </div>
              <div class="field-wrap">
                <label for="duration_of_stay">Duration of Stay (Days) <span class="req">*</span></label>
                <input type="number" id="duration_of_stay" name="duration_of_stay" class="form-input" min="1" max="365" placeholder="Auto-calculated" required>
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Flights</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="arrival_flight">Arrival Flight Number</label>
                <input type="text" id="arrival_flight" name="arrival_flight" class="form-input" placeholder="e.g. AI302">
              </div>
              <div class="field-wrap">
                <label for="departure_flight">Departure Flight Number</label>
                <input type="text" id="departure_flight" name="departure_flight" class="form-input" placeholder="e.g. SQ425">
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Travel History & Declarations</div>
            <div class="form-grid">
              <div class="field-wrap full-width">
                <label for="travel_history">Countries Visited in Last 5 Years</label>
                <textarea id="travel_history" name="travel_history" class="form-textarea" placeholder="e.g. UAE (2024), UK (2023), Singapore (2022)..." style="min-height:72px;"></textarea>
              </div>
              <div class="field-wrap">
                <label for="prev_visa_refusal">Previous Visa Refusal? <span class="req">*</span></label>
                <select id="prev_visa_refusal" name="prev_visa_refusal" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap full-width" id="refusalDetailsWrap" style="display:none;">
                <label for="prev_visa_refusal_details">Refusal Details</label>
                <textarea id="prev_visa_refusal_details" name="prev_visa_refusal_details" class="form-textarea" placeholder="Country, visa type, year and reason of refusal..." style="min-height:72px;"></textarea>
              </div>
            </div>
          </div>

          <!-- ═══ STEP 3: PASSPORT DETAILS ═══ -->
          <div class="form-step" id="formStep3">
            <h3 class="step-title">Passport Information</h3>
            <p class="card-sub">Enter passport details exactly as printed on the document.</p>

            <div class="form-grid">
              <div class="field-wrap">
                <label for="passport_number">Passport Number <span class="req">*</span></label>
                <input type="text" id="passport_number" name="passport_number" class="form-input" placeholder="e.g. Z1234567" required>
              </div>
              <div class="field-wrap">
                <label for="passport_type">Passport Type <span class="req">*</span></label>
                <select id="passport_type" name="passport_type" class="form-select" required>
                  <option value="" disabled selected>-- Select Type --</option>
                  <option value="Ordinary">Ordinary / Regular</option>
                  <option value="Diplomatic">Diplomatic</option>
                  <option value="Official">Official / Service</option>
                  <option value="Emergency">Emergency</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="passport_country">Issuing Country <span class="req">*</span></label>
                <input type="text" id="passport_country" name="passport_country" class="form-input" placeholder="e.g. India" required>
              </div>
              <div class="field-wrap">
                <label for="passport_issue">Issue Date <span class="req">*</span></label>
                <input type="date" id="passport_issue" name="passport_issue" class="form-input" required>
              </div>
              <div class="field-wrap">
                <label for="passport_expiry">Expiry Date <span class="req">*</span></label>
                <input type="date" id="passport_expiry" name="passport_expiry" class="form-input" required>
              </div>
            </div>

            <div class="passport-info-note">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;flex-shrink:0;color:var(--red)"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span>Passport must be valid for <strong>at least 6 months</strong> beyond the intended stay. Ensure the expiry date shown is the actual date on the physical passport.</span>
            </div>

            <?php if ($isHongKong): ?>
            <!-- Passport Image Upload — HK PAR mandatory -->
            <div class="form-section-label" style="margin-top:28px;">Passport Image Upload</div>
            <div class="form-grid">
              <div class="field-wrap full-width">
                <label for="passport_image">Upload Passport Image / Scan <span class="req">*</span></label>
                <div class="file-upload-wrap" id="passportUploadWrap">
                  <input type="file" id="passport_image" name="passport_image"
                         accept="image/jpeg,image/png,application/pdf"
                         class="file-input-hidden"
                         data-required-hk="1">
                  <label for="passport_image" class="file-upload-label" id="passportUploadLabel">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:22px;height:22px;margin-bottom:6px;color:var(--red)"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <span id="passportUploadText">Click to upload or drag &amp; drop<br><small style="opacity:.6;">JPG, PNG or PDF — max 5 MB</small></span>
                  </label>
                  <div id="passportPreview" style="display:none;margin-top:12px;text-align:center;"></div>
                </div>
              </div>
            </div>
            <div class="passport-info-note" style="margin-top:12px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;flex-shrink:0;color:var(--red)"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span>A clear, colour scan of the passport photo page is required for Hong Kong PAR. The image must show all four corners of the passport and be free of glare.</span>
            </div>
            <?php endif; ?>
          </div>

          <?php if ($isHongKong): ?>
          <input type="hidden" name="is_hong_kong" value="1">
          <?php endif; ?>

          <!-- ═══ STEP 4: ACCOMMODATION ═══ -->
          <div class="form-step" id="formStep4">
            <h3 class="step-title">Accommodation & Stay Details</h3>
            <p class="card-sub">Where will the applicant be staying during the visit?</p>

            <div class="form-grid">
              <div class="field-wrap">
                <label for="hotel_name">Hotel / Accommodation Name <span class="req">*</span></label>
                <input type="text" id="hotel_name" name="hotel_name" class="form-input" placeholder="e.g. Bangkok Palace Hotel" required>
              </div>
              <div class="field-wrap">
                <label for="hotel_city">City of Stay <span class="req">*</span></label>
                <input type="text" id="hotel_city" name="hotel_city" class="form-input" placeholder="e.g. Bangkok" required>
              </div>
              <div class="field-wrap full-width">
                <label for="hotel_address">Full Hotel Address</label>
                <input type="text" id="hotel_address" name="hotel_address" class="form-input" placeholder="e.g. 123 Silom Road, Bang Rak, Bangkok 10500">
              </div>
            </div>

            <div class="form-section-label" style="margin-top:24px;">Agent Internal Notes</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="priority_level">Priority Level</label>
                <select id="priority_level" name="priority_level" class="form-select">
                  <option value="Regular">Regular Processing</option>
                  <option value="Express">Express / Urgent</option>
                </select>
              </div>
              <div class="field-wrap full-width">
                <label for="internal_notes">Internal Processing Notes</label>
                <textarea id="internal_notes" name="internal_notes" class="form-textarea" placeholder="Notes for backend processors..."></textarea>
              </div>
              <div class="field-wrap full-width">
                <label for="agent_remarks">Agent Remarks / Customer Brief</label>
                <textarea id="agent_remarks" name="agent_remarks" class="form-textarea" placeholder="Customer conditions, special requests..."></textarea>
              </div>
            </div>
          </div>

          <!-- ═══ STEP 5: HONG KONG PAR DETAILS (HK only) ═══ -->
          <?php if ($isHongKong): ?>
          <div class="form-step" id="formStep5">
            <h3 class="step-title">Hong Kong PAR – Additional Details</h3>
            <p class="card-sub">Complete all sections below as required by the Hong Kong Pre-Arrival Registration system.</p>

            <!-- ── Alias / Previous Name ─────────────────────────────── -->
            <div class="form-section-label">Alias & Previous Names</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_alias_on_passport">Do you have an alias name shown on your passport? <span class="req">*</span></label>
                <select id="hk_alias_on_passport" name="hk_alias_on_passport" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_prev_name_used">Have you ever used any other name? <span class="req">*</span></label>
                <select id="hk_prev_name_used" name="hk_prev_name_used" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
            </div>
            <div class="form-grid" id="hkAliasSurnameWrap" style="display:none;">
              <div class="field-wrap">
                <label for="hk_alias_surname">Alias Surname (as per passport)</label>
                <input type="text" id="hk_alias_surname" name="hk_alias_surname" class="form-input" placeholder="e.g. Kumar">
              </div>
              <div class="field-wrap">
                <label for="hk_alias_given_name">Alias Given Name (as per passport)</label>
                <input type="text" id="hk_alias_given_name" name="hk_alias_given_name" class="form-input" placeholder="e.g. Ravi">
              </div>
            </div>
            <div class="form-grid" id="hkPrevNameWrap" style="display:none;">
              <div class="field-wrap">
                <label for="hk_prev_surname">Previous Surname</label>
                <input type="text" id="hk_prev_surname" name="hk_prev_surname" class="form-input" placeholder="e.g. Sharma">
              </div>
              <div class="field-wrap">
                <label for="hk_prev_given_name">Previous Given Name</label>
                <input type="text" id="hk_prev_given_name" name="hk_prev_given_name" class="form-input" placeholder="e.g. Anjali">
              </div>
            </div>

            <!-- ── Passport Place of Issue ───────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Passport – Place of Issue</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_passport_issue_city">Place of Issue (City / Country) <span class="req">*</span></label>
                <input type="text" id="hk_passport_issue_city" name="hk_passport_issue_city" class="form-input" placeholder="e.g. Mumbai, India" required>
              </div>
            </div>

            <!-- ── Previous HK Visits ────────────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Previous Hong Kong Visits</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_visited_hk_3years">Have you visited Hong Kong in the last 3 years? <span class="req">*</span></label>
                <select id="hk_visited_hk_3years" name="hk_visited_hk_3years" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
            </div>
            <div id="hkPrevVisitWrap" style="display:none;">
              <div class="form-grid">
                <div class="field-wrap full-width">
                  <label for="hk_prev_passport_numbers">Passport number(s) used for previous HK visits</label>
                  <input type="text" id="hk_prev_passport_numbers" name="hk_prev_passport_numbers" class="form-input" placeholder="e.g. Z1234567, A7654321">
                </div>
                <div class="field-wrap full-width">
                  <label for="hk_hk_visit_history">Month &amp; Year of last 3 Hong Kong visits</label>
                  <textarea id="hk_hk_visit_history" name="hk_hk_visit_history" class="form-textarea" style="min-height:72px;" placeholder="e.g. March 2024, November 2023, July 2022"></textarea>
                </div>
              </div>
            </div>

            <!-- ── Foreign Travel History ─────────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Other International Travel (Last 3 Years)</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_visited_foreign_3years">Have you visited any foreign countries/regions in the last 3 years? <span class="req">*</span></label>
                <select id="hk_visited_foreign_3years" name="hk_visited_foreign_3years" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
            </div>
            <div id="hkForeignTravelWrap" style="display:none;">
              <div class="form-grid">
                <div class="field-wrap full-width">
                  <label for="hk_foreign_travel_history">List up to 5 countries/regions visited (with Month &amp; Year of arrival)</label>
                  <textarea id="hk_foreign_travel_history" name="hk_foreign_travel_history" class="form-textarea" style="min-height:88px;" placeholder="e.g. UAE – Jan 2025, UK – Aug 2024, Singapore – Mar 2024, Thailand – Dec 2023, France – Jun 2023"></textarea>
                </div>
              </div>
            </div>

            <!-- ── Employment / Education ─────────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Employment / Education Details</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_employment_sector">Employment Sector / Occupation <span class="req">*</span></label>
                <input type="text" id="hk_employment_sector" name="hk_employment_sector" class="form-input" placeholder="e.g. IT / Software Engineer" required>
              </div>
              <div class="field-wrap">
                <label for="hk_company_school_name">Company / Employer / School Name <span class="req">*</span></label>
                <input type="text" id="hk_company_school_name" name="hk_company_school_name" class="form-input" placeholder="e.g. TechCorp Pvt. Ltd." required>
              </div>
              <div class="field-wrap full-width">
                <label for="hk_company_address">Company / School Address <span class="req">*</span></label>
                <input type="text" id="hk_company_address" name="hk_company_address" class="form-input" placeholder="e.g. 14 MG Road, Bangalore 560001" required>
              </div>
              <div class="field-wrap">
                <label for="hk_company_phone">Company / School Contact Number</label>
                <input type="tel" id="hk_company_phone" name="hk_company_phone" class="form-input" placeholder="e.g. +91 80 4000 1234">
              </div>
            </div>

            <!-- ── HK Trip Details (supplementary) ─────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Hong Kong Trip – Supplementary Details</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_hotel_reservation_no">Hotel Reservation Number (if available)</label>
                <input type="text" id="hk_hotel_reservation_no" name="hk_hotel_reservation_no" class="form-input" placeholder="e.g. HKG-RES-20250712">
              </div>
              <div class="field-wrap">
                <label for="hk_travel_funds">Available Travel Funds (incl. accommodation expenses) <span class="req">*</span></label>
                <input type="text" id="hk_travel_funds" name="hk_travel_funds" class="form-input" placeholder="e.g. INR 1,50,000" required>
              </div>
              <div class="field-wrap">
                <label for="hk_local_contact">Do you have a local contact in Hong Kong? <span class="req">*</span></label>
                <select id="hk_local_contact" name="hk_local_contact" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
            </div>
            <div id="hkLocalContactWrap" style="display:none;">
              <div class="form-grid">
                <div class="field-wrap">
                  <label for="hk_local_contact_name">Name of Local Contact</label>
                  <input type="text" id="hk_local_contact_name" name="hk_local_contact_name" class="form-input" placeholder="e.g. Chan Siu Ming">
                </div>
                <div class="field-wrap">
                  <label for="hk_local_contact_relation">Relationship with Local Contact</label>
                  <input type="text" id="hk_local_contact_relation" name="hk_local_contact_relation" class="form-input" placeholder="e.g. Friend, Colleague">
                </div>
                <div class="field-wrap full-width">
                  <label for="hk_local_contact_address">Hong Kong Address of Local Contact</label>
                  <input type="text" id="hk_local_contact_address" name="hk_local_contact_address" class="form-input" placeholder="e.g. Flat 8B, Tower 3, Taikoo Shing, Hong Kong">
                </div>
                <div class="field-wrap">
                  <label for="hk_local_contact_phone">Hong Kong Phone Number</label>
                  <input type="tel" id="hk_local_contact_phone" name="hk_local_contact_phone" class="form-input" placeholder="e.g. +852 9123 4567">
                </div>
              </div>
            </div>

            <!-- ── Background Questions ───────────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Background Declarations</div>
            <p class="card-sub" style="margin-bottom:12px;">Please answer Yes or No to the following:</p>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_bg_hardship">Will you face hardship or difficulty after returning to India? <span class="req">*</span></label>
                <select id="hk_bg_hardship" name="hk_bg_hardship" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_bg_arrested">Have you ever been arrested, charged, or committed any immigration/criminal offence in any country? <span class="req">*</span></label>
                <select id="hk_bg_arrested" name="hk_bg_arrested" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap" id="hkConvictedWrap" style="display:none;">
                <label for="hk_bg_convicted">If yes, were you convicted?</label>
                <select id="hk_bg_convicted" name="hk_bg_convicted" class="form-select">
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_bg_visa_refused">Have you ever been refused a visa by any country? <span class="req">*</span></label>
                <select id="hk_bg_visa_refused" name="hk_bg_visa_refused" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_bg_entry_refused">Have you ever been refused entry by any country? <span class="req">*</span></label>
                <select id="hk_bg_entry_refused" name="hk_bg_entry_refused" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_bg_deported">Have you ever been deported or removed from any country? <span class="req">*</span></label>
                <select id="hk_bg_deported" name="hk_bg_deported" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_bg_terrorism">Have you ever engaged in or intend to engage in terrorist activities? <span class="req">*</span></label>
                <select id="hk_bg_terrorism" name="hk_bg_terrorism" class="form-select" required>
                  <option value="" disabled selected>-- Select --</option>
                  <option value="No">No</option>
                  <option value="Yes">Yes</option>
                </select>
              </div>
            </div>

            <!-- ── Security Question ───────────────────────────────────── -->
            <div class="form-section-label" style="margin-top:24px;">Security Question</div>
            <div class="form-grid">
              <div class="field-wrap">
                <label for="hk_security_question">Select an Identification Question <span class="req">*</span></label>
                <select id="hk_security_question" name="hk_security_question" class="form-select" required>
                  <option value="" disabled selected>-- Select a question --</option>
                  <option value="What is the name of your first pet?">What is the name of your first pet?</option>
                  <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                  <option value="What was the name of your first school?">What was the name of your first school?</option>
                  <option value="What is your favourite sports team?">What is your favourite sports team?</option>
                  <option value="What city were you born in?">What city were you born in?</option>
                  <option value="What is your oldest sibling's middle name?">What is your oldest sibling's middle name?</option>
                </select>
              </div>
              <div class="field-wrap">
                <label for="hk_security_answer">Your Answer <span class="req">*</span></label>
                <input type="text" id="hk_security_answer" name="hk_security_answer" class="form-input" placeholder="English letters and/or numbers only" pattern="[A-Za-z0-9 ]+" required>
              </div>
            </div>

            <div class="passport-info-note" style="margin-top:20px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;flex-shrink:0;color:var(--red)"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span>Please ensure all declarations are accurate. Providing false information may result in refusal or permanent ban from Hong Kong.</span>
            </div>
          </div>
          <?php endif; ?>

          <!-- ═══ STEP 5 / 6: REVIEW & PAY ═══ -->
          <div class="form-step" id="<?= $isHongKong ? 'formStep6' : 'formStep5' ?>">
            <h3 class="step-title">Review & Pay</h3>
            <p class="card-sub">Confirm all details before completing payment via Razorpay.</p>

            <div class="review-summary" id="reviewSummary">
              <div class="rs-row"><span class="rs-label">Applicant Name</span><span class="rs-val" id="rv_name">—</span></div>
              <div class="rs-row"><span class="rs-label">Date of Birth</span><span class="rs-val" id="rv_dob">—</span></div>
              <div class="rs-row"><span class="rs-label">Nationality</span><span class="rs-val" id="rv_nationality">—</span></div>
              <div class="rs-row"><span class="rs-label">Passport No.</span><span class="rs-val" id="rv_passport">—</span></div>
              <div class="rs-row"><span class="rs-label">Passport Expiry</span><span class="rs-val" id="rv_expiry">—</span></div>
              <div class="rs-row"><span class="rs-label">Email</span><span class="rs-val" id="rv_email">—</span></div>
              <div class="rs-row"><span class="rs-label">Phone</span><span class="rs-val" id="rv_phone">—</span></div>
              <div class="rs-row"><span class="rs-label">Destination</span><span class="rs-val"><?= htmlspecialchars($country_name) ?></span></div>
              <div class="rs-row"><span class="rs-label">Visa Type</span><span class="rs-val" id="rv_visa">—</span></div>
              <div class="rs-row"><span class="rs-label">Purpose</span><span class="rs-val" id="rv_purpose">—</span></div>
              <div class="rs-row"><span class="rs-label">Arrival → Departure</span><span class="rs-val" id="rv_travel">—</span></div>
              <div class="rs-row"><span class="rs-label">Hotel</span><span class="rs-val" id="rv_hotel">—</span></div>
              <div class="rs-row rs-total"><span class="rs-label">Amount Due</span><span class="rs-val" id="rv_amount" style="color:var(--red);font-size:1.3rem;letter-spacing:-0.02em;">—</span></div>
            </div>
          </div>

          <!-- WIZARD NAVIGATION -->
          <div class="form-actions">
            <button type="button" class="btn-action btn-prev" id="btnPrev" style="display:none;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
              Previous
            </button>
            <div style="flex-grow:1;"></div>
            <button type="button" class="btn-action btn-next" id="btnNext">
              Next
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;margin-left:4px;"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>
            <button type="button" class="btn-action btn-pay" id="btnPay" style="display:none;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;margin-right:6px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
              Pay &amp; Submit Application
            </button>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>
