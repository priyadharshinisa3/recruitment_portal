<?php
require 'config.php';
require_admin();

$page_title = "Placement Reports & Analytics";

// Calculate figures
$students = (int)$conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'];
$companies = (int)$conn->query("SELECT COUNT(*) AS total FROM companies")->fetch_assoc()['total'];
$approved_companies = (int)$conn->query("SELECT COUNT(*) AS total FROM companies WHERE status='approved'")->fetch_assoc()['total'];
$pending_companies = (int)$conn->query("SELECT COUNT(*) AS total FROM companies WHERE status='pending'")->fetch_assoc()['total'];

$jobs = (int)$conn->query("SELECT COUNT(*) AS total FROM jobs")->fetch_assoc()['total'];
$open_jobs = (int)$conn->query("SELECT COUNT(*) AS total FROM jobs WHERE status='open' AND (last_date IS NULL OR last_date >= CURDATE())")->fetch_assoc()['total'];
$closed_jobs = (int)$conn->query("SELECT COUNT(*) AS total FROM jobs WHERE status='closed' OR (last_date IS NOT NULL AND last_date < CURDATE())")->fetch_assoc()['total'];

$applications = (int)$conn->query("SELECT COUNT(*) AS total FROM applications")->fetch_assoc()['total'];
$shortlisted = (int)$conn->query("SELECT COUNT(*) AS total FROM applications WHERE status='shortlisted'")->fetch_assoc()['total'];
$selected = (int)$conn->query("SELECT COUNT(*) AS total FROM applications WHERE status='selected'")->fetch_assoc()['total'];
$rejected = (int)$conn->query("SELECT COUNT(*) AS total FROM applications WHERE status='rejected'")->fetch_assoc()['total'];

$placement_rate = ($students > 0) ? round(($selected / $students) * 100, 1) : 0;

