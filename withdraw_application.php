<?php
require 'config.php';
require_student();

$sid = (int)$_SESSION['student_id'];
$aid = (int)($_GET['id'] ?? 0);

if ($aid > 0) {
    // Check if application belongs to this student and is still 'applied'
    $stmt = $conn->prepare("SELECT a.*, j.job_title FROM applications a JOIN jobs j ON a.job_id = j.job_id WHERE a.application_id = ? AND a.student_id = ?");
    $stmt->bind_param("ii", $aid, $sid);
    $stmt->execute();
    $app = $stmt->get_result()->fetch_assoc();

    if ($app) {
        if ($app['status'] === 'applied') {
            $del = $conn->prepare("DELETE FROM applications WHERE application_id = ?");
            $del->bind_param("i", $aid);
            $del->execute();
            set_flash('info', 'Your application for ' . $app['job_title'] . ' has been withdrawn.');
        } else {
            set_flash('error', 'Cannot withdraw application once it has progressed to ' . $app['status'] . ' status.');
        }
    } else {
        set_flash('error', 'Application record not found.');
    }
}

header("Location: my_applications.php");
exit;
