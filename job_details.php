<?php
require 'config.php';

$job_id = (int)($_GET['id'] ?? 0);
if ($job_id <= 0) {
    header("Location: jobs.php");
    exit;
}

// Fetch job with company info
$stmt = $conn->prepare("
    SELECT j.*, c.company_name, c.email AS company_email, c.website, c.address AS company_address, c.about AS company_about
    FROM jobs j
    JOIN companies c ON j.company_id = c.company_id
    WHERE j.job_id = ?
");
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    die("Job not found or has been removed.");
}

$page_title = $job['job_title'] . " at " . $job['company_name'];

// Check student status if logged in
$student_id = isset($_SESSION['student_id']) ? (int)$_SESSION['student_id'] : 0;
$has_applied = false;
$app_status = null;
$student_cgpa = 0.0;
$is_saved = false;

if ($student_id > 0) {
    // Check application
    $app_check = $conn->prepare("SELECT application_id, status, applied_on FROM applications WHERE job_id = ? AND student_id = ?");
    $app_check->bind_param("ii", $job_id, $student_id);
    $app_check->execute();
    $app_res = $app_check->get_result()->fetch_assoc();
    if ($app_res) {
        $has_applied = true;
        $app_status = $app_res['status'];
    }

    // Get student CGPA
    $st_res = $conn->query("SELECT cgpa FROM students WHERE student_id = $student_id");
    if ($st_res && $row = $st_res->fetch_assoc()) {
        $student_cgpa = (float)($row['cgpa'] ?? 0.0);
    }

    // Check saved status
    $save_check = $conn->query("SELECT bookmark_id FROM saved_jobs WHERE student_id = $student_id AND job_id = $job_id");
    if ($save_check && $save_check->num_rows > 0) {
        $is_saved = true;
    }
}

$deadline_passed = (!empty($job['last_date']) && $job['last_date'] < date('Y-m-d'));
$eligible = true;
if ($student_id > 0 && !empty($job['min_cgpa']) && $job['min_cgpa'] > 0) {
    if ($student_cgpa < (float)$job['min_cgpa']) {
        $eligible = false;
    }
}