// Placed Students List
$placed_list = $conn->query("
    SELECT a.*, s.full_name, s.email, s.course, s.branch, s.cgpa, s.college,
           j.job_title, j.package, c.company_name
    FROM applications a
    JOIN students s ON a.student_id = s.student_id
    JOIN jobs j ON a.job_id = j.job_id
    JOIN companies c ON j.company_id = c.company_id
    WHERE a.status = 'selected'
    ORDER BY a.updated_at DESC
");

// Branch breakdown
$branch_breakdown = $conn->query("
    SELECT s.course, s.branch, 
           COUNT(DISTINCT s.student_id) AS total_candidates,
           COUNT(DISTINCT CASE WHEN a.status = 'selected' THEN s.student_id END) AS placed_count
    FROM students s
    LEFT JOIN applications a ON s.student_id = a.student_id
    GROUP BY s.course, s.branch
    ORDER BY placed_count DESC
");

include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-chart-column" style="color:var(--primary);"></i> Campus Placement Reports & Analytics</h1>
            <p class="page-subtitle">Official placement statistics, recruiter participation records, and candidate selection logs</p>
        </div>
        <div style="display: flex; gap: 8px;" class="no-print">
            <button onclick="window.print()" class="btn secondary sm"><i class="fa-solid fa-print"></i> Print Summary</button>
            <a href="export_csv.php?type=placed" class="btn success sm"><i class="fa-solid fa-file-excel"></i> Export Placed List (CSV)</a>
            <a href="export_csv.php?type=students" class="btn sm"><i class="fa-solid fa-download"></i> Student Data (CSV)</a>
        </div>
    </div>

    <!-- KPI Metric Cards Grid -->
    <div class="grid-4" style="margin-bottom: 25px;">
        <div class="stat stat-blue">
            <div class="stat-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <div class="stat-details">
                <h2><?php echo $students; ?></h2>
                <p>Total Registered Students</p>
            </div>
        </div>

        <div class="stat stat-green">
            <div class="stat-icon green"><i class="fa-solid fa-trophy"></i></div>
            <div class="stat-details">
                <h2><?php echo $selected; ?> <span style="font-size:15px; color:#15803d;">(<?php echo $placement_rate; ?>%)</span></h2>
                <p>Selected / Placed</p>
            </div>
        </div>

        <div class="stat stat-amber">
            <div class="stat-icon amber"><i class="fa-solid fa-building"></i></div>
            <div class="stat-details">
                <h2><?php echo $approved_companies; ?> <span style="font-size:14px; font-weight:normal; color:#64748b;">/ <?php echo $companies; ?></span></h2>
                <p>Approved / Total Companies</p>
            </div>
        </div>

        <div class="stat stat-purple">
            <div class="stat-icon purple"><i class="fa-solid fa-briefcase"></i></div>
            <div class="stat-details">
                <h2><?php echo $open_jobs; ?> <span style="font-size:14px; font-weight:normal; color:#64748b;">/ <?php echo $jobs; ?></span></h2>
                <p>Open / Total Drives</p>
            </div>
        </div>
    </div>

    <!-- Placed Students Master Table -->
    <div class="card" style="margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <div>
                <h3 style="font-size: 18px; color: var(--secondary); margin: 0;">
                    <i class="fa-solid fa-award" style="color:var(--success);"></i> Placed Students Honor Roll
                </h3>
                <span style="font-size: 13px; color: var(--text-muted);">Official record of campus selections and job offers</span>
            </div>
            <a href="export_csv.php?type=placed" class="btn success sm no-print"><i class="fa-solid fa-download"></i> Download CSV</a>
        </div>

        <?php if ($placed_list && $placed_list->num_rows > 0): ?>
            <div class="table-card" style="box-shadow:none; border:1px solid var(--border);">
                <table>
                    <thead>
                        <tr>
                            <th>Student Candidate</th>
                            <th>Degree & CGPA</th>
                            <th>Hiring Company</th>
                            <th>Designation</th>
                            <th>Package</th>
                            <th class="no-print" style="text-align: right;">Offer Letter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($p = $placed_list->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong style="font-size:14px; color:var(--secondary);"><?php echo e($p['full_name']); ?></strong><br>
                                    <span style="font-size:12px; color:#64748b;"><?php echo e($p['email']); ?></span>
                                </td>

                                <td>
                                    <div><?php echo e($p['course']); ?> (<?php echo e($p['branch']); ?>)</div>
                                    <span class="badge" style="background:#f1f5f9; color:#0f172a; font-size:11px;">
                                        CGPA: <?php echo e($p['cgpa'] ?: 'N/A'); ?>
                                    </span>
                                </td>

                                <td>
                                    <strong style="color:var(--primary);"><?php echo e($p['company_name']); ?></strong>
                                </td>

                                <td><?php echo e($p['job_title']); ?></td>

                                <td>
                                    <strong style="color:#15803d;"><?php echo e($p['package'] ?: 'Standard'); ?></strong>
                                </td>

                                <td class="no-print" style="text-align: right;">
                                    <a href="offer_letter.php?id=<?php echo $p['application_id']; ?>" target="_blank" class="btn success sm" style="padding: 4px 10px;">
                                        <i class="fa-solid fa-file-contract"></i> View Letter
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fa-solid fa-trophy" style="font-size: 40px; color: #cbd5e1; margin-bottom: 10px;"></i>
                <p>No candidates have been marked as 'selected' yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Placement Statistical Summary Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Summary Numbers -->
        <div class="card">
            <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                <i class="fa-solid fa-table-list"></i> Comprehensive Metric Breakdown
            </h3>
            <table>
                <tr>
                    <td>Total Registered Students</td>
                    <td><strong><?php echo $students; ?></strong></td>
                </tr>
                <tr>
                    <td>Total Participating Companies</td>
                    <td><strong><?php echo $companies; ?></strong></td>
                </tr>
                <tr>
                    <td>Approved Hiring Partners</td>
                    <td><span class="badge badge-approved"><?php echo $approved_companies; ?></span></td>
                </tr>
                <tr>
                    <td>Pending Company Signups</td>
                    <td><span class="badge badge-pending"><?php echo $pending_companies; ?></span></td>
                </tr>
                <tr>
                    <td>Total Campus Job Drives</td>
                    <td><strong><?php echo $jobs; ?></strong></td>
                </tr>
                <tr>
                    <td>Active Open Job Drives</td>
                    <td><span class="badge badge-open"><?php echo $open_jobs; ?></span></td>
                </tr>
                <tr>
                    <td>Total Student Applications Submitted</td>
                    <td><strong><?php echo $applications; ?></strong></td>
                </tr>
                <tr>
                    <td>Applications Shortlisted</td>
                    <td><span class="badge badge-shortlisted"><?php echo $shortlisted; ?></span></td>
                </tr>
                <tr>
                    <td>Total Candidates Selected (Offers)</td>
                    <td><span class="badge badge-selected"><?php echo $selected; ?></span></td>
                </tr>
                <tr>
                    <td>Placement Conversion Rate</td>
                    <td><strong style="color:var(--success); font-size:16px;"><?php echo $placement_rate; ?>%</strong></td>
                </tr>
            </table>
        </div>

        <!-- Branch Breakdown -->
        <div class="card">
            <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                <i class="fa-solid fa-graduation-cap"></i> Branch / Program Distribution
            </h3>
            <div class="table-card" style="box-shadow:none; border:1px solid var(--border);">
                <table>
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Total Students</th>
                            <th>Placed</th>
                            <th>Success Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($branch_breakdown && $branch_breakdown->num_rows > 0): ?>
                            <?php while ($b = $branch_breakdown->fetch_assoc()): ?>
                                <?php 
                                $rate = ($b['total_candidates'] > 0) ? round(($b['placed_count'] / $b['total_candidates']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($b['course']); ?></strong><br>
                                        <span style="font-size:12px; color:var(--text-muted);"><?php echo e($b['branch']); ?></span>
                                    </td>
                                    <td><?php echo $b['total_candidates']; ?></td>
                                    <td><span class="badge badge-selected"><?php echo $b['placed_count']; ?></span></td>
                                    <td><strong><?php echo $rate; ?>%</strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; color:#94a3b8;">No data available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>