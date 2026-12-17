<?php
require 'config.php';

$page_title = "About Us - Training & Placement Portal";
include 'header.php';
?>

<div class="container" style="max-width: 950px;">
    <div class="page-header" style="text-align: center; justify-content: center; border:0; margin-bottom: 10px;">
        <div>
            <h1 class="page-title" style="justify-content: center; font-size: 32px;">
                <i class="fa-solid fa-graduation-cap" style="color:var(--primary);"></i> About Placement & Recruitment Portal
            </h1>
            <p class="page-subtitle" style="font-size: 16px;">
                Empowering college graduates and connecting visionary industry employers
            </p>
        </div>
    </div>

    <!-- Mission & Overview Card -->
    <div class="card" style="margin-bottom: 25px; line-height: 1.8;">
        <h2 style="font-size: 20px; color: var(--secondary); margin-bottom: 10px;">
            <i class="fa-solid fa-bullseye" style="color:var(--primary);"></i> Our Mission & Vision
        </h2>
        <p style="font-size: 15px; color: #334155;">
            The <strong>Campus Placement & Recruitment Portal (Version 2.0)</strong> is an enterprise-grade academic management system designed to digitize and automate the entire campus recruitment lifecycle. By eliminating manual paperwork, spreadsheets, and fragmented email trails, the portal provides a single, high-efficiency interface for students, recruiting companies, and institutional Training & Placement Officers (TPOs).
        </p>
    </div>

    <!-- Feature Pillars Grid -->
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="card" style="border-top: 4px solid var(--primary);">
            <div class="stat-icon" style="margin-bottom: 14px;"><i class="fa-solid fa-user-graduate"></i></div>
            <h3 style="font-size: 17px; margin-bottom: 8px;">For Students</h3>
            <ul style="padding-left: 20px; font-size: 13px; color: #475569; line-height: 1.8;">
                <li>Verified profile with resume PDF storage</li>
                <li>Search & apply to jobs with eligibility checks</li>
                <li>Live 4-stage application pipeline tracker</li>
                <li>Real-time interview alerts & schedule</li>
                <li>Printable official Placement Offer Letter</li>
                <li>Job bookmarking and profile completeness meter</li>
            </ul>
        </div>

        <div class="card" style="border-top: 4px solid var(--warning);">
            <div class="stat-icon amber" style="margin-bottom: 14px;"><i class="fa-solid fa-building"></i></div>
            <h3 style="font-size: 17px; margin-bottom: 8px;">For Recruiters</h3>
            <ul style="padding-left: 20px; font-size: 13px; color: #475569; line-height: 1.8;">
                <li>Publish detailed job vacancies with CGPA cutoffs</li>
                <li>Filter applicants by degree, skills, and scores</li>
                <li>Direct one-click candidate resume PDF review</li>
                <li>Interview scheduling with Google Meet/Zoom links</li>
                <li>Candidate status updates with student notifications</li>
                <li>Full control to edit or close job postings</li>
            </ul>
        </div>

        <div class="card" style="border-top: 4px solid #8b5cf6;">
            <div class="stat-icon purple" style="margin-bottom: 14px;"><i class="fa-solid fa-shield-halved"></i></div>
            <h3 style="font-size: 17px; margin-bottom: 8px;">For Placement Cell</h3>
            <ul style="padding-left: 20px; font-size: 13px; color: #475569; line-height: 1.8;">
                <li>Complete student registry and dossier management</li>
                <li>Recruiter verification & approval workflow</li>
                <li>Placement rate conversion metrics & analytics</li>
                <li>Department-wise success breakdown reports</li>
                <li>One-click CSV data export for NAAC & audits</li>
                <li>Emergency password recovery & diagnostics</li>
            </ul>
        </div>
    </div>

    <!-- Contact & Placement Cell Info -->
    <div class="card" style="background:#f8fafc; border:1px solid var(--border);">
        <h3 style="font-size: 18px; color: var(--secondary); margin-bottom: 15px;">
            <i class="fa-solid fa-headset" style="color:var(--primary);"></i> Campus Placement Directorate Contact
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; font-size: 14px; color: #475569;">
            <div>
                <strong><i class="fa-solid fa-location-dot"></i> Office Location:</strong><br>
                Directorate of Training & Placement<br>
                Admin Block, 2nd Floor, Campus Main Building
            </div>
            <div>
                <strong><i class="fa-solid fa-envelope"></i> Email Support:</strong><br>
                placements@college.edu.in<br>
                careers@recruitmentportal.edu
            </div>
            <div>
                <strong><i class="fa-solid fa-phone"></i> Helpline:</strong><br>
                +91 98765 43210 / 080-23456789<br>
                Mon - Fri (9:00 AM - 5:00 PM)
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>