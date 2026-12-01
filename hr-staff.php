<?php
/**
 * Wuludebrihan Sunday School Management System
 * HR & Admin Management (የአስተዳዳሪ፣ HR እና ፈቃዶች አስተዳደር)
 * Official Ethiopian Orthodox Church Theme & Full RBAC Governance
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;
use App\Services\AuthService;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');
$lang    = $_SESSION['language'] ?? 'am';
$isEn    = ($lang === 'en');

$authSvc = new AuthService();
$authSvc->ensureVisitorsTable();

// ── 1. Fetch Administrator Account Info ──────────────────────────────────────
$admin = [];
try {
    $adminStmt = $db->query("SELECT * FROM admin_accounts LIMIT 1");
    $admin = $adminStmt->fetch() ?: [];
} catch (\Exception $e) {
    $admin = [];
}

// ── 2. Fetch HR Officers ─────────────────────────────────────────────────────
$hrOfficers = [];
try {
    $hrStmt = $db->query("SELECT * FROM hr_officers ORDER BY FIELD(status,'Active','Inactive'), full_name ASC");
    $hrOfficers = $hrStmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $hrOfficers = [];
}

// ── 2b. Fetch Visitor Accounts ───────────────────────────────────────────────
$visitors = [];
try {
    $vStmt = $db->query("SELECT * FROM visitors ORDER BY FIELD(status,'Active','Inactive'), full_name ASC");
    $visitors = $vStmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $visitors = [];
}
$totalVisitors    = count($visitors);
$activeVisitors   = count(array_filter($visitors, fn($v) => ($v['status'] ?? '') === 'Active'));
$inactiveVisitors = $totalVisitors - $activeVisitors;

// ── 3. Selected HR Officer & Permissions Matrix ──────────────────────────────
$selectedHrId = $_GET['hr_id'] ?? ($hrOfficers[0]['id'] ?? '');

$defaultPermissions = [
    'members.view'      => ['am' => 'የአባላት መዝገብ ማየት',            'en' => 'View Members List',          'icon' => 'bi-people',             'module' => 'የአባላት አስተዳደር', 'module_en' => 'Member Management'],
    'members.create'    => ['am' => 'አዲስ አባል መመዝገብ',            'en' => 'Register New Member',       'icon' => 'bi-person-plus',        'module' => 'የአባላት አስተዳደር', 'module_en' => 'Member Management'],
    'members.edit'      => ['am' => 'የአባላት መረጃ ማሻሻል',            'en' => 'Edit Member Information',    'icon' => 'bi-pencil-square',      'module' => 'የአባላት አስተዳደር', 'module_en' => 'Member Management'],
    'members.export'    => ['am' => 'የአባላት መረጃ ወደ Excel ማውጣት',    'en' => 'Export Members to Excel',    'icon' => 'bi-file-earmark-excel', 'module' => 'የአባላት አስተዳደር', 'module_en' => 'Member Management'],
    'leaves.view'       => ['am' => 'የፈቃድ ጥያቄዎችን ማየት',          'en' => 'View Leave Requests',        'icon' => 'bi-calendar-check',     'module' => 'የፈቃድ አስተዳደር', 'module_en' => 'Leave Management'],
    'leaves.approve'    => ['am' => 'ፈቃድ ማጽደቅ ወይም መከልከል',       'en' => 'Approve/Reject Leaves',      'icon' => 'bi-check2-circle',      'module' => 'የፈቃድ አስተዳደር', 'module_en' => 'Leave Management'],
    'documents.upload'  => ['am' => 'ሰነዶችን መስቀል',                'en' => 'Upload Documents',           'icon' => 'bi-cloud-arrow-up',     'module' => 'የሰነዶች ማዕከል',   'module_en' => 'Document Center'],
    'documents.download'=> ['am' => 'የአባላት ሰነዶችን ማውረድ',        'en' => 'Download Documents',         'icon' => 'bi-cloud-arrow-down',   'module' => 'የሰነዶች ማዕከል',   'module_en' => 'Document Center'],
    'reports.export'    => ['am' => 'ሪፖርቶችን ማመንጨት እና ማውጣት',    'en' => 'Export Analytics & Reports', 'icon' => 'bi-bar-chart-line',     'module' => 'የሪፖርት ማዕከል',   'module_en' => 'Reports Center'],
];

$permissions = [];
$selectedHr  = null;

if (!empty($hrOfficers)) {
    foreach ($hrOfficers as $h) {
        if ($h['id'] === $selectedHrId) {
            $selectedHr = $h;
            break;
        }
    }
    if (!$selectedHr) {
        $selectedHr = $hrOfficers[0];
        $selectedHrId = $selectedHr['id'];
    }
}

if ($selectedHrId) {
    try {
        $permsStmt = $db->prepare("SELECT * FROM hr_permissions WHERE hr_officer_id=? ORDER BY permission_key ASC");
        $permsStmt->execute([$selectedHrId]);
        $permissions = $permsStmt->fetchAll() ?: [];

        // Auto-seed missing defaults if any are missing
        $existingKeys = array_column($permissions, 'permission_key');
        $insertedAny  = false;
        foreach ($defaultPermissions as $k => $info) {
            if (!in_array($k, $existingKeys, true)) {
                try {
                    $ins = $db->prepare("INSERT INTO hr_permissions (hr_officer_id, permission_key, permission_label_am, permission_label_en, enabled) VALUES (?, ?, ?, ?, 0)");
                    $ins->execute([$selectedHrId, $k, $info['am'], $info['en']]);
                    $insertedAny = true;
                } catch (\Exception $e) {}
            }
        }
        if ($insertedAny) {
            $permsStmt = $db->prepare("SELECT * FROM hr_permissions WHERE hr_officer_id=? ORDER BY permission_key ASC");
            $permsStmt->execute([$selectedHrId]);
            $permissions = $permsStmt->fetchAll() ?: [];
        }
    } catch (\Exception $e) {
        $permissions = [];
    }
}

// ── 4. Audit Trail Logs ──────────────────────────────────────────────────────
$auditLogs = [];
try {
    $auditStmt = $db->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 60");
    $auditLogs = $auditStmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $auditLogs = [];
}

// ── 5. KPI Metrics ───────────────────────────────────────────────────────────
$totalHrCount   = count($hrOfficers);
$activeHrCount  = count(array_filter($hrOfficers, fn($x) => ($x['status'] ?? '') === 'Active'));
$inactiveHrCount= $totalHrCount - $activeHrCount;

$totalAuditCount = 0;
try {
    $totalAuditCount = (int)$db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
} catch (\Exception $e) {
    $totalAuditCount = count($auditLogs);
}

$activePermissionsCount = 0;
try {
    $activePermissionsCount = (int)$db->query("SELECT COUNT(*) FROM hr_permissions WHERE enabled = 1")->fetchColumn();
} catch (\Exception $e) {
    $activePermissionsCount = 0;
}

$pageVars = [
    'title'      => $isEn ? 'HR & Admin Management' : 'HR & Admin Management — አስተዳዳሪና ፈቃዶች',
    'activePage' => 'hrstaff',
];
include APP_DIR . '/views/layout.php';
?>

<!-- CDNs: Bootstrap Icons & Google Fonts -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & HR-STAFF GOVERNANCE STYLING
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
    --wb-success: #2e7d32;
    --wb-danger: #c62828;
}

body, .main-content {
    font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif !important;
}

/* ── Header Styling ──────────────────────────────────────────────────────── */
.hr-header-wrap {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 6px;
}
.hr-header-wrap h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
    line-height: 1.25;
}
.hr-header-wrap p {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.hr-header-btns {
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
    cursor: pointer;
}
.btn-wb-gold:hover {
    background-color: #dcbb78;
    color: var(--wb-dark);
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.btn-wb-primary {
    background-color: var(--wb-secondary);
    border: 1px solid var(--wb-secondary-hover);
    color: #ffffff;
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
    box-shadow: 0 2px 6px rgba(139,69,19,0.18);
    cursor: pointer;
}
.btn-wb-primary:hover {
    background-color: var(--wb-secondary-hover);
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(139,69,19,0.28);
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
    cursor: pointer;
}
.btn-wb-outline:hover {
    background-color: var(--wb-secondary);
    color: #ffffff;
    transform: translateY(-1px);
}

/* ── KPI Cards Grid ──────────────────────────────────────────────────────── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 992px) {
    .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 576px) {
    .kpi-grid { grid-template-columns: 1fr; }
}

.kpi-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    padding: 18px 20px;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    min-height: 120px;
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

/* ── Two Column Layout Grid ──────────────────────────────────────────────── */
.two-col-grid {
    display: grid;
    grid-template-columns: 5fr 7fr;
    gap: 20px;
    margin-bottom: 24px;
}
@media (max-width: 992px) {
    .two-col-grid { grid-template-columns: 1fr; }
}

/* ── Card Containers ─────────────────────────────────────────────────────── */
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
    padding-bottom: 12px;
    border-bottom: 1px solid #f0e9d8;
    flex-wrap: wrap;
    gap: 10px;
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
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}

/* ── Admin Profile Showcase ──────────────────────────────────────────────── */
.admin-profile-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 16px 12px;
    border-bottom: 1px dashed var(--wb-border);
    margin-bottom: 16px;
}
.admin-avatar-lg {
    width: 82px;
    height: 82px;
    background: linear-gradient(135deg, var(--wb-primary) 0%, #d8b368 100%);
    border: 3px solid #ffffff;
    box-shadow: 0 4px 12px rgba(139, 69, 19, 0.18);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    color: var(--wb-secondary);
    margin-bottom: 12px;
}
.admin-name-title {
    font-size: 18px;
    font-weight: 700;
    color: var(--wb-accent);
    margin-bottom: 3px;
}
.admin-role-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #efebe7;
    color: var(--wb-secondary);
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.admin-details-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 16px;
}
.admin-detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 9px 12px;
    background: #faf8f5;
    border-radius: 8px;
    font-size: 13px;
}
.admin-detail-item .lbl {
    color: #7d6b5c;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}
.admin-detail-item .val {
    font-weight: 600;
    color: var(--wb-accent);
}

.admin-notice-box {
    background: #fff9ea;
    border: 1px solid #fae6b2;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 12px;
    color: #795548;
    line-height: 1.45;
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 16px;
}

/* ── Table Styling ───────────────────────────────────────────────────────── */
.table-responsive-wb {
    overflow-x: auto;
    width: 100%;
}
.table-wb {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
}
.table-wb thead th {
    background-color: #f6efe0;
    color: var(--wb-accent);
    font-weight: 700;
    padding: 11px 12px;
    text-align: left;
    white-space: nowrap;
    border-bottom: 2px solid var(--wb-primary);
}
.table-wb tbody td {
    padding: 11px 12px;
    border-bottom: 1px solid #f2ece1;
    vertical-align: middle;
    color: var(--wb-dark);
}
.table-wb tbody tr:hover {
    background-color: #fcf9f2;
}

/* Row highlighting for selected HR */
.table-wb tbody tr.selected-hr-row {
    background-color: #faf2de !important;
    border-left: 3px solid var(--wb-secondary);
}

.avatar-circle-sm {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    margin-right: 8px;
    flex-shrink: 0;
}

/* Badges */
.badge-status {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}
.badge-status-active {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}
.badge-status-inactive {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.badge-tag {
    background: #f1ece4;
    color: var(--wb-accent);
    padding: 2px 7px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
}

/* ── Permissions Matrix Card ─────────────────────────────────────────────── */
.perm-officer-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #faf4e8;
    border: 1px solid #eed9b3;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 16px;
    flex-wrap: wrap;
    gap: 10px;
}
.perm-officer-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.perm-officer-avatar {
    width: 44px;
    height: 44px;
    background: var(--wb-secondary);
    color: #ffffff;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 700;
}

.perm-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 14px;
    border-bottom: 1px solid #f1ece4;
    transition: background 0.15s ease;
    border-radius: 8px;
}
.perm-item-row:hover {
    background: #fdfaf5;
}
.perm-item-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--wb-accent);
    display: flex;
    align-items: center;
    gap: 8px;
}
.perm-item-key {
    font-size: 11px;
    color: #8c7b6c;
    margin-left: 24px;
    display: block;
    font-family: monospace;
}

/* Custom Modern Toggle Switch */
.switch-wb {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
}
.switch-wb input {
    opacity: 0;
    width: 0;
    height: 0;
}
.slider-wb {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #d1c7bc;
    transition: .25s ease;
    border-radius: 24px;
}
.slider-wb:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .25s ease;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.25);
}
.switch-wb input:checked + .slider-wb {
    background-color: var(--wb-secondary);
}
.switch-wb input:checked + .slider-wb:before {
    transform: translateX(20px);
}
.switch-wb input:disabled + .slider-wb {
    opacity: 0.6;
    cursor: not-allowed;
}

/* ── Audit Logs Card ─────────────────────────────────────────────────────── */
.audit-filter-bar {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 14px;
    flex-wrap: wrap;
}
.search-input-wb {
    border: 1px solid var(--wb-border);
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 12.5px;
    flex: 1;
    min-width: 180px;
    outline: none;
    transition: border-color 0.2s;
}
.search-input-wb:focus {
    border-color: var(--wb-secondary);
}

