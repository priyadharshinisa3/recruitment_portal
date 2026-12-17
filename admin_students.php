<?php
require 'config.php';
require_admin();

// Handle status toggle
if (isset($_GET["toggle"])) {
    $id = (int)$_GET["toggle"];
    $conn->query("UPDATE students SET status = IF(status='active', 'blocked', 'active') WHERE student_id = $id");
    set_flash('success', 'Student account status toggled.');
    header("Location: admin_students.php");
    exit;
}

// Search and filter
$search = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$course_filter = trim($_GET['course'] ?? '');

$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR college LIKE ? OR skills LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "ssss";
}

if ($status_filter !== '') {
    $where[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($course_filter !== '') {
    $where[] = "course LIKE ?";
    $params[] = "%" . $course_filter . "%";
    $types .= "s";
}

$sql = "
    SELECT s.*, 
           (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.student_id) AS applications_count,
           (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.student_id AND a.status = 'selected') AS offers_count
    FROM students s
    WHERE " . implode(" AND ", $where) . "
    ORDER BY s.created_at DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();

$page_title = "Manage Students";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-user-graduate" style="color:var(--primary);"></i> Student Registry</h1>
            <p class="page-subtitle">Inspect candidate credentials, review placement statuses, and manage access</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="export_csv.php?type=students" class="btn success sm"><i class="fa-solid fa-file-excel"></i> Export Students CSV</a>
            <a href="admin_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search student name, email, skills, or college...">

        <select name="status">
            <option value="">All Statuses</option>
            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
        </select>

        <input type="text" name="course" value="<?php echo e($course_filter); ?>" placeholder="Course (e.g. MCA, B.Tech)" style="max-width: 170px;">

        <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Search</button>
        <?php if ($search !== '' || $status_filter !== '' || $course_filter !== ''): ?>
            <a href="admin_students.php" class="btn secondary sm" title="Clear Filters"><i class="fa-solid fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div style="margin-bottom: 15px; font-size: 14px; color: var(--text-muted);">
        Found <strong><?php echo $students->num_rows; ?></strong> enrolled students.
    </div>

    <?php if ($students && $students->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Student Name & Email</th>
                        <th>College & Degree</th>
                        <th>CGPA</th>
                        <th>Resume</th>
                        <th>Placements</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($s = $students->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($s["full_name"]); ?></strong><br>
                                <span style="font-size: 12px; color: #64748b;"><?php echo e($s["email"]); ?></span> &bull; 
                                <span style="font-size: 12px; color: #64748b;"><?php echo e($s["phone"] ?: 'No phone'); ?></span>
                            </td>

                            <td>
                                <div><?php echo e($s["college"]); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><?php echo e($s["course"]); ?> (<?php echo e($s["branch"]); ?>)</div>
                            </td>

                            <td>
                                <span class="badge" style="background:#f1f5f9; color:#0f172a; font-weight:700;">
                                    <?php echo e($s["cgpa"] ?: 'N/A'); ?>
                                </span>
                            </td>

                            <td>
                                <?php if (!empty($s["resume"])): ?>
                                    <a href="<?php echo e($s["resume"]); ?>" target="_blank" class="btn secondary sm" style="padding: 4px 8px;">
                                        <i class="fa-solid fa-file-pdf" style="color:#ef4444;"></i> View PDF
                                    </a>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #94a3b8;">None</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div style="font-size: 12px;">
                                    Applications: <strong><?php echo $s["applications_count"]; ?></strong>
                                </div>
                                <?php if ($s["offers_count"] > 0): ?>
                                    <span class="badge badge-selected" style="font-size: 10px;">
                                        <i class="fa-solid fa-check"></i> <?php echo $s["offers_count"]; ?> Offer(s)
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge badge-<?php echo e($s["status"]); ?>"><?php echo e($s["status"]); ?></span>
                            </td>

                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    <a href="admin_student_view.php?id=<?php echo $s["student_id"]; ?>" class="btn sm" title="Full Dossier">
                                        <i class="fa-solid fa-id-card"></i> Profile
                                    </a>

                                    <a href="?toggle=<?php echo $s["student_id"]; ?>" 
                                       onclick="return confirm('Toggle status for <?php echo addslashes($s["full_name"]); ?>?');" 
                                       class="btn secondary sm" style="color:<?php echo $s["status"] === 'active' ? 'var(--danger)' : 'var(--success)'; ?>;" 
                                       title="Toggle Status">
                                        <i class="fa-solid fa-power-off"></i>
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
            <i class="fa-solid fa-user-slash" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Students Found</h3>
            <p style="color: var(--text-muted); margin: 8px 0 20px;">No registered student records matched your search parameters.</p>
            <a href="admin_students.php" class="btn secondary">Reset Filters</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>