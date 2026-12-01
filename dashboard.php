<?php
/**
 * Wuludebrihan Sunday School Management System
 * Dashboard Page — Updated with Modern Ethiopian Church Theme & Full Visual Suite
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user = Auth::requireLogin();
Auth::rejectVisitor();
$db   = Database::getInstance()->getConnection();

$forbiddenMsg = '';
if (isset($_GET['error']) && $_GET['error'] === 'forbidden') {
    $forbiddenMsg = ($_SESSION['language'] ?? 'am') === 'en'
        ? 'You do not have permission to access that page.'
        : 'ወደዚያ ገጽ የመዳረስ ፈቃድ የለዎትም። (Access Denied)';
}

// ── Statistics ──────────────────────────────────────────────────────────────
$stats = [];
try {
    $stmt = $db->query("SELECT
        COUNT(*)                                                                        AS total,
        SUM(CASE WHEN status='Active'   THEN 1 ELSE 0 END)                             AS active,
        SUM(CASE WHEN status='Inactive' THEN 1 ELSE 0 END)                             AS inactive,
        SUM(CASE WHEN status='Archived' THEN 1 ELSE 0 END)                             AS archived,
        SUM(CASE WHEN status='Active' AND gender='Male'   THEN 1 ELSE 0 END)           AS male,
        SUM(CASE WHEN status='Active' AND gender='Female' THEN 1 ELSE 0 END)           AS female,
        SUM(CASE WHEN MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) THEN 1 ELSE 0 END) AS this_month
    FROM members");
    $stats = $stmt->fetch() ?: [];
} catch (\Exception $e) {
    $stats = ['total'=>0, 'active'=>0, 'inactive'=>0, 'archived'=>0, 'male'=>0, 'female'=>0, 'this_month'=>0];
}

// Pending approvals count (leaves + sensitive changes)
$pendingCount = 0;
try {
    $stmt = $db->query("SELECT
        (SELECT COUNT(*) FROM leave_requests WHERE status='PENDING') +
        (SELECT COUNT(*) FROM sensitive_change_requests WHERE status='PENDING') AS pending");
    $pendingCount = (int)($stmt->fetch()['pending'] ?? 0);
} catch (\Exception $e) {
    $pendingCount = 0;
}

// By department (active only)
$byDept = [];
try {
    $stmt = $db->query("SELECT department, COUNT(*) AS cnt
        FROM members WHERE status='Active' AND department IS NOT NULL AND department != ''
        GROUP BY department ORDER BY cnt DESC LIMIT 7");
    $byDept = $stmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $byDept = [];
}

// By class (active only)
$byClass = [];
try {
    $stmt = $db->query("SELECT current_class, COUNT(*) AS cnt
        FROM members WHERE status='Active' AND current_class IS NOT NULL AND current_class != ''
        GROUP BY current_class ORDER BY cnt DESC LIMIT 12");
    $byClass = $stmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $byClass = [];
}

// Recent registrations (last 5)
$recentMembers = [];
try {
    $stmt = $db->query("SELECT id, full_name, christian_name, current_class, registered_date, status, department, gender, photo_path
        FROM members ORDER BY created_at DESC LIMIT 5");
    $recentMembers = $stmt->fetchAll() ?: [];
} catch (\Exception $e) {
    try {
        $stmt = $db->query("SELECT id, full_name, current_class, registered_date, status, department
            FROM members ORDER BY created_at DESC LIMIT 5");
        $recentMembers = $stmt->fetchAll() ?: [];
    } catch (\Exception $e2) {
        $recentMembers = [];
    }
}

// Recent audit logs (last 6)
$auditLogs = [];
try {
    $stmt = $db->query("SELECT timestamp_ec, actor_name, actor_role, action_type, action_details, ip_address
        FROM audit_logs ORDER BY created_at DESC LIMIT 6");
    $auditLogs = $stmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $auditLogs = [];
}

// System settings
$settings = [];
try {
    $stmt = $db->query("SELECT * FROM system_settings LIMIT 1");
    $settings = $stmt->fetch() ?: [];
} catch (\Exception $e) {
    $settings = [];
}

// ── Attendance Analytics & Intelligence for Main Dashboard ─────────────────────
$attStats = [
    'total_records'   => 0,
    'present_count'   => 0,
    'leave_count'     => 0,
    'absent_count'    => 0,
    'overall_rate'    => 0,
    'critical_absent' => 0,
];
$attRecentTrends = [];
try {
    $attStmt = $db->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status IN ('Present', 'P') THEN 1 ELSE 0 END) as present_cnt,
        SUM(CASE WHEN status IN ('Leave', 'L') THEN 1 ELSE 0 END) as leave_cnt,
        SUM(CASE WHEN status IN ('Absent', 'A') THEN 1 ELSE 0 END) as absent_cnt
        FROM attendance_records");
    $attRow = $attStmt->fetch();
    if ($attRow) {
        $tot = (int)($attRow['total'] ?? 0);
        $pres = (int)($attRow['present_cnt'] ?? 0);
        $leave = (int)($attRow['leave_cnt'] ?? 0);
        $abs = (int)($attRow['absent_cnt'] ?? 0);
        $sum = $pres + $leave + $abs;
        $rate = $sum > 0 ? round((($pres + $leave) / $sum) * 100) : 0;
        $attStats['total_records'] = $tot;
        $attStats['present_count'] = $pres;
        $attStats['leave_count']   = $leave;
        $attStats['absent_count']  = $abs;
        $attStats['overall_rate']  = $rate;
    }

    // Recent 5 Attendance Marking Days Trend
    $trendStmt = $db->query("SELECT attendance_date,
        SUM(CASE WHEN status IN ('Present', 'P') THEN 1 ELSE 0 END) as present_cnt,
        SUM(CASE WHEN status IN ('Absent', 'A') THEN 1 ELSE 0 END) as absent_cnt,
        SUM(CASE WHEN status IN ('Leave', 'L') THEN 1 ELSE 0 END) as leave_cnt
        FROM attendance_records 
        WHERE attendance_date IS NOT NULL AND attendance_date != ''
        GROUP BY attendance_date 
        ORDER BY attendance_date DESC LIMIT 6");
    $attRecentTrends = array_reverse($trendStmt->fetchAll() ?: []);
} catch (\Exception $e) {
    // Attendance table fallback
}

// ── Chart data ───────────────────────────────────────────────────────────────
$deptLabels  = array_column($byDept,  'department');
$deptValues  = array_map('intval', array_column($byDept,  'cnt'));
$classLabels = array_column($byClass, 'current_class');
$classValues = array_map('intval', array_column($byClass, 'cnt'));

$totalMembers = (int)($stats['total'] ?? 0);
$activeMembers = (int)($stats['active'] ?? 0);
$inactiveMembers = (int)($stats['inactive'] ?? 0) + (int)($stats['archived'] ?? 0);
$maleMembers = (int)($stats['male'] ?? 0);
$femaleMembers = (int)($stats['female'] ?? 0);
$thisMonthAdded = (int)($stats['this_month'] ?? 0);

$activePercent = $totalMembers > 0 ? round(($activeMembers / $totalMembers) * 100) : 0;
$malePercent   = $totalMembers > 0 ? round(($maleMembers / $totalMembers) * 100) : 0;
$femalePercent = $totalMembers > 0 ? round(($femaleMembers / $totalMembers) * 100) : 0;

$pageVars = [
    'title'      => 'ዳሽቦርድ — Dashboard',
    'activePage' => 'dashboard',
];
include APP_DIR . '/views/layout.php';
?>

<!-- Bootstrap Icons & Google Fonts for Dashboard -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ==========================================================================
   DASHBOARD THEME & LAYOUT — WULUDEBRIHAN GOLD & WARM BROWN SYSTEM
========================================================================== */
:root {
    --wb-primary: #E6C98E;
    --wb-primary-light: #f4e7c8;
    --wb-secondary: #8B4513;
    --wb-secondary-hover: #70360e;
    --wb-dark: #333333;
    --wb-light: #F9F9F9;
    --wb-accent: #5D4037;
    --wb-border: #e5dec9;
}

