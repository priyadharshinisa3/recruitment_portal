<?php
require 'config.php';
require_admin();

// Close / Reopen Job
if (isset($_GET["close"])) {
    $id = (int)$_GET["close"];
    $stmt = $conn->prepare("UPDATE jobs SET status='closed' WHERE job_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    set_flash('info', 'Job has been closed.');
    header("Location: admin_jobs.php");
    exit;
}

if (isset($_GET["reopen"])) {
    $id = (int)$_GET["reopen"];
    $stmt = $conn->prepare("UPDATE jobs SET status='open' WHERE job_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    set_flash('success', 'Job has been reopened.');
    header("Location: admin_jobs.php");
    exit;
}

// Delete Job
if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM jobs WHERE job_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    set_flash('info', 'Job posting deleted.');
    header("Location: admin_jobs.php");
    exit;
}

// Search and filter
$search = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(j.job_title LIKE ? OR c.company_name LIKE ? OR j.location LIKE ? OR j.skills_required LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "ssss";
}

if ($status_filter !== '') {
    $where[] = "j.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql = "
    SELECT j.*, c.company_name,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id) AS applicant_count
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
$jobs = $stmt->get_result();

$page_title = "Manage All Jobs";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-briefcase" style="color:var(--primary);"></i> Campus Job Postings</h1>
            <p class="page-subtitle">Monitor all campus placement vacancies, deadlines, and applicant volumes</p>
        </div>
        <a href="admin_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search job title, company name, skills, or location...">

        <select name="status">
            <option value="">All Statuses</option>
            <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
            <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
        </select>

        <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($search !== '' || $status_filter !== ''): ?>
            <a href="admin_jobs.php" class="btn secondary sm" title="Clear Filters"><i class="fa-solid fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div style="margin-bottom: 15px; font-size: 14px; color: var(--text-muted);">
        Found <strong><?php echo $jobs->num_rows; ?></strong> job postings.
    </div>

    <?php if ($jobs && $jobs->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Job Role & Company</th>
                        <th>Type & CTC</th>
                        <th>Location</th>
                        <th>Applicants</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($j = $jobs->fetch_assoc()): ?>
                        <?php $is_expired = (!empty($j['last_date']) && $j['last_date'] < date('Y-m-d')); ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($j["job_title"]); ?></strong><br>
                                <span style="font-size: 13px; color: var(--primary);"><i class="fa-regular fa-building"></i> <?php echo e($j["company_name"]); ?></span>
                            </td>

                            <td>
                                <span class="badge badge-applied" style="font-size:10px;"><?php echo e($j["job_type"] ?? 'Full-time'); ?></span>
                                <div style="font-size: 12px; color: #166534; font-weight:600; margin-top:2px;"><?php echo e($j["package"] ?: 'Negotiable'); ?></div>
                            </td>

                            <td>
                                <div style="font-size: 13px;"><i class="fa-solid fa-location-dot" style="color:var(--primary);"></i> <?php echo e($j["location"] ?: 'Multiple'); ?></div>
                            </td>

                            <td>
                                <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
                                    <?php echo $j["applicant_count"]; ?> Applied
                                </span>
                            </td>

                            <td>
                                <span style="font-size: 13px; color: <?php echo $is_expired ? 'var(--danger)' : '#1e293b'; ?>;">
                                    <?php echo e($j["last_date"] ?: 'Ongoing'); ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge <?php echo $j["status"] === 'open' && !$is_expired ? 'badge-open' : 'badge-closed'; ?>">
                                    <?php echo e($j["status"]); ?>
                                </span>
                            </td>

                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px;">
                                    <a href="job_details.php?id=<?php echo $j["job_id"]; ?>" target="_blank" class="btn secondary sm" title="Preview Job Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>

                                    <?php if ($j["status"] === "open"): ?>
                                        <a href="?close=<?php echo $j["job_id"]; ?>" onclick="return confirm('Close this job posting?');" class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;" title="Close Job">
                                            <i class="fa-solid fa-lock"></i> Close
                                        </a>
                                    <?php else: ?>
                                        <a href="?reopen=<?php echo $j["job_id"]; ?>" onclick="return confirm('Reopen this job posting?');" class="btn success sm" title="Reopen Job">
                                            <i class="fa-solid fa-lock-open"></i> Reopen
                                        </a>
                                    <?php endif; ?>

                                    <a href="?delete=<?php echo $j["job_id"]; ?>" onclick="return confirm('Permanently delete this job and applications?');" class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;" title="Delete Job">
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
            <h3>No Jobs Found</h3>
            <p style="color: var(--text-muted); margin: 8px 0 20px;">No postings matched your search criteria.</p>
            <a href="admin_jobs.php" class="btn secondary">Reset Filters</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>