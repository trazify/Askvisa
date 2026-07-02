<?php
/**
 * Admin-only endpoint: Create a new B2B agent.
 *
 * Security gates (T15):
 *  1. B2B session login required  (requireLogin)
 *  2. Admin email check            (requireAdmin)
 *  3. CSRF token on every POST     (verify_csrf_token)
 *
 * Operator: optionally add HTTP Basic Auth via .htaccess + .htpasswd
 * stored outside the docroot for an extra layer of defence.
 */

require_once __DIR__ . '/b2b/auth.php';

// Gate 1 & 2: must be logged in AND be an admin
requireLogin();
requireAdmin();

$message = '';

/**
 * Minimal password strength check.
 * TODO(T10): replace with validatePassword() from password_policy.php
 *
 * @return string|true  Error message on failure, true on success.
 */
function checkPasswordStrength(string $password)
{
    if (strlen($password) < 10) {
        return 'Password must be at least 10 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one digit.';
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gate 3: CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $message = "<div class='alert alert-error'>Invalid or expired form token. Please reload and try again.</div>";
    } else {
        $company_name   = trim($_POST['company_name'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $password       = $_POST['password'] ?? '';
        $phone          = trim($_POST['phone'] ?? '');

        if ($company_name && $contact_person && $email && $password) {
            // Password strength check
            $pwCheck = checkPasswordStrength($password);
            if ($pwCheck !== true) {
                $message = "<div class='alert alert-error'>" . htmlspecialchars($pwCheck) . "</div>";
            } else {
                try {
                    $db = getDB();
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $db->prepare("INSERT INTO b2b_agents (company_name, contact_person, email, password_hash, phone) VALUES (:company, :contact, :email, :pass, :phone)");

                    $stmt->execute([
                        ':company' => $company_name,
                        ':contact' => $contact_person,
                        ':email'   => $email,
                        ':pass'    => $password_hash,
                        ':phone'   => $phone
                    ]);

                    $newAgentId = $db->lastInsertId();

                    // T8: Audit agent creation
                    auditLog('admin_create_agent', 'agent', (int)$newAgentId, ['email' => $email]);

                    $message = "<div class='alert alert-success'>Agent account created successfully! (ID: " . (int)$newAgentId . ")</div>";
                } catch (\PDOException $e) {
                    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                        $message = "<div class='alert alert-error'>Error: Email already exists.</div>";
                    } else {
                        $message = "<div class='alert alert-error'>Error creating account: " . htmlspecialchars($e->getMessage()) . "</div>";
                    }
                }
            }
        } else {
            $message = "<div class='alert alert-error'>Please fill all required fields.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Create B2B Agent</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }
        body {
            background-color: #050505;
            background-image: radial-gradient(circle at top left, #1a1a2e 0%, #050505 60%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #fff;
            padding: 20px;
        }
        .admin-container {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 40px 50px;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            width: 100%;
            max-width: 500px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h2 {
            font-size: 24px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 5px;
        }
        .header p {
            color: #888;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #bbb;
            font-size: 13px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: #fff;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #4a90e2;
            background: rgba(0, 0, 0, 0.4);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }
        .form-group input::placeholder {
            color: #555;
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #10a37f 0%, #0d8a6a 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            margin-top: 10px;
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(16, 163, 127, 0.3);
        }
        .btn-submit:active {
            transform: translateY(1px);
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .alert-success {
            color: #4ade80;
            background: rgba(74, 222, 128, 0.1);
            border: 1px solid rgba(74, 222, 128, 0.2);
        }
        .alert-error {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.2);
        }
        .admin-badge {
            background: rgba(74, 144, 226, 0.1);
            border-left: 4px solid #4a90e2;
            color: #93c5fd;
            padding: 10px 15px;
            font-size: 12px;
            margin-bottom: 25px;
            border-radius: 0 4px 4px 0;
            line-height: 1.4;
        }
        .pw-hint {
            font-size: 11px;
            color: #666;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-badge">
            <strong>Admin-only endpoint.</strong> Access restricted to authorised administrators.
        </div>

        <div class="header">
            <h2>Create Agent Account</h2>
            <p>Generate a new B2B partner credential</p>
        </div>

        <?php echo $message; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token()) ?>">
            <div class="form-group">
                <label>Company Name *</label>
                <input type="text" name="company_name" required placeholder="e.g. Travel World Inc."
                       value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Contact Person *</label>
                <input type="text" name="contact_person" required placeholder="e.g. John Doe"
                       value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="john@travelworld.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required placeholder="Strong temporary password">
                <div class="pw-hint">Min 10 chars, must include uppercase, lowercase, and a digit.</div>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" placeholder="+1 234 567 8900"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <button type="submit" class="btn-submit">Create Agent</button>
        </form>
    </div>
</body>
</html>
