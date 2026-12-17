<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION["student_id"];

// Fetch student details
$st = $conn->query("SELECT * FROM students WHERE student_id = $sid")->fetch_assoc();

// Statistics
$apps_total = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE student_id = $sid")->fetch_assoc()["c"];
$apps_shortlisted = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE student_id = $sid AND status IN ('shortlisted', 'selected')")->fetch_assoc()["c"];
$notes_unread = (int)$conn->query("SELECT COUNT(*) AS c FROM notifications WHERE student_id = $sid AND is_read = 0")->fetch_assoc()["c"];
$ints_count = (int)$conn->query("SELECT COUNT(*) AS c FROM interviews WHERE student_id = $sid AND interview_date >= CURDATE()")->fetch_assoc()["c"];
$saved_count = (int)$conn->query("SELECT COUNT(*) AS c FROM saved_jobs WHERE student_id = $sid")->fetch_assoc()["c"];

// Recent Applications (latest 3)
$recent_apps = $conn->query("
    SELECT a.*, j.job_title, c.company_name, j.location 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.job_id 
    JOIN companies c ON j.company_id = c.company_id 
    WHERE a.student_id = $sid 
    ORDER BY a.applied_on DESC LIMIT 3
");

// Upcoming Interviews
$upcoming_ints = $conn->query("
    SELECT i.*, j.job_title, c.company_name 
    FROM interviews i 
    JOIN jobs j ON i.job_id = j.job_id 
    JOIN companies c ON i.company_id = c.company_id 
    WHERE i.student_id = $sid AND i.interview_date >= CURDATE() 
    ORDER BY i.interview_date, i.interview_time LIMIT 2
");

$page_title = "Student Dashboard";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">
                Welcome back, <?php echo e($st["full_name"] ?? $_SESSION["student_name"]); ?> 👋
            </h1>
            <p class="page-subtitle">
                <?php echo e($st['course'] ?: 'Student'); ?> <?php echo !empty($st['branch']) ? ' &bull; ' . e($st['branch']) : ''; ?> 
                &bull; <?php echo e($st['college'] ?: 'Campus'); ?>
            </p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="jobs.php" class="btn sm"><i class="fa-solid fa-magnifying-glass"></i> Find Jobs</a>
            <a href="student_profile.php" class="btn secondary sm"><i class="fa-solid fa-user-pen"></i> Edit Profile</a>
        </div>
    </div>

    <!-- Stat Metric Cards -->
    <div class="grid-4" style="margin-bottom: 25px;">
        <div class="stat stat-blue">
            <div class="stat-icon"><i class="fa-solid fa-paper-plane"></i></div>
            <div class="stat-details">
                <h2><?php echo $apps_total; ?></h2>
                <p>Applications</p>
            </div>
        </div>

        <div class="stat stat-green">
            <div class="stat-icon green"><i class="fa-solid fa-list-check"></i></div>
            <div class="stat-details">
                <h2><?php echo $apps_shortlisted; ?></h2>
                <p>Shortlisted / Selected</p>
            </div>
        </div>

        <div class="stat stat-purple">
            <div class="stat-icon purple"><i class="fa-solid fa-calendar-days"></i></div>
            <div class="stat-details">
                <h2><?php echo $ints_count; ?></h2>
                <p>Upcoming Interviews</p>
            </div>
        </div>

        <div class="stat stat-amber">
            <div class="stat-icon amber"><i class="fa-solid fa-bell"></i></div>
            <div class="stat-details">
                <h2><?php echo $notes_unread; ?></h2>
                <p>New Notifications</p>
            </div>
        </div>
    </div>

    <!-- Main Content Layout -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Left: Quick Actions & Recent Applications -->
        <div>
            <!-- Quick Navigation Tiles -->
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 25px;">
                <div class="card" style="padding: 18px; text-align: center;">
                    <i class="fa-solid fa-id-badge" style="font-size: 26px; color: var(--primary); margin-bottom: 8px;"></i>
                    <h4 style="font-size: 15px; margin-bottom: 4px;">My Profile</h4>
                    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">Resume & Academics</p>
                    <a class="btn secondary sm w-100" href="student_profile.php">Manage</a>
                </div>

                <div class="card" style="padding: 18px; text-align: center;">
                    <i class="fa-solid fa-file-signature" style="font-size: 26px; color: #10b981; margin-bottom: 8px;"></i>
                    <h4 style="font-size: 15px; margin-bottom: 4px;">Applications</h4>
                    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">Track Status & Offers</p>
                    <a class="btn secondary sm w-100" href="my_applications.php">View (<?php echo $apps_total; ?>)</a>
                </div>

                <div class="card" style="padding: 18px; text-align: center;">
                    <i class="fa-solid fa-bookmark" style="font-size: 26px; color: #f59e0b; margin-bottom: 8px;"></i>
                    <h4 style="font-size: 15px; margin-bottom: 4px;">Saved Jobs</h4>
                    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">Bookmarked Openings</p>
                    <a class="btn secondary sm w-100" href="saved_jobs.php">View (<?php echo $saved_count; ?>)</a>
                </div>
            </div>

            <!-- Recent Applications Card -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3 style="font-size: 17px; color: var(--secondary);">
                        <i class="fa-solid fa-clock-rotate-left"></i> Recent Applications
                    </h3>
                    <a href="my_applications.php" style="font-size: 13px; font-weight: 600;">View All &rarr;</a>
                </div>

                <?php if ($recent_apps && $recent_apps->num_rows > 0): ?>
                    <div class="table-card" style="box-shadow: none; border: 1px solid var(--border);">
                        <table>
                            <thead>
                                <tr>
                                    <th>Role & Company</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($a = $recent_apps->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($a['job_title']); ?></strong><br>
                                            <span style="font-size: 12px; color: var(--text-muted);"><?php echo e($a['company_name']); ?></span>
                                        </td>
                                        <td style="font-size: 13px;"><?php echo date('M d, Y', strtotime($a['applied_on'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo e($a['status']); ?>"><?php echo e($a['status']); ?></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <?php if ($a['status'] === 'selected'): ?>
                                                <a href="offer_letter.php?id=<?php echo $a['application_id']; ?>" target="_blank" class="btn success sm">Offer</a>
                                            <?php else: ?>
                                                <a href="job_details.php?id=<?php echo $a['job_id']; ?>" class="btn secondary sm"><i class="fa-solid fa-eye"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 25px; color: var(--text-muted); font-size: 14px;">
                        You have not applied for any roles yet. <a href="jobs.php">Browse active jobs</a>.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Side: Upcoming Interviews & Notifications -->
        <div>
            <!-- Upcoming Interviews Card -->
            <div class="card" style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="font-size: 16px; color: var(--secondary);">
                        <i class="fa-solid fa-calendar-check" style="color:#8b5cf6;"></i> Interviews
                    </h3>
                    <a href="student_interviews.php" style="font-size: 12px;">View All</a>
                </div>

                <?php if ($upcoming_ints && $upcoming_ints->num_rows > 0): ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php while ($in = $upcoming_ints->fetch_assoc()): ?>
                            <div style="background: #f8fafc; border: 1px solid var(--border); border-left: 3px solid #8b5cf6; padding: 12px; border-radius: var(--radius-sm);">
                                <strong style="font-size: 14px; color: var(--secondary);"><?php echo e($in['job_title']); ?></strong>
                                <div style="font-size: 12px; color: var(--primary);"><?php echo e($in['company_name']); ?></div>
                                <div style="font-size: 12px; color: #475569; margin-top: 4px;">
                                    <i class="fa-regular fa-calendar"></i> <?php echo date('M d, Y', strtotime($in['interview_date'])); ?> at <?php echo date('h:i A', strtotime($in['interview_time'])); ?>
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    <i class="fa-solid fa-video"></i> Mode: <?php echo e($in['mode']); ?> (<?php echo e($in['interview_round'] ?? 'Round 1'); ?>)
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--text-muted);">
                        No upcoming interviews scheduled at the moment.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Notifications Shortcut Card -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="font-size: 16px; color: var(--secondary);">
                        <i class="fa-solid fa-bell" style="color:var(--warning);"></i> Recent Alerts
                    </h3>
                    <a href="student_notifications.php" style="font-size: 12px;">View All</a>
                </div>

                <?php
                $recent_notifs = $conn->query("SELECT * FROM notifications WHERE student_id = $sid ORDER BY created_at DESC LIMIT 3");
                if ($recent_notifs && $recent_notifs->num_rows > 0):
                ?>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php while ($n = $recent_notifs->fetch_assoc()): ?>
                            <div style="font-size: 13px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                                <div style="font-weight: 600; color: #1e293b;"><?php echo e($n['title']); ?></div>
                                <div style="color: #64748b; font-size: 12px;"><?php echo e(mb_strimwidth($n['message'], 0, 75, '...')); ?></div>
                                <div style="font-size: 10px; color: #94a3b8;"><?php echo date('M d, h:i A', strtotime($n['created_at'])); ?></div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--text-muted);">No notifications yet.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>