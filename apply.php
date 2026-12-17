<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$jid = (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
$cover_letter = trim($_POST['cover_letter'] ?? '');

if ($jid <= 0) {
    header("Location: jobs.php");
    exit;
}

// Check job status and eligibility
$job_stmt = $conn->prepare("SELECT j.*, c.company_name FROM jobs j JOIN companies c ON j.company_id = c.company_id WHERE j.job_id = ?");
$job_stmt->bind_param("i", $jid);
$job_stmt->execute();
$job = $job_stmt->get_result()->fetch_assoc();

if (!$job || $job['status'] !== 'open') {
    set_flash('error', 'This job opening is no longer accepting applications.');
    header("Location: jobs.php");
    exit;
}

if (!empty($job['last_date']) && $job['last_date'] < date('Y-m-d')) {
    set_flash('error', 'The deadline for this job posting has already passed.');
    header("Location: jobs.php");
    exit;
}

// Check student CGPA
$student_res = $conn->query("SELECT cgpa, resume FROM students WHERE student_id = $sid")->fetch_assoc();
$cgpa = (float)($student_res['cgpa'] ?? 0);
if (!empty($job['min_cgpa']) && $job['min_cgpa'] > 0 && $cgpa < (float)$job['min_cgpa']) {
    set_flash('error', 'Your CGPA (' . $cgpa . ') does not meet the minimum requirement of ' . $job['min_cgpa'] . ' for this role.');
    header("Location: job_details.php?id=" . $jid);
    exit;
}

// Check if already applied
$check = $conn->prepare("SELECT application_id FROM applications WHERE job_id = ? AND student_id = ?");
$check->bind_param("ii", $jid, $sid);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    set_flash('info', 'You have already submitted an application for this position.');
    header("Location: my_applications.php");
    exit;
}

// Insert application
$stmt = $conn->prepare("INSERT INTO applications (job_id, student_id, cover_letter) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $jid, $sid, $cover_letter);

if ($stmt->execute()) {
    // Notify student
    $notif_title = "Application Submitted: " . $job['job_title'];
    $notif_msg = "Your job application for " . $job['job_title'] . " at " . $job['company_name'] . " was submitted successfully.";
    $notif_stmt = $conn->prepare("INSERT INTO notifications (student_id, title, message) VALUES (?, ?, ?)");
    $notif_stmt->bind_param("iss", $sid, $notif_title, $notif_msg);
    $notif_stmt->execute();

    set_flash('success', 'Application submitted successfully for ' . $job['job_title'] . '!');
    header("Location: my_applications.php");
} else {
    set_flash('error', 'Failed to submit application. Please try again.');
    header("Location: job_details.php?id=" . $jid);
}
exit;