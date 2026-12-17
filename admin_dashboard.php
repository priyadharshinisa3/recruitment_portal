<?php
require 'config.php';
require_admin();

// Metrics
$students_total = (int)$conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()["c"];
$students_active = (int)$conn->query("SELECT COUNT(*) AS c FROM students WHERE status='active'")->fetch_assoc()["c"];

$companies_total = (int)$conn->query("SELECT COUNT(*) AS c FROM companies")->fetch_assoc()["c"];
$companies_approved = (int)$conn->query("SELECT COUNT(*) AS c FROM companies WHERE status='approved'")->fetch_assoc()["c"];
$companies_pending = (int)$conn->query("SELECT COUNT(*) AS c FROM companies WHERE status='pending'")->fetch_assoc()["c"];

$jobs_total = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs")->fetch_assoc()["c"];
$jobs_open = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE status='open' AND (last_date IS NULL OR last_date >= CURDATE())")->fetch_assoc()["c"];

$apps_total = (int)$conn->query("SELECT COUNT(*) AS c FROM applications")->fetch_assoc()["c"];
$apps_selected = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status='selected'")->fetch_assoc()["c"];

// Placement percentage
$placement_rate = ($students_total > 0) ? round(($apps_selected / $students_total) * 100, 1) : 0;

// Branch / Course Placement Breakdown
$branch_stats = $conn->query("
    SELECT s.course, s.branch, COUNT(DISTINCT s.student_id) AS total_candidates,
           COUNT(DISTINCT CASE WHEN a.status = 'selected' THEN s.student_id END) AS placed_candidates
    FROM students s
    LEFT JOIN applications a ON s.student_id = a.student_id
    GROUP BY s.course, s.branch
    ORDER BY total_candidates DESC LIMIT 4
");

// Recent Registered Students
$recent_students = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 4");

// Recent Applications
$recent_apps = $conn->query("
    SELECT a.*, s.full_name, c.company_name, j.job_title 
    FROM applications a 
    JOIN students s ON a.student_id = s.student_id 
    JOIN jobs j ON a.job_id = j.job_id 
    JOIN companies c ON j.company_id = c.company_id 
    ORDER BY a.applied_on DESC LIMIT 5
");

$page_title = "Placement Cell Admin Dashboard";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-shield-halved" style="color:var(--primary);"></i> Placement Officer Dashboard</h1>
            <p class="page-subtitle">Central Management Console &bull; Campus Placements, Recruiters & Student Analytics</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="admin_reports.php" class="btn sm"><i class="fa-solid fa-chart-pie"></i> Detailed Reports</a>
            <a href="export_csv.php?type=placed" class="btn success sm"><i class="fa-solid fa-file-excel"></i> Export Placed List</a>
        </div>
    </div>

    <!-- Alert for pending approvals -->
    <?php if ($companies_pending > 0): ?>
        <div class="alert info" style="background:#fffbeb; border-color:#fde68a; color:#92400e;">
            <i class="fa-solid fa-clock-rotate-left"></i> 
            You have <strong><?php echo $companies_pending; ?> company registration(s)</strong> waiting for verification. 
            <a href="admin_companies.php" style="margin-left: 10px; font-weight: bold; text-decoration: underline;">Review Companies &rarr;</a>
        </div>
    <?php endif; ?>

    <!-- KPI Metrics Grid -->
    <div class="grid-4" style="margin-bottom: 25px;">
        <div class="stat stat-blue">
            <div class="stat-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <div class="stat-details">
                <h2><?php echo $students_total; ?></h2>
                <p>Enrolled Students</p>
            </div>
        </div>

        <div class="stat stat-amber">
            <div class="stat-icon amber"><i class="fa-solid fa-building"></i></div>
            <div class="stat-details">
                <h2><?php echo $companies_approved; ?> <span style="font-size:14px; font-weight:normal; color:#64748b;">(<?php echo $companies_total; ?> total)</span></h2>
                <p>Active Recruiters</p>
            </div>
        </div>

        <div class="stat stat-purple">
            <div class="stat-icon purple"><i class="fa-solid fa-briefcase"></i></div>
            <div class="stat-details">
                <h2><?php echo $jobs_open; ?> <span style="font-size:14px; font-weight:normal; color:#64748b;">(<?php echo $jobs_total; ?> total)</span></h2>
                <p>Live Job Drives</p>
            </div>
        </div>

        <div class="stat stat-green">
            <div class="stat-icon green"><i class="fa-solid fa-trophy"></i></div>
            <div class="stat-details">
                <h2><?php echo $apps_selected; ?> <span style="font-size:15px; color:#15803d;">(<?php echo $placement_rate; ?>%)</span></h2>
                <p>Students Placed</p>
            </div>
        </div>
    </div>

    <!-- Triple Management Action Cards -->
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-bottom: 30px;">
        <div class="card" style="border-top: 3px solid var(--primary);">
            <h3 style="font-size: 17px; margin-bottom: 8px;"><i class="fa-solid fa-user-graduate" style="color:var(--primary);"></i> Students</h3>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Inspect student academic records, CGPA scores, resume PDFs, and toggle active/blocked statuses.
            </p>
            <a class="btn secondary sm w-100" href="admin_students.php">Manage Students &rarr;</a>
        </div>

        <div class="card" style="border-top: 3px solid var(--warning);">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="font-size: 17px; margin-bottom: 8px;"><i class="fa-solid fa-building" style="color:var(--warning);"></i> Recruiters</h3>
                <?php if ($companies_pending > 0): ?>
                    <span class="badge badge-pending"><?php echo $companies_pending; ?> Pending</span>
                <?php endif; ?>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Review new recruiter signups, approve credentials, monitor company contact profiles, or block violators.
            </p>
            <a class="btn secondary sm w-100" href="admin_companies.php">Manage Companies &rarr;</a>
        </div>

        <div class="card" style="border-top: 3px solid #8b5cf6;">
            <h3 style="font-size: 17px; margin-bottom: 8px;"><i class="fa-solid fa-briefcase" style="color:#8b5cf6;"></i> Campus Drives</h3>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Oversee all open and archived campus job vacancies, view candidate applicants, or close postings.
            </p>
            <a class="btn secondary sm w-100" href="admin_jobs.php">Manage Jobs &rarr;</a>
        </div>

        <div class="card" style="border-top: 3px solid var(--success);">
            <h3 style="font-size: 17px; margin-bottom: 8px;"><i class="fa-solid fa-chart-pie" style="color:var(--success);"></i> Analytics & Reports</h3>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Generate placement summaries, departmental performance statistics, and export CSV sheets for official audits.
            </p>
            <a class="btn sm w-100" href="admin_reports.php">Generate Reports &rarr;</a>
        </div>
    </div>

    <!-- Department-wise Placement Breakdown -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; align-items: start; margin-bottom: 30px;">
        
        <!-- Department Table -->
        <div class="card">
            <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                <i class="fa-solid fa-sitemap"></i> Department Placement Highlights
            </h3>
            <div class="table-card" style="box-shadow: none; border: 1px solid var(--border);">
                <table>
                    <thead>
                        <tr>
                            <th>Course / Branch</th>
                            <th>Total Students</th>
                            <th>Placed</th>
                            <th>Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($branch_stats && $branch_stats->num_rows > 0): ?>
                            <?php while ($b = $branch_stats->fetch_assoc()): ?>
                                <?php 
                                $r = ($b['total_candidates'] > 0) ? round(($b['placed_candidates'] / $b['total_candidates']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($b['course'] ?: 'General'); ?></strong><br>
                                        <span style="font-size:12px; color:var(--text-muted);"><?php echo e($b['branch'] ?: 'All Branches'); ?></span>
                                    </td>
                                    <td><?php echo $b['total_candidates']; ?></td>
                                    <td><span class="badge badge-selected"><?php echo $b['placed_candidates']; ?></span></td>
                                    <td><strong><?php echo $r; ?>%</strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; color:#94a3b8;">No departmental records yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Portal Activity Table -->
        <div class="card">
            <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                <i class="fa-solid fa-clock-rotate-left"></i> Latest Applications Received
            </h3>
            <div class="table-card" style="box-shadow: none; border: 1px solid var(--border);">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Job Role & Company</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_apps && $recent_apps->num_rows > 0): ?>
                            <?php while ($ra = $recent_apps->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($ra['full_name']); ?></strong><br>
                                        <span style="font-size:11px; color:#94a3b8;"><?php echo date('M d, h:i A', strtotime($ra['applied_on'])); ?></span>
                                    </td>
                                    <td>
                                        <span style="font-size:13px; color:var(--secondary); font-weight:600;"><?php echo e($ra['job_title']); ?></span><br>
                                        <span style="font-size:12px; color:var(--primary);"><?php echo e($ra['company_name']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo e($ra['status']); ?>" style="font-size:11px;"><?php echo e($ra['status']); ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align:center; color:#94a3b8;">No applications submitted yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>