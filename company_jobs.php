<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];

// Handle status toggle
if (isset($_GET["toggle"])) {
    $jid = (int)$_GET["toggle"];
    $conn->query("UPDATE jobs SET status = IF(status='open', 'closed', 'open') WHERE job_id = $jid AND company_id = $cid");
    set_flash('success', 'Job status updated successfully.');
    header("Location: company_jobs.php");
    exit;
}

// Handle job deletion
if (isset($_GET["delete"])) {
    $jid = (int)$_GET["delete"];
    $del = $conn->prepare("DELETE FROM jobs WHERE job_id = ? AND company_id = ?");
    $del->bind_param("ii", $jid, $cid);
    if ($del->execute()) {
        set_flash('info', 'Job posting has been deleted.');
    } else {
        set_flash('error', 'Failed to delete job posting.');
    }
    header("Location: company_jobs.php");
    exit;
}

// Query jobs with applicant counts
$query = "
    SELECT j.*, 
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id) AS applicant_count,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id AND a.status = 'selected') AS hired_count
    FROM jobs j 
    WHERE j.company_id = $cid 
    ORDER BY j.posted_on DESC
";
$jobs = $conn->query($query);

$page_title = "Manage Job Postings";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-list-check" style="color:var(--primary);"></i> Manage Job Postings</h1>
            <p class="page-subtitle">Track, edit, and review applicants across all your published job drives</p>
        </div>
        <a href="post_job.php" class="btn sm"><i class="fa-solid fa-circle-plus"></i> Post New Job</a>
    </div>

    <?php if ($jobs && $jobs->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Job Title & Type</th>
                        <th>Location & CTC</th>
                        <th>Applicants</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($j = $jobs->fetch_assoc()): ?>
                        <?php 
                        $is_expired = (!empty($j['last_date']) && $j['last_date'] < date('Y-m-d'));
                        ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($j["job_title"]); ?></strong><br>
                                <span class="badge badge-applied" style="font-size: 10px;"><?php echo e($j["job_type"] ?? 'Full-time'); ?></span>
                                <span style="font-size: 12px; color: #64748b; margin-left: 5px;">Openings: <?php echo e($j["openings"] ?? 1); ?></span>
                            </td>

                            <td>
                                <div><i class="fa-solid fa-location-dot" style="color:var(--primary);"></i> <?php echo e($j["location"] ?: 'Not set'); ?></div>
                                <div style="font-size: 12px; color: #166534; font-weight: 600;"><?php echo e($j["package"] ?: 'Negotiable'); ?></div>
                            </td>

                            <td>
                                <a href="company_applicants.php?job_id=<?php echo $j["job_id"]; ?>" class="badge" style="background:#e0f2fe; color:#0369a1; font-size:13px; text-decoration:none;">
                                    <i class="fa-solid fa-users"></i> <?php echo $j["applicant_count"]; ?> Applied
                                </a>
                                <?php if ($j["hired_count"] > 0): ?>
                                    <div style="margin-top: 4px;">
                                        <span class="badge badge-selected" style="font-size:10px;"><i class="fa-solid fa-check"></i> <?php echo $j["hired_count"]; ?> Selected</span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span style="font-size: 13px; color: <?php echo $is_expired ? 'var(--danger)' : '#1e293b'; ?>;">
                                    <?php echo e($j["last_date"] ?: 'No deadline'); ?>
                                </span>
                                <?php if ($is_expired): ?>
                                    <br><span style="font-size: 10px; color: var(--danger); font-weight: 700;">EXPIRED</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge <?php echo $j["status"] === 'open' && !$is_expired ? 'badge-open' : 'badge-closed'; ?>">
                                    <?php echo e($j["status"]); ?>
                                </span>
                            </td>

                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    <a href="company_applicants.php?job_id=<?php echo $j["job_id"]; ?>" class="btn sm" title="View Applicants">
                                        <i class="fa-solid fa-users"></i> Applicants
                                    </a>

                                    <a href="edit_job.php?id=<?php echo $j["job_id"]; ?>" class="btn secondary sm" title="Edit Job Details">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>

                                    <a href="?toggle=<?php echo $j["job_id"]; ?>" class="btn secondary sm" title="<?php echo $j["status"] === 'open' ? 'Close Job' : 'Reopen Job'; ?>">
                                        <i class="fa-solid fa-<?php echo $j["status"] === 'open' ? 'toggle-on' : 'toggle-off'; ?>" style="color: <?php echo $j["status"] === 'open' ? 'var(--success)' : '#94a3b8'; ?>;"></i>
                                    </a>

                                    <a href="?delete=<?php echo $j["job_id"]; ?>" onclick="return confirm('Delete this job and all associated applications?');" class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;" title="Delete Job">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-solid fa-briefcase" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Jobs Posted Yet</h3>
            <p style="color: var(--text-muted); max-width: 450px; margin: 8px auto 20px;">
                You haven't posted any job vacancies yet. Publish your opening to receive applications from top student candidates.
            </p>
            <a href="post_job.php" class="btn"><i class="fa-solid fa-circle-plus"></i> Post Your First Job</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>