<?php
if (!isset($page_title)) $page_title = "Placement & Recruitment Portal";
$current_page = basename($_SERVER['PHP_SELF']);

// Calculate counts for dynamic navigation badges
$nav_notif_count = 0;
if (isset($conn) && isset($_SESSION['student_id'])) {
    $nav_notif_count = get_student_unread_count($conn, $_SESSION['student_id']);
}

$nav_pending_companies = 0;
if (isset($conn) && isset($_SESSION['admin_id'])) {
    $res = $conn->query("SELECT COUNT(*) AS c FROM companies WHERE status='pending'");
    if ($res) {
        $nav_pending_companies = (int)($res->fetch_assoc()['c'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> | Placement Portal</title>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Main Style -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="nav">
    <a class="brand" href="index.php">
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Placement<span style="color:#60a5fa">Portal</span></span>
        <span class="badge-pill">v2.0</span>
    </a>

    <div class="navlinks">
        <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i> Home
        </a>
        <a href="jobs.php" class="<?php echo in_array($current_page, ['jobs.php', 'job_details.php']) ? 'active' : ''; ?>">
            <i class="fa-solid fa-briefcase"></i> Explore Jobs
        </a>
        <a href="about.php" class="<?php echo $current_page === 'about.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-circle-info"></i> About
        </a>

        <?php if (isset($_SESSION['student_id'])): ?>
            <a href="student_dashboard.php" class="<?php echo $current_page === 'student_dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="my_applications.php" class="<?php echo $current_page === 'my_applications.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-signature"></i> My Applications
            </a>
            <a href="saved_jobs.php" class="<?php echo $current_page === 'saved_jobs.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-bookmark"></i> Saved Jobs
            </a>
            <a href="student_notifications.php" class="<?php echo $current_page === 'student_notifications.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-bell"></i> Alerts
                <?php if ($nav_notif_count > 0): ?>
                    <span class="nav-count-badge"><?php echo $nav_notif_count; ?></span>
                <?php endif; ?>
            </a>
            <span class="nav-user-pill">
                <i class="fa-solid fa-user-graduate"></i>
                <a href="student_profile.php" style="color:inherit; padding:0;"><?php echo e($_SESSION['student_name'] ?? 'Student'); ?></a>
            </span>
            <a href="logout.php" class="btn danger sm" style="color:#fff;">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>

        <?php elseif (isset($_SESSION['company_id'])): ?>
            <a href="company_dashboard.php" class="<?php echo $current_page === 'company_dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="post_job.php" class="<?php echo $current_page === 'post_job.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-circle-plus"></i> Post Job
            </a>
            <a href="company_jobs.php" class="<?php echo in_array($current_page, ['company_jobs.php', 'edit_job.php']) ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i> Manage Jobs
            </a>
            <a href="company_applicants.php" class="<?php echo in_array($current_page, ['company_applicants.php', 'update_application.php']) ? 'active' : ''; ?>">
                <i class="fa-solid fa-users"></i> Applicants
            </a>
            <span class="nav-user-pill">
                <i class="fa-solid fa-building"></i>
                <a href="company_profile.php" style="color:inherit; padding:0;"><?php echo e($_SESSION['company_name'] ?? 'Company'); ?></a>
            </span>
            <a href="logout.php" class="btn danger sm" style="color:#fff;">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>

        <?php elseif (isset($_SESSION['admin_id'])): ?>
            <a href="admin_dashboard.php" class="<?php echo $current_page === 'admin_dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="admin_students.php" class="<?php echo in_array($current_page, ['admin_students.php', 'admin_student_view.php']) ? 'active' : ''; ?>">
                <i class="fa-solid fa-user-graduate"></i> Students
            </a>
            <a href="admin_companies.php" class="<?php echo $current_page === 'admin_companies.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-building"></i> Companies
                <?php if ($nav_pending_companies > 0): ?>
                    <span class="nav-count-badge"><?php echo $nav_pending_companies; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_jobs.php" class="<?php echo $current_page === 'admin_jobs.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-briefcase"></i> Jobs
            </a>
            <a href="admin_reports.php" class="<?php echo $current_page === 'admin_reports.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-column"></i> Reports
            </a>
            <span class="nav-user-pill">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Admin</span>
            </span>
            <a href="logout.php" class="btn danger sm" style="color:#fff;">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>

        <?php else: ?>
            <a href="login.php" class="btn secondary sm">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </a>
            <a href="student_register.php" class="btn sm">
                <i class="fa-solid fa-user-plus"></i> Student Sign Up
            </a>
        <?php endif; ?>
    </div>
</nav>

<div class="container no-print" style="margin-top: 15px; margin-bottom: 0;">
    <?php if (function_exists('display_flash')) display_flash(); ?>
</div>
