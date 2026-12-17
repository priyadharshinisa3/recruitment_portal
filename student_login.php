<?php
require 'config.php';

if (is_student()) {
    header("Location: student_dashboard.php");
    exit;
}

$email_val = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $email_val = $email;

    if (empty($email) || empty($password)) {
        set_flash('error', 'Please enter both your email address and password.');
    } else {
        $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $s = $stmt->get_result()->fetch_assoc();

        if ($s && password_verify($password, $s["password"])) {
            if ($s["status"] === 'blocked') {
                set_flash('error', 'Your student account has been temporarily blocked by the Placement Officer. Please contact the administration.');
            } else {
                $_SESSION["student_id"] = $s["student_id"];
                $_SESSION["student_name"] = $s["full_name"];
                set_flash('success', 'Welcome back, ' . $s["full_name"] . '!');
                header("Location: student_dashboard.php");
                exit;
            }
        } else {
            set_flash('error', 'Invalid email address or password.');
        }
    }
}

$page_title = "Student Login";
include 'header.php';
?>

<div class="container" style="max-width: 500px;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="stat-icon" style="margin: 0 auto 12px; width:56px; height:56px; font-size:24px;">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h1 class="page-title" style="justify-content: center; font-size: 24px;">Student Login</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Sign in to access placement drives and track applications</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Registered College Email *</label>
                <input type="email" name="email" required value="<?php echo e($email_val); ?>" placeholder="e.g. rahul@example.com" autofocus>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>

            <button type="submit" class="btn lg w-100" style="margin-top: 8px;">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In to Portal
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 14px;">
            <p style="margin-bottom: 8px;">
                New candidate? <a href="student_register.php" style="font-weight: 700;">Create Student Account &rarr;</a>
            </p>
            <p style="color: #64748b; font-size: 13px;">
                Are you a recruiter? <a href="company_login.php">Company Login</a>
            </p>
        </div>

        <!-- Demo credentials pill -->
        <div style="margin-top: 18px; padding: 10px 14px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; font-size: 12px; color: #475569; text-align: center;">
            <i class="fa-solid fa-key"></i> Demo Student: <code>rahul@example.com</code> / <code>student123</code>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>