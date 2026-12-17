<?php
require 'config.php';
require_admin();

// Action handlers
if (isset($_GET["approve"])) {
    $id = (int)$_GET["approve"];
    $stmt = $conn->prepare("UPDATE companies SET status='approved' WHERE company_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    set_flash('success', 'Company has been approved successfully.');
    header("Location: admin_companies.php");
    exit;
}

if (isset($_GET["block"])) {
    $id = (int)$_GET["block"];
    $stmt = $conn->prepare("UPDATE companies SET status='blocked' WHERE company_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    set_flash('info', 'Company account has been blocked.');
    header("Location: admin_companies.php");
    exit;
}

// Search and filter
$search = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(company_name LIKE ? OR email LIKE ? OR contact_person LIKE ? OR address LIKE ?)";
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

$sql = "
    SELECT c.*, 
           (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.company_id) AS total_jobs,
           (SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id = j.job_id WHERE j.company_id = c.company_id) AS total_applicants
    FROM companies c
    WHERE " . implode(" AND ", $where) . "
    ORDER BY FIELD(status, 'pending', 'approved', 'blocked'), company_id DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$companies = $stmt->get_result();

$page_title = "Manage Companies & Recruiters";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-building" style="color:var(--primary);"></i> Recruiter Directory & Approvals</h1>
            <p class="page-subtitle">Verify corporate credentials, manage hiring partner access, and track postings</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="export_csv.php?type=companies" class="btn success sm"><i class="fa-solid fa-file-excel"></i> Export Companies CSV</a>
            <a href="admin_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search company name, HR contact, email, or address...">

        <select name="status">
            <option value="">All Statuses</option>
            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
        </select>

        <button type="submit" class="btn"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($search !== '' || $status_filter !== ''): ?>
            <a href="admin_companies.php" class="btn secondary sm" title="Clear Filters"><i class="fa-solid fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div style="margin-bottom: 15px; font-size: 14px; color: var(--text-muted);">
        Found <strong><?php echo $companies->num_rows; ?></strong> companies.
    </div>

    <?php if ($companies && $companies->num_rows > 0): ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Company Name & Website</th>
                        <th>Contact Person & Email</th>
                        <th>Phone & Location</th>
                        <th>Postings & Applicants</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($c = $companies->fetch_assoc()): ?>
                        <tr <?php if ($c['status'] === 'pending') echo 'style="background:#fffbeb;"'; ?>>
                            <td>
                                <strong style="font-size: 15px; color: var(--secondary);"><?php echo e($c["company_name"]); ?></strong><br>
                                <?php if (!empty($c["website"])): ?>
                                    <a href="<?php echo e($c["website"]); ?>" target="_blank" style="font-size: 12px;">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i> <?php echo e($c["website"]); ?>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #94a3b8;">No website</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div><i class="fa-regular fa-user"></i> <?php echo e($c["contact_person"] ?: 'Not specified'); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><i class="fa-regular fa-envelope"></i> <?php echo e($c["email"]); ?></div>
                            </td>

                            <td>
                                <div style="font-size: 13px;"><i class="fa-solid fa-phone"></i> <?php echo e($c["phone"] ?: 'N/A'); ?></div>
                                <div style="font-size: 12px; color: #64748b;"><i class="fa-solid fa-location-dot"></i> <?php echo e($c["address"] ?: 'Not set'); ?></div>
                            </td>

                            <td>
                                <div style="font-size: 13px;">Jobs: <strong><?php echo $c["total_jobs"]; ?></strong></div>
                                <div style="font-size: 12px; color: #64748b;">Applicants: <?php echo $c["total_applicants"]; ?></div>
                            </td>

                            <td>
                                <span class="badge badge-<?php echo e($c["status"]); ?>"><?php echo e($c["status"]); ?></span>
                            </td>

                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px;">
                                    <?php if ($c["status"] === "pending"): ?>
                                        <a href="?approve=<?php echo $c["company_id"]; ?>" onclick="return confirm('Approve this company account?');" class="btn success sm">
                                            <i class="fa-solid fa-check"></i> Approve
                                        </a>
                                        <a href="?block=<?php echo $c["company_id"]; ?>" onclick="return confirm('Reject / block this company?');" class="btn danger sm">
                                            <i class="fa-solid fa-ban"></i> Reject
                                        </a>
                                    <?php elseif ($c["status"] === "approved"): ?>
                                        <a href="?block=<?php echo $c["company_id"]; ?>" onclick="return confirm('Block this company from accessing portal?');" class="btn secondary sm" style="color:var(--danger); border-color:#fecaca;">
                                            <i class="fa-solid fa-ban"></i> Block
                                        </a>
                                    <?php elseif ($c["status"] === "blocked"): ?>
                                        <a href="?approve=<?php echo $c["company_id"]; ?>" onclick="return confirm('Re-approve this company?');" class="btn success sm">
                                            <i class="fa-solid fa-rotate-left"></i> Unblock
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 50px 20px;">
            <i class="fa-solid fa-building-circle-xmark" style="font-size: 45px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3>No Companies Found</h3>
            <p style="color: var(--text-muted); margin: 8px 0 20px;">No companies matched your current search filters.</p>
            <a href="admin_companies.php" class="btn secondary">Reset Filters</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>