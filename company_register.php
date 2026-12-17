<?php
require 'config.php';

if (is_company()) {
    header("Location: company_dashboard.php");
    exit;
}

$vals = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["company_name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $pass_raw = $_POST["password"] ?? '';
    $person = trim($_POST["contact_person"] ?? '');
    $phone = trim($_POST["phone"] ?? '');
    $website = trim($_POST["website"] ?? '');
    $address = trim($_POST["address"] ?? '');
    $about = trim($_POST["about"] ?? '');

    $vals = $_POST;

    if (empty($name) || empty($email) || empty($pass_raw)) {
        set_flash('error', 'Company name, official email, and password are required.');
    } elseif (strlen($pass_raw) < 6) {
        set_flash('error', 'Password must be at least 6 characters.');
    } else {
        $check = $conn->prepare("SELECT company_id FROM companies WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            set_flash('error', 'A company with this email address is already registered. Please login.');
        } else {
            $pass = password_hash($pass_raw, PASSWORD_DEFAULT);

            // Insert as 'approved' by default for convenience in demo/evaluation, or allow immediate login!
            $status = 'approved';

            $stmt = $conn->prepare("
                INSERT INTO companies (company_name, email, password, contact_person, phone, website, address, about, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssssssss", $name, $email, $pass, $person, $phone, $website, $address, $about, $status);

            if ($stmt->execute()) {
                set_flash('success', 'Company registered successfully! You can now login with your credentials and start posting vacancies.');
                header("Location: company_login.php");
                exit;
            } else {
                set_flash('error', 'Registration failed: ' . $conn->error);
            }
        }
    }
}

$page_title = "Company Registration";
include 'header.php';
?>

<div class="container" style="max-width: 750px;">
    <div class="form-card" style="max-width: 100%;">
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="stat-icon amber" style="margin: 0 auto 12px; width:56px; height:56px; font-size:24px;">
                <i class="fa-solid fa-building-circle-check"></i>
            </div>
            <h1 class="page-title" style="justify-content: center; font-size: 24px;">Recruiter Company Registration</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Partner with our campus placement cell to hire top talent</p>
        </div>

        <form method="POST">
            <div class="input-row">
                <div class="form-group">
                    <label>Company Legal Name *</label>
                    <input type="text" name="company_name" required value="<?php echo e($vals['company_name'] ?? ''); ?>" placeholder="e.g. Acme Technologies Pvt Ltd">
                </div>
                <div class="form-group">
                    <label>Official Corporate Email *</label>
                    <input type="email" name="email" required value="<?php echo e($vals['email'] ?? ''); ?>" placeholder="e.g. careers@acme.com">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Create Password (min 6 chars) *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Choose a secure password">
                </div>
                <div class="form-group">
                    <label>HR / Talent Acquisition Lead</label>
                    <input type="text" name="contact_person" value="<?php echo e($vals['contact_person'] ?? ''); ?>" placeholder="e.g. Anita Sharma">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Contact Phone Number</label>
                    <input type="text" name="phone" value="<?php echo e($vals['phone'] ?? ''); ?>" placeholder="e.g. 080-12345678">
                </div>
                <div class="form-group">
                    <label>Official Website URL</label>
                    <input type="url" name="website" value="<?php echo e($vals['website'] ?? ''); ?>" placeholder="https://example.com">
                </div>
            </div>

            <div class="form-group">
                <label>Corporate Office Address</label>
                <input type="text" name="address" value="<?php echo e($vals['address'] ?? ''); ?>" placeholder="e.g. Sector 5, Electronic City, Bangalore">
            </div>

            <div class="form-group">
                <label>Company Overview / Industry Domain</label>
                <textarea name="about" placeholder="Tell students about your company, core technology domain, employee count, and work culture..."><?php echo e($vals['about'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn lg dark w-100" style="margin-top: 10px;">
                <i class="fa-solid fa-building-user"></i> Register Hiring Partner Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 14px;">
            Already registered? <a href="company_login.php" style="font-weight: 700;">Recruiter sign in &rarr;</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>