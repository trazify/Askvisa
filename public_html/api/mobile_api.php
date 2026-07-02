<?php
/**
 * Stateless API for ASKvisa Mobile Application
 * Location: public_html/api/mobile_api.php
 */

require_once '../db.php';
require_once '../config_countries.php';

header("Content-Type: application/json");
$allowedOrigins = [
    'https://askvisa.in',
    'https://www.askvisa.in',
    'https://cps.askvisa.in',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Vary: Origin");
}
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_countries':
        handleGetCountries($pdo);
        break;
    case 'get_visa_types':
        handleGetVisaTypes($pdo);
        break;
    case 'get_questions':
        handleGetQuestions($pdo);
        break;
    case 'upload_file':
        handleUploadFile();
        break;
    case 'submit_application':
        handleSubmitApplication($pdo);
        break;
    case 'track_order':
        handleTrackOrder($pdo);
        break;
    case 'get_uploaded_file':
        handleGetUploadedFile();
        break;
    case 'create_mobile_session':
        handleCreateMobileSession();
        break;
    default:
        http_response_code(400);
        echo json_encode(["error" => "Invalid action"]);
        break;
}

/* ==========================================
   HELPER ACTIONS
   ========================================== */

function handleGetCountries($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, country_name, country_code FROM countries ORDER BY country_name ASC");
        $countries = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Map automated / manual tags
        foreach ($countries as &$c) {
            $c['is_automated'] = isAutomatedCountry($c['country_name']);
            $c['is_manual'] = isManualCountry($c['country_name']);
        }
        
        echo json_encode(["success" => true, "countries" => $countries]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleGetVisaTypes($pdo) {
    $country_id = $_GET['country_id'] ?? '';
    if (!$country_id) {
        http_response_code(400);
        echo json_encode(["error" => "country_id is required"]);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id, name, price, currency, description, processing_time FROM visa_types WHERE country_id = ?");
        $stmt->execute([$country_id]);
        $visa_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["success" => true, "visa_types" => $visa_types]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleGetQuestions($pdo) {
    $country_id = $_GET['country_id'] ?? '';
    if (!$country_id) {
        http_response_code(400);
        echo json_encode(["error" => "country_id is required"]);
        exit;
    }
    
    try {
        // Fetch all questions for this country
        $stmt = $pdo->prepare("SELECT id, label, field_key, field_type, is_required, sort_order, validation_rules FROM country_questions WHERE country_id = ? ORDER BY sort_order ASC");
        $stmt->execute([$country_id]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For any select field, load the options
        foreach ($questions as &$q) {
            $q['is_required'] = (bool)$q['is_required'];
            if ($q['field_type'] === 'select') {
                $optStmt = $pdo->prepare("SELECT option_value, option_label FROM question_options WHERE question_id = ? ORDER BY sort_order ASC");
                $optStmt->execute([$q['id']]);
                $q['options'] = $optStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $q['options'] = [];
            }
        }
        
        echo json_encode(["success" => true, "questions" => $questions]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleUploadFile() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["error" => "POST required for uploads"]);
        exit;
    }
    
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== 0) {
        http_response_code(400);
        echo json_encode(["error" => "No file uploaded or file upload error"]);
        exit;
    }
    
    $key = $_POST['key'] ?? '';
    if (MOBILE_API_KEY === '' || !hash_equals(MOBILE_API_KEY, $key)) {
        http_response_code(403);
        echo json_encode(["error" => "Unauthorized upload"]);
        exit;
    }

    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(["error" => "File too large. Maximum 5MB allowed"]);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($_FILES['file']['tmp_name']) ?: '';
    $allowedTypes = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'application/pdf' => ['pdf'],
    ];
    $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if (!isset($allowedTypes[$mimeType]) || !in_array($extension, $allowedTypes[$mimeType], true)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid file type. Only JPG, PNG, and PDF are allowed"]);
        exit;
    }
    
    $temp_order_folder = $_POST['folder_name'] ?? 'temp_mobile_' . time();
    // Validate folder name to prevent path traversal
    if (preg_match('/[^a-zA-Z0-9_\-]/', $temp_order_folder)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid folder name"]);
        exit;
    }
    
    $home_dir = dirname($_SERVER['DOCUMENT_ROOT']);
    $upload_dir = $home_dir . '/gov_id/' . $temp_order_folder . '/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0775, true);
    }
    
    $filename = bin2hex(random_bytes(8)) . '.' . $extension;
    $target = $upload_dir . $filename;
    
    if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        // Return file URL reference
        $db_path = 'fetch_file.php?path=' . urlencode($temp_order_folder . '/' . $filename);
        echo json_encode([
            "success" => true,
            "file_path" => $db_path,
            "filename" => $filename,
            "folder_name" => $temp_order_folder
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to move uploaded file"]);
    }
}

function handleSubmitApplication($pdo) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["error" => "POST required"]);
        exit;
    }
    
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON payload"]);
        exit;
    }
    
    $country_id = $input['country_id'] ?? 0;
    $visa_type_id = $input['visa_type_id'] ?? null;
    $order_contact_email = $input['order_contact_email'] ?? '';
    $order_contact_phone = $input['order_contact_phone'] ?? '';
    $total_people = $input['total_people'] ?? 1;
    $payment_amount = $input['payment_amount'] ?? 0;
    $currency = $input['currency'] ?? 'INR';
    $applicants = $input['applicants'] ?? [];
    
    if (!$country_id || !$order_contact_email) {
        http_response_code(400);
        echo json_encode(["error" => "Missing country_id or order_contact_email"]);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // 1. Insert order into visa_orders
        $stmt = $pdo->prepare("INSERT INTO visa_orders (country_id, visa_type_id, email, phone, payment_status, total_amount, currency, visa_status, created_at) VALUES (?, ?, ?, ?, 'pending', ?, ?, 'submitted', NOW())");
        $stmt->execute([
            $country_id,
            $visa_type_id,
            $order_contact_email,
            $order_contact_phone,
            $payment_amount,
            $currency
        ]);
        $order_id = $pdo->lastInsertId();
        
        // 2. Loop and insert applicants
        foreach ($applicants as $app) {
            $app_no = $app['applicant_no'] ?? 1;
            $app_email = $app['applicant_email'] ?? '';
            $app_phone = $app['applicant_phone'] ?? '';
            
            $appStmt = $pdo->prepare("INSERT INTO applicants (order_id, applicant_no, applicant_email, applicant_phone, visa_status) VALUES (?, ?, ?, ?, 'submitted')");
            $appStmt->execute([$order_id, $app_no, $app_email, $app_phone]);
            $applicant_id = $pdo->lastInsertId();
            
            // Insert Answers
            if (isset($app['answers']) && is_array($app['answers'])) {
                foreach ($app['answers'] as $q_id => $answer_val) {
                    if ($answer_val === null || $answer_val === '') continue;
                    
                    $ansStmt = $pdo->prepare("INSERT INTO applicant_answers (order_id, applicant_id, question_id, answer_text, answer_type) VALUES (?, ?, ?, ?, 'text')");
                    $ansStmt->execute([$order_id, $applicant_id, $q_id, $answer_val]);
                }
            }
            
            // Insert Files
            if (isset($app['files']) && is_array($app['files'])) {
                foreach ($app['files'] as $q_id => $file_path) {
                    if (empty($file_path)) continue;
                    
                    // Rewrite path to replace temp folder name with final order folder name on disk if needed,
                    // but keeping it simple: just insert the path as uploaded.
                    $fileStmt = $pdo->prepare("INSERT INTO applicant_files (order_id, applicant_id, question_id, file_path, file_type) VALUES (?, ?, ?, ?, 'document')");
                    $fileStmt->execute([$order_id, $applicant_id, $q_id, $file_path]);
                }
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            "success" => true,
            "order_id" => $order_id,
            "message" => "Application submitted successfully"
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleTrackOrder($pdo) {
    $order_id = $_GET['order_id'] ?? '';
    $email = $_GET['email'] ?? '';
    
    if (!$order_id || !$email) {
        http_response_code(400);
        echo json_encode(["error" => "order_id and email are required"]);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT vo.*, c.country_name FROM visa_orders vo JOIN countries c ON vo.country_id = c.id WHERE vo.id = ? AND vo.email = ?");
        $stmt->execute([$order_id, $email]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Order not found or email mismatch"]);
            exit;
        }
        
        // Fetch applicants
        $appStmt = $pdo->prepare("SELECT * FROM applicants WHERE order_id = ? ORDER BY applicant_no ASC");
        $appStmt->execute([$order['id']]);
        $applicants = $appStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($applicants as &$app) {
            // Get answers
            $ansStmt = $pdo->prepare("SELECT cq.label, aa.answer_text FROM applicant_answers aa JOIN country_questions cq ON cq.id = aa.question_id WHERE aa.applicant_id = ? ORDER BY cq.sort_order ASC");
            $ansStmt->execute([$app['id']]);
            $app['answers'] = $ansStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get files
            $fileStmt = $pdo->prepare("SELECT cq.label, af.file_path, af.file_type FROM applicant_files af JOIN country_questions cq ON cq.id = af.question_id WHERE af.applicant_id = ?");
            $fileStmt->execute([$app['id']]);
            $app['files'] = $fileStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            "success" => true,
            "order" => $order,
            "applicants" => $applicants
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleGetUploadedFile() {
    $key = $_GET['key'] ?? '';
    if (MOBILE_API_KEY === '' || !hash_equals(MOBILE_API_KEY, $key)) {
        http_response_code(403);
        echo json_encode(["error" => "Unauthorized access to files"]);
        exit;
    }
    
    $relative_path = $_GET['path'] ?? '';
    if (strpos($relative_path, '..') !== false || strpos($relative_path, '../') !== false || strpos($relative_path, '..\\') !== false) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid path"]);
        exit;
    }
    
    $home_dir = dirname($_SERVER['DOCUMENT_ROOT']);
    $base_dir = realpath($home_dir . '/gov_id');
    $full_path = $base_dir ? realpath($base_dir . '/' . ltrim($relative_path, '/\\')) : false;
    
    if ($base_dir && $full_path && strpos($full_path, $base_dir . DIRECTORY_SEPARATOR) === 0 && is_file($full_path)) {
        $mime = mime_content_type($full_path) ?: 'application/octet-stream';
        header("Content-Type: $mime");
        header('X-Content-Type-Options: nosniff');
        readfile($full_path);
        exit;
    } else {
        http_response_code(404);
        echo json_encode(["error" => "File not found"]);
    }
}

function handleCreateMobileSession() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["error" => "POST required"]);
        exit;
    }
    
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON payload"]);
        exit;
    }
    
    require_once dirname(__DIR__) . '/session_hardening.php';
    startSecureSession();
    
    $temp_order_id = $input['temp_order_id'] ?? 'TMP_' . time() . '_' . rand(1000, 9999);
    
    $_SESSION['current_temp_order_id'] = $temp_order_id;
    $_SESSION['temp_application_data'] = [
        'country_id' => $input['country_id'] ?? 0,
        'country_name' => $input['country_name'] ?? '',
        'visa_type_id' => $input['visa_type_id'] ?? null,
        'visa_type_name' => $input['visa_type_name'] ?? '',
        'processing_time' => $input['processing_time'] ?? 'Standard Processing',
        'total_people' => $input['total_people'] ?? 1,
        'order_contact_email' => $input['order_contact_email'] ?? '',
        'order_contact_phone' => $input['order_contact_phone'] ?? '',
        'payment_amount' => $input['payment_amount'] ?? 0,
        'currency' => $input['currency'] ?? 'INR',
        'collected_info' => $input['collected_info'] ?? []
    ];
    
    echo json_encode([
        "success" => true,
        "temp_order_id" => $temp_order_id,
        "redirect_url" => "payment_page.php?temp_order_id=" . urlencode($temp_order_id)
    ]);
}
