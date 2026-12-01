<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Directory & Records — Official Modern Orthodox Theme
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

// HR officers need members.view permission
if (!$isAdmin) {
    $perms = $_SESSION['permissions'] ?? [];
    if (empty($perms['members.view'])) {
        header('Location: dashboard.php?error=forbidden');
        exit;
    }
}

// ── Inline translations ──────────────────────────────────────────────────────
$lang = $_SESSION['language'] ?? 'am';
$t = ($lang === 'en') ? [
    'title'         => 'Member Directory & Records',
    'subtitle'      => 'Search, filter, inspect and manage Sunday School members',
    'btn_register'  => 'Register New Member',
    'btn_import'    => 'Import from Excel',
    'btn_export'    => 'Excel Export',
    'stat_total'    => 'Total Members',
    'stat_active'   => 'Active Members',
    'stat_inactive' => 'Inactive',
    'stat_deceased' => 'Deceased (በእረፍተ ስጋ)',
    'stat_archived' => 'Archived',
    'search_lbl'    => 'Search (Name, ID, Phone)',
    'search_ph'     => 'WB-000001 / Name / Phone...',
    'dept_lbl'      => 'Department',
    'all_depts'     => 'All Departments',
    'status_lbl'    => 'Membership Status',
    'all_status'    => 'All Statuses',
    'active'        => 'Active',
    'inactive'      => 'Inactive',
    'deceased'      => 'Deceased (በእረፍተ ስጋ)',
    'archived'      => 'Archived',
    'btn_search'    => 'Search',
    'btn_clear'     => 'Reset Filters',
    'col_id'        => 'Member ID',
    'col_name'      => 'Full Name & Christian Name',
    'col_gender'    => 'Gender',
    'col_phone'     => 'Phone',
    'col_class'     => 'Class Level',
    'col_dept'      => 'Service Department',
    'col_regdate'   => 'Registration Date',
    'col_status'    => 'Status',
    'col_actions'   => 'Actions',
    'btn_view'      => 'Profile',
    'btn_edit'      => 'Edit',
    'btn_archive'   => 'Archive',
    'no_members'    => 'No members found matching the criteria',
    'secure_note'   => 'Confidential and Fayda data protected under strict church privacy rules',
    'gender_m'      => 'Male',
    'gender_f'      => 'Female',
    'showing'       => 'Showing',
    'of'            => 'of',
    'members_text'  => 'members',
] : [
    'title'         => 'የአባላት ማውጫ እና መዝገብ',
    'subtitle'      => 'ሁሉንም የሰንበት ትምህርት ቤት አባላት ይፈልጉ፣ ያጣሩ፣ ይመልከቱ እና ያስተዳድሩ',
    'btn_register'  => 'አዲስ አባል መዝግብ',
    'btn_import'    => 'ከኤክሴል አስገባ (Excel Import)',
    'btn_export'    => 'Excel አውርድ',
    'stat_total'    => 'ጠቅላላ አባላት',
    'stat_active'   => 'ንቁ አባላት (Active)',
    'stat_inactive' => 'ያልተንቀሳቀሱ (Inactive)',
    'stat_deceased' => 'በእረፍተ ስጋ የተለዩ',
    'stat_archived' => 'የተዘጉ (Archived)',
    'search_lbl'    => 'ፈልግ (በስም፣ በመለያ ቁጥር ወይም በስልክ)',
    'search_ph'     => 'WB-000001 / አበበ / 0911...',
    'dept_lbl'      => 'የአገልግሎት ክፍል',
    'all_depts'     => 'ሁሉም ክፍላት',
    'status_lbl'    => 'የአባልነት ሁኔታ',
    'all_status'    => 'ሁሉም ሁኔታዎች',
    'active'        => 'ንቁ (Active)',
    'inactive'      => 'ያልተንቀሳቀሰ (Inactive)',
    'archived'      => 'የተዘጋ (Archived)',
    'btn_search'    => 'ፈልግ',
    'btn_clear'     => 'አጽዳ',
    'col_id'        => 'መለያ ቁጥር',
    'col_name'      => 'ሙሉ ስም እና የክርስትና ስም',
    'col_gender'    => 'ጾታ',
    'col_phone'     => 'ስልክ ቁጥር',
    'col_class'     => 'የክፍል ደረጃ',
    'col_dept'      => 'የአገልግሎት ክፍል',
    'col_regdate'   => 'የተመዘገበበት ቀን',
    'col_status'    => 'ሁኔታ',
    'col_actions'   => 'ተግባራት',
    'btn_view'      => 'ግለ-ታሪክ',
    'btn_edit'      => 'ቀይር',
    'btn_archive'   => 'ሰርዝ',
    'no_members'    => 'ምንም የተመዘገቡ አባላት አልተገኙም',
    'secure_note'   => 'ጥንቃቄ የሚሹ መረጃዎች በደህንነት የተጠበቁ ናቸው',
    'gender_m'      => 'ወንድ',
    'gender_f'      => 'ሴት',
    'showing'       => 'የሚታዩት',
    'of'            => 'ከ',
    'members_text'  => 'አባላት',
];

// ── Filters & Pagination ─────────────────────────────────────────────────────
$search     = trim($_GET['search']     ?? '');
$department = trim($_GET['department'] ?? '');
$status     = trim($_GET['status']     ?? '');
$filterInc  = (trim($_GET['filter'] ?? '') === 'incomplete');
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 15;
$offset     = ($page - 1) * $perPage;

// ── Build Query ──────────────────────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(full_name LIKE ? OR id LIKE ? OR phone LIKE ? OR christian_name LIKE ?)';
    $like     = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($department !== '' && $department !== 'ALL') {
    $where[]  = 'department = ?';
    $params[] = $department;
}
if ($status !== '' && $status !== 'ALL') {
    $where[]  = 'status = ?';
    $params[] = $status;
} else {
    $where[] = "status != 'Archived'";
}
if ($filterInc) {
    $where[] = "(phone IS NULL OR phone = '' OR gender IS NULL OR gender = '' OR current_class IS NULL OR current_class = '' OR christian_name IS NULL OR christian_name = '' OR department IS NULL OR department = '')";
}

$whereSQL = implode(' AND ', $where);

// Total count matching filter
$countStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM members WHERE {$whereSQL}");
$countStmt->execute($params);
$total = (int)($countStmt->fetch()['cnt'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));

// Member records with profile completeness indicators
$dataStmt = $db->prepare("SELECT id, full_name, christian_name, gender, phone, current_class, department, status, deceased_date_eth, deceased_notes, registered_date, photo_path
    FROM members WHERE {$whereSQL}
    ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}");
$dataStmt->execute($params);
$members = $dataStmt->fetchAll();

