<?php
require 'config.php';
require_company();

$cid = (int)$_SESSION["company_id"];
$aid = (int)($_GET["id"] ?? 0);

// Fetch application
$query = "
    SELECT a.*, s.student_id, s.full_name, s.email AS student_email, s.phone, s.college, s.course, s.branch, s.cgpa, s.resume, s.skills, s.bio,
           j.job_title, j.job_id
    FROM applications a 
    JOIN students s ON a.student_id = s.student_id 
    JOIN jobs j ON a.job_id = j.job_id 
    WHERE a.application_id = ? AND j.company_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $aid, $cid);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();

if (!$a) {
    die("Application not found or unauthorized access.");
}

$sid = (int)$a["student_id"];
$jid = (int)$a["job_id"];

// Existing interviews for this student & job
$ints = $conn->query("SELECT * FROM interviews WHERE student_id = $sid AND job_id = $jid ORDER BY created_at DESC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $status = $_POST["status"] ?? $a['status'];
    $remarks = trim($_POST["remarks"] ?? '');

    // Update application status & remarks
    $upd = $conn->prepare("UPDATE applications SET status = ?, remarks = ? WHERE application_id = ?");
    $upd->bind_param("ssi", $status, $remarks, $aid);
    $upd->execute();

    // Student notification
    $status_title = "Application Status: " . ucfirst($status);
    $status_msg = "Your application for " . $a["job_title"] . " at " . $_SESSION["company_name"] . " is now marked as: " . $status . ".";
    if (!empty($remarks)) {
        $status_msg .= " Recruiter note: " . $remarks;
    }

    $st_notif = $conn->prepare("INSERT INTO notifications (student_id, title, message) VALUES (?, ?, ?)");
    $st_notif->bind_param("iss", $sid, $status_title, $status_msg);
    $st_notif->execute();

    // Schedule interview if date provided
    if (!empty($_POST["interview_date"]) && !empty($_POST["interview_time"])) {
        $date = $_POST["interview_date"];
        $time = $_POST["interview_time"];
        $mode = $_POST["mode"] ?? 'Online';
        $round = trim($_POST["interview_round"] ?? 'Technical Round');
        $details = trim($_POST["meeting_details"] ?? '');

        $ins_int = $conn->prepare("
            INSERT INTO interviews (student_id, company_id, job_id, interview_date, interview_time, mode, interview_round, meeting_details, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Scheduled')
        ");
        $ins_int->bind_param("iiisssss", $sid, $cid, $jid, $date, $time, $mode, $round, $details);
        $ins_int->execute();

        // Interview notification
        $t = "Interview Scheduled: " . $round;
        $m = "You have an interview scheduled for " . $a["job_title"] . " on " . date('M d, Y', strtotime($date)) . " at " . date('h:i A', strtotime($time)) . " (" . $mode . "). Check your interview schedule for details.";
        $int_notif = $conn->prepare("INSERT INTO notifications (student_id, title, message) VALUES (?, ?, ?)");
        $int_notif->bind_param("iss", $sid, $t, $m);
        $int_notif->execute();
    }

    set_flash('success', 'Candidate status and interview details saved successfully!');
    header("Location: update_application.php?id=" . $aid);
    exit;
}

$page_title = "Candidate Review: " . $a["full_name"];
include 'header.php';
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="company_applicants.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> Back to Applicants</a>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; align-items: start;">
        
        <!-- Left: Candidate Profile Summary -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <div>
                    <h2 style="font-size: 22px; color: var(--secondary); margin: 0;"><?php echo e($a["full_name"]); ?></h2>
                    <span style="color: var(--primary); font-size: 14px; font-weight: 600;"><?php echo e($a["job_title"]); ?></span>
                </div>
                <span class="badge badge-<?php echo e($a["status"]); ?>"><?php echo e($a["status"]); ?></span>
            </div>

            <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 15px; margin-bottom: 18px; font-size: 14px; line-height: 1.8;">
                <div><strong>Email:</strong> <?php echo e($a["student_email"]); ?></div>
                <div><strong>Phone:</strong> <?php echo e($a["phone"] ?: 'Not provided'); ?></div>
                <div><strong>College:</strong> <?php echo e($a["college"]); ?></div>
                <div><strong>Degree:</strong> <?php echo e($a["course"]); ?> (<?php echo e($a["branch"]); ?>)</div>
                <div><strong>CGPA:</strong> <span style="font-weight:700; color:#15803d;"><?php echo e($a["cgpa"] ?: 'N/A'); ?></span></div>
                <div><strong>Applied Date:</strong> <?php echo date('M d, Y &bull; h:i A', strtotime($a["applied_on"])); ?></div>
            </div>

            <?php if (!empty($a["resume"])): ?>
                <div style="margin-bottom: 18px;">
                    <a href="<?php echo e($a["resume"]); ?>" target="_blank" class="btn lg w-100 success">
                        <i class="fa-solid fa-file-pdf"></i> View & Download Resume PDF
                    </a>
                </div>
            <?php else: ?>
                <div class="alert info"><i class="fa-solid fa-circle-info"></i> Candidate has not uploaded a resume PDF.</div>
            <?php endif; ?>

            <?php if (!empty($a["skills"])): ?>
                <h4 style="font-size: 14px; color: var(--secondary); margin-bottom: 8px;">Technical Skills</h4>
                <div class="job-skills" style="margin-bottom: 18px;">
                    <?php 
                    $sk_arr = explode(',', $a["skills"]);
                    foreach ($sk_arr as $skill): 
                    ?>
                        <span class="skill-tag"><?php echo e(trim($skill)); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($a["bio"])): ?>
                <h4 style="font-size: 14px; color: var(--secondary); margin-bottom: 6px;">Candidate Bio</h4>
                <p style="font-size: 13px; color: #475569; line-height: 1.6; margin-bottom: 18px;">
                    <?php echo e($a["bio"]); ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($a["cover_letter"])): ?>
                <h4 style="font-size: 14px; color: var(--secondary); margin-bottom: 6px;">Cover Letter / Candidate Note</h4>
                <div style="background: #fffbeb; border: 1px solid #fde68a; padding: 12px; border-radius: 6px; font-size: 13px; color: #92400e; font-style: italic;">
                    "<?php echo e($a["cover_letter"]); ?>"
                </div>
            <?php endif; ?>

            <!-- Existing Scheduled Interviews -->
            <div style="margin-top: 25px; border-top: 1px solid var(--border); padding-top: 15px;">
                <h4 style="font-size: 15px; color: var(--secondary); margin-bottom: 10px;">
                    <i class="fa-solid fa-calendar-check" style="color:#8b5cf6;"></i> Scheduled Interviews for Candidate
                </h4>
                <?php if ($ints && $ints->num_rows > 0): ?>
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <?php while ($in = $ints->fetch_assoc()): ?>
                            <div style="background:#f1f5f9; padding:10px; border-radius:6px; font-size:12px;">
                                <strong><?php echo e($in['interview_round'] ?: 'Round'); ?> (<?php echo e($in['mode']); ?>)</strong><br>
                                Date: <?php echo date('M d, Y', strtotime($in['interview_date'])); ?> at <?php echo date('h:i A', strtotime($in['interview_time'])); ?><br>
                                Details: <?php echo e($in['meeting_details']); ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="font-size: 12px; color: #94a3b8;">No prior interviews scheduled for this application.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Status Update & Interview Scheduler Form -->
        <div class="card">
            <h3 style="font-size: 18px; color: var(--secondary); margin-bottom: 18px;">
                <i class="fa-solid fa-sliders"></i> Evaluate Candidate
            </h3>

            <form method="POST">
                <div class="form-group">
                    <label>Application Hiring Stage *</label>
                    <select name="status" style="font-weight: 700;">
                        <option value="applied" <?php echo $a["status"] === 'applied' ? 'selected' : ''; ?>>applied (Initial Screening)</option>
                        <option value="shortlisted" <?php echo $a["status"] === 'shortlisted' ? 'selected' : ''; ?>>shortlisted (Eligible for Interview)</option>
                        <option value="selected" <?php echo $a["status"] === 'selected' ? 'selected' : ''; ?>>selected (Final Offer Confirmed)</option>
                        <option value="rejected" <?php echo $a["status"] === 'rejected' ? 'selected' : ''; ?>>rejected (Not moving forward)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Internal Recruiter Feedback / Candidate Remarks</label>
                    <textarea name="remarks" placeholder="Add screening notes, score, or recommendations..."><?php echo e($a["remarks"] ?? ''); ?></textarea>
                </div>

                <hr style="border:0; border-top:1px solid var(--border); margin: 25px 0 20px;">

                <h4 style="font-size: 16px; color: var(--secondary); margin-bottom: 12px;">
                    <i class="fa-solid fa-calendar-plus" style="color:var(--primary);"></i> Schedule an Interview (Optional)
                </h4>
                <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 15px;">
                    Filling this section will send an instant interview invitation alert to the candidate.
                </p>

                <div class="form-group">
                    <label>Interview Round Title</label>
                    <input type="text" name="interview_round" placeholder="e.g. Technical Round 1, System Design, HR Discussion">
                </div>

                <div class="input-row">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="interview_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <input type="time" name="interview_time">
                    </div>
                </div>

                <div class="form-group">
                    <label>Interview Mode</label>
                    <select name="mode">
                        <option value="Online">Online (Video Call)</option>
                        <option value="Offline">Offline (Campus / In-Person)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Meeting Link / Campus Venue & Instructions</label>
                    <textarea name="meeting_details" placeholder="e.g. Google Meet link, Zoom details, Room number, or documents to bring..."></textarea>
                </div>

                <button type="submit" class="btn lg w-100">
                    <i class="fa-solid fa-paper-plane"></i> Save & Notify Candidate
                </button>
            </form>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>