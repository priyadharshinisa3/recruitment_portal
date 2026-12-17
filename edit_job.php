<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];
$jid = (int)($_GET["id"] ?? 0);

// Fetch job
$stmt = $conn->prepare("SELECT * FROM jobs WHERE job_id = ? AND company_id = ?");
$stmt->bind_param("ii", $jid, $cid);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    set_flash('error', 'Job posting not found or unauthorized.');
    header("Location: company_jobs.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["job_title"] ?? '');
    $job_type = trim($_POST["job_type"] ?? 'Full-time');
    $desc = trim($_POST["job_description"] ?? '');
    $elig = trim($_POST["eligibility"] ?? '');
    $min_cgpa = !empty($_POST["min_cgpa"]) ? (float)$_POST["min_cgpa"] : 0.00;
    $skills = trim($_POST["skills_required"] ?? '');
    $openings = !empty($_POST["openings"]) ? (int)$_POST["openings"] : 1;
    $package = trim($_POST["package"] ?? '');
    $location = trim($_POST["location"] ?? '');
    $last_date = !empty($_POST["last_date"]) ? $_POST["last_date"] : null;
    $status = $_POST["status"] ?? 'open';

    if (empty($title) || empty($desc)) {
        set_flash('error', 'Job title and description are required.');
    } else {
        $upd = $conn->prepare("
            UPDATE jobs SET 
                job_title = ?, job_type = ?, job_description = ?, eligibility = ?, 
                min_cgpa = ?, skills_required = ?, openings = ?, package = ?, 
                location = ?, last_date = ?, status = ?
            WHERE job_id = ? AND company_id = ?
        ");
        $upd->bind_param("ssssdsissssii", $title, $job_type, $desc, $elig, $min_cgpa, $skills, $openings, $package, $location, $last_date, $status, $jid, $cid);

        if ($upd->execute()) {
            set_flash('success', 'Job posting updated successfully!');
            header("Location: company_jobs.php");
            exit;
        } else {
            set_flash('error', 'Failed to update job posting: ' . $conn->error);
        }
    }
}

$page_title = "Edit Job Posting";
include 'header.php';
?>

<div class="container" style="max-width: 850px;">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary);"></i> Edit Job Posting</h1>
            <p class="page-subtitle">Update recruitment specifications for <?php echo e($job['job_title']); ?></p>
        </div>
        <a href="company_jobs.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> Back to Jobs</a>
    </div>

    <div class="form-card" style="margin-top: 10px; max-width: 100%;">
        <form method="POST">
            <div class="input-row">
                <div class="form-group">
                    <label>Job Title / Designation *</label>
                    <input type="text" name="job_title" required value="<?php echo e($job['job_title']); ?>">
                </div>
                <div class="form-group">
                    <label>Employment Type</label>
                    <select name="job_type">
                        <option value="Full-time" <?php echo ($job['job_type'] ?? '') === 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
                        <option value="Internship" <?php echo ($job['job_type'] ?? '') === 'Internship' ? 'selected' : ''; ?>>Internship</option>
                        <option value="Part-time" <?php echo ($job['job_type'] ?? '') === 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
                        <option value="Contract" <?php echo ($job['job_type'] ?? '') === 'Contract' ? 'selected' : ''; ?>>Contract</option>
                    </select>
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Salary Package / CTC / Stipend</label>
                    <input type="text" name="package" value="<?php echo e($job['package']); ?>">
                </div>
                <div class="form-group">
                    <label>Job Location</label>
                    <input type="text" name="location" value="<?php echo e($job['location']); ?>">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Minimum Required CGPA</label>
                    <input type="number" step="0.01" min="0" max="10" name="min_cgpa" value="<?php echo e($job['min_cgpa']); ?>">
                </div>
                <div class="form-group">
                    <label>Total Openings</label>
                    <input type="number" min="1" name="openings" value="<?php echo e($job['openings'] ?? 1); ?>">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Posting Status</label>
                    <select name="status">
                        <option value="open" <?php echo $job['status'] === 'open' ? 'selected' : ''; ?>>Open (Accepting Applications)</option>
                        <option value="closed" <?php echo $job['status'] === 'closed' ? 'selected' : ''; ?>>Closed (Applications Suspended)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Application Deadline Date</label>
                    <input type="date" name="last_date" value="<?php echo e($job['last_date']); ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Key Skills Required (comma separated)</label>
                <input type="text" name="skills_required" value="<?php echo e($job['skills_required']); ?>">
            </div>

            <div class="form-group">
                <label>Detailed Job Description *</label>
                <textarea name="job_description" required><?php echo e($job['job_description']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Academic & Eligibility Criteria</label>
                <textarea name="eligibility"><?php echo e($job['eligibility']); ?></textarea>
            </div>

            <button type="submit" class="btn lg"><i class="fa-solid fa-floppy-disk"></i> Save Job Changes</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
