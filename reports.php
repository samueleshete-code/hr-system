<?php
/**
 * Wuludebrihan Sunday School Management System
 * Comprehensive Reports & Filtered Export Center (የሪፖርት ማዕከል)
 * Official Modern Ethiopian Orthodox Theme
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

// HR officers need reports.export permission
if (!$isAdmin) {
    $perms = $_SESSION['permissions'] ?? [];
    if (empty($perms['reports.export'])) {
        header('Location: dashboard.php?error=forbidden');
        exit;
    }
}

// ── Query Members from DB ────────────────────────────────────────────────────
$members = [];
try {
    $stmt = $db->query("SELECT * FROM members ORDER BY created_at DESC");
    $members = $stmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $members = [];
}

// ── Query Leaves from DB ─────────────────────────────────────────────────────
$leaves = [];
try {
    $lStmt = $db->query("SELECT lr.*, m.full_name AS member_name, m.department AS member_dept 
        FROM leave_requests lr 
        LEFT JOIN members m ON m.id = lr.member_id 
        ORDER BY lr.submitted_at DESC");
    $leaves = $lStmt->fetchAll() ?: [];
} catch (\Exception $e) {
    $leaves = [];
}

// ── System Settings ──────────────────────────────────────────────────────────
$settings = [];
try {
    $stmt = $db->query("SELECT * FROM system_settings LIMIT 1");
    $settings = $stmt->fetch() ?: [];
} catch (\Exception $e) {}

$orgNameAm = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';

// ── Department & Class Dropdown Lists ────────────────────────────────────────
$deptOptions = [];
try {
    $ffStmt = $db->prepare("SELECT options_json FROM form_fields WHERE field_key='department' LIMIT 1");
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

$classOptions = [];
try {
    $cStmt = $db->query("SELECT DISTINCT current_class FROM members WHERE current_class IS NOT NULL AND current_class != '' ORDER BY current_class ASC");
    $classOptions = $cStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
} catch (\Exception $e) {}

if (empty($classOptions)) {
    $classOptions = [
        'አንደኛ ዓመት',
        'ሁለተኛ ዓመት',
        'ሦስተኛ ዓመት',
        'አራተኛ ዓመት',
        'አምስተኛ ዓመት',
        'ተመራቂ'
    ];
}

// ── Dynamic Filter Options for Detailed Member Fields ────────────────────────
$clergyOptions   = [];
$subCityOptions  = [];
$eduOptions      = [];
$profOptions     = [];
$positionOptions = [];
foreach ($members as $mRow) {
    if (!empty($mRow['clergy_rank']))     $clergyOptions[$mRow['clergy_rank']] = true;
    if (!empty($mRow['sub_city']))        $subCityOptions[$mRow['sub_city']] = true;
    if (!empty($mRow['education_level'])) $eduOptions[$mRow['education_level']] = true;
    if (!empty($mRow['profession']))      $profOptions[$mRow['profession']] = true;
    if (!empty($mRow['member_position'])) $positionOptions[$mRow['member_position']] = true;
}
$clergyOptions   = array_keys($clergyOptions);   sort($clergyOptions);
$subCityOptions  = array_keys($subCityOptions);  sort($subCityOptions);
$eduOptions      = array_keys($eduOptions);      sort($eduOptions);
$profOptions     = array_keys($profOptions);     sort($profOptions);
$positionOptions = array_keys($positionOptions); sort($positionOptions);

$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

$pageVars = [
    'title'      => $isEn ? 'Reports & Filtered Export Center' : 'የሪፖርት እና ትንተና ማዕከል — Reports',
    'activePage' => 'reports',
];
include APP_DIR . '/views/layout.php';
?>

<!-- CDNs: Bootstrap 5, Bootstrap Icons, Google Fonts, and SheetJS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & REPORTS CENTER STYLING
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

/* Ensure layout shell stays intact with Bootstrap reboot */
.main-wrapper {
    margin-left: var(--sidebar-w, 270px) !important;
    min-height: 100vh;
}
@media (max-width: 991.98px) {
    .main-wrapper {
        margin-left: 0 !important;
    }
}

/* Custom Ethiopian Church Buttons */
.btn-wb-primary {
    background-color: var(--wb-secondary) !important;
    border-color: var(--wb-secondary) !important;
    color: #ffffff !important;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s ease;
}
.btn-wb-primary:hover, .btn-wb-primary:focus {
    background-color: var(--wb-secondary-hover) !important;
    border-color: var(--wb-secondary-hover) !important;
    color: #ffffff !important;
    box-shadow: 0 3px 8px rgba(139, 69, 19, 0.3);
}

.btn-wb-gold {
    background-color: var(--wb-primary) !important;
    border-color: #d8b775 !important;
    color: var(--wb-dark) !important;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s ease;
}
.btn-wb-gold:hover {
    background-color: #dcbb78 !important;
    color: var(--wb-dark) !important;
}

.btn-wb-outline {
    border: 1px solid var(--wb-secondary) !important;
    color: var(--wb-secondary) !important;
    background: transparent !important;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s ease;
}
.btn-wb-outline:hover {
    background-color: var(--wb-secondary) !important;
    color: #ffffff !important;
}

/* Card Styling */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(93, 64, 55, 0.09);
}

.badge-wb-id {
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    font-family: 'Inter', monospace;
    font-weight: 600;
}

.table-wb thead th {
    background-color: #f6efe0 !important;
    color: var(--wb-accent) !important;
    font-weight: 700;
    border-bottom: 2px solid var(--wb-primary);
    white-space: nowrap;
    position: sticky;
    top: 0;
    z-index: 5;
}
.table-wb tbody tr {
    vertical-align: middle;
}
.table-wb tbody tr:hover {
    background-color: #fdfaf3;
}

/* Print Specific Layout */
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm 12mm;
    }
    body {
        background: #ffffff !important;
        color: #111111 !important;
        font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .sidebar, .topbar, .topbar-wb, .main-navbar, .no-print,
    #reportCategoryPills, #hrReportExportNotice, .btn, .alert {
        display: none !important;
    }
    .main-wrapper {
        margin-left: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    #printHeaderBox {
        display: block !important;
        text-align: center;
        border-bottom: 2px solid #8B4513;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .card-wb {
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
    }
    .table-responsive {
        max-height: none !important;
        overflow: visible !important;
    }
    .table-wb {
        width: 100% !important;
        table-layout: auto !important;
    }
    .table-wb thead th {
        background-color: #f6efe0 !important;
        color: #5D4037 !important;
        border: 1px solid #c5b496 !important;
        white-space: normal !important;
        word-break: break-word !important;
        font-size: 9.5px !important;
        padding: 4px 5px !important;
        position: static !important;
    }
    .table-wb td {
        border: 1px solid #dcd4c0 !important;
        font-size: 9.5px !important;
        padding: 4px 5px !important;
        word-break: break-word !important;
    }
    #printFooterBox {
        display: flex !important;
        justify-content: space-between;
        margin-top: 36px;
        padding-top: 8px;
    }
}
#printHeaderBox, #printFooterBox {
    display: none;
}
</style>