.audit-table-scroll {
    max-height: 480px;
    overflow-y: auto;
}

/* ── Modal Dialogs ───────────────────────────────────────────────────────── */
.modal-wb-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(40, 20, 10, 0.55);
    backdrop-filter: blur(3px);
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.modal-wb-overlay.show {
    display: flex;
}
.modal-wb-box {
    background: #ffffff;
    width: 100%;
    max-width: 520px;
    border-radius: 14px;
    box-shadow: 0 12px 36px rgba(0,0,0,0.25);
    border: 1px solid var(--wb-border);
    overflow: hidden;
    animation: modalSlideIn 0.25s ease-out;
}
@keyframes modalSlideIn {
    from { transform: translateY(-16px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.modal-wb-header {
    background: linear-gradient(135deg, var(--wb-accent) 0%, #3e2923 100%);
    color: #ffffff;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 2px solid var(--wb-primary);
}
.modal-wb-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--wb-primary);
    display: flex;
    align-items: center;
    gap: 8px;
}
.modal-wb-close {
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 22px;
    cursor: pointer;
    line-height: 1;
    padding: 2px 6px;
    border-radius: 4px;
    transition: background 0.15s;
}
.modal-wb-close:hover {
    background: rgba(255,255,255,0.2);
}
.modal-wb-body {
    padding: 22px 24px;
}
.modal-wb-footer {
    padding: 14px 24px;
    background: #faf8f5;
    border-top: 1px solid var(--wb-border);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.form-group-wb {
    margin-bottom: 16px;
}
.form-group-wb label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--wb-accent);
    margin-bottom: 6px;
}
.form-group-wb label span.req {
    color: var(--wb-danger);
}
.form-control-wb {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    font-size: 13px;
    font-family: inherit;
    transition: border-color 0.2s;
    background: #ffffff;
    box-sizing: border-box;
}
.form-control-wb:focus {
    outline: none;
    border-color: var(--wb-secondary);
    box-shadow: 0 0 0 3px rgba(139,69,19,0.12);
}

/* ── Toast Feedback System ───────────────────────────────────────────────── */
#toastBox {
    position: fixed;
    top: 24px;
    right: 24px;
    z-index: 100000;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.toast-msg {
    padding: 12px 18px;
    border-radius: 10px;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    box-shadow: 0 6px 18px rgba(0,0,0,0.18);
    display: flex;
    align-items: center;
    gap: 10px;
    animation: toastIn 0.25s ease-out;
}
.toast-msg.success { background: #2e7d32; }
.toast-msg.error   { background: #c62828; }
.toast-msg.info    { background: #1976d2; }
@keyframes toastIn {
    from { transform: translateX(40px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>

<!-- Floating Toast Notification Box -->
<div id="toastBox"></div>

<!-- ── PAGE HEADER ──────────────────────────────────────────────────────── -->
<div class="hr-header-wrap">
    <div>
        <h2><i class="bi bi-shield-lock-fill" style="color:var(--wb-secondary); margin-right:6px;"></i> <span data-i18n="perm_title"><?php echo $isEn ? 'Administrator, HR & Permissions' : 'አስተዳዳሪ፣ HR እና ፈቃዶች አስተዳደር'; ?></span></h2>
        <p data-i18n="perm_subtitle"><?php echo $isEn ? 'The administrator manages their profile, HR officers, role permissions, and the immutable audit log' : 'ዋና አስተዳዳሪው ስሙን፣ የሰው ኃይል (HR) ባለሙያዎችን፣ የሥራ ፈቃዶችን (RBAC) እና የማይለወጥ የኦዲት መዝገብን ያስተዳድራል'; ?></p>
    </div>
    <div class="hr-header-btns">
        <?php if ($isAdmin): ?>
            <button class="btn-wb-primary" onclick="openAddHrModal()">
                <i class="bi bi-person-plus-fill"></i> <span data-i18n="btn_add_hr"><?php echo $isEn ? '+ Add HR Officer' : '+ አዲስ HR ጨምር'; ?></span>
            </button>
            <button class="btn-wb-outline" onclick="openAddVisitorModal()">
                <i class="bi bi-eye-fill"></i> <span><?php echo $isEn ? '+ Add Visitor' : '+ አዲስ ጎብኚ (Visitor)'; ?></span>
            </button>
            <button class="btn-wb-gold" onclick="openEditAdminModal()">
                <i class="bi bi-pencil-fill"></i> <span data-i18n="btn_edit_own_profile"><?php echo $isEn ? 'Edit My Info' : 'መረጃዬን አስተካክል'; ?></span>
            </button>
        <?php endif; ?>
        <a href="#auditSection" class="btn-wb-outline">
            <i class="bi bi-journal-text"></i> <?php echo $isEn ? 'Audit Log' : 'ኦዲት መዝገብ'; ?>
        </a>
    </div>
</div>

<!-- ── SECURITY / ACCESS BANNER ─────────────────────────────────────────── -->
<div style="margin-bottom:22px;">
    <?php if ($isAdmin): ?>
        <div style="background:#f9f5ed; border:1px solid #ebd9b5; border-radius:10px; padding:12px 16px; display:flex; align-items:center; gap:12px; font-size:13px; color:#5d4037;">
            <div style="width:34px; height:34px; border-radius:50%; background:var(--wb-primary); color:var(--wb-secondary); display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <strong><?php echo $isEn ? 'Super Admin mode is active:' : 'የዋና አስተዳዳሪ ሁነታ (Super Admin Mode) ተከፍቷል:'; ?></strong> <?php echo $isEn ? 'You have full system authority. You can create and deactivate HR accounts and adjust each officer’s permissions.' : 'እርስዎ የሲስተሙ ሙሉ ባለስልጣን ነዎት። የHR መለያዎችን መፍጠር፣ ማሰናበት፣ እና የእያንዳንዱን ሰራተኛ ፈቃድ በነፃነት ማስተካከል ይችላሉ።'; ?>
            </div>
        </div>
    <?php else: ?>
        <div style="background:#fff3e0; border:1px solid #ffe0b2; border-radius:10px; padding:12px 16px; display:flex; align-items:center; gap:12px; font-size:13px; color:#e65100;">
            <div style="width:34px; height:34px; border-radius:50%; background:#ffb74d; color:#ffffff; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                <i class="bi bi-lock-fill"></i>
            </div>
            <div>
                <strong><?php echo $isEn ? 'Read-only mode:' : 'የተገደበ እይታ (Read-Only Mode):'; ?></strong> <?php echo $isEn ? 'This page is managed by the Administrator only. You can view the information, but you cannot change it.' : 'ይህ ገጽ በዋና አስተዳዳሪ (Administrator) ብቻ የሚተዳደር ነው። እርስዎ መረጃዎችን የማየት ብቻ ፈቃድ አልዎት።'; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ── KPI METRICS CARDS (4 Cards Grid) ─────────────────────────────────── -->
<div class="kpi-grid">
    <!-- Card 1: Admin Profile -->
    <div class="kpi-card" style="border-left: 4px solid var(--wb-secondary);">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Chief Administrator' : 'ዋና አስተዳዳሪ'; ?></div>
                <div class="kpi-num" style="color:var(--wb-secondary);"><?php echo $isEn ? '1 active' : '1 ንቁ'; ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#efebe7; color:var(--wb-secondary);">
                <i class="bi bi-shield-shaded"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#7d6b5c;">
            <i class="bi bi-person-check"></i> <?php echo htmlspecialchars($admin['full_name'] ?? '—'); ?>
        </div>
    </div>

    <!-- Card 2: HR Officers -->
    <div class="kpi-card" style="border-left: 4px solid #1976d2;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'HR Officers' : 'የHR ባለሙያዎች'; ?></div>
                <div class="kpi-num" style="color:#1976d2;"><?php echo $totalHrCount; ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#e3f2fd; color:#1976d2;">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#1565c0;">
            <span><i class="bi bi-check-circle-fill"></i> <?php echo $activeHrCount; ?> <?php echo $isEn ? 'active' : 'ንቁ'; ?></span>
            <span style="margin: 0 4px;">•</span>
            <span style="color:#757575;"><?php echo $inactiveHrCount; ?> <?php echo $isEn ? 'inactive' : 'ያረፉ'; ?></span>
        </div>
    </div>

    <!-- Card 3: Active Grants -->
    <div class="kpi-card" style="border-left: 4px solid #b78103;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Granted Permissions (RBAC)' : 'የተሰጡ ፈቃዶች (RBAC)'; ?></div>
                <div class="kpi-num" style="color:#b78103;"><?php echo $activePermissionsCount; ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#fff8e1; color:#b78103;">
                <i class="bi bi-key-fill"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#8d6e63;">
            <i class="bi bi-sliders"></i> Granular Role-Based Access
        </div>
    </div>

    <!-- Card 4: Audit Logs -->
    <div class="kpi-card" style="border-left: 4px solid #2e7d32;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Audit Records' : 'የኦዲት መዝገቦች'; ?></div>
                <div class="kpi-num" style="color:#2e7d32;"><?php echo number_format($totalAuditCount); ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#e8f5e9; color:#2e7d32;">
                <i class="bi bi-journal-check"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#2e7d32;">
            <i class="bi bi-lock"></i> Append-Only Immutable
        </div>
    </div>
</div>

<!-- ── ROW 1: Administrator Profile & HR Officers Directory ─────────────── -->
<div class="two-col-grid">
    <!-- Left: Administrator Profile Card -->
    <div class="card-wb">
        <div class="card-wb-header">
            <h3><i class="bi bi-person-badge-fill" style="color:var(--wb-secondary);"></i> <?php echo $isEn ? 'Administrator Profile' : 'የዋና አስተዳዳሪ መረጃ'; ?></h3>
            <span class="card-wb-badge"><i class="bi bi-patch-check-fill"></i> SUPER_ADMIN</span>
        </div>

        <div class="admin-profile-box">
            <div class="admin-avatar-lg">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="admin-name-title"><?php echo htmlspecialchars($admin['full_name'] ?? '—'); ?></div>
            <div class="admin-role-badge">
                <i class="bi bi-shield-fill-check"></i> <?php echo htmlspecialchars($admin['title'] ?? ($isEn ? 'System Administrator' : 'ዋና የሲስተም አስተዳዳሪ')); ?>
            </div>
        </div>

        <div class="admin-details-list">
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-telephone-fill"></i> <?php echo $isEn ? 'Phone:' : 'ስልክ ቁጥር:'; ?></span>
                <span class="val">
                    <a href="tel:<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>" style="color:var(--wb-secondary); text-decoration:none; font-weight:700;">
                        <?php echo htmlspecialchars($admin['phone'] ?? '—'); ?>
                    </a>
                </span>
            </div>
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-envelope-fill"></i> <?php echo $isEn ? 'Username (Email):' : 'መለያ (ኢሜይል):'; ?></span>
                <span class="val" style="font-family:monospace; font-size:12px;"><?php echo htmlspecialchars($admin['email'] ?? '—'); ?></span>
            </div>
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-lock-fill"></i> <?php echo $isEn ? 'Password:' : 'ይለፍ ቃል:'; ?></span>
                <span class="val" style="letter-spacing:3px; font-size:14px; color:#8c7b6c;">••••••••••••</span>
            </div>
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-key-fill"></i> <?php echo $isEn ? 'Access level:' : 'የፈቃድ ደረጃ:'; ?></span>
                <span class="val" style="color:#2e7d32;"><i class="bi bi-check-all"></i> <?php echo $isEn ? 'Full system access (Root)' : 'ሙሉ የስርዓት ፈቃድ (Root)'; ?></span>
            </div>
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-building"></i> <?php echo $isEn ? 'Scope:' : 'የኃላፊነት ወሰን:'; ?></span>
                <span class="val"><?php echo $isEn ? 'Sunday School-wide' : 'ሰንበት ትምህርት ቤት አቀፍ'; ?></span>
            </div>
            <div class="admin-detail-item">
                <span class="lbl"><i class="bi bi-clock-history"></i> <?php echo $isEn ? 'Last updated:' : 'የመጨረሻ ማሻሻያ:'; ?></span>
                <span class="val" style="font-size:11.5px; color:#7d6b5c;">
                    <?php echo htmlspecialchars(substr($admin['updated_at'] ?? $admin['created_at'] ?? '—', 0, 16)); ?>
                </span>
            </div>
        </div>

        <div class="admin-notice-box">
            <i class="bi bi-info-circle-fill" style="font-size:16px; color:#b78103; flex-shrink:0; margin-top:2px;"></i>
            <div data-i18n="admin_profile_sync_note"><?php echo $isEn ? 'This name and phone number appear on registration forms, the approval center, and the audit log.' : 'ይህ ስም እና ስልክ ቁጥር በአባላት ምዝገባ ቅጽ፣ በማጽደቂያ ማዕከል እና በኦዲት መዝገብ ላይ በይፋ የሚታዩ ናቸው።'; ?></div>
        </div>

        <?php if ($isAdmin): ?>
            <button class="btn-wb-gold" style="width:100%; justify-content:center;" onclick="openEditAdminModal()">
                <i class="bi bi-pencil-square"></i> <?php echo $isEn ? 'Edit my administrator profile' : 'የአስተዳዳሪ መረጃዬን አስተካክል'; ?>
            </button>
            <button class="btn-wb-outline" style="width:100%; justify-content:center; margin-top:8px;" onclick="openChangeAdminPasswordModal()">
                <i class="bi bi-shield-lock-fill"></i> <?php echo $isEn ? 'Change my password' : 'ይለፍ ቃሌን ቀይር'; ?>
            </button>
        <?php endif; ?>
    </div>

    <!-- Right: HR Officers Directory Card -->
    <div class="card-wb">
        <div class="card-wb-header">
            <h3>
                <i class="bi bi-people-fill" style="color:var(--wb-secondary);"></i> <span data-i18n="hr_mgmt_title"><?php echo $isEn ? 'HR Officers' : 'የሰው ኃይል ባለሙያዎች (HR Officers)'; ?></span>
                <span class="badge-tag"><?php echo count($hrOfficers); ?> <?php echo $isEn ? 'officers' : 'ባለሙያዎች'; ?></span>
            </h3>
            <?php if ($isAdmin): ?>
                <button class="btn-wb-primary btn-sm" onclick="openAddHrModal()">
                    <i class="bi bi-person-plus-fill"></i> <?php echo $isEn ? '+ New HR' : '+ አዲስ HR'; ?>
                </button>
            <?php endif; ?>
        </div>

        <!-- Quick Search Filter for HR Officers -->
        <div style="margin-bottom:14px;">
            <input type="text" id="hrSearchInput" class="search-input-wb" placeholder="<?php echo $isEn ? 'Search by name, phone, or department...' : '🔍 በስም፣ ስልክ ወይም በክፍል ፈልግ...'; ?>" onkeyup="filterHrTable()">
        </div>

        <?php if (empty($hrOfficers)): ?>
            <div style="text-align:center; padding:36px 16px; color:#8c7b6c;">
                <i class="bi bi-person-x" style="font-size:38px; color:#d1c7bc; display:block; margin-bottom:8px;"></i>
                <div style="font-weight:600; font-size:14px;"><?php echo $isEn ? 'No HR officers are registered' : 'ምንም የHR ባለሙያዎች አልተመዘገቡም'; ?></div>
                <p style="font-size:12px; margin-top:4px;"><?php echo $isEn ? 'Use the “+ New HR” button above to add an officer.' : 'አዲስ HR ባለሙያ ለመጨመር ከላይ ያለውን "+ አዲስ HR" ቁልፍ ይጫኑ።'; ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive-wb">
                <table class="table-wb" id="hrTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th data-i18n="col_hr_name"><?php echo $isEn ? 'HR Officer' : 'የHR ባለሙያ'; ?></th>
                            <th><?php echo $isEn ? 'Username (Email)' : 'መለያ (ኢሜይል)'; ?></th>
                            <th><?php echo $isEn ? 'Password' : 'ይለፍ ቃል'; ?></th>
                            <th data-i18n="col_hr_dept"><?php echo $isEn ? 'Department' : 'ክፍል'; ?></th>
                            <th data-i18n="col_status"><?php echo $isEn ? 'Status' : 'ሁኔታ'; ?></th>
                            <th><?php echo $isEn ? 'Permissions' : 'ፈቃዶች'; ?></th>
                            <?php if ($isAdmin): ?><th><?php echo $isEn ? 'Actions' : 'ተግባሮች'; ?></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($hrOfficers as $hr): 
                            $isSelected = ($hr['id'] === $selectedHrId);
                            $initial = mb_substr($hr['full_name'], 0, 1, 'UTF-8');
                        ?>
                            <tr class="<?php echo $isSelected ? 'selected-hr-row' : ''; ?>" data-search="<?php echo htmlspecialchars(strtolower($hr['full_name'] . ' ' . $hr['phone'] . ' ' . $hr['department'] . ' ' . ($hr['email'] ?? ''))); ?>">
                                <td style="font-weight:600; color:#8c7b6c;"><?php echo $i++; ?></td>
                                <td>
                                    <div style="display:flex; align-items:center;">
                                        <div class="avatar-circle-sm"><?php echo htmlspecialchars($initial); ?></div>
                                        <div>
                                            <strong style="color:var(--wb-accent); display:block; font-size:13px;"><?php echo htmlspecialchars($hr['full_name']); ?></strong>
                                            <span style="font-size:11px; color:#8c7b6c;"><i class="bi bi-telephone" style="font-size:10px;"></i> <?php echo htmlspecialchars($hr['phone'] ?? '—'); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <!-- Username (email) column -->
                                <td>
                                    <?php if (!empty($hr['email'])): ?>
                                        <span style="font-family:monospace; font-size:11.5px; color:var(--wb-accent);">
                                            <i class="bi bi-envelope" style="color:#1976d2; margin-right:3px;"></i>
                                            <?php echo htmlspecialchars($hr['email']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:11px; color:#c62828; font-style:italic;">
                                            <i class="bi bi-exclamation-triangle-fill"></i>
                                            <?php echo $isEn ? 'Not set' : 'አልተቀመጠም'; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <!-- Password column — always masked, never shows the hash -->
                                <td>
                                    <?php if (!empty($hr['password_hash'])): ?>
                                        <span style="letter-spacing:3px; font-size:13px; color:#8c7b6c;" title="<?php echo $isEn ? 'Password is set (hidden for security)' : 'ይለፍ ቃሉ ተቀምጧል (ለደህንነት ደብቅ)'; ?>">
                                            ••••••••••••
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:11px; color:#c62828; font-style:italic;">
                                            <i class="bi bi-exclamation-triangle-fill"></i>
                                            <?php echo $isEn ? 'No password' : 'ይለፍ ቃል የለም'; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge-tag"><?php echo htmlspecialchars($hr['department'] ?: 'HR Staff'); ?></span>
                                </td>
                                <td>
                                    <?php if ($hr['status'] === 'Active'): ?>
                                        <span class="badge-status badge-status-active"><i class="bi bi-check-circle-fill"></i> Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-status-inactive"><i class="bi bi-x-circle-fill"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?hr_id=<?php echo urlencode($hr['id']); ?>#permissionsSection" 
                                       class="<?php echo $isSelected ? 'btn-wb-primary' : 'btn-wb-outline'; ?>" 
                                       style="padding:4px 10px; font-size:11.5px; border-radius:6px;">
                                        <i class="bi bi-key-fill"></i> <?php echo $isSelected ? ($isEn ? 'Editing' : 'ፈቃድ ላይ') : ($isEn ? 'Permissions' : 'ፈቃዶች'); ?>
                                    </a>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <!-- Edit profile + credentials -->
                                            <button class="btn btn-sm" 
                                                    style="background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9; border-radius:6px; padding:4px 8px;" 
                                                    title="<?php echo $isEn ? 'Edit profile & credentials' : 'መረጃ እና ምስጢር ቁጥር አስተካክል'; ?>"
                                                    onclick="openEditHrModal(
                                                        '<?php echo htmlspecialchars($hr['id']); ?>',
                                                        '<?php echo htmlspecialchars(addslashes($hr['full_name'])); ?>',
                                                        '<?php echo htmlspecialchars(addslashes($hr['phone'] ?? '')); ?>',
                                                        '<?php echo htmlspecialchars(addslashes($hr['email'] ?? '')); ?>',
                                                        '<?php echo htmlspecialchars(addslashes($hr['department'] ?? '')); ?>'
                                                    )">
                                                <i class="bi bi-pencil-fill"></i>
                                            </button>
                                            <!-- Delete / deactivate -->
                                            <button class="btn btn-sm" style="background:#fce4e4; color:#c62828; border:1px solid #f8b4b4; border-radius:6px; padding:4px 8px;" 
                                                    title="<?php echo $isEn ? 'Remove or deactivate officer' : 'ባለሙያውን ሰርዝ / አቦዝን'; ?>" onclick="deleteHr('<?php echo htmlspecialchars($hr['id']); ?>', '<?php echo htmlspecialchars(addslashes($hr['full_name'])); ?>')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── ROW 1.5: VISITOR ACCOUNTS & ATTENDANCE ACTIVITY CONTROL (ADMIN CONTROLLED) ── -->
<div class="card-wb" id="visitorsSection" style="margin-bottom:24px;">
    <div class="card-wb-header">
        <h3>
            <i class="bi bi-person-workspace" style="color:#0f766e;"></i>
            <span><?php echo $isEn ? 'Visitor Accounts & Attendance Activity Control' : 'የጎብኚዎች (Visitors) መለያ እና የአቴንዳንስ እንቅስቃሴ ቁጥጥር'; ?></span>
            <span class="badge-tag" style="background:#d1fae5; color:#065f46;"><?php echo $activeVisitors; ?> <?php echo $isEn ? 'active' : 'ንቁ'; ?> / <?php echo $totalVisitors; ?></span>
        </h3>
        <?php if ($isAdmin): ?>
            <button class="btn-wb-primary btn-sm" onclick="openAddVisitorModal()">
                <i class="bi bi-plus-circle-fill"></i> <?php echo $isEn ? '+ New Visitor' : '+ አዲስ ጎብኚ'; ?>
            </button>
        <?php endif; ?>
    </div>

    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px 14px; font-size:12px; color:#166534; margin-bottom:14px; display:flex; align-items:center; gap:8px;">
        <i class="bi bi-info-circle-fill fs-6"></i>
        <span>
            <?php echo $isEn
                ? 'Visitors can ONLY view attendance profiles and download/print attendance reports on the Attendance page. They cannot mark or change attendance. Admin sets username, password, active status, and allowed activities below.'
                : 'ጎብኚዎች (Visitors) በአቴንዳንስ ገጽ ላይ የአቴንዳንስ ፕሮፋይል ማየት እና ሪፖርት ማውረድ ብቻ ይችላሉ፤ አቴንዳንስ መሙላት ወይም መቀየር አይችሉም። መለያ ስም፣ ይለፍ ቃል እና ሁሉንም እንቅስቃሴዎች ዋና አስተዳዳሪው ከዚህ በታች ይቆጣጠራል።'; ?>
        </span>
    </div>

    <div style="margin-bottom:14px;">
        <input type="text" id="visitorSearchInput" class="search-input-wb" placeholder="<?php echo $isEn ? 'Search visitors by name, username, phone...' : '🔍 ጎብኚ በስም፣ መለያ ስም ወይም ስልክ ፈልግ...'; ?>" onkeyup="filterVisitorTable()">
    </div>

    <?php if (empty($visitors)): ?>
        <div style="text-align:center; padding:32px 16px; color:#8c7b6c;">
            <i class="bi bi-eye-slash" style="font-size:36px; color:#d1c7bc; display:block; margin-bottom:8px;"></i>
            <div style="font-weight:600; font-size:14px;"><?php echo $isEn ? 'No Visitor accounts created yet' : 'ምንም የጎብኚ (Visitor) መለያ አልተፈጠረም'; ?></div>
            <p style="font-size:12px; margin-top:4px;"><?php echo $isEn ? 'Click "+ New Visitor" to create a visitor username and password.' : 'መለያ ስም እና ይለፍ ቃል ለመስጠት "+ አዲስ ጎብኚ" የሚለውን ይጫኑ።'; ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive-wb">
            <table class="table-wb" id="visitorTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php echo $isEn ? 'Visitor Name' : 'የጎብኚ ስም'; ?></th>
                        <th><?php echo $isEn ? 'Username' : 'መለያ ስም (Username)'; ?></th>
                        <th><?php echo $isEn ? 'Password' : 'ይለፍ ቃል'; ?></th>
                        <th><?php echo $isEn ? 'Active Status' : 'የመለያ ሁኔታ'; ?></th>
                        <th><?php echo $isEn ? 'View Attendance Profile' : 'አቴንዳንስ ፕሮፋይል እይታ'; ?></th>
                        <th><?php echo $isEn ? 'Download Report' : 'ሪፖርት ማውረድ'; ?></th>
                        <th><?php echo $isEn ? 'Last Login' : 'መጨረሻ የገቡበት'; ?></th>
                        <?php if ($isAdmin): ?><th><?php echo $isEn ? 'Actions' : 'ተግባራት'; ?></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $vi = 1; foreach ($visitors as $v):
                        $vActive = ($v['status'] === 'Active');
                        $vCanView = !empty($v['can_view_attendance']);
                        $vCanDl   = !empty($v['can_download_report']);
                    ?>
                        <tr data-search="<?php echo htmlspecialchars(strtolower($v['full_name'] . ' ' . $v['username'] . ' ' . ($v['phone'] ?? '') . ' ' . ($v['notes'] ?? ''))); ?>">
                            <td style="font-weight:600; color:#8c7b6c;"><?php echo $vi++; ?></td>
                            <td>
                                <strong style="color:var(--wb-accent); display:block; font-size:13px;"><?php echo htmlspecialchars($v['full_name']); ?></strong>
                                <?php if (!empty($v['phone'])): ?>
                                    <span style="font-size:11px; color:#8c7b6c;"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($v['phone']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($v['notes'])): ?>
                                    <div style="font-size:11px; color:#6b5744;"><?php echo htmlspecialchars($v['notes']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-family:monospace; font-size:12px; font-weight:700; color:#0f766e;">
                                    <i class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars($v['username']); ?>
                                </span>
                            </td>
                            <td>
                                <span style="letter-spacing:3px; font-size:13px; color:#8c7b6c;">••••••••</span>
                            </td>
                            <td>
                                <?php if ($isAdmin): ?>
                                    <label class="switch-wb" title="<?php echo $isEn ? 'Activate / Deactivate Visitor' : 'አንቃ / አቦዝን'; ?>">
                                        <input type="checkbox" <?php echo $vActive ? 'checked' : ''; ?>
                                               onchange="toggleVisitorControl('<?php echo htmlspecialchars($v['id']); ?>', 'status', this.checked ? 'Active' : 'Inactive', this)">
                                        <span class="slider-wb"></span>
                                    </label>
                                    <span class="badge-status <?php echo $vActive ? 'badge-status-active' : 'badge-status-inactive'; ?> ms-1">
                                        <?php echo $vActive ? 'Active' : 'Inactive'; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status <?php echo $vActive ? 'badge-status-active' : 'badge-status-inactive'; ?>">
                                        <?php echo $vActive ? 'Active' : 'Inactive'; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <label class="switch-wb">
                                    <input type="checkbox" <?php echo $vCanView ? 'checked' : ''; ?> <?php echo $isAdmin ? '' : 'disabled'; ?>
                                           onchange="toggleVisitorControl('<?php echo htmlspecialchars($v['id']); ?>', 'can_view_attendance', this.checked ? 1 : 0, this)">
                                    <span class="slider-wb"></span>
                                </label>
                            </td>
                            <td>
                                <label class="switch-wb">
                                    <input type="checkbox" <?php echo $vCanDl ? 'checked' : ''; ?> <?php echo $isAdmin ? '' : 'disabled'; ?>
                                           onchange="toggleVisitorControl('<?php echo htmlspecialchars($v['id']); ?>', 'can_download_report', this.checked ? 1 : 0, this)">
                                    <span class="slider-wb"></span>
                                </label>
                            </td>
                            <td style="font-size:11.5px; color:#7d6b5c; white-space:nowrap;">
                                <?php echo !empty($v['last_login_at']) ? htmlspecialchars(substr($v['last_login_at'], 0, 16)) : ($isEn ? 'Never' : 'ገና አልገቡም'); ?>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td>
                                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                        <button class="btn btn-sm" style="background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9; border-radius:6px; padding:4px 8px;"
                                                title="<?php echo $isEn ? 'Edit Visitor' : 'አስተካክል'; ?>"
                                                onclick='openEditVisitorModal(<?php echo json_encode([
                                                    "id" => $v["id"],
                                                    "full_name" => $v["full_name"],
                                                    "username" => $v["username"],
                                                    "phone" => $v["phone"] ?? "",
                                                    "notes" => $v["notes"] ?? "",
                                                    "status" => $v["status"],
                                                    "can_view_attendance" => (int)$v["can_view_attendance"],
                                                    "can_download_report" => (int)$v["can_download_report"],
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <button class="btn btn-sm" style="background:#fff8e1; color:#b78103; border:1px solid #fde68a; border-radius:6px; padding:4px 8px;"
                                                title="<?php echo $isEn ? 'Reset Password' : 'ይለፍ ቃል ቀይር'; ?>"
                                                onclick='openResetVisitorPasswordModal(<?php echo json_encode($v["id"]); ?>, <?php echo json_encode($v["full_name"]); ?>)'>
                                            <i class="bi bi-key-fill"></i>
                                        </button>
                                        <button class="btn btn-sm" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; border-radius:6px; padding:4px 8px;"
                                                title="<?php echo $isEn ? 'View Visitor Activity Log' : 'የጎብኚውን እንቅስቃሴ እይ'; ?>"
                                                onclick='viewVisitorActivity(<?php echo json_encode($v["full_name"]); ?>)'>
                                            <i class="bi bi-activity"></i>
                                        </button>
                                        <button class="btn btn-sm" style="background:#fce4e4; color:#c62828; border:1px solid #f8b4b4; border-radius:6px; padding:4px 8px;"
                                                title="<?php echo $isEn ? 'Delete Visitor' : 'ሰርዝ'; ?>"
                                                onclick='deleteVisitor(<?php echo json_encode($v["id"]); ?>, <?php echo json_encode($v["full_name"]); ?>)'>
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ── ROW 2: RBAC Permissions Matrix & Append-Only Audit Trail ─────────── -->
<div class="two-col-grid" id="permissionsSection">
    <!-- Left: RBAC Permissions Matrix Card -->
    <div class="card-wb">
        <div class="card-wb-header">
            <h3><i class="bi bi-key-fill" style="color:var(--wb-secondary);"></i> <span data-i18n="rbac_matrix_title"><?php echo $isEn ? 'Permission Matrix (RBAC)' : 'የፈቃዶች ማትሪክስ (RBAC Matrix)'; ?></span></h3>
            <span class="card-wb-badge"><i class="bi bi-sliders"></i> Role Permissions</span>
        </div>

        <?php if ($selectedHr): ?>
            <!-- Selected HR Officer Banner -->
            <div class="perm-officer-banner">
                <div class="perm-officer-info">
                    <div class="perm-officer-avatar">
                        <?php echo htmlspecialchars(mb_substr($selectedHr['full_name'], 0, 1, 'UTF-8')); ?>
                    </div>
                    <div>
                        <div style="font-size:14px; font-weight:700; color:var(--wb-accent);"><?php echo htmlspecialchars($selectedHr['full_name']); ?></div>
                        <div style="font-size:12px; color:#7d6b5c;">
                            <span><i class="bi bi-briefcase"></i> <?php echo htmlspecialchars($selectedHr['department'] ?: ($isEn ? 'Human Resources' : 'የሰው ኃይል')); ?></span>
                            <span style="margin: 0 4px;">•</span>
                            <span><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($selectedHr['phone'] ?? ''); ?></span>
                        </div>
                    </div>
                </div>
                <div>
                    <?php if ($selectedHr['status'] === 'Active'): ?>
                        <span class="badge-status badge-status-active"><i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Active account' : 'ንቁ መለያ'; ?></span>
                    <?php else: ?>
                        <span class="badge-status badge-status-inactive"><i class="bi bi-x-circle-fill"></i> <?php echo $isEn ? 'Suspended' : 'የታገደ'; ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isAdmin): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding:0 4px;">
                    <span style="font-size:12px; color:#8c7b6c;"><?php echo $isEn ? 'Change all at once:' : 'በአንድ ጊዜ ሁሉንም ለመቀየር:'; ?></span>
                    <div style="display:flex; gap:6px;">
                        <button class="btn btn-sm btn-outline" style="font-size:11px; padding:3px 8px;" onclick="batchTogglePerms('<?php echo htmlspecialchars($selectedHr['id']); ?>', 1)">
                            <i class="bi bi-check-all"></i> <?php echo $isEn ? 'Allow all' : 'ሁሉንም ፍቀድ'; ?>
                        </button>
                        <button class="btn btn-sm btn-outline" style="font-size:11px; padding:3px 8px; color:#c62828; border-color:#c62828;" onclick="batchTogglePerms('<?php echo htmlspecialchars($selectedHr['id']); ?>', 0)">
                            <i class="bi bi-x-lg"></i> <?php echo $isEn ? 'Deny all' : 'ሁሉንም ከልክል'; ?>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Permissions Item List -->
            <div style="display:flex; flex-direction:column; gap:4px;">
                <?php foreach ($permissions as $p): 
                    $pKey = $p['permission_key'];
                    $info = $defaultPermissions[$pKey] ?? ['am' => $p['permission_label_am'] ?: $pKey, 'en' => $p['permission_label_en'] ?: '', 'icon' => 'bi-shield-check'];
                    $isEnabled = (bool)($p['enabled'] ?? 0);
                    $permPrimary = $isEn ? ($p['permission_label_en'] ?: $info['en']) : ($p['permission_label_am'] ?: $info['am']);
                    $permSecondary = $isEn ? ($p['permission_label_am'] ?: $info['am']) : ($p['permission_label_en'] ?: $info['en']);
                ?>
                    <div class="perm-item-row" id="row_perm_<?php echo htmlspecialchars(str_replace('.', '_', $pKey)); ?>">
                        <div>
                            <div class="perm-item-title">
                                <i class="<?php echo htmlspecialchars($info['icon']); ?>" style="color:var(--wb-secondary); font-size:14px;"></i>
                                <?php echo htmlspecialchars($permPrimary); ?>
                            </div>
                            <span class="perm-item-key"><?php echo htmlspecialchars($pKey); ?> — <?php echo htmlspecialchars($permSecondary); ?></span>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span id="badge_perm_<?php echo htmlspecialchars(str_replace('.', '_', $pKey)); ?>" class="badge-status <?php echo $isEnabled ? 'badge-status-active' : 'badge-status-inactive'; ?>">
                                <?php echo $isEnabled ? ($isEn ? 'Allowed' : 'ፈቃድ አለው') : ($isEn ? 'Denied' : 'ተከልክሏል'); ?>
                            </span>

                            <?php if ($isAdmin): ?>
                                <label class="switch-wb">
                                    <input type="checkbox" <?php echo $isEnabled ? 'checked' : ''; ?>
                                           onchange="togglePerm('<?php echo htmlspecialchars($selectedHr['id']); ?>', '<?php echo htmlspecialchars($pKey); ?>', this)">
                                    <span class="slider-wb"></span>
                                </label>
                            <?php else: ?>
                                <label class="switch-wb">
                                    <input type="checkbox" <?php echo $isEnabled ? 'checked' : ''; ?> disabled>
                                    <span class="slider-wb"></span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:14px; font-size:11.5px; color:#8c7b6c; background:#faf8f5; padding:8px 12px; border-radius:6px; border:1px solid #ebd9b5;">
                <i class="bi bi-lightning-charge-fill" style="color:#b78103;"></i>
                <?php echo $isEn ? 'Permission changes take effect immediately. The officer does not need to sign in again.' : 'የፈቃዶች ለውጥ ወዲያውኑ በሲስተሙ ተግባራዊ ይሆናል፤ ተጠቃሚው ዳግም መግባት (re-login) አያስፈልገውም።'; ?>
            </div>

        <?php else: ?>
            <div style="text-align:center; padding:48px 16px; color:#8c7b6c;">
                <i class="bi bi-key" style="font-size:42px; color:#d1c7bc; display:block; margin-bottom:8px;"></i>
                <div style="font-weight:600; font-size:14px;"><?php echo $isEn ? 'Select an HR officer to edit permissions' : 'ፈቃድ ለማስተካከል እባክዎ የHR ባለሙያ ይምረጡ'; ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right: Append-Only Immutable System Audit Trail Card -->
    <div class="card-wb" id="auditSection">
        <div class="card-wb-header">
            <h3>
                <i class="bi bi-journal-text" style="color:var(--wb-secondary);"></i> <span data-i18n="audit_trail_title"><?php echo $isEn ? 'Immutable System Audit Log' : 'የማይለወጥ የሲስተም ኦዲት መዝገብ'; ?></span>
                <span class="badge-tag" style="background:#e8f5e9; color:#2e7d32;"><i class="bi bi-lock-fill"></i> Append-Only</span>
            </h3>
            <span class="card-wb-badge"><i class="bi bi-shield-shaded"></i> Immutable Log</span>
        </div>

        <!-- Filter & Search Bar for Audit Log -->
        <div class="audit-filter-bar">
            <input type="text" id="auditSearchInput" class="search-input-wb" placeholder="<?php echo $isEn ? 'Search by user, action, or details...' : '🔍 በተጠቃሚ፣ በድርጊት ወይም ዝርዝር ፈልግ...'; ?>" onkeyup="filterAuditTable()">
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <button class="btn btn-sm btn-outline active-pill" onclick="filterAuditAction('ALL', this)"><?php echo $isEn ? 'All' : 'ሁሉንም'; ?></button>
                <button class="btn btn-sm btn-outline" onclick="filterAuditAction('VISITOR', this)"><?php echo $isEn ? 'Visitors' : 'ጎብኚዎች (Visitors)'; ?></button>
                <button class="btn btn-sm btn-outline" onclick="filterAuditAction('MEMBER', this)"><?php echo $isEn ? 'Members' : 'አባላት'; ?></button>
                <button class="btn btn-sm btn-outline" onclick="filterAuditAction('LEAVE', this)"><?php echo $isEn ? 'Leave' : 'ፈቃድ'; ?></button>
                <button class="btn btn-sm btn-outline" onclick="filterAuditAction('PERM', this)"><?php echo $isEn ? 'Permissions' : 'ፈቃዶች'; ?></button>
            </div>
        </div>

        <?php if (empty($auditLogs)): ?>
            <div style="text-align:center; padding:42px 16px; color:#8c7b6c;">
                <i class="bi bi-journal-x" style="font-size:38px; color:#d1c7bc; display:block; margin-bottom:8px;"></i>
                <div style="font-weight:600; font-size:14px;"><?php echo $isEn ? 'No audit records found' : 'ምንም የኦዲት መዝገብ አልተገኘም'; ?></div>
            </div>
        <?php else: ?>
            <div class="table-responsive-wb audit-table-scroll">
                <table class="table-wb" id="auditTable">
                    <thead>
                        <tr>
                            <th data-i18n="aud_time"><?php echo $isEn ? 'Time (E.C.)' : 'ጊዜ (ኢ.ዓ)'; ?></th>
                            <th data-i18n="aud_user"><?php echo $isEn ? 'User' : 'ተጠቃሚ'; ?></th>
                            <th><?php echo $isEn ? 'Role' : 'ሚና'; ?></th>
                            <th data-i18n="aud_action"><?php echo $isEn ? 'Action' : 'ድርጊት'; ?></th>
                            <th data-i18n="aud_details"><?php echo $isEn ? 'Details' : 'ዝርዝር መረጃ'; ?></th>
                            <th><?php echo $isEn ? 'IP Address' : 'IP አድራሻ'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditLogs as $log): 
                            $role = $log['actor_role'] ?? '';
                            $action = $log['action_type'] ?? '';
                            
                            // Action category badge style
                            $actionColor = '#5d4037';
                            $actionBg = '#efebe7';
                            if (str_contains($action, 'CREATE') || str_contains($action, 'ADD') || str_contains($action, 'APPROVED')) {
                                $actionColor = '#2e7d32'; $actionBg = '#e8f5e9';
                            } elseif (str_contains($action, 'DELETE') || str_contains($action, 'REJECT')) {
                                $actionColor = '#c62828'; $actionBg = '#ffebee';
                            } elseif (str_contains($action, 'UPDATE') || str_contains($action, 'PERM')) {
                                $actionColor = '#b78103'; $actionBg = '#fff8e1';
                            }
                        ?>
                            <tr data-search="<?php echo htmlspecialchars(strtolower(($log['actor_name']??'') . ' ' . $role . ' ' . $action . ' ' . ($log['action_details']??'') . ' ' . ($log['ip_address']??''))); ?>"
                                data-action="<?php echo htmlspecialchars($action); ?>"
                                data-role="<?php echo htmlspecialchars($role); ?>">
                                <td style="font-size:11.5px; color:#7d6b5c; white-space:nowrap;">
                                    <i class="bi bi-clock"></i> <?php echo htmlspecialchars($log['timestamp_ec'] ?? ''); ?>
                                </td>
                                <td>
                                    <strong style="color:var(--wb-accent); font-size:12px;"><?php echo htmlspecialchars($log['actor_name'] ?? $log['actor_id'] ?? 'System'); ?></strong>
                                </td>
                                <td>
                                    <?php if ($role === 'ADMIN'): ?>
                                        <span class="badge-tag" style="background:#fff8e1; color:#b78103; font-weight:700;">ADMIN</span>
                                    <?php elseif ($role === 'VISITOR'): ?>
                                        <span class="badge-tag" style="background:#d1fae5; color:#065f46; font-weight:700;">VISITOR</span>
                                    <?php else: ?>
                                        <span class="badge-tag"><?php echo htmlspecialchars($role ?: 'USER'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-size:11px; font-weight:700; padding:2px 7px; border-radius:4px; background:<?php echo $actionBg; ?>; color:<?php echo $actionColor; ?>; display:inline-block; font-family:monospace;">
                                        <?php echo htmlspecialchars($action); ?>
                                    </span>
                                </td>
                                <td style="font-size:12px; max-width:240px; color:#4a3b32;" title="<?php echo htmlspecialchars($log['action_details'] ?? ''); ?>">
                                    <?php echo htmlspecialchars(mb_strimwidth($log['action_details'] ?? '', 0, 75, '...')); ?>
                                </td>
                                <td style="font-size:11px; color:#8c7b6c; white-space:nowrap;">
                                    <i class="bi bi-globe2"></i> <?php echo htmlspecialchars($log['ip_address'] ?? '127.0.0.1'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── MODAL 1: ADD NEW HR OFFICER ──────────────────────────────────────── -->
<?php if ($isAdmin): ?>
<div id="addHrModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-person-plus-fill"></i> <?php echo $isEn ? 'Register a New HR Officer' : 'አዲስ የHR ባለሙያ መመዝገቢያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeAddHrModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="addHrErrorAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Full name' : 'ሙሉ ስም'; ?> <span class="req">*</span></label>
                <input type="text" id="hrName" class="form-control-wb" placeholder="<?php echo $isEn ? 'e.g. Tekle Haimanot Gebremariam' : 'ለምሳሌ፡ ተክለሃይማኖት ገብረማርያም'; ?>">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Phone number' : 'ስልክ ቁጥር'; ?> <span class="req">*</span></label>
                <input type="tel" id="hrPhone" class="form-control-wb" placeholder="0911000000">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Email' : 'ኢሜይል (Email)'; ?> <span class="req">*</span></label>
                <input type="email" id="hrEmail" class="form-control-wb" placeholder="hr@wuludebirhan.org">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Assignment / Department' : 'ሥራ ድርሻ / ክፍል (Department)'; ?> <span class="req">*</span></label>
                <input type="text" id="hrDept" class="form-control-wb" placeholder="<?php echo $isEn ? 'e.g. Human Resources and Discipline' : 'ለምሳሌ፡ የሰው ኃይል እና ስነ-ምግባር'; ?>">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Password' : 'ይለፍ ቃል (Password)'; ?> <span class="req">*</span> <small style="color:#8c7b6c;"><?php echo $isEn ? '(at least 12 characters)' : '(ቢያንስ 12 ፊደላት/ቁጥሮች)'; ?></small></label>
                <div style="position:relative;">
                    <input type="password" id="hrPass" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('hrPass', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeAddHrModal()" data-i18n="btn_cancel"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveHr" onclick="createHR()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Save' : '💾 አስቀምጥ'; ?>
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL 2: EDIT ADMINISTRATOR PROFILE ───────────────────────────────── -->
<div id="editAdminModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-pencil-square"></i> <span data-i18n="modal_admin_title"><?php echo $isEn ? 'Update administrator name and phone' : 'የአስተዳዳሪ ስምና ስልክ ማስተካከያ'; ?></span></h4>
            <button class="modal-wb-close" onclick="closeEditAdminModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="editAdminErrorAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Full name' : 'ሙሉ ስም'; ?> <span class="req">*</span></label>
                <input type="text" id="adminName" class="form-control-wb" value="<?php echo htmlspecialchars($admin['full_name'] ?? ''); ?>">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Phone number' : 'ስልክ ቁጥር'; ?> <span class="req">*</span></label>
                <input type="tel" id="adminPhone" class="form-control-wb" value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Role title' : 'የኃላፊነት ድርሻ / ማዕረግ'; ?></label>
                <input type="text" id="adminTitle" class="form-control-wb" value="<?php echo htmlspecialchars($admin['title'] ?? ($isEn ? 'System Administrator' : 'ዋና የሲስተም አስተዳዳሪ')); ?>">
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeEditAdminModal()" data-i18n="btn_cancel"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-gold" id="btnSaveAdmin" onclick="saveAdmin()">
                <i class="bi bi-check-circle-fill"></i> <span data-i18n="btn_save_changes"><?php echo $isEn ? 'Save changes' : '💾 ለውጡን አስቀምጥ'; ?></span>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── MODAL 3: EDIT HR OFFICER (profile + credentials) ────────────────── -->
<?php if ($isAdmin): ?>
<div id="editHrModal" class="modal-wb-overlay">
    <div class="modal-wb-box" style="max-width:560px;">
        <div class="modal-wb-header">
            <h4><i class="bi bi-pencil-square"></i> <?php echo $isEn ? 'Edit HR Officer' : 'የHR ባለሙያ መረጃ ማስተካከያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeEditHrModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="editHrErrAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>
            <input type="hidden" id="editHrId">

            <!-- Profile fields -->
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; color:#8c7b6c; margin-bottom:10px; padding-bottom:6px; border-bottom:1px solid #f0e9d8;">
                <i class="bi bi-person-fill"></i> <?php echo $isEn ? 'Profile Information' : 'የግል መረጃ'; ?>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Full name' : 'ሙሉ ስም'; ?> <span class="req">*</span></label>
                    <input type="text" id="editHrName" class="form-control-wb" placeholder="<?php echo $isEn ? 'Full name' : 'ሙሉ ስም'; ?>">
                </div>
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Phone' : 'ስልክ ቁጥር'; ?> <span class="req">*</span></label>
                    <input type="tel" id="editHrPhone" class="form-control-wb" placeholder="0911000000">
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Department / Assignment' : 'ክፍል / ሥራ ድርሻ'; ?></label>
                <input type="text" id="editHrDept" class="form-control-wb" placeholder="<?php echo $isEn ? 'e.g. Human Resources' : 'ለምሳሌ፡ የሰው ኃይል አስተዳደር'; ?>">
            </div>

            <!-- Credentials fields -->
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; color:#8c7b6c; margin:16px 0 10px; padding-bottom:6px; border-bottom:1px solid #f0e9d8;">
                <i class="bi bi-lock-fill"></i> <?php echo $isEn ? 'Login Credentials' : 'የመግቢያ ምስጢር ቁጥር'; ?>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Username (Email)' : 'መለያ (ኢሜይል)'; ?> <span class="req">*</span></label>
                <input type="email" id="editHrEmail" class="form-control-wb" placeholder="hr@wuludebrihan.org">
                <div style="font-size:11px; color:#8c7b6c; margin-top:4px;"><i class="bi bi-info-circle"></i> <?php echo $isEn ? 'This is the email the HR officer uses to log in.' : 'ይህ HR ባለሙያው ወደ ሲስተሙ ለመግባት የሚጠቀምበት ኢሜይል ነው።'; ?></div>
            </div>

            <div class="form-group-wb">
                <label>
                    <?php echo $isEn ? 'New Password' : 'አዲስ ይለፍ ቃል'; ?>
                    <small style="color:#8c7b6c; font-weight:400;">&nbsp;(<?php echo $isEn ? 'leave blank to keep current password' : 'ባዶ ከተወ አሁን ያለው ይለፍ ቃል ይቀራል'; ?>)</small>
                </label>
                <div style="position:relative;">
                    <input type="password" id="editHrPass" class="form-control-wb" placeholder="<?php echo $isEn ? 'Min. 12 characters' : 'ቢያንስ 12 ፊደላት'; ?>" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('editHrPass', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div class="form-group-wb" id="editHrPassConfirmGroup" style="display:none;">
                <label><?php echo $isEn ? 'Confirm new password' : 'አዲሱን ይለፍ ቃል አረጋግጥ'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="editHrPassConfirm" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('editHrPassConfirm', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeEditHrModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveEditHr" onclick="saveEditHr()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Save Changes' : '💾 ለውጡን አስቀምጥ'; ?>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── MODAL 4: CHANGE ADMIN PASSWORD ──────────────────────────────────── -->
<?php if ($isAdmin): ?>
<div id="changeAdminPasswordModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-shield-lock-fill"></i> <?php echo $isEn ? 'Change Administrator Password' : 'የአስተዳዳሪ ይለፍ ቃል መቀያየሪያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeChangeAdminPasswordModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="chgAdminErrAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>

            <div style="background:#fff8e1; border:1px solid #fce4a4; border-radius:8px; padding:10px 14px; font-size:12px; color:#795548; margin-bottom:16px;">
                <i class="bi bi-info-circle-fill" style="color:#b78103;"></i>
                <?php echo $isEn ? 'Enter your current password to confirm your identity, then enter the new password.' : 'አሁን ያለዎትን ይለፍ ቃል ያስገቡ ማንነትዎን ለማረጋገጥ፣ ከዚያ አዲሱን ይለፍ ቃል ያስገቡ።'; ?>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Current password' : 'አሁን ያለዎት ይለፍ ቃል'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="chgAdminOld" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('chgAdminOld', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'New password' : 'አዲስ ይለፍ ቃል'; ?> <span class="req">*</span> <small style="color:#8c7b6c;">(<?php echo $isEn ? 'min. 12 characters' : 'ቢያንስ 12 ፊደላት'; ?>)</small></label>
                <div style="position:relative;">
                    <input type="password" id="chgAdminNew" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('chgAdminNew', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Confirm new password' : 'አዲሱን ይለፍ ቃል አረጋግጥ'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="chgAdminConfirm" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('chgAdminConfirm', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeChangeAdminPasswordModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveAdminPassword" onclick="saveAdminPassword()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Update Password' : 'ይለፍ ቃሉን ለውጥ'; ?>
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL 5: RESET HR OFFICER PASSWORD (Admin only) ─────────────────── -->
<div id="resetHrPasswordModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-key-fill"></i> <?php echo $isEn ? 'Reset HR Officer Password' : 'የHR ባለሙያ ይለፍ ቃል ዳግም ማስጀመሪያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeResetHrPasswordModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="resetHrErrAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>

            <div style="background:#faf4e8; border:1px solid #eed9b3; border-radius:8px; padding:10px 14px; font-size:12px; color:#795548; margin-bottom:16px;">
                <i class="bi bi-person-fill" style="color:var(--wb-secondary);"></i>
                <?php echo $isEn ? 'Resetting password for:' : 'ይለፍ ቃሉ የሚዳደስለት ሰው:'; ?>
                <strong id="resetHrNameLabel" style="color:var(--wb-accent); margin-left:6px;"></strong>
            </div>
            <input type="hidden" id="resetHrId">

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'New password' : 'አዲስ ይለፍ ቃል'; ?> <span class="req">*</span> <small style="color:#8c7b6c;">(<?php echo $isEn ? 'min. 12 characters' : 'ቢያንስ 12 ፊደላት'; ?>)</small></label>
                <div style="position:relative;">
                    <input type="password" id="resetHrNew" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('resetHrNew', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Confirm new password' : 'አዲሱን ይለፍ ቃል አረጋግጥ'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="resetHrConfirm" class="form-control-wb" placeholder="••••••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('resetHrConfirm', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeResetHrPasswordModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveResetHr" onclick="saveResetHrPassword()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Reset Password' : 'ይለፍ ቃሉን አደስ'; ?>
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL 6: ADD VISITOR (Admin only) ────────────────────────────────── -->
<div id="addVisitorModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-eye-fill"></i> <?php echo $isEn ? 'Add New Visitor (Attendance View & Report)' : 'አዲስ ጎብኚ (Visitor) መመዝገቢያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeAddVisitorModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="addVisitorErrorAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Visitor Full Name' : 'የጎብኚ ሙሉ ስም'; ?> <span class="req">*</span></label>
                <input type="text" id="visName" class="form-control-wb" placeholder="<?php echo $isEn ? 'e.g. Dn. Dawit Tekle' : 'ምሳሌ፡ ዲ/ን ዳዊት ተክሌ'; ?>">
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Username (used for login)' : 'መለያ ስም / Username (ለመግቢያ)'; ?> <span class="req">*</span></label>
                <input type="text" id="visUsername" class="form-control-wb" placeholder="e.g. visitor1 or visitor@wuludebrihan.org" autocomplete="off">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Phone (optional)' : 'ስልክ ቁጥር (አማራጭ)'; ?></label>
                    <input type="text" id="visPhone" class="form-control-wb" placeholder="09...">
                </div>
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Role / Notes (optional)' : 'ማስታወሻ (አማራጭ)'; ?></label>
                    <input type="text" id="visNotes" class="form-control-wb" placeholder="<?php echo $isEn ? 'e.g. Auditor / Elder' : 'ምሳሌ፡ ተቆጣጣሪ / ሽማግሌ'; ?>">
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Password' : 'ይለፍ ቃል (Password)'; ?> <span class="req">*</span> <small style="color:#8c7b6c;">(<?php echo $isEn ? 'min. 6 characters' : 'ቢያንስ 6 ፊደላት'; ?>)</small></label>
                <div style="position:relative;">
                    <input type="password" id="visPass" class="form-control-wb" placeholder="••••••••" style="padding-right:40px;" autocomplete="new-password">
                    <button type="button" onclick="togglePassVisibility('visPass', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px 12px; font-size:12.5px;">
                <div class="fw-bold text-success mb-2"><i class="bi bi-sliders me-1"></i> <?php echo $isEn ? 'Allowed Visitor Activities (Admin Controlled):' : 'የተፈቀዱ የጎብኚ እንቅስቃሴዎች፦'; ?></div>
                <label style="display:flex; align-items:center; gap:8px; margin-bottom:6px; cursor:pointer;">
                    <input type="checkbox" id="visCanView" checked>
                    <span><?php echo $isEn ? 'View Attendance Profile & Analytics (Read-only)' : 'የአቴንዳንስ ፕሮፋይል እና ዳሽቦርድ ማየት'; ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" id="visCanDownload" checked>
                    <span><?php echo $isEn ? 'Download & Print Attendance Reports (Excel / PDF)' : 'የአቴንዳንስ ሪፖርቶችን ማውረድ እና ማተም (Excel / PDF)'; ?></span>
                </label>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeAddVisitorModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveVisitor" onclick="createVisitor()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Create Visitor' : 'ጎብኚ መዝግብ'; ?>
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL 7: EDIT VISITOR (Admin only) ───────────────────────────────── -->
<div id="editVisitorModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-pencil-square"></i> <?php echo $isEn ? 'Edit Visitor & Activity Control' : 'የጎብኚ መረጃ እና እንቅስቃሴ ማስተካከያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeEditVisitorModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="editVisitorErrAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>
            <input type="hidden" id="editVisId">

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Visitor Full Name' : 'የጎብኚ ሙሉ ስም'; ?> <span class="req">*</span></label>
                <input type="text" id="editVisName" class="form-control-wb">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Username' : 'መለያ ስም (Username)'; ?> <span class="req">*</span></label>
                    <input type="text" id="editVisUsername" class="form-control-wb">
                </div>
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Status' : 'ሁኔታ'; ?></label>
                    <select id="editVisStatus" class="form-control-wb">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Phone' : 'ስልክ ቁጥር'; ?></label>
                    <input type="text" id="editVisPhone" class="form-control-wb">
                </div>
                <div class="form-group-wb">
                    <label><?php echo $isEn ? 'Notes' : 'ማስታወሻ'; ?></label>
                    <input type="text" id="editVisNotes" class="form-control-wb">
                </div>
            </div>

            <div class="form-group-wb">
                <label><?php echo $isEn ? 'New Password (leave blank to keep current)' : 'አዲስ ይለፍ ቃል (ካልተቀየረ ባዶ ይተዉት)'; ?></label>
                <div style="position:relative;">
                    <input type="password" id="editVisPass" class="form-control-wb" placeholder="••••••••" style="padding-right:40px;" autocomplete="new-password">
                    <button type="button" onclick="togglePassVisibility('editVisPass', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px 12px; font-size:12.5px;">
                <label style="display:flex; align-items:center; gap:8px; margin-bottom:6px; cursor:pointer;">
                    <input type="checkbox" id="editVisCanView">
                    <span><?php echo $isEn ? 'Allow Viewing Attendance Profile & Analytics' : 'የአቴንዳንስ ፕሮፋይል ማየት ፍቀድ'; ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" id="editVisCanDownload">
                    <span><?php echo $isEn ? 'Allow Downloading & Printing Attendance Reports' : 'የአቴንዳንስ ሪፖርት ማውረድ እና ማተም ፍቀድ'; ?></span>
                </label>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeEditVisitorModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveEditVisitor" onclick="saveEditVisitor()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Save Changes' : 'ለውጦችን አስቀምጥ'; ?>
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL 8: RESET VISITOR PASSWORD (Admin only) ─────────────────────── -->
<div id="resetVisitorPasswordModal" class="modal-wb-overlay">
    <div class="modal-wb-box">
        <div class="modal-wb-header">
            <h4><i class="bi bi-key-fill"></i> <?php echo $isEn ? 'Reset Visitor Password' : 'የጎብኚ ይለፍ ቃል መቀየሪያ'; ?></h4>
            <button class="modal-wb-close" onclick="closeResetVisitorPasswordModal()">&times;</button>
        </div>
        <div class="modal-wb-body">
            <div id="resetVisErrAlert" style="display:none; background:#ffebee; border:1px solid #ffcdd2; color:#c62828; padding:8px 12px; border-radius:8px; font-size:12.5px; margin-bottom:14px;"></div>
            <div style="background:#faf4e8; border:1px solid #eed9b3; border-radius:8px; padding:10px 14px; font-size:12px; color:#795548; margin-bottom:16px;">
                <i class="bi bi-person-fill" style="color:var(--wb-secondary);"></i>
                <?php echo $isEn ? 'Resetting password for Visitor:' : 'ይለፍ ቃሉ የሚቀየርለት ጎብኚ:'; ?>
                <strong id="resetVisNameLabel" style="color:var(--wb-accent); margin-left:6px;"></strong>
            </div>
            <input type="hidden" id="resetVisId">
            <div class="form-group-wb">
                <label><?php echo $isEn ? 'New Password (min. 6 characters)' : 'አዲስ ይለፍ ቃል (ቢያንስ 6 ፊደላት)'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="resetVisNew" class="form-control-wb" placeholder="••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('resetVisNew', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="form-group-wb">
                <label><?php echo $isEn ? 'Confirm New Password' : 'አዲሱን ይለፍ ቃል አረጋግጥ'; ?> <span class="req">*</span></label>
                <div style="position:relative;">
                    <input type="password" id="resetVisConfirm" class="form-control-wb" placeholder="••••••••" style="padding-right:40px;">
                    <button type="button" onclick="togglePassVisibility('resetVisConfirm', this)" style="position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none; color:#8c7b6c; cursor:pointer; font-size:16px;"><i class="bi bi-eye"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-wb-footer">
            <button class="btn btn-secondary" onclick="closeResetVisitorPasswordModal()"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
            <button class="btn-wb-primary" id="btnSaveResetVis" onclick="saveResetVisitorPassword()">
                <i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Reset Password' : 'ይለፍ ቃል ቀይር'; ?>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>
<script>
var isEn = <?php echo $isEn ? 'true' : 'false'; ?>;
function tx(en, am) { return isEn ? en : am; }

// Toast Notification
function showToast(type, msg) {
    var toastBox = document.getElementById('toastBox');
    if (!toastBox) return;
    var t = document.createElement('div');
    t.className = 'toast-msg ' + type;
    var icon = (type === 'success') ? '<i class="bi bi-check-circle-fill"></i>' : (type === 'error' ? '<i class="bi bi-exclamation-triangle-fill"></i>' : '<i class="bi bi-info-circle-fill"></i>');
    t.innerHTML = icon + ' <span>' + msg + '</span>';
    toastBox.appendChild(t);
    setTimeout(function() {
        t.style.opacity = '0';
        t.style.transition = 'opacity 0.3s ease';
        setTimeout(function(){ t.remove(); }, 300);
    }, 3500);
}

// Modal Handlers
function openAddHrModal() {
    var m = document.getElementById('addHrModal');
    if (m) {
        document.getElementById('addHrErrorAlert').style.display = 'none';
        m.classList.add('show');
    }
}
function closeAddHrModal() {
    var m = document.getElementById('addHrModal');
    if (m) m.classList.remove('show');
}
function openEditAdminModal() {
    var m = document.getElementById('editAdminModal');
    if (m) {
        document.getElementById('editAdminErrorAlert').style.display = 'none';
        m.classList.add('show');
    }
}
function closeEditAdminModal() {
    var m = document.getElementById('editAdminModal');
    if (m) m.classList.remove('show');
}

// Password toggle helper
function togglePassVisibility(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i class="bi bi-eye-slash"></i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i class="bi bi-eye"></i>';
    }
}

// Close modals when clicking background overlay
document.querySelectorAll('.modal-wb-overlay').forEach(function(m) {
    m.addEventListener('click', function(e) {
        if (e.target === m) m.classList.remove('show');
    });
});

// Single Permission Toggle
function togglePerm(hrId, key, checkboxElem) {
    var enabled = checkboxElem.checked;
    var badgeId = 'badge_perm_' + key.replace(/\./g, '_');
    var badge = document.getElementById(badgeId);

    // Optimistic UI update
    if (badge) {
        if (enabled) {
            badge.className = 'badge-status badge-status-active';
            badge.textContent = tx('Allowed', 'ፈቃድ አለው');
        } else {
            badge.className = 'badge-status badge-status-inactive';
            badge.textContent = tx('Denied', 'ተከልክሏል');
        }
    }

    fetch('api/hr-officers.php?action=update_permission', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            hr_officer_id: hrId,
            permission_key: key,
            enabled: enabled ? 1 : 0
        })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) {
            showToast('success', tx('Permission updated.', 'የፈቃድ ሁኔታ በተሳካ ሁኔታ ተቀይሯል'));
        } else {
            // Revert on error
            checkboxElem.checked = !enabled;
            if (badge) {
                if (!enabled) {
                    badge.className = 'badge-status badge-status-active';
                    badge.textContent = tx('Allowed', 'ፈቃድ አለው');
                } else {
                    badge.className = 'badge-status badge-status-inactive';
                    badge.textContent = tx('Denied', 'ተከልክሏል');
                }
            }
            showToast('error', d.message || tx('An error occurred', 'ስህተት ተከስቷል'));
        }
    })
    .catch(function(err){
        checkboxElem.checked = !enabled;
        showToast('error', tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም'));
    });
}

// Batch Grant / Revoke all permissions for selected HR
function batchTogglePerms(hrId, state) {
    var actionWord = state ? tx('grant every permission', 'ሁሉንም ፈቃዶች መስጠት') : tx('revoke every permission', 'ሁሉንም ፈቃዶች መከልከል');
    if (!confirm(tx('Are you sure you want to ' + actionWord + ' for this HR officer?', 'ለዚህ የHR ባለሙያ ' + actionWord + ' እርግጠኛ ነዎት?'))) return;

    var checkboxes = document.querySelectorAll('#permissionsSection input[type="checkbox"]');
    var permissionsObj = {};

    checkboxes.forEach(function(cb) {
        var fn = cb.getAttribute('onchange') || '';
        var match = fn.match(/'([^']+)',\s*'([^']+)'/);
        if (match && match[2]) {
            var k = match[2];
            permissionsObj[k] = state ? 1 : 0;
            cb.checked = (state === 1);
            var badgeId = 'badge_perm_' + k.replace(/\./g, '_');
            var b = document.getElementById(badgeId);
            if (b) {
                b.className = state ? 'badge-status badge-status-active' : 'badge-status-inactive';
                b.textContent = state ? tx('Allowed', 'ፈቃድ አለው') : tx('Denied', 'ተከልክሏል');
            }
        }
    });

    fetch('api/hr-officers.php?action=update-permissions&id=' + encodeURIComponent(hrId), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ permissions: permissionsObj })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) {
            showToast('success', tx('All permissions were updated.', 'ሁሉም ፈቃዶች በተሳካ ሁኔታ ተዘምነዋል'));
        } else {
            showToast('error', d.message || tx('An error occurred', 'ስህተት ተከስቷል'));
            setTimeout(function(){ location.reload(); }, 1200);
        }
    })
    .catch(function(err){
        showToast('error', tx('An error occurred', 'ስህተት ተከስቷል'));
    });
}

// Create New HR Officer
function createHR() {
    var name = document.getElementById('hrName').value.trim();
    var phone = document.getElementById('hrPhone').value.trim();
    var email = document.getElementById('hrEmail').value.trim();
    var dept = document.getElementById('hrDept').value.trim();
    var pass = document.getElementById('hrPass').value;
    var errAlert = document.getElementById('addHrErrorAlert');

    errAlert.style.display = 'none';

    if (!name || !phone || !email || !dept || !pass) {
        errAlert.textContent = tx('Please fill in all required fields', 'እባክዎ ሁሉንም የግዴታ መስኮች ይሙሉ');
        errAlert.style.display = 'block';
        return;
    }

    if (pass.length < 12) {
        errAlert.textContent = tx('The password must be at least 12 characters', 'የይለፍ ቃል ቢያንስ 12 ፊደላት/ቁጥሮች መሆን አለበት');
        errAlert.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btnSaveHr');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...');

    fetch('api/hr-officers.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            full_name: name,
            phone: phone,
            email: email,
            department: dept,
            password: pass
        })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save', '💾 አስቀምጥ');
        if (d.success) {
            closeAddHrModal();
            showToast('success', tx('The new HR officer was registered.', 'አዲስ የHR ባለሙያ በተሳካ ሁኔታ ተመዝግቧል'));
            setTimeout(function(){ location.reload(); }, 900);
        } else {
            errAlert.textContent = d.message || tx('Registration failed. Please try again.', 'ምዝገባው አልተሳካም፤ እባክዎ እንደገና ይሞክሩ');
            errAlert.style.display = 'block';
        }
    })
    .catch(function(err){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save', '💾 አስቀምጥ');
        errAlert.textContent = tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        errAlert.style.display = 'block';
    });
}

// Delete HR Officer
function deleteHr(id, name) {
    if (!confirm(tx('Remove or deactivate HR officer "' + name + '"?', 'የHR ባለሙያ "' + name + '" መሰረዝ / መታገድ እርግጠኛ ነዎት?'))) return;

    fetch('api/hr-officers.php?action=delete&id=' + encodeURIComponent(id), {
        method: 'DELETE'
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) {
            showToast('success', tx('The HR officer was removed or deactivated.', 'የHR ባለሙያው ተሰርዟል / ታግዷል'));
            setTimeout(function(){ location.reload(); }, 900);
        } else {
            showToast('error', d.message || tx('Could not remove the officer', 'ማስወገድ አልተቻለም'));
        }
    })
    .catch(function(){
        showToast('error', tx('An error occurred', 'ስህተት ተከስቷል'));
    });
}

// Save Admin Profile Info
function saveAdmin() {
    var name = document.getElementById('adminName').value.trim();
    var phone = document.getElementById('adminPhone').value.trim();
    var title = document.getElementById('adminTitle').value.trim();
    var errAlert = document.getElementById('editAdminErrorAlert');

    errAlert.style.display = 'none';

    if (!name || !phone) {
        errAlert.textContent = tx('Full name and phone number are required', 'ሙሉ ስም እና ስልክ ቁጥር መሞላት አለባቸው');
        errAlert.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btnSaveAdmin');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...');

    fetch('api/hr-officers.php?action=update_admin', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            full_name: name,
            phone: phone,
            title: title
        })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save changes', '💾 ለውጡን አስቀምጥ');
        if (d.success) {
            closeEditAdminModal();
            showToast('success', tx('The administrator profile was updated.', 'የአስተዳዳሪ መረጃ በተሳካ ሁኔታ ተሻሽሏል'));
            setTimeout(function(){ location.reload(); }, 900);
        } else {
            errAlert.textContent = d.message || tx('Could not update the profile', 'ማሻሻል አልተቻለም');
            errAlert.style.display = 'block';
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save changes', '💾 ለውጡን አስቀምጥ');
        errAlert.textContent = tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        errAlert.style.display = 'block';
    });
}

