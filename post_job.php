<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];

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

    if (empty($title) || empty($desc)) {
        set_flash('error', 'Job title and job description are required.');
    } else {
        $stmt = $conn->prepare("
            INSERT INTO jobs (company_id, job_title, job_type, job_description, eligibility, min_cgpa, skills_required, openings, package, location, last_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open')
        ");
        $stmt->bind_param("issssdsssss", $cid, $title, $job_type, $desc, $elig, $min_cgpa, $skills, $openings, $package, $location, $last_date);

        if ($stmt->execute()) {
            set_flash('success', 'Job posting created successfully!');
            header("Location: company_jobs.php");
            exit;
        } else {
            set_flash('error', 'Failed to publish job: ' . $conn->error);
        }
    }
}

$page_title = "Post a New Job Vacancy";
include 'header.php';
?>

<div class="container" style="max-width: 850px;">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-circle-plus" style="color:var(--primary);"></i> Post a New Job Vacancy</h1>
            <p class="page-subtitle">Publish a campus recruitment opening for eligible students</p>
        </div>
        <a href="company_jobs.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> View All Jobs</a>
    </div>

    <div class="form-card" style="margin-top: 10px; max-width: 100%;">
        <form method="POST">
            <div class="input-row">
                <div class="form-group">
                    <label>Job Title / Designation *</label>
                    <input type="text" name="job_title" required placeholder="e.g. Associate Software Engineer">
                </div>
                <div class="form-group">
                    <label>Employment Type</label>
                    <select name="job_type">
                        <option value="Full-time">Full-time</option>
                        <option value="Internship">Internship</option>
                        <option value="Part-time">Part-time</option>
                        <option value="Contract">Contract</option>
                    </select>
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Salary Package / CTC / Stipend</label>
                    <input type="text" name="package" placeholder="e.g. ₹ 7.50 LPA or ₹ 25,000/month">
                </div>
                <div class="form-group">
                    <label>Job Location</label>
                    <input type="text" name="location" placeholder="e.g. Bangalore, Hybrid, Remote">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Minimum Required CGPA</label>
                    <input type="number" step="0.01" min="0" max="10" name="min_cgpa" placeholder="e.g. 7.00 (leave 0 for no cutoff)">
                    <small style="color:#64748b; font-size:12px;">Students with lower CGPA will see an eligibility warning.</small>
                </div>
                <div class="form-group">
                    <label>Total Openings / Vacancies</label>
                    <input type="number" min="1" name="openings" value="1" placeholder="Number of hires">
                </div>
            </div>

            <div class="form-group">
                <label>Key Skills Required (comma separated)</label>
                <input type="text" name="skills_required" placeholder="e.g. Java, Python, React, SQL, Problem Solving">
            </div>

            <div class="form-group">
                <label>Application Deadline Date *</label>
                <input type="date" name="last_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="form-group">
                <label>Detailed Job Description *</label>
                <textarea name="job_description" required placeholder="Roles, day-to-day responsibilities, learning opportunities, and work culture..."></textarea>
            </div>

            <div class="form-group">
                <label>Academic & Eligibility Criteria</label>
                <textarea name="eligibility" placeholder="Eligible courses (e.g. MCA, B.Tech CSE), passing years (2025/2026), backlog policy..."></textarea>
            </div>

            <button type="submit" class="btn lg"><i class="fa-solid fa-paper-plane"></i> Publish Job Opening</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>