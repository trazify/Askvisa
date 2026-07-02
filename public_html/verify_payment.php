<?php
require_once __DIR__ . '/session_hardening.php';
startSecureSession();
require 'db.php';
require_once 'csrf_helper.php';
require_once 'email_helper.php';

// Razorpay credentials
// Razorpay credentials
$razorpay_key_id = RAZORPAY_KEY_ID;
$razorpay_key_secret = RAZORPAY_KEY_SECRET;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
    $razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
    $razorpay_signature = $_POST['razorpay_signature'] ?? '';
    $temp_order_id = $_POST['temp_order_id'] ?? '';
    $is_success = $_POST['is_success'] ?? '0';
    $token = $_POST['csrf_token'] ?? '';

    // Verify CSRF Token
    if (!verify_csrf_token($token)) {
        echo json_encode([
            'success' => false,
            'message' => 'Security Error: Invalid CSRF token'
        ]);
        exit;
    }

    // If this payment was already successfully processed in this session, return success immediately
    if (isset($_SESSION['payment_success_order_id'])) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment already verified successfully',
            'order_id' => $_SESSION['payment_success_order_id']
        ]);
        exit;
    }

    // AUTO-MIGRATION: Make applicant_files.question_id nullable to support virtual uploads (e.g. passport front Q9999)
    // ALTER TABLE causes implicit commit in MySQL so it MUST run outside transactions.
    // Check if FK still exists before trying to drop it — avoids PDO errors.
    $fk_check = $pdo->prepare("
        SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_NAME = 'applicant_files_ibfk_3'
        AND TABLE_NAME = 'applicant_files'
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ");
    $fk_check->execute();
    if ($fk_check->fetch()['cnt'] > 0) {
        $pdo->exec("ALTER TABLE `applicant_files` DROP FOREIGN KEY `applicant_files_ibfk_3`");
    }
    // Check if question_id is still NOT NULL and make it nullable
    $col_check = $pdo->prepare("
        SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_NAME = 'applicant_files' AND COLUMN_NAME = 'question_id'
        AND TABLE_SCHEMA = DATABASE()
    ");
    $col_check->execute();
    $col_info = $col_check->fetch();
    if ($col_info && $col_info['IS_NULLABLE'] === 'NO') {
        $pdo->exec("ALTER TABLE `applicant_files` MODIFY `question_id` int(11) DEFAULT NULL");
    }

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Check if free payment (amount <= 0)
        $is_free = false;
        if (isset($_SESSION['temp_application_data']['payment_amount']) && floatval($_SESSION['temp_application_data']['payment_amount']) <= 0) {
            $is_free = true;
        }

        if ($is_success === '1' && ($is_free || !empty($razorpay_payment_id))) {
            $signature_valid = false;
            
            if ($is_free) {
                $razorpay_payment_id = 'pay_free_' . time();
                $razorpay_order_id = 'order_free_' . time();
                $signature_valid = true;
            } else {
                // CRITICAL FIX: Verify that the razorpay_order_id matches what we have in session
                // This prevents "payment swapping" where a user pays for a cheap order but claims it's for an expensive one
                if (
                    !isset($_SESSION['razorpay_order_data']) ||
                    !isset($_SESSION['razorpay_order_data']['razorpay_order_id']) ||
                    $_SESSION['razorpay_order_data']['razorpay_order_id'] !== $razorpay_order_id
                ) {
                    throw new Exception('Payment order mismatch. Potential tampering detected.');
                }

                // Verify payment signature
                $generated_signature = hash_hmac('sha256', $razorpay_order_id . "|" . $razorpay_payment_id, $razorpay_key_secret);
                if ($generated_signature === $razorpay_signature) {
                    $signature_valid = true;
                }
            }

            if ($signature_valid) {
                // Signature verified - payment successful

                // Check if we have session data
                if (!isset($_SESSION['temp_application_data'])) {
                    throw new Exception('Application data not found in session');
                }

                $order_data = $_SESSION['temp_application_data'];


                // 1. Create actual order in database NOW
                $agent_id = $_SESSION['b2b_agent_id'] ?? null;
                $stmt = $pdo->prepare("
                    INSERT INTO visa_orders 
                    (country_id, visa_type_id, visa_type, processing_time, email, phone, total_amount, currency, payment_status, visa_status, agent_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'paid', 'initiated', ?)
                ");
                $stmt->execute([
                    $order_data['country_id'],
                    $order_data['visa_type_id'] ?? null,
                    $order_data['visa_type_name'] ?? 'Standard Visa',
                    $order_data['processing_time'] ?? 'Standard Processing',
                    $order_data['order_contact_email'],
                    $order_data['order_contact_phone'],
                    $order_data['payment_amount'],
                    $order_data['currency'],
                    $agent_id
                ]);

                $real_order_id = $pdo->lastInsertId();

                // 2. Create payment record
                $stmt = $pdo->prepare("
                    INSERT INTO payments 
                    (order_id, provider, provider_payment_id, amount, currency, status) 
                    VALUES (?, 'razorpay', ?, ?, ?, 'success')
                ");
                $stmt->execute([$real_order_id, $razorpay_payment_id, $order_data['payment_amount'], $order_data['currency']]);

                // (Virtual question file saving handled below with question_id=NULL)

                // 3. Save applicants to database
                if (isset($order_data['collected_info']) && !empty($order_data['collected_info'])) {
                    foreach ($order_data['collected_info'] as $applicant_key => $applicant_data) {
                        if (preg_match('/applicant_(\d+)/', $applicant_key, $matches)) {
                            $applicant_no = $matches[1];
                            $applicant_email = $applicant_data['email'] ?? '';
                            $applicant_phone = $applicant_data['phone'] ?? '';

                            // Insert applicant
                            $stmt = $pdo->prepare("
                                INSERT INTO applicants 
                                (order_id, applicant_no, applicant_email, applicant_phone, visa_status) 
                                VALUES (?, ?, ?, ?, 'submitted')
                            ");
                            $stmt->execute([$real_order_id, $applicant_no, $applicant_email, $applicant_phone]);

                            $applicant_id = $pdo->lastInsertId();

                            // Pre-fetch all questions to know the field_key and field_type
                            $stmt = $pdo->query("SELECT id, field_key, field_type FROM country_questions");
                            $questions_by_id = [];
                            while ($row = $stmt->fetch()) {
                                $questions_by_id[$row['id']] = $row;
                            }

                            // Save answers to database
                            if (isset($applicant_data['answers'])) {
                                // First pass: find applicant name
                                $first_name = '';
                                $last_name = '';
                                foreach ($applicant_data['answers'] as $q_id => $ans) {
                                    $q_info = $questions_by_id[$q_id] ?? null;
                                    if ($q_info) {
                                        if ($q_info['field_key'] === 'first_name')
                                            $first_name = trim($ans);
                                        if ($q_info['field_key'] === 'last_name')
                                            $last_name = trim($ans);
                                        if ($q_info['field_key'] === 'name' && !$first_name)
                                            $first_name = trim($ans);
                                    }
                                }
                                $applicant_name = trim($first_name . '_' . $last_name);
                                if (empty($applicant_name) || $applicant_name === '_') {
                                    $applicant_name = 'Applicant';
                                }
                                $applicant_name = preg_replace('/[^a-zA-Z0-9]/', '_', $applicant_name); // Sanitize name

                                foreach ($applicant_data['answers'] as $question_id => $answer) {
                                    $is_virtual_question = !isset($questions_by_id[$question_id]);

                                    // For real questions, get field info. For virtual (e.g. 9999), infer from content.
                                    if (!$is_virtual_question) {
                                        $question   = $questions_by_id[$question_id];
                                        $field_type = $question['field_type'];
                                        $field_key  = $question['field_key'];
                                    } else {
                                        $field_type = 'file';
                                        $field_key  = 'passport_front'; // virtual Q 9999 is always passport front
                                    }

                                    $is_file_answer = (
                                        strpos($answer, 'fetch_file.php') !== false ||
                                        strpos($answer, '.jpg')           !== false ||
                                        strpos($answer, '.jpeg')          !== false ||
                                        strpos($answer, '.png')           !== false ||
                                        strpos($answer, '.pdf')           !== false
                                    );

                                    // Skip virtual non-file answers entirely (no matching DB row to reference)
                                    if ($is_virtual_question && !$is_file_answer) {
                                        continue;
                                    }

                                    // Check if it's a file path
                                    if ($is_file_answer) {
                                        // Update session messages AND the answer path
                                        $parsed_url = parse_url($answer);
                                        if (isset($parsed_url['query'])) {
                                            parse_str($parsed_url['query'], $query_params);
                                            if (isset($query_params['path'])) {
                                                $old_relative_path = $query_params['path'];
                                                $home_dir = dirname($_SERVER['DOCUMENT_ROOT']);
                                                $base_gov_id = $home_dir . '/gov_id/';
                                                $old_full_path = $base_gov_id . $old_relative_path;

                                                if (file_exists($old_full_path)) {
                                                    $ext = pathinfo($old_full_path, PATHINFO_EXTENSION);

                                                    // Map common field keys to requested names
                                                    $doc_type = $field_key;
                                                    if ($field_key === 'passport_front')
                                                        $doc_type = 'passportfront';
                                                    if ($field_key === 'passport_back')
                                                        $doc_type = 'passportback';

                                                    // Align naming with index.php (use only first name if possible)
                                                    $clean_name = !empty($first_name) ? preg_replace('/[^a-zA-Z0-9]/', '_', $first_name) : 'applicant';
                                                    $new_filename = $clean_name . '_' . $doc_type . '.' . $ext;

                                                    // New directory structure: gov_id/YEAR/MONTH/DAY/Order_ID/applicant_no/
                                                    $date_path = date('Y/m/d');
                                                    $new_dir_relative = $date_path . '/Order_' . $real_order_id . '/applicant_' . $applicant_no;
                                                    $new_dir_full = $base_gov_id . $new_dir_relative;

                                                    // HOSTINGER FIX: Ensure reliable directory creation and permissions
                                                    if (!is_dir($new_dir_full)) {
                                                        if (!mkdir($new_dir_full, 0755, true)) {
                                                            error_log("CRITICAL ERROR: Failed to create directory at $new_dir_full");
                                                        } else {
                                                            chmod($new_dir_full, 0755);
                                                        }
                                                    }

                                                    $new_full_path = $new_dir_full . '/' . $new_filename;

                                                    // Prevent collision if two applicants have the exact same name
                                                    if (file_exists($new_full_path)) {
                                                        $new_filename = $clean_name . '_' . $applicant_no . '_' . $doc_type . '.' . $ext;
                                                        $new_full_path = $new_dir_full . '/' . $new_filename;
                                                    }

                                                    if (rename($old_full_path, $new_full_path)) {
                                                        $new_relative_path = $new_dir_relative . '/' . $new_filename;
                                                        $new_img_path = '/fetch_file.php?path=' . urlencode($new_relative_path);

                                                        // Update session messages so chatbot images don't break
                                                        if (isset($_SESSION['messages'])) {
                                                            foreach ($_SESSION['messages'] as &$msg_item) {
                                                                if (isset($msg_item['img']) && $msg_item['img'] === $answer) {
                                                                    $msg_item['img'] = $new_img_path;
                                                                }
                                                            }
                                                        }

                                                        $answer = $new_img_path;

                                                        if (isset($_SESSION['collected_info'][$applicant_key]['answers'][$question_id])) {
                                                            $_SESSION['collected_info'][$applicant_key]['answers'][$question_id] = $new_img_path;
                                                        }
                                                        if (isset($_SESSION['temp_application_data']['collected_info'][$applicant_key]['answers'][$question_id])) {
                                                            $_SESSION['temp_application_data']['collected_info'][$applicant_key]['answers'][$question_id] = $new_img_path;
                                                        }
                                                    } else {
                                                        error_log("CRITICAL ERROR: Failed to rename/move file from $old_full_path to $new_full_path. Check permissions.");
                                                    }
                                                } else {
                                                    error_log("CRITICAL ERROR: Source temporary file does not exist at $old_full_path. Answer path was: $answer");
                                                }
                                            }
                                        }

                                        // Save to applicant_files.
                                        // For virtual questions (no DB row), use NULL for question_id so FK constraint is not violated.
                                        $db_question_id = $is_virtual_question ? null : $question_id;
                                        $stmt = $pdo->prepare("
                                            INSERT INTO applicant_files 
                                            (order_id, applicant_id, question_id, file_path, file_type) 
                                            VALUES (?, ?, ?, ?, ?)
                                        ");
                                        $stmt->execute([$real_order_id, $applicant_id, $db_question_id, $answer, $field_key]);

                                        // Also save to applicant_answers (only for real questions — virtual ones have no FK target)
                                        if (!$is_virtual_question) {
                                            $stmt = $pdo->prepare("
                                                INSERT INTO applicant_answers 
                                                (order_id, applicant_id, question_id, answer_type, answer_text) 
                                                VALUES (?, ?, ?, 'file', ?)
                                            ");
                                            $stmt->execute([$real_order_id, $applicant_id, $question_id, $answer]);
                                        }
                                    } else {
                                        // It's a text/date/select answer — only real questions reach here
                                        $stmt = $pdo->prepare("
                                            INSERT INTO applicant_answers 
                                            (order_id, applicant_id, question_id, answer_type, answer_text) 
                                            VALUES (?, ?, ?, ?, ?)
                                        ");
                                        $stmt->execute([$real_order_id, $applicant_id, $question_id, $field_type, $answer]);
                                    }
                                }
                            }
                        }
                    }
                }

                // 4. Clear session data
                unset($_SESSION['temp_application_data']);
                unset($_SESSION['razorpay_order_data']);

                // 5. Store successful payment in session for main page
                $_SESSION['payment_success_order_id'] = $real_order_id;

                $pdo->commit();

                // 6. Send Confirmation Email
                $order_email = $order_data['order_contact_email'];
                sendOrderConfirmationEmail($real_order_id, $order_email);

                echo json_encode([
                    'success' => true,
                    'message' => 'Payment verified successfully',
                    'order_id' => $real_order_id
                ]);
            } else {
                // Signature verification failed
                throw new Exception('Payment signature verification failed');
            }
        } else {
            // Payment failed
            // NO database entries for failed payments

            // Store temp order ID for retry (DON'T clear application data)
            $_SESSION['payment_failed_temp_order_id'] = $temp_order_id;

            // Clear payment-specific session data
            if (isset($_SESSION['razorpay_order_data'])) {
                unset($_SESSION['razorpay_order_data']);
            }

            // Keep the application data for retry
            // if (isset($_SESSION['temp_application_data'])) {
            //     unset($_SESSION['temp_application_data']);
            // }

            echo json_encode([
                'success' => false,
                'message' => 'Payment failed'
            ]);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Payment verification error: " . $e->getMessage());

        // Clear session on error
        if (isset($_SESSION['temp_application_data'])) {
            unset($_SESSION['temp_application_data']);
        }

        echo json_encode([
            'success' => false,
            'message' => 'Payment verification error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
