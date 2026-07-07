# AskVisa - Visa Application & Management System

AskVisa is a comprehensive web-based visa application, tracking, and administration platform. Built with PHP and MySQL, the system provides separate, tailored interfaces for consumer applicants (B2C), travel agents (B2B), CRM managers, and central portal administrators.

---

## 🚀 Key Features

*   **B2C Consumer Portal:** A responsive, multi-step single-page visa application wizard. Includes country-specific requirements, real-time fee calculation, document uploads, and payment processing.
*   **B2B Agent Portal:** A dedicated workspace for travel agents to submit bulk or individual applications on behalf of clients, track ongoing orders, and view history.
*   **CRM Portal:** An intermediate dashboard to manage agents, review applications, configure pricing models, handle customer support, and process manuals.
*   **Central Admin Console (`cps-admin`):** Full control over application approvals, status updates, document verification, and user management.
*   **Secure File Storage:** Private document handling (such as passports and government IDs) stored *outside* the public directory and served dynamically using authenticated PHP session streaming.
*   **Tamper-Proof Payments:** Integration with **Razorpay** that uses session-backed verification to prevent transaction-swapping and price-manipulation exploits.
*   **Email & Invoicing:** Automated notifications sent using **PHPMailer** via SMTP, combined with PDF invoice generators.

---

## 📁 Repository Directory Structure

```text
├── u261509590_askvisa_db.sql      # Database schema (AskVisa core tables)
├── u261509590_askvisa_group.sql   # Database schema (AskVisa B2B/group structures)
├── mysql_init.sql                 # SQL utility script for local user setup
├── public_html/                   # Main web server root
│   ├── .env.example               # Example template for setting up environment variables
│   ├── config.php                 # Core configuration, environment loading, and constants
│   ├── db.php                     # PDO-based MySQL database connection file
│   ├── index.php                  # Main entry point for the B2C visa application wizard
│   ├── landing.php                # Marketing and product landing page
│   ├── verify_payment.php         # Secure Razorpay callback and payment logging handler
│   ├── payment_page.php           # Payment gateway checkout user interface
│   ├── fetch_file.php             # Protected file server (serves PDFs and images from gov_id)
│   ├── session_hardening.php      # Session settings and security hardening functions
│   ├── csrf_helper.php            # CSRF token generator and validation mechanisms
│   ├── email_helper.php           # PHPMailer-backed notification delivery helper
│   ├── generate_pdf.php           # TCPDF helper to generate applicant documents
│   ├── api/                       # REST endpoints & mobile client connectivity layer
│   │   └── mobile_api.php         # Entry endpoint for mobile application integrations
│   ├── b2b/                       # B2B Agent portal (Agent dashboards & tools)
│   │   ├── login.php              # Agent authentication page
│   │   └── crm/                   # CRM console for agency managers (orders, support, manual forms)
│   ├── cps-admin/                 # Central Portal Administration dashboard
│   ├── assets/                    # Public static files (CSS, JS, images)
│   ├── phpmailer/                 # PHPMailer third-party library
│   └── tcpdf/                     # TCPDF third-party library
└── gov_id/                        # Private directory (MUST be created outside/sibling to public_html)
```

---

## 🛠️ Installation & Setup

### 1. Prerequisites
*   **Web Server:** Apache (equipped with `mod_rewrite`) or Nginx.
*   **PHP Version:** PHP 7.4 or PHP 8.x recommended.
*   **Database:** MySQL / MariaDB.

### 2. File Placement & Sibling Directory
To ensure the security of uploaded documents (passports, photos, IDs), the system expects a folder named `gov_id` to reside **one level above** the `public_html` directory:
```text
/your-server-root/
├── public_html/   <-- Place the contents of the public_html/ folder here
└── gov_id/        <-- Create this folder manually; grant write permissions (755 or 775)
```

### 3. Environment Configuration
1.  Navigate into `public_html/`.
2.  Copy `.env.example` to create your own configuration file named `.env`:
    ```bash
    cp .env.example .env
    ```
3.  Open `.env` and fill in your connection details:
    ```ini
    # Database Configuration
    DB_HOST=localhost
    DB_NAME=u261509590_askvisa_group
    DB_USER=u261509590_askvisa
    DB_PASS=your_secure_database_password

    # Razorpay Payment Gateway Credentials
    RAZORPAY_KEY_ID=rzp_live_your_key_here
    RAZORPAY_KEY_SECRET=your_key_secret_here

    # SMTP Configuration
    SMTP_PASS=your_smtp_password_here

    # Admin Portal Configuration
    AVB2B_ADMIN_EMAILS=admin@askvisa.in,info@askvisa.in
    MOBILE_API_KEY=your_long_random_api_secret_key
    ```

### 4. Database Setup
1.  Create a empty MySQL database named `u261509590_askvisa_group` (or matching your `.env` settings).
2.  Import the database schema dump:
    ```bash
    mysql -u [username] -p u261509590_askvisa_group < u261509590_askvisa_group.sql
    ```

---

## 🔒 Security Architecture

AskVisa implements strict security protocols to safeguard sensitive applicant information and prevent payment exploits:

1.  **Session Hardening (`session_hardening.php`):** Configures session cookies to use `HttpOnly`, `Secure`, and `SameSite=Lax` rules. Enforces IP and User-Agent fingerprint validation to prevent session hijacking.
2.  **CSRF Protection (`csrf_helper.php`):** Implements dynamic, cryptographically secure anti-CSRF tokens for all state-changing `POST` submissions (e.g. visa applications, edits, and payment checks).
3.  **Secure Upload Access (`fetch_file.php`):** Restricts direct public URL mapping of user documentation. Uploads are written to `/gov_id/` (above the public web root). They are served to validated, logged-in user sessions by verifying credentials before passing file streams via PHP.
4.  **Payment Validation (`verify_payment.php`):** Validates all Razorpay payment signatures server-side. Additionally, verify payment logic maps the returning checkout `razorpay_order_id` against the server session's cached order parameters to block any payment swapping attempts.

---

## 💡 Developer Guidelines

*   **Errors & Logs:** PHP error logs are directed to `public_html/php_errors.log` (excluded from git tracking). Payment/Razorpay troubleshooting outputs can be checked in `public_html/payment_debug.log`.
*   **Adding New Countries:** Modify `public_html/config_countries.php` to define newly supported destinations, pricing matrices, and required question sets.
*   **Static Assets:** Place shared client-side files (icons, UI frameworks, custom styles) under `public_html/assets/`.
