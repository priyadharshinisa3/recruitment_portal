<?php
require 'config.php';

if (is_company()) {
    header("Location: company_dashboard.php");
    exit;
}

$email_val = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $email_val = $email;

    if (empty($email) || empty($password)) {
        set_flash('error', 'Please enter both your corporate email and password.');
    } else {
        $stmt = $conn->prepare("SELECT * FROM companies WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $c = $stmt->get_result()->fetch_assoc();

        if ($c && password_verify($password, $c["password"])) {
            if ($c["status"] === 'pending') {
                set_flash('info', 'Your company registration is currently pending verification by the campus placement administration. You will be able to login once approved.');
            } elseif ($c["status"] === 'blocked') {
                set_flash('error', 'This company account has been suspended by the placement administration.');
            } else {
                $_SESSION["company_id"] = $c["company_id"];
                $_SESSION["company_name"] = $c["company_name"];
                set_flash('success', 'Logged in as ' . $c["company_name"]);
                header("Location: company_dashboard.php");
                exit;
            }
        } else {
            set_flash('error', 'Invalid corporate email or password.');
        }
    }
}

$page_title = "Company / Recruiter Login";
include 'header.php';
?>

<div class="container" style="max-width: 500px;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="stat-icon amber" style="margin: 0 auto 12px; width:56px; height:56px; font-size:24px;">
                <i class="fa-solid fa-building"></i>
            </div>
            <h1 class="page-title" style="justify-content: center; font-size: 24px;">Recruiter Login</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Sign in to publish vacancies and evaluate student candidates</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Official Corporate Email *</label>
                <input type="email" name="email" required value="<?php echo e($email_val); ?>" placeholder="e.g. hr@techcorp.com" autofocus>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required placeholder="Enter corporate password">
            </div>

            <button type="submit" class="btn lg dark w-100" style="margin-top: 8px;">
                <i class="fa-solid fa-building-user"></i> Sign In to Recruiter Portal
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 14px;">
            <p style="margin-bottom: 8px;">
                New recruiting partner? <a href="company_register.php" style="font-weight: 700;">Register Company &rarr;</a>
            </p>
            <p style="color: #64748b; font-size: 13px;">
                Looking for jobs? <a href="student_login.php">Student Login</a>
            </p>
        </div>

        <!-- Demo credentials pill -->
        <div style="margin-top: 18px; padding: 10px 14px; background: #fffbeb; border: 1px dashed #fde68a; border-radius: 6px; font-size: 12px; color: #92400e; text-align: center;">
            <i class="fa-solid fa-key"></i> Demo Recruiter: <code>hr@techcorp.com</code> / <code>company123</code>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>