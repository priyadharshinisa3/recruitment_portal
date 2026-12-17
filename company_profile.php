<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = trim($_POST["company_name"] ?? '');
        $contact = trim($_POST["contact_person"] ?? '');
        $phone = trim($_POST["phone"] ?? '');
        $website = trim($_POST["website"] ?? '');
        $address = trim($_POST["address"] ?? '');
        $about = trim($_POST["about"] ?? '');

        if (!empty($name)) {
            $stmt = $conn->prepare("UPDATE companies SET company_name=?, contact_person=?, phone=?, website=?, address=?, about=? WHERE company_id=?");
            $stmt->bind_param("ssssssi", $name, $contact, $phone, $website, $address, $about, $cid);
            if ($stmt->execute()) {
                $_SESSION["company_name"] = $name;
                set_flash('success', 'Company profile updated successfully.');
            } else {
                set_flash('error', 'Failed to update company profile.');
            }
        } else {
            set_flash('error', 'Company name cannot be blank.');
        }

        header("Location: company_profile.php");
        exit;

    } elseif ($action === 'change_password') {
        $cur_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        $check = $conn->query("SELECT password FROM companies WHERE company_id = $cid")->fetch_assoc();
        if ($check && password_verify($cur_pass, $check['password'])) {
            if (strlen($new_pass) < 6) {
                set_flash('error', 'New password must be at least 6 characters.');
            } elseif ($new_pass !== $confirm_pass) {
                set_flash('error', 'New password confirmation does not match.');
            } else {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE companies SET password = ? WHERE company_id = ?");
                $upd->bind_param("si", $hash, $cid);
                $upd->execute();
                set_flash('success', 'Recruiter account password updated successfully!');
            }
        } else {
            set_flash('error', 'Current password is incorrect.');
        }

        header("Location: company_profile.php");
        exit;
    }
}

// Fetch current company data
$comp = $conn->query("SELECT * FROM companies WHERE company_id = $cid")->fetch_assoc();

$page_title = "Company Profile & Settings";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-building-user" style="color:var(--primary);"></i> Recruiter Profile & Settings</h1>
            <p class="page-subtitle">Manage company details, recruiter contact info, and login security</p>
        </div>
        <a href="company_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Company Information Form -->
        <div class="card">
            <h3 style="font-size: 18px; margin-bottom: 20px; color: var(--secondary);">
                <i class="fa-regular fa-building"></i> Company Information
            </h3>

            <form method="POST">
                <input type="hidden" name="action" value="update_profile">

                <div class="input-row">
                    <div class="form-group">
                        <label>Company Name *</label>
                        <input type="text" name="company_name" required value="<?php echo e($comp['company_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Registered Corporate Email</label>
                        <input type="email" value="<?php echo e($comp['email']); ?>" disabled style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                </div>

                <div class="input-row">
                    <div class="form-group">
                        <label>HR / Contact Person</label>
                        <input type="text" name="contact_person" value="<?php echo e($comp['contact_person']); ?>" placeholder="Name of HR / Recruiter">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo e($comp['phone']); ?>" placeholder="Contact phone">
                    </div>
                </div>

                <div class="form-group">
                    <label>Official Website URL</label>
                    <input type="url" name="website" value="<?php echo e($comp['website']); ?>" placeholder="https://example.com">
                </div>

                <div class="form-group">
                    <label>Headquarters / Office Address</label>
                    <input type="text" name="address" value="<?php echo e($comp['address']); ?>" placeholder="City, State, Country">
                </div>

                <div class="form-group">
                    <label>About Company / Overview</label>
                    <textarea name="about" placeholder="Tell students about your company, mission, work culture, and key domains..."><?php echo e($comp['about'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Save Profile Details</button>
            </form>
        </div>

        <!-- Right Side: Change Password & Verification Status -->
        <div>
            <!-- Status Card -->
            <div class="card" style="margin-bottom: 20px;">
                <h4 style="font-size: 15px; margin-bottom: 10px; color: var(--secondary);">Approval Status</h4>
                <div>
                    Status: <span class="badge badge-<?php echo e($comp['status']); ?>"><?php echo e($comp['status']); ?></span>
                </div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                    Your company account is verified by the campus placement administration.
                </p>
            </div>

            <!-- Password Change Card -->
            <div class="card">
                <h4 style="font-size: 16px; margin-bottom: 15px; color: var(--secondary);">
                    <i class="fa-solid fa-lock"></i> Update Password
                </h4>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label style="font-size:12px;">Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px;">New Password (min 6 chars)</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px;">Confirm New Password</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>

                    <button type="submit" class="btn secondary w-100 sm"><i class="fa-solid fa-key"></i> Update Password</button>
                </form>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
