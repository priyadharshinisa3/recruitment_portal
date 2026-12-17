========================================================================
 PLACEMENT & RECRUITMENT PORTAL - VERSION 2.0 (ENHANCED EDITION)
========================================================================

A full-stack, enterprise-grade academic placement management system built
with PHP & MySQL, modern responsive CSS3, and FontAwesome 6 icons.

------------------------------------------------------------------------
QUICK SETUP & RUNNING INSTRUCTIONS (XAMPP)
------------------------------------------------------------------------

1. Place this project folder in your XAMPP htdocs directory:
   C:\xampp\htdocs\recruitment_portal

2. Open the XAMPP Control Panel and start both:
   - Apache (green)
   - MySQL (green)

3. Import the upgraded Database:
   - Open your browser: http://localhost/phpmyadmin/
   - Click "Import" tab (or create database `recruitment_portal` first)
   - Select the file: C:\xampp\htdocs\recruitment_portal\db.sql
   - Click "Go" / "Import"
   (Note: config.php also includes auto-migration to seamlessly update
    existing databases without manual table alterations!)

4. Open the website:
   http://localhost/recruitment_portal/

------------------------------------------------------------------------
DEMO ACCOUNTS & VIVA CREDENTIALS
------------------------------------------------------------------------

1. STUDENT PORTAL
   Email:    rahul@example.com
   Password: student123

2. RECRUITER / COMPANY PORTAL
   Email:    hr@techcorp.com
   Password: company123

3. PLACEMENT CELL ADMIN PORTAL
   Username: admin
   Password: admin123
  

------------------------------------------------------------------------
COMPLETE FEATURE BREAKDOWN
------------------------------------------------------------------------

🎓 STUDENT FEATURES:
- Modern registration with course, branch, CGPA, and resume upload.
- Student profile completeness meter (percentage progress bar).
- PDF Resume management (view current, replace with 5MB validation).
- Live job search with multi-filter (keyword, type, location).
- Automated eligibility check: flags jobs requiring higher CGPA.
- Job details page with requirements, cover note option, and company card.
- Save/Bookmark jobs for later application (saved_jobs.php).
- Visual 4-stage application tracker (Applied -> Shortlisted -> Interview -> Selected).
- Application withdrawal feature (for pending applications).
- Printable Official Placement Offer Letter with digital seal & verification!
- Interview schedule calendar with countdown and mode (online/offline).
- Real-time notification inbox with "mark as read" and clear all.
- Change password & account security.

🏢 RECRUITER / COMPANY FEATURES:
- Recruiter registration & approval status workflow.
- Modern company dashboard with applicant pipeline stats.
- Post job drives with package, location, CGPA cutoff, and deadlines.
- Full Job Editor (edit_job.php): update listings and toggle open/closed.
- Advanced Applicant Screening: filter candidates by job, status, or CGPA.
- Direct candidate resume PDF review.
- Candidate stage updater (Applied, Shortlisted, Selected, Rejected).
- Integrated Interview Scheduler: set round name, date, time, mode, and Google Meet/Zoom link with automatic student notifications.
- Company profile & password settings.

🔐 PLACEMENT CELL (ADMIN) FEATURES:
- Executive dashboard with live placement conversion rate (%) metric.
- Department/Branch-wise placement statistics breakdown.
- Recruiter approval management: approve pending companies or block access.
- Student registry: view student academic dossiers, resume PDFs, and applications.
- Job drive oversight: monitor all postings across companies, reopen or close.
- Comprehensive Placement Reports dashboard with honor roll.
- One-Click CSV Data Exporters:
  * Export Placed Students Report (export_csv.php?type=placed)
  * Export All Registered Students (export_csv.php?type=students)
  * Export Companies Directory (export_csv.php?type=companies)
- Printable summaries with clean print stylesheet.
- Admin password security & system diagnostic health check (reset_admin.php).

🎨 UI/UX & ARCHITECTURE HIGHLIGHTS:
- Clean, responsive modern CSS design system.
- Font Awesome 6 icons throughout.
- Flash notifications for immediate user feedback.
- SQL Injection protection with prepared statements.
- Session-based role access control and auth guards.
========================================================================
