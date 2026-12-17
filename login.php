<?php
require 'config.php';

// Redirect if already logged in
if (is_student()) {
    header("Location: student_dashboard.php");
    exit;
} elseif (is_company()) {
    header("Location: company_dashboard.php");
    exit;
} elseif (is_admin()) {
    header("Location: admin_dashboard.php");
    exit;
}

$page_title = "Select Portal Login";
include 'header.php';
?>

<div class="container" style="max-width: 900px;">
    <div style="text-align: center; margin: 20px 0 35px;">
        <h1 style="font-size: 32px; font-weight: 800; color: var(--secondary); margin-bottom: 8px;">
            Choose Your Access Portal
        </h1>
        <p style="color: var(--text-muted); font-size: 16px;">
            Select your account type to access tailored features and dashboards
        </p>
    </div>

    <!-- Role Selection Cards Grid -->
    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 25px;">
        
        <!-- Student Card -->
        <div class="card" style="text-align: center; padding: 35px 24px; border-top: 4px solid var(--primary); display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <div class="stat-icon" style="margin: 0 auto 16px; width:64px; height:64px; font-size:26px;">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <h2 style="font-size: 20px; color: var(--secondary); margin-bottom: 8px;">Student Portal</h2>
                <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;">
                    Apply for jobs, upload resume, track real-time applications, and view interview calls.
                </p>
            </div>
            <div>
                <a href="student_login.php" class="btn lg w-100" style="margin-bottom: 12px;">
                    <i class="fa-solid fa-right-to-bracket"></i> Student Login
                </a>
                <div style="font-size: 13px;">
                    New candidate? <a href="student_register.php" style="font-weight:600;">Sign up here</a>
                </div>
            </div>
        </div>

        <!-- Recruiter Card -->
        <div class="card" style="text-align: center; padding: 35px 24px; border-top: 4px solid var(--warning); display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <div class="stat-icon amber" style="margin: 0 auto 16px; width:64px; height:64px; font-size:26px;">
                    <i class="fa-solid fa-building"></i>
                </div>
                <h2 style="font-size: 20px; color: var(--secondary); margin-bottom: 8px;">Recruiter Portal</h2>
                <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;">
                    Publish campus job postings, review student resumes, shortlist, and schedule interviews.
                </p>
            </div>
            <div>
                <a href="company_login.php" class="btn lg dark w-100" style="margin-bottom: 12px;">
                    <i class="fa-solid fa-building-user"></i> Recruiter Login
                </a>
                <div style="font-size: 13px;">
                    New hiring partner? <a href="company_register.php" style="font-weight:600;">Register company</a>
                </div>
            </div>
        </div>

        <!-- Admin Card -->
        <div class="card" style="text-align: center; padding: 35px 24px; border-top: 4px solid #8b5cf6; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <div class="stat-icon purple" style="margin: 0 auto 16px; width:64px; height:64px; font-size:26px;">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2 style="font-size: 20px; color: var(--secondary); margin-bottom: 8px;">Placement Cell</h2>
                <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;">
                    Manage student databases, approve recruiters, monitor drives, and generate reports.
                </p>
            </div>
            <div>
                <a href="admin_login.php" class="btn lg w-100" style="background:#8b5cf6; color:#fff; margin-bottom: 12px;">
                    <i class="fa-solid fa-lock"></i> Admin Login
                </a>
                <div style="font-size: 13px;">
                    TPO / Department Officer Access
                </div>
            </div>
        </div>

    </div>

    <!-- Demo Presentation Credentials Box -->
    <div class="card" style="margin-top: 35px; background: #f8fafc; border: 1px dashed #cbd5e1;">
        <h4 style="font-size: 15px; color: var(--secondary); margin-bottom: 10px; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-circle-info" style="color:var(--primary);"></i> Demo Evaluator & Viva Credentials
        </h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; font-size: 13px;">
            <div style="background:#fff; padding:10px 14px; border-radius:6px; border:1px solid var(--border);">
                <strong>Student Demo:</strong><br>
                Email: <code>rahul@example.com</code><br>
                Password: <code>student123</code>
            </div>
            <div style="background:#fff; padding:10px 14px; border-radius:6px; border:1px solid var(--border);">
                <strong>Company Demo:</strong><br>
                Email: <code>hr@techcorp.com</code><br>
                Password: <code>company123</code>
            </div>
            <div style="background:#fff; padding:10px 14px; border-radius:6px; border:1px solid var(--border);">
                <strong>Admin Demo:</strong><br>
                Username: <code>admin</code><br>
                Password: <code>admin123</code>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>