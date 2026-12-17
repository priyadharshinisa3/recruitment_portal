<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];

// Statistics
$total_jobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE company_id = $cid")->fetch_assoc()["c"];
$open_jobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE company_id = $cid AND status = 'open' AND (last_date IS NULL OR last_date >= CURDATE())")->fetch_assoc()["c"];

$total_applicants = (int)$conn->query("
    SELECT COUNT(*) AS c 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE j.company_id = $cid
")->fetch_assoc()["c"];

$shortlisted = (int)$conn->query("
    SELECT COUNT(*) AS c 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE j.company_id = $cid AND a.status = 'shortlisted'
")->fetch_assoc()["c"];

$selected_count = (int)$conn->query("
    SELECT COUNT(*) AS c 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE j.company_id = $cid AND a.status = 'selected'
")->fetch_assoc()["c"];

$interviews_count = (int)$conn->query("SELECT COUNT(*) AS c FROM interviews WHERE company_id = $cid")->fetch_assoc()["c"];

// Recent Applicants
$recent_applicants = $conn->query("
    SELECT a.*, s.full_name, s.email AS student_email, s.cgpa, s.college, s.resume, j.job_title 
    FROM applications a 
    JOIN students s ON a.student_id = s.student_id 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE j.company_id = $cid 
    ORDER BY a.applied_on DESC LIMIT 5
");

$page_title = "Company Dashboard";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">
                <i class="fa-solid fa-building" style="color:var(--primary);"></i> <?php echo e($_SESSION["company_name"]); ?>
            </h1>
            <p class="page-subtitle">Recruiter Portal &bull; Candidate Screening and Hiring Dashboard</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="post_job.php" class="btn sm"><i class="fa-solid fa-circle-plus"></i> Post New Job</a>
            <a href="company_profile.php" class="btn secondary sm"><i class="fa-solid fa-gear"></i> Company Profile</a>
        </div>
    </div>

    <!-- Stat Metric Cards -->
    <div class="grid-4" style="margin-bottom: 25px;">
        <div class="stat stat-blue">
            <div class="stat-icon"><i class="fa-solid fa-briefcase"></i></div>
            <div class="stat-details">
                <h2><?php echo $open_jobs; ?> <span style="font-size:16px; font-weight:normal; color:#64748b;">/ <?php echo $total_jobs; ?></span></h2>
                <p>Active / Total Jobs</p>
            </div>
        </div>

        <div class="stat stat-amber">
            <div class="stat-icon amber"><i class="fa-solid fa-users"></i></div>
            <div class="stat-details">
                <h2><?php echo $total_applicants; ?></h2>
                <p>Total Applicants</p>
            </div>
        </div>

        <div class="stat stat-purple">
            <div class="stat-icon purple"><i class="fa-solid fa-user-check"></i></div>
            <div class="stat-details">
                <h2><?php echo $shortlisted; ?></h2>
                <p>Shortlisted</p>
            </div>
        </div>

        <div class="stat stat-green">
            <div class="stat-icon green"><i class="fa-solid fa-trophy"></i></div>
            <div class="stat-details">
                <h2><?php echo $selected_count; ?></h2>
                <p>Candidates Selected</p>
            </div>
        </div>
    </div>

    <!-- Quick Action Cards Grid -->
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-bottom: 30px;">
        <div class="card" style="border-top: 3px solid var(--primary);">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="stat-icon" style="width:40px; height:40px; font-size:18px;"><i class="fa-solid fa-plus"></i></div>
                <div>
                    <h4 style="margin:0; font-size:16px;">Post a New Job</h4>
                    <span style="font-size:12px; color:var(--text-muted);">Create campus opening</span>
                </div>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Define job roles, eligibility criteria, packages, and technical skill requirements.
            </p>
            <a href="post_job.php" class="btn sm w-100">Post Vacancy</a>
        </div>

        <div class="card" style="border-top: 3px solid #8b5cf6;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="stat-icon purple" style="width:40px; height:40px; font-size:18px;"><i class="fa-solid fa-list-check"></i></div>
                <div>
                    <h4 style="margin:0; font-size:16px;">Manage Postings</h4>
                    <span style="font-size:12px; color:var(--text-muted);"><?php echo $total_jobs; ?> Total Listings</span>
                </div>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Edit job descriptions, update closing deadlines, or toggle open/closed status.
            </p>
            <a href="company_jobs.php" class="btn secondary sm w-100">Manage Postings</a>
        </div>

        <div class="card" style="border-top: 3px solid var(--warning);">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="stat-icon amber" style="width:40px; height:40px; font-size:18px;"><i class="fa-solid fa-users-viewfinder"></i></div>
                <div>
                    <h4 style="margin:0; font-size:16px;">Applicant Review</h4>
                    <span style="font-size:12px; color:var(--text-muted);"><?php echo $total_applicants; ?> Applications</span>
                </div>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                Screen candidate resumes, filter by CGPA, schedule interviews, and issue selection notices.
            </p>
            <a href="company_applicants.php" class="btn secondary sm w-100">Review Applicants</a>
        </div>
    </div>

    <!-- Recent Applicants Section -->
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 18px;">
            <h3 style="font-size: 18px; color: var(--secondary);">
                <i class="fa-solid fa-user-clock"></i> Recent Job Applicants
            </h3>
            <a href="company_applicants.php" style="font-size: 13px; font-weight: 600;">View All Applicants &rarr;</a>
        </div>

        <?php if ($recent_applicants && $recent_applicants->num_rows > 0): ?>
            <div class="table-card" style="box-shadow: none; border: 1px solid var(--border);">
                <table>
                    <thead>
                        <tr>
                            <th>Student Candidate</th>
                            <th>Applied Role</th>
                            <th>College & CGPA</th>
                            <th>Resume</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $recent_applicants->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong style="color:var(--secondary); font-size:14px;"><?php echo e($app['full_name']); ?></strong><br>
                                    <span style="font-size:12px; color:var(--text-muted);"><?php echo e($app['student_email']); ?></span>
                                </td>
                                <td><?php echo e($app['job_title']); ?></td>
                                <td>
                                    <?php echo e($app['college']); ?><br>
                                    <span class="badge" style="background:#f1f5f9; color:#334155;">CGPA: <?php echo e($app['cgpa'] ?: 'N/A'); ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($app['resume'])): ?>
                                        <a href="<?php echo e($app['resume']); ?>" target="_blank" class="btn secondary sm" style="padding: 4px 10px;">
                                            <i class="fa-solid fa-file-pdf" style="color:#ef4444;"></i> Resume
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#94a3b8; font-size:12px;">Not uploaded</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo e($app['status']); ?>"><?php echo e($app['status']); ?></span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="update_application.php?id=<?php echo $app['application_id']; ?>" class="btn sm">
                                        <i class="fa-solid fa-sliders"></i> Update / Schedule
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px 20px; color: var(--text-muted);">
                <i class="fa-solid fa-inbox" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                <p>No students have applied to your job postings yet. Keep your postings open to attract applicants!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>