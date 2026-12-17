<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];

// Filter parameters
$job_filter = (int)($_GET['job_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');
$min_cgpa_filter = !empty($_GET['min_cgpa']) ? (float)$_GET['min_cgpa'] : 0.0;
$search_query = trim($_GET['q'] ?? '');

// Fetch jobs for filter dropdown
$jobs_list = $conn->query("SELECT job_id, job_title FROM jobs WHERE company_id = $cid ORDER BY job_title");

// Build query
$where = ["j.company_id = $cid"];
$params = [];
$types = "";

if ($job_filter > 0) {
    $where[] = "a.job_id = ?";
    $params[] = $job_filter;
    $types .= "i";
}

if ($status_filter !== '') {
    $where[] = "a.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($min_cgpa_filter > 0) {
    $where[] = "s.cgpa >= ?";
    $params[] = $min_cgpa_filter;
    $types .= "d";
}

if ($search_query !== '') {
    $where[] = "(s.full_name LIKE ? OR s.email LIKE ? OR s.skills LIKE ? OR s.college LIKE ?)";
    $term = "%" . $search_query . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "ssss";
}

$sql = "
    SELECT a.*, s.full_name, s.email AS student_email, s.phone, s.college, s.course, s.branch, s.cgpa, s.resume, s.skills,
           j.job_title,
           (SELECT COUNT(*) FROM interviews i WHERE i.job_id = a.job_id AND i.student_id = a.student_id) AS interview_count
    FROM applications a 
    JOIN students s ON a.student_id = s.student_id 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE " . implode(" AND ", $where) . " 
    ORDER BY a.applied_on DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$applicants = $stmt->get_result();

$page_title = "Manage Applicants";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-users" style="color:var(--primary);"></i> Review Job Applicants</h1>
            <p class="page-subtitle">Screen student profiles, evaluate resumes, and manage interview invitations</p>
        </div>
        <a href="company_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?php echo e($search_query); ?>" placeholder="Search student name, skills, or college...">

        <select name="job_id">
            <option value="0">All Job Postings</option>
            <?php if ($jobs_list): ?>
                <?php while ($jb = $jobs_list->fetch_assoc()): ?>
                    <option value="<?php echo $jb['job_id']; ?>" <?php echo $job_filter == $jb['job_id'] ? 'selected' : ''; ?>>
                        <?php echo e($jb['job_title']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <select name="status">
            <option value="">All Statuses</option>
            <option value="applied" <?php echo $status_filter === 'applied' ? 'selected' : ''; ?>>Applied</option>
            <option value="shortlisted" <?php echo $status_filter === 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
            <option value="selected" <?php echo $status_filter === 'selected' ? 'selected' : ''; ?>>Selected</option>
            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>

        <input type="number" step="0.1" name="min_cgpa" value="<?php echo $min_cgpa_filter > 0 ? $min_cgpa_filter : ''; ?>" placeholder="Min CGPA (e.g. 7.5)" style="max-width: 140px;">

        <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($search_query !== '' || $job_filter > 0 || $status_filter !== '' || $min_cgpa_filter > 0): ?>
            <a href="company_applicants.php" class="btn secondary sm" title="Clear Filters"><i class="fa-solid fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div style="margin-bottom: 15px; font-size: 14px; color: var(--text-muted);">
        Found <strong><?php echo $applicants->num_rows; ?></strong> applicants matching your selection.
    </div>

    <?php if ($applicants && $applicants->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Candidate Info</th>
                        <th>Applied Role</th>
                        <th>College & Academics</th>
                        <th>Skills & Resume</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($a = $applicants->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($a['full_name']); ?></strong><br>
                                <span style="font-size: 12px; color: #64748b;"><i class="fa-regular fa-envelope"></i> <?php echo e($a['student_email']); ?></span><br>
                                <span style="font-size: 12px; color: #64748b;"><i class="fa-solid fa-phone"></i> <?php echo e($a['phone'] ?: 'N/A'); ?></span>
                            </td>

                            <td>
                                <strong style="color: var(--primary);"><?php echo e($a['job_title']); ?></strong><br>
                                <span style="font-size: 11px; color: #94a3b8;">Applied: <?php echo date('M d, Y', strtotime($a['applied_on'])); ?></span>
                                <?php if (!empty($a['cover_letter'])): ?>
                                    <div style="font-size: 11px; color: #475569; margin-top: 4px; font-style: italic;">
                                        "<?php echo e(mb_strimwidth($a['cover_letter'], 0, 70, '...')); ?>"
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div><?php echo e($a['college']); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><?php echo e($a['course']); ?> (<?php echo e($a['branch']); ?>)</div>
                                <div style="margin-top: 4px;">
                                    <span class="badge" style="background:#f1f5f9; color:#0f172a; font-size:11px;">
                                        <i class="fa-solid fa-award"></i> CGPA: <?php echo e($a['cgpa'] ?: 'N/A'); ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <?php if (!empty($a['skills'])): ?>
                                    <div style="font-size: 12px; color: #334155; margin-bottom: 6px; max-width: 220px;">
                                        <?php echo e(mb_strimwidth($a['skills'], 0, 60, '...')); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($a['resume'])): ?>
                                    <a href="<?php echo e($a['resume']); ?>" target="_blank" class="btn secondary sm" style="padding: 4px 10px;">
                                        <i class="fa-solid fa-file-pdf" style="color:#ef4444;"></i> View Resume PDF
                                    </a>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #94a3b8;">No PDF uploaded</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge badge-<?php echo e($a['status']); ?>"><?php echo e($a['status']); ?></span>
                                <?php if ($a['interview_count'] > 0): ?>
                                    <div style="margin-top: 4px;">
                                        <span class="badge" style="background:#ede9fe; color:#6d28d9; font-size:10px;">
                                            <i class="fa-solid fa-video"></i> Interview Active
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td style="text-align: right;">
                                <a href="update_application.php?id=<?php echo $a['application_id']; ?>" class="btn sm">
                                    <i class="fa-solid fa-sliders"></i> Update / Interview
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-regular fa-folder-open" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Applicants Found</h3>
            <p style="color: var(--text-muted); margin: 8px 0 20px;">
                No candidate applications match your current filters. Try resetting the filters.
            </p>
            <a href="company_applicants.php" class="btn secondary">Reset Filters</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>