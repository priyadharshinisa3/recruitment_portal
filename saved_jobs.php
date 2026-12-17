<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$page_title = "My Saved Jobs";

$query = "
    SELECT j.*, c.company_name, sj.saved_on,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id AND a.student_id = $sid) AS has_applied
    FROM saved_jobs sj
    JOIN jobs j ON sj.job_id = j.job_id
    JOIN companies c ON j.company_id = c.company_id
    WHERE sj.student_id = $sid
    ORDER BY sj.saved_on DESC
";
$saved_jobs = $conn->query($query);

include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-bookmark" style="color:var(--primary);"></i> My Saved Jobs</h1>
            <p class="page-subtitle">Jobs you have bookmarked for future reference and quick application</p>
        </div>
        <a href="jobs.php" class="btn secondary sm"><i class="fa-solid fa-magnifying-glass"></i> Browse More Jobs</a>
    </div>

    <?php if ($saved_jobs && $saved_jobs->num_rows > 0): ?>
        <div class="grid">
            <?php while ($job = $saved_jobs->fetch_assoc()): ?>
                <div class="job-card">
                    <div>
                        <div class="job-card-header">
                            <span class="badge badge-applied"><?php echo e($job['job_type'] ?? 'Full-time'); ?></span>
                            <?php if ($job['status'] === 'open' && (empty($job['last_date']) || $job['last_date'] >= date('Y-m-d'))): ?>
                                <span class="badge badge-open">Open</span>
                            <?php else: ?>
                                <span class="badge badge-closed">Closed</span>
                            <?php endif; ?>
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

                        <?php if (!empty($job['skills_required'])): ?>
                            <div class="job-skills">
                                <?php 
                                $skills_list = explode(',', $job['skills_required']);
                                foreach ($skills_list as $sk): 
                                ?>
                                    <span class="skill-tag"><?php echo e(trim($sk)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="job-footer">
                        <a href="save_job.php?id=<?php echo $job['job_id']; ?>&redirect=saved_jobs.php" class="btn danger sm" title="Remove bookmark">
                            <i class="fa-solid fa-trash"></i> Remove
                        </a>

                        <div style="display: flex; gap: 8px;">
                            <a href="job_details.php?id=<?php echo $job['job_id']; ?>" class="btn secondary sm">Details</a>
                            <?php if ($job['has_applied'] > 0): ?>
                                <span class="badge badge-selected" style="padding: 7px 12px;"><i class="fa-solid fa-check"></i> Applied</span>
                            <?php elseif ($job['status'] === 'open' && (empty($job['last_date']) || $job['last_date'] >= date('Y-m-d'))): ?>
                                <a href="apply.php?id=<?php echo $job['job_id']; ?>" class="btn sm">Apply Now</a>
                            <?php else: ?>
                                <button class="btn gray sm" disabled>Closed</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-bookmark" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Bookmarked Jobs Yet</h3>
            <p style="color: var(--text-muted); max-width: 450px; margin: 8px auto 20px;">
                You haven't saved any job opportunities yet. Browse active jobs and click the bookmark icon to save them here!
            </p>
            <a href="jobs.php" class="btn"><i class="fa-solid fa-magnifying-glass"></i> Explore Job Openings</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
