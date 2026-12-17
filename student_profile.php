<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$message = "";
$type = "";

// Handle Profile Updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $phone = trim($_POST["phone"] ?? '');
        $college = trim($_POST["college"] ?? '');
        $course = trim($_POST["course"] ?? '');
        $branch = trim($_POST["branch"] ?? '');
        $cgpa = !empty($_POST["cgpa"]) ? (float)$_POST["cgpa"] : 0.00;
        $skills = trim($_POST["skills"] ?? '');
        $bio = trim($_POST["bio"] ?? '');
        $grad_year = !empty($_POST["graduation_year"]) ? (int)$_POST["graduation_year"] : date('Y');

        $resume = null;
        if (isset($_FILES["resume"]) && $_FILES["resume"]["error"] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION));
            $size = $_FILES["resume"]["size"];

            if ($ext !== "pdf") {
                set_flash('error', 'Only PDF resumes are supported.');
            } elseif ($size > 5 * 1024 * 1024) {
                set_flash('error', 'Resume file size cannot exceed 5MB.');
            } else {
                if (!is_dir("uploads")) {
                    mkdir("uploads", 0777, true);
                }
                $resume = "uploads/resume_" . $sid . "_" . time() . ".pdf";
                if (move_uploaded_file($_FILES["resume"]["tmp_name"], $resume)) {
                    // Update with resume
                    $stmt = $conn->prepare("UPDATE students SET phone=?, college=?, course=?, branch=?, cgpa=?, skills=?, bio=?, graduation_year=?, resume=? WHERE student_id=?");
                    $stmt->bind_param("ssssdssisi", $phone, $college, $course, $branch, $cgpa, $skills, $bio, $grad_year, $resume, $sid);
                    $stmt->execute();
                    set_flash('success', 'Profile and resume updated successfully!');
                } else {
                    set_flash('error', 'Failed to upload resume file.');
                }
            }
        } else {
            // Update without altering resume
            $stmt = $conn->prepare("UPDATE students SET phone=?, college=?, course=?, branch=?, cgpa=?, skills=?, bio=?, graduation_year=? WHERE student_id=?");
            $stmt->bind_param("ssssdssii", $phone, $college, $course, $branch, $cgpa, $skills, $bio, $grad_year, $sid);
            $stmt->execute();
            set_flash('success', 'Profile details updated successfully!');
        }

        header("Location: student_profile.php");
        exit;

    } elseif ($action === 'change_password') {
        $cur_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        $check = $conn->query("SELECT password FROM students WHERE student_id = $sid")->fetch_assoc();
        if ($check && password_verify($cur_pass, $check['password'])) {
            if (strlen($new_pass) < 6) {
                set_flash('error', 'New password must be at least 6 characters.');
            } elseif ($new_pass !== $confirm_pass) {
                set_flash('error', 'New password and confirmation do not match.');
            } else {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE students SET password = ? WHERE student_id = ?");
                $upd->bind_param("si", $hash, $sid);
                $upd->execute();
                set_flash('success', 'Password updated successfully!');
            }
        } else {
            set_flash('error', 'Current password is incorrect.');
        }

        header("Location: student_profile.php");
        exit;
    }
}

// Fetch fresh student data
$s = $conn->query("SELECT * FROM students WHERE student_id = $sid")->fetch_assoc();

// Calculate profile completion percentage
$fields = [
    'full_name' => 10,
    'email' => 10,
    'phone' => 10,
    'college' => 10,
    'course' => 10,
    'branch' => 10,
    'cgpa' => 15,
    'skills' => 10,
    'bio' => 5,
    'resume' => 10
];
$score = 0;
foreach ($fields as $field => $weight) {
    if (!empty($s[$field])) {
        $score += $weight;
    }
}