// Global stats for KPI cards
$statStmt = $db->query("SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN status='Active'   THEN 1 ELSE 0 END) AS active,
    SUM(CASE WHEN status='Inactive' THEN 1 ELSE 0 END) AS inactive,
    SUM(CASE WHEN status='Deceased' THEN 1 ELSE 0 END) AS deceased,
    SUM(CASE WHEN status='Archived' THEN 1 ELSE 0 END) AS archived
FROM members");
$globalStats = $statStmt->fetch() ?: ['total'=>0, 'active'=>0, 'inactive'=>0, 'deceased'=>0, 'archived'=>0];

$incStmt = $db->query("SELECT COUNT(*) FROM members WHERE (phone IS NULL OR phone = '' OR gender IS NULL OR gender = '' OR current_class IS NULL OR current_class = '' OR christian_name IS NULL OR christian_name = '' OR department IS NULL OR department = '') AND status != 'Archived'");
$incompleteTotal = (int)($incStmt->fetchColumn() ?: 0);

// Check duplicate members count (1 member only rule)
$dupeStmt = $db->query("SELECT COUNT(*) FROM (
    SELECT full_name FROM members 
    WHERE full_name IS NOT NULL AND TRIM(full_name) != '' 
    GROUP BY LOWER(TRIM(full_name)) 
    HAVING COUNT(*) > 1
) AS dupes");
$dupeGroupsCount = (int)($dupeStmt->fetchColumn() ?: 0);

// Department dropdown options
$deptOptions = [];
try {
    $ffStmt = $db->prepare("SELECT options_json FROM form_fields WHERE field_key = 'department' LIMIT 1");
    $ffStmt->execute();
    $ffRow = $ffStmt->fetch();
    if ($ffRow && $ffRow['options_json']) {
        $deptOptions = json_decode($ffRow['options_json'], true) ?: [];
    }
} catch (\Exception $e) {}

if (empty($deptOptions)) {
    try {
        $dStmt = $db->query("SELECT DISTINCT department FROM members WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
        $deptOptions = $dStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
    } catch (\Exception $e) {}
}

if (empty($deptOptions)) {
    $deptOptions = [
        'ትምህርት እና ስልጠና ክፍል',
        'መርሐ ግብር እና ጉባኤያት ክፍል',
        'መረጃ እና የውስጥ ግንኙነት ክፍል',
        'መዝሙር እና ሥነ ጥበባት ክፍል',
        'የሰው ሀብት አስተዳደር ክፍል',
        'ልማት እና በጎ አድራጎት ክፍል',
        'በጀት እና ንብረት አስተዳደር ክፍል'
    ];
}

// Avatar Initials Helper
function getInitials($fullName, $gender = 'Male') {
    $name = trim($fullName);
    if (!$name) return ($gender === 'Female') ? '👩' : '🧑';
    $parts = preg_split('/\s+/', $name);
    if (count($parts) >= 2) {
        $c1 = mb_substr($parts[0], 0, 1, 'UTF-8');
        $c2 = mb_substr($parts[1], 0, 1, 'UTF-8');
        return $c1 . $c2;
    }
    return mb_substr($parts[0], 0, 2, 'UTF-8');
}

$pageVars = [
    'title'      => $t['title'],
    'activePage' => 'members',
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
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & DIRECTORY STYLES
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

/* Header */
.wb-header-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}
.wb-header-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
}
.wb-header-sub {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.wb-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

/* Custom Buttons */
.btn-wb-gold {
    background-color: var(--wb-primary);
    border: 1px solid #d4b574;
    color: var(--wb-dark);
    font-weight: 600;
    border-radius: 8px;
    padding: 8px 16px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13.5px;
}
.btn-wb-gold:hover {
    background-color: #dcbb78;
    color: var(--wb-dark);
    box-shadow: 0 3px 8px rgba(230, 201, 142, 0.4);
}

.btn-wb-primary {
    background-color: var(--wb-secondary);
    border: 1px solid var(--wb-secondary);
    color: #ffffff;
    font-weight: 600;
    border-radius: 8px;
    padding: 8px 16px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13.5px;
}
.btn-wb-primary:hover {
    background-color: var(--wb-secondary-hover);
    border-color: var(--wb-secondary-hover);
    color: #ffffff;
    box-shadow: 0 3px 8px rgba(139, 69, 19, 0.3);
}

.btn-wb-outline {
    background-color: transparent;
    border: 1px solid var(--wb-secondary);
    color: var(--wb-secondary);
    font-weight: 600;
    border-radius: 8px;
    padding: 7px 15px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13.5px;
}
.btn-wb-outline:hover {
    background-color: var(--wb-secondary);
    color: #ffffff;
}

.btn-wb-sm {
    padding: 5px 10px;
    font-size: 12.5px;
    border-radius: 6px;
}

/* KPI Cards Grid */
.wb-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(93, 64, 55, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.kpi-card {
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(93, 64, 55, 0.08);
}
.kpi-info .kpi-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 4px;
}
.kpi-info .kpi-val {
    font-size: 26px;
    font-weight: 700;
    color: var(--wb-accent);
    line-height: 1.1;
}
.kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}
.kpi-icon-gold {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
}
.kpi-icon-success {
    background: #d4edda;
    color: #198754;
}
.kpi-icon-secondary {
    background: #e9ecef;
    color: #6c757d;
}
.kpi-icon-brown {
    background: #fdf5e6;
    color: var(--wb-secondary);
}

/* Filter Card */
.wb-filter-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    padding: 18px 20px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(93, 64, 55, 0.03);
}
.wb-filter-form {
    display: grid;
    grid-template-columns: 2fr 1.5fr 1.5fr auto auto;
    gap: 14px;
    align-items: flex-end;
}
@media (max-width: 991px) {
    .wb-filter-form {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 575px) {
    .wb-filter-form {
        grid-template-columns: 1fr;
    }
}
.form-group-wb {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-group-wb label {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--wb-accent);
}
.input-wrap-wb {
    position: relative;
    display: flex;
    align-items: center;
}
.input-wrap-wb i {
    position: absolute;
    left: 12px;
    color: #8c827a;
    font-size: 14px;
    pointer-events: none;
}
.form-control-wb {
    width: 100%;
    height: 40px;
    padding: 8px 12px;
    padding-left: 36px;
    font-size: 13.5px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    background-color: #ffffff;
    color: var(--wb-dark);
    font-family: inherit;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.form-control-wb:focus, .form-select-wb:focus {
    border-color: var(--wb-secondary);
    box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.12);
    outline: none;
}
.form-select-wb {
    width: 100%;
    height: 40px;
    padding: 8px 12px;
    font-size: 13.5px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    background-color: #ffffff;
    color: var(--wb-dark);
    font-family: inherit;
    cursor: pointer;
}

/* Table Card & Modern Table */
.wb-table-wrapper {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    margin-bottom: 24px;
}
.wb-table-topbar {
    padding: 14px 20px;
    border-bottom: 1px solid var(--wb-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #fdfbf7;
    font-size: 13px;
}
.wb-table-topbar .count-info {
    font-weight: 500;
    color: var(--wb-accent);
}
.wb-table-topbar .secure-tag {
    color: #6b5744;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}
.table-wb {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}
.table-wb thead th {
    background-color: #f6efe0;
    color: var(--wb-accent);
    font-weight: 700;
    padding: 12px 16px;
    border-bottom: 2px solid var(--wb-primary);
    white-space: nowrap;
}
.table-wb tbody tr {
    border-bottom: 1px solid var(--wb-border);
    transition: background-color 0.15s ease;
    vertical-align: middle;
}
.table-wb tbody tr:hover {
    background-color: #fdfaf3;
}
/* Red highlight / alert line for members with incomplete information */
.table-wb tbody tr.incomplete-profile {
    background-color: #fff5f5 !important;
    border-left: 4px solid #ef4444 !important;
}
.table-wb tbody tr.incomplete-profile:hover {
    background-color: #fee2e2 !important;
}
.incomplete-pill {
    background-color: #fef2f2;
    color: #dc2626;
    border: 1px solid #fca5a5;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    margin-top: 3px;
    white-space: nowrap;
}
.table-wb td {
    padding: 12px 16px;
}

/* Badges & Avatars */
.badge-wb-id {
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    font-family: 'Inter', monospace;
    font-weight: 700;
    font-size: 12px;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-block;
    white-space: nowrap;
}
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 2px solid var(--wb-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13.5px;
    overflow: hidden;
    flex-shrink: 0;
}
.avatar-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.member-name-block {
    display: flex;
    align-items: center;
    gap: 12px;
}
.member-text-wrap a {
    color: var(--wb-secondary);
    text-decoration: none;
    font-weight: 600;
    font-size: 13.5px;
    display: inline-block;
}
.member-text-wrap a:hover {
    color: var(--wb-secondary-hover);
    text-decoration: underline;
}
.member-text-wrap .christian-sub {
    font-size: 11.5px;
    color: #7b6f63;
    display: block;
    margin-top: 1px;
}

.badge-status-active {
    background-color: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.badge-status-inactive {
    background-color: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.badge-status-deceased {
    background-color: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.kpi-icon-dark {
    background-color: #f1f5f9;
    color: #475569;
}
.row-deceased {
    background-color: #f8fafc !important;
    opacity: 0.88;
}
.row-deceased:hover {
    background-color: #f1f5f9 !important;
}

.badge-status-archived {
    background-color: #e2e3e5;
    color: #41464b;
    border: 1px solid #d3d6d8;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.badge-gender {
    font-size: 11.5px;
    font-weight: 500;
    color: #555;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Actions Cell */
.actions-cell {
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-action-icon {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    border: 1px solid var(--wb-border);
    background: #ffffff;
    color: var(--wb-accent);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13.5px;
    text-decoration: none;
    transition: all 0.15s ease;
    cursor: pointer;
}
.btn-action-icon:hover {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
    border-color: var(--wb-primary);
}
.btn-action-archive:hover {
    background: #f8d7da;
    color: #842029;
    border-color: #f5c2c7;
}

/* Empty State */
.wb-empty-box {
    text-align: center;
    padding: 48px 20px;
}
.wb-empty-icon {
    font-size: 48px;
    color: #bfa888;
    margin-bottom: 12px;
}
.wb-empty-box h3 {
    font-size: 17px;
    color: var(--wb-accent);
    margin-bottom: 8px;
}
.wb-empty-box p {
    font-size: 13px;
    color: #7b6f63;
    margin-bottom: 18px;
}

/* Pagination */
.wb-pagination-wrap {
    padding: 14px 20px;
    background: #fdfbf7;
    border-top: 1px solid var(--wb-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
.wb-pagination {
    display: flex;
    gap: 6px;
    align-items: center;
    list-style: none;
    padding: 0;
    margin: 0;
}
.wb-page-btn {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border: 1px solid var(--wb-border);
    background: #ffffff;
    color: var(--wb-accent);
    font-size: 13px;
    font-weight: 600;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.15s ease;
}
.wb-page-btn:hover {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
    border-color: var(--wb-primary);
}
.wb-page-btn.active {
    background: var(--wb-secondary);
    color: #ffffff;
    border-color: var(--wb-secondary);
}

/* Directory Sub-Navigation Tabs */
.wb-subnav-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--wb-border);
}
.wb-subnav-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 10px;
    border: 1px solid var(--wb-border);
    background: #ffffff;
    color: var(--wb-accent);
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.18s ease;
}
.wb-subnav-tab:hover {
    background: var(--wb-primary-light);
    border-color: var(--wb-primary);
    color: var(--wb-secondary);
}
.wb-subnav-tab.active {
    background: var(--wb-secondary);
    border-color: var(--wb-secondary);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(139, 69, 19, 0.22);
}
.wb-subnav-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(93, 64, 55, 0.1);
    color: var(--wb-accent);
}
.wb-subnav-tab.active .wb-subnav-badge {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

/* Card / List View Toggle & Card Grid */
.wb-view-toggle {
    display: inline-flex;
    background: #f1ece0;
    padding: 3px;
    border-radius: 8px;
    border: 1px solid var(--wb-border);
    gap: 3px;
}
.btn-view-mode {
    border: none;
    background: transparent;
    color: var(--wb-accent);
    font-size: 12px;
    font-weight: 600;
    padding: 5px 11px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-view-mode:hover {
    background: rgba(139, 69, 19, 0.08);
}
.btn-view-mode.active {
    background: var(--wb-secondary);
    color: #ffffff;
}
.wb-member-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(295px, 1fr));
    gap: 16px;
    padding: 20px;
}
.wb-member-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(93, 64, 55, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.wb-member-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(93, 64, 55, 0.1);
}
.wb-member-card.card-deceased {
    border-top: 4px solid #475569;
    background: #fbfcfd;
}
.wb-member-card.card-incomplete {
    border-left: 4px solid #ef4444;
}
.wb-member-card-head {
    padding: 10px 14px;
    background: #fdfbf7;
    border-bottom: 1px solid var(--wb-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.wb-member-card-body {
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;
}
.wb-member-card-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    font-size: 12px;
}
.wb-mc-box {
    background: #faf8f5;
    border: 1px solid #ede7da;
    border-radius: 7px;
    padding: 6px 9px;
}
.wb-mc-lbl {
    font-size: 10.5px;
    color: #7b6f63;
    display: block;
}
.wb-mc-val {
    font-weight: 600;
    color: var(--wb-dark);
    word-break: break-word;
}
.wb-member-card-foot {
    padding: 10px 14px;
    background: #fdfbf7;
    border-top: 1px solid var(--wb-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

html[data-theme="dark"] .wb-subnav-tab {
    background: #1b1e24;
    border-color: #2e333d;
    color: #e6c98e;
}
html[data-theme="dark"] .wb-subnav-tab.active {
    background: #8B4513;
    border-color: #8B4513;
    color: #ffffff;
}
html[data-theme="dark"] .wb-filter-card,
html[data-theme="dark"] .wb-table-wrapper,
html[data-theme="dark"] .wb-member-card {
    background: #1b1e24;
    border-color: #2e333d;
    color: #e6e8ec;
}
html[data-theme="dark"] .wb-table-topbar,
html[data-theme="dark"] .wb-member-card-head,
html[data-theme="dark"] .wb-member-card-foot,
html[data-theme="dark"] .wb-pagination-wrap {
    background: #22262e;
    border-color: #2e333d;
}
html[data-theme="dark"] .wb-mc-box {
    background: #252a34;
    border-color: #343a46;
}
html[data-theme="dark"] .wb-mc-val {
    color: #f1f5f9;
}
html[data-theme="dark"] .wb-view-toggle {
    background: #252a34;
    border-color: #343a46;
}
html[data-theme="dark"] .btn-view-mode {
    color: #e6c98e;
}
</style>


<!-- =====================================================================
     MARK DECEASED MODAL (Ethiopian Calendar Date & Memorial Notes)
====================================================================== -->
<div class="modal fade" id="markDeceasedModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border:none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: #f8fafc; border-bottom: 2px solid #64748b;">
                <h6 class="modal-title fw-bold" style="color: #1e293b;">
                    <i class="bi bi-heartbreak-fill text-secondary me-2"></i>
                    <span><?php echo ($lang === 'en') ? 'Record Member Passing (በእረፍተ ስጋ መመዝገቢያ)' : 'አባልን በእረፍተ ስጋ መመዝገቢያ'; ?></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form onsubmit="submitMarkDeceased(event)">
                <input type="hidden" id="decMemberId">
                <div class="modal-body p-4">
                    <div class="p-2 mb-3 bg-light border rounded">
                        <div class="small text-muted"><?php echo ($lang === 'en') ? 'Member Name & ID:' : 'የአባል ስም እና መለያ፡'; ?></div>
                        <strong class="text-dark fs-6" id="decMemberName"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            <?php echo ($lang === 'en') ? 'Date of Passing (Ethiopian Calendar E.C.)' : 'ያረፉበት ቀን (የኢትዮጵያ ዘመን አቆጣጠር)'; ?>
                        </label>
                        <input type="text" id="decDateEth" data-ec-datepicker="1" class="form-control" placeholder="<?php echo ($lang === 'en') ? 'YYYY-MM-DD (E.C.) e.g. 2019-03-15' : 'ምሳሌ፡ 2019-03-15 (ዓ.ም)'; ?>">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark">
                            <?php echo ($lang === 'en') ? 'Memorial Notes / Prayer Request' : 'የመታሰቢያ ማስታወሻ / የፀሎት ጥያቄ'; ?>
                        </label>
                        <textarea id="decNotes" class="form-control" rows="3" placeholder="<?php echo ($lang === 'en') ? 'Enter details, memorial service info, etc.' : 'የፍትሐት ወይም የመታሰቢያ መረጃ እዚህ ያስገቡ...'; ?>"></textarea>
                    </div>

                    <div class="alert alert-secondary py-2 px-3 mt-3 small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo ($lang === 'en') ? 'This member will be excluded from attendance roll-calls and marked as Deceased across the system.' : 'ይህ አባል ከአቴንዳንስ ጥሪዎች ውጭ ሆኖ በሲስተሙ ውስጥ በእረፍተ ስጋ የተለየ ተብሎ ይመዘገባል።'; ?>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?php echo ($lang === 'en') ? 'Cancel' : 'ሰርዝ'; ?></button>
                    <button type="submit" class="btn btn-sm btn-dark fw-bold px-3" id="btnSubmitDeceased">
                        <i class="bi bi-check2-circle me-1"></i> <?php echo ($lang === 'en') ? 'Save Record' : 'መዝግብ'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Sub-Navigation Tabs: All Members & Deceased Memorial Page -->
<div class="wb-subnav-tabs">
    <a href="members-list.php" class="wb-subnav-tab <?php echo ($status !== 'Deceased') ? 'active' : ''; ?>">
        <i class="bi bi-people-fill"></i>
        <span><?php echo ($lang === 'en') ? 'All Members Directory' : 'የአባላት ማውጫ'; ?></span>
        <span class="wb-subnav-badge"><?php echo max(0, (int)($globalStats['total'] ?? 0) - (int)($globalStats['archived'] ?? 0)); ?></span>
    </a>
    <a href="deceased-members.php" class="wb-subnav-tab <?php echo ($status === 'Deceased') ? 'active' : ''; ?>">
        <i class="bi bi-heartbreak-fill"></i>
        <span><?php echo ($lang === 'en') ? 'Deceased Members (Memorial)' : 'በእረፍተ ስጋ የተለዩ አባላት'; ?></span>
        <span class="wb-subnav-badge"><?php echo (int)($globalStats['deceased'] ?? 0); ?></span>
    </a>
</div>

<!-- Page Header Bar -->
<div class="wb-header-bar">
    <div>
        <h2 class="wb-header-title" data-i18n="dir_title"><?php echo htmlspecialchars($t['title']); ?></h2>
        <p class="wb-header-sub" data-i18n="dir_subtitle"><?php echo htmlspecialchars($t['subtitle']); ?></p>
    </div>
    <div class="wb-header-actions">
        <a href="reports.php" class="btn-wb-outline">
            <i class="bi bi-file-earmark-excel-fill"></i> <span data-i18n="btn_export_excel"><?php echo htmlspecialchars($t['btn_export']); ?></span>
        </a>
        <a href="reports.php" class="btn-wb-outline">
            <i class="bi bi-funnel-fill"></i> <span data-i18n="btn_filtered_reports"><?php echo ($lang === 'en') ? 'Filtered Report' : 'ሪፖርት አውጣ'; ?></span>
        </a>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn-wb-outline" onclick="triggerDeduplication()" title="<?php echo ($lang === 'en') ? 'Scan database & remove duplicate member registrations' : 'የተደገፉ የአባላት መረጃዎችን መርምርና አጽዳ'; ?>">
                <i class="bi bi-person-x-fill text-danger"></i> <span><?php echo ($lang === 'en') ? 'Clean Duplicates' : 'ተደራራቢዎችን አጽዳ'; ?></span>
            </button>
            <a href="register-member.php" class="btn-wb-gold">
                <i class="bi bi-person-plus-fill"></i> <span data-i18n="btn_new_member"><?php echo htmlspecialchars($t['btn_register']); ?></span>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($dupeGroupsCount > 0): ?>
    <div class="alert alert-danger d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm border-0" style="background-color: #fee2e2; color: #991b1b; border-left: 5px solid #dc2626 !important;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-exclamation-octagon-fill fs-3 text-danger"></i>
            <div>
                <strong style="font-size: 15px;"><?php echo ($lang === 'en') ? 'Duplicate Member Records Detected!' : 'የተደገፉ የአባላት መረጃዎች ተገኝተዋል!'; ?></strong>
                <div style="font-size: 13px;"><?php echo ($lang === 'en') ? "There are {$dupeGroupsCount} member name groups with duplicate registrations. Each member should only be registered once." : "በሲስተሙ ውስጥ {$dupeGroupsCount} የተደገሙ የአባላት ስሞች ተገኝተዋል። አንድ አባል መመዝገብ ያለበት አንድ ጊዜ ብቻ ነው።"; ?></div>
            </div>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-sm btn-danger fw-bold text-nowrap ms-2" onclick="triggerDeduplication()">
                <i class="bi bi-trash3-fill me-1"></i> <?php echo ($lang === 'en') ? 'Remove Duplicates Now' : 'አሁን አጽዳ (Remove Duplicates)'; ?>
            </button>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['imported'])): ?>
    <div class="alert alert-success d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm border-0" style="background-color: #d1e7dd; color: #0f5132;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-check-circle-fill fs-3 text-success"></i>
            <div>
                <strong style="font-size: 15px;"><?php echo ($lang === 'en') ? 'Bulk Import Successful!' : 'የጅምላ ምዝገባው በተሳካ ሁኔታ ተጠናቋል!'; ?></strong>
                <div style="font-size: 13px;"><?php echo ($lang === 'en') ? ((int)$_GET['imported'] . ' members were registered with auto-generated IDs.') : ((int)$_GET['imported'] . ' አባላት በራስ-ሰር በተሰጣቸው መለያ ቁጥር (ID) በተሳካ ሁኔታ ተመዝግበዋል።'); ?></div>
            </div>
        </div>
        <button type="button" class="btn-close" onclick="this.parentElement.remove();"></button>
    </div>
<?php endif; ?>

<?php if ($incompleteTotal > 0 && !$filterInc): ?>
    <div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm border-0" style="background-color: #fff5f5; color: #991b1b; border-left: 5px solid #ef4444 !important;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-exclamation-triangle-fill fs-3 text-danger"></i>
            <div>
                <strong style="font-size: 14.5px;"><?php echo ($lang === 'en') ? 'Incomplete Member Profiles' : 'መረጃቸው ያልተሟላ አባላት ማሳሰቢያ'; ?></strong>
                <div style="font-size: 12.5px;"><?php echo ($lang === 'en') ? "{$incompleteTotal} members are missing essential profile information (highlighted with red lines below). Click 'Complete' on any row to fill their remaining details." : "{$incompleteTotal} አባላት ሙሉ መረጃ አልተሞላላቸውም (ከታች በደማቅ ቀይ መስመር ተለይተዋል)። 'አሟላ (Complete)' የሚለውን በመጫን ተጨማሪ መረጃዎችን ማሟላት ይችላሉ።"; ?></div>
            </div>
        </div>
        <a href="members-list.php?filter=incomplete" class="btn btn-sm btn-outline-danger fw-bold text-nowrap ms-2">
            <i class="bi bi-funnel-fill"></i> <?php echo ($lang === 'en') ? "View {$incompleteTotal} Incomplete" : "{$incompleteTotal} ያልተሟሉትን አሳይ"; ?>
        </a>
    </div>
<?php endif; ?>

<!-- 5 KPI Cards Row -->
<div class="wb-kpi-grid">
    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['stat_total']); ?></div>
            <div class="kpi-val"><?php echo (int)($globalStats['total'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-gold">
            <i class="bi bi-people-fill"></i>
        </div>
    </div>
    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['stat_active']); ?></div>
            <div class="kpi-val text-success" style="color: #198754;"><?php echo (int)($globalStats['active'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-success">
            <i class="bi bi-person-check-fill"></i>
        </div>
    </div>
    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['stat_inactive']); ?></div>
            <div class="kpi-val text-secondary" style="color: #6c757d;"><?php echo (int)($globalStats['inactive'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-secondary">
            <i class="bi bi-person-dash-fill"></i>
        </div>
    </div>
    <a href="members-list.php?filter=incomplete" class="card-wb kpi-card text-decoration-none" style="border-left: 4px solid #ef4444;">
        <div class="kpi-info">
            <div class="kpi-label text-danger fw-bold"><?php echo ($lang === 'en') ? 'Incomplete Profiles' : 'መረጃ ያልተሟላ'; ?></div>
            <div class="kpi-val text-danger"><?php echo $incompleteTotal; ?></div>
        </div>
        <div class="kpi-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
    </a>
    <a href="deceased-members.php" class="card-wb kpi-card text-decoration-none" style="border-left: 4px solid #64748b;">
        <div class="kpi-info">
            <div class="kpi-label text-secondary fw-bold"><?php echo htmlspecialchars($t['stat_deceased'] ?? 'በእረፍተ ስጋ የተለዩ'); ?></div>
            <div class="kpi-val" style="color: #475569;"><?php echo (int)($globalStats['deceased'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-dark">
            <i class="bi bi-heartbreak-fill"></i>
        </div>
    </a>
    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['stat_archived']); ?></div>
            <div class="kpi-val" style="color: var(--wb-secondary);"><?php echo (int)($globalStats['archived'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-brown">
            <i class="bi bi-archive-fill"></i>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="wb-filter-card">
    <form method="GET" action="" class="wb-filter-form">
        <div class="form-group-wb">
            <label><?php echo htmlspecialchars($t['search_lbl']); ?></label>
            <div class="input-wrap-wb">
                <i class="bi bi-search"></i>
                <input type="text" name="search" class="form-control-wb"
                       placeholder="<?php echo htmlspecialchars($t['search_ph']); ?>"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>

        <div class="form-group-wb">
            <label><?php echo htmlspecialchars($t['dept_lbl']); ?></label>
            <select name="department" class="form-select-wb">
                <option value=""><?php echo htmlspecialchars($t['all_depts']); ?></option>
                <?php foreach ($deptOptions as $opt): ?>
                    <option value="<?php echo htmlspecialchars($opt); ?>"
                            <?php echo $department === $opt ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($opt); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group-wb">
            <label><?php echo htmlspecialchars($t['status_lbl']); ?></label>
            <select name="status" class="form-select-wb">
                <option value=""><?php echo htmlspecialchars($t['all_status']); ?></option>
                <option value="Active"   <?php echo $status === 'Active'   ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['active']); ?></option>
                <option value="Inactive" <?php echo $status === 'Inactive' ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['inactive']); ?></option>
                <option value="Deceased" <?php echo $status === 'Deceased' ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['deceased'] ?? 'Deceased (በእረፍተ ስጋ)'); ?></option>
                <option value="Archived" <?php echo $status === 'Archived' ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['archived']); ?></option>
            </select>
        </div>

        <div>
            <button type="submit" class="btn-wb-primary" style="height: 40px; width: 100%; justify-content: center;">
                <i class="bi bi-search"></i> <?php echo htmlspecialchars($t['btn_search']); ?>
            </button>
        </div>

        <?php if ($search || $department || $status || $filterInc): ?>
            <div>
                <a href="members-list.php" class="btn-wb-outline" style="height: 40px; justify-content: center;">
                    <i class="bi bi-arrow-counterclockwise"></i> <?php echo htmlspecialchars($t['btn_clear']); ?>
                </a>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php if ($status === 'Deceased'): ?>
    <div class="alert alert-secondary d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm border-0" style="background-color: #f1f5f9; color: #1e293b; border-left: 5px solid #475569 !important;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-peace fs-3 text-secondary"></i>
            <div>
                <strong style="font-size: 14.5px;"><?php echo ($lang === 'en') ? 'Deceased Members View (በእረፍተ ስጋ የተለዩ)' : 'በእረፍተ ስጋ የተለዩ አባላት ማውጫ'; ?></strong>
                <div style="font-size: 12.5px;"><?php echo ($lang === 'en') ? 'Switch between Card and List view below, or open the dedicated Deceased Memorial page.' : 'ከታች በካርድ ወይም በዝርዝር (Card / List) መመልከት ወይም ሙሉ የመታሰቢያ ገጹን መክፈት ይችላሉ።'; ?></div>
            </div>
        </div>
        <a href="deceased-members.php" class="btn btn-sm btn-dark fw-bold text-nowrap ms-2">
            <i class="bi bi-window-fullscreen me-1"></i> <?php echo ($lang === 'en') ? 'Open Memorial Page' : 'የመታሰቢያ ገጽ ክፈት'; ?>
        </a>
    </div>
<?php endif; ?>

<!-- Table Container -->
<div class="wb-table-wrapper">
    <div class="wb-table-topbar">
        <span class="count-info">
            <?php echo htmlspecialchars($t['showing']); ?> <strong><?php echo count($members); ?></strong> <?php echo htmlspecialchars($t['of']); ?> <strong><?php echo $total; ?></strong> <?php echo htmlspecialchars($t['members_text']); ?>
        </span>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="wb-view-toggle" role="group" aria-label="View Mode">
                <button type="button" class="btn-view-mode" id="btnDirViewList" onclick="setDirectoryView('list')">
                    <i class="bi bi-list-ul"></i> <span><?php echo ($lang === 'en') ? 'List' : 'ዝርዝር'; ?></span>
                </button>
                <button type="button" class="btn-view-mode" id="btnDirViewCard" onclick="setDirectoryView('card')">
                    <i class="bi bi-grid-3x3-gap-fill"></i> <span><?php echo ($lang === 'en') ? 'Card' : 'ካርድ'; ?></span>
                </button>
            </div>
            <?php if ($isAdmin && !empty($members)): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" id="btnToggleMarkAll" onclick="toggleMarkAllRows()">
                    <i class="bi bi-check2-square me-1"></i> <span id="markAllBtnText"><?php echo ($lang === 'en') ? 'Select All' : 'ሁሉንም ምረጥ (Select All)'; ?></span>
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-semibold" id="btnDeleteSelected" onclick="deleteSelectedMembers()" disabled>
                    <i class="bi bi-trash3-fill me-1"></i> <?php echo ($lang === 'en') ? 'Delete Selected' : 'የተመረጡትን አጥፋ'; ?> (<span id="selectedCountBadge">0</span>)
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" id="btnDeleteAllMembers" onclick="deleteAllMembers()">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i> <?php echo ($lang === 'en') ? 'Delete All' : 'ሁሉንም አጥፋ (Delete All)'; ?>
                </button>
            <?php endif; ?>
            <span class="secure-tag">
                <i class="bi bi-shield-lock-fill text-success"></i> <?php echo htmlspecialchars($t['secure_note']); ?>
            </span>
        </div>
    </div>

    <?php if (empty($members)): ?>
        <div class="wb-empty-box">
            <div class="wb-empty-icon"><i class="bi bi-people"></i></div>
            <h3><?php echo htmlspecialchars($t['no_members']); ?></h3>
            <p><?php echo ($lang === 'en') ? 'No members found matching the specified criteria. Please adjust your filters or register a new member.' : 'የተጠቀሱትን መስፈርቶች የሚያሟላ አባል አልተገኘም። እባክዎ ፍለጋውን ያሻሽሉ ወይም አዲስ አባል ይመዝግቡ።'; ?></p>
            <?php if ($isAdmin): ?>
                <a href="register-member.php" class="btn-wb-gold">
                    <i class="bi bi-person-plus-fill"></i> <?php echo htmlspecialchars($t['btn_register']); ?>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive" id="dirListView">
            <table class="table-wb">
                <thead>
                    <tr>
                        <?php if ($isAdmin): ?>
                        <th style="width: 38px; text-align: center;">
                            <input type="checkbox" class="form-check-input" id="selectAllMembers" onchange="onSelectAllCheckbox(this.checked)" title="<?php echo ($lang === 'en') ? 'Select all on this page' : 'በዚህ ገጽ ያሉትን ሁሉንም ምረጥ'; ?>">
                        </th>
                        <?php endif; ?>
                        <th><?php echo htmlspecialchars($t['col_id']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_name']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_gender']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_phone']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_class']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_dept']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_regdate']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_status']); ?></th>
                        <th style="text-align: right;"><?php echo htmlspecialchars($t['col_actions']); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <?php
                        // Check profile completeness (if essential fields are missing)
                        $missingFields = [];
                        if (empty($m['phone'])) $missingFields[] = 'Phone';
                        if (empty($m['gender'])) $missingFields[] = 'Gender';
                        if (empty($m['current_class'])) $missingFields[] = 'Class';
                        if (empty($m['christian_name'])) $missingFields[] = 'Christian Name';
                        if (empty($m['department'])) $missingFields[] = 'Department';
                        
                        $isIncomplete = count($missingFields) > 0;
                        ?>
                        <tr class="<?php echo ($m['status'] === 'Deceased') ? 'row-deceased' : ($isIncomplete ? 'incomplete-profile' : ''); ?>">
                            <?php if ($isAdmin): ?>
                            <td style="text-align: center;">
                                <input type="checkbox" class="form-check-input member-row-check" value="<?php echo htmlspecialchars($m['id']); ?>" onchange="updateBulkSelectionUI()">
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="badge-wb-id"><?php echo htmlspecialchars($m['id']); ?></span>
                                <?php if ($isIncomplete): ?>
                                    <div class="incomplete-pill" title="<?php echo ($lang === 'en') ? 'Missing: ' . implode(', ', $missingFields) : 'ያልተሟላ: ' . implode(', ', $missingFields); ?>">
                                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo ($lang === 'en') ? 'Incomplete' : 'ያልተሟላ'; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="member-name-block">
                                    <div class="avatar-circle">
                                        <?php if (!empty($m['photo_path'])): ?>
                                            <img src="api/photo.php?id=<?php echo urlencode($m['id']); ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>">
                                        <?php else: ?>
                                            <?php echo htmlspecialchars(getInitials($m['full_name'], $m['gender'] ?? 'Male')); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="member-text-wrap">
                                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>">
                                            <?php echo htmlspecialchars($m['full_name']); ?>
                                        </a>
                                        <?php if (!empty($m['christian_name'])): ?>
                                            <span class="christian-sub">
                                                <i class="bi bi-bookmark-fill" style="color: var(--wb-primary); font-size: 10px;"></i> 
                                                <?php echo ($lang === 'en') ? 'Christian: ' : 'ክርስትና፡ '; ?><?php echo htmlspecialchars($m['christian_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-gender">
                                    <?php if ($m['gender'] === 'Male'): ?>
                                        <i class="bi bi-gender-male text-primary"></i> <?php echo htmlspecialchars($t['gender_m']); ?>
                                    <?php elseif ($m['gender'] === 'Female'): ?>
                                        <i class="bi bi-gender-female" style="color:#a83279;"></i> <?php echo htmlspecialchars($t['gender_f']); ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td style="font-family: 'Inter', monospace; font-size: 12.5px;"><?php echo htmlspecialchars($m['phone'] ?? '—'); ?></td>
                            <td><span class="badge bg-light text-dark border" style="font-size: 11.5px;"><?php echo htmlspecialchars($m['current_class'] ?? '—'); ?></span></td>
                            <td style="max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($m['department'] ?? ''); ?>">
                                <?php echo htmlspecialchars($m['department'] ?? '—'); ?>
                            </td>
                            <td style="font-size: 12px; color: #7b6f63;"><?php echo htmlspecialchars($m['registered_date'] ?? '—'); ?></td>
                            <td>
                                <?php if ($m['status'] === 'Active'): ?>
                                    <span class="badge-status-active"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($t['active']); ?></span>
                                <?php elseif ($m['status'] === 'Inactive'): ?>
                                    <span class="badge-status-inactive"><i class="bi bi-dash-circle-fill"></i> <?php echo htmlspecialchars($t['inactive']); ?></span>
                                <?php elseif ($m['status'] === 'Deceased'): ?>
                                    <span class="badge-status-deceased" title="<?php echo htmlspecialchars(($m['deceased_date_eth'] ? 'ያረፉበት ቀን፡ ' . $m['deceased_date_eth'] : '') . ($m['deceased_notes'] ? ' • ' . $m['deceased_notes'] : '')); ?>">
                                        <i class="bi bi-cross text-secondary"></i> <?php echo ($lang === 'en') ? 'Deceased' : 'በእረፍተ ስጋ'; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status-archived"><i class="bi bi-archive-fill"></i> <?php echo htmlspecialchars($m['status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <div class="actions-cell" style="justify-content: flex-end;">
                                    <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>"
                                       class="btn-action-icon" title="<?php echo htmlspecialchars($t['btn_view']); ?>">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <?php if ($isIncomplete): ?>
                                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>&edit=1"
                                           class="btn btn-sm btn-outline-danger py-0 px-2 fw-bold" style="font-size: 11px;" title="<?php echo ($lang === 'en') ? 'Complete profile details' : 'ያልተሟላውን መረጃ ሙሉ'; ?>">
                                            <i class="bi bi-pencil-square"></i> <?php echo ($lang === 'en') ? 'Complete' : 'አሟላ'; ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($isAdmin): ?>
                                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>&edit=1"
                                           class="btn-action-icon" title="<?php echo htmlspecialchars($t['btn_edit']); ?>">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <button type="button" class="btn-action-icon btn-action-archive"
                                                title="<?php echo htmlspecialchars($t['btn_archive']); ?>"
                                                onclick="archiveMember('<?php echo htmlspecialchars($m['id']); ?>','<?php echo htmlspecialchars(addslashes($m['full_name'])); ?>')">
                                            <i class="bi bi-archive-fill"></i>
                                        </button>
                                        <?php if ($m['status'] !== 'Deceased'): ?>
                                            <button type="button" class="btn-action-icon" style="color: #475569;"
                                                    title="<?php echo ($lang === 'en') ? 'Mark as Deceased (በእረፍተ ስጋ)' : 'በእረፍተ ስጋ መዝግብ'; ?>"
                                                    onclick="openMarkDeceasedModal('<?php echo htmlspecialchars($m['id']); ?>','<?php echo htmlspecialchars(addslashes($m['full_name'])); ?>')">
                                                <i class="bi bi-heartbreak"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View Grid -->
        <div class="wb-member-cards-grid" id="dirCardView" style="display: none;">
            <?php foreach ($members as $m): ?>
                <?php
                $missingFields = [];
                if (empty($m['phone'])) $missingFields[] = 'Phone';
                if (empty($m['gender'])) $missingFields[] = 'Gender';
                if (empty($m['current_class'])) $missingFields[] = 'Class';
                if (empty($m['christian_name'])) $missingFields[] = 'Christian Name';
                if (empty($m['department'])) $missingFields[] = 'Department';
                $isIncomplete = count($missingFields) > 0;
                $isDeceased = ($m['status'] === 'Deceased');
                ?>
                <div class="wb-member-card <?php echo $isDeceased ? 'card-deceased' : ($isIncomplete ? 'card-incomplete' : ''); ?>">
                    <div class="wb-member-card-head">
                        <span class="badge-wb-id"><?php echo htmlspecialchars($m['id']); ?></span>
                        <?php if ($m['status'] === 'Active'): ?>
                            <span class="badge-status-active"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($t['active']); ?></span>
                        <?php elseif ($m['status'] === 'Inactive'): ?>
                            <span class="badge-status-inactive"><i class="bi bi-dash-circle-fill"></i> <?php echo htmlspecialchars($t['inactive']); ?></span>
                        <?php elseif ($isDeceased): ?>
                            <span class="badge-status-deceased"><i class="bi bi-peace"></i> <?php echo ($lang === 'en') ? 'Deceased' : 'በእረፍተ ስጋ'; ?></span>
                        <?php else: ?>
                            <span class="badge-status-archived"><i class="bi bi-archive-fill"></i> <?php echo htmlspecialchars($m['status']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="wb-member-card-body">
                        <div class="member-name-block">
                            <div class="avatar-circle" style="width:48px;height:48px;font-size:15px;">
                                <?php if (!empty($m['photo_path'])): ?>
                                    <img src="api/photo.php?id=<?php echo urlencode($m['id']); ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>">
                                <?php else: ?>
                                    <?php echo htmlspecialchars(getInitials($m['full_name'], $m['gender'] ?? 'Male')); ?>
                                <?php endif; ?>
                            </div>
                            <div class="member-text-wrap" style="min-width:0;">
                                <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>" style="font-size:14.5px;">
                                    <?php echo htmlspecialchars($m['full_name']); ?>
                                </a>
                                <?php if (!empty($m['christian_name'])): ?>
                                    <span class="christian-sub">
                                        <i class="bi bi-bookmark-fill" style="color: var(--wb-primary); font-size: 10px;"></i>
                                        <?php echo ($lang === 'en') ? 'Christian: ' : 'ክርስትና፡ '; ?><?php echo htmlspecialchars($m['christian_name']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($isIncomplete && !$isDeceased): ?>
                                    <div class="incomplete-pill" title="<?php echo htmlspecialchars(implode(', ', $missingFields)); ?>">
                                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo ($lang === 'en') ? 'Incomplete' : 'ያልተሟላ'; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="wb-member-card-meta">
                            <?php if ($isDeceased): ?>
                                <div class="wb-mc-box" style="grid-column: 1 / -1; background: #f1f5f9; border-color: #cbd5e1;">
                                    <span class="wb-mc-lbl"><?php echo ($lang === 'en') ? 'Date of Passing (E.C.)' : 'ያረፉበት ቀን (ኢ.ዓ)'; ?></span>
                                    <span class="wb-mc-val"><?php echo !empty($m['deceased_date_eth']) ? htmlspecialchars($m['deceased_date_eth']) : '—'; ?></span>
                                </div>
                            <?php else: ?>
                                <div class="wb-mc-box">
                                    <span class="wb-mc-lbl"><?php echo htmlspecialchars($t['col_phone']); ?></span>
                                    <span class="wb-mc-val" style="font-family: 'Inter', monospace;"><?php echo htmlspecialchars($m['phone'] ?: '—'); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="wb-mc-box">
                                <span class="wb-mc-lbl"><?php echo htmlspecialchars($t['col_gender']); ?></span>
                                <span class="wb-mc-val">
                                    <?php if ($m['gender'] === 'Male'): ?>
                                        <?php echo htmlspecialchars($t['gender_m']); ?>
                                    <?php elseif ($m['gender'] === 'Female'): ?>
                                        <?php echo htmlspecialchars($t['gender_f']); ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="wb-mc-box">
                                <span class="wb-mc-lbl"><?php echo htmlspecialchars($t['col_class']); ?></span>
                                <span class="wb-mc-val"><?php echo htmlspecialchars($m['current_class'] ?: '—'); ?></span>
                            </div>
                            <div class="wb-mc-box" style="grid-column: 1 / -1;">
                                <span class="wb-mc-lbl"><?php echo htmlspecialchars($t['col_dept']); ?></span>
                                <span class="wb-mc-val"><?php echo htmlspecialchars($m['department'] ?: '—'); ?></span>
                            </div>
                            <?php if ($isDeceased && !empty($m['deceased_notes'])): ?>
                                <div class="wb-mc-box" style="grid-column: 1 / -1; border-left: 3px solid var(--wb-primary);">
                                    <span class="wb-mc-lbl"><?php echo ($lang === 'en') ? 'Memorial Notes' : 'የመታሰቢያ ማስታወሻ'; ?></span>
                                    <span class="wb-mc-val fw-normal"><?php echo nl2br(htmlspecialchars($m['deceased_notes'])); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="wb-member-card-foot">
                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>" class="btn btn-sm btn-wb-outline" style="font-size: 12px; padding: 4px 10px;">
                            <i class="bi bi-eye-fill"></i> <?php echo htmlspecialchars($t['btn_view']); ?>
                        </a>
                        <div class="actions-cell">
                            <?php if ($isAdmin): ?>
                                <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>&edit=1"
                                   class="btn-action-icon" title="<?php echo htmlspecialchars($t['btn_edit']); ?>">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                                <button type="button" class="btn-action-icon btn-action-archive"
                                        title="<?php echo htmlspecialchars($t['btn_archive']); ?>"
                                        onclick="archiveMember('<?php echo htmlspecialchars($m['id']); ?>','<?php echo htmlspecialchars(addslashes($m['full_name'])); ?>')">
                                    <i class="bi bi-archive-fill"></i>
                                </button>
                                <?php if (!$isDeceased): ?>
                                    <button type="button" class="btn-action-icon" style="color: #475569;"
                                            title="<?php echo ($lang === 'en') ? 'Mark as Deceased (በእረፍተ ስጋ)' : 'በእረፍተ ስጋ መዝግብ'; ?>"
                                            onclick="openMarkDeceasedModal('<?php echo htmlspecialchars($m['id']); ?>','<?php echo htmlspecialchars(addslashes($m['full_name'])); ?>')">
                                        <i class="bi bi-heartbreak"></i>
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <div class="wb-pagination-wrap">
                <span style="font-size: 12.5px; color: #6c757d;">
                    <?php echo ($lang === 'en') ? "Page {$page} of {$pages}" : "ገጽ {$page} ከ {$pages}"; ?>
                </span>
                <div class="wb-pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo ($page - 1);
                            echo $search     ? '&search='     . urlencode($search)     : '';
                            echo $department ? '&department=' . urlencode($department) : '';
                            echo $status     ? '&status='     . urlencode($status)     : '';
                        ?>" class="wb-page-btn"><i class="bi bi-chevron-left"></i></a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <?php if ($i == 1 || $i == $pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="?page=<?php echo $i;
                                echo $search     ? '&search='     . urlencode($search)     : '';
                                echo $department ? '&department=' . urlencode($department) : '';
                                echo $status     ? '&status='     . urlencode($status)     : '';
                            ?>" class="wb-page-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <span class="wb-page-btn" style="border:none;background:transparent;">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <a href="?page=<?php echo ($page + 1);
                            echo $search     ? '&search='     . urlencode($search)     : '';
                            echo $department ? '&department=' . urlencode($department) : '';
                            echo $status     ? '&status='     . urlencode($status)     : '';
                        ?>" class="wb-page-btn"><i class="bi bi-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
window.IS_EN = ('<?php echo $lang; ?>' === 'en');
function archiveMember(id, name) {
    const isEn = '<?php echo $lang; ?>' === 'en';
    const confirmMsg = isEn 
        ? 'Are you sure you want to archive member "' + name + '" (' + id + ')?' 
        : 'እርግጠኛ ነዎት አባል "' + name + '" (' + id + ') ማህደር ውስጥ ማስገባት (Archive) ይፈልጋሉ?';
    if (!confirm(confirmMsg)) {
        return;
    }
    fetch('api/members.php?action=archive&id=' + encodeURIComponent(id), {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(isEn ? 'Member successfully archived.' : 'አባሉ በተሳካ ሁኔታ ተዘግቷል (Archived).');
            location.reload();
        } else {
            alert(d.message || (isEn ? 'Could not archive member' : 'ማህደር ውስጥ ማስገባት አልተቻለም'));
        }
    })
    .catch(() => alert(isEn ? 'Network error occurred' : 'የመረብ ስህተት (Network error) ተፈጥሯል'));
}

async function triggerDeduplication() {
    const isEn = '<?php echo $lang; ?>' === 'en';
    const confirmMsg = isEn 
        ? 'Scan database and remove all duplicate members (1 member will only be registered once)?'
        : 'ሲስተሙን በመመርመር የተደገፉ አባላትን ማስወገድ ይፈልጋሉ? (አንድ አባል አንድ ጊዜ ብቻ እንዲመዘገብ ይደረጋል)';
    
    if (!confirm(confirmMsg)) return;

    try {
        const resp = await fetch('api/members.php?action=remove-duplicates', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || (isEn ? 'Duplicates cleaned successfully!' : 'የተደገፉ አባላት በተሳካ ሁኔታ ተወግደዋል!'));
            location.reload();
        } else {
            alert('ስህተት: ' + (res.message || 'አልተሳካም'));
        }
    } catch (err) {
        alert(isEn ? 'Network error occurred' : 'የመረብ ስህተት (Network error) ተፈጥሯል: ' + err.message);
    }
}

function getSelectedMemberIds() {
    return Array.from(document.querySelectorAll('.member-row-check:checked')).map(cb => cb.value);
}

function updateBulkSelectionUI() {
    const allChecks = document.querySelectorAll('.member-row-check');
    const checked = document.querySelectorAll('.member-row-check:checked');
    const countEl = document.getElementById('selectedCountBadge');
    const delBtn = document.getElementById('btnDeleteSelected');
    const masterCb = document.getElementById('selectAllMembers');
    const markText = document.getElementById('markAllBtnText');
    const isEn = '<?php echo $lang; ?>' === 'en';

    if (countEl) countEl.textContent = checked.length;
    if (delBtn) delBtn.disabled = (checked.length === 0);

    const allSelected = (allChecks.length > 0 && checked.length === allChecks.length);
    if (masterCb) {
        masterCb.checked = allSelected;
        masterCb.indeterminate = (checked.length > 0 && !allSelected);
    }
    if (markText) {
        markText.textContent = allSelected
            ? (isEn ? 'Unselect All' : 'ምርጫ አንሳ (Unselect)')
            : (isEn ? 'Select All' : 'ሁሉንም ምረጥ (Select All)');
    }
}

function onSelectAllCheckbox(checked) {
    document.querySelectorAll('.member-row-check').forEach(cb => { cb.checked = checked; });
    updateBulkSelectionUI();
}

function toggleMarkAllRows() {
    const allChecks = document.querySelectorAll('.member-row-check');
    const checked = document.querySelectorAll('.member-row-check:checked');
    const target = !(allChecks.length > 0 && checked.length === allChecks.length);
    onSelectAllCheckbox(target);
}

async function deleteSelectedMembers() {
    const isEn = '<?php echo $lang; ?>' === 'en';
    const ids = getSelectedMemberIds();
    if (ids.length === 0) return;

    const msg = isEn
        ? `Permanently delete ${ids.length} selected member(s)? This cannot be undone.`
        : `የተመረጡትን ${ids.length} አባላት በቋሚነት ማጥፋት ይፈልጋሉ? ይህን መመለስ አይቻልም።`;
    if (!confirm(msg)) return;

    try {
        const resp = await fetch('api/members.php?action=bulk-delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || (isEn ? 'Selected members deleted.' : 'የተመረጡት አባላት ጠፍተዋል።'));
            location.reload();
        } else {
            alert(res.message || (isEn ? 'Delete failed' : 'ማጥፋት አልተቻለም'));
        }
    } catch (err) {
        alert((isEn ? 'Network error: ' : 'የመረብ ስህተት: ') + err.message);
    }
}

async function deleteAllMembers() {
    const isEn = '<?php echo $lang; ?>' === 'en';
    const msg = isEn
        ? 'WARNING: This will permanently delete ALL members in the database. Are you sure?'
        : 'ማስጠንቀቂያ፡ ይህ በሲስተሙ ውስጥ ያሉትን ሁሉንም አባላት በቋሚነት ያጠፋል። እርግጠኛ ነዎት?';
    if (!confirm(msg)) return;

    const confirmWord = prompt(isEn ? 'Type DELETE to confirm deleting all members:' : 'ሁሉንም ለማጥፋት DELETE ብለው ይጻፉ:');
    if ((confirmWord || '').trim().toUpperCase() !== 'DELETE') return;

    try {
        const resp = await fetch('api/members.php?action=bulk-delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ delete_all: true })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || (isEn ? 'All members deleted.' : 'ሁሉም አባላት ጠፍተዋል።'));
            location.reload();
        } else {
            alert(res.message || (isEn ? 'Delete all failed' : 'ሁሉንም ማጥፋት አልተቻለም'));
        }
    } catch (err) {
        alert((isEn ? 'Network error: ' : 'የመረብ ስህተት: ') + err.message);
    }
}

function openMarkDeceasedModal(id, name) {
    document.getElementById('decMemberId').value = id;
    document.getElementById('decMemberName').innerText = `${name} (${id})`;
    document.getElementById('decDateEth').value = '';
    document.getElementById('decNotes').value = '';

    const modalEl = document.getElementById('markDeceasedModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

async function submitMarkDeceased(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitDeceased');
    btn.disabled = true;

    const id = document.getElementById('decMemberId').value;
    const dateEth = document.getElementById('decDateEth').value.trim();
    const notes = document.getElementById('decNotes').value.trim();

    try {
        const resp = await fetch('api/members.php?action=mark-deceased&id=' + encodeURIComponent(id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status: 'Deceased',
                deceased_date_eth: dateEth,
                deceased_notes: notes
            })
        });
        const json = await resp.json();
        if (json.success) {
            alert('<?php echo ($lang === 'en') ? 'Member marked as Deceased successfully.' : 'አባሉ በእረፍተ ስጋ በተሳካ ሁኔታ ተመዝግቧል!'; ?>');
            location.reload();
        } else {
            alert(json.message || 'Error occurred');
            btn.disabled = false;
        }
    } catch (err) {
        alert('Network error: ' + err.message);
        btn.disabled = false;
    }
}

function setDirectoryView(mode, skipPersist) {
    const view = (mode === 'card') ? 'card' : 'list';
    const listEl = document.getElementById('dirListView');
    const cardEl = document.getElementById('dirCardView');
    const btnList = document.getElementById('btnDirViewList');
    const btnCard = document.getElementById('btnDirViewCard');

    if (listEl && cardEl) {
        listEl.style.display = (view === 'list') ? 'block' : 'none';
        cardEl.style.display = (view === 'card') ? 'grid' : 'none';
    }
    if (btnList && btnCard) {
        btnList.classList.toggle('active', view === 'list');
        btnCard.classList.toggle('active', view === 'card');
    }

    // Hide table-only bulk select controls when in Card view
    ['btnToggleMarkAll', 'btnDeleteSelected', 'btnDeleteAllMembers'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = (view === 'list') ? '' : 'none';
    });

    if (!skipPersist) {
        try { localStorage.setItem('wb_members_dir_view', view); } catch (e) {}
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const isDeceasedFilter = <?php echo ($status === 'Deceased') ? 'true' : 'false'; ?>;
    let initial = 'list';
    if (isDeceasedFilter) {
        initial = 'card';
    } else {
        try { initial = localStorage.getItem('wb_members_dir_view') || 'list'; } catch (e) { initial = 'list'; }
    }
    setDirectoryView(initial, true);

    const decModalEl = document.getElementById('markDeceasedModal');
    if (decModalEl) {
        decModalEl.addEventListener('hidden.bs.modal', function() {
            if (window.EcDatePicker) window.EcDatePicker.closePopup();
        });
    }
});

</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