body, .main-content {
    font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif !important;
}

/* Page Header Layout */
.dash-header-wrap {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 6px;
}
.dash-header-wrap h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
    line-height: 1.25;
}
.dash-header-wrap p {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.dash-header-btns {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

/* Custom Buttons */
.btn-wb-gold {
    background-color: var(--wb-primary);
    border: 1px solid #d8b775;
    color: var(--wb-dark);
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
}
.btn-wb-gold:hover {
    background-color: #dcbb78;
    color: var(--wb-dark);
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.btn-wb-outline {
    background-color: transparent;
    border: 1.5px solid var(--wb-secondary);
    color: var(--wb-secondary);
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
}
.btn-wb-outline:hover {
    background-color: var(--wb-secondary);
    color: #ffffff;
    transform: translateY(-1px);
}

/* KPI Cards Grid */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 1200px) {
    .kpi-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 768px) {
    .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 480px) {
    .kpi-grid { grid-template-columns: 1fr; }
}

.kpi-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    padding: 18px 16px;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    min-height: 126px;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(93, 64, 55, 0.09);
}

.kpi-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
}
.kpi-label {
    font-size: 11.5px;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.kpi-num {
    font-size: 26px;
    font-weight: 800;
    line-height: 1.1;
    margin: 2px 0 0 0;
}
.kpi-icon-box {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    flex-shrink: 0;
}
.kpi-subtext {
    font-size: 11.5px;
    margin-top: 10px;
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Two Column Layout Row */
.two-col-grid {
    display: grid;
    grid-template-columns: 7fr 5fr;
    gap: 20px;
    margin-bottom: 24px;
}
@media (max-width: 992px) {
    .two-col-grid { grid-template-columns: 1fr; }
}

/* Card Container */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
}

.card-wb-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f0e9d8;
}
.card-wb-header h3 {
    font-size: 15px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.card-wb-badge {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    padding: 3px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}

/* Members Table */
.dash-table-wrap {
    overflow-x: auto;
    width: 100%;
}
.dash-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
}
.dash-table thead th {
    background-color: #f6efe0;
    color: var(--wb-accent);
    font-weight: 700;
    padding: 10px 12px;
    text-align: left;
    white-space: nowrap;
    border-bottom: 2px solid var(--wb-primary);
}
.dash-table tbody td {
    padding: 10px 12px;
    border-bottom: 1px solid #eee8d8;
    vertical-align: middle;
}
.dash-table tbody tr {
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.dash-table tbody tr:hover {
    background-color: #fdf9f0;
}

.badge-wb-id {
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    font-family: 'Inter', monospace;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    display: inline-block;
}

.avatar-circle {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--wb-primary);
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    overflow: hidden;
    flex-shrink: 0;
}
.avatar-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Timeline for Audit */
.timeline-wrap {
    display: flex;
    flex-direction: column;
    padding-top: 4px;
}
.timeline-item {
    position: relative;
    padding-left: 1.75rem;
    padding-bottom: 1.15rem;
    border-left: 2px solid var(--wb-primary);
}
.timeline-item:last-child {
    padding-bottom: 0;
    border-left-color: transparent;
}
.timeline-item::before {
    content: '';
    position: absolute;
    left: -7px;
    top: 4px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: var(--wb-secondary);
    border: 2px solid #ffffff;
    box-shadow: 0 0 0 1px var(--wb-primary);
}

