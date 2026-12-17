<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$jid = (int)($_GET['id'] ?? 0);
$redirect = $_GET['redirect'] ?? 'jobs.php';

if ($jid > 0) {
    // Check if already bookmarked
    $check = $conn->prepare("SELECT bookmark_id FROM saved_jobs WHERE student_id = ? AND job_id = ?");
    $check->bind_param("ii", $sid, $jid);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        // Remove bookmark
        $del = $conn->prepare("DELETE FROM saved_jobs WHERE student_id = ? AND job_id = ?");
        $del->bind_param("ii", $sid, $jid);
        $del->execute();
        set_flash('info', 'Job removed from your saved list.');
    } else {
        // Add bookmark
        $ins = $conn->prepare("INSERT INTO saved_jobs (student_id, job_id) VALUES (?, ?)");
        $ins->bind_param("ii", $sid, $jid);
        $ins->execute();
        set_flash('success', 'Job bookmarked successfully!');
    }
}

header("Location: " . $redirect);
exit;
