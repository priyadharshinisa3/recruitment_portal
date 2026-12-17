<?php
require 'config.php';

if (is_student()) {
    header("Location: student_dashboard.php");
    exit;
}

$vals = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["full_name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $pass_raw = $_POST["password"] ?? '';
    $phone = trim($_POST["phone"] ?? '');
    $college = trim($_POST["college"] ?? '');
    $course = trim($_POST["course"] ?? '');
    $branch = trim($_POST["branch"] ?? '');
    $grad_year = !empty($_POST["graduation_year"]) ? (int)$_POST["graduation_year"] : date('Y');
    $cgpa = !empty($_POST["cgpa"]) ? (float)$_POST["cgpa"] : 0.00;
    $skills = trim($_POST["skills"] ?? '');

    $vals = $_POST;

    if (empty($name) || empty($email) || empty($pass_raw)) {
        set_flash('error', 'Name, email, and password are required.');
    } elseif (strlen($pass_raw) < 6) {
        set_flash('error', 'Password must be at least 6 characters.');
    } else {
        // Check email uniqueness
        $check = $conn->prepare("SELECT student_id FROM students WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            set_flash('error', 'An account with this email address already exists. Please login.');
        } else {
            $pass = password_hash($pass_raw, PASSWORD_DEFAULT);

            // Handle optional resume upload
            $resume = null;
            if (isset($_FILES["resume"]) && $_FILES["resume"]["error"] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION));
                if ($ext === 'pdf' && $_FILES["resume"]["size"] <= 5 * 1024 * 1024) {
                    if (!is_dir("uploads")) mkdir("uploads", 0777, true);
                    $resume = "uploads/resume_" . time() . "_" . mt_rand(1000, 9999) . ".pdf";
                    move_uploaded_file($_FILES["resume"]["tmp_name"], $resume);
                }
            }

            $stmt = $conn->prepare("
                INSERT INTO students (full_name, email, password, phone, college, course, branch, graduation_year, cgpa, skills, resume, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->bind_param("sssssssidss", $name, $email, $pass, $phone, $college, $course, $branch, $grad_year, $cgpa, $skills, $resume);

            if ($stmt->execute()) {
                $new_sid = $stmt->insert_id;

                // Send welcome notification
                $w_title = "Welcome to Campus Placement Portal!";
                $w_msg = "Hello " . $name . ", your student profile has been registered. You can now explore active job drives, bookmark companies, and apply.";
                $conn->query("INSERT INTO notifications (student_id, title, message) VALUES ($new_sid, '$w_title', '$w_msg')");

                set_flash('success', 'Registration completed successfully! Please sign in with your credentials.');
                header("Location: student_login.php");
                exit;
            } else {
                set_flash('error', 'Failed to register account: ' . $conn->error);
            }
        }
    }
}

$page_title = "Student Registration";
include 'header.php';
?>

<div class="container" style="max-width: 750px;">
    <div class="form-card" style="max-width: 100%;">
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="stat-icon" style="margin: 0 auto 12px; width:56px; height:56px; font-size:24px;">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 class="page-title" style="justify-content: center; font-size: 24px;">Student Registration</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Join the centralized campus recruitment drive</p>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="input-row">
                <div class="form-group">
                    <label>Full Legal Name *</label>
                    <input type="text" name="full_name" required value="<?php echo e($vals['full_name'] ?? ''); ?>" placeholder="e.g. Rahul Sharma">
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required value="<?php echo e($vals['email'] ?? ''); ?>" placeholder="e.g. rahul@example.com">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Create Password (min 6 characters) *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Choose a secure password">
                </div>
                <div class="form-group">
                    <label>Mobile / WhatsApp Number *</label>
                    <input type="text" name="phone" required value="<?php echo e($vals['phone'] ?? ''); ?>" placeholder="e.g. 9876543210">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>College / Institution Name *</label>
                    <input type="text" name="college" required value="<?php echo e($vals['college'] ?? ''); ?>" placeholder="e.g. Apex Institute of Technology">
                </div>
                <div class="form-group">
                    <label>Graduation Year</label>
                    <input type="number" name="graduation_year" value="<?php echo e($vals['graduation_year'] ?? date('Y')); ?>" placeholder="2026">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Degree / Course *</label>
                    <input type="text" name="course" required value="<?php echo e($vals['course'] ?? ''); ?>" placeholder="e.g. MCA, B.Tech, BCA">
                </div>
                <div class="form-group">
                    <label>Branch / Specialization *</label>
                    <input type="text" name="branch" required value="<?php echo e($vals['branch'] ?? ''); ?>" placeholder="e.g. Computer Science, IT">
                </div>
            </div>

            <div class="input-row">
                <div class="form-group">
                    <label>Cumulative CGPA</label>
                    <input type="number" step="0.01" min="0" max="10" name="cgpa" value="<?php echo e($vals['cgpa'] ?? ''); ?>" placeholder="e.g. 8.50">
                </div>
                <div class="form-group">
                    <label>Attach Resume (Optional PDF, max 5MB)</label>
                    <input type="file" name="resume" accept=".pdf">
                </div>
            </div>

            <div class="form-group">
                <label>Key Technical Skills</label>
                <input type="text" name="skills" value="<?php echo e($vals['skills'] ?? ''); ?>" placeholder="e.g. Java, Python, SQL, React, Git">
            </div>

            <button type="submit" class="btn lg w-100" style="margin-top: 10px;">
                <i class="fa-solid fa-user-check"></i> Register Student Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--border); font-size: 14px;">
            Already registered? <a href="student_login.php" style="font-weight: 700;">Sign in here &rarr;</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>