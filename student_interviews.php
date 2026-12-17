<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION["student_id"];

$query = "
    SELECT i.*, j.job_title, j.location, c.company_name, c.email AS company_email, c.phone AS company_phone
    FROM interviews i
    JOIN jobs j ON i.job_id = j.job_id
    JOIN companies c ON i.company_id = c.company_id
    WHERE i.student_id = ?
    ORDER BY i.interview_date DESC, i.interview_time DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $sid);
$stmt->execute();
$interviews = $stmt->get_result();

$page_title = "Interview Schedule";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-calendar-check" style="color:#8b5cf6;"></i> My Interview Schedule</h1>
            <p class="page-subtitle">All your upcoming and past interview calls from recruiters</p>
        </div>
        <a href="student_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <?php if ($interviews && $interviews->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Company & Job Role</th>
                        <th>Interview Round</th>
                        <th>Date & Time</th>
                        <th>Mode & Venue / Link</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($in = $interviews->fetch_assoc()): ?>
                        <?php 
                        $int_timestamp = strtotime($in['interview_date'] . ' ' . $in['interview_time']);
                        $is_upcoming = ($int_timestamp >= time());
                        $days_diff = round(($int_timestamp - time()) / 86400);
                        ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($in['company_name']); ?></strong><br>
                                <span style="font-size: 13px; color: var(--primary);"><i class="fa-solid fa-briefcase"></i> <?php echo e($in['job_title']); ?></span>
                            </td>

                            <td>
                                <span class="badge" style="background:#ede9fe; color:#6d28d9;">
                                    <?php echo e($in['interview_round'] ?: 'Evaluation Round'); ?>
                                </span>
                            </td>

                            <td>
                                <div style="font-size: 14px; font-weight: 700; color: #1e293b;">
                                    <i class="fa-regular fa-calendar"></i> <?php echo date('M d, Y', strtotime($in['interview_date'])); ?>
                                </div>
                                <div style="font-size: 12px; color: #64748b;">
                                    <i class="fa-regular fa-clock"></i> <?php echo date('h:i A', strtotime($in['interview_time'])); ?>
                                </div>
                                <?php if ($is_upcoming): ?>
                                    <span style="font-size: 11px; color: #059669; font-weight: 600;">
                                        <?php echo ($days_diff == 0) ? '● Scheduled for Today!' : '● In ' . $days_diff . ' days'; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="font-size: 11px; color: #94a3b8;">Conducted</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div style="font-size: 13px; margin-bottom: 4px;">
                                    <strong>Mode:</strong> 
                                    <span class="badge <?php echo $in['mode'] === 'Online' ? 'badge-applied' : 'badge-pending'; ?>">
                                        <?php echo e($in['mode']); ?>
                                    </span>
                                </div>
                                <div style="font-size: 13px; color: #334155; max-width: 320px; word-break: break-word;">
                                    <?php echo nl2br(e($in['meeting_details'])); ?>
                                </div>
                            </td>

                            <td>
                                <span class="badge <?php echo $is_upcoming ? 'badge-open' : 'badge-closed'; ?>">
                                    <?php echo e($in['status'] ?: ($is_upcoming ? 'Scheduled' : 'Completed')); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-calendar-xmark" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Scheduled Interviews</h3>
            <p style="color: var(--text-muted); max-width: 450px; margin: 8px auto 20px;">
                You don't have any interviews scheduled right now. When companies shortlist your application and invite you for an interview, the meeting details will appear here.
            </p>
            <a href="my_applications.php" class="btn secondary">Check My Application Status</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>