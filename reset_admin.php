<?php
require 'config.php';

$message = "";
$type = "";

// Check if admin is logged in or if someone needs to emergency reset credentials
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? 'update';

    
     if ($action === 'update') { 
        require_admin();
        $admin_id = (int)$_SESSION['admin_id'];
        $new_username = trim($_POST['username'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($new_username)) {
            set_flash('error', 'Username cannot be blank.');
        } elseif (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                set_flash('error', 'New password must be at least 6 characters.');
            } elseif ($new_password !== $confirm_password) {
                set_flash('error', 'New password and confirmation do not match.');
            } else {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin SET username = ?, password = ? WHERE admin_id = ?");
                $stmt->bind_param("ssi", $new_username, $hash, $admin_id);
                $stmt->execute();
                $_SESSION['admin_name'] = $new_username;
                set_flash('success', 'Admin credentials updated successfully.');
            }
        } else {
            $stmt = $conn->prepare("UPDATE admin SET username = ? WHERE admin_id = ?");
            $stmt->bind_param("si", $new_username, $admin_id);
            $stmt->execute();
            $_SESSION['admin_name'] = $new_username;
            set_flash('success', 'Admin username updated successfully.');
        }

        header("Location: reset_admin.php");
        exit;
    }
}

$page_title = "Admin Account & Diagnostics";
include 'header.php';

$current_admin = null;
if (is_admin()) {
    $aid = (int)$_SESSION['admin_id'];
    $current_admin = $conn->query("SELECT * FROM admin WHERE admin_id = $aid")->fetch_assoc();
}
?>

<div class="container" style="max-width: 750px;">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-sliders" style="color:var(--primary);"></i> Admin Security & Diagnostics</h1>
            <p class="page-subtitle">Manage administrative login credentials and system environment health</p>
        </div>
        <?php if (is_admin()): ?>
            <a href="admin_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <?php else: ?>
            <a href="admin_login.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> Admin Login</a>
        <?php endif; ?>
    </div>

    <?php if (is_admin()): ?>
        <!-- Update Admin Credentials Form -->
        <div class="card" style="margin-bottom: 25px;">
            <h3 style="font-size: 17px; margin-bottom: 15px; color: var(--secondary);">
                <i class="fa-solid fa-user-shield"></i> Update Administrator Credentials
            </h3>
            <form method="POST">
                <input type="hidden" name="action" value="update">

                <div class="form-group">
                    <label>Admin Username *</label>
                    <input type="text" name="username" required value="<?php echo e($current_admin['username'] ?? 'admin'); ?>">
                </div>

                <div class="form-group">
                    <label>New Password (leave blank to keep current)</label>
                    <input type="password" name="new_password" minlength="6" placeholder="Enter new strong password">
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" minlength="6" placeholder="Re-enter new password">
                </div>

                <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Update Admin Account</button>
            </form>
        </div>
    <?php endif; ?>

   

    <!-- System Diagnostics Card -->
    <div class="card">
        <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
            <i class="fa-solid fa-server"></i> System Health & Environment Diagnostics
        </h3>
        <table style="font-size: 13px;">
            <tr>
                <td>PHP Runtime Version</td>
                <td><strong><?php echo PHP_VERSION; ?></strong></td>
            </tr>
            <tr>
                <td>MySQL Server Version</td>
                <td><strong><?php echo $conn->server_info; ?></strong></td>
            </tr>
            <tr>
                <td>Uploads Directory Writable</td>
                <td>
                    <?php if (is_writable('uploads')): ?>
                        <span class="badge badge-open"><i class="fa-solid fa-check"></i> Writable</span>
                    <?php else: ?>
                        <span class="badge badge-closed">Not Writable</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Password Encryption Algorithm</td>
                <td><code>BCRYPT (Cost 10)</code></td>
            </tr>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>