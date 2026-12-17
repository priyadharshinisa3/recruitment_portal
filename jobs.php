<?php
require 'config.php';
$page_title = "Browse Jobs";

// Filters
$q_search = trim($_GET['q'] ?? '');
$filter_type = trim($_GET['type'] ?? '');
$filter_loc = trim($_GET['location'] ?? '');

$student_id = isset($_SESSION['student_id']) ? (int)$_SESSION['student_id'] : 0;
$student_cgpa = 0.0;
if ($student_id > 0) {
    $res = $conn->query("SELECT cgpa FROM students WHERE student_id = $student_id");
    if ($res && $row = $res->fetch_assoc()) {
        $student_cgpa = (float)($row['cgpa'] ?? 0.0);
    }
}

// Build query
$where = ["j.status = 'open'", "c.status = 'approved'", "(j.last_date IS NULL OR j.last_date >= CURDATE())"];
$params = [];
$types = "";

if ($q_search !== '') {
    $where[] = "(j.job_title LIKE ? OR j.skills_required LIKE ? OR j.job_description LIKE ? OR c.company_name LIKE ?)";
    $term = "%" . $q_search . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "ssss";
}

if ($filter_type !== '') {
    $where[] = "j.job_type = ?";
    $params[] = $filter_type;
    $types .= "s";
}

if ($filter_loc !== '') {
    $where[] = "j.location LIKE ?";
    $params[] = "%" . $filter_loc . "%";
    $types .= "s";
}

$sql = "
    SELECT j.*, c.company_name, c.website,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id AND a.student_id = $student_id) AS has_applied,
           (SELECT COUNT(*) FROM saved_jobs sj WHERE sj.job_id = j.job_id AND sj.student_id = $student_id) AS is_saved
    FROM jobs j
    JOIN companies c ON j.company_id = c.company_id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY j.posted_on DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$jobs_res = $stmt->get_result();

// Get unique locations for dropdown
$loc_res = $conn->query("SELECT DISTINCT location FROM jobs WHERE location IS NOT NULL AND location != '' ORDER BY location");
$locations = [];
if ($loc_res) {
    while ($r = $loc_res->fetch_assoc()) {
        $locations[] = $r['location'];
    }
}