include 'header.php';
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="jobs.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> Back to Jobs</a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Main Job Info Column -->
        <div>
            <div class="card">
                <div class="job-card-header">
                    <div>
                        <span class="badge badge-applied"><?php echo e($job['job_type'] ?? 'Full-time'); ?></span>
                        <?php if ($job['status'] === 'open' && !$deadline_passed): ?>
                            <span class="badge badge-open">Open</span>
                        <?php else: ?>
                            <span class="badge badge-closed">Closed</span>
                        <?php endif; ?>
                    </div>

                    <?php if (is_student()): ?>
                        <a href="save_job.php?id=<?php echo $job['job_id']; ?>&redirect=job_details.php?id=<?php echo $job['job_id']; ?>" class="btn secondary sm">
                            <i class="fa-<?php echo $is_saved ? 'solid' : 'regular'; ?> fa-bookmark"></i>
                            <?php echo $is_saved ? 'Bookmarked' : 'Save Job'; ?>
                        </a>
                    <?php endif; ?>
                </div>

                <h1 style="font-size: 26px; color: var(--secondary); margin-top: 10px;"><?php echo e($job['job_title']); ?></h1>
                <div class="job-company-name" style="font-size: 16px; margin: 6px 0 16px;">
                    <i class="fa-solid fa-building"></i> <?php echo e($job['company_name']); ?>
                    <?php if (!empty($job['website'])): ?>
                        &bull; <a href="<?php echo e($job['website']); ?>" target="_blank" style="font-size: 13px;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Visit Website</a>
                    <?php endif; ?>
                </div>

                <div class="grid-4" style="margin: 20px 0; background: #f8fafc; padding: 18px; border-radius: var(--radius-md);">
                    <div>
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Package / Salary</span>
                        <div style="font-weight: 700; font-size: 16px; color: #0f172a;"><?php echo e($job['package'] ?: 'Negotiable'); ?></div>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Location</span>
                        <div style="font-weight: 700; font-size: 16px; color: #0f172a;"><?php echo e($job['location'] ?: 'Multiple'); ?></div>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Openings</span>
                        <div style="font-weight: 700; font-size: 16px; color: #0f172a;"><?php echo e($job['openings'] ?? 1); ?> Positions</div>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Application Deadline</span>
                        <div style="font-weight: 700; font-size: 16px; color: <?php echo $deadline_passed ? 'var(--danger)' : '#0f172a'; ?>;">
                            <?php echo e($job['last_date'] ?: 'Open Until Filled'); ?>
                        </div>
                    </div>
                </div>

                <h3 style="font-size: 18px; margin: 25px 0 10px; color: var(--secondary);"><i class="fa-solid fa-align-left"></i> Job Description</h3>
                <div style="font-size: 15px; color: #334155; line-height: 1.8; white-space: pre-line;">
                    <?php echo e($job['job_description']); ?>
                </div>

                <?php if (!empty($job['eligibility'])): ?>
                    <h3 style="font-size: 18px; margin: 25px 0 10px; color: var(--secondary);"><i class="fa-solid fa-user-check"></i> Eligibility Criteria</h3>
                    <div style="font-size: 14px; color: #334155; line-height: 1.7; background: #f1f5f9; padding: 15px; border-radius: var(--radius-sm);">
                        <?php echo e($job['eligibility']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($job['skills_required'])): ?>
                    <h3 style="font-size: 18px; margin: 25px 0 10px; color: var(--secondary);"><i class="fa-solid fa-tags"></i> Required Skills</h3>
                    <div class="job-skills">
                        <?php 
                        $skills_arr = explode(',', $job['skills_required']);
                        foreach ($skills_arr as $sk): 
                        ?>
                            <span class="skill-tag" style="padding: 6px 12px; font-size: 13px;"><?php echo e(trim($sk)); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar / Action Column -->
        <div>
            <div class="card">
                <h3 style="font-size: 18px; margin-bottom: 15px; color: var(--secondary);">Application Status</h3>

                <?php if (is_student()): ?>
                    <?php if ($has_applied): ?>
                        <div class="alert info" style="margin-bottom: 15px;">
                            <i class="fa-solid fa-circle-check"></i> You have already applied for this position.
                        </div>
                        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 10px;">
                            Current Stage: <span class="badge badge-<?php echo e($app_status); ?>"><?php echo e($app_status); ?></span>
                        </p>
                        <a href="my_applications.php" class="btn secondary w-100"><i class="fa-solid fa-file-lines"></i> Track In My Applications</a>

                    <?php elseif ($deadline_passed || $job['status'] === 'closed'): ?>
                        <div class="alert error">
                            <i class="fa-solid fa-clock-rotate-left"></i> Applications for this position are now closed.
                        </div>

                    <?php elseif (!$eligible): ?>
                        <div class="alert error">
                            <i class="fa-solid fa-circle-exclamation"></i> Minimum CGPA requirement not met. Required: <?php echo e($job['min_cgpa']); ?> (Your CGPA: <?php echo number_format($student_cgpa, 2); ?>).
                        </div>
                        <a href="student_profile.php" class="btn secondary sm w-100">Update Profile CGPA</a>

                    <?php else: ?>
                        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px;">
                            Ready to apply? Your profile resume and academic details will be attached automatically.
                        </p>
                        <form action="apply.php" method="POST">
                            <input type="hidden" name="id" value="<?php echo $job['job_id']; ?>">
                            <div class="form-group">
                                <label style="font-size: 12px;">Cover Note (Optional)</label>
                                <textarea name="cover_letter" placeholder="Why are you a great fit for this role?" style="min-height: 80px;"></textarea>
                            </div>
                            <button type="submit" class="btn w-100"><i class="fa-solid fa-paper-plane"></i> Submit Application</button>
                        </form>
                    <?php endif; ?>

                <?php elseif (!is_company() && !is_admin()): ?>
                    <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 15px;">
                        Sign in as a student to apply for this job.
                    </p>
                    <a href="student_login.php" class="btn w-100" style="margin-bottom: 10px;"><i class="fa-solid fa-right-to-bracket"></i> Student Login</a>
                    <a href="student_register.php" class="btn secondary w-100"><i class="fa-solid fa-user-plus"></i> Create Account</a>

                <?php else: ?>
                    <p style="font-size: 14px; color: var(--text-muted);">
                        Viewing position as <?php echo is_admin() ? 'Administrator' : 'Recruiter'; ?>.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Company Overview Card -->
            <div class="card" style="margin-top: 20px;">
                <h4 style="font-size: 15px; margin-bottom: 10px; color: var(--secondary);">About <?php echo e($job['company_name']); ?></h4>
                <?php if (!empty($job['company_about'])): ?>
                    <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin-bottom: 12px;">
                        <?php echo e($job['company_about']); ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($job['company_address'])): ?>
                    <p style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        <i class="fa-solid fa-location-dot"></i> <?php echo e($job['company_address']); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
