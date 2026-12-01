<?php
/**
 * Wuludebrihan Sunday School Management System
 * Complete System Manual & Actors Guide — Printable & 1-Click PDF Export
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;
use App\Services\AuthService;

$user = Auth::requireLogin();
Auth::rejectVisitor();

$db      = Database::getInstance()->getConnection();
$isAdmin = (($user['user_role'] ?? '') === 'ADMIN');
$lang    = $_SESSION['language'] ?? 'am';
$isEn    = ($lang === 'en');

$settings = [];
try {
    $settings = $db->query('SELECT * FROM system_settings LIMIT 1')->fetch() ?: [];
} catch (\Exception $e) {}

$orgNameAm  = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn  = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$parishName = $settings['parish_name'] ?? 'የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተ ክርስቲያን';
$idPrefix   = $settings['id_prefix'] ?? 'WB-';
$ecToday    = AuthService::getEthiopianDateStatic();
$gcToday    = date('Y-m-d');

$sysLogoUrl = '';
if (!empty($settings['logo_filename']) && file_exists(PUBLIC_DIR . '/uploads/branding/' . $settings['logo_filename'])) {
    $sysLogoUrl = 'uploads/branding/' . $settings['logo_filename'];
}

$pageVars = [
    'title'      => $isEn ? 'System Manual & Actors Guide' : 'የሲስተም መመሪያ እና የተጠቃሚዎች መጽሐፍ (System Manual)',
    'activePage' => 'manual',
];
include APP_DIR . '/views/layout.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
.manual-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}
.manual-sheet {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    padding: 36px 40px;
    box-shadow: 0 4px 18px rgba(93, 64, 55, 0.06);
    max-width: 1050px;
    margin: 0 auto 30px auto;
    color: #1e293b;
    line-height: 1.65;
}
.manual-cover {
    text-align: center;
    border-bottom: 3px double #8B4513;
    padding-bottom: 22px;
    margin-bottom: 26px;
}
.manual-cover-logo {
    width: 78px;
    height: 78px;
    border-radius: 50%;
    border: 2.5px solid #8B4513;
    background: #f4e7c8;
    color: #8B4513;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: 700;
    overflow: hidden;
    margin-bottom: 10px;
}
.manual-cover-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.manual-meta-strip {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    background: #fdf9f0;
    border: 1px solid #E6C98E;
    border-left: 4px solid #8B4513;
    border-radius: 8px;
    padding: 10px 16px;
    font-size: 12.5px;
    margin-bottom: 24px;
}
.manual-sec-title {
    background: linear-gradient(90deg, #f4e7c8 0%, #fdfbf7 100%);
    border-left: 5px solid #8B4513;
    color: #5D4037;
    padding: 9px 14px;
    border-radius: 0 8px 8px 0;
    font-size: 16.5px;
    font-weight: 700;
    margin: 26px 0 14px 0;
    page-break-after: avoid;
}
.manual-sub-title {
    color: #8B4513;
    font-size: 14.5px;
    font-weight: 700;
    margin: 18px 0 8px 0;
    border-bottom: 1px solid #ede4d2;
    padding-bottom: 4px;
    page-break-after: avoid;
}
.actor-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}
@media (max-width: 900px) {
    .actor-grid { grid-template-columns: 1fr; }
    .manual-sheet { padding: 20px 18px; }
}
.actor-card {
    border: 1px solid #e2d8c5;
    border-top: 4px solid #8B4513;
    border-radius: 10px;
    padding: 14px 16px;
    background: #fcfaf6;
    page-break-inside: avoid;
}
.actor-card.hr { border-top-color: #1565c0; }
.actor-card.visitor { border-top-color: #0f766e; }
.actor-card h5 {
    font-size: 14.5px;
    font-weight: 700;
    margin-bottom: 6px;
}
.actor-card ul {
    padding-left: 18px;
    margin: 8px 0 0 0;
    font-size: 12.5px;
}
.manual-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    margin: 10px 0 18px 0;
    page-break-inside: auto;
}
.manual-table tr { page-break-inside: avoid; }
.manual-table th {
    background: #f6efe0;
    color: #5D4037;
    border: 1px solid #d9cfb8;
    padding: 8px 10px;
    font-weight: 700;
    text-align: left;
}
.manual-table td {
    border: 1px solid #e5dec9;
    padding: 7px 10px;
    vertical-align: top;
}
.manual-callout {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #475569;
    border-radius: 8px;
    padding: 11px 14px;
    font-size: 12.5px;
    margin: 12px 0;
    page-break-inside: avoid;
}
.page-break-print {
    page-break-before: always;
    break-before: page;
}
.badge-role {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.badge-admin { background: #fef3c7; color: #92400e; }
.badge-hr { background: #dbeafe; color: #1e40af; }
.badge-visitor { background: #d1fae5; color: #065f46; }

/* Dark mode */
html[data-theme="dark"] .manual-sheet {
    background: #1b1e24;
    border-color: #2e333d;
    color: #e6e8ec;
}
html[data-theme="dark"] .actor-card,
html[data-theme="dark"] .manual-callout,
html[data-theme="dark"] .manual-meta-strip {
    background: #22262e;
    border-color: #343a46;
    color: #e6e8ec;
}
html[data-theme="dark"] .manual-sec-title {
    background: #2a241b;
    color: #e6c98e;
}
html[data-theme="dark"] .manual-table th {
    background: #252932;
    color: #e6c98e;
    border-color: #343a46;
}
html[data-theme="dark"] .manual-table td {
    border-color: #2e333d;
}

