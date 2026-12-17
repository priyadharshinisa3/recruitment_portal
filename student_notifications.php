<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION["student_id"];

// Handle actions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'mark_read') {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE student_id = $sid");
        set_flash('success', 'All notifications marked as read.');
    } elseif ($_GET['action'] === 'clear_all') {
        $conn->query("DELETE FROM notifications WHERE student_id = $sid");
        set_flash('info', 'All notifications cleared.');
    }
    header("Location: student_notifications.php");
    exit;
}

// Mark displayed notifications as read after page loads
$q = $conn->query("SELECT * FROM notifications WHERE student_id = $sid ORDER BY created_at DESC");

$page_title = "Notifications & Alerts";
include 'header.php';

// Mark them as read
$conn->query("UPDATE notifications SET is_read = 1 WHERE student_id = $sid");
?>

<div class="container" style="max-width: 800px;">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-bell" style="color:var(--warning);"></i> Notifications & Alerts</h1>
            <p class="page-subtitle">Stay informed about your application status changes, shortlists, and interview invitations</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="?action=mark_read" class="btn secondary sm"><i class="fa-solid fa-check-double"></i> Mark All Read</a>
            <a href="?action=clear_all" onclick="return confirm('Clear all notifications?');" class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;"><i class="fa-solid fa-trash"></i> Clear All</a>
        </div>
    </div>

    <?php if ($q && $q->num_rows > 0): ?>
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php while ($n = $q->fetch_assoc()): ?>
                <div class="card" style="padding: 18px 22px; border-left: 4px solid <?php echo $n['is_read'] ? 'var(--border)' : 'var(--primary)'; ?>; <?php if (!$n['is_read']) echo 'background:#f0f9ff;'; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                        <h3 style="font-size: 16px; color: var(--secondary); display:flex; align-items:center; gap:8px;">
                            <i class="fa-regular fa-bell" style="color:var(--primary);"></i> <?php echo e($n["title"]); ?>
                            <?php if (!$n['is_read']): ?>
                                <span class="badge badge-applied" style="font-size:10px;">New</span>
                            <?php endif; ?>
                        </h3>
                        <span style="font-size: 12px; color: #94a3b8;">
                            <i class="fa-regular fa-clock"></i> <?php echo date('M d, Y &bull; h:i A', strtotime($n["created_at"])); ?>
                        </span>
                    </div>
                    <p style="font-size: 14px; color: #334155; line-height: 1.6; margin: 0;">
                        <?php echo e($n["message"]); ?>
                    </p>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-bell-slash" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Notifications Yet</h3>
            <p style="color: var(--text-muted); margin: 8px 0 0;">
                You're all caught up! New application milestones and recruiter updates will show up here.
            </p>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>