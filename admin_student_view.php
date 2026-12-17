<?php
require 'config.php';
require_admin();

$sid = (int)($_GET["id"] ?? 0);
if ($sid <= 0) {
    header("Location: admin_students.php");
    exit;
}

// Handle status toggle
if (isset($_GET["toggle"])) {
    $conn->query("UPDATE students SET status = IF(status='active', 'blocked', 'active') WHERE student_id = $sid");
    set_flash('success', 'Student account status updated.');
    header("Location: admin_student_view.php?id=" . $sid);
    exit;
}

// Fetch student
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("i", $sid);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();

if (!$s) {
    die("Student not found.");
}

// Fetch student applications
$apps = $conn->query("
    SELECT a.*, j.job_title, c.company_name, j.package 
    FROM applications a 
    JOIN jobs j ON a.job_id = j.job_id 
    JOIN companies c ON j.company_id = c.company_id 
    WHERE a.student_id = $sid 
    ORDER BY a.applied_on DESC
");

// Fetch student interviews
$ints = $conn->query("
    SELECT i.*, j.job_title, c.company_name 
    FROM interviews i 
    JOIN jobs j ON i.job_id = j.job_id 
    JOIN companies c ON i.company_id = c.company_id 
    WHERE i.student_id = $sid 
    ORDER BY i.interview_date DESC
");

$page_title = "Student Dossier: " . $s["full_name"];
include 'header.php';
?>

<div class="container">
    <div style="margin-bottom: 20px;">
        <a href="admin_students.php" class="btn secondary sm"><i class="fa-solid fa-arrow-left"></i> Back to Students</a>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 25px; align-items: start;">
        
        <!-- Profile Summary Card -->
        <div class="card">
            <div style="text-align: center; padding-bottom: 20px; border-bottom: 1px solid var(--border); margin-bottom: 20px;">
                <div class="stat-icon" style="margin: 0 auto 12px; width: 64px; height: 64px; font-size: 28px; background: var(--primary-light); color: var(--primary);">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <h2 style="font-size: 20px; color: var(--secondary); margin: 0;"><?php echo e($s["full_name"]); ?></h2>
                <span style="font-size: 13px; color: var(--text-muted);"><?php echo e($s["email"]); ?></span>
                <div style="margin-top: 10px;">
                    <span class="badge badge-<?php echo e($s["status"]); ?>"><?php echo e($s["status"]); ?></span>
                </div>
            </div>

            <div style="font-size: 14px; line-height: 1.8;">
                <div><strong>Phone:</strong> <?php echo e($s["phone"] ?: 'N/A'); ?></div>
                <div><strong>College:</strong> <?php echo e($s["college"]); ?></div>
                <div><strong>Course:</strong> <?php echo e($s["course"]); ?> (<?php echo e($s["branch"]); ?>)</div>
                <div><strong>Graduation Year:</strong> <?php echo e($s["graduation_year"] ?? '2026'); ?></div>
                <div><strong>CGPA:</strong> <span style="font-weight:700; color:#15803d;"><?php echo e($s["cgpa"] ?: 'N/A'); ?></span></div>
                <div><strong>Joined On:</strong> <?php echo date('M d, Y', strtotime($s["created_at"])); ?></div>
            </div>

            <?php if (!empty($s["resume"])): ?>
                <div style="margin-top: 20px;">
                    <a href="<?php echo e($s["resume"]); ?>" target="_blank" class="btn success sm w-100">
                        <i class="fa-solid fa-file-pdf"></i> View Resume PDF
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($s["skills"])): ?>
                <h4 style="font-size: 13px; text-transform: uppercase; color: #64748b; margin: 20px 0 8px;">Technical Skills</h4>
                <div class="job-skills">
                    <?php 
                    $sk_arr = explode(',', $s["skills"]);
                    foreach ($sk_arr as $skill): 
                    ?>
                        <span class="skill-tag"><?php echo e(trim($skill)); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($s["bio"])): ?>
                <h4 style="font-size: 13px; text-transform: uppercase; color: #64748b; margin: 20px 0 6px;">Biography</h4>
                <p style="font-size: 13px; color: #475569; line-height: 1.6;">
                    <?php echo e($s["bio"]); ?>
                </p>
            <?php endif; ?>

            <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid var(--border);">
                <a href="?id=<?php echo $sid; ?>&toggle=1" 
                   onclick="return confirm('Change status for this student?');" 
                   class="btn <?php echo $s["status"] === 'active' ? 'danger' : 'success'; ?> sm w-100">
                    <i class="fa-solid fa-power-off"></i> <?php echo $s["status"] === 'active' ? 'Block Student Account' : 'Activate Student Account'; ?>
                </a>
            </div>
        </div>

        <!-- Right Side: Candidate Application History & Interviews -->
        <div>
            <!-- Applications History -->
            <div class="card" style="margin-bottom: 25px;">
                <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                    <i class="fa-solid fa-file-signature"></i> Application History (<?php echo $apps->num_rows; ?>)
                </h3>

                <?php if ($apps && $apps->num_rows > 0): ?>
                    <div class="table-card" style="box-shadow:none; border:1px solid var(--border);">
                        <table>
                            <thead>
                                <tr>
                                    <th>Role & Company</th>
                                    <th>Applied On</th>
                                    <th>Package</th>
                                    <th>Status</th>
                                    <th>Offer</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($ap = $apps->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($ap['job_title']); ?></strong><br>
                                            <span style="font-size:12px; color:var(--text-muted);"><?php echo e($ap['company_name']); ?></span>
                                        </td>
                                        <td style="font-size:13px;"><?php echo date('M d, Y', strtotime($ap['applied_on'])); ?></td>
                                        <td style="font-size:13px; color:#15803d; font-weight:600;"><?php echo e($ap['package'] ?: 'N/A'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo e($ap['status']); ?>"><?php echo e($ap['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($ap['status'] === 'selected'): ?>
                                                <a href="offer_letter.php?id=<?php echo $ap['application_id']; ?>" target="_blank" class="btn success sm" style="padding:3px 8px; font-size:11px;">
                                                    <i class="fa-solid fa-file-contract"></i> Letter
                                                </a>
                                            <?php else: ?>
                                                <span style="color:#94a3b8; font-size:12px;">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--text-muted);">Student has not applied to any job drives yet.</p>
                <?php endif; ?>
            </div>

            <!-- Scheduled Interviews -->
            <div class="card">
                <h3 style="font-size: 17px; color: var(--secondary); margin-bottom: 15px;">
                    <i class="fa-solid fa-calendar-check" style="color:#8b5cf6;"></i> Scheduled Interviews (<?php echo $ints->num_rows; ?>)
                </h3>

                <?php if ($ints && $ints->num_rows > 0): ?>
                    <div class="table-card" style="box-shadow:none; border:1px solid var(--border);">
                        <table>
                            <thead>
                                <tr>
                                    <th>Company & Job</th>
                                    <th>Round</th>
                                    <th>Date & Time</th>
                                    <th>Mode</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($in = $ints->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($in['company_name']); ?></strong><br>
                                            <span style="font-size:12px; color:var(--text-muted);"><?php echo e($in['job_title']); ?></span>
                                        </td>
                                        <td><span class="badge" style="background:#ede9fe; color:#6d28d9; font-size:11px;"><?php echo e($in['interview_round']); ?></span></td>
                                        <td style="font-size:13px;"><?php echo date('M d, Y', strtotime($in['interview_date'])); ?> &bull; <?php echo date('h:i A', strtotime($in['interview_time'])); ?></td>
                                        <td><span class="badge badge-applied"><?php echo e($in['mode']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--text-muted);">No interviews logged for this candidate.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
