<?php
require 'config.php';
require_admin();

$type = $_GET['type'] ?? 'placed';
$timestamp = date('Y-m-d_His');

if ($type === 'placed') {
    $filename = "placed_students_report_" . $timestamp . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    // Header row
    fputcsv($output, ['Application ID', 'Student Name', 'Email', 'Phone', 'College', 'Course', 'Branch', 'CGPA', 'Hiring Company', 'Job Title', 'Offered Package', 'Selected Date']);

    $query = "
        SELECT a.application_id, s.full_name, s.email, s.phone, s.college, s.course, s.branch, s.cgpa,
               c.company_name, j.job_title, j.package, a.updated_at
        FROM applications a
        JOIN students s ON a.student_id = s.student_id
        JOIN jobs j ON a.job_id = j.job_id
        JOIN companies c ON j.company_id = c.company_id
        WHERE a.status = 'selected'
        ORDER BY a.updated_at DESC
    ";
    $res = $conn->query($query);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['application_id'],
            $row['full_name'],
            $row['email'],
            $row['phone'],
            $row['college'],
            $row['course'],
            $row['branch'],
            $row['cgpa'],
            $row['company_name'],
            $row['job_title'],
            $row['package'],
            $row['updated_at']
        ]);
    }
    fclose($output);
    exit;

} elseif ($type === 'students') {
    $filename = "all_students_registry_" . $timestamp . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Student ID', 'Full Name', 'Email', 'Phone', 'College', 'Course', 'Branch', 'Graduation Year', 'CGPA', 'Skills', 'Account Status', 'Registered Date']);

    $res = $conn->query("SELECT * FROM students ORDER BY student_id DESC");
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['student_id'],
            $row['full_name'],
            $row['email'],
            $row['phone'],
            $row['college'],
            $row['course'],
            $row['branch'],
            $row['graduation_year'],
            $row['cgpa'],
            $row['skills'],
            $row['status'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;

} elseif ($type === 'companies') {
    $filename = "companies_directory_" . $timestamp . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Company ID', 'Company Name', 'Email', 'Contact Person', 'Phone', 'Website', 'Address', 'Status', 'Registered Date']);

    $res = $conn->query("SELECT * FROM companies ORDER BY company_id DESC");
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['company_id'],
            $row['company_name'],
            $row['email'],
            $row['contact_person'],
            $row['phone'],
            $row['website'],
            $row['address'],
            $row['status'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;

} else {
    header("Location: admin_reports.php");
    exit;
}