<!-- Print Only Header -->
<div id="printHeaderBox">
    <?php
    $repLogoUrl = '';
    if (!empty($settings['logo_filename']) && file_exists(PUBLIC_DIR . '/uploads/branding/' . $settings['logo_filename'])) {
        $repLogoUrl = 'uploads/branding/' . htmlspecialchars($settings['logo_filename']);
    }
    ?>
    <?php if ($repLogoUrl): ?>
        <img src="<?php echo $repLogoUrl; ?>" alt="Logo" style="width: 52px; height: 52px; object-fit: contain; border-radius: 50%; margin: 0 auto 6px auto; display: block; border: 1.5px solid #8B4513;">
    <?php else: ?>
        <div style="width: 48px; height: 48px; border: 2px solid #8B4513; border-radius: 50%; margin: 0 auto 6px auto; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #8B4513; line-height: 1;">✝</div>
    <?php endif; ?>
    <h3 style="color: #8B4513; margin: 0 0 2px 0; font-size: 18px; font-weight: 700;">
        <?php echo htmlspecialchars($orgNameAm); ?>
    </h3>
    <div style="font-size: 12px; color: #555;"><?php echo htmlspecialchars($orgNameEn); ?> — Official Reports Center</div>
    <div style="font-size: 14px; font-weight: 700; color: #5D4037; margin-top: 6px;" id="printReportTitle">
        1. ሙሉ የአባላት ዝርዝር ሪፖርት (Filtered Member Master Report)
    </div>
    <div style="font-size: 11.5px; color: #666; margin-top: 3px;" id="printFilterSummary">
        ሁሉም መዝገቦች | የታተመበት ቀን፡ <?php echo date('Y-m-d H:i'); ?>
    </div>
</div>

<!-- =====================================================================
     PAGE 4A: COMPREHENSIVE REPORTS & FILTERED EXPORT CENTER (የሪፖርት ማዕከል)