// Live Search Filter for HR Officers Directory
function filterHrTable() {
    var query = document.getElementById('hrSearchInput').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#hrTable tbody tr');
    rows.forEach(function(row) {
        var text = row.getAttribute('data-search') || '';
        if (!query || text.indexOf(query) !== -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Live Search Filter for Audit Trail
function filterAuditTable() {
    var query = document.getElementById('auditSearchInput').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#auditTable tbody tr');
    rows.forEach(function(row) {
        var text = row.getAttribute('data-search') || '';
        if (!query || text.indexOf(query) !== -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Category filter for Audit Trail
function filterAuditAction(category, btnElem) {
    document.querySelectorAll('.audit-filter-bar button').forEach(function(b){
        b.classList.remove('active-pill');
        b.style.background = 'transparent';
        b.style.color = 'var(--wb-secondary)';
    });
    if (btnElem) {
        btnElem.classList.add('active-pill');
        btnElem.style.background = 'var(--wb-secondary)';
        btnElem.style.color = '#ffffff';
    }

    var rows = document.querySelectorAll('#auditTable tbody tr');
    rows.forEach(function(row) {
        var action = (row.getAttribute('data-action') || '').toUpperCase();
        var role   = (row.getAttribute('data-role') || '').toUpperCase();
        if (category === 'ALL') {
            row.style.display = '';
        } else if (category === 'VISITOR') {
            row.style.display = (role === 'VISITOR' || action.indexOf('VISITOR') !== -1) ? '' : 'none';
        } else if (action.indexOf(category) !== -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// ── Edit HR Officer Modal ─────────────────────────────────────────────────────

function openEditHrModal(id, name, phone, email, dept) {
    document.getElementById('editHrId').value     = id;
    document.getElementById('editHrName').value   = name;
    document.getElementById('editHrPhone').value  = phone;
    document.getElementById('editHrEmail').value  = email;
    document.getElementById('editHrDept').value   = dept;
    document.getElementById('editHrPass').value   = '';
    document.getElementById('editHrPassConfirm').value = '';
    document.getElementById('editHrPassConfirmGroup').style.display = 'none';
    document.getElementById('editHrErrAlert').style.display = 'none';
    var m = document.getElementById('editHrModal');
    if (m) m.classList.add('show');
}
function closeEditHrModal() {
    var m = document.getElementById('editHrModal');
    if (m) m.classList.remove('show');
}

// Show confirm field only when a new password is being typed
document.addEventListener('DOMContentLoaded', function() {
    var passInput = document.getElementById('editHrPass');
    if (passInput) {
        passInput.addEventListener('input', function() {
            var grp = document.getElementById('editHrPassConfirmGroup');
            if (grp) grp.style.display = this.value.length > 0 ? '' : 'none';
        });
    }
});

function saveEditHr() {
    var id    = document.getElementById('editHrId').value;
    var name  = document.getElementById('editHrName').value.trim();
    var phone = document.getElementById('editHrPhone').value.trim();
    var email = document.getElementById('editHrEmail').value.trim();
    var dept  = document.getElementById('editHrDept').value.trim();
    var pass  = document.getElementById('editHrPass').value;
    var conf  = document.getElementById('editHrPassConfirm').value;
    var err   = document.getElementById('editHrErrAlert');
    err.style.display = 'none';

    if (!name || !phone) {
        err.textContent = tx('Full name and phone are required', 'ሙሉ ስም እና ስልክ ቁጥር መሞላት አለባቸው');
        err.style.display = 'block'; return;
    }
    if (!email) {
        err.textContent = tx('Username (email) is required', 'መለያ (ኢሜይል) ያስፈልጋል');
        err.style.display = 'block'; return;
    }
    if (pass.length > 0 && pass.length < 12) {
        err.textContent = tx('New password must be at least 12 characters', 'አዲስ ይለፍ ቃሉ ቢያንስ 12 ፊደላት/ቁጥሮች መሆን አለበት');
        err.style.display = 'block'; return;
    }
    if (pass.length > 0 && pass !== conf) {
        err.textContent = tx('Passwords do not match', 'ይለፍ ቃሎቹ አይዛመዱም');
        err.style.display = 'block'; return;
    }

    var btn = document.getElementById('btnSaveEditHr');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...');

    var body = { hr_officer_id: id, full_name: name, phone: phone, email: email, department: dept };
    if (pass.length > 0) body.new_password = pass;

    fetch('api/hr-officers.php?action=update_hr_full', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save Changes', '💾 ለውጡን አስቀምጥ');
        if (d.success) {
            closeEditHrModal();
            showToast('success', tx('HR officer updated successfully.', 'የHR ባለሙያ መረጃ በተሳካ ሁኔታ ተሻሽሏል'));
            setTimeout(function(){ location.reload(); }, 900);
        } else {
            err.textContent = d.message || tx('Update failed. Please try again.', 'ማሻሻል አልተሳካም፤ እባክዎ እንደገና ይሞክሩ');
            err.style.display = 'block';
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save Changes', '💾 ለውጡን አስቀምጥ');
        err.textContent = tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        err.style.display = 'block';
    });
}

// ── Password Change Modals ────────────────────────────────────────────────────

// Open admin change-password modal
function openChangeAdminPasswordModal() {
    document.getElementById('chgAdminOld').value = '';
    document.getElementById('chgAdminNew').value = '';
    document.getElementById('chgAdminConfirm').value = '';
    document.getElementById('chgAdminErrAlert').style.display = 'none';
    var m = document.getElementById('changeAdminPasswordModal');
    if (m) m.classList.add('show');
}
function closeChangeAdminPasswordModal() {
    var m = document.getElementById('changeAdminPasswordModal');
    if (m) m.classList.remove('show');
}

// Open HR password-reset modal (admin sets new password for HR officer)
function openResetHrPasswordModal(hrId, hrName) {
    document.getElementById('resetHrId').value = hrId;
    document.getElementById('resetHrNameLabel').textContent = hrName;
    document.getElementById('resetHrNew').value = '';
    document.getElementById('resetHrConfirm').value = '';
    document.getElementById('resetHrErrAlert').style.display = 'none';
    var m = document.getElementById('resetHrPasswordModal');
    if (m) m.classList.add('show');
}
function closeResetHrPasswordModal() {
    var m = document.getElementById('resetHrPasswordModal');
    if (m) m.classList.remove('show');
}

// Save admin's own password change
function saveAdminPassword() {
    var oldPass = document.getElementById('chgAdminOld').value;
    var newPass = document.getElementById('chgAdminNew').value;
    var confPass = document.getElementById('chgAdminConfirm').value;
    var errAlert = document.getElementById('chgAdminErrAlert');
    errAlert.style.display = 'none';

    if (!oldPass || !newPass || !confPass) {
        errAlert.textContent = tx('Please fill in all fields', 'እባክዎ ሁሉንም መስኮች ይሙሉ');
        errAlert.style.display = 'block'; return;
    }
    if (newPass.length < 12) {
        errAlert.textContent = tx('New password must be at least 12 characters', 'አዲስ ይለፍ ቃል ቢያንስ 12 ፊደላት/ቁጥሮች መሆን አለበት');
        errAlert.style.display = 'block'; return;
    }
    if (newPass !== confPass) {
        errAlert.textContent = tx('New passwords do not match', 'አዲሱ ይለፍ ቃልና ማረጋገጫው አይዛመዱም');
        errAlert.style.display = 'block'; return;
    }

    var btn = document.getElementById('btnSaveAdminPassword');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...');

    fetch('api/hr-officers.php?action=change_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ old_password: oldPass, new_password: newPass, target: 'admin' })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Update Password', 'ይለፍ ቃሉን ለውጥ');
        if (d.success) {
            closeChangeAdminPasswordModal();
            showToast('success', tx('Password updated successfully.', 'ይለፍ ቃሉ በተሳካ ሁኔታ ተቀይሯል'));
        } else {
            errAlert.textContent = d.message || tx('Could not update password', 'ይለፍ ቃሉ ማሻሻል አልተቻለም');
            errAlert.style.display = 'block';
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Update Password', 'ይለፍ ቃሉን ለውጥ');
        errAlert.textContent = tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        errAlert.style.display = 'block';
    });
}

// Admin resets HR officer password
function saveResetHrPassword() {
    var hrId = document.getElementById('resetHrId').value;
    var newPass = document.getElementById('resetHrNew').value;
    var confPass = document.getElementById('resetHrConfirm').value;
    var errAlert = document.getElementById('resetHrErrAlert');
    errAlert.style.display = 'none';

    if (!newPass || !confPass) {
        errAlert.textContent = tx('Please fill in all fields', 'እባክዎ ሁሉንም መስኮች ይሙሉ');
        errAlert.style.display = 'block'; return;
    }
    if (newPass.length < 12) {
        errAlert.textContent = tx('Password must be at least 12 characters', 'ይለፍ ቃሉ ቢያንስ 12 ፊደላት/ቁጥሮች መሆን አለበት');
        errAlert.style.display = 'block'; return;
    }
    if (newPass !== confPass) {
        errAlert.textContent = tx('Passwords do not match', 'ይለፍ ቃሎቹ አይዛመዱም');
        errAlert.style.display = 'block'; return;
    }

    var btn = document.getElementById('btnSaveResetHr');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...');

    fetch('api/hr-officers.php?action=reset_hr_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ hr_officer_id: hrId, new_password: newPass })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Reset Password', 'ይለፍ ቃሉን አደስ');
        if (d.success) {
            closeResetHrPasswordModal();
            showToast('success', tx('HR officer password has been reset.', 'የHR ባለሙያ ይለፍ ቃሉ በተሳካ ሁኔታ ተቀይሯል'));
        } else {
            errAlert.textContent = d.message || tx('Could not reset password', 'ይለፍ ቃሉ ማደስ አልተቻለም');
            errAlert.style.display = 'block';
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Reset Password', 'ይለፍ ቃሉን አደስ');
        errAlert.textContent = tx('Could not reach the server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        errAlert.style.display = 'block';
    });
}

// ── Visitor Accounts Management & Activity Controls (Admin) ───────────────────
function filterVisitorTable() {
    var q = (document.getElementById('visitorSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#visitorTable tbody tr').forEach(function(row) {
        var t = row.getAttribute('data-search') || '';
        row.style.display = (!q || t.indexOf(q) !== -1) ? '' : 'none';
    });
}

function viewVisitorActivity(visitorName) {
    var auditSec = document.getElementById('auditSection');
    var searchEl = document.getElementById('auditSearchInput');
    if (searchEl) {
        searchEl.value = visitorName || 'VISITOR';
        filterAuditTable();
    }
    if (auditSec) {
        auditSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function openAddVisitorModal() {
    document.getElementById('visName').value = '';
    document.getElementById('visUsername').value = '';
    document.getElementById('visPhone').value = '';
    document.getElementById('visNotes').value = '';
    document.getElementById('visPass').value = '';
    document.getElementById('visCanView').checked = true;
    document.getElementById('visCanDownload').checked = true;
    document.getElementById('addVisitorErrorAlert').style.display = 'none';
    var m = document.getElementById('addVisitorModal');
    if (m) m.classList.add('show');
}
function closeAddVisitorModal() {
    var m = document.getElementById('addVisitorModal');
    if (m) m.classList.remove('show');
}

function createVisitor() {
    var name = document.getElementById('visName').value.trim();
    var username = document.getElementById('visUsername').value.trim();
    var phone = document.getElementById('visPhone').value.trim();
    var notes = document.getElementById('visNotes').value.trim();
    var pass = document.getElementById('visPass').value;
    var canView = document.getElementById('visCanView').checked ? 1 : 0;
    var canDl = document.getElementById('visCanDownload').checked ? 1 : 0;
    var err = document.getElementById('addVisitorErrorAlert');
    err.style.display = 'none';

    if (!name || !username || !pass) {
        err.textContent = tx('Full name, username, and password are required', 'ሙሉ ስም፣ መለያ ስም እና ይለፍ ቃል ያስፈልጋሉ');
        err.style.display = 'block';
        return;
    }
    if (pass.length < 6) {
        err.textContent = tx('Password must be at least 6 characters', 'ይለፍ ቃሉ ቢያንስ 6 ፊደላት መሆን አለበት');
        err.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btnSaveVisitor');
    btn.disabled = true;

    fetch('api/visitors.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            full_name: name,
            username: username,
            phone: phone,
            notes: notes,
            password: pass,
            can_view_attendance: canView,
            can_download_report: canDl
        })
    })
    .then(function(r){
        return r.text().then(function(txt){
            try { return JSON.parse(txt); }
            catch (e) { throw new Error(txt ? txt.replace(/<[^>]+>/g, ' ').trim().slice(0, 180) : ('HTTP ' + r.status)); }
        });
    })
    .then(function(d){
        btn.disabled = false;
        if (d.success) {
            closeAddVisitorModal();
            showToast('success', tx('Visitor account created.', 'የጎብኚ መለያ በተሳካ ሁኔታ ተፈጥሯል'));
            setTimeout(function(){ location.reload(); }, 800);
        } else {
            err.textContent = d.message || tx('Could not create visitor', 'መፍጠር አልተቻለም');
            err.style.display = 'block';
        }
    })
    .catch(function(e){
        btn.disabled = false;
        err.textContent = (e && e.message && e.message !== 'Failed to fetch') ? e.message : tx('Could not reach server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        err.style.display = 'block';
    });
}

function openEditVisitorModal(v) {
    document.getElementById('editVisId').value = v.id;
    document.getElementById('editVisName').value = v.full_name || '';
    document.getElementById('editVisUsername').value = v.username || '';
    document.getElementById('editVisPhone').value = v.phone || '';
    document.getElementById('editVisNotes').value = v.notes || '';
    document.getElementById('editVisStatus').value = v.status || 'Active';
    document.getElementById('editVisPass').value = '';
    document.getElementById('editVisCanView').checked = !!v.can_view_attendance;
    document.getElementById('editVisCanDownload').checked = !!v.can_download_report;
    document.getElementById('editVisitorErrAlert').style.display = 'none';
    var m = document.getElementById('editVisitorModal');
    if (m) m.classList.add('show');
}
function closeEditVisitorModal() {
    var m = document.getElementById('editVisitorModal');
    if (m) m.classList.remove('show');
}

function saveEditVisitor() {
    var id = document.getElementById('editVisId').value;
    var name = document.getElementById('editVisName').value.trim();
    var username = document.getElementById('editVisUsername').value.trim();
    var phone = document.getElementById('editVisPhone').value.trim();
    var notes = document.getElementById('editVisNotes').value.trim();
    var status = document.getElementById('editVisStatus').value;
    var pass = document.getElementById('editVisPass').value;
    var canView = document.getElementById('editVisCanView').checked ? 1 : 0;
    var canDl = document.getElementById('editVisCanDownload').checked ? 1 : 0;
    var err = document.getElementById('editVisitorErrAlert');
    err.style.display = 'none';

    if (!name || !username) {
        err.textContent = tx('Full name and username are required', 'ሙሉ ስም እና መለያ ስም ያስፈልጋሉ');
        err.style.display = 'block';
        return;
    }
    if (pass && pass.length < 6) {
        err.textContent = tx('New password must be at least 6 characters', 'አዲሱ ይለፍ ቃል ቢያንስ 6 ፊደላት መሆን አለበት');
        err.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btnSaveEditVisitor');
    btn.disabled = true;

    fetch('api/visitors.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            visitor_id: id,
            full_name: name,
            username: username,
            phone: phone,
            notes: notes,
            status: status,
            new_password: pass,
            can_view_attendance: canView,
            can_download_report: canDl
        })
    })
    .then(function(r){
        return r.text().then(function(txt){
            try { return JSON.parse(txt); }
            catch (e) { throw new Error(txt ? txt.replace(/<[^>]+>/g, ' ').trim().slice(0, 180) : ('HTTP ' + r.status)); }
        });
    })
    .then(function(d){
        btn.disabled = false;
        if (d.success) {
            closeEditVisitorModal();
            showToast('success', tx('Visitor updated.', 'የጎብኚ መረጃ ተሻሽሏል'));
            setTimeout(function(){ location.reload(); }, 800);
        } else {
            err.textContent = d.message || tx('Update failed', 'ማሻሻል አልተቻለም');
            err.style.display = 'block';
        }
    })
    .catch(function(e){
        btn.disabled = false;
        err.textContent = (e && e.message && e.message !== 'Failed to fetch') ? e.message : tx('Could not reach server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        err.style.display = 'block';
    });
}

function toggleVisitorControl(visitorId, field, value, checkboxElem) {
    fetch('api/visitors.php?action=toggle_activity', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ visitor_id: visitorId, field: field, value: value })
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) {
            showToast('success', tx('Visitor permission updated.', 'የጎብኚ ቁጥጥር ተዘምኗል'));
            if (field === 'status') {
                setTimeout(function(){ location.reload(); }, 500);
            }
        } else {
            checkboxElem.checked = !checkboxElem.checked;
            showToast('error', d.message || tx('Failed to update', 'ማዘመን አልተቻለም'));
        }
    })
    .catch(function(){
        checkboxElem.checked = !checkboxElem.checked;
        showToast('error', tx('Network error', 'የመረብ ስህተት'));
    });
}

function openResetVisitorPasswordModal(id, name) {
    document.getElementById('resetVisId').value = id;
    document.getElementById('resetVisNameLabel').textContent = name;
    document.getElementById('resetVisNew').value = '';
    document.getElementById('resetVisConfirm').value = '';
    document.getElementById('resetVisErrAlert').style.display = 'none';
    var m = document.getElementById('resetVisitorPasswordModal');
    if (m) m.classList.add('show');
}
function closeResetVisitorPasswordModal() {
    var m = document.getElementById('resetVisitorPasswordModal');
    if (m) m.classList.remove('show');
}

function saveResetVisitorPassword() {
    var id = document.getElementById('resetVisId').value;
    var np = document.getElementById('resetVisNew').value;
    var cp = document.getElementById('resetVisConfirm').value;
    var err = document.getElementById('resetVisErrAlert');
    err.style.display = 'none';

    if (!np || np.length < 6) {
        err.textContent = tx('Password must be at least 6 characters', 'ይለፍ ቃል ቢያንስ 6 ፊደላት መሆን አለበት');
        err.style.display = 'block';
        return;
    }
    if (np !== cp) {
        err.textContent = tx('Passwords do not match', 'ይለፍ ቃሎቹ አይዛመዱም');
        err.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btnSaveResetVis');
    btn.disabled = true;

    fetch('api/visitors.php?action=reset_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ visitor_id: id, new_password: np })
    })
    .then(function(r){
        return r.text().then(function(txt){
            try { return JSON.parse(txt); }
            catch (e) { throw new Error(txt ? txt.replace(/<[^>]+>/g, ' ').trim().slice(0, 180) : ('HTTP ' + r.status)); }
        });
    })
    .then(function(d){
        btn.disabled = false;
        if (d.success) {
            closeResetVisitorPasswordModal();
            showToast('success', tx('Visitor password reset.', 'የጎብኚ ይለፍ ቃል ተቀይሯል'));
        } else {
            err.textContent = d.message || tx('Reset failed', 'አልተሳካም');
            err.style.display = 'block';
        }
    })
    .catch(function(e){
        btn.disabled = false;
        err.textContent = (e && e.message && e.message !== 'Failed to fetch') ? e.message : tx('Could not reach server', 'ከአገልጋይ ጋር መገናኘት አልተቻለም');
        err.style.display = 'block';
    });
}

function deleteVisitor(id, name) {
    if (!confirm(tx('Permanently delete Visitor "' + name + '"?', 'ጎብኚ "' + name + '" ን በቋሚነት ማጥፋት ይፈልጋሉ?'))) return;

    fetch('api/visitors.php?action=delete&id=' + encodeURIComponent(id), {
        method: 'DELETE'
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) {
            showToast('success', tx('Visitor deleted.', 'ጎብኚው ተሰርዟል'));
            setTimeout(function(){ location.reload(); }, 700);
        } else {
            showToast('error', d.message || tx('Could not delete visitor', 'ማጥፋት አልተቻለም'));
        }
    })
    .catch(function(){
        showToast('error', tx('Network error', 'የመረብ ስህተት'));
    });
}
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>