<?php
/**
 * Wuludebrihan Sunday School Management System
 * System Documentation & User Manual (Print / Save as PDF)
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user = Auth::requireLogin();
$db   = Database::getInstance()->getConnection();

$settings = [];
try {
    $stmt = $db->query("SELECT * FROM system_settings LIMIT 1");
    $settings = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
} catch (\Exception $e) {}

$orgNameAm = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$logoUrl   = '';
if (!empty($settings['logo_filename']) && file_exists(PUBLIC_DIR . '/uploads/branding/' . $settings['logo_filename'])) {
    $logoUrl = 'uploads/branding/' . htmlspecialchars($settings['logo_filename']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($orgNameEn); ?> — System Documentation &amp; User Manual</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        :root {
            --wb-primary: #E6C98E;
            --wb-secondary: #8B4513;
            --wb-accent: #5D4037;
            --wb-bg: #F9F7F2;
        }
        body {
            font-family: 'Inter', 'Noto Sans Ethiopic', sans-serif;
            background: var(--wb-bg);
            color: #1e293b;
            line-height: 1.6;
        }
        .doc-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #ffffff;
            border-bottom: 2px solid var(--wb-primary);
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .doc-container {
            max-width: 960px;
            margin: 28px auto;
            background: #ffffff;
            padding: 40px 48px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(93, 64, 55, 0.08);
            border: 1px solid #e5dec9;
        }
        .cover-header {
            text-align: center;
            padding-bottom: 24px;
            margin-bottom: 28px;
            border-bottom: 2px solid var(--wb-secondary);
        }
        .cover-logo {
            width: 78px;
            height: 78px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid var(--wb-secondary);
            margin-bottom: 12px;
        }
        .section-heading {
            color: var(--wb-secondary);
            border-left: 4px solid var(--wb-secondary);
            background: #fdf8ee;
            padding: 8px 14px;
            font-weight: 700;
            margin-top: 28px;
            margin-bottom: 14px;
            border-radius: 0 6px 6px 0;
        }
        .module-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 16px;
            background: #ffffff;
            page-break-inside: avoid;
        }
        .module-card h5 {
            color: var(--wb-accent);
            font-weight: 700;
            margin-bottom: 8px;
        }
        .badge-url {
            background: #f1f5f9;
            color: #475569;
            font-family: monospace;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 14mm;
            }
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .doc-container {
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                max-width: 100% !important;
            }
            .section-heading {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

<div class="doc-toolbar no-print">
    <div class="d-flex align-items-center gap-2">
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
        <span class="fw-bold text-dark ms-2"><?php echo htmlspecialchars($orgNameEn); ?> — System Documentation</span>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm fw-bold text-white" style="background: var(--wb-secondary);" onclick="downloadManualPdf(this)">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Download PDF File
        </button>
        <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Print
        </button>
    </div>
</div>

<div class="doc-container" id="docContent">
    <div class="cover-header">
        <?php if ($logoUrl): ?>
            <img src="<?php echo $logoUrl; ?>" alt="Logo" class="cover-logo">
        <?php else: ?>
            <div class="cover-logo d-inline-flex align-items-center justify-content-center fs-2" style="color: var(--wb-secondary);">✝</div>
        <?php endif; ?>
        <h2 class="fw-bold mb-1" style="color: var(--wb-accent);"><?php echo htmlspecialchars($orgNameAm); ?></h2>
        <h4 class="fw-semibold mb-2" style="color: var(--wb-secondary);"><?php echo htmlspecialchars($orgNameEn); ?></h4>
        <div class="fs-5 fw-bold text-dark">System Documentation &amp; Administrator User Manual</div>
        <div class="small text-muted mt-2">Generated on <?php echo date('Y-m-d'); ?> &bull; Bilingual (Amharic / English) &bull; Dual Calendar (E.C. / G.C.)</div>
    </div>

    <h5 class="section-heading">1. System Overview &amp; Architecture</h5>
    <p>
        The <strong><?php echo htmlspecialchars($orgNameEn); ?> Management System</strong> is a PHP &amp; MySQL web application designed for Sunday School member administration, attendance tracking across church programs, leave management, approvals, and filtered reporting. It features full bilingual support (Amharic and English) and synchronized Ethiopian (E.C.) and Gregorian (G.C.) calendars.
    </p>
    <ul>
        <li><strong>Roles &amp; Access Control:</strong> Supports <strong>Administrator (ADMIN)</strong> with full access and <strong>HR Officer (HR_OFFICER)</strong> with granular permission gates (<code>members.view</code>, <code>members.create</code>, <code>reports.export</code>, <code>leaves.view</code>, <code>leaves.approve</code>).</li>
        <li><strong>Navigation Shell:</strong> Responsive sidebar and sticky topbar displaying the live Ethiopian &amp; Gregorian date, language switcher, and pending approval notifications.</li>
    </ul>

    <h5 class="section-heading">2. Modules &amp; Features Guide</h5>

    <div class="module-card">
        <h5><i class="bi bi-speedometer2 me-1"></i> Dashboard <span class="badge-url">public/dashboard.php</span></h5>
        <p class="mb-1">Central overview displaying real-time KPIs for total members, active/inactive status, attendance summaries, recent activity, and quick-action navigation.</p>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-people-fill me-1"></i> Member Directory &amp; Records <span class="badge-url">public/members-list.php</span></h5>
        <ul class="mb-0">
            <li>Lists all registered members with live search, filtering, and status KPIs (Total, Active, Inactive, Incomplete Profiles, Deceased, Archived).</li>
            <li><strong>Incomplete Profile Highlighting:</strong> Automatically flags members missing essential details with one-click filtering.</li>
            <li><strong>Duplicate Detection &amp; Cleanup:</strong> Scans for duplicate registrations and allows Administrators to merge/clean duplicates.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-person-plus-fill me-1"></i> Register Member <span class="badge-url">public/register-member.php</span></h5>
        <ul class="mb-0">
            <li>Structured registration form covering Personal &amp; Christian Identity (Fayda ID, Full Name, Christian Name, Gender, DOB E.C., Marital Status), Address (City, Sub-city, Woreda, House No), Education &amp; Profession, Clergy Rank &amp; Confessor, Service Department &amp; Class, and Emergency Contact.</li>
            <li>Supports Excel bulk import and dynamic fields configured via Form Builder.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-person-badge-fill me-1"></i> Member Profile <span class="badge-url">public/member-profile.php</span></h5>
        <ul class="mb-0">
            <li>Displays a member's complete dossier, profile photo, service history, and attendance/leave metrics.</li>
            <li>Sensitive field edits (e.g., Full Name, Fayda ID) submitted by HR Officers enter an approval queue for Administrator review.</li>
            <li>Includes a clean 2-page Official Print &amp; PDF Dossier layout.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-calendar-check-fill me-1"></i> Attendance &amp; Records Center <span class="badge-url">public/attendance.php</span></h5>
        <ul class="mb-0">
            <li><strong>Attendance Marking:</strong> Select Ethiopian/Gregorian date, Program Type (<code>ፀሎት</code>, <code>ትምህርት</code>, <code>ፅዋ</code>, <code>መዝሙር</code>, <code>ልዩ ጉባኤ</code>), and Class Level. Automatically cross-references active approved leaves and pre-selects <strong>Leave</strong> with an <em>On Approved Leave</em> badge.</li>
            <li><strong>Dashboard &amp; Summary:</strong> Program-by-program participation metrics and attendance distribution.</li>
            <li><strong>Member History:</strong> Individual member attendance breakdown by program and date range, with direct Print/PDF and Excel export.</li>
            <li><strong>Engagement Report:</strong> Filters members by category (All, Grades 1–12, Graduated, Other), individual class (Grade 1 through Grade 12, No Class), and performance tier (High ≥75%, Medium 50–74%, Low &lt;50%).</li>
            <li><strong>Date Range Search &amp; Consecutive Absences (10+):</strong> Search raw records by date interval and monitor members with 10+ consecutive absences.</li>
            <li><strong>Program Report:</strong> Filter by Program Type, Class Level, and Date Interval to view total sessions held (<strong>Program Held</strong>), unique members attended, and deduplicated per-member attendance <strong>Repetition</strong>, with Excel and Print/PDF export.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-calendar2-minus-fill me-1"></i> Leave Requests <span class="badge-url">public/leaves.php</span></h5>
        <ul class="mb-0">
            <li>Submit and manage member leave requests with multi-program selection, leave types (Medical, Personal, etc.), and Dual E.C./G.C. dates.</li>
            <li>Active approved leaves automatically synchronize with the Attendance Marking sheet.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-file-earmark-bar-graph-fill me-1"></i> Reports &amp; Filtered Export Center <span class="badge-url">public/reports.php</span></h5>
        <ul class="mb-0">
            <li>5 report modes: <strong>Full Member Master Report</strong>, <strong>Service Department Summary</strong>, <strong>Physical ID Card Issuance</strong>, <strong>Emergency &amp; Confessor Contacts</strong>, and <strong>Leave Requests Report</strong>.</li>
            <li>Comprehensive filtering by Search, Department, Grade, Gender, Status, ID Card Status, Clergy Rank, Confessor, Sub-city, Education, Profession, Position, and Fayda ID.</li>
            <li>Toggleable Extra Columns (Fayda ID, Address, Education &amp; Profession, Clergy &amp; Confessor, Emergency Contact, Marital Status, Email &amp; House No, Service Role, DOB, Department, Class, Position, Status).</li>
            <li>Exports to <strong>Excel (.xlsx)</strong>, <strong>CSV</strong>, and A4 landscape <strong>Print / Save PDF</strong> featuring the organization logo.</li>
        </ul>
    </div>

    <div class="module-card">
        <h5><i class="bi bi-sliders me-1"></i> Form Builder, Approvals, HR Staff &amp; Settings</h5>
        <ul class="mb-0">
            <li><strong>Form Builder</strong> (<span class="badge-url">public/form-fields.php</span>): Customize registration fields and dropdown options.</li>
            <li><strong>Approvals Center</strong> (<span class="badge-url">public/approvals.php</span>): Approve or reject pending leave requests and sensitive profile edits.</li>
            <li><strong>HR &amp; Admin</strong> (<span class="badge-url">public/hr-staff.php</span>): Manage HR Officer accounts and permissions.</li>
            <li><strong>System Settings</strong> (<span class="badge-url">public/settings.php</span>): Configure organization Amharic/English names, theme accent, and branding logo used across the sidebar and printed PDFs.</li>
        </ul>
    </div>
</div>

<script>
async function downloadManualPdf(btn) {
    const el = document.getElementById('docContent');
    if (typeof window.html2pdf === 'function') {
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Generating PDF...';
        try {
            await html2pdf().set({
                margin: [10, 10, 10, 10],
                filename: 'Wuludebrihan_System_Manual.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
            }).from(el).save();
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    } else {
        window.print();
    }
}
</script>
</body>
</html>
