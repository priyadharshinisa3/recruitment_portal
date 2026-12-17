<?php
require 'config.php';
$page_title = "Home - Campus Placement & Recruitment Portal";

// Fetch live statistics
$stat_students = 0;
$stat_companies = 0;
$stat_jobs = 0;
$stat_placed = 0;

if ($conn) {
    $res = $conn->query("SELECT COUNT(*) AS c FROM students WHERE status='active'");
    if ($res) $stat_students = (int)$res->fetch_assoc()['c'];

    $res = $conn->query("SELECT COUNT(*) AS c FROM companies WHERE status='approved'");
    if ($res) $stat_companies = (int)$res->fetch_assoc()['c'];

    $res = $conn->query("SELECT COUNT(*) AS c FROM jobs WHERE status='open' AND (last_date IS NULL OR last_date >= CURDATE())");
    if ($res) $stat_jobs = (int)$res->fetch_assoc()['c'];

    $res = $conn->query("SELECT COUNT(*) AS c FROM applications WHERE status='selected'");
    if ($res) $stat_placed = (int)$res->fetch_assoc()['c'];

    // Fetch featured 3 jobs
    $featured_jobs = $conn->query("
        SELECT j.*, c.company_name 
        FROM jobs j 
        JOIN companies c ON j.company_id = c.company_id 
        WHERE j.status='open' AND (j.last_date IS NULL OR j.last_date >= CURDATE()) 
        ORDER BY j.posted_on DESC LIMIT 3
    ");
}

include 'header.php';
?>

<!-- Hero Banner -->
<section class="hero">
    <h1>Launch Your Career With Top Companies</h1>
    <p>The centralized placement platform connecting aspiring students with leading industry recruiters. Explore opportunities, track applications, and secure your dream job.</p>

    <!-- Search Form -->
    <form action="jobs.php" method="GET" class="hero-search-box">
        <i class="fa-solid fa-magnifying-glass" style="color: #94a3b8; font-size: 18px; margin-right: 5px;"></i>
        <input type="text" name="q" placeholder="Search by Job Role, Required Skills, or Location...">
        <button type="submit" class="btn">Find Jobs</button>
    </form>

    <div class="actions" style="justify-content:center; gap: 12px; margin-top: 15px;">
        <?php if (!is_student() && !is_company() && !is_admin()): ?>
            <a class="btn secondary" href="student_register.php"><i class="fa-solid fa-user-plus"></i> Student Registration</a>
            <a class="btn dark" href="company_register.php"><i class="fa-solid fa-building"></i> Register Company</a>
        <?php elseif (is_student()): ?>
            <a class="btn secondary" href="student_dashboard.php"><i class="fa-solid fa-gauge"></i> Go to Student Dashboard</a>
        <?php elseif (is_company()): ?>
            <a class="btn secondary" href="company_dashboard.php"><i class="fa-solid fa-gauge"></i> Go to Company Dashboard</a>
        <?php elseif (is_admin()): ?>
            <a class="btn secondary" href="admin_dashboard.php"><i class="fa-solid fa-gauge"></i> Go to Admin Dashboard</a>
        <?php endif; ?>
    </div>

    <!-- Live Stats Banner -->
    <div class="hero-stats-banner">
        <div class="hero-stat-item">
            <div class="stat-num"><?php echo $stat_jobs; ?>+</div>
            <div class="stat-lbl">Active Job Openings</div>
        </div>
        <div class="hero-stat-item">
            <div class="stat-num"><?php echo $stat_companies; ?>+</div>
            <div class="stat-lbl">Partner Recruiters</div>
        </div>
        <div class="hero-stat-item">
            <div class="stat-num"><?php echo $stat_students; ?>+</div>
            <div class="stat-lbl">Registered Students</div>
        </div>
        <div class="hero-stat-item">
            <div class="stat-num"><?php echo $stat_placed; ?>+</div>
            <div class="stat-lbl">Students Placed</div>
        </div>
    </div>
</section>

<!-- Main Container -->
<div class="container">

    <!-- Featured Jobs Section -->
    <div style="margin-top: 30px;">
        <div class="page-header" style="border: 0; padding-bottom: 0;">
            <div>
                <h2 class="page-title"><i class="fa-solid fa-fire" style="color:#ef4444;"></i> Featured Openings</h2>
                <p class="page-subtitle">Handpicked fresh recruitment opportunities from approved companies</p>
            </div>
            <a href="jobs.php" class="btn secondary sm">View All Jobs <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="grid" style="margin-top: 15px;">
            <?php if ($featured_jobs && $featured_jobs->num_rows > 0): ?>
                <?php while ($job = $featured_jobs->fetch_assoc()): ?>
                    <div class="job-card">
                        <div>
                            <div class="job-card-header">
                                <span class="badge badge-applied"><?php echo e($job['job_type'] ?? 'Full-time'); ?></span>
                                <span class="badge badge-open">Open</span>
                            </div>
                            <h3 class="job-card-title"><?php echo e($job['job_title']); ?></h3>
                            <div class="job-company-name">
                                <i class="fa-regular fa-building"></i> <?php echo e($job['company_name']); ?>
                            </div>

                            <div class="job-meta-row">
                                <span class="job-meta-item"><i class="fa-solid fa-location-dot"></i> <?php echo e($job['location']); ?></span>
                                <span class="job-meta-item"><i class="fa-solid fa-indian-rupee-sign"></i> <?php echo e($job['package']); ?></span>
                                <?php if (!empty($job['min_cgpa']) && $job['min_cgpa'] > 0): ?>
                                    <span class="job-meta-item"><i class="fa-solid fa-award"></i> Min CGPA: <?php echo e($job['min_cgpa']); ?></span>
                                <?php endif; ?>
                            </div>

                            <p style="font-size: 13px; color: var(--text-muted); margin: 8px 0; line-height: 1.5;">
                                <?php echo e(mb_strimwidth($job['job_description'] ?? '', 0, 110, '...')); ?>
                            </p>

                            <?php if (!empty($job['skills_required'])): ?>
                                <div class="job-skills">
                                    <?php 
                                    $skills_list = array_slice(explode(',', $job['skills_required']), 0, 3);
                                    foreach ($skills_list as $sk): 
                                    ?>
                                        <span class="skill-tag"><?php echo e(trim($sk)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="job-footer">
                            <span style="font-size: 12px; color: #94a3b8;">
                                <i class="fa-regular fa-calendar-xmark"></i> Apply before: <?php echo e($job['last_date']); ?>
                            </span>
                            <a href="job_details.php?id=<?php echo $job['job_id']; ?>" class="btn sm">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                    <i class="fa-solid fa-briefcase" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                    <p style="color: var(--text-muted);">No job listings are active at this moment. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- How It Works Section -->
    <div style="margin-top: 60px;">
        <h2 style="text-align: center; font-size: 28px; font-weight: 800; color: var(--secondary); margin-bottom: 8px;">
            How The Portal Works
        </h2>
        <p style="text-align: center; color: var(--text-muted); margin-bottom: 30px;">
            A streamlined 3-step digital journey for campus placements
        </p>

        <div class="grid">
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div class="stat-icon" style="margin: 0 auto 16px; background: var(--primary-light); color: var(--primary);">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
                <h3 style="font-size: 18px; margin-bottom: 8px;">1. Create Profile & Resume</h3>
                <p style="font-size: 14px; color: var(--text-muted);">
                    Register your student account, showcase your skills, college CGPA, and upload your official resume PDF.
                </p>
            </div>

            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div class="stat-icon" style="margin: 0 auto 16px; background: var(--warning-light); color: var(--warning);">
                    <i class="fa-solid fa-paper-plane"></i>
                </div>
                <h3 style="font-size: 18px; margin-bottom: 8px;">2. Apply With One Click</h3>
                <p style="font-size: 14px; color: var(--text-muted);">
                    Filter opportunities by domain, salary, or eligibility, and apply directly to matching company drives.
                </p>
            </div>

            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div class="stat-icon" style="margin: 0 auto 16px; background: var(--success-light); color: var(--success);">
                    <i class="fa-solid fa-award"></i>
                </div>
                <h3 style="font-size: 18px; margin-bottom: 8px;">3. Interview & Get Placed</h3>
                <p style="font-size: 14px; color: var(--text-muted);">
                    Receive real-time interview notifications, attend rounds, and download your formal placement offer letter.
                </p>
            </div>
        </div>
    </div>

    <!-- Triple Portals Grid -->
    <div style="margin-top: 50px; margin-bottom: 30px;">
        <div class="grid">
            <div class="card" style="border-top: 4px solid var(--primary);">
                <h3><i class="fa-solid fa-graduation-cap" style="color:var(--primary);"></i> For Students</h3>
                <p style="font-size: 14px; color: var(--text-muted); margin: 10px 0 16px;">
                    Access curated job vacancies, track application status with live progress pipeline, and bookmark target companies.
                </p>
                <div class="actions">
                    <a class="btn sm" href="student_login.php">Student Portal</a>
                    <a class="btn secondary sm" href="student_register.php">Sign Up</a>
                </div>
            </div>

            <div class="card" style="border-top: 4px solid var(--warning);">
                <h3><i class="fa-solid fa-building" style="color:var(--warning);"></i> For Recruiters</h3>
                <p style="font-size: 14px; color: var(--text-muted); margin: 10px 0 16px;">
                    Publish job requirements, filter candidates by CGPA/skills, review uploaded resumes, and schedule candidate interviews.
                </p>
                <div class="actions">
                    <a class="btn sm dark" href="company_login.php">Recruiter Portal</a>
                    <a class="btn secondary sm" href="company_register.php">Register Company</a>
                </div>
            </div>

            <div class="card" style="border-top: 4px solid #8b5cf6;">
                <h3><i class="fa-solid fa-shield-halved" style="color:#8b5cf6;"></i> For Placement Cell</h3>
                <p style="font-size: 14px; color: var(--text-muted); margin: 10px 0 16px;">
                    Manage student verification, company approvals, placement statistics, and export detailed CSV reports for NAAC / College records.
                </p>
                <div class="actions">
                    <a class="btn sm secondary" href="admin_login.php" style="border-color:#8b5cf6; color:#8b5cf6;">Admin Access</a>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>