.timeline-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 2px;
}
.timeline-action {
    font-size: 12px;
    font-weight: 700;
    color: var(--wb-accent);
}
.timeline-time {
    font-size: 11px;
    color: #888;
}
.timeline-desc {
    font-size: 12px;
    color: #444;
    line-height: 1.35;
}
.timeline-actor {
    font-size: 11px;
    color: var(--wb-secondary);
    font-weight: 600;
    margin-top: 2px;
}

/* Status Badges */
.status-pill {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
}
.status-pill.active {
    background-color: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}
.status-pill.inactive {
    background-color: #fff3e0;
    color: #e65100;
    border: 1px solid #ffe0b2;
}
.status-pill.archived {
    background-color: #efebe9;
    color: #4e342e;
    border: 1px solid #d7ccc8;
}
</style>

<!-- DASHBOARD MAIN CONTENT -->
<div class="dash-main-container">

    <!-- Page Header & Action Buttons -->
    <div class="dash-header-wrap">
        <div>
            <h2>
                <i class="bi bi-speedometer2 text-warning me-2" style="color:var(--wb-secondary) !important;"></i>
                <span data-i18n="dash_title"><?php echo ($_lang === 'en') ? 'Member & HR Administration Dashboard' : 'የአባላት አስተዳደር ዳሽቦርድ'; ?></span>
            </h2>
            <p data-i18n="dash_subtitle"><?php echo ($_lang === 'en') ? 'Wuludebrihan Sunday School — Comprehensive Membership & Service Overview' : 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት — አጠቃላይ የአባላት እና የአገልግሎት መረጃ'; ?></p>
        </div>
        <div class="dash-header-btns">
            <a href="register-member.php" class="btn-wb-gold">
                <i class="bi bi-person-plus-fill"></i>
                <span data-i18n="btn_new_member"><?php echo ($_lang === 'en') ? 'Register Member' : 'አዲስ አባል መዝግብ'; ?></span>
            </a>
            <a href="reports.php" class="btn-wb-outline">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span data-i18n="btn_open_reports"><?php echo ($_lang === 'en') ? 'Detailed Reports' : 'ዝርዝር ሪፖርቶች'; ?></span>
            </a>
        </div>
    </div>

    <?php if ($forbiddenMsg): ?>
    <div style="background:#ffebee; border:1px solid #ffcdd2; color:#c62828; border-radius:10px; padding:12px 18px; margin-bottom:18px; display:flex; align-items:center; gap:10px; font-size:13.5px;">
        <i class="bi bi-shield-exclamation" style="font-size:20px; flex-shrink:0;"></i>
        <strong><?php echo htmlspecialchars($forbiddenMsg); ?></strong>
    </div>
    <?php endif; ?>

    <!-- 6 KPI Cards Row -->
    <div class="kpi-grid">
        <!-- 1. Total Members -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_total"><?php echo ($_lang === 'en') ? 'Total Members' : 'ጠቅላላ አባላት'; ?></div>
                    <div class="kpi-num" style="color: var(--wb-accent);"><?php echo $totalMembers; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: var(--wb-primary-light); color: var(--wb-secondary);">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: #2e7d32;">
                <i class="bi bi-arrow-up-short" style="font-size:1.1rem;"></i>
                <span>+<?php echo $thisMonthAdded; ?> <span data-i18n="this_month"><?php echo ($_lang === 'en') ? 'this month' : 'በዚህ ወር'; ?></span></span>
            </div>
        </div>

        <!-- 2. Active Members -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_active"><?php echo ($_lang === 'en') ? 'Active Members' : 'ንቁ አባላት'; ?></div>
                    <div class="kpi-num" style="color: #2e7d32;"><?php echo $activeMembers; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: #e8f5e9; color: #2e7d32;">
                    <i class="bi bi-person-check-fill"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: #555;">
                <i class="bi bi-pie-chart-fill me-1" style="color: #2e7d32;"></i>
                <span><?php echo $activePercent; ?>% <?php echo ($_lang === 'en') ? 'active' : 'ንቁ አባላት'; ?></span>
            </div>
        </div>

        <!-- 3. Inactive / Archived -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_inactive"><?php echo ($_lang === 'en') ? 'Inactive / Archived' : 'ያልተንቀሳቀሱ'; ?></div>
                    <div class="kpi-num" style="color: #6c757d;"><?php echo $inactiveMembers; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: #f1f3f5; color: #6c757d;">
                    <i class="bi bi-person-dash-fill"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: #888;">
                <i class="bi bi-pause-circle me-1"></i>
                <span data-i18n="archived_or_leave"><?php echo ($_lang === 'en') ? 'On leave / archived' : 'በእረፍት / የተዘጉ'; ?></span>
            </div>
        </div>

        <!-- 4. Male Members -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_male"><?php echo ($_lang === 'en') ? 'Male Members' : 'ወንድ አባላት'; ?></div>
                    <div class="kpi-num" style="color: #1976d2;"><?php echo $maleMembers; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: #e3f2fd; color: #1976d2;">
                    <i class="bi bi-gender-male"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: #555;">
                <span><?php echo $malePercent; ?>% <?php echo ($_lang === 'en') ? 'male' : 'ወንድ ስብጥር'; ?></span>
            </div>
        </div>

        <!-- 5. Female Members -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_female"><?php echo ($_lang === 'en') ? 'Female Members' : 'ሴት አባላት'; ?></div>
                    <div class="kpi-num" style="color: #a83279;"><?php echo $femaleMembers; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: #fce4ec; color: #a83279;">
                    <i class="bi bi-gender-female"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: #555;">
                <span><?php echo $femalePercent; ?>% <?php echo ($_lang === 'en') ? 'female' : 'ሴት ስብጥር'; ?></span>
            </div>
        </div>

        <!-- 6. Pending Approvals -->
        <div class="kpi-card" style="cursor: pointer; border-color: <?php echo $pendingCount > 0 ? '#ffc107' : 'var(--wb-border)'; ?>;" onclick="location.href='approvals.php'">
            <div class="kpi-card-top">
                <div>
                    <div class="kpi-label" data-i18n="kpi_pending"><?php echo ($_lang === 'en') ? 'Pending Approvals' : 'የሚጸድቁ ጥያቄዎች'; ?></div>
                    <div class="kpi-num" style="color: <?php echo $pendingCount > 0 ? '#d32f2f' : '#f57f17'; ?>;"><?php echo $pendingCount; ?></div>
                </div>
                <div class="kpi-icon-box" style="background: #fff8e1; color: #f57f17;">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
            <div class="kpi-subtext" style="color: var(--wb-secondary); text-decoration: underline; font-weight: 600;">
                <i class="bi bi-arrow-right-circle me-1"></i>
                <span data-i18n="review_now"><?php echo ($_lang === 'en') ? 'Review now →' : 'አሁን ይገምግሙ →'; ?></span>
            </div>
        </div>
    </div>

    <!-- ── ATTENDANCE INTELLIGENCE & METRICS STRIP ────────────────────────── -->
    <div class="card-wb mb-4" style="border-left: 4px solid var(--wb-secondary);">
        <div class="card-wb-header border-bottom pb-2 mb-3">
            <div>
                <h3 class="mb-0" style="color: var(--wb-accent); font-size:15px; font-weight:700;">
                    <i class="bi bi-calendar-check-fill text-warning me-2" style="color:var(--wb-secondary) !important;"></i>
                    <?php echo ($_lang === 'en') ? 'Sunday School Attendance & Participation Intelligence' : 'የአቴንዳንስና የተሳትፎ አጠቃላይ መረጃ'; ?>
                </h3>
                <span class="text-muted small"><?php echo ($_lang === 'en') ? 'Live church attendance rates, presence counters, and historical records' : 'የቀጥታ የተማሪዎች ተሳትፎ መጠን፣ የተገኙበት እና የቀሩበት ክፍለ-ጊዜያት'; ?></span>
            </div>
            <a href="attendance.php" class="btn-wb-gold py-1 px-3" style="font-size:12px;">
                <i class="bi bi-box-arrow-up-right me-1"></i>
                <?php echo ($_lang === 'en') ? 'Open Attendance System →' : 'ወደ አቴንዳንስ ማዕከል ሂድ →'; ?>
            </a>
        </div>

        <div class="row g-3 align-items-center">
            <!-- Metric 1: Overall Rate -->
            <div class="col-md-3 col-6">
                <div class="p-3 rounded-3 border bg-white shadow-sm d-flex align-items-center gap-3">
                    <div class="avatar-circle" style="background:#e8f5e9; color:#2e7d32; width:44px; height:44px; font-size:20px; border-color:#a5d6a7;">
                        <i class="bi bi-speedometer"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo ($_lang === 'en') ? 'Attendance Rate' : 'አጠቃላይ ተሳትፎ'; ?></div>
                        <div class="fs-4 fw-bold text-success"><?php echo $attStats['overall_rate']; ?>%</div>
                        <span class="text-muted" style="font-size:11px;"><?php echo ($_lang === 'en') ? 'Present & Leaves' : 'የተገኙና ያስፈቀዱ'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Metric 2: Present Sessions -->
            <div class="col-md-3 col-6">
                <div class="p-3 rounded-3 border bg-white shadow-sm d-flex align-items-center gap-3">
                    <div class="avatar-circle" style="background:#f0fdf4; color:#16a34a; width:44px; height:44px; font-size:20px; border-color:#86efac;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo ($_lang === 'en') ? 'Present (የተገኙ)' : 'የተገኙ ክፍለ-ጊዜያት'; ?></div>
                        <div class="fs-4 fw-bold text-dark"><?php echo number_format($attStats['present_count']); ?></div>
                        <span class="text-success" style="font-size:11px;">🟢 <?php echo ($_lang === 'en') ? 'Sessions marked present' : 'ክፍለ-ጊዜያት'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Metric 3: Authorized Leaves -->
            <div class="col-md-3 col-6">
                <div class="p-3 rounded-3 border bg-white shadow-sm d-flex align-items-center gap-3">
                    <div class="avatar-circle" style="background:#fffbeb; color:#d97706; width:44px; height:44px; font-size:20px; border-color:#fde68a;">
                        <i class="bi bi-envelope-paper-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo ($_lang === 'en') ? 'Leaves (ያስፈቀዱ)' : 'ያስፈቀዱ (Leave)'; ?></div>
                        <div class="fs-4 fw-bold text-warning" style="color:#d97706 !important;"><?php echo number_format($attStats['leave_count']); ?></div>
                        <span class="text-muted" style="font-size:11px;">🟡 <?php echo ($_lang === 'en') ? 'Approved absences' : 'የተፈቀደ እረፍት'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Metric 4: Total Records -->
            <div class="col-md-3 col-6">
                <div class="p-3 rounded-3 border bg-white shadow-sm d-flex align-items-center gap-3">
                    <div class="avatar-circle" style="background:#eff6ff; color:#2563eb; width:44px; height:44px; font-size:20px; border-color:#bfdbfe;">
                        <i class="bi bi-journal-check"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo ($_lang === 'en') ? 'Total Sessions' : 'ጠቅላላ ሪከርድ'; ?></div>
                        <div class="fs-4 fw-bold text-primary"><?php echo number_format($attStats['total_records']); ?></div>
                        <span class="text-muted" style="font-size:11px;">📋 <?php echo ($_lang === 'en') ? 'Student marks recorded' : 'የተመዘገቡ ተሳትፎዎች'; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($attRecentTrends)): ?>
        <div class="mt-3 pt-3 border-top">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <span class="fw-bold small text-dark"><i class="bi bi-graph-up me-1 text-primary"></i> <?php echo ($_lang === 'en') ? 'Recent Marked Days Activity' : 'የቅርብ ቀናት የአቴንዳንስ እንቅስቃሴ'; ?></span>
                <span class="text-muted" style="font-size:11px;">🇪🇹 <?php echo ($_lang === 'en') ? 'Last Recorded Dates' : 'በቅርቡ የተመዘገቡበት ቀናት'; ?></span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php foreach ($attRecentTrends as $tr): ?>
                    <div class="p-2 px-3 rounded-2 border bg-light small flex-grow-1" style="min-width:140px;">
                        <div class="fw-bold text-dark" style="font-size:11.5px;">📅 <?php echo htmlspecialchars($tr['attendance_date']); ?></div>
                        <div class="d-flex justify-content-between mt-1 text-muted" style="font-size:11px;">
                            <span class="text-success fw-bold">🟢 <?php echo (int)$tr['present_cnt']; ?> P</span>
                            <span class="text-warning fw-bold" style="color:#d97706 !important;">🟡 <?php echo (int)$tr['leave_cnt']; ?> L</span>
                            <span class="text-danger fw-bold">🔴 <?php echo (int)$tr['absent_cnt']; ?> A</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Charts Row (Department & Class) -->
    <div class="two-col-grid">
        <!-- Members by Department Chart -->
        <div class="card-wb">
            <div class="card-wb-header">
                <h3>
                    <i class="bi bi-bar-chart-line-fill text-warning" style="color:var(--wb-secondary) !important;"></i>
                    <span data-i18n="chart_dept_title"><?php echo ($_lang === 'en') ? 'Members by Service Department' : 'አባላት በአገልግሎት ክፍል (Members by Department)'; ?></span>
                </h3>
                <span class="card-wb-badge"><?php echo htmlspecialchars($settings['id_validity'] ?? '2019 ዓ.ም'); ?></span>
            </div>
            <div style="height: 270px; position: relative;">
                <?php if (empty($deptLabels)): ?>
                    <div style="text-align: center; padding: 70px 20px; color: #888;">
                        <i class="bi bi-inbox" style="font-size: 2.5rem; opacity: 0.4;"></i>
                        <p style="margin-top: 8px;"><?php echo ($_lang === 'en') ? 'No department data available' : 'ምንም ክፍለ-አገልግሎት ውሂብ አልተገኘም'; ?></p>
                    </div>
                <?php else: ?>
                    <canvas id="deptChart"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Members by Class Level Chart -->
        <div class="card-wb">
            <div class="card-wb-header">
                <h3>
                    <i class="bi bi-pie-chart-fill text-warning" style="color:var(--wb-secondary) !important;"></i>
                    <span data-i18n="chart_class_title"><?php echo ($_lang === 'en') ? 'Members by Current Grade Level' : 'አባላት በክፍል ደረጃ (Members by Class)'; ?></span>
                </h3>
                <span class="card-wb-badge" data-i18n="active_only"><?php echo ($_lang === 'en') ? 'Active Members' : 'ንቁ አባላት'; ?></span>
            </div>
            <div style="height: 270px; position: relative;">
                <?php if (empty($classLabels)): ?>
                    <div style="text-align: center; padding: 70px 20px; color: #888;">
                        <i class="bi bi-inbox" style="font-size: 2.5rem; opacity: 0.4;"></i>
                        <p style="margin-top: 8px;"><?php echo ($_lang === 'en') ? 'No grade level data available' : 'ምንም የክፍል ደረጃ ውሂብ አልተገኘም'; ?></p>
                    </div>
                <?php else: ?>
                    <canvas id="classChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Registrations & Recent Audit Log -->
    <div class="two-col-grid">
        <!-- Recent Registrations -->
        <div class="card-wb">
            <div class="card-wb-header">
                <h3>
                    <i class="bi bi-person-lines-fill text-warning" style="color:var(--wb-secondary) !important;"></i>
                    <span data-i18n="recent_registrations"><?php echo ($_lang === 'en') ? 'Recent Member Registrations' : 'የቅርብ ጊዜ አባላት ምዝገባ'; ?></span>
                </h3>
                <a href="members-list.php" style="color: var(--wb-secondary); font-size: 12.5px; font-weight: 600; text-decoration: none;" data-i18n="view_all">
                    <?php echo ($_lang === 'en') ? 'View All →' : 'ሁሉንም ይመልከቱ →'; ?>
                </a>
            </div>
            <div class="dash-table-wrap">
                <?php if (empty($recentMembers)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #888;">
                        <i class="bi bi-person-x" style="font-size: 2.2rem; opacity: 0.4;"></i>
                        <p style="margin-top: 6px;"><?php echo ($_lang === 'en') ? 'No members registered yet' : 'ምንም አባላት አልተመዘገቡም'; ?></p>
                    </div>
                <?php else: ?>
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th data-i18n="col_id"><?php echo ($_lang === 'en') ? 'Member ID' : 'መለያ ቁጥር'; ?></th>
                                <th data-i18n="col_fullname"><?php echo ($_lang === 'en') ? 'Full Name' : 'ሙሉ ስም'; ?></th>
                                <th data-i18n="col_dept"><?php echo ($_lang === 'en') ? 'Grade / Dept' : 'ክፍል'; ?></th>
                                <th data-i18n="col_reg_date"><?php echo ($_lang === 'en') ? 'Registered Date' : 'የተመዘገበበት ቀን'; ?></th>
                                <th data-i18n="col_status"><?php echo ($_lang === 'en') ? 'Status' : 'ሁኔታ'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMembers as $m): ?>
                                <?php
                                $statusClass = strtolower($m['status'] ?? 'active');
                                $initials = mb_substr(trim($m['full_name'] ?? 'WB'), 0, 2, 'UTF-8');
                                ?>
                                <tr onclick="location.href='member-profile.php?id=<?php echo urlencode($m['id']); ?>'">
                                    <td>
                                        <span class="badge-wb-id"><?php echo htmlspecialchars($m['id']); ?></span>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="avatar-circle">
                                                <?php if (!empty($m['photo_path'])): ?>
                                                    <img src="api/photo.php?id=<?php echo urlencode($m['id']); ?>" alt="Photo">
                                                <?php else: ?>
                                                    <span><?php echo htmlspecialchars($initials); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600; color: #222;"><?php echo htmlspecialchars($m['full_name']); ?></div>
                                                <?php if (!empty($m['christian_name'])): ?>
                                                    <div style="font-size: 11px; color: #777;"><?php echo htmlspecialchars($m['christian_name']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color: #555;">
                                        <?php echo htmlspecialchars($m['current_class'] ?? $m['department'] ?? '—'); ?>
                                    </td>
                                    <td style="color: #777; font-size: 11.5px;">
                                        <?php echo htmlspecialchars($m['registered_date'] ?? '—'); ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?php echo $statusClass; ?>">
                                            <?php echo htmlspecialchars($m['status'] ?? 'Active'); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Audit Log Activities -->
        <div class="card-wb">
            <div class="card-wb-header">
                <h3>
                    <i class="bi bi-journal-text text-warning" style="color:var(--wb-secondary) !important;"></i>
                    <span data-i18n="recent_audit"><?php echo ($_lang === 'en') ? 'Recent System Activities' : 'የቅርብ ጊዜ የሲስተም እንቅስቃሴዎች'; ?></span>
                </h3>
                <a href="hr-staff.php#audit" style="color: var(--wb-secondary); font-size: 12.5px; font-weight: 600; text-decoration: none;" data-i18n="audit_log_btn">
                    <?php echo ($_lang === 'en') ? 'Full Audit Log →' : 'ኦዲት መዝገብ →'; ?>
                </a>
            </div>
            <div class="timeline-wrap">
                <?php if (empty($auditLogs)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #888;">
                        <i class="bi bi-clock-history" style="font-size: 2.2rem; opacity: 0.4;"></i>
                        <p style="margin-top: 6px;"><?php echo ($_lang === 'en') ? 'No activity recorded yet' : 'ምንም እንቅስቃሴ አልተመዘገበም'; ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($auditLogs as $log): ?>
                        <div class="timeline-item">
                            <div class="timeline-header">
                                <span class="timeline-action">
                                    <i class="bi bi-check2-circle text-success me-1"></i>
                                    <?php echo htmlspecialchars($log['action_type']); ?>
                                </span>
                                <span class="timeline-time"><?php echo htmlspecialchars($log['timestamp_ec'] ?? ''); ?></span>
                            </div>
                            <div class="timeline-desc">
                                <?php echo htmlspecialchars($log['action_details'] ?? $log['action_type']); ?>
                            </div>
                            <div class="timeline-actor">
                                <i class="bi bi-person me-1"></i>By: <?php echo htmlspecialchars($log['actor_name'] ?? 'System'); ?>
                                <?php if (!empty($log['actor_role'])): ?>
                                    (<?php echo htmlspecialchars($log['actor_role']); ?>)
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- Chart.js Library & Initialization Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function() {
    var deptLabels  = <?php echo json_encode($deptLabels,  JSON_UNESCAPED_UNICODE); ?>;
    var deptValues  = <?php echo json_encode($deptValues); ?>;
    var classLabels = <?php echo json_encode($classLabels, JSON_UNESCAPED_UNICODE); ?>;
    var classValues = <?php echo json_encode($classValues); ?>;

    // Clean department labels (remove trailing " ክፍል" for concise x-axis)
    var cleanDeptLabels = deptLabels.map(function(l) {
        return l.replace(' ክፍል', '');
    });

    // Department Bar Chart
    var ctxDept = document.getElementById('deptChart');
    if (ctxDept && deptLabels.length > 0) {
        new Chart(ctxDept, {
            type: 'bar',
            data: {
                labels: cleanDeptLabels,
                datasets: [{
                    label: 'የአባላት ብዛት',
                    data: deptValues,
                    backgroundColor: '#8B4513',
                    hoverBackgroundColor: '#70360e',
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 26
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                return deptLabels[items[0].dataIndex] || '';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { family: 'Noto Sans Ethiopic, sans-serif', size: 11 } },
                        grid: { color: '#f0e9d8' }
                    },
                    x: {
                        ticks: { font: { family: 'Noto Sans Ethiopic, sans-serif', size: 10.5 } },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // Class Doughnut Chart
    var ctxClass = document.getElementById('classChart');
    if (ctxClass && classLabels.length > 0) {
        var churchPalette = ['#8B4513', '#E6C98E', '#5D4037', '#C89D54', '#A1662F', '#70360e', '#c5b496', '#3e2923'];
        new Chart(ctxClass, {
            type: 'doughnut',
            data: {
                labels: classLabels,
                datasets: [{
                    data: classValues,
                    backgroundColor: churchPalette,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { family: 'Noto Sans Ethiopic, sans-serif', size: 11 }
                        }
                    }
                }
            }
        });
    }
})();
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
