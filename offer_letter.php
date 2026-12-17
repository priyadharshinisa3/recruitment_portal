<?php
require 'config.php';

// Accessible by student themselves or admin
$aid = (int)($_GET['id'] ?? 0);
if ($aid <= 0) {
    header("Location: index.php");
    exit;
}

$query = "
    SELECT a.*, s.full_name, s.email AS student_email, s.phone, s.college, s.course, s.branch, s.cgpa,
           j.job_title, j.package, j.location,
           c.company_name, c.email AS company_email, c.contact_person, c.website, c.address AS company_address
    FROM applications a
    JOIN students s ON a.student_id = s.student_id
    JOIN jobs j ON a.job_id = j.job_id
    JOIN companies c ON j.company_id = c.company_id
    WHERE a.application_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aid);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();

if (!$record) {
    die("Record not found.");
}

// Security: Verify user has permission (must be the student or an admin)
if (!is_admin() && (!is_student() || $_SESSION['student_id'] != $record['student_id'])) {
    die("Unauthorized access to offer letter.");
}

if ($record['status'] !== 'selected') {
    die("Offer letter is only generated for candidates with 'selected' status.");
}

$ref_no = "CPOD/" . date('Y', strtotime($record['applied_on'])) . "/" . str_pad($record['application_id'], 5, '0', STR_PAD_LEFT);
$date_issued = date('F d, Y', strtotime($record['updated_at'] ?? $record['applied_on']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Placement Offer Letter - <?php echo e($record['full_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 30px 15px;
        }
        .offer-wrapper {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 50px 60px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            position: relative;
        }
        .letterhead {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px double #0f172a;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .inst-title {
            font-size: 24px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .inst-sub {
            font-size: 13px;
            color: #64748b;
            font-family: Arial, sans-serif;
        }
        .offer-badge {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            font-family: Arial, sans-serif;
            font-weight: bold;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 20px;
            text-transform: uppercase;
        }
        .meta-table {
            width: 100%;
            margin: 20px 0;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }
        .meta-table td {
            padding: 6px 0;
            vertical-align: top;
        }
        .letter-body {
            line-height: 1.8;
            font-size: 16px;
            margin: 25px 0;
            text-align: justify;
        }
        .highlights-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 16px 22px;
            border-radius: 6px;
            margin: 20px 0;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
            padding-top: 20px;
            font-family: Arial, sans-serif;
        }
        .sign-block {
            text-align: center;
            width: 200px;
        }
        .sign-line {
            border-top: 1px solid #475569;
            margin-top: 40px;
            padding-top: 5px;
            font-size: 13px;
            font-weight: bold;
        }
        .btn-bar {
            max-width: 800px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: Arial, sans-serif;
        }
        .btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        .btn:hover { background: #1d4ed8; }
        .btn.secondary { background: #e2e8f0; color: #1e293b; }
        .btn.secondary:hover { background: #cbd5e1; }

        @media print {
            body { background: #fff; padding: 0; }
            .btn-bar { display: none !important; }
            .offer-wrapper { box-shadow: none; border: none; padding: 20px 0; }
        }
    </style>
</head>
<body>

<div class="btn-bar">
    <a href="<?php echo is_admin() ? 'admin_reports.php' : 'my_applications.php'; ?>" class="btn secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Portal
    </a>
    <button onclick="window.print()" class="btn">
        <i class="fa-solid fa-print"></i> Print / Save as PDF
    </button>
</div>

<div class="offer-wrapper">
    <div class="letterhead">
        <div>
            <div class="inst-title"><i class="fa-solid fa-graduation-cap"></i> <?php echo e($record['college'] ?: 'Campus Training & Placement Cell'); ?></div>
            <div class="inst-sub">Central Placement & Career Advancement Directorate &bull; Official Letter of Selection</div>
        </div>
        <div>
            <span class="offer-badge"><i class="fa-solid fa-circle-check"></i> Selected & Placed</span>
        </div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;"><strong>Ref No:</strong> <?php echo e($ref_no); ?></td>
            <td style="text-align: right;"><strong>Date:</strong> <?php echo e($date_issued); ?></td>
        </tr>
        <tr>
            <td>
                <strong>To:</strong><br>
                <span style="font-size: 16px; font-weight: bold;"><?php echo e($record['full_name']); ?></span><br>
                Course: <?php echo e($record['course']); ?> (<?php echo e($record['branch']); ?>)<br>
                College: <?php echo e($record['college']); ?><br>
                Email: <?php echo e($record['student_email']); ?> | Phone: <?php echo e($record['phone']); ?>
            </td>
            <td style="text-align: right;">
                <strong>Hiring Organization:</strong><br>
                <span style="font-size: 16px; font-weight: bold; color: #1e40af;"><?php echo e($record['company_name']); ?></span><br>
                <?php if (!empty($record['company_address'])): ?>
                    <?php echo e($record['company_address']); ?><br>
                <?php endif; ?>
                Email: <?php echo e($record['company_email']); ?>
            </td>
        </tr>
    </table>

    <div class="letter-body">
        <p>Dear <strong><?php echo e($record['full_name']); ?></strong>,</p>

        <p>
            On behalf of <strong><?php echo e($record['company_name']); ?></strong> and the Campus Training & Placement Directorate, we are pleased to inform you that following your outstanding performance in the campus recruitment evaluations, you have been selected for the position of <strong><?php echo e($record['job_title']); ?></strong>.
        </p>

        <div class="highlights-card">
            <h4 style="margin: 0 0 10px; color: #0f172a; text-transform: uppercase; font-size: 13px;">Placement Offer Summary</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                <div><strong>Designation:</strong> <?php echo e($record['job_title']); ?></div>
                <div><strong>Offered CTC / Package:</strong> <span style="color:#059669; font-weight:bold;"><?php echo e($record['package']); ?></span></div>
                <div><strong>Work Location:</strong> <?php echo e($record['location'] ?: 'Company Headquarters / Allocated Branch'); ?></div>
                <div><strong>Status:</strong> Final Selection Confirmed</div>
            </div>
            <?php if (!empty($record['remarks'])): ?>
                <div style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed #cbd5e1; font-size: 13px; color: #475569;">
                    <strong>Recruiter Remarks:</strong> <?php echo e($record['remarks']); ?>
                </div>
            <?php endif; ?>
        </div>

        <p>
            You are advised to report to the corporate onboarding orientation as per the communication sent by the company HR representative. Please ensure all original academic certificates and ID verifications are kept ready for final verification.
        </p>

        <p>
            We congratulate you on this milestone achievement and wish you immense success in your professional career.
        </p>
    </div>

    <div class="signatures">
        <div class="sign-block">
            <div style="font-style: italic; color: #64748b; font-size: 13px;">(Digitally Verified)</div>
            <div class="sign-line">
                Training & Placement Officer<br>
                <span style="font-size: 11px; color:#64748b;">Directorate of Placement</span>
            </div>
        </div>

        <div class="sign-block">
            <div style="font-style: italic; color: #64748b; font-size: 13px;"><?php echo e($record['contact_person'] ?: 'Authorized Signatory'); ?></div>
            <div class="sign-line">
                Talent Acquisition Lead<br>
                <span style="font-size: 11px; color:#64748b;"><?php echo e($record['company_name']); ?></span>
            </div>
        </div>
    </div>
</div>

</body>
</html>
