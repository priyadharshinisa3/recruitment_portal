<?php
// Placement & Recruitment Portal Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$username = "root";
$password = "";
$database = "recruitment_portal";

// Connect to MySQL
$conn = @new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    // If database doesn't exist yet, show friendly setup notice
    die("
    <div style='font-family:system-ui, sans-serif; max-width:600px; margin:60px auto; padding:25px; border:1px solid #fed7aa; background:#fffbeb; border-radius:12px; color:#9a3412;'>
        <h2 style='margin-top:0; color:#c2410c;'>⚠️ Database Connection Failed</h2>
        <p><strong>Error:</strong> " . htmlspecialchars($conn->connect_error) . "</p>
        <p>Please make sure:</p>
        <ol style='line-height:1.6;'>
            <li>XAMPP Control Panel has <strong>Apache</strong> and <strong>MySQL</strong> running (green).</li>
            <li>Database <code>recruitment_portal</code> exists. If not, open <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a> and import <code>db.sql</code>.</li>
        </ol>
    </div>");
}
$conn->set_charset("utf8mb4");

// Helper: Escape output safely
function e($text) {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

// Flash messages helpers
function set_flash($type, $message) {
    $_SESSION['flash_msg'] = ['type' => $type, 'message' => $message];
}

function display_flash() {
    if (isset($_SESSION['flash_msg'])) {
        $msg = $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
        $css_class = ($msg['type'] === 'success') ? 'alert success' : (($msg['type'] === 'error') ? 'alert error' : 'alert info');
        echo '<div class="' . $css_class . '"><i class="fa-solid ' . ($msg['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation') . '"></i> ' . e($msg['message']) . '</div>';
    }
}

// Authentication guards
function require_student() {
    if (!isset($_SESSION['student_id'])) {
        set_flash('error', 'Please login as a student to access that page.');
        header("Location: student_login.php");
        exit;
    }
}

function require_company() {
    if (!isset($_SESSION['company_id'])) {
        set_flash('error', 'Please login as a company to access that page.');
        header("Location: company_login.php");
        exit;
    }
}

function require_admin() {
    if (!isset($_SESSION['admin_id'])) {
        set_flash('error', 'Please login as administrator to access that page.');
        header("Location: admin_login.php");
        exit;
    }
}

function is_student() {
    return isset($_SESSION['student_id']);
}

function is_company() {
    return isset($_SESSION['company_id']);
}

function is_admin() {
    return isset($_SESSION['admin_id']);
}

// Count unread student notifications
function get_student_unread_count($conn, $student_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM notifications WHERE student_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return (int)($res['c'] ?? 0);
    }
    return 0;
}

// Auto migration helper: checks if optional columns/tables exist; if not, creates them seamlessly
function auto_migrate_schema($conn) {
    static $migrated = false;
    if ($migrated) return;
    $migrated = true;

    // Check jobs table columns
    $res = $conn->query("SHOW COLUMNS FROM jobs LIKE 'job_type'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE jobs ADD COLUMN job_type ENUM('Full-time', 'Part-time', 'Internship', 'Contract') DEFAULT 'Full-time' AFTER job_title");
    }
    $res = $conn->query("SHOW COLUMNS FROM jobs LIKE 'min_cgpa'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE jobs ADD COLUMN min_cgpa DECIMAL(4,2) DEFAULT 0.00 AFTER eligibility");
    }
    $res = $conn->query("SHOW COLUMNS FROM jobs LIKE 'skills_required'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE jobs ADD COLUMN skills_required TEXT AFTER min_cgpa");
    }
    $res = $conn->query("SHOW COLUMNS FROM jobs LIKE 'openings'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE jobs ADD COLUMN openings INT DEFAULT 1 AFTER skills_required");
    }

    // Check applications table columns
    $res = $conn->query("SHOW COLUMNS FROM applications LIKE 'cover_letter'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE applications ADD COLUMN cover_letter TEXT AFTER status");
    }
    $res = $conn->query("SHOW COLUMNS FROM applications LIKE 'remarks'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE applications ADD COLUMN remarks TEXT AFTER cover_letter");
    }

    // Check interviews table columns
    $res = $conn->query("SHOW COLUMNS FROM interviews LIKE 'interview_round'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE interviews ADD COLUMN interview_round VARCHAR(60) DEFAULT 'Technical Round' AFTER mode");
    }
    $res = $conn->query("SHOW COLUMNS FROM interviews LIKE 'status'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE interviews ADD COLUMN status ENUM('Scheduled','Completed','Passed','Failed','Cancelled') DEFAULT 'Scheduled' AFTER meeting_details");
    }

    // Check students table columns
    $res = $conn->query("SHOW COLUMNS FROM students LIKE 'bio'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE students ADD COLUMN bio TEXT AFTER branch");
    }
    $res = $conn->query("SHOW COLUMNS FROM students LIKE 'graduation_year'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE students ADD COLUMN graduation_year INT DEFAULT NULL AFTER bio");
    }

    // Check companies table columns
    $res = $conn->query("SHOW COLUMNS FROM companies LIKE 'about'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE companies ADD COLUMN about TEXT AFTER address");
    }

    // Check saved_jobs table
    $res = $conn->query("SHOW TABLES LIKE 'saved_jobs'");
    if ($res && $res->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS saved_jobs (
            bookmark_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            job_id INT NOT NULL,
            saved_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
            UNIQUE KEY unique_save (student_id, job_id)
        )");
    }
}

// Run auto migration
auto_migrate_schema($conn);