<?php
/**
 * Wuludebrihan Sunday School Management System
 * Deceased Members Memorial Directory (በእረፍተ ስጋ የተለዩ አባላት)
 * Supports both Card View and List View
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

// ── Inline Translations ──────────────────────────────────────────────────────
$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

$t = $isEn ? [
    'page_title'       => 'Deceased Members Memorial',
    'title'            => 'Deceased Members (በእረፍተ ስጋ የተለዩ)',
    'subtitle'         => 'Memorial directory and service remembrance of departed Sunday School members',
    'tab_all'          => 'All Members Directory',
    'tab_deceased'     => 'Deceased Members',
    'btn_back'         => 'Back to Members',
    'btn_print'        => 'Print Memorial List',
    'btn_record'       => 'Record Member Passing',
    'kpi_total'        => 'Total Deceased',
    'kpi_gender'       => 'Male / Female',
    'kpi_depts'        => 'Departments Served',
    'kpi_documented'   => 'With Memorial Details',
    'search_lbl'       => 'Search (Name, Christian Name, ID, Notes)',
    'search_ph'        => 'Search name, WB-000001, or memorial notes...',
    'dept_lbl'         => 'Service Department',
    'all_depts'        => 'All Departments',
    'gender_lbl'       => 'Gender',
    'all_genders'      => 'All Genders',
    'sort_lbl'         => 'Sort By',
    'sort_recent'      => 'Recently Recorded',
    'sort_name'        => 'Full Name (A-Z)',
    'sort_id'          => 'Member ID',
    'btn_search'       => 'Filter',
    'btn_clear'        => 'Reset',
    'view_card'        => 'Card View',
    'view_list'        => 'List View',
    'showing'          => 'Showing',
    'of'               => 'of',
    'deceased_text'    => 'deceased members',
    'badge_deceased'   => 'Deceased',
    'passing_date'     => 'Date of Passing (E.C.)',
    'not_recorded'     => 'Not recorded',
    'dept_col'         => 'Department',
    'class_col'        => 'Class Level',
    'join_col'         => 'Join / Registered',
    'notes_col'        => 'Memorial Notes / Prayer',
    'no_notes'         => 'No memorial notes recorded yet.',
    'christian_prefix' => 'Christian: ',
    'gender_m'         => 'Male',
    'gender_f'         => 'Female',
    'btn_profile'      => 'View Profile',
    'btn_edit_mem'     => 'Edit Memorial',
    'btn_restore'      => 'Restore Status',
    'empty_title'      => 'No Deceased Members Found',
    'empty_desc'       => 'No deceased member records match your current search or filter criteria.',
    'col_id'           => 'Member ID',
    'col_name'         => 'Full Name & Christian Name',
    'col_gender'       => 'Gender',
    'col_dept_class'   => 'Department & Class',
    'col_passing'      => 'Date of Passing (E.C.)',
    'col_notes'        => 'Memorial Notes',
    'col_actions'      => 'Actions',
    'secure_note'      => 'In loving memory — May God rest their souls in peace',
] : [
    'page_title'       => 'በእረፍተ ስጋ የተለዩ አባላት',
    'title'            => 'በእረፍተ ስጋ የተለዩ አባላት መታሰቢያ',
    'subtitle'         => 'በሰንበት ትምህርት ቤታችን ሲያገለግሉ ቆይተው በእረፍተ ስጋ የተለዩ አባላት የመታሰቢያ ማውጫ',
    'tab_all'          => 'የአባላት ማውጫ',
    'tab_deceased'     => 'በእረፍተ ስጋ የተለዩ',
    'btn_back'         => 'ወደ አባላት ማውጫ',
    'btn_print'        => 'ዝርዝሩን አትም (Print)',
    'btn_record'       => 'በእረፍተ ስጋ መዝግብ',
    'kpi_total'        => 'በእረፍተ ስጋ የተለዩ',
    'kpi_gender'       => 'ወንድ / ሴት',
    'kpi_depts'        => 'ያገለገሉባቸው ክፍላት',
    'kpi_documented'   => 'የመታሰቢያ መረጃ ያላቸው',
    'search_lbl'       => 'ፈልግ (በስም፣ በክርስትና ስም፣ በመለያ ወይም በማስታወሻ)',
    'search_ph'        => 'ስም / WB-000001 / የመታሰቢያ ማስታወሻ...',
    'dept_lbl'         => 'የአገልግሎት ክፍል',
    'all_depts'        => 'ሁሉም ክፍላት',
    'gender_lbl'       => 'ጾታ',
    'all_genders'      => 'ሁሉም ጾታዎች',
    'sort_lbl'         => 'ቅደም ተከተል',
    'sort_recent'      => 'በቅርብ የተመዘገቡ',
    'sort_name'        => 'በስም ቅደም ተከተል',
    'sort_id'          => 'በመለያ ቁጥር',
    'btn_search'       => 'አጣራ',
    'btn_clear'        => 'አጽዳ',
    'view_card'        => 'በካርድ (Card)',
    'view_list'        => 'በዝርዝር (List)',
    'showing'          => 'የሚታዩት',
    'of'               => 'ከ',
    'deceased_text'    => 'በእረፍተ ስጋ የተለዩ አባላት',
    'badge_deceased'   => 'በእረፍተ ስጋ',
    'passing_date'     => 'ያረፉበት ቀን (ኢ.ዓ)',
    'not_recorded'     => 'አልተመዘገበም',
    'dept_col'         => 'የአገልግሎት ክፍል',
    'class_col'        => 'የክፍል ደረጃ',
    'join_col'         => 'የተመዘገቡበት',
    'notes_col'        => 'የመታሰቢያ ማስታወሻ / ፀሎት',
    'no_notes'         => 'የመታሰቢያ ማስታወሻ አልተጻፈም።',
    'christian_prefix' => 'ክርስትና፡ ',
    'gender_m'         => 'ወንድ',
    'gender_f'         => 'ሴት',
    'btn_profile'      => 'ግለ-ታሪክ',
    'btn_edit_mem'     => 'መረጃ አስተካክል',
    'btn_restore'      => 'ሁኔታ መልስ',
    'empty_title'      => 'በእረፍተ ስጋ የተለየ አባል አልተገኘም',
    'empty_desc'       => 'ከተመረጠው ማጣሪያ ጋር የሚዛመድ በእረፍተ ስጋ የተለየ አባል መዝገብ የለም።',
    'col_id'           => 'መለያ ቁጥር',
    'col_name'         => 'ሙሉ ስም እና የክርስትና ስም',
    'col_gender'       => 'ጾታ',
    'col_dept_class'   => 'ክፍል እና ደረጃ',
    'col_passing'      => 'ያረፉበት ቀን (ኢ.ዓ)',
    'col_notes'        => 'የመታሰቢያ ማስታወሻ',
    'col_actions'      => 'ተግባራት',
    'secure_note'      => 'ነፍሳቸውን እግዚአብሔር በአጸደ ገነት ያሳርፍ — በጸሎት እናስባቸው',
];

// ── Filters & Pagination ─────────────────────────────────────────────────────
$search     = trim($_GET['search']     ?? '');
$department = trim($_GET['department'] ?? '');
$gender     = trim($_GET['gender']     ?? '');
$sort       = trim($_GET['sort']       ?? 'recent');
$viewMode   = trim($_GET['view']       ?? '');
if (!in_array($viewMode, ['card', 'list'], true)) {
    $viewMode = '';
}
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 12;
$offset     = ($page - 1) * $perPage;

// ── Build Query ──────────────────────────────────────────────────────────────
$where  = ["status = 'Deceased'"];
$params = [];

if ($search !== '') {
    $where[]  = '(full_name LIKE ? OR id LIKE ? OR christian_name LIKE ? OR phone LIKE ? OR deceased_notes LIKE ? OR deceased_date_eth LIKE ?)';
    $like     = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($department !== '' && $department !== 'ALL') {
    $where[]  = 'department = ?';
    $params[] = $department;
}
if ($gender !== '' && in_array($gender, ['Male', 'Female'], true)) {
    $where[]  = 'gender = ?';
    $params[] = $gender;
}

$whereSQL = implode(' AND ', $where);

$orderSQL = match ($sort) {
    'name'  => 'full_name ASC',
    'id'    => 'id ASC',
    default => 'COALESCE(updated_at, created_at) DESC, created_at DESC',
};

// Total matching count
$countStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM members WHERE {$whereSQL}");
$countStmt->execute($params);
$total = (int)($countStmt->fetch()['cnt'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) {
    $page   = $pages;
    $offset = ($page - 1) * $perPage;
}

// Fetch deceased member records
$dataStmt = $db->prepare("SELECT id, full_name, christian_name, gender, phone, current_class, department, member_position, clergy_rank, join_year, registered_date, status, deceased_date_eth, deceased_notes, photo_path
    FROM members
    WHERE {$whereSQL}
    ORDER BY {$orderSQL}
    LIMIT {$perPage} OFFSET {$offset}");
$dataStmt->execute($params);
$members = $dataStmt->fetchAll();

// Global deceased stats
$statStmt = $db->query("SELECT
    COUNT(*) AS total_deceased,
    SUM(CASE WHEN gender = 'Male'   THEN 1 ELSE 0 END) AS male_count,
    SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) AS female_count,
    SUM(CASE WHEN (deceased_date_eth IS NOT NULL AND TRIM(deceased_date_eth) != '') OR (deceased_notes IS NOT NULL AND TRIM(deceased_notes) != '') THEN 1 ELSE 0 END) AS documented_count,
    COUNT(DISTINCT NULLIF(TRIM(department), '')) AS dept_count
    FROM members WHERE status = 'Deceased'");
$decStats = $statStmt->fetch() ?: [
    'total_deceased'   => 0,
    'male_count'       => 0,
    'female_count'     => 0,
    'documented_count' => 0,
    'dept_count'       => 0,
];

// Total non-archived count for directory tab badge
$allMembersCount = 0;
try {
    $allMembersCount = (int)$db->query("SELECT COUNT(*) FROM members WHERE status != 'Archived'")->fetchColumn();
} catch (\Exception $e) {}

// Non-deceased members list for Admin "Record Member Passing" modal
$eligibleMembers = [];
if ($isAdmin) {
    try {
        $elStmt = $db->query("SELECT id, full_name, christian_name, department FROM members WHERE status IN ('Active', 'Inactive') ORDER BY full_name ASC");
        $eligibleMembers = $elStmt->fetchAll() ?: [];
    } catch (\Exception $e) {}
}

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

function getDeceasedInitials($fullName, $gender = 'Male') {
    $name = trim((string)$fullName);
    if (!$name) return ($gender === 'Female') ? '👩' : '🧑';
    $parts = preg_split('/\s+/', $name);
    if (count($parts) >= 2) {
        return mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8');
    }
    return mb_substr($parts[0], 0, 2, 'UTF-8');
}

function buildDeceasedPageUrl($targetPage, $search, $department, $gender, $sort, $viewMode) {
    $q = ['page' => $targetPage];
    if ($search !== '')     $q['search']     = $search;
    if ($department !== '') $q['department'] = $department;
    if ($gender !== '')     $q['gender']     = $gender;
    if ($sort !== 'recent') $q['sort']       = $sort;
    if ($viewMode !== '')   $q['view']       = $viewMode;
    return 'deceased-members.php?' . http_build_query($q);
}

$pageVars = [
    'title'      => $t['page_title'],
    'activePage' => 'deceased',
];
include APP_DIR . '/views/layout.php';
?>

<style>
/* ==========================================================================
   DECEASED MEMBERS MEMORIAL DIRECTORY STYLES (CARD & LIST VIEWS)
========================================================================== */
.wb-subnav-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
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