@media print {
    @page { size: A4 portrait; margin: 12mm 13mm; }
    .no-print, .manual-toolbar, #sidebar, .topbar-wb, .wb-app-footer { display: none !important; }
    .main-wrapper, .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .manual-sheet {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        background: #ffffff !important;
        color: #111111 !important;
    }
    .manual-sec-title, .manual-table th, .actor-card, .manual-meta-strip {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

<div class="manual-toolbar no-print">
    <div>
        <h2 class="fw-bold mb-1" style="color: var(--wb-accent); font-size: 22px;">
            <i class="bi bi-book-half me-2 text-secondary"></i>
            <?php echo $isEn ? 'Complete System Manual & Actors Guide' : 'የሲስተሙ ሙሉ መመሪያ (System Manual PDF)'; ?>
        </h2>
        <p class="text-muted small mb-0">
            <?php echo $isEn
                ? 'Full documentation of all actors (Admin, HR Officer, Visitor), modules, workflows, permissions, and security rules.'
                : 'የሁሉም ተጠቃሚዎች (Admin, HR Officer, Visitor)፣ የሲስተም ገጾች፣ ፈቃዶች እና የአጠቃቀም መመሪያ ሙሉ ሰነድ'; ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn-wb-primary" id="btnDownloadManualPdf" onclick="downloadManualPdf()">
            <i class="bi bi-file-earmark-pdf-fill"></i>
            <span><?php echo $isEn ? 'Download PDF' : 'PDF አውርድ (Download PDF)'; ?></span>
        </button>
        <button type="button" class="btn-wb-gold" onclick="window.print()">
            <i class="bi bi-printer-fill"></i>
            <span><?php echo $isEn ? 'Print / Save PDF' : 'አትም / Print PDF'; ?></span>
        </button>
    </div>
</div>

<div class="manual-sheet" id="systemManualDocument">
    <!-- COVER / HEADER -->
    <div class="manual-cover">
        <div class="manual-cover-logo">
            <?php if ($sysLogoUrl): ?>
                <img src="<?php echo htmlspecialchars($sysLogoUrl); ?>" alt="Logo">
            <?php else: ?>
                ✝
            <?php endif; ?>
        </div>
        <h2 style="font-size:21px; font-weight:700; color:#5D4037; margin:4px 0;"><?php echo htmlspecialchars($orgNameAm); ?></h2>
        <h4 style="font-size:15px; font-weight:600; color:#8B4513; margin:2px 0 8px 0;"><?php echo htmlspecialchars($orgNameEn); ?> — <?php echo htmlspecialchars($parishName); ?></h4>
        <div style="font-size:18px; font-weight:700; color:#1e293b; margin-top:6px;">
            Official System User Manual, Actors &amp; Operations Guide
        </div>
        <div style="font-size:13px; color:#64748b;">
            የሲስተም አጠቃቀም መመሪያ፣ የተጠቃሚዎች ሚና (Admin, HR Officer, Visitor) እና የአሰራር ሂደት
        </div>
    </div>

    <div class="manual-meta-strip">
        <div><strong>System:</strong> Wuludebrihan Sunday School Management System (PHP 8.2+ / MySQL / Bootstrap 5)</div>
        <div><strong>Generated Date:</strong> 🇪🇹 <?php echo htmlspecialchars($ecToday); ?> | 🌐 <?php echo htmlspecialchars($gcToday); ?></div>
        <div><strong>ID Prefix:</strong> <?php echo htmlspecialchars($idPrefix); ?> • <strong>Languages:</strong> አማርኛ &amp; English</div>
    </div>

    <!-- SECTION 1: SYSTEM OVERVIEW -->
    <div class="manual-sec-title">1. System Overview &amp; Core Capabilities (የሲስተሙ አጠቃላይ ገጽታ)</div>
    <p style="font-size:13px;">
        The <strong>Wuludebrihan Sunday School Management System</strong> is a bilingual (<strong>Amharic / English</strong>) web platform built for managing Sunday School members, service departments, class progressions, Ethiopian Calendar (E.C.) attendance tracking, leave requests, deceased member memorials, printable ID cards &amp; official dossiers, dynamic form fields, role-based access control (RBAC), and immutable audit logging.
    </p>
    <table class="manual-table">
        <thead>
            <tr>
                <th>Feature Area</th>
                <th>Key Capabilities</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Bilingual &amp; Theme Support</strong></td>
                <td>Instant switching between <strong>አማርኛ</strong> and <strong>English</strong> in the top navbar, plus <strong>Light / Dark Mode</strong> persisted per browser.</td>
            </tr>
            <tr>
                <td><strong>Ethiopian Calendar (E.C.)</strong></td>
                <td>Live Ethiopian date badge in the header, interactive E.C. date pickers (<code>data-ec-datepicker</code>) supporting all 13 months including Pagume, and Dual E.C./G.C. conversion in Attendance.</td>
            </tr>
            <tr>
                <td><strong>Privacy &amp; Data Integrity</strong></td>
                <td>1-Member-1-Registration deduplication, masked/encrypted Fayda National ID, bcrypt password hashing, rate-limited login, and append-only <code>audit_logs</code>.</td>
            </tr>
            <tr>
                <td><strong>Exports &amp; Dossiers</strong></td>
                <td>Print / Save as PDF official dossiers, Attendance reports with Totals, Deceased memorial rosters, Excel/CSV exports, and full JSON system backups.</td>
            </tr>
        </tbody>
    </table>

    <!-- SECTION 2: SYSTEM ACTORS & ACCESS CONTROL -->
    <div class="manual-sec-title">2. System Actors &amp; Responsibilities (የሲስተሙ ተጠቃሚዎች እና ሚናዎች)</div>
    <p style="font-size:13px;">
        The system enforces strict Role-Based Access Control across <strong>three distinct actors</strong>:
    </p>

    <div class="actor-grid">
        <div class="actor-card">
            <h5><span class="badge-role badge-admin">👑 1. Administrator (ADMIN)</span></h5>
            <p class="small text-muted mb-1">Full system authority (Root access). Created once via <code>setup.php</code> or configured in <code>admin_accounts</code>.</p>
            <ul>
                <li>Manages own profile &amp; password on <code>hr-staff.php</code>.</li>
                <li>Creates, edits, resets passwords, and deactivates <strong>HR Officers</strong> and configures their 9 RBAC permissions.</li>
                <li>Creates, edits, sets <strong>username &amp; password</strong>, resets passwords, activates/deactivates, and controls all activities for <strong>Visitors</strong>.</li>
                <li>Full member lifecycle: Register, Import Excel, Edit all fields, Clean Duplicates, Bulk Delete, Archive, Record/Restore Deceased.</li>
                <li>Approves or rejects Sensitive Change Requests &amp; Leave Requests on <code>approvals.php</code>.</li>
                <li>Configures Form Builder (<code>form-fields.php</code>), System Settings, Logo/Stamp, and JSON Backup (<code>settings.php</code>).</li>
                <li>Inspects the append-only Audit Trail including all Admin, HR, and Visitor activities.</li>
            </ul>
        </div>

        <div class="actor-card hr">
            <h5><span class="badge-role badge-hr">👤 2. HR Officer (HR_OFFICER)</span></h5>
            <p class="small text-muted mb-1">Staff operator controlled by the Administrator via granular RBAC switches in <code>hr_permissions</code>.</p>
            <ul>
                <li>Logs in with email &amp; password under the <strong>HR Officer</strong> role pill on <code>login.php</code>.</li>
                <li>Accesses Dashboard, Attendance System (can mark/save attendance &amp; view reports), and <code>hr-staff.php</code> (read-only view).</li>
                <li>Conditional access based on Admin-granted permissions:
                    <code>members.view</code>, <code>members.create</code>, <code>members.edit</code>, <code>members.export</code>, <code>leaves.view</code>, <code>leaves.approve</code>, <code>documents.upload</code>, <code>documents.download</code>, <code>reports.export</code>.</li>
                <li>Editing sensitive fields (like Full Name, DOB, Fayda ID) submits a request to the Admin Approval Center rather than overwriting directly.</li>
                <li>Cannot access Form Builder or System Settings.</li>
            </ul>
        </div>

        <div class="actor-card visitor">
            <h5><span class="badge-role badge-visitor">👁️ 3. Visitor (VISITOR)</span></h5>
            <p class="small text-muted mb-1">Read-only &amp; report-download observer for Attendance, fully controlled by Administrator.</p>
            <ul>
                <li>Logs in with Admin-assigned <strong>Username &amp; Password</strong> under the <strong>Visitor</strong> role pill on <code>login.php</code>.</li>
                <li>Automatically lands on <code>attendance.php</code>; all other pages &amp; sidebar links are blocked and redirect back to <code>attendance.php</code>.</li>
                <li><strong>Cannot mark, modify, or delete attendance</strong> (Marking tab &amp; write APIs return <code>403 Forbidden</code>).</li>
                <li>Can view Attendance Dashboard, Individual Member Attendance Profile, Engagement Report, Range Search, Absence Alerts, and Program Repetition Report (when <code>can_view_attendance = 1</code>).</li>
                <li>Can print/PDF &amp; download Excel attendance reports (when <code>can_download_report = 1</code>).</li>
                <li>Every Visitor login, profile view, and report download is logged to <code>audit_logs</code>.</li>
            </ul>
        </div>
    </div>

    <div class="manual-sub-title">Actor Permission Matrix Summary</div>
    <table class="manual-table">
        <thead>
            <tr>
                <th>Module / Capability</th>
                <th style="text-align:center;">Administrator</th>
                <th style="text-align:center;">HR Officer</th>
                <th style="text-align:center;">Visitor</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Dashboard</strong> (<code>dashboard.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✔ View</td>
                <td style="text-align:center;">✖ Redirected</td>
            </tr>
            <tr>
                <td><strong>Members Directory &amp; Deceased Memorial</strong> (<code>members-list.php</code>, <code>deceased-members.php</code>)</td>
                <td style="text-align:center;">✔ Full (Edit/Delete/Deceased)</td>
                <td style="text-align:center;">⚙ If <code>members.view</code></td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>Register Member &amp; Bulk Excel Import</strong> (<code>register-member.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ If <code>members.create</code></td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>Member Profile, ID Card &amp; Documents</strong> (<code>member-profile.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ Per RBAC Flags</td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>Attendance — Mark / Save / Modify</strong> (<code>attendance.php</code> Tab 1)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✖ Strictly Blocked</td>
            </tr>
            <tr>
                <td><strong>Attendance — View Profiles &amp; Analytics</strong> (<code>attendance.php</code> Tabs 2–7)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ Admin Controlled</td>
            </tr>
            <tr>
                <td><strong>Attendance — Download / Print Reports</strong> (PDF / Excel / CSV)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ Admin Controlled</td>
            </tr>
            <tr>
                <td><strong>Leave Requests &amp; Approvals</strong> (<code>leaves.php</code>, <code>approvals.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ If <code>leaves.view</code> / <code>approve</code></td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>Reports Center</strong> (<code>reports.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">⚙ If <code>reports.export</code></td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>Form Builder &amp; System Settings</strong> (<code>form-fields.php</code>, <code>settings.php</code>)</td>
                <td style="text-align:center;">✔ Full</td>
                <td style="text-align:center;">✖ Admin Only</td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
            <tr>
                <td><strong>HR, Visitors &amp; Audit Log</strong> (<code>hr-staff.php</code>)</td>
                <td style="text-align:center;">✔ Full Control</td>
                <td style="text-align:center;">👁 View Only</td>
                <td style="text-align:center;">✖ Blocked</td>
            </tr>
        </tbody>
    </table>

    <!-- SECTION 3: STEP-BY-STEP MODULES GUIDE -->
    <div class="page-break-print"></div>
    <div class="manual-sec-title">3. Module-by-Module User Manual (የእያንዳንዱ ገጽ የአጠቃቀም መመሪያ)</div>

    <div class="manual-sub-title">3.1 First-Time Setup &amp; Login (<code>setup.php</code> &amp; <code>login.php</code>)</div>
    <ul style="font-size:13px;">
        <li><strong>Initial Setup (<code>setup.php</code>):</strong> Runs once when <code>admin_accounts</code> is empty. Creates the initial Super Admin account (<code>ADMIN-01</code>) with a minimum 12-character bcrypt password, then automatically redirects to <code>login.php</code>.</li>
        <li><strong>Login (<code>login.php</code>):</strong> Select your role pill (<strong>Administrator</strong>, <strong>HR Officer</strong>, or <strong>Visitor</strong>), enter your Email (Admin/HR) or Username (Visitor) and Password. Rate limiting protects against brute-force attempts.</li>
        <li><strong>Landing Page:</strong> Admin &amp; HR land on <code>dashboard.php</code>; Visitors land directly on <code>attendance.php</code>.</li>
    </ul>

    <div class="manual-sub-title">3.2 Executive Dashboard (<code>dashboard.php</code>)</div>
    <ul style="font-size:13px;">
        <li>Displays real-time KPI cards: Total Members, Active, Inactive, Male/Female counts, New Registrations this month, and Pending Approvals.</li>
        <li>Visualizes member distribution by <strong>Service Department</strong> and <strong>Class Level</strong>, plus lists the 5 most recent registrations and latest system audit events.</li>
    </ul>

    <div class="manual-sub-title">3.3 Member Directory &amp; Deceased Memorial (<code>members-list.php</code> &amp; <code>deceased-members.php</code>)</div>
    <ul style="font-size:13px;">
        <li><strong>Directory Sub-Tabs:</strong> Switch between <strong>All Members Directory</strong> and <strong>Deceased Members (በእረፍተ ስጋ የተለዩ)</strong> at the top of either page.</li>
        <li><strong>Search &amp; Filters:</strong> Filter by Name, Christian Name, Member ID (<code><?php echo htmlspecialchars($idPrefix); ?>XXXXXX</code>), Phone, Department, Status (Active, Inactive, Deceased, Archived), or <strong>Incomplete Profiles</strong> (highlighted in red).</li>
        <li><strong>Card &amp; List View Toggle:</strong> Both <code>members-list.php</code> and <code>deceased-members.php</code> support switching between <strong>Card View</strong> and <strong>List (Table) View</strong>.</li>
        <li><strong>Deceased Management:</strong> Admin can mark a member as Deceased (with Ethiopian Calendar date picker <code>data-ec-datepicker="1"</code> and memorial notes), edit memorial details, restore status if needed, or print the Memorial Roster. Deceased members are automatically excluded from attendance roll-calls.</li>
        <li><strong>Admin Cleanup Tools:</strong> <em>Clean Duplicates</em> scans and merges/removes duplicate registrations; bulk selection allows deleting selected or all members with confirmation.</li>
    </ul>

    <div class="manual-sub-title">3.4 Member Registration &amp; Bulk Excel Import (<code>register-member.php</code>)</div>
    <ul style="font-size:13px;">
        <li><strong>5-Section Form:</strong> (1) Personal &amp; Church Identity (Full Name, Christian Name, Gender, DOB E.C., Clergy Rank, Confessor), (2) Address &amp; Emergency Contact, (3) Education, Profession &amp; Spiritual/Art Skills, (4) Sunday School Placement (Class, Department, Join Year, Position), (5) Passport Photo &amp; Scanned Form upload.</li>
        <li><strong>1-Member-1-Registration Rule:</strong> Real-time duplicate check prevents registering the same name, phone, or Fayda ID twice.</li>
        <li><strong>Bulk Import from Excel:</strong> Supports uploading <code>.xlsx</code>/<code>.csv</code> rosters with flexible Amharic/English column mapping and auto-generated Member IDs.</li>
    </ul>

    <div class="manual-sub-title">3.5 Member Profile, Progression &amp; Official Dossier (<code>member-profile.php</code>)</div>
    <ul style="font-size:13px;">
        <li><strong>Full Profile &amp; Quick Switcher:</strong> Inspect all member data, attendance summary, documents, and edit details (including E.C. Date of Passing if Deceased).</li>
        <li><strong>Annual Class Upgrade &amp; 3-Year Department Rotation:</strong> Dedicated modals record class promotions into <code>class_history</code> and department transfers into <code>service_history</code>.</li>
        <li><strong>Physical ID Card &amp; QR Code:</strong> Issue/track physical cards (<code>member_id_cards</code>) with configurable QR code, blood type, and Fayda masking.</li>
        <li><strong>2-Page Official Print Dossier:</strong> Generates an A4 print-ready church dossier with signature lines.</li>
    </ul>

    <div class="manual-sub-title">3.6 Attendance &amp; Record Center (<code>attendance.php</code>)</div>
    <p style="font-size:13px; margin-bottom:6px;">
        Organized into <strong>7 functional tabs</strong> with Dual Ethiopian/Gregorian calendar conversion:
    </p>
    <ol style="font-size:13px;">
        <li><strong>Attendance Marking (Admin &amp; HR only):</strong> Pick E.C. date, Program (Education/ትምህርት, Prayer/ፀሎት, Special Assembly/ልዩ ጉባኤ, Tsiwa/ፅዋ, Hymn/መዝሙር), and Class Level (Grades 1–12, Graduate, Other, All), mark Present / Leave / Absent (auto-detecting approved leaves), and save bulk roll-call.</li>
        <li><strong>Dashboard &amp; Summary:</strong> KPIs, Participation Tiers (High ≥75%, Medium 50–74%, Low &lt;50%), 5 Chart.js analytics charts, and a Program-Wise Summary Table with a <strong>Total</strong> row, Print/PDF, and Excel export.</li>
        <li><strong>Individual Member Attendance History (Profile):</strong> Search any member, optionally filter by From/To E.C. dates, view program-by-program stats with a <strong>Total</strong> summary row, and print/download the <em>Official Member Attendance &amp; Participation Dossier</em> or Excel CSV.</li>
        <li><strong>Engagement Level Report:</strong> Filter members by Class Category, Grade, and Attendance Tier; view history or export.</li>
        <li><strong>Date Range Search:</strong> Query attendance records between any two E.C./G.C. dates and export/print results.</li>
        <li><strong>Consecutive Absences (10+ Sessions):</strong> Automatically identifies at-risk members missing 1+, 3+, 5+, or 10+ consecutive sessions.</li>
        <li><strong>Program Attendance &amp; Repetition Report:</strong> Analyze total sessions held and per-member attendance repetition counts with a <strong>Total</strong> footer row.</li>
    </ol>

    <div class="manual-sub-title">3.7 Leave Requests, Approvals, Reports, Form Builder &amp; Settings</div>
    <ul style="font-size:13px;">
        <li><strong>Leave Requests (<code>leaves.php</code>):</strong> Submit leave excuses with pure E.C. dates and multi-program selection; approved leaves automatically reflect as Leave (L) in Attendance and track live countdown/expiration notifications.</li>
        <li><strong>Approval Center (<code>approvals.php</code>):</strong> Centralized queue for reviewing Pending Leave Requests and HR-submitted Sensitive Change Requests.</li>
        <li><strong>Reports Center (<code>reports.php</code>):</strong> Generate filtered exports across 5 categories (Full Members, Department Summary, ID Card Issuance, Emergency/Confessor Contacts, Leaves) in Excel, CSV, or Print/PDF.</li>
        <li><strong>Form Builder (<code>form-fields.php</code> — Admin only):</strong> Add custom fields, edit dropdown options, and toggle Required, Sensitive, Masked, and Table visibility flags.</li>
        <li><strong>Settings &amp; Backup (<code>settings.php</code> — Admin only):</strong> Configure organization/parish names, ID prefix &amp; validity, Fayda masking, QR/blood options, theme accent (Classic/Royal/Emerald), upload Logo &amp; Official Stamp, or download a full JSON system backup.</li>
    </ul>

    <!-- SECTION 4: ADMIN GOVERNANCE OF HR & VISITORS -->
    <div class="page-break-print"></div>
    <div class="manual-sec-title">4. Administrator Governance: HR Officers &amp; Visitors (<code>hr-staff.php</code>)</div>

    <div class="manual-sub-title">4.1 Managing HR Officers &amp; RBAC Permissions</div>
    <ol style="font-size:13px;">
        <li>Click <strong>+ Add HR Officer</strong> to create an HR account (Full Name, Phone, Email, Department, and min. 12-character password).</li>
        <li>Select any HR officer in the directory and toggle their 9 RBAC permission switches (takes effect immediately without requiring re-login), or use <em>Allow all / Deny all</em>.</li>
        <li>Use the pencil button to edit HR profile/email/password, or trash button to deactivate an officer.</li>
    </ol>

    <div class="manual-sub-title">4.2 Controlling Visitor Accounts &amp; Activities</div>
    <ol style="font-size:13px;">
        <li>Click <strong>+ Add Visitor</strong> (in the header or Visitor Accounts card on <code>hr-staff.php</code>).</li>
        <li>Enter <strong>Full Name</strong>, <strong>Username</strong> (min. 3 characters — used to log in), optional Phone/Notes, and <strong>Password</strong> (min. 6 characters).</li>
        <li>Choose initial allowed activities: <strong>View Attendance Profile &amp; Analytics</strong> and <strong>Download &amp; Print Attendance Reports</strong>.</li>
        <li>In the <strong>Visitor Accounts &amp; Attendance Activity Control</strong> table, the Administrator can toggle <strong>Active/Inactive status</strong>, <strong>View Attendance Profile</strong>, and <strong>Download Report</strong> switches at any time—changes apply immediately on the Visitor's next request.</li>
        <li>Click the <strong>Key</strong> icon to reset a Visitor's password, the <strong>Pencil</strong> icon to edit details/username, or the <strong>Activity</strong> (<i class="bi bi-activity"></i>) icon to jump directly to all of that Visitor's recorded actions in the Audit Trail.</li>
    </ol>

    <div class="manual-sub-title">4.3 Immutable Audit Trail</div>
    <p style="font-size:13px;">
        Every critical action—logins, logouts, member registrations/edits/deletions, deceased records, leave approvals, permission changes, Visitor account controls, Visitor profile views, and Visitor report downloads—is appended to <code>audit_logs</code> with Ethiopian timestamp, actor ID, actor name, role badge (<code>ADMIN</code>, <code>HR_OFFICER</code>, <code>VISITOR</code>), action type, details, and IP address. Use the <strong>Visitors</strong> filter pill in the Audit Log card to monitor all Visitor activity.
    </p>

    <div class="manual-callout">
        <strong>Security Best Practices:</strong>
        (1) Change the default Administrator password via <em>Change my password</em> on <code>hr-staff.php</code>.
        (2) Keep <code>APP_DEBUG=false</code> in production <code>.env</code>.
        (3) Download periodic JSON backups from <code>settings.php</code> and SQL dumps of <code>wuludebrihan_db</code>.
        (4) Deactivate unused HR or Visitor accounts immediately rather than sharing credentials.
    </div>
</div>

<script>
function downloadManualPdf() {
    const el = document.getElementById('systemManualDocument');
    const btn = document.getElementById('btnDownloadManualPdf');
    if (!el || typeof html2pdf === 'undefined') {
        window.print();
        return;
    }
    if (btn) btn.disabled = true;
    const opt = {
        margin:       [10, 10, 10, 10],
        filename:     'Wuludebrihan_System_Manual_All_Actors.pdf',
        image:        { type: 'jpeg', quality: 0.96 },
        html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak:    { mode: ['css', 'legacy'] }
    };
    html2pdf().set(opt).from(el).save().then(function() {
        if (btn) btn.disabled = false;
    }).catch(function() {
        if (btn) btn.disabled = false;
        window.print();
    });
}
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
