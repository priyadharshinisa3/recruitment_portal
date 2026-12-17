<?php
require 'config.php';

if (is_admin()) {
    header("Location: admin_dashboard.php");
    exit;
}

$u_val = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $u = trim($_POST["username"] ?? '');
    $p = $_POST["password"] ?? '';
    $u_val = $u;

    if (empty($u) || empty($p)) {
        set_flash('error', 'Please enter both administrator username and password.');
    } else {
        $stmt = $conn->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->bind_param("s", $u);
        $stmt->execute();
        $a = $stmt->get_result()->fetch_assoc();

        if ($a && password_verify($p, $a["password"])) {
            $_SESSION["admin_id"] = $a["admin_id"];
            $_SESSION["admin_name"] = $a["username"];
            set_flash('success', 'Logged in to Placement Cell Console.');
            header("Location: admin_dashboard.php");
            exit;
        } else {
            set_flash('error', 'Invalid administrator username or password.');
        }
    }
}

$page_title = "Placement Cell Admin Login";
include 'header.php';
?>

<div class="container" style="max-width: 480px;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="stat-icon purple" style="margin: 0 auto 12px; width:56px; height:56px; font-size:24px;">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h1 class="page-title" style="justify-content: center; font-size: 24px;">Placement Officer Login</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Administrative portal for TPO staff and placement coordinators</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Admin Username *</label>
                <input type="text" name="username" required value="<?php echo e($u_val); ?>" placeholder="e.g. admin" autofocus>
            </div>

            <div class="form-group">
                <label>Security Password *</label>
                <input type="password" name="password" required placeholder="Enter administrative password">
            </div>

            <button type="submit" class="btn lg w-100" style="background:#8b5cf6; margin-top: 8px;">
                <i class="fa-solid fa-lock-open"></i> Unlock Admin Console
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 13px; color: #64748b;">
            <p>
                Having trouble accessing? <a href="reset_admin.php" style="color:var(--primary);">Emergency Credential Recovery &rarr;</a>
            </p>
        </div>

        <!-- Demo credentials pill -->
        <div style="margin-top: 18px; padding: 10px 14px; background: #f5f3ff; border: 1px dashed #ddd6fe; border-radius: 6px; font-size: 12px; color: #6d28d9; text-align: center;">
            <i class="fa-solid fa-key"></i> Default Admin: <code>admin</code> / <code>admin123</code>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>