.wb-header-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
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

/* KPI Grid */
.wb-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}
.kpi-card {
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.kpi-info .kpi-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 4px;
}
.kpi-info .kpi-val {
    font-size: 25px;
    font-weight: 700;
    color: var(--wb-accent);
    line-height: 1.15;
}
.kpi-icon-memorial {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
}
.kpi-icon-gold {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
}

/* Filter Card */
.wb-filter-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    padding: 18px 20px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(93, 64, 55, 0.03);
}
.wb-dec-filter-form {
    display: grid;
    grid-template-columns: 2fr 1.3fr 1fr 1fr auto auto;
    gap: 12px;
    align-items: flex-end;
}
@media (max-width: 1100px) {
    .wb-dec-filter-form {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 575px) {
    .wb-dec-filter-form {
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
    padding: 8px 12px 8px 36px;
    font-size: 13.5px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    background-color: #ffffff;
    color: var(--wb-dark);
    font-family: inherit;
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
.form-control-wb:focus, .form-select-wb:focus {
    border-color: var(--wb-secondary);
    box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.12);
    outline: none;
}

/* Directory Shell & Topbar */
.wb-memorial-wrapper {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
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
    flex-wrap: wrap;
    gap: 12px;
    background-color: #fdfbf7;
    font-size: 13px;
}
.wb-table-topbar .count-info {
    font-weight: 500;
    color: var(--wb-accent);
}
.wb-table-topbar .secure-tag {
    color: #64748b;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Card / List Toggle Switch */
.wb-view-toggle {
    display: inline-flex;
    background: #f1ece0;
    padding: 3px;
    border-radius: 9px;
    border: 1px solid var(--wb-border);
    gap: 3px;
}
.btn-view-mode {
    border: none;
    background: transparent;
    color: var(--wb-accent);
    font-size: 12.5px;
    font-weight: 600;
    padding: 6px 13px;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-view-mode:hover {
    background: rgba(139, 69, 19, 0.08);
}
.btn-view-mode.active {
    background: var(--wb-secondary);
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(139, 69, 19, 0.25);
}

/* Card View Grid */
.wb-memorial-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 18px;
    padding: 20px;
}
.wb-memorial-card {
    background: #ffffff;
    border: 1px solid #d9d2c5;
    border-top: 4px solid #475569;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(30, 41, 59, 0.05);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.wb-memorial-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(30, 41, 59, 0.1);
}
.wb-memorial-card-top {
    padding: 12px 16px 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, #f8fafc 0%, #f5f0e4 100%);
    border-bottom: 1px solid #eae4d6;
}
.badge-memorial-cross {
    background: #334155;
    color: #f8fafc;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.badge-wb-id {
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    font-family: 'Inter', monospace;
    font-weight: 700;
    font-size: 11.5px;
    padding: 3px 8px;
    border-radius: 6px;
}
.wb-memorial-profile {
    padding: 16px 16px 12px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.wb-memorial-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 2.5px solid #64748b;
    background: #f1f5f9;
    color: #334155;
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}
.wb-memorial-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.wb-memorial-name {
    font-size: 15.5px;
    font-weight: 700;
    color: var(--wb-accent);
    text-decoration: none;
    display: block;
    line-height: 1.3;
}
.wb-memorial-name:hover {
    color: var(--wb-secondary);
    text-decoration: underline;
}
.wb-memorial-christian {
    font-size: 12px;
    color: #6b5744;
    margin-top: 2px;
}
.wb-memorial-meta {
    padding: 0 16px 12px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.wb-meta-item {
    background: #faf8f5;
    border: 1px solid #ede7da;
    border-radius: 8px;
    padding: 7px 10px;
}
.wb-meta-item.full-span {
    grid-column: 1 / -1;
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.wb-meta-lbl {
    font-size: 10.5px;
    font-weight: 600;
    color: #64748b;
    display: block;
    margin-bottom: 2px;
}
.wb-meta-val {
    font-size: 12.5px;
    font-weight: 600;
    color: #1e293b;
    word-break: break-word;
}
.wb-memorial-notes {
    margin: 0 16px 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #fdfaf2;
    border-left: 3px solid var(--wb-primary);
    font-size: 12.5px;
    color: #4b3f35;
    line-height: 1.45;
    flex: 1;
}
.wb-memorial-notes.empty {
    color: #94a3b8;
    font-style: italic;
    border-left-color: #cbd5e1;
    background: #f8fafc;
}
.wb-memorial-footer {
    padding: 10px 16px;
    background: #fdfbf7;
    border-top: 1px solid #ede7da;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

/* List View Table */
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
    background-color: #f8fafc;
}
.table-wb td {
    padding: 12px 16px;
}
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #f1f5f9;
    color: #334155;
    border: 2px solid #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    overflow: hidden;
    flex-shrink: 0;
}
.avatar-circle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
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
}
.member-text-wrap a:hover {
    text-decoration: underline;
}
.member-text-wrap .christian-sub {
    font-size: 11.5px;
    color: #6b5744;
    display: block;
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

/* Empty State & Pagination */
.wb-empty-box {
    text-align: center;
    padding: 52px 20px;
}
.wb-empty-icon {
    font-size: 48px;
    color: #94a3b8;
    margin-bottom: 12px;
}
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
}
.wb-page-btn:hover {
    background: var(--wb-primary-light);
    color: var(--wb-secondary);
}
.wb-page-btn.active {
    background: var(--wb-secondary);
    color: #ffffff;
    border-color: var(--wb-secondary);
}

/* Dark Mode Overrides */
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
html[data-theme="dark"] .wb-memorial-wrapper,
html[data-theme="dark"] .wb-memorial-card {
    background: #1b1e24;
    border-color: #2e333d;
    color: #e6e8ec;
}
html[data-theme="dark"] .wb-memorial-card {
    border-top-color: #94a3b8;
}
html[data-theme="dark"] .wb-memorial-card-top,
html[data-theme="dark"] .wb-table-topbar,
html[data-theme="dark"] .wb-memorial-footer,
html[data-theme="dark"] .wb-pagination-wrap {
    background: #22262e;
    border-color: #2e333d;
}
html[data-theme="dark"] .wb-meta-item,
html[data-theme="dark"] .wb-memorial-notes {
    background: #252a34;
    border-color: #343a46;
    color: #d8dde6;
}
html[data-theme="dark"] .wb-meta-val,
html[data-theme="dark"] .wb-memorial-name {
    color: #f1f5f9;
}
html[data-theme="dark"] .wb-meta-lbl,
html[data-theme="dark"] .wb-memorial-christian,
html[data-theme="dark"] .wb-header-sub {
    color: #a4acb9;
}
html[data-theme="dark"] .wb-view-toggle {
    background: #252a34;
    border-color: #343a46;
}
html[data-theme="dark"] .btn-view-mode {
    color: #e6c98e;
}
html[data-theme="dark"] .btn-action-icon,
html[data-theme="dark"] .wb-page-btn {
    background: #252a34;
    border-color: #343a46;
    color: #e6c98e;
}

/* Print Rules */
@media print {
    .wb-subnav-tabs, .wb-header-actions, .wb-filter-card, .wb-view-toggle,
    .wb-memorial-footer, .wb-pagination-wrap, .no-print {
        display: none !important;
    }
    .wb-memorial-wrapper {
        border: none;
        box-shadow: none;
    }
    .wb-memorial-grid {
        grid-template-columns: repeat(2, 1fr);
        padding: 0;
    }
    .wb-memorial-card {
        break-inside: avoid;
    }
}
</style>

<!-- Sub-Navigation Tabs connecting Members Directory & Deceased Memorial -->
<div class="wb-subnav-tabs no-print">
    <a href="members-list.php" class="wb-subnav-tab">
        <i class="bi bi-people-fill"></i>
        <span><?php echo htmlspecialchars($t['tab_all']); ?></span>
        <span class="wb-subnav-badge"><?php echo $allMembersCount; ?></span>
    </a>
    <a href="deceased-members.php" class="wb-subnav-tab active">
        <i class="bi bi-heartbreak-fill"></i>
        <span><?php echo htmlspecialchars($t['tab_deceased']); ?></span>
        <span class="wb-subnav-badge"><?php echo (int)($decStats['total_deceased'] ?? 0); ?></span>
    </a>
</div>

<!-- Header Bar -->
<div class="wb-header-bar">
    <div>
        <h2 class="wb-header-title">
            <i class="bi bi-peace me-1 text-secondary"></i>
            <?php echo htmlspecialchars($t['title']); ?>
        </h2>
        <p class="wb-header-sub"><?php echo htmlspecialchars($t['subtitle']); ?></p>
    </div>
    <div class="wb-header-actions no-print">
        <a href="members-list.php" class="btn-wb-outline">
            <i class="bi bi-arrow-left"></i> <span><?php echo htmlspecialchars($t['btn_back']); ?></span>
        </a>
        <button type="button" class="btn-wb-outline" onclick="window.print()">
            <i class="bi bi-printer-fill"></i> <span><?php echo htmlspecialchars($t['btn_print']); ?></span>
        </button>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn-wb-primary" onclick="openNewDeceasedModal()">
                <i class="bi bi-plus-circle-fill"></i> <span><?php echo htmlspecialchars($t['btn_record']); ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="wb-kpi-grid">
    <div class="card-wb kpi-card" style="border-left: 4px solid #475569;">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['kpi_total']); ?></div>
            <div class="kpi-val"><?php echo (int)($decStats['total_deceased'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-memorial">
            <i class="bi bi-heartbreak-fill"></i>
        </div>
    </div>

    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['kpi_gender']); ?></div>
            <div class="kpi-val" style="font-size: 21px;">
                <span class="text-primary"><?php echo (int)($decStats['male_count'] ?? 0); ?></span>
                <span class="text-muted mx-1">/</span>
                <span style="color:#a83279;"><?php echo (int)($decStats['female_count'] ?? 0); ?></span>
            </div>
        </div>
        <div class="kpi-icon kpi-icon-gold">
            <i class="bi bi-gender-ambiguous"></i>
        </div>
    </div>

    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['kpi_depts']); ?></div>
            <div class="kpi-val"><?php echo (int)($decStats['dept_count'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon kpi-icon-gold">
            <i class="bi bi-diagram-3-fill"></i>
        </div>
    </div>

    <div class="card-wb kpi-card">
        <div class="kpi-info">
            <div class="kpi-label"><?php echo htmlspecialchars($t['kpi_documented']); ?></div>
            <div class="kpi-val" style="color: #198754;"><?php echo (int)($decStats['documented_count'] ?? 0); ?></div>
        </div>
        <div class="kpi-icon" style="background: #d4edda; color: #198754;">
            <i class="bi bi-journal-text"></i>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="wb-filter-card no-print">
    <form method="GET" action="deceased-members.php" class="wb-dec-filter-form" id="deceasedFilterForm">
        <input type="hidden" name="view" id="filterViewInput" value="<?php echo htmlspecialchars($viewMode); ?>">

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
                    <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($department === $opt) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($opt); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group-wb">
            <label><?php echo htmlspecialchars($t['gender_lbl']); ?></label>
            <select name="gender" class="form-select-wb">
                <option value=""><?php echo htmlspecialchars($t['all_genders']); ?></option>
                <option value="Male" <?php echo ($gender === 'Male') ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['gender_m']); ?></option>
                <option value="Female" <?php echo ($gender === 'Female') ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['gender_f']); ?></option>
            </select>
        </div>

        <div class="form-group-wb">
            <label><?php echo htmlspecialchars($t['sort_lbl']); ?></label>
            <select name="sort" class="form-select-wb">
                <option value="recent" <?php echo ($sort === 'recent') ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['sort_recent']); ?></option>
                <option value="name" <?php echo ($sort === 'name') ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['sort_name']); ?></option>
                <option value="id" <?php echo ($sort === 'id') ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['sort_id']); ?></option>
            </select>
        </div>

        <div>
            <button type="submit" class="btn-wb-primary" style="height: 40px; padding: 0 18px;">
                <i class="bi bi-funnel-fill"></i> <?php echo htmlspecialchars($t['btn_search']); ?>
            </button>
        </div>

        <?php if ($search !== '' || $department !== '' || $gender !== '' || $sort !== 'recent'): ?>
            <div>
                <a href="deceased-members.php<?php echo $viewMode ? '?view=' . urlencode($viewMode) : ''; ?>" class="btn-wb-outline" style="height: 40px; padding: 0 14px; display:inline-flex; align-items:center;">
                    <i class="bi bi-arrow-counterclockwise"></i> <?php echo htmlspecialchars($t['btn_clear']); ?>
                </a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Main Directory Container (Card & List Views) -->
