<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$page_title = "My Applications";

$query = "
    SELECT a.*, j.job_title, j.location, j.package, c.company_name, c.email AS company_email,
           (SELECT interview_id FROM interviews i WHERE i.job_id = a.job_id AND i.student_id = a.student_id LIMIT 1) AS interview_id
    FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    JOIN companies c ON j.company_id = c.company_id
    WHERE a.student_id = ?
    ORDER BY a.applied_on DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $sid);
$stmt->execute();
$applications = $stmt->get_result();

// Count totals by status
$total_applied = 0;
$total_shortlisted = 0;
$total_selected = 0;
$total_rejected = 0;

$app_list = [];
while ($row = $applications->fetch_assoc()) {
    $app_list[] = $row;
    if ($row['status'] === 'applied') $total_applied++;
    elseif ($row['status'] === 'shortlisted') $total_shortlisted++;
    elseif ($row['status'] === 'selected') $total_selected++;
    elseif ($row['status'] === 'rejected') $total_rejected++;
}

include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-file-signature" style="color:var(--primary);"></i> My Job Applications</h1>
            <p class="page-subtitle">Track your application pipeline, interview updates, and placement status in real-time</p>
        </div>
        <a href="jobs.php" class="btn secondary sm"><i class="fa-solid fa-plus"></i> Apply for More Jobs</a>
    </div>

    <!-- Application Metrics Bar -->
    <div class="grid-4" style="margin-bottom: 25px;">
        <div class="stat stat-blue">
            <div class="stat-icon"><i class="fa-solid fa-paper-plane"></i></div>
            <div class="stat-details">
                <h2><?php echo count($app_list); ?></h2>
                <p>Total Submitted</p>
            </div>
        </div>
        <div class="stat stat-purple">
            <div class="stat-icon purple"><i class="fa-solid fa-list-check"></i></div>
            <div class="stat-details">
                <h2><?php echo $total_shortlisted; ?></h2>
                <p>Shortlisted</p>
            </div>
        </div>
        <div class="stat stat-green">
            <div class="stat-icon green"><i class="fa-solid fa-trophy"></i></div>
            <div class="stat-details">
                <h2><?php echo $total_selected; ?></h2>
                <p>Selected / Offers</p>
            </div>
        </div>
        <div class="stat stat-amber">
            <div class="stat-icon amber"><i class="fa-solid fa-clock"></i></div>
            <div class="stat-details">
                <h2><?php echo $total_applied; ?></h2>
                <p>Under Review</p>
            </div>
        </div>
    </div>

    <!-- Applications List -->
    <?php if (count($app_list) > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Job Role & Company</th>
                        <th>Applied On</th>
                        <th>Status & Pipeline</th>
                        <th>Remarks / Notes</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($app_list as $app): ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($app['job_title']); ?></strong><br>
                                <span style="color: var(--primary); font-size: 13px;"><i class="fa-regular fa-building"></i> <?php echo e($app['company_name']); ?></span> &bull; 
                                <span style="color: var(--text-muted); font-size: 12px;"><?php echo e($app['location'] ?: 'Multiple'); ?></span>
                            </td>

                            <td>
                                <div style="font-size: 13px; font-weight: 600;"><?php echo date('M d, Y', strtotime($app['applied_on'])); ?></div>
                                <div style="font-size: 11px; color: #94a3b8;"><?php echo date('h:i A', strtotime($app['applied_on'])); ?></div>
                            </td>

                            <td>
                                <!-- Pipeline Visualization -->
                                <?php if ($app['status'] === 'rejected'): ?>
                                    <span class="badge badge-rejected"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
                                <?php else: ?>
                                    <div class="pipeline-tracker">
                                        <span class="pipeline-step done">Applied</span>
                                        <i class="fa-solid fa-chevron-right pipeline-arrow"></i>
                                        <span class="pipeline-step <?php echo in_array($app['status'], ['shortlisted', 'selected']) ? 'done' : ($app['status'] === 'applied' ? 'active' : ''); ?>">
                                            Shortlist
                                        </span>
                                        <i class="fa-solid fa-chevron-right pipeline-arrow"></i>
                                        <span class="pipeline-step <?php echo !empty($app['interview_id']) ? 'done' : ''; ?>">
                                            Interview
                                        </span>
                                        <i class="fa-solid fa-chevron-right pipeline-arrow"></i>
                                        <span class="pipeline-step <?php echo $app['status'] === 'selected' ? 'done' : ''; ?>">
                                            Offer
                                        </span>
                                    </div>
                                    <div style="margin-top: 4px;">
                                        <span class="badge badge-<?php echo e($app['status']); ?>">Stage: <?php echo e($app['status']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($app['remarks'])): ?>
                                    <span style="font-size: 13px; color: #334155;"><?php echo e($app['remarks']); ?></span>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #94a3b8;">Profile under active screening</span>
                                <?php endif; ?>
                            </td>

                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    <?php if ($app['status'] === 'selected'): ?>
                                        <a href="offer_letter.php?id=<?php echo $app['application_id']; ?>" target="_blank" class="btn success sm" title="Official Offer Letter">
                                            <i class="fa-solid fa-file-contract"></i> Offer Letter
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!empty($app['interview_id'])): ?>
                                        <a href="student_interviews.php" class="btn sm" style="background:#8b5cf6;" title="View Scheduled Interview">
                                            <i class="fa-solid fa-calendar-check"></i> Interview
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($app['status'] === 'applied'): ?>
                                        <a href="withdraw_application.php?id=<?php echo $app['application_id']; ?>" 
                                           onclick="return confirm('Are you sure you want to withdraw this application?');" 
                                           class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;" title="Withdraw Application">
                                            <i class="fa-solid fa-ban"></i> Withdraw
                                        </a>
                                    <?php endif; ?>

                                    <a href="job_details.php?id=<?php echo $app['job_id']; ?>" class="btn secondary sm" title="View Job Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-folder-open" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Applications Yet</h3>
            <p style="color: var(--text-muted); max-width: 450px; margin: 8px auto 20px;">
                You haven't submitted any job applications yet. Browse the open campus drives and submit your first application today!
            </p>
            <a href="jobs.php" class="btn"><i class="fa-solid fa-magnifying-glass"></i> Explore Job Openings</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>