include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-briefcase" style="color:var(--primary);"></i> Campus Job Opportunities</h1>
            <p class="page-subtitle">Find and apply for placement drives from top recruiters</p>
        </div>
        <?php if (is_student()): ?>
            <a href="saved_jobs.php" class="btn secondary sm"><i class="fa-solid fa-bookmark"></i> View Saved Jobs</a>
        <?php endif; ?>
    </div>

    <!-- Filter & Search Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?php echo e($q_search); ?>" placeholder="Search by role, skills, or company...">
        
        <select name="type">
            <option value="">All Job Types</option>
            <option value="Full-time" <?php echo $filter_type === 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
            <option value="Internship" <?php echo $filter_type === 'Internship' ? 'selected' : ''; ?>>Internship</option>
            <option value="Part-time" <?php echo $filter_type === 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
            <option value="Contract" <?php echo $filter_type === 'Contract' ? 'selected' : ''; ?>>Contract</option>
        </select>

        <input type="text" name="location" value="<?php echo e($filter_loc); ?>" placeholder="Location (e.g. Bangalore)">

        <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Apply Filter</button>
        <?php if ($q_search !== '' || $filter_type !== '' || $filter_loc !== ''): ?>
            <a href="jobs.php" class="btn secondary sm" title="Clear Filters"><i class="fa-solid fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div style="margin-bottom: 15px; font-size: 14px; color: var(--text-muted);">
        Found <strong><?php echo $jobs_res->num_rows; ?></strong> active openings matching your criteria.
    </div>

    <!-- Jobs Grid -->
    <div class="grid">
        <?php if ($jobs_res && $jobs_res->num_rows > 0): ?>
            <?php while ($job = $jobs_res->fetch_assoc()): ?>
                <?php 
                $eligible = true;
                $reason = "";
                if ($student_id > 0 && !empty($job['min_cgpa']) && $job['min_cgpa'] > 0) {
                    if ($student_cgpa < (float)$job['min_cgpa']) {
                        $eligible = false;
                        $reason = "Requires min " . $job['min_cgpa'] . " CGPA (Your: " . number_format($student_cgpa, 2) . ")";
                    }
                }
                ?>
                <div class="job-card">
                    <div>
                        <div class="job-card-header">
                            <span class="badge badge-applied"><?php echo e($job['job_type'] ?? 'Full-time'); ?></span>
                            <?php if (is_student()): ?>
                                <a href="save_job.php?id=<?php echo $job['job_id']; ?>&redirect=jobs.php" title="<?php echo $job['is_saved'] ? 'Remove Bookmark' : 'Save Job'; ?>" style="font-size: 18px; color: <?php echo $job['is_saved'] ? 'var(--primary)' : '#94a3b8'; ?>;">
                                    <i class="fa-<?php echo $job['is_saved'] ? 'solid' : 'regular'; ?> fa-bookmark"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <h3 class="job-card-title"><?php echo e($job['job_title']); ?></h3>
                        <div class="job-company-name">
                            <i class="fa-regular fa-building"></i> <?php echo e($job['company_name']); ?>
                        </div>

                        <div class="job-meta-row">
                            <span class="job-meta-item"><i class="fa-solid fa-location-dot"></i> <?php echo e($job['location'] ?: 'Not specified'); ?></span>
                            <span class="job-meta-item"><i class="fa-solid fa-indian-rupee-sign"></i> <?php echo e($job['package'] ?: 'Best in Industry'); ?></span>
                            <?php if (!empty($job['min_cgpa']) && $job['min_cgpa'] > 0): ?>
                                <span class="job-meta-item" style="color: <?php echo $eligible ? 'inherit' : 'var(--danger)'; ?>;">
                                    <i class="fa-solid fa-award"></i> Min CGPA: <?php echo e($job['min_cgpa']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <p style="font-size: 13px; color: var(--text-muted); margin: 8px 0; line-height: 1.5;">
                            <?php echo e(mb_strimwidth($job['job_description'] ?? '', 0, 110, '...')); ?>
                        </p>

                        <?php if (!empty($job['skills_required'])): ?>
                            <div class="job-skills">
                                <?php 
                                $skills_arr = explode(',', $job['skills_required']);
                                foreach ($skills_arr as $sk): 
                                ?>
                                    <span class="skill-tag"><?php echo e(trim($sk)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="job-footer">
                        <span style="font-size: 12px; color: #94a3b8;">
                            <i class="fa-regular fa-clock"></i> Deadline: <?php echo e($job['last_date'] ?: 'Ongoing'); ?>
                        </span>

                        <div style="display: flex; gap: 8px; align-items: center;">
                            <a href="job_details.php?id=<?php echo $job['job_id']; ?>" class="btn secondary sm">Details</a>

                            <?php if (is_student()): ?>
                                <?php if ($job['has_applied'] > 0): ?>
                                    <span class="badge badge-selected"><i class="fa-solid fa-check"></i> Applied</span>
                                <?php elseif (!$eligible): ?>
                                    <span class="badge badge-rejected" title="<?php echo e($reason); ?>"><i class="fa-solid fa-ban"></i> Low CGPA</span>
                                <?php else: ?>
                                    <a class="btn sm" href="apply.php?id=<?php echo $job['job_id']; ?>">Apply Now</a>
                                <?php endif; ?>
                            <?php elseif (!is_company() && !is_admin()): ?>
                                <a class="btn sm" href="student_login.php">Login to Apply</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 50px 20px;">
                <i class="fa-solid fa-briefcase" style="font-size: 45px; color: #cbd5e1; margin-bottom: 12px;"></i>
                <h3>No Matching Jobs Found</h3>
                <p style="color: var(--text-muted); margin: 8px 0 20px;">
                    Try clearing your search query or adjusting your filters to find suitable positions.
                </p>
                <a href="jobs.php" class="btn secondary">Reset Filters</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>