<div class="wb-memorial-wrapper">
    <div class="wb-table-topbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="count-info">
                <?php echo htmlspecialchars($t['showing']); ?> <strong><?php echo count($members); ?></strong> <?php echo htmlspecialchars($t['of']); ?> <strong><?php echo $total; ?></strong> <?php echo htmlspecialchars($t['deceased_text']); ?>
            </span>
            <span class="secure-tag">
                <i class="bi bi-flower1"></i> <?php echo htmlspecialchars($t['secure_note']); ?>
            </span>
        </div>

        <!-- Card / List View Switcher -->
        <div class="wb-view-toggle no-print" role="group" aria-label="View Mode">
            <button type="button" class="btn-view-mode" id="btnViewCard" onclick="setDeceasedView('card')">
                <i class="bi bi-grid-3x3-gap-fill"></i>
                <span><?php echo htmlspecialchars($t['view_card']); ?></span>
            </button>
            <button type="button" class="btn-view-mode" id="btnViewList" onclick="setDeceasedView('list')">
                <i class="bi bi-list-ul"></i>
                <span><?php echo htmlspecialchars($t['view_list']); ?></span>
            </button>
        </div>
    </div>

    <?php if (empty($members)): ?>
        <div class="wb-empty-box">
            <div class="wb-empty-icon"><i class="bi bi-peace"></i></div>
            <h3 style="font-size: 17px; font-weight: 700; color: var(--wb-accent); margin-bottom: 8px;">
                <?php echo htmlspecialchars($t['empty_title']); ?>
            </h3>
            <p style="font-size: 13.5px; color: #6b5744; margin-bottom: 18px;">
                <?php echo htmlspecialchars($t['empty_desc']); ?>
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <?php if ($search !== '' || $department !== '' || $gender !== ''): ?>
                    <a href="deceased-members.php" class="btn-wb-outline">
                        <i class="bi bi-arrow-counterclockwise"></i> <?php echo htmlspecialchars($t['btn_clear']); ?>
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <button type="button" class="btn-wb-primary" onclick="openNewDeceasedModal()">
                        <i class="bi bi-plus-circle-fill"></i> <?php echo htmlspecialchars($t['btn_record']); ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>

        <!-- ================= CARD VIEW ================= -->
        <div id="deceasedCardsView" class="wb-memorial-grid">
            <?php foreach ($members as $m): ?>
                <?php
                    $decDateDisplay = trim((string)($m['deceased_date_eth'] ?? ''));
                    $decNotesDisplay = trim((string)($m['deceased_notes'] ?? ''));
                    $deptDisplay = trim((string)($m['department'] ?? ''));
                    $classDisplay = trim((string)($m['current_class'] ?? ''));
                    $joinDisplay = trim((string)($m['join_year'] ?? '')) ?: trim((string)($m['registered_date'] ?? ''));
                    $clergyDisplay = trim((string)($m['clergy_rank'] ?? ''));
                ?>
                <div class="wb-memorial-card">
                    <div class="wb-memorial-card-top">
                        <span class="badge-memorial-cross">
                            <span>✝</span>
                            <span><?php echo htmlspecialchars($t['badge_deceased']); ?></span>
                        </span>
                        <span class="badge-wb-id"><?php echo htmlspecialchars($m['id']); ?></span>
                    </div>

                    <div class="wb-memorial-profile">
                        <div class="wb-memorial-avatar">
                            <?php if (!empty($m['photo_path'])): ?>
                                <img src="api/photo.php?id=<?php echo urlencode($m['id']); ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>">
                            <?php else: ?>
                                <?php echo htmlspecialchars(getDeceasedInitials($m['full_name'], $m['gender'] ?? 'Male')); ?>
                            <?php endif; ?>
                        </div>
                        <div style="min-width: 0;">
                            <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>" class="wb-memorial-name">
                                <?php echo htmlspecialchars($m['full_name']); ?>
                            </a>
                            <?php if (!empty($m['christian_name'])): ?>
                                <div class="wb-memorial-christian">
                                    <i class="bi bi-bookmark-fill" style="color: var(--wb-primary); font-size: 10px;"></i>
                                    <?php echo htmlspecialchars($t['christian_prefix'] . $m['christian_name']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-1 d-flex align-items-center gap-2 flex-wrap" style="font-size: 11.5px; color: #64748b;">
                                <?php if ($m['gender'] === 'Male'): ?>
                                    <span><i class="bi bi-gender-male text-primary"></i> <?php echo htmlspecialchars($t['gender_m']); ?></span>
                                <?php elseif ($m['gender'] === 'Female'): ?>
                                    <span><i class="bi bi-gender-female" style="color:#a83279;"></i> <?php echo htmlspecialchars($t['gender_f']); ?></span>
                                <?php endif; ?>
                                <?php if ($clergyDisplay !== ''): ?>
                                    <span>• <?php echo htmlspecialchars($clergyDisplay); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="wb-memorial-meta">
                        <div class="wb-meta-item full-span">
                            <span class="wb-meta-lbl"><i class="bi bi-calendar-event me-1"></i><?php echo htmlspecialchars($t['passing_date']); ?></span>
                            <span class="wb-meta-val">
                                <?php echo $decDateDisplay !== '' ? htmlspecialchars($decDateDisplay) : '<span class="text-muted fw-normal">' . htmlspecialchars($t['not_recorded']) . '</span>'; ?>
                            </span>
                        </div>

                        <div class="wb-meta-item">
                            <span class="wb-meta-lbl"><?php echo htmlspecialchars($t['dept_col']); ?></span>
                            <span class="wb-meta-val"><?php echo $deptDisplay !== '' ? htmlspecialchars($deptDisplay) : '—'; ?></span>
                        </div>

                        <div class="wb-meta-item">
                            <span class="wb-meta-lbl"><?php echo htmlspecialchars($t['class_col']); ?></span>
                            <span class="wb-meta-val"><?php echo $classDisplay !== '' ? htmlspecialchars($classDisplay) : '—'; ?></span>
                        </div>

                        <?php if ($joinDisplay !== ''): ?>
                            <div class="wb-meta-item full-span" style="background: #faf8f5; border-color: #ede7da;">
                                <span class="wb-meta-lbl"><?php echo htmlspecialchars($t['join_col']); ?></span>
                                <span class="wb-meta-val"><?php echo htmlspecialchars($joinDisplay); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="wb-memorial-notes <?php echo $decNotesDisplay === '' ? 'empty' : ''; ?>">
                        <div class="fw-bold mb-1" style="font-size: 11px; color: #64748b; font-style: normal;">
                            <i class="bi bi-journal-bookmark-fill me-1"></i><?php echo htmlspecialchars($t['notes_col']); ?>
                        </div>
                        <?php echo $decNotesDisplay !== '' ? nl2br(htmlspecialchars($decNotesDisplay)) : htmlspecialchars($t['no_notes']); ?>
                    </div>

                    <div class="wb-memorial-footer no-print">
                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>" class="btn btn-sm btn-wb-outline" style="font-size: 12px; padding: 4px 10px;">
                            <i class="bi bi-person-vcard"></i> <?php echo htmlspecialchars($t['btn_profile']); ?>
                        </a>
                        <?php if ($isAdmin): ?>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn-action-icon"
                                        title="<?php echo htmlspecialchars($t['btn_edit_mem']); ?>"
                                        onclick='openEditMemorialModal(<?php echo json_encode([
                                            "id" => $m["id"],
                                            "name" => $m["full_name"],
                                            "date" => $m["deceased_date_eth"] ?? "",
                                            "notes" => $m["deceased_notes"] ?? "",
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="btn-action-icon" style="color: #198754;"
                                        title="<?php echo htmlspecialchars($t['btn_restore']); ?>"
                                        onclick='openRestoreStatusModal(<?php echo json_encode([
                                            "id" => $m["id"],
                                            "name" => $m["full_name"],
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ================= LIST VIEW ================= -->
        <div id="deceasedListView" class="table-responsive" style="display: none;">
            <table class="table-wb">
                <thead>
                    <tr>
                        <th><?php echo htmlspecialchars($t['col_id']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_name']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_gender']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_dept_class']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_passing']); ?></th>
                        <th><?php echo htmlspecialchars($t['col_notes']); ?></th>
                        <th class="no-print" style="text-align: right;"><?php echo htmlspecialchars($t['col_actions']); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <?php
                            $decDateDisplay = trim((string)($m['deceased_date_eth'] ?? ''));
                            $decNotesDisplay = trim((string)($m['deceased_notes'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <span class="badge-wb-id"><?php echo htmlspecialchars($m['id']); ?></span>
                            </td>
                            <td>
                                <div class="member-name-block">
                                    <div class="avatar-circle">
                                        <?php if (!empty($m['photo_path'])): ?>
                                            <img src="api/photo.php?id=<?php echo urlencode($m['id']); ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>">
                                        <?php else: ?>
                                            <?php echo htmlspecialchars(getDeceasedInitials($m['full_name'], $m['gender'] ?? 'Male')); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="member-text-wrap">
                                        <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>">
                                            <?php echo htmlspecialchars($m['full_name']); ?>
                                        </a>
                                        <?php if (!empty($m['christian_name'])): ?>
                                            <span class="christian-sub">
                                                <i class="bi bi-bookmark-fill" style="color: var(--wb-primary); font-size: 10px;"></i>
                                                <?php echo htmlspecialchars($t['christian_prefix'] . $m['christian_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($m['gender'] === 'Male'): ?>
                                    <span><i class="bi bi-gender-male text-primary"></i> <?php echo htmlspecialchars($t['gender_m']); ?></span>
                                <?php elseif ($m['gender'] === 'Female'): ?>
                                    <span><i class="bi bi-gender-female" style="color:#a83279;"></i> <?php echo htmlspecialchars($t['gender_f']); ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold" style="font-size: 12.5px;"><?php echo htmlspecialchars($m['department'] ?: '—'); ?></div>
                                <div class="text-muted" style="font-size: 11.5px;"><?php echo htmlspecialchars($m['current_class'] ?: '—'); ?></div>
                            </td>
                            <td>
                                <?php if ($decDateDisplay !== ''): ?>
                                    <span class="badge bg-light text-dark border" style="font-size: 12px;">
                                        ✝ <?php echo htmlspecialchars($decDateDisplay); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small"><?php echo htmlspecialchars($t['not_recorded']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 280px;">
                                <?php if ($decNotesDisplay !== ''): ?>
                                    <div style="font-size: 12.5px; line-height: 1.4;"><?php echo nl2br(htmlspecialchars($decNotesDisplay)); ?></div>
                                <?php else: ?>
                                    <span class="text-muted small fst-italic"><?php echo htmlspecialchars($t['no_notes']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="no-print" style="text-align: right;">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="member-profile.php?id=<?php echo urlencode($m['id']); ?>"
                                       class="btn-action-icon" title="<?php echo htmlspecialchars($t['btn_profile']); ?>">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <?php if ($isAdmin): ?>
                                        <button type="button" class="btn-action-icon"
                                                title="<?php echo htmlspecialchars($t['btn_edit_mem']); ?>"
                                                onclick='openEditMemorialModal(<?php echo json_encode([
                                                    "id" => $m["id"],
                                                    "name" => $m["full_name"],
                                                    "date" => $m["deceased_date_eth"] ?? "",
                                                    "notes" => $m["deceased_notes"] ?? "",
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button" class="btn-action-icon" style="color: #198754;"
                                                title="<?php echo htmlspecialchars($t['btn_restore']); ?>"
                                                onclick='openRestoreStatusModal(<?php echo json_encode([
                                                    "id" => $m["id"],
                                                    "name" => $m["full_name"],
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
            <div class="wb-pagination-wrap no-print">
                <span style="font-size: 12.5px; color: #6c757d;">
                    <?php echo $isEn ? "Page {$page} of {$pages}" : "ገጽ {$page} ከ {$pages}"; ?>
                </span>
                <div class="wb-pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars(buildDeceasedPageUrl($page - 1, $search, $department, $gender, $sort, $viewMode)); ?>"
                           class="wb-page-btn dec-page-link">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <?php if ($i == 1 || $i == $pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="<?php echo htmlspecialchars(buildDeceasedPageUrl($i, $search, $department, $gender, $sort, $viewMode)); ?>"
                               class="wb-page-btn dec-page-link <?php echo ($i === $page) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <span class="wb-page-btn" style="border:none;background:transparent;">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <a href="<?php echo htmlspecialchars(buildDeceasedPageUrl($page + 1, $search, $department, $gender, $sort, $viewMode)); ?>"
                           class="wb-page-btn dec-page-link">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<!-- =====================================================================
     RECORD / EDIT MEMORIAL DETAILS MODAL
====================================================================== -->
<div class="modal fade" id="memorialRecordModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border:none; box-shadow: 0 10px 30px rgba(0,0,0,0.18);">
            <div class="modal-header" style="background: #f8fafc; border-bottom: 2px solid #64748b;">
                <h6 class="modal-title fw-bold text-dark" id="memorialModalTitle">
                    <i class="bi bi-heartbreak-fill text-secondary me-2"></i>
                    <span><?php echo $isEn ? 'Record / Edit Memorial Details' : 'የእረፍተ ስጋ መረጃ መመዝገቢያ'; ?></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form onsubmit="submitMemorialRecord(event)">
                <input type="hidden" id="memModalMode" value="new">
                <input type="hidden" id="memFixedId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3" id="memSelectGroup">
                        <label class="form-label small fw-bold text-dark">
                            <?php echo $isEn ? 'Select Member *' : 'አባል ይምረጡ *'; ?>
                        </label>
                        <select id="memSelectMember" class="form-select">
                            <option value=""><?php echo $isEn ? '-- Choose member --' : '-- አባል ይምረጡ --'; ?></option>
                            <?php foreach ($eligibleMembers as $em): ?>
                                <option value="<?php echo htmlspecialchars($em['id']); ?>">
                                    <?php echo htmlspecialchars($em['full_name'] . ' (' . $em['id'] . ')' . ($em['department'] ? ' — ' . $em['department'] : '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="p-2 mb-3 bg-light border rounded d-none" id="memFixedNameBox">
                        <div class="small text-muted"><?php echo $isEn ? 'Member:' : 'አባል፡'; ?></div>
                        <strong class="text-dark fs-6" id="memFixedNameText"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            <?php echo $isEn ? 'Date of Passing (Ethiopian Calendar E.C.)' : 'ያረፉበት ቀን (የኢትዮጵያ ዘመን አቆጣጠር)'; ?>
                        </label>
                        <input type="text" id="memDateEth" data-ec-datepicker="1" class="form-control"
                               placeholder="<?php echo $isEn ? 'YYYY-MM-DD (E.C.) e.g. 2019-03-15' : 'ምሳሌ፡ 2019-03-15 (ዓ.ም)'; ?>">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark">
                            <?php echo $isEn ? 'Memorial Notes / Prayer Request' : 'የመታሰቢያ ማስታወሻ / የፀሎት ጥያቄ'; ?>
                        </label>
                        <textarea id="memNotes" class="form-control" rows="3"
                                  placeholder="<?php echo $isEn ? 'Enter memorial details, funeral/prayer info...' : 'የፍትሐት ወይም የመታሰቢያ መረጃ እዚህ ያስገቡ...'; ?>"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                        <?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?>
                    </button>
                    <button type="submit" class="btn btn-sm btn-dark fw-bold px-3" id="btnSaveMemorial">
                        <i class="bi bi-check2-circle me-1"></i> <?php echo $isEn ? 'Save Record' : 'አስቀምጥ'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================================================================
     RESTORE MEMBER STATUS MODAL
====================================================================== -->
<div class="modal fade" id="restoreStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius: 12px; border:none;">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold text-dark">
                    <i class="bi bi-arrow-counterclockwise text-success me-1"></i>
                    <?php echo $isEn ? 'Restore Member Status' : 'የአባል ሁኔታ መልስ'; ?>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form onsubmit="submitRestoreStatus(event)">
                <input type="hidden" id="restoreMemberId">
                <div class="modal-body p-3">
                    <div class="small text-muted mb-1"><?php echo $isEn ? 'Member:' : 'አባል፡'; ?></div>
                    <div class="fw-bold mb-3" id="restoreMemberName"></div>
                    <label class="form-label small fw-bold"><?php echo $isEn ? 'New Status' : 'አዲስ ሁኔታ'; ?></label>
                    <select id="restoreNewStatus" class="form-select form-select-sm">
                        <option value="Active"><?php echo $isEn ? 'Active' : 'ንቁ (Active)'; ?></option>
                        <option value="Inactive"><?php echo $isEn ? 'Inactive' : 'ያልተንቀሳቀሰ (Inactive)'; ?></option>
                    </select>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold" id="btnConfirmRestore"><?php echo $isEn ? 'Restore' : 'መልስ'; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const WB_IS_EN = <?php echo $isEn ? 'true' : 'false'; ?>;
window.IS_EN = WB_IS_EN;
const WB_INITIAL_VIEW = <?php echo json_encode($viewMode); ?>;

function setDeceasedView(mode, skipPersist) {
    const view = (mode === 'list') ? 'list' : 'card';
    const cardsEl = document.getElementById('deceasedCardsView');
    const listEl  = document.getElementById('deceasedListView');
    const btnCard = document.getElementById('btnViewCard');
    const btnList = document.getElementById('btnViewList');
    const filterInput = document.getElementById('filterViewInput');

    if (cardsEl && listEl) {
        cardsEl.style.display = (view === 'card') ? 'grid' : 'none';
        listEl.style.display  = (view === 'list') ? 'block' : 'none';
    }
    if (btnCard && btnList) {
        btnCard.classList.toggle('active', view === 'card');
        btnList.classList.toggle('active', view === 'list');
    }
    if (filterInput) {
        filterInput.value = view;
    }

    // Update pagination links to preserve chosen view
    document.querySelectorAll('.dec-page-link').forEach(link => {
        try {
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('view', view);
            link.href = url.pathname + url.search;
        } catch (e) {}
    });

    if (!skipPersist) {
        try { localStorage.setItem('wb_deceased_view', view); } catch (e) {}
    }
}

document.addEventListener('DOMContentLoaded', function() {
    let initial = WB_INITIAL_VIEW;
    if (!initial) {
        try { initial = localStorage.getItem('wb_deceased_view') || 'card'; } catch (e) { initial = 'card'; }
    }
    setDeceasedView(initial, true);

    const memModalEl = document.getElementById('memorialRecordModal');
    if (memModalEl) {
        memModalEl.addEventListener('hidden.bs.modal', function() {
            if (window.EcDatePicker) window.EcDatePicker.closePopup();
        });
    }
});

<?php if ($isAdmin): ?>
function openNewDeceasedModal() {
    document.getElementById('memModalMode').value = 'new';
    document.getElementById('memFixedId').value = '';
    document.getElementById('memSelectGroup').classList.remove('d-none');
    document.getElementById('memFixedNameBox').classList.add('d-none');
    document.getElementById('memSelectMember').value = '';
    document.getElementById('memDateEth').value = '';
    document.getElementById('memNotes').value = '';
    document.getElementById('memorialModalTitle').innerHTML = '<i class="bi bi-heartbreak-fill text-secondary me-2"></i><span>' +
        (WB_IS_EN ? 'Record Member Passing (በእረፍተ ስጋ)' : 'አባልን በእረፍተ ስጋ መመዝገቢያ') + '</span>';
    new bootstrap.Modal(document.getElementById('memorialRecordModal')).show();
}

function openEditMemorialModal(item) {
    document.getElementById('memModalMode').value = 'edit';
    document.getElementById('memFixedId').value = item.id;
    document.getElementById('memSelectGroup').classList.add('d-none');
    document.getElementById('memFixedNameBox').classList.remove('d-none');
    document.getElementById('memFixedNameText').textContent = `${item.name} (${item.id})`;
    document.getElementById('memDateEth').value = item.date || '';
    document.getElementById('memNotes').value = item.notes || '';
    document.getElementById('memorialModalTitle').innerHTML = '<i class="bi bi-pencil-square text-secondary me-2"></i><span>' +
        (WB_IS_EN ? 'Edit Memorial Details' : 'የመታሰቢያ መረጃ አስተካክል') + '</span>';
    new bootstrap.Modal(document.getElementById('memorialRecordModal')).show();
}

async function submitMemorialRecord(e) {
    e.preventDefault();
    const mode = document.getElementById('memModalMode').value;
    const memberId = (mode === 'edit')
        ? document.getElementById('memFixedId').value
        : document.getElementById('memSelectMember').value;

    if (!memberId) {
        alert(WB_IS_EN ? 'Please select a member.' : 'እባክዎ አባል ይምረጡ።');
        return;
    }

    const btn = document.getElementById('btnSaveMemorial');
    btn.disabled = true;

    try {
        const resp = await fetch('api/members.php?action=mark-deceased&id=' + encodeURIComponent(memberId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status: 'Deceased',
                deceased_date_eth: document.getElementById('memDateEth').value.trim(),
                deceased_notes: document.getElementById('memNotes').value.trim()
            })
        });
        const json = await resp.json();
        if (json.success) {
            window.location.reload();
        } else {
            alert(json.message || (WB_IS_EN ? 'Could not save record' : 'መረጃውን ማስቀመጥ አልተቻለም'));
            btn.disabled = false;
        }
    } catch (err) {
        alert((WB_IS_EN ? 'Network error: ' : 'የመረብ ስህተት: ') + err.message);
        btn.disabled = false;
    }
}

function openRestoreStatusModal(item) {
    document.getElementById('restoreMemberId').value = item.id;
    document.getElementById('restoreMemberName').textContent = `${item.name} (${item.id})`;
    document.getElementById('restoreNewStatus').value = 'Active';
    new bootstrap.Modal(document.getElementById('restoreStatusModal')).show();
}

async function submitRestoreStatus(e) {
    e.preventDefault();
    const id = document.getElementById('restoreMemberId').value;
    const status = document.getElementById('restoreNewStatus').value;
    const btn = document.getElementById('btnConfirmRestore');
    btn.disabled = true;

    try {
        const resp = await fetch('api/members.php?action=change-status&id=' + encodeURIComponent(id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status })
        });
        const json = await resp.json();
        if (json.success) {
            window.location.reload();
        } else {
            alert(json.message || 'Error updating status');
            btn.disabled = false;
        }
    } catch (err) {
        alert('Network error: ' + err.message);
        btn.disabled = false;
    }
}
<?php endif; ?>
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