$page_title = "My Profile & Resume";
include 'header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fa-solid fa-id-card" style="color:var(--primary);"></i> Student Profile & Resume</h1>
            <p class="page-subtitle">Maintain your academic profile and credentials for recruiter visibility</p>
        </div>
        <a href="student_dashboard.php" class="btn secondary sm"><i class="fa-solid fa-gauge"></i> Back to Dashboard</a>
    </div>

    <!-- Profile Strength Card -->
    <div class="profile-strength-box">
        <div class="strength-header">
            <span><i class="fa-solid fa-chart-line" style="color:var(--primary);"></i> Profile Completeness</span>
            <span style="color: <?php echo $score >= 80 ? 'var(--success)' : 'var(--warning)'; ?>; font-weight:800;"><?php echo $score; ?>%</span>
        </div>
        <div class="progress-bar">
            <div class="progress-fill" style="width: <?php echo $score; ?>%;"></div>
        </div>
        <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
            <?php if ($score < 100): ?>
                Complete your bio, upload a fresh resume PDF, and add key technical skills to increase recruiter visibility.
            <?php else: ?>
                🎉 Great job! Your profile is 100% complete and ready for placement evaluations.
            <?php endif; ?>
        </p>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Profile Details Form -->
        <div class="card">
            <h3 style="font-size: 18px; margin-bottom: 20px; color: var(--secondary);">
                <i class="fa-solid fa-user-pen"></i> Academic & Personal Information
            </h3>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">

                <div class="input-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" value="<?php echo e($s['full_name']); ?>" disabled style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" value="<?php echo e($s['email']); ?>" disabled style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                </div>

                <div class="input-row">
                    <div class="form-group">
                        <label>Phone / WhatsApp Number</label>
                        <input type="text" name="phone" value="<?php echo e($s['phone']); ?>" required placeholder="e.g. 9876543210">
                    </div>
                    <div class="form-group">
                        <label>Graduation Year</label>
                        <input type="number" name="graduation_year" value="<?php echo e($s['graduation_year'] ?? date('Y')); ?>" placeholder="e.g. 2026">
                    </div>
                </div>

                <div class="input-row">
                    <div class="form-group">
                        <label>College / University</label>
                        <input type="text" name="college" value="<?php echo e($s['college']); ?>" required placeholder="College name">
                    </div>
                    <div class="form-group">
                        <label>Current Cumulative CGPA</label>
                        <input type="number" step="0.01" min="0" max="10" name="cgpa" value="<?php echo e($s['cgpa']); ?>" required placeholder="e.g. 8.50">
                    </div>
                </div>

                <div class="input-row">
                    <div class="form-group">
                        <label>Course / Degree</label>
                        <input type="text" name="course" value="<?php echo e($s['course']); ?>" required placeholder="e.g. MCA, B.Tech">
                    </div>
                    <div class="form-group">
                        <label>Branch / Department</label>
                        <input type="text" name="branch" value="<?php echo e($s['branch']); ?>" required placeholder="e.g. Computer Science">
                    </div>
                </div>

                <div class="form-group">
                    <label>Professional Bio / Summary</label>
                    <textarea name="bio" placeholder="Brief summary of your background, interests, and aspirations..."><?php echo e($s['bio'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Key Technical Skills (comma separated)</label>
                    <input type="text" name="skills" value="<?php echo e($s['skills']); ?>" placeholder="e.g. PHP, MySQL, JavaScript, React, Python, Git">
                    <small style="color:#64748b; font-size:12px;">These skills help recruiters match you with relevant job drives.</small>
                </div>

                <div class="form-group">
                    <label>Official Resume (PDF Format, max 5MB)</label>
                    <input type="file" name="resume" accept=".pdf">
                    <?php if (!empty($s['resume'])): ?>
                        <div style="margin-top: 10px; font-size: 13px; display:flex; align-items:center; gap:10px;">
                            <span style="color:#15803d;"><i class="fa-solid fa-file-pdf"></i> Resume on file</span>
                            <a href="<?php echo e($s['resume']); ?>" target="_blank" class="btn secondary sm">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> View Current PDF
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Save Profile Changes</button>
            </form>
        </div>

        <!-- Right Side: Change Password & Tips -->
        <div>
            <!-- Change Password Card -->
            <div class="card">
                <h3 style="font-size: 17px; margin-bottom: 15px; color: var(--secondary);">
                    <i class="fa-solid fa-lock"></i> Security & Password
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label style="font-size:12px;">Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px;">New Password (min 6 chars)</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px;">Confirm New Password</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>

                    <button type="submit" class="btn secondary w-100 sm"><i class="fa-solid fa-key"></i> Update Password</button>
                </form>
            </div>

            <!-- Profile Checklist Card -->
            <div class="card" style="margin-top: 20px;">
                <h4 style="font-size: 15px; margin-bottom: 12px; color: var(--secondary);">
                    <i class="fa-solid fa-list-check"></i> Profile Checklist
                </h4>
                <ul style="list-style: none; padding: 0; font-size: 13px; line-height: 2;">
                    <li><?php echo !empty($s['phone']) ? '<i class="fa-solid fa-check" style="color:var(--success);"></i>' : '<i class="fa-solid fa-xmark" style="color:var(--danger);"></i>'; ?> Contact Phone Added</li>
                    <li><?php echo !empty($s['cgpa']) ? '<i class="fa-solid fa-check" style="color:var(--success);"></i>' : '<i class="fa-solid fa-xmark" style="color:var(--danger);"></i>'; ?> Academic CGPA Provided</li>
                    <li><?php echo !empty($s['skills']) ? '<i class="fa-solid fa-check" style="color:var(--success);"></i>' : '<i class="fa-solid fa-xmark" style="color:var(--danger);"></i>'; ?> Technical Skills Listed</li>
                    <li><?php echo !empty($s['resume']) ? '<i class="fa-solid fa-check" style="color:var(--success);"></i>' : '<i class="fa-solid fa-xmark" style="color:var(--danger);"></i>'; ?> Resume PDF Attached</li>
                </ul>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>