====================================================================== -->
<section id="page-reports" class="page-section">
    <!-- Reports Header Buttons -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--wb-accent);" data-i18n="rep_page_title"><?php echo $isEn ? 'Reports & Filtered Export Center' : 'የሪፖርት እና ትንተና ማዕከል (Reports &amp; Filtered Export)'; ?></h4>
            <p class="text-muted small mb-0" data-i18n="rep_page_subtitle"><?php echo $isEn ? 'Filter detailed member, department, ID card issuance, and leave reports and export to Excel, CSV, or PDF' : 'ዝርዝር የአባላት፣ የአገልግሎት ክፍላት፣ የመታወቂያ ካርድ አሰጣጥ እና የፈቃድ ሪፖርቶችን በማጣሪያ አዘጋጅተው በExcel፣ CSV ወይም PDF ያውርዱ'; ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-success fw-semibold px-3" onclick="exportFilteredReport('XLSX')">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> <span data-i18n="btn_rep_excel"><?php echo $isEn ? 'Export Excel (.xlsx)' : 'Excel አውርድ (.xlsx)'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-outline fw-semibold px-3" onclick="exportFilteredReport('CSV')">
                <i class="bi bi-filetype-csv me-1"></i> <span data-i18n="btn_rep_csv"><?php echo $isEn ? 'Export CSV' : 'CSV አውርድ'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-primary fw-semibold px-3" onclick="printFilteredReportPdf()">
                <i class="bi bi-printer-fill me-1"></i> <span data-i18n="btn_rep_print_pdf"><?php echo $isEn ? 'Print / Save PDF' : 'PDF / አትም (Print Report)'; ?></span>
            </button>
        </div>
    </div>

    <!-- HR Permission Notice if export restricted -->
    <?php if (!$isAdmin): ?>
        <div class="alert alert-warning mb-4 no-print" id="hrReportExportNotice">
            <i class="bi bi-shield-lock-fill me-2"></i>
            <strong><?php echo $isEn ? 'Access Control:' : 'የመዳረሻ ገደብ (Access Control):'; ?></strong>
            <span data-i18n="hr_rep_restricted_desc"><?php echo $isEn ? 'You can preview reports here, but exporting files requires the reports.export permission enabled by the Administrator.' : 'ሪፖርቶችን ማየት ይችላሉ፤ ነገር ግን Excel/PDF ለማውረድ በአስተዳዳሪ የሪፖርት ማውጫ ፈቃድ (reports.export) መከፈት አለበት።'; ?></span>
        </div>
    <?php endif; ?>

    <!-- Report Category Preset Tabs & Filter Controls -->
    <div class="card-wb p-3 mb-4 no-print">
        <div class="d-flex flex-wrap gap-2 mb-3 pb-3 border-bottom" id="reportCategoryPills">
            <button type="button" class="btn btn-sm btn-wb-primary fw-semibold" data-rep-cat="ALL_MEMBERS" onclick="setReportCategory('ALL_MEMBERS')">
                <i class="bi bi-people-fill me-1"></i> <span data-i18n="rep_cat_members"><?php echo $isEn ? '1. Full Member Master Report' : '1. ሙሉ የአባላት ዝርዝር ሪፖርት'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-outline fw-semibold" data-rep-cat="DEPT_SUMMARY" onclick="setReportCategory('DEPT_SUMMARY')">
                <i class="bi bi-diagram-3-fill me-1"></i> <span data-i18n="rep_cat_dept"><?php echo $isEn ? '2. Service Department Summary' : '2. የአገልግሎት ክፍላት ማጠቃለያ'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-outline fw-semibold" data-rep-cat="ID_CARD_STATUS" onclick="setReportCategory('ID_CARD_STATUS')">
                <i class="bi bi-person-badge-fill me-1"></i> <span data-i18n="rep_cat_idcard"><?php echo $isEn ? '3. Physical ID Card Issuance' : '3. የመታወቂያ ካርድ አሰጣጥ ሪፖርት'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-outline fw-semibold" data-rep-cat="EMERGENCY_CONTACT" onclick="setReportCategory('EMERGENCY_CONTACT')">
                <i class="bi bi-telephone-plus-fill me-1"></i> <span data-i18n="rep_cat_emerg"><?php echo $isEn ? '4. Emergency & Confessor Contacts' : '4. የአደጋ ጊዜ ተጠሪ እና ንስሐ አባት'; ?></span>
            </button>
            <button type="button" class="btn btn-sm btn-wb-outline fw-semibold" data-rep-cat="LEAVE_REPORT" onclick="setReportCategory('LEAVE_REPORT')">
                <i class="bi bi-calendar2-minus-fill me-1"></i> <span data-i18n="rep_cat_leaves"><?php echo $isEn ? '5. Leave Requests Report' : '5. የፈቃድ ጥያቄዎች ሪፖርት'; ?></span>
            </button>
        </div>

        <!-- Multi-Criteria Filter Controls -->
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold" data-i18n="rep_flt_search"><?php echo $isEn ? 'Search (Name, ID, Phone)' : 'ፈልግ (ስም፣ መለያ ቁጥር፣ ስልክ)'; ?></label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control" id="repSearchInput" placeholder="<?php echo $isEn ? 'WB-000001 / Name...' : 'WB-000001 / ስም...'; ?>" oninput="renderReportsPage()">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold" data-i18n="filter_dept"><?php echo $isEn ? 'Department' : 'የአገልግሎት ክፍል'; ?></label>
                <select class="form-select form-select-sm" id="repDeptFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Departments' : 'ሁሉም ክፍላት'; ?></option>
                    <?php foreach ($deptOptions as $d): ?>
                        <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold" data-i18n="col_class"><?php echo $isEn ? 'Class Level' : 'የትምህርት ክፍል'; ?></label>
                <select class="form-select form-select-sm" id="repClassFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Grades' : 'ሁሉም ደረጃዎች'; ?></option>
                    <?php foreach ($classOptions as $c): ?>
                        <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-1">
                <label class="form-label small fw-bold" data-i18n="col_gender"><?php echo $isEn ? 'Gender' : 'ጾታ'; ?></label>
                <select class="form-select form-select-sm" id="repGenderFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All' : 'ሁሉም'; ?></option>
                    <option value="Male"><?php echo $isEn ? 'Male (M)' : 'ወንድ (M)'; ?></option>
                    <option value="Female"><?php echo $isEn ? 'Female (F)' : 'ሴት (F)'; ?></option>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small fw-bold" data-i18n="filter_status"><?php echo $isEn ? 'Status' : 'ሁኔታ (Status)'; ?></label>
                <select class="form-select form-select-sm" id="repStatusFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Statuses' : 'ሁሉም ሁኔታዎች'; ?></option>
                    <option value="Active"><?php echo $isEn ? 'Active' : 'ንቁ (Active)'; ?></option>
                    <option value="Inactive"><?php echo $isEn ? 'Inactive' : 'ያልተንቀሳቀሰ (Inactive)'; ?></option>
                    <option value="Archived"><?php echo $isEn ? 'Archived' : 'የተዘጋ (Archived)'; ?></option>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small fw-bold" data-i18n="rep_flt_card"><?php echo $isEn ? 'ID Card Status' : 'መታወቂያ ካርድ'; ?></label>
                <select class="form-select form-select-sm" id="repCardFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All' : 'ሁሉም (All)'; ?></option>
                    <option value="ISSUED"><?php echo $isEn ? 'Issued' : 'የወሰዱ (Issued)'; ?></option>
                    <option value="PENDING"><?php echo $isEn ? 'Pending' : 'ያልወሰዱ (Pending)'; ?></option>
                </select>
            </div>
        </div>

        <!-- Detailed Information Filters (Clergy, Confessor, Address, Education, Profession, Position, Fayda) -->
        <div class="row g-2 align-items-end mt-2 pt-2 border-top">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Clergy Rank' : 'የክህነት ደረጃ'; ?></label>
                <select class="form-select form-select-sm" id="repClergyFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Clergy Ranks' : 'ሁሉም'; ?></option>
                    <?php foreach ($clergyOptions as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Confessor (ንስሐ አባት)' : 'ንስሐ አባት'; ?></label>
                <input type="text" class="form-control form-control-sm" id="repConfessorFilter" placeholder="<?php echo $isEn ? 'Confessor name...' : 'የንስሐ አባት ስም...'; ?>" oninput="renderReportsPage()">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Sub-city (ክ/ከተማ)' : 'ክፍለ ከተማ'; ?></label>
                <select class="form-select form-select-sm" id="repSubCityFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Sub-cities' : 'ሁሉም'; ?></option>
                    <?php foreach ($subCityOptions as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Education Level' : 'የትምህርት ደረጃ'; ?></label>
                <select class="form-select form-select-sm" id="repEduFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Levels' : 'ሁሉም'; ?></option>
                    <?php foreach ($eduOptions as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Profession' : 'ሙያ'; ?></label>
                <select class="form-select form-select-sm" id="repProfFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All Professions' : 'ሁሉም'; ?></option>
                    <?php foreach ($profOptions as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-1">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Position' : 'የአባል ሁኔታ'; ?></label>
                <select class="form-select form-select-sm" id="repPositionFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All' : 'ሁሉም'; ?></option>
                    <?php foreach ($positionOptions as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-1">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Fayda ID' : 'ፋይዳ'; ?></label>
                <select class="form-select form-select-sm" id="repFaydaFilter" onchange="renderReportsPage()">
                    <option value="ALL"><?php echo $isEn ? 'All' : 'ሁሉም'; ?></option>
                    <option value="HAS_FAYDA"><?php echo $isEn ? 'Has ID' : 'ያለው'; ?></option>
                    <option value="NO_FAYDA"><?php echo $isEn ? 'Missing' : 'የሌለው'; ?></option>
                </select>
            </div>
        </div>

        <!-- Column Selector & Reset Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top gap-2">
            <div class="d-flex flex-wrap align-items-center gap-3 small">
                <span class="fw-bold text-secondary"><i class="bi bi-layout-three-columns me-1"></i> <span data-i18n="rep_col_options"><?php echo $isEn ? 'Extra Columns:' : 'ተጨማሪ አምዶች (Extra Columns):'; ?></span></span>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeFayda" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeFayda"><?php echo $isEn ? 'Fayda ID' : 'ፋይዳ (Fayda ID)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeAddress" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeAddress"><?php echo $isEn ? 'Address (Sub-city/Woreda)' : 'አድራሻ (Sub-city/Woreda)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeEdu" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeEdu"><?php echo $isEn ? 'Education & Profession' : 'ትምህርት እና ሙያ'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeSpiritual" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeSpiritual"><?php echo $isEn ? 'Clergy & Confessor' : 'የክህነት ደረጃ እና ንስሐ አባት'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeEmergency" onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeEmergency"><?php echo $isEn ? 'Emergency Contact' : 'የአደጋ ጊዜ ተጠሪ'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeMarital" onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeMarital"><?php echo $isEn ? 'Marital Status' : 'የጋብቻ ሁኔታ'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeEmailHouse" onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeEmailHouse"><?php echo $isEn ? 'Email & House No' : 'ኢሜይል እና የቤት ቁጥር'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeService" onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeService"><?php echo $isEn ? 'Service Role & History' : 'የአገልግሎት ድርሻ'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeDob" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeDob"><?php echo $isEn ? 'DOB (E.C.)' : 'የትውልድ ቀን (DOB E.C.)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeDept" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeDept"><?php echo $isEn ? 'Department' : 'የአገልግሎት ክፍል (Department)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeClass" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeClass"><?php echo $isEn ? 'Class' : 'የትምህርት ክፍል (Class)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludePosition" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludePosition"><?php echo $isEn ? 'Position' : 'የአባል ሁኔታ (Position)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeStatus" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeStatus"><?php echo $isEn ? 'Status' : 'ሁኔታ (Status)'; ?></label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="repIncludeProgression" checked onchange="renderReportsPage()">
                    <label class="form-check-label" for="repIncludeProgression"><?php echo $isEn ? 'Graduation & Change Dates' : 'የምረቃ እና የለውጥ ቀናት'; ?></label>
                </div>
            </div>
            <button type="button" class="btn btn-xs btn-light border py-1 px-2" onclick="resetReportFilters()">
                <i class="bi bi-arrow-counterclockwise me-1"></i> <span data-i18n="reset_btn"><?php echo $isEn ? 'Clear Filters' : 'ማጣሪያ አጽዳ'; ?></span>
            </button>
        </div>
    </div>

    <!-- Filtered Report Live Summary KPIs -->
    <div class="row g-3 mb-4 no-print" id="repSummaryKpiRow">
        <div class="col-6 col-md-3">
            <div class="card-wb p-3 h-100">
                <div class="small text-muted fw-semibold" data-i18n="rep_kpi_matched"><?php echo $isEn ? 'Matching Records' : 'በማጣሪያው የተገኙ መዝገቦች'; ?></div>
                <h3 class="fw-bold mb-0 mt-1" style="color: var(--wb-secondary);" id="repKpiTotal">0</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-wb p-3 h-100">
                <div class="small text-muted fw-semibold" data-i18n="rep_kpi_gender"><?php echo $isEn ? 'Gender Distribution' : 'ወንድ / ሴት ስብጥር'; ?></div>
                <h4 class="fw-bold mb-0 mt-1 text-dark" id="repKpiGender">0 M / 0 F</h4>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-wb p-3 h-100">
                <div class="small text-muted fw-semibold" data-i18n="rep_kpi_active"><?php echo $isEn ? 'Active Members' : 'ንቁ አባላት (Active)'; ?></div>
                <h3 class="fw-bold mb-0 mt-1 text-success" id="repKpiActive">0</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-wb p-3 h-100">
                <div class="small text-muted fw-semibold" data-i18n="rep_kpi_cards"><?php echo $isEn ? 'Physical ID Cards Issued' : 'መታወቂያ ካርድ የወሰዱ'; ?></div>
                <h3 class="fw-bold mb-0 mt-1 text-primary" id="repKpiCards">0</h3>
            </div>
        </div>
    </div>

    <!-- Dynamic Filtered Report Preview Table -->
    <div class="card-wb overflow-hidden">
        <div class="p-3 bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0" id="repActiveReportHeading">1. ሙሉ የአባላት ዝርዝር ሪፖርት (Filtered Member Master Report)</h6>
                <small class="text-muted" id="repActiveFilterSummary">ሁሉም መዝገቦች (No active filters)</small>
            </div>
            <span class="badge badge-wb-id px-3 py-2" id="repRowCountBadge">0 Records Ready for Export</span>
        </div>
        <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
            <table class="table table-sm table-hover table-bordered table-wb mb-0 small" id="repPreviewTable">
                <thead id="repPreviewTableHead"></thead>
                <tbody id="repPreviewTableBody"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- Print Only Footer Signatures -->
<div id="printFooterBox">
    <div style="border-top: 1px solid #333; width: 200px; text-align: center; padding-top: 4px; font-size: 11px; font-weight: 600;">
        ያዘጋጀው ባለሙያ ፊርማ
    </div>
    <div style="border-top: 1px solid #333; width: 200px; text-align: center; padding-top: 4px; font-size: 11px; font-weight: 600;">
        የክፍል ኃላፊ ማረጋገጫ
    </div>
    <div style="border-top: 1px solid #333; width: 200px; text-align: center; padding-top: 4px; font-size: 11px; font-weight: 600;">
        የዋና አስተዳዳሪ ፊርማና ማኅተም
    </div>
</div>

<script>
// Data sources from PHP
const membersData = <?php echo json_encode($members, JSON_UNESCAPED_UNICODE); ?>;
const leaveRequests = <?php echo json_encode($leaves, JSON_UNESCAPED_UNICODE); ?>;
const serviceDepartmentsList = <?php echo json_encode($deptOptions, JSON_UNESCAPED_UNICODE); ?>;
const currentRole = '<?php echo $isAdmin ? 'ADMIN' : 'HR_OFFICER'; ?>';

let activeReportCategory = 'ALL_MEMBERS';
let currentReportExportRows = [];
let currentReportExportHeaders = [];

function setReportCategory(catKey) {
    activeReportCategory = catKey;
    document.querySelectorAll('#reportCategoryPills button[data-rep-cat]').forEach(btn => {
        const isMatch = btn.getAttribute('data-rep-cat') === catKey;
        btn.classList.toggle('btn-wb-primary', isMatch);
        btn.classList.toggle('btn-wb-outline', !isMatch);
    });
    renderReportsPage();
}

function resetReportFilters() {
    document.getElementById('repSearchInput').value = '';
    document.getElementById('repDeptFilter').value = 'ALL';
    document.getElementById('repClassFilter').value = 'ALL';
    document.getElementById('repGenderFilter').value = 'ALL';
    document.getElementById('repStatusFilter').value = 'ALL';
    document.getElementById('repCardFilter').value = 'ALL';
    if (document.getElementById('repClergyFilter')) document.getElementById('repClergyFilter').value = 'ALL';
    if (document.getElementById('repConfessorFilter')) document.getElementById('repConfessorFilter').value = '';
    if (document.getElementById('repSubCityFilter')) document.getElementById('repSubCityFilter').value = 'ALL';
    if (document.getElementById('repEduFilter')) document.getElementById('repEduFilter').value = 'ALL';
    if (document.getElementById('repProfFilter')) document.getElementById('repProfFilter').value = 'ALL';
    if (document.getElementById('repPositionFilter')) document.getElementById('repPositionFilter').value = 'ALL';
    if (document.getElementById('repFaydaFilter')) document.getElementById('repFaydaFilter').value = 'ALL';
    renderReportsPage();
}

function getFilteredMembersForReport() {
    const q = (document.getElementById('repSearchInput')?.value || '').toLowerCase().trim();
    const dept = document.getElementById('repDeptFilter')?.value || 'ALL';
    const cls = document.getElementById('repClassFilter')?.value || 'ALL';
    const gender = document.getElementById('repGenderFilter')?.value || 'ALL';
    const status = document.getElementById('repStatusFilter')?.value || 'ALL';
    const card = document.getElementById('repCardFilter')?.value || 'ALL';
    const clergy = document.getElementById('repClergyFilter')?.value || 'ALL';
    const confessor = (document.getElementById('repConfessorFilter')?.value || '').toLowerCase().trim();
    const subCity = document.getElementById('repSubCityFilter')?.value || 'ALL';
    const edu = document.getElementById('repEduFilter')?.value || 'ALL';
    const prof = document.getElementById('repProfFilter')?.value || 'ALL';
    const position = document.getElementById('repPositionFilter')?.value || 'ALL';
    const fayda = document.getElementById('repFaydaFilter')?.value || 'ALL';

    return membersData.filter(m => {
        const fullName = (m.full_name || '').toLowerCase();
        const memberId = (m.id || '').toLowerCase();
        const phone = (m.phone || '').toLowerCase();
        const christianName = (m.christian_name || '').toLowerCase();
        const faydaId = (m.fayda_id || '').toLowerCase();
        const clergyRank = (m.clergy_rank || '').toLowerCase();
        const confessorName = (m.confession_father || m.confessor_name || '').toLowerCase();
        const addrStr = `${m.city || ''} ${m.sub_city || ''} ${m.woreda || ''}`.toLowerCase();
        const eduProfStr = `${m.education_level || ''} ${m.profession || ''}`.toLowerCase();

        const matchQ = !q ||
            fullName.includes(q) ||
            memberId.includes(q) ||
            phone.includes(q) ||
            christianName.includes(q) ||
            faydaId.includes(q) ||
            clergyRank.includes(q) ||
            confessorName.includes(q) ||
            addrStr.includes(q) ||
            eduProfStr.includes(q);

        const matchDept = dept === 'ALL' || m.department === dept;
        const matchCls = cls === 'ALL' || m.current_class === cls;
        const matchGender = gender === 'ALL' || m.gender === gender;
        const matchStatus = status === 'ALL' || m.status === status;
        const isIssued = m.physical_card_issued == 1 || m.physical_card_issued === true;
        const matchCard = card === 'ALL' ||
            (card === 'ISSUED' && isIssued) ||
            (card === 'PENDING' && !isIssued);

        const matchClergy = clergy === 'ALL' || m.clergy_rank === clergy;
        const matchConfessor = !confessor || confessorName.includes(confessor);
        const matchSubCity = subCity === 'ALL' || m.sub_city === subCity;
        const matchEdu = edu === 'ALL' || m.education_level === edu;
        const matchProf = prof === 'ALL' || m.profession === prof;
        const matchPosition = position === 'ALL' || m.member_position === position;
        const hasFayda = Boolean(m.fayda_id && String(m.fayda_id).trim() !== '');
        const matchFayda = fayda === 'ALL' ||
            (fayda === 'HAS_FAYDA' && hasFayda) ||
            (fayda === 'NO_FAYDA' && !hasFayda);

        return matchQ && matchDept && matchCls && matchGender && matchStatus && matchCard &&
               matchClergy && matchConfessor && matchSubCity && matchEdu && matchProf && matchPosition && matchFayda;
    });
}

function renderReportsPage() {
    const thead = document.getElementById('repPreviewTableHead');
    const tbody = document.getElementById('repPreviewTableBody');
    if (!thead || !tbody) return;

    const filteredMembers = getFilteredMembersForReport();

    // Summary KPIs based on filtered members
    const maleCount   = filteredMembers.filter(m => m.gender === 'Male').length;
    const femaleCount = filteredMembers.filter(m => m.gender === 'Female').length;
    const activeCount = filteredMembers.filter(m => m.status === 'Active').length;
    const issuedCount = filteredMembers.filter(m => m.physical_card_issued == 1).length;

    document.getElementById('repKpiTotal').textContent = filteredMembers.length;
    document.getElementById('repKpiGender').textContent = `${maleCount} ወ / ${femaleCount} ሴ`;
    document.getElementById('repKpiActive').textContent = activeCount;
    document.getElementById('repKpiCards').textContent  = `${issuedCount} / ${filteredMembers.length}`;

    // Build Active Filter Summary Text
    const activeFilters = [];
    const deptVal = document.getElementById('repDeptFilter')?.value;
    const clsVal  = document.getElementById('repClassFilter')?.value;
    const genVal  = document.getElementById('repGenderFilter')?.value;
    const stVal   = document.getElementById('repStatusFilter')?.value;
    const cardVal = document.getElementById('repCardFilter')?.value;

    if (deptVal && deptVal !== 'ALL') activeFilters.push(`ክፍል: ${deptVal}`);
    if (clsVal  && clsVal  !== 'ALL') activeFilters.push(`ደረጃ: ${clsVal}`);
    if (genVal  && genVal  !== 'ALL') activeFilters.push(`ጾታ: ${genVal}`);
    if (stVal   && stVal   !== 'ALL') activeFilters.push(`ሁኔታ: ${stVal}`);
    if (cardVal && cardVal !== 'ALL') activeFilters.push(`መታወቂያ: ${cardVal}`);
    const clergyVal = document.getElementById('repClergyFilter')?.value;
    const confVal   = document.getElementById('repConfessorFilter')?.value?.trim();
    const subCityVal = document.getElementById('repSubCityFilter')?.value;
    const eduVal    = document.getElementById('repEduFilter')?.value;
    const profVal   = document.getElementById('repProfFilter')?.value;
    const posVal    = document.getElementById('repPositionFilter')?.value;
    const faydaVal  = document.getElementById('repFaydaFilter')?.value;
    if (clergyVal && clergyVal !== 'ALL') activeFilters.push(`ክህነት: ${clergyVal}`);
    if (confVal) activeFilters.push(`ንስሐ አባት: ${confVal}`);
    if (subCityVal && subCityVal !== 'ALL') activeFilters.push(`ክ/ከተማ: ${subCityVal}`);
    if (eduVal && eduVal !== 'ALL') activeFilters.push(`ትምህርት: ${eduVal}`);
    if (profVal && profVal !== 'ALL') activeFilters.push(`ሙያ: ${profVal}`);
    if (posVal && posVal !== 'ALL') activeFilters.push(`የአባል ሁኔታ: ${posVal}`);
    if (faydaVal && faydaVal !== 'ALL') activeFilters.push(`ፋይዳ: ${faydaVal}`);

    const filterSummaryStr = activeFilters.length > 0
        ? `የተመረጡ ማጣሪያዎች: ${activeFilters.join(' | ')}`
        : 'ሁሉም መዝገቦች (ምንም ማጣሪያ አልተመረጠም)';

    document.getElementById('repActiveFilterSummary').textContent = filterSummaryStr;
    const printFilterEl = document.getElementById('printFilterSummary');
    if (printFilterEl) {
        printFilterEl.textContent = `${filterSummaryStr} | የታተመበት ቀን፡ <?php echo date('Y-m-d H:i'); ?>`;
    }

    const headingEl = document.getElementById('repActiveReportHeading');
    const printHeading = document.getElementById('printReportTitle');
    currentReportExportRows = [];
    currentReportExportHeaders = [];

    if (activeReportCategory === 'DEPT_SUMMARY') {
        const titleText = '2. የአገልግሎት ክፍላት አባላት ስብጥር ማጠቃለያ (Department Summary Report)';
        headingEl.textContent = titleText;
        if (printHeading) printHeading.textContent = titleText;

        currentReportExportHeaders = [
            'ተ.ቁ (#)',
            'የአገልግሎት ክፍል (Service Department)',
            'ጠቅላላ አባላት (Total)',
            'ወንድ (Male)',
            'ሴት (Female)',
            'ንቁ አባላት (Active)',
            'መታወቂያ የወሰዱ (ID Issued)'
        ];

        const deptListToRender = (deptVal && deptVal !== 'ALL') ? [deptVal] : serviceDepartmentsList;
        currentReportExportRows = deptListToRender.map((deptName, idx) => {
            const group = filteredMembers.filter(m => m.department === deptName);
            return {
                'ተ.ቁ (#)': idx + 1,
                'የአገልግሎት ክፍል (Service Department)': deptName,
                'ጠቅላላ አባላት (Total)': group.length,
                'ወንድ (Male)': group.filter(m => m.gender === 'Male').length,
                'ሴት (Female)': group.filter(m => m.gender === 'Female').length,
                'ንቁ አባላት (Active)': group.filter(m => m.status === 'Active').length,
                'መታወቂያ የወሰዱ (ID Issued)': group.filter(m => m.physical_card_issued == 1).length
            };
        });
    } else if (activeReportCategory === 'ID_CARD_STATUS') {
        const titleText = '3. የመታወቂያ ካርድ አሰጣጥ ዝርዝር ሪፖርት (Physical ID Card Issuance Report)';
        headingEl.textContent = titleText;
        if (printHeading) printHeading.textContent = titleText;

        currentReportExportHeaders = [
            'መለያ ቁጥር (Member ID)',
            'ሙሉ ስም (Full Name)',
            'የክርስትና ስም (Christian Name)',
            'ጾታ (Gender)',
            'የአገልግሎት ክፍል (Department)',
            'የመታወቂያ ሁኔታ (Card Status)',
            'የካርድ መለያ (Card Serial)',
            'የተመዘገበበት ቀን (Registration Date)'
        ];

        currentReportExportRows = filteredMembers.map(m => ({
            'መለያ ቁጥር (Member ID)': m.id,
            'ሙሉ ስም (Full Name)': m.full_name,
            'የክርስትና ስም (Christian Name)': m.christian_name || '--',
            'ጾታ (Gender)': m.gender === 'Male' ? 'ወንድ (M)' : 'ሴት (F)',
            'የአገልግሎት ክፍል (Department)': m.department || '--',
            'የመታወቂያ ሁኔታ (Card Status)': (m.physical_card_issued == 1) ? 'ተሰጥቷል (Issued)' : 'አልተሰጠም (Pending)',
            'የካርድ መለያ (Card Serial)': m.physical_card_serial || '--',
            'የተመዘገበበት ቀን (Registration Date)': m.registered_date || '--'
        }));
    } else if (activeReportCategory === 'EMERGENCY_CONTACT') {
        const titleText = '4. የአደጋ ጊዜ ተጠሪ እና የንስሐ አባት መረጃ ሪፖርት (Emergency & Confessor Report)';
        headingEl.textContent = titleText;
        if (printHeading) printHeading.textContent = titleText;

        currentReportExportHeaders = [
            'መለያ ቁጥር (Member ID)',
            'ሙሉ ስም (Full Name)',
            'የግል ስልክ (Member Phone)',
            'የአደጋ ጊዜ ተጠሪ (Emergency Contact)',
            'ዝምድና (Relationship)',
            'የተጠሪ ስልክ (Emergency Phone)',
            'የንስሐ አባት ስም (Confessor)',
            'የንስሐ አባት ስልክ (Confessor Phone)',
            'የደም ዓይነት (Blood Type)'
        ];

        currentReportExportRows = filteredMembers.map(m => ({
            'መለያ ቁጥር (Member ID)': m.id,
            'ሙሉ ስም (Full Name)': m.full_name,
            'የግል ስልክ (Member Phone)': m.phone || '--',
            'የአደጋ ጊዜ ተጠሪ (Emergency Contact)': m.emerg_contact_name || '--',
            'ዝምድና (Relationship)': m.emerg_contact_relation || '--',
            'የተጠሪ ስልክ (Emergency Phone)': m.emerg_contact_phone || '--',
            'የንስሐ አባት ስም (Confessor)': m.confession_father || m.confessor_name || '--',
            'የንስሐ አባት ስልክ (Confessor Phone)': m.confessor_phone || '--',
            'የደም ዓይነት (Blood Type)': m.blood_type || 'O+'
        }));
    } else if (activeReportCategory === 'LEAVE_REPORT') {
        const titleText = '5. የአባላት ፈቃድ ጥያቄዎች ሪፖርት (Member Leave Requests Report)';
        headingEl.textContent = titleText;
        if (printHeading) printHeading.textContent = titleText;

        const q = (document.getElementById('repSearchInput')?.value || '').toLowerCase().trim();
        const filteredMemberIds = new Set(filteredMembers.map(m => String(m.id)));
        const memberById = new Map(membersData.map(m => [String(m.id), m]));

        const filteredLeaves = leaveRequests.filter(lv => {
            const memberName = (lv.member_name || '').toLowerCase();
            const memberId   = (lv.member_id || '').toLowerCase();
            const leaveId    = (lv.id || '').toLowerCase();

            const matchQ = !q || memberName.includes(q) || memberId.includes(q) || leaveId.includes(q);
            const matchDept = !deptVal || deptVal === 'ALL' || lv.department === deptVal || lv.member_dept === deptVal;
            const matchMemberFilters = filteredMemberIds.has(String(lv.member_id));
            return (matchQ || matchMemberFilters) && matchDept && matchMemberFilters;
        });

        const incFayda   = document.getElementById('repIncludeFayda')?.checked;
        const incAddr    = document.getElementById('repIncludeAddress')?.checked;
        const incEdu     = document.getElementById('repIncludeEdu')?.checked;
        const incSpir    = document.getElementById('repIncludeSpiritual')?.checked;
        const incEmerg   = document.getElementById('repIncludeEmergency')?.checked;
        const incMarital = document.getElementById('repIncludeMarital')?.checked;
        const incEmailH  = document.getElementById('repIncludeEmailHouse')?.checked;
        const incService = document.getElementById('repIncludeService')?.checked;

        currentReportExportHeaders = [
            'የፈቃድ መለያ (Leave ID)',
            'የአባል መለያ (Member ID)',
            'ሙሉ ስም (Member Name)',
            'የአገልግሎት ክፍል (Department)',
            'የፈቃድ ዓይነት (Leave Type)',
            'መጀመሪያ ቀን (Start Date)',
            'መመለሻ ቀን (End Date)',
            'ቀናት (Days)',
            'ሁኔታ (Status)',
            'ምክንያት (Reason)'
        ];
        if (incFayda) currentReportExportHeaders.push('ፋይዳ መለያ (Fayda ID)');
        if (incAddr)  currentReportExportHeaders.push('ከተማ / ክፍለ ከተማ / ወረዳ (Address)');
        if (incEdu)   currentReportExportHeaders.push('የትምህርት ደረጃ እና ሙያ (Education & Profession)');
        if (incSpir)  currentReportExportHeaders.push('የክህነት ደረጃ እና ንስሐ አባት (Clergy & Confessor)');

        currentReportExportRows = filteredLeaves.map(lv => {
            const m = memberById.get(String(lv.member_id)) || {};
            const row = {
                'የፈቃድ መለያ (Leave ID)': lv.id,
                'የአባል መለያ (Member ID)': lv.member_id,
                'ሙሉ ስም (Member Name)': lv.member_name || '--',
                'የአገልግሎት ክፍል (Department)': lv.department || lv.member_dept || '--',
                'የፈቃድ ዓይነት (Leave Type)': lv.leave_type || 'ዕረፍት',
                'መጀመሪያ ቀን (Start Date)': lv.start_date_eth || '--',
                'መመለሻ ቀን (End Date)': lv.end_date_eth || '--',
                'ቀናት (Days)': lv.num_days || 0,
                'ሁኔታ (Status)': lv.status || 'PENDING',
                'ምክንያት (Reason)': lv.reason || '--'
            };
            if (incFayda) row['ፋይዳ መለያ (Fayda ID)'] = m.fayda_id || '--';
            if (incAddr)  row['ከተማ / ክፍለ ከተማ / ወረዳ (Address)'] = [m.city, m.sub_city ? `ክ/ከተማ ${m.sub_city}` : '', m.woreda ? `ወረዳ ${m.woreda}` : ''].filter(Boolean).join('፣ ') || '--';
            if (incEdu)   row['የትምህርት ደረጃ እና ሙያ (Education & Profession)'] = [m.education_level, m.profession].filter(Boolean).join(' — ') || '--';
            if (incSpir)  row['የክህነት ደረጃ እና ንስሐ አባት (Clergy & Confessor)'] = [m.clergy_rank, m.confession_father || m.confessor_name].filter(Boolean).join(' | ') || '--';
            return row;
        });
    } else {
        // Default: ALL_MEMBERS
        const titleText = '1. ሙሉ የአባላት ዝርዝር ሪፖርት (Filtered Member Master Report)';
        headingEl.textContent = titleText;
        if (printHeading) printHeading.textContent = titleText;

        const incFayda   = document.getElementById('repIncludeFayda')?.checked;
        const incAddr    = document.getElementById('repIncludeAddress')?.checked;
        const incEdu     = document.getElementById('repIncludeEdu')?.checked;
        const incSpir    = document.getElementById('repIncludeSpiritual')?.checked;
        const incEmerg   = document.getElementById('repIncludeEmergency')?.checked;
        const incMarital = document.getElementById('repIncludeMarital')?.checked;
        const incEmailH  = document.getElementById('repIncludeEmailHouse')?.checked;
        const incService = document.getElementById('repIncludeService')?.checked;
        const incDob     = document.getElementById('repIncludeDob')?.checked;
        const incDept    = document.getElementById('repIncludeDept')?.checked;
        const incClass   = document.getElementById('repIncludeClass')?.checked;
        const incPos     = document.getElementById('repIncludePosition')?.checked;
        const incStatus  = document.getElementById('repIncludeStatus')?.checked;
        const incProg    = document.getElementById('repIncludeProgression')?.checked;

        currentReportExportHeaders = [
            'መለያ ቁጥር (ID)',
            'ሙሉ ስም (Full Name)',
            'የክርስትና ስም (Christian Name)',
            'ጾታ (Gender)',
            'ስልክ ቁጥር (Phone)'
        ];

        if (incDob)    currentReportExportHeaders.push('የትውልድ ቀን (DOB E.C.)');
        if (incDept)   currentReportExportHeaders.push('የአገልግሎት ክፍል (Department)');
        if (incClass)  currentReportExportHeaders.push('የትምህርት ክፍል (Class)');
        if (incPos)    currentReportExportHeaders.push('የአባል ሁኔታ (Position)');
        if (incStatus) currentReportExportHeaders.push('ሁኔታ (Status)');
        if (incProg) {
            currentReportExportHeaders.push('ክፍል ያደገበት ቀን (Class Upgrade Date)');
            currentReportExportHeaders.push('የተመረቁበት ቀን (Graduation Date)');
            currentReportExportHeaders.push('የክፍል ለውጥ ቀን (Dept Change Date)');
        }

        if (incFayda) {
            currentReportExportHeaders.splice(2, 0, 'ፋይዳ መለያ (Fayda ID)');
        }
        if (incAddr) {
            currentReportExportHeaders.push('ከተማ / ክፍለ ከተማ / ወረዳ (Address)');
        }
        if (incEdu) {
            currentReportExportHeaders.push('የትምህርት ደረጃ እና ሙያ (Education & Profession)');
        }
        if (incSpir) {
            currentReportExportHeaders.push('የክህነት ደረጃ እና ንስሐ አባት (Clergy & Confessor)');
        }
        if (incEmerg) {
            currentReportExportHeaders.push('የአደጋ ጊዜ ተጠሪ (Emergency Contact)');
        }
        if (incMarital) {
            currentReportExportHeaders.push('የጋብቻ ሁኔታ (Marital Status)');
        }
        if (incEmailH) {
            currentReportExportHeaders.push('ኢሜይል እና የቤት ቁጥር (Email & House No)');
        }
        if (incService) {
            currentReportExportHeaders.push('የአገልግሎት ድርሻ (Service Role)');
        }
        currentReportExportHeaders.push('የተመዘገበበት ቀን (Reg. Date)');

        currentReportExportRows = filteredMembers.map(m => {
            const row = {
                'መለያ ቁጥር (ID)': m.id,
                'ሙሉ ስም (Full Name)': m.full_name,
                'የክርስትና ስም (Christian Name)': m.christian_name || '--',
                'ጾታ (Gender)': m.gender === 'Male' ? 'ወንድ (M)' : 'ሴት (F)',
                'ስልክ ቁጥር (Phone)': m.phone || '--'
            };
            if (incDob)    row['የትውልድ ቀን (DOB E.C.)'] = m.dob_eth || m.birth_date_eth || '--';
            if (incDept)   row['የአገልግሎት ክፍል (Department)'] = m.department || '--';
            if (incClass)  row['የትምህርት ክፍል (Class)'] = m.current_class || '--';
            if (incPos)    row['የአባል ሁኔታ (Position)'] = m.member_position || 'መደበኛ';
            if (incStatus) row['ሁኔታ (Status)'] = m.status;
            if (incProg) {
                row['ክፍል ያደገበት ቀን (Class Upgrade Date)'] = m.class_change_date || '--';
                row['የተመረቁበት ቀን (Graduation Date)'] = m.graduation_date || '--';
                row['የክፍል ለውጥ ቀን (Dept Change Date)'] = m.department_change_date || '--';
            }
            if (incFayda) {
                row['ፋይዳ መለያ (Fayda ID)'] = m.fayda_id || '--';
            }
            if (incAddr) {
                row['ከተማ / ክፍለ ከተማ / ወረዳ (Address)'] = [m.city, m.sub_city ? `ክ/ከተማ ${m.sub_city}` : '', m.woreda ? `ወረዳ ${m.woreda}` : ''].filter(Boolean).join('፣ ') || '--';
            }
            if (incEdu) {
                row['የትምህርት ደረጃ እና ሙያ (Education & Profession)'] = [m.education_level, m.profession].filter(Boolean).join(' — ') || '--';
            }
            if (incSpir) {
                row['የክህነት ደረጃ እና ንስሐ አባት (Clergy & Confessor)'] = [m.clergy_rank, m.confession_father || m.confessor_name].filter(Boolean).join(' | ') || '--';
            }
            if (incEmerg) {
                row['የአደጋ ጊዜ ተጠሪ (Emergency Contact)'] = [m.emergency_contact_name, m.emergency_contact_phone, m.emergency_contact_relation ? `(${m.emergency_contact_relation})` : ''].filter(Boolean).join(' ') || '--';
            }
            if (incMarital) {
                row['የጋብቻ ሁኔታ (Marital Status)'] = m.marital_status || '--';
            }
            if (incEmailH) {
                row['ኢሜይል እና የቤት ቁጥር (Email & House No)'] = [m.email, m.house_no ? `House: ${m.house_no}` : '', m.kebele ? `Kebele: ${m.kebele}` : ''].filter(Boolean).join(' | ') || '--';
            }
            if (incService) {
                row['የአገልግሎት ድርሻ (Service Role)'] = [m.service_role, m.previous_sunday_school].filter(Boolean).join(' | ') || '--';
            }
            row['የተመዘገበበት ቀን (Reg. Date)'] = m.registered_date || '--';
            return row;
        });
    }

    document.getElementById('repRowCountBadge').textContent = `${currentReportExportRows.length} Records Ready for Export`;

    thead.innerHTML = `<tr>${currentReportExportHeaders.map(h => `<th>${h}</th>`).join('')}</tr>`;
    if (currentReportExportRows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${currentReportExportHeaders.length}" class="text-center py-4 text-muted">በተመረጠው ማጣሪያ ምንም መዝገብ አልተገኘም።</td></tr>`;
    } else {
        tbody.innerHTML = currentReportExportRows.map(r => `
            <tr>${currentReportExportHeaders.map(h => `<td>${r[h] !== undefined ? r[h] : '--'}</td>`).join('')}</tr>
        `).join('');
    }
}

function exportFilteredReport(format) {
    if (currentRole !== 'ADMIN') {
        alert('ይቅርታ! የሪፖርት ማውጫ ፈቃድ ለዋና አስተዳዳሪ ብቻ የተፈቀደ ነው።');
        return;
    }

    if (!currentReportExportRows || currentReportExportRows.length === 0) {
        alert('የሚወርድ ባዶ መረጃ የለም!');
        return;
    }

    const orderedRows = currentReportExportRows.map(row => {
        const ordered = {};
        currentReportExportHeaders.forEach(h => {
            ordered[h] = row[h];
        });
        return ordered;
    });

    const dateTag = new Date().toISOString().slice(0, 10);
    const fileBase = `Wuludebrihan_${activeReportCategory}_${dateTag}`;

    if (typeof XLSX !== 'undefined') {
        const ws = XLSX.utils.json_to_sheet(orderedRows);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Report');
        if (format === 'CSV') {
            XLSX.writeFile(wb, `${fileBase}.csv`, { bookType: 'csv' });
        } else {
            XLSX.writeFile(wb, `${fileBase}.xlsx`);
        }
    } else {
        alert('የኤክሴል ማውረጃ ፋይል በመጫን ላይ ነው፣ እባክዎ እንደገና ይሞክሩ።');
    }
}

function printFilteredReportPdf() {
    window.print();
}

// Initial render
document.addEventListener('DOMContentLoaded', function() {
    renderReportsPage();
});
renderReportsPage();
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
