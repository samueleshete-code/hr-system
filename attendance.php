<?php
/**
 * Wuludebrihan Sunday School Management System
 * Attendance & Record System — Full Dual Calendar (Ethiopian + Gregorian) & Simplified Grade Levels
 *
 * Requirements implemented:
 * 1. Class Levels:
 *    - All Classes (ሁሉም ክፍሎች)
 *    - Grades 1 through 12 (no A/B sections; matches students in Grade 1-12 regardless of section)
 *    - Graduate (ያጠናቀቁ)
 *    - Other / Special Courses (ሌላ - ድቁና, ምስጢር, ቅዳሴ, አብነት, etc.)
 * 2. Dual Calendar (Ethiopian E.C. + Gregorian G.C.):
 *    - Available on all subpages (Marking, Single Member History, Range Search, Reports)
 *    - Interactive Dual Calendar Picker supporting both Ethiopian & Gregorian modes with live conversion
 *    - Side-by-side E.C. and G.C. input fields that synchronize automatically
 *    - Normalized date comparison across both calendars
 * 3. Member Control by Name, ID, Phone, and Class
 * 4. Bilingual English / Amharic support matching the overall system
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user = Auth::requireLogin();
$db   = Database::getInstance()->getConnection();

$isVisitor = (($user['user_role'] ?? '') === 'VISITOR');
$visitorCanView = true;
$visitorCanDownload = true;
if ($isVisitor) {
    $visPerms = $_SESSION['visitor_permissions'] ?? [];
    $visitorCanView = (bool)($visPerms['attendance.view'] ?? true);
    $visitorCanDownload = (bool)($visPerms['attendance.download'] ?? true);
}

// Load System Settings (Organization Name & Logo)
$sysSettings = [];
try {
    $stStmt = $db->query("SELECT * FROM system_settings LIMIT 1");
    $sysSettings = $stStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
} catch (\Exception $e) {}
$orgNameAm   = $sysSettings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn   = $sysSettings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$orgLogoPath = '';
if (!empty($sysSettings['logo_filename']) && file_exists(PUBLIC_DIR . '/uploads/branding/' . $sysSettings['logo_filename'])) {
    $orgLogoPath = 'uploads/branding/' . $sysSettings['logo_filename'];
}

// Language switcher support via GET parameter or active session
if (isset($_GET['lang']) && in_array($_GET['lang'], ['am', 'en'])) {
    $_SESSION['language'] = $_GET['lang'];
}
$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

// Inline bilingual dictionary for server-side template
$t = $isEn ? [
    'page_title'          => 'Attendance & Record System',
    'header_title'        => 'Wuludebrihan Sunday School — Attendance & Records Center',
    'header_subtitle'     => 'Control student attendance across all church programs by Member Name, ID, Class, and Dual Calendar',
    'btn_print'           => 'Print View',
    'tab_marking'         => '📅 Attendance Marking',
    'tab_dashboard'       => '📊 Dashboard & Summary',
    'tab_single'          => '👤 Member History',
    'tab_engagement'      => '🎖️ Engagement Report',
    'tab_range'           => '🔍 Date Range Search',
    'tab_alerts'          => '🚨 Consecutive Absences (10+)',
    
    // Tab 1: Marking
    'select_prog_class'   => 'Select Program, Dual Date & Class Level',
    'lbl_att_date'        => '1. Program Date (Dual Calendar):',
    'ph_att_date'         => 'Pick Ethiopian date...',
    
    'lbl_prog_type'       => '2. Program Type:',
    'lbl_class_level'     => '3. Class Level (Grade 1 - 12, Graduate, Other, All):',
    'ph_select_class'     => '-- Select Class Level --',
    'lbl_sub_course'      => 'Select Registered Sub-courses / Specialty:',
    'all_sub_courses'     => 'All (Other Registered)',
    'cat_all'             => '🌟 All Classes',
    'cat_learning'        => '📖 Grades 1 - 12',
    'cat_completed'       => '🎓 Graduated Members',
    'cat_other'           => '✨ Other / Special Categories',
    'btn_load_members'    => '📋 Show Members',
    'sheet_title'         => 'Attendance Sheet & Roll-Call',
    'search_member_ph'    => 'Search by Member Name, ID (e.g. WB-000001), Class or Phone...',
    'btn_save_attendance' => '💾 Save Attendance Record',
    'btn_reset'           => 'Reset Form',
    
    // Tab 2: Dashboard
    'dash_kpi_title'      => '📊 Members & Attendance Overall Status',
    'kpi_total'           => 'Total Members',
    'kpi_male'            => 'Male Members',
    'kpi_female'          => 'Female Members',
    'kpi_inactive'        => 'Inactive / Away',
    'rate_high'           => '🥇 High (≥ 75%)',
    'rate_medium'         => '🥈 Medium (50% - 74%)',
    'rate_low'            => '🥉 Low (< 50%)',
    
    // Tab 3: Single Member History
    'single_title'        => '👤 Individual Member Attendance History',
    'single_search_lbl'   => 'Search member by Name, ID, Class, or Phone:',
    'single_search_ph'    => 'Type member name, ID (e.g. WB-000001), phone or class...',
    'lbl_from_date'       => 'From Date:',
    'lbl_to_date'         => 'To Date:',
    'btn_clear'           => '❌ Clear Dates',
    'btn_print_pdf'       => '🖨️ Print / PDF',
    'btn_excel'           => '📊 Excel Export',
    'single_prompt'       => 'Please select a category above, or type in the search box to select a member by Name or ID.',
    
    // Tab 4: Engagement Report
    'engagement_title'    => '📊 Members Participation Level Report',
    
    // Tab 5: Range Search
    'range_title'         => '🔍 Daily Attendance Record Search (Date Range)',
    'btn_search'          => '🔍 Search Records',
    
    // Tab 6: Alerts
    'alerts_title'        => '🚨 Consecutive Absences (10+ Sessions Without Leave)',
    'btn_refresh'         => 'Refresh',
    'alerts_loading'      => 'Loading alert notifications...',
    
    // Calendar modal
    'cal_title'           => '📅 Dual Calendar (Ethiopian / Gregorian)',
    
    // Common / Table Headers
    'col_no'              => '#',
    'col_name'            => 'Full Name',
    'col_phone'           => 'Phone Number',
    'col_dept'            => 'Service Department',
    'col_class'           => 'Class Level',
    'col_status'          => 'Status',
    'col_rate'            => 'Attendance (%)',
    'col_level'           => 'Level',
    'col_actions'         => 'Actions',
    'col_date_ec'         => 'Date (E.C.)',
    
    'col_program'         => 'Program',
    'col_member'          => 'Member',
    'col_notes'           => 'Notes',
    'col_missed_count'    => 'Sessions Missed',
    'col_alert_date'      => 'Alert Date',
    'btn_view_profile'    => 'View Profile',
    
    // Radios
    'radio_present'       => '🟢 Present',
    'radio_leave'         => '🟡 Leave',
    'radio_absent'        => '🔴 Absent',
    'long_absent_banner'  => '⚠️ Members absent for 10 or more consecutive sessions are listed below:',
    'badge_consecutive'   => 'consecutive absences',
    
    // Church letterhead
    'church_name'         => 'Entoto Menbere Sebhat Kidest Selasse Church',
    'school_name'         => 'Wuludebrihan Sunday School',
    'report_date_lbl'     => 'Date:',
] : [
    'page_title'          => 'የአባላት አቴንዳንስና ክትትል ማዕከል',
    'header_title'        => 'ውሉደ ብርሐን ሰ/ት/ቤት - የአቴንዳንስና ክትትል ማዕከል',
    'header_subtitle'     => 'የተማሪዎችን አቴንዳንስ በስም፣ በመለያ ቁጥር (ID)፣ በክፍል እና በሁለቱም የኢትዮጵያና የፈረንጆች ቀን መቁጠሪያ መቆጣጠሪያ ማዕከል',
    'btn_print'           => 'አትም (Print)',
    'tab_marking'         => '📅 አቴንዳንስ መመዝገቢያ (Marking)',
    'tab_dashboard'       => '📊 ዳሽቦርድና ማጠቃለያ',
    'tab_single'          => '👤 የግል አቴንዳንስ ታሪክ',
    'tab_engagement'      => '🎖️ የተሳትፎ ደረጃ ሪፖርት',
    'tab_range'           => '🔍 በቀን መፈለጊያ (Range Search)',
    'tab_alerts'          => '🚨 ተከታታይ ቀሪዎች (10+ ቀናት)',
    
    // Tab 1: Marking
    'select_prog_class'   => 'የመርሐ-ግብር፣ የቀን (በሁለቱም ካላንደር) እና የክፍል መምረጫ',
    'lbl_att_date'        => '1. የመርሀ ግብር ቀን (በሁለቱም ካላንደር)፦',
    'ph_att_date'         => 'የኢትዮጵያ ቀን ይምረጡ...',
    'ph_att_date_gc'      => 'የፈረንጆች ቀን ይምረጡ...',
    'lbl_prog_type'       => '2. የመርሀ ግብሩ አይነት፦',
    'lbl_class_level'     => '3. የክፍል ደረጃ (ከ1ኛ - 12ኛ፣ ያጠናቀቁ፣ ሌላ እና ሁሉም)፦',
    'ph_select_class'     => '-- ክፍል ይምረጡ --',
    'lbl_sub_course'      => 'የተመዘገቡ ንዑስ ክፍሎች/ኮርሶች ይምረጡ፦',
    'all_sub_courses'     => 'ሁሉም (ሌላ የተመዘገቡ)',
    'cat_all'             => '🌟 ሁሉም ክፍሎች',
    'cat_learning'        => '📖 ከ1ኛ - 12ኛ ክፍል',
    'cat_completed'       => '🎓 ትምህርት ያጠናቀቁ',
    'cat_other'           => '✨ ልዩ ልዩ ኮርሶች',
    'btn_load_members'    => '📋 አባላትን አሳይ',
    'sheet_title'         => 'የአቴንዳንስ ፎርም መሙያ',
    'search_member_ph'    => 'በስም፣ በመለያ ቁጥር (ምሳሌ፡ WB-000001)፣ በክፍል ወይም በስልክ ፈልግ...',
    'btn_save_attendance' => '💾 የአቴንዳንስ ሪከርድ አስቀምጥ',
    'btn_reset'           => 'ሰርዝ (Reset)',
    
    // Tab 2: Dashboard
    'dash_kpi_title'      => '📊 የአባላትና የአቴንዳንስ አጠቃላይ ሁኔታ',
    'kpi_total'           => 'ጠቅላላ አባላት',
    'kpi_male'            => 'ወንድሞች',
    'kpi_female'          => 'እህቶች',
    'kpi_inactive'        => 'ከአገልግሎት የራቁ',
    'rate_high'           => '🥇 ከፍተኛ (≥ 75%)',
    'rate_medium'         => '🥈 መካከለኛ (50% - 74%)',
    'rate_low'            => '🥉 ዝቅተኛ (< 50%)',
    
    // Tab 3: Single Member
    'single_title'        => '👤 የአባላት የግል አቴንዳንስ ታሪክ',
    'single_search_lbl'   => 'ተማሪ በስም፣ በመለያ ቁጥር (ID)፣ በክፍል ወይም በስልክ ቁጥር ይፈልጉ፦',
    'single_search_ph'    => 'የአባል ስም፣ መለያ ቁጥር (ID)፣ ክፍል ወይም ስልክ ቁጥር እዚህ ይፃፉ...',
    'lbl_from_date'       => 'ከቀን (From Date)፦',
    'lbl_to_date'         => 'እስከ ቀን (To Date)፦',
    'btn_clear'           => '❌ ቀናትን አጽዳ',
    'btn_print_pdf'       => '🖨️ ፕሪንት / ፒዲኤፍ',
    'btn_excel'           => '📊 ኤክሴል',
    'single_prompt'       => 'እባክዎ መጀመሪያ ከላይ ካሉት በተኖች አንዱን ይምረጡ፣ ወይም በስም/በመለያ ቁጥር ፈልገው የተማሪውን ዝርዝር ይክፈቱ።',
    
    // Tab 4: Engagement Report
    'engagement_title'    => '📊 የተማሪዎች ተሳትፎ ደረጃ ሪፖርት',
    
    // Tab 5: Range Search
    'range_title'         => '🔍 የአቴንዳንስ ሪከርድ ዕለታዊ ፍለጋ (በቀን መፈለጊያ)',
    'btn_search'          => '🔍 ፈልግ (Search)',
    
    // Tab 6: Alerts
    'alerts_title'        => '🚨 ተከታታይ ቀሪዎች (ለ10 እና ከዚያ በላይ ክፍለ-ጊዜያት የቀሩ አባላት)',
    'btn_refresh'         => 'አድስ',
    'alerts_loading'      => 'ማሳወቂያዎችን በመጫን ላይ ነው...',
    
    // Calendar modal
    'cal_title'           => '📅 የኢትዮጵያ እና የፈረንጆች ቀን መቁጠሪያ (Dual Calendar)',
    
    // Common / Table Headers
    'col_no'              => 'ተ.ቁ',
    'col_name'            => 'ሙሉ ስም',
    'col_phone'           => 'ስልክ ቁጥር',
    'col_dept'            => 'የሚያገለግሉበት ክፍል',
    'col_class'           => 'ክፍል',
    'col_status'          => 'ሁኔታ',
    'col_rate'            => 'ተሳትፎ (%)',
    'col_level'           => 'ደረጃ',
    'col_actions'         => 'ተግባራት',
    'col_date_ec'         => 'ቀን (ዓ.ም)',
    
    'col_program'         => 'መርሀ-ግብር',
    'col_member'          => 'አባል',
    'col_notes'           => 'ማስታወሻ',
    'col_missed_count'    => 'የቀረበት ክፍለ-ጊዜ',
    'col_alert_date'      => 'የማስጠንቀቂያ ቀን',
    'btn_view_profile'    => 'ማኅደር እይ',
    
    // Radios
    'radio_present'       => '🟢 የተገኘ (Present)',
    'radio_leave'         => '🟡 ፈቃድ (Leave)',
    'radio_absent'        => '🔴 ቀሪ (Absent)',
    'long_absent_banner'  => '⚠️ ለተከታታይ 10 ቀን እና ከዚያ በላይ የቀሩ (Absent) ተማሪዎች ከዚህ በታች ተዘርዝረዋል፦',
    'badge_consecutive'   => 'ተከታታይ ቀን ቀሪ',
    
    // Church letterhead
    'church_name'         => 'የእንጦጦ መንበረ ስብሐት ቅድስት ሥላሴ ቤተክርስቲያን',
    'school_name'         => 'ውሉደ ብርሐን ሰንበት ትምህርት ቤት',
    'report_date_lbl'     => 'ቀን፡',
];

$pageVars = [
    'title'      => $t['page_title'],
    'activePage' => 'attendance',
];

include APP_DIR . '/views/layout.php';
?>

<!-- CDNs & Fonts -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<!-- Chart.js for Professional Attendance Analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<!-- html2pdf for high quality PDF downloads -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH THEME + ATTENDANCE SYSTEM
========================================================================== */
:root {
    --wb-primary: #E6C98E;
    --wb-primary-light: #f4e7c8;
    --wb-secondary: #8B4513;
    --wb-secondary-hover: #70360e;
    --wb-dark: #1e293b;
    --wb-light: #F9F9F9;
    --wb-accent: #5D4037;
    --wb-border: #e2e8f0;
}

body, .main-content {
    font-family: <?php echo $isEn ? "'Inter', sans-serif" : "'Noto Sans Ethiopic', 'Inter', sans-serif"; ?> !important;
}

/* Header bar */
.attendance-header-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}
.attendance-title-wrap h2 {
    font-size: 22px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
}
.attendance-title-wrap p {
    font-size: 13.5px;
    color: #64748b;
    margin: 0;
}

/* Card Styles */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
}
.card-title-bar {
    font-size: 17px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 16px 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Navigation Tabs */
.wb-nav-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 8px;
}
.wb-tab-btn {
    background: transparent;
    border: none;
    padding: 10px 18px;
    font-size: 14px;
    font-weight: 600;
    color: #475569;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}
.wb-tab-btn:hover {
    background: rgba(139, 69, 19, 0.08);
    color: var(--wb-secondary);
}
.wb-tab-btn.active {
    background: var(--wb-secondary);
    color: #ffffff !important;
}

/* Tab panes */
.tab-pane-content {
    display: none;
}
.tab-pane-content.active {
    display: block;
    animation: fadeIn 0.25s ease-in-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Category Filter Buttons */
.category-btn-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 15px;
}
.cat-btn {
    flex: 1;
    min-width: 140px;
    padding: 10px 12px;
    font-weight: 700;
    border-radius: 8px;
    font-size: 12.5px;
    text-align: center;
    background: #2563eb;
    color: #ffffff;
    border: none;
    cursor: pointer;
    transition: background 0.2s;
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.15);
}
.cat-btn:hover {
    background: #1d4ed8;
}
.cat-btn.active-cat {
    background: #1e3a8a;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
}

/* Level Filter Buttons */
.level-filter-btn {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.level-filter-btn:hover {
    background: #f1f5f9;
}
.level-filter-btn.active-all {
    background: #0f172a !important;
    color: #ffffff !important;
    border-color: #0f172a !important;
}
.level-filter-btn.active-high {
    background: #16a34a !important;
    color: #ffffff !important;
    border-color: #16a34a !important;
}
.level-filter-btn.active-medium {
    background: #d97706 !important;
    color: #ffffff !important;
    border-color: #d97706 !important;
}
.level-filter-btn.active-low {
    background: #dc2626 !important;
    color: #ffffff !important;
    border-color: #dc2626 !important;
}

/* Attendance Student Card */
.att-student-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 14px 16px;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 12px;
    transition: all 0.15s ease;
}
.att-student-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 8px rgba(0,0,0,0.06);
}
.att-student-card.long-absent {
    background: #fef2f2 !important;
    border-color: #fca5a5 !important;
}

/* Radio buttons row */
.att-radio-group {
    display: flex;
    flex-direction: row;
    justify-content: space-around;
    align-items: center;
    background: #f8fafc;
    padding: 8px 12px;
    border-radius: 8px;
    gap: 12px;
}
.att-radio-label {
    cursor: pointer;
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
}
.att-radio-label input[type="radio"] {
    width: 17px;
    height: 17px;
    cursor: pointer;
}

/* Consecutive Absence Divider Alert */
.long-absent-divider {
    margin: 20px 0 12px 0;
    padding: 10px 16px;
    background: #fee2e2;
    border: 1px solid #f87171;
    border-radius: 8px;
    color: #991b1b;
    font-weight: 700;
    font-size: 13.5px;
    text-align: center;
    box-shadow: 0 2px 6px rgba(239, 68, 68, 0.1);
}

/* Buttons */
.btn-wb-gold {
    background: var(--wb-secondary);
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-wb-gold:hover {
    background: var(--wb-secondary-hover);
    color: #ffffff;
}
.btn-wb-outline {
    background: #ffffff;
    color: var(--wb-accent);
    border: 1px solid var(--wb-border);
    padding: 10px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-wb-outline:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}
.btn-wb-primary {
    background: #2563eb;
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-wb-primary:hover {
    background: #1d4ed8;
}

/* KPI Cards */
.attendance-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.attendance-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    display: flex;
    align-items: center;
    gap: 14px;
    border-left: 4px solid var(--wb-secondary);
}
.attendance-kpi-card.present { border-left-color: #16a34a; }
.attendance-kpi-card.leave { border-left-color: #d97706; }
.attendance-kpi-card.absent { border-left-color: #dc2626; }
.attendance-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: var(--wb-secondary);
}
.attendance-kpi-info h4 {
    margin: 0;
    font-size: 12.5px;
    color: #64748b;
    font-weight: 600;
}
.attendance-kpi-info .val {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin-top: 2px;
}

/* Standard Table */
.wb-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
}
.wb-table th {
    background: #0f172a;
    color: #ffffff;
    padding: 12px 14px;
    font-weight: 700;
    text-align: left;
    border: 1px solid #334155;
    font-size: 13px;
}
.wb-table td {
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    color: #1e293b;
}
.wb-table tr:nth-child(even) {
    background: #f8fafc;
}
.wb-table tr:hover {
    background: #f1f5f9;
}

/* Modal styles for full screen printing & previews */
#partStatsFullScreenModal {
    position: fixed !important;
    inset: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    background: rgba(15, 23, 42, 0.75) !important;
    z-index: 999999 !important;
    display: none;
    flex-direction: column !important;
    backdrop-filter: blur(4px);
}
#partStatsTopBar {
    background: #0f172a !important;
    color: #ffffff !important;
    padding: 12px 20px !important;
    display: flex !important;
    justify-content: flex-end !important;
    gap: 10px !important;
    border-bottom: 1px solid #334155 !important;
}
#partStatsScrollArea {
    flex: 1 1 auto !important;
    overflow-y: auto !important;
    padding: 24px !important;
    display: flex !important;
    justify-content: center !important;
}
#partStatsSheet {
    background: #ffffff !important;
    color: #000000 !important;
    width: 100% !important;
    max-width: 960px !important;
    padding: 30px !important;
    border-radius: 8px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3) !important;
    font-family: sans-serif !important;
}

/* Dual Calendar Modal */
.dual-cal-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.dual-cal-card {
    background: #ffffff;
    border-radius: 14px;
    width: 340px;
    max-width: 95vw;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    padding: 16px;
    border: 1px solid #cbd5e1;
}
.cal-mode-tabs {
    display: flex;
    background: #f1f5f9;
    border-radius: 8px;
    padding: 3px;
    gap: 4px;
}
.cal-mode-btn {
    flex: 1;
    border: none;
    background: transparent;
    padding: 6px 8px;
    font-size: 11.5px;
    font-weight: 700;
    border-radius: 6px;
    cursor: pointer;
    color: #475569;
    transition: all 0.15s ease;
}
.cal-mode-btn.active {
    background: #ffffff;
    color: var(--wb-secondary);
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.cal-weekdays-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 4px;
}
.cal-days-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    text-align: center;
}
.cal-days-grid button {
    padding: 6px 2px;
    font-size: 12px;
    border-radius: 6px;
    font-weight: 600;
}
.dual-cal-preview {
    font-size: 11.5px;
    background: #f8fafc;
    padding: 6px 10px;
    border-radius: 6px;
}

@media print {
    /* Hide layout navigation and controls */
    .sidebar, .topbar-wb, .attendance-header-bar, .wb-nav-tabs, 
    .btn, .btn-wb-gold, .btn-wb-primary, .btn-wb-outline, 
    .dual-cal-modal, #partStatsFullScreenModal, .category-btn-group,
    #attSearchBox, .input-group, button, nav, header {
        display: none !important;
    }

    html, body, .main-wrapper, .main-content {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        width: 100% !important;
        height: auto !important;
        overflow: visible !important;
    }

    /* Print report rendering */
    #printArea {
        display: block !important;
        position: relative !important;
        width: 100% !important;
        margin: 0 auto !important;
        background: #ffffff !important;
        color: #000000 !important;
        font-family: 'Inter', 'Noto Sans Ethiopic', sans-serif !important;
    }

    /* When printing through triggerPrint, hide tab panes so only the report shows */
    body.printing-report .tab-pane-content {
        display: none !important;
    }

    /* When printing browser directly, show active tab cleanly */
    body:not(.printing-report) .tab-pane-content.active {
        display: block !important;
    }
    body:not(.printing-report) .tab-pane-content:not(.active) {
        display: none !important;
    }

    #printArea table, .tab-pane-content table {
        width: 100% !important;
        border-collapse: collapse !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 11.5px !important;
    }
    #printArea th, .tab-pane-content th {
        background: #f5eedc !important;
        color: #5D4037 !important;
        border: 1px solid #cbd5e1 !important;
        padding: 7px 8px !important;
        font-weight: 700 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #printArea td, .tab-pane-content td {
        border: 1px solid #cbd5e1 !important;
        padding: 6px 8px !important;
        color: #1e293b !important;
    }
    #printArea .official-signatures {
        margin-top: 36px !important;
        display: flex !important;
        justify-content: space-between !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding-top: 18px !important;
        border-top: 1px solid #94a3b8 !important;
    }
}
</style>

<!-- HEADER BAR -->
<div class="attendance-header-bar">
    <div class="attendance-title-wrap">
        <h2>
            <i class="bi bi-calendar-check text-secondary me-2"></i>
            <?php echo htmlspecialchars($t['header_title']); ?>
        </h2>
        <p><?php echo htmlspecialchars($t['header_subtitle']); ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if (!$isVisitor || $visitorCanDownload): ?>
        <button class="btn-wb-gold" onclick="printActivePageContent()">
            <i class="bi bi-printer"></i>
            <?php echo htmlspecialchars($t['btn_print']); ?>
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($isVisitor && !$visitorCanView): ?>
    <div class="card-wb text-center py-5">
        <div class="fs-1 text-warning mb-3"><i class="bi bi-shield-lock-fill"></i></div>
        <h4 class="fw-bold text-dark mb-2">
            <?php echo $isEn ? 'Attendance Viewing Disabled by Administrator' : 'የአቴንዳንስ እይታ በዋና አስተዳዳሪ ተገድቧል'; ?>
        </h4>
        <p class="text-muted mb-0">
            <?php echo $isEn
                ? 'Your Visitor account currently does not have permission to view attendance profiles or reports. Please contact the Administrator.'
                : 'የእርስዎ የጎብኚ (Visitor) መለያ በአሁኑ ጊዜ የአቴንዳንስ ፕሮፋይል እና ሪፖርቶችን እንዲያይ አልተፈቀደለትም። እባክዎ ዋና አስተዳዳሪውን ያነጋግሩ።'; ?>
        </p>
    </div>
<?php include APP_DIR . '/views/layout_footer.php'; exit; endif; ?>

<?php if ($isVisitor): ?>
    <div class="alert alert-info d-flex align-items-center gap-3 p-3 mb-4 rounded-3 border-0 shadow-sm" style="background:#ecfdf5; color:#065f46; border-left:4px solid #10b981 !important;">
        <i class="bi bi-eye-fill fs-4 text-success"></i>
        <div style="font-size:13px;">
            <strong><?php echo $isEn ? 'Visitor Mode (View & Download Only):' : 'የጎብኚ ሁነታ (ለማየት እና ሪፖርት ለማውረድ ብቻ)፦'; ?></strong>
            <?php echo $isEn
                ? ($visitorCanDownload
                    ? 'You can view member attendance profiles, analytics, and download/print attendance reports. Marking or modifying attendance is disabled.'
                    : 'You can view member attendance profiles and analytics. Report downloading is currently disabled by the Administrator.')
                : ($visitorCanDownload
                    ? 'የአባላትን የአቴንዳንስ ፕሮፋይል ማየት እና የአቴንዳንስ ሪፖርቶችን ማውረድ/ማተም ይችላሉ። አቴንዳንስ መሙላት ወይም መቀየር አይቻልም።'
                    : 'የአባላትን የአቴንዳንስ ፕሮፋይል ማየት ይችላሉ። ሪፖርት ማውረድ በዋና አስተዳዳሪ ተገድቧል።'); ?>
        </div>
    </div>
<?php endif; ?>

<!-- NAVIGATION TABS -->
<div class="wb-nav-tabs">
    <?php if (!$isVisitor): ?>
    <button class="wb-tab-btn active" data-tab="marking-tab">
        <i class="bi bi-check2-square"></i>
        <?php echo htmlspecialchars($t['tab_marking']); ?>
    </button>
    <?php endif; ?>
    <button class="wb-tab-btn <?php echo $isVisitor ? 'active' : ''; ?>" data-tab="dashboard-tab">
        <i class="bi bi-speedometer2"></i>
        <?php echo htmlspecialchars($t['tab_dashboard']); ?>
    </button>
    <button class="wb-tab-btn" data-tab="single-history-tab">
        <i class="bi bi-person-lines-fill"></i>
        <?php echo htmlspecialchars($t['tab_single']); ?>
    </button>
    <button class="wb-tab-btn" data-tab="engagement-report-tab">
        <i class="bi bi-award-fill"></i>
        <?php echo htmlspecialchars($t['tab_engagement']); ?>
    </button>
    <button class="wb-tab-btn" data-tab="range-search-tab">
        <i class="bi bi-search"></i>
        <?php echo htmlspecialchars($t['tab_range']); ?>
    </button>
    <button class="wb-tab-btn" data-tab="alerts-tab">
        <i class="bi bi-exclamation-triangle-fill text-danger"></i>
        <?php echo htmlspecialchars($t['tab_alerts']); ?>
    </button>
    <button class="wb-tab-btn" data-tab="program-report-tab" onclick="generateProgramReport()">
        <i class="bi bi-journal-check text-primary"></i>
        <?php echo $isEn ? '📋 Program Report' : '📋 የመርሐ-ግብር ሪፖርት'; ?>
    </button>
</div>

<!-- ========================================================================
     TAB 1: ATTENDANCE MARKING (Daily Roll-Call by Class & Category)
======================================================================== -->
<?php if (!$isVisitor): ?>
<div id="marking-tab" class="tab-pane-content active">
    <div class="card-wb">
        <h3 class="card-title-bar">
            <i class="bi bi-journal-check text-secondary"></i>
            <?php echo htmlspecialchars($t['select_prog_class']); ?>
        </h3>

        <div class="row g-3">
            <!-- 1. Dual Calendar Date Selection (Ethiopian + Gregorian) -->
            <div class="col-md-5">
                <label class="form-label fw-bold small text-dark mb-1">
                    <?php echo htmlspecialchars($t['lbl_att_date']); ?>
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light fw-bold text-secondary" style="font-size:12px;" title="የኢትዮጵያ ዘመን አቆጣጠር (ዓ.ም)">🇪🇹 ዓ.ም (E.C.)</span>
                    <input type="text" id="attDate" readonly 
                           placeholder="<?php echo htmlspecialchars($t['ph_att_date']); ?>" 
                           onclick="openDualCalendar('attDate', 'attDateGC')" 
                           class="form-control fw-bold" style="background:#fff; cursor:pointer; font-size:13px;" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('attDate', 'attDateGC')" title="ቀን ምረጥ (Pick Ethiopian Date)">
                        <i class="bi bi-calendar3"></i>
                    </button>
                    <!-- Background Gregorian Storage for API Synchronization (Hidden from UI) -->
                    <input type="hidden" id="attDateGC">
                </div>
            </div>

            <!-- 2. Program Type Selection -->
            <div class="col-md-3">
                <label class="form-label fw-bold small text-dark mb-1">
                    <?php echo htmlspecialchars($t['lbl_prog_type']); ?>
                </label>
                <select id="attProgramType" class="form-select form-select-sm" onchange="toggleProgClassSelect()">
                    <option value="ፀሎት"><?php echo $isEn ? '💖 Prayer' : '💖 ፀሎት'; ?></option>
                    <option value="ልዩ ጉባኤ"><?php echo $isEn ? '✨ Special Assembly' : '✨ ልዩ ጉባኤ'; ?></option>
                    <option value="ፅዋ"><?php echo $isEn ? '🥛 Tsiwa / Fellowship' : '🥛 ፅዋ'; ?></option>
                    <option value="መዝሙር"><?php echo $isEn ? '🎶 Hymn / Choir' : '🎶 መዝሙር'; ?></option>
                    <option value="ትምህርት" selected><?php echo $isEn ? '📖 Education / Doctrine' : '📖 ትምህርት'; ?></option>
                </select>
            </div>

            <!-- 3. Simplified Class Level Selection (Grades 1-12, Graduate, Other, All) -->
            <div class="col-md-4">
                <label class="form-label fw-bold small text-dark mb-1">
                    <?php echo htmlspecialchars($t['lbl_class_level']); ?>
                </label>
                <div class="input-group input-group-sm">
                    <select id="attProgClass" onchange="checkOtherClassSelection(); loadAttendanceList();" class="form-select form-select-sm">
                        <option value="all"><?php echo $isEn ? '🌟 All Classes (ሁሉም ክፍሎች)' : '🌟 ሁሉም ክፍሎች (All Classes)'; ?></option>
                        <option value="1ኛ ክፍል"><?php echo $isEn ? 'Grade 1 (1ኛ ክፍል)' : '1ኛ ክፍል (Grade 1)'; ?></option>
                        <option value="2ኛ ክፍል"><?php echo $isEn ? 'Grade 2 (2ኛ ክፍል)' : '2ኛ ክፍል (Grade 2)'; ?></option>
                        <option value="3ኛ ክፍል"><?php echo $isEn ? 'Grade 3 (3ኛ ክፍል)' : '3ኛ ክፍል (Grade 3)'; ?></option>
                        <option value="4ኛ ክፍል"><?php echo $isEn ? 'Grade 4 (4ኛ ክፍል)' : '4ኛ ክፍል (Grade 4)'; ?></option>
                        <option value="5ኛ ክፍል"><?php echo $isEn ? 'Grade 5 (5ኛ ክፍል)' : '5ኛ ክፍል (Grade 5)'; ?></option>
                        <option value="6ኛ ክፍል"><?php echo $isEn ? 'Grade 6 (6ኛ ክፍል)' : '6ኛ ክፍል (Grade 6)'; ?></option>
                        <option value="7ኛ ክፍል"><?php echo $isEn ? 'Grade 7 (7ኛ ክፍል)' : '7ኛ ክፍል (Grade 7)'; ?></option>
                        <option value="8ኛ ክፍል"><?php echo $isEn ? 'Grade 8 (8ኛ ክፍል)' : '8ኛ ክፍል (Grade 8)'; ?></option>
                        <option value="9ኛ ክፍል"><?php echo $isEn ? 'Grade 9 (9ኛ ክፍል)' : '9ኛ ክፍል (Grade 9)'; ?></option>
                        <option value="10ኛ ክፍል"><?php echo $isEn ? 'Grade 10 (10ኛ ክፍል)' : '10ኛ ክፍል (Grade 10)'; ?></option>
                        <option value="11ኛ ክፍል"><?php echo $isEn ? 'Grade 11 (11ኛ ክፍል)' : '11ኛ ክፍል (Grade 11)'; ?></option>
                        <option value="12ኛ ክፍል"><?php echo $isEn ? 'Grade 12 (12ኛ ክፍል)' : '12ኛ ክፍል (Grade 12)'; ?></option>
                        <option value="ያጠናቀቁ"><?php echo $isEn ? '🎓 Graduate (ያጠናቀቁ)' : '🎓 ያጠናቀቁ (Graduate)'; ?></option>
                        <option value="ሌላ"><?php echo $isEn ? '✨ Other / Special (ሌላ)' : '✨ ሌላ / ልዩ ኮርሶች (Other)'; ?></option>
                    </select>
                    <button type="button" class="btn btn-primary fw-bold" onclick="loadAttendanceList()" title="<?php echo $isEn ? 'Filter & Search Students' : 'ተማሪዎችን ፈልግ'; ?>" style="white-space:nowrap;">
                        <i class="bi bi-search"></i> <?php echo $isEn ? 'Search' : 'ፈልግ'; ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Sub-course dropdown (when Other / ሌላ is selected) -->
        <div id="subCourseContainer" class="p-3 bg-light border rounded-3 mt-3" style="display:none;">
            <label class="form-label fw-bold small text-dark mb-1">
                <?php echo htmlspecialchars($t['lbl_sub_course']); ?>
            </label>
            <select id="attSubCourseFilter" class="form-select form-select-sm">
                <option value=""><?php echo htmlspecialchars($t['all_sub_courses']); ?></option>
                <option value="ድቁና"><?php echo $isEn ? 'Diaconate (ድቁና)' : 'ድቁና'; ?></option>
                <option value="ምስጢር"><?php echo $isEn ? 'Sacraments (ምስጢር)' : 'ምስጢር'; ?></option>
                <option value="ቅዳሴ"><?php echo $isEn ? 'Liturgy (ቅዳሴ)' : 'ቅዳሴ'; ?></option>
                <option value="አብነት"><?php echo $isEn ? 'Traditional School (አብነት)' : 'አብነት'; ?></option>
            </select>
        </div>

        <!-- Fast category buttons -->
        <div class="category-btn-group">
            <button type="button" class="cat-btn" onclick="loadAttendanceListCategory('all')">
                <?php echo htmlspecialchars($t['cat_all']); ?>
            </button>
            <button type="button" class="cat-btn" onclick="loadAttendanceListCategory('learning')">
                <?php echo htmlspecialchars($t['cat_learning']); ?>
            </button>
            <button type="button" class="cat-btn" onclick="loadAttendanceListCategory('completed')">
                <?php echo htmlspecialchars($t['cat_completed']); ?>
            </button>
            <button type="button" class="cat-btn" onclick="loadAttendanceListCategory('other')">
                <?php echo htmlspecialchars($t['cat_other']); ?>
            </button>
            <button type="button" class="btn-wb-primary ms-auto" onclick="loadAttendanceList()">
                <i class="bi bi-search"></i>
                <?php echo $isEn ? 'Search Students' : 'ተማሪዎችን ፈልግ'; ?>
            </button>
        </div>
    </div>

    <!-- Attendance marking roll-call sheet -->
    <div id="attendanceSheet" class="card-wb" style="display:none;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h3 class="card-title-bar mb-0 border-0 p-0">
                <i class="bi bi-ui-checks text-secondary"></i>
                <?php echo htmlspecialchars($t['sheet_title']); ?>
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div style="width: 280px; max-width: 100%;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input id="attSearchBox" class="form-control" 
                               placeholder="<?php echo htmlspecialchars($t['search_member_ph']); ?>" onkeyup="filterAttendanceListOnly()">
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="printAttendanceSheetReport()">
                    <i class="bi bi-printer"></i> <?php echo $isEn ? 'Print / PDF' : 'አትም / PDF'; ?>
                </button>
                <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="downloadAttendanceSheetExcel()">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </button>
            </div>
        </div>

        <div id="attStudentList" class="mt-3">
            <!-- Rendered dynamically -->
        </div>

        <div class="d-flex gap-2 mt-4 pt-3 border-top flex-wrap">
            <button type="button" class="btn-wb-gold" onclick="saveAttendanceSheet()">
                <i class="bi bi-cloud-arrow-up-fill"></i>
                <?php echo htmlspecialchars($t['btn_save_attendance']); ?>
            </button>
            <button type="button" class="btn-wb-outline" onclick="resetMarking()">
                <i class="bi bi-x-circle"></i>
                <?php echo htmlspecialchars($t['btn_reset']); ?>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ========================================================================
     TAB 2: DASHBOARD & SUMMARY (PROFESSIONAL ATTENDANCE ANALYTICS CENTER)
======================================================================== -->
<div id="dashboard-tab" class="tab-pane-content <?php echo $isVisitor ? 'active' : ''; ?>">
    <div class="card-wb mb-3">
        <!-- Top Toolbar with Program / Time Filters and Refresh -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
            <div>
                <h3 class="card-title-bar mb-1 border-0 p-0 text-dark fw-bold">
                    <i class="bi bi-speedometer2 text-primary me-1"></i>
                    <?php echo $isEn ? 'Attendance Analytics & Executive Intelligence' : 'የአቴንዳንስና የተሳትፎ አጠቃላይ ዳሽቦርድ'; ?>
                </h3>
                <p class="text-muted small mb-0">
                    <?php echo $isEn 
                        ? 'Real-time attendance rates, program breakdowns, demographic distribution, and risk indicators.' 
                        : 'የተማሪዎች የተሳትፎ መጠን፣ የመርሐ-ግብር ንጽጽር፣ የጾታና የክፍል ስርጭት እንዲሁም ተከታታይ ቀሪዎች ዝርዝር።'; ?>
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- Program Filter -->
                <div class="input-group input-group-sm" style="width: auto;">
                    <span class="input-group-text bg-white"><i class="bi bi-funnel"></i></span>
                    <select id="dashProgramFilter" class="form-select form-select-sm" onchange="calculateDashboardStats()">
                        <option value="all"><?php echo $isEn ? 'All Programs' : 'ሁሉም መርሐ-ግብራት'; ?></option>
                        <option value="ትምህርት"><?php echo $isEn ? '📖 Education' : '📖 ትምህርት'; ?></option>
                        <option value="ፀሎት"><?php echo $isEn ? '💖 Prayer' : '💖 ፀሎት'; ?></option>
                        <option value="ልዩ ጉባኤ"><?php echo $isEn ? '✨ Special Assembly' : '✨ ልዩ ጉባኤ'; ?></option>
                        <option value="ፅዋ"><?php echo $isEn ? '🥛 Tsiwa / Fellowship' : '🥛 ፅዋ'; ?></option>
                        <option value="መዝሙር"><?php echo $isEn ? '🎶 Hymn / Choir' : '🎶 መዝሙር'; ?></option>
                    </select>
                </div>
                <!-- Refresh Button -->
                <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="refreshDashboardData()">
                    <i class="bi bi-arrow-clockwise"></i> <?php echo $isEn ? 'Refresh' : 'አድስ'; ?>
                </button>
                <?php if (!$isVisitor || $visitorCanDownload): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm fw-bold" onclick="printDashboardReport()">
                    <i class="bi bi-printer"></i> <?php echo $isEn ? 'Print / PDF' : 'አትም / PDF'; ?>
                </button>
                <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="exportDashboardSummaryCSV()">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- 1. Executive Attendance KPI Cards (Attendance Focus) -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="attendance-kpi-card h-100 shadow-sm" style="border-left: 4px solid #2563eb;">
                    <div class="attendance-kpi-icon text-primary" style="background:#eff6ff;"><i class="bi bi-clipboard2-data-fill"></i></div>
                    <div class="attendance-kpi-info">
                        <h4><?php echo $isEn ? 'Total Attendance Records' : 'ጠቅላላ የተመዘገቡ ቀናት'; ?></h4>
                        <div class="val" id="dashTotalRecords">0</div>
                        <span class="text-muted" style="font-size:11px;" id="dashActiveStudentsSubtitle">0 <?php echo $isEn ? 'Active Students' : 'ንቁ ተማሪዎች'; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="attendance-kpi-card present h-100 shadow-sm">
                    <div class="attendance-kpi-icon text-success" style="background:#f0fdf4;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="attendance-kpi-info">
                        <h4><?php echo $isEn ? 'Overall Attendance Rate' : 'አጠቃላይ የተሳትፎ መጠን'; ?></h4>
                        <div class="val text-success" id="dashAvgRate">0%</div>
                        <span class="text-muted" style="font-size:11px;" id="dashPresentCountSub">0 <?php echo $isEn ? 'Present sessions' : 'የተገኙ ክፍለ-ጊዜያት'; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="attendance-kpi-card leave h-100 shadow-sm">
                    <div class="attendance-kpi-icon text-warning" style="background:#fffbeb;"><i class="bi bi-envelope-paper-fill"></i></div>
                    <div class="attendance-kpi-info">
                        <h4><?php echo $isEn ? 'Authorized Leaves (ፈቃድ)' : 'ያስፈቀዱ ክፍለ-ጊዜያት'; ?></h4>
                        <div class="val text-warning" style="color:#d97706 !important;" id="dashLeaveSessions">0</div>
                        <span class="text-muted" style="font-size:11px;" id="dashLeaveRateSub">0% <?php echo $isEn ? 'of all sessions' : 'ከጠቅላላው'; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="attendance-kpi-card absent h-100 shadow-sm">
                    <div class="attendance-kpi-icon text-danger" style="background:#fef2f2;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="attendance-kpi-info">
                        <h4><?php echo $isEn ? 'Unexcused Absences (ቀሪ)' : 'ያላስፈቀዱ ቀሪዎች'; ?></h4>
                        <div class="val text-danger" id="dashAbsentSessions">0</div>
                        <span class="text-muted" style="font-size:11px;" id="dashAbsentRateSub">0% <?php echo $isEn ? 'absence rate' : 'የቀሪ መጠን'; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Participation Performance Tier Badges with Direct Filter -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center shadow-sm" style="background:#ecfdf5; border-color:#a7f3d0 !important;">
                    <div>
                        <div class="fw-bold text-success mb-1"><?php echo htmlspecialchars($t['rate_high']); ?></div>
                        <span class="text-muted small"><?php echo $isEn ? 'Consistent attendees (≥75%)' : 'መደበኛ ተሳታፊዎች'; ?></span>
                    </div>
                    <strong class="fs-3 text-success" id="highRateCount">0</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center shadow-sm" style="background:#fffbeb; border-color:#fde68a !important;">
                    <div>
                        <div class="fw-bold" style="color:#d97706;"><?php echo htmlspecialchars($t['rate_medium']); ?></div>
                        <span class="text-muted small"><?php echo $isEn ? 'Moderate attendees (50%-74%)' : 'መካከለኛ ተሳታፊዎች'; ?></span>
                    </div>
                    <strong class="fs-3" style="color:#d97706;" id="mediumRateCount">0</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center shadow-sm" style="background:#fef2f2; border-color:#fecaca !important;">
                    <div>
                        <div class="fw-bold text-danger mb-1"><?php echo htmlspecialchars($t['rate_low']); ?></div>
                        <span class="text-muted small"><?php echo $isEn ? 'At-risk attendance (<50%)' : 'ትኩረት የሚሹ / ዝቅተኛ'; ?></span>
                    </div>
                    <strong class="fs-3 text-danger" id="lowRateCount">0</strong>
                </div>
            </div>
        </div>

        <!-- 3. Professional Charts Grid -->
        <div class="row g-3 mb-4">
            <!-- Chart 1: Attendance Distribution (Present vs Leave vs Absent) -->
            <div class="col-lg-4 col-md-6">
                <div class="border rounded-3 p-3 bg-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-pie-chart text-primary me-1"></i>
                            <?php echo $isEn ? 'Status Distribution' : 'የአቴንዳንስ ሁኔታ ስርጭት'; ?>
                        </h6>
                        <span class="badge bg-light text-muted border"><?php echo $isEn ? 'All-time' : 'አጠቃላይ'; ?></span>
                    </div>
                    <div style="position: relative; height: 230px; width: 100%;">
                        <canvas id="chartStatusPie"></canvas>
                    </div>
                </div>
            </div>

            <!-- Chart 2: Attendance Rates by Program Type -->
            <div class="col-lg-4 col-md-6">
                <div class="border rounded-3 p-3 bg-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-bar-chart-fill text-success me-1"></i>
                            <?php echo $isEn ? 'Attendance by Program' : 'በመርሐ-ግብር አይነት ተሳትፎ'; ?>
                        </h6>
                        <span class="badge bg-light text-muted border">% <?php echo $isEn ? 'Present' : 'የተገኘ'; ?></span>
                    </div>
                    <div style="position: relative; height: 230px; width: 100%;">
                        <canvas id="chartProgramBar"></canvas>
                    </div>
                </div>
            </div>

            <!-- Chart 3: Attendance Breakdown by Class Level -->
            <div class="col-lg-4 col-md-12">
                <div class="border rounded-3 p-3 bg-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-mortarboard-fill text-warning me-1"></i>
                            <?php echo $isEn ? 'Attendance by Class Level' : 'በክፍል ደረጃ የተማሪዎች ተሳትፎ'; ?>
                        </h6>
                        <span class="badge bg-light text-muted border"><?php echo $isEn ? 'Classes' : 'ክፍሎች'; ?></span>
                    </div>
                    <div style="position: relative; height: 230px; width: 100%;">
                        <canvas id="chartClassBar"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Deep-Dive Trend & Demographic Comparison -->
        <div class="row g-3 mb-4">
            <!-- Chart 4: Historical Session-by-Session Attendance Trend -->
            <div class="col-lg-8">
                <div class="border rounded-3 p-3 bg-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-graph-up-arrow text-primary me-1"></i>
                            <?php echo $isEn ? 'Recent Attendance Trend (Timeline)' : 'የቅርብ ክፍለ-ጊዜያት የተሳትፎ ሂደት'; ?>
                        </h6>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?php echo $isEn ? 'Last 10 Marked Dates' : 'ያለፉት 10 ቀናት'; ?></span>
                    </div>
                    <div style="position: relative; height: 240px; width: 100%;">
                        <canvas id="chartTrendLine"></canvas>
                    </div>
                </div>
            </div>

            <!-- Chart 5: Gender-based Attendance Participation -->
            <div class="col-lg-4">
                <div class="border rounded-3 p-3 bg-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-gender-ambiguous text-info me-1"></i>
                            <?php echo $isEn ? 'Gender Participation Rate' : 'የጾታ ተሳትፎ ንጽጽር'; ?>
                        </h6>
                        <span class="badge bg-light text-muted border"><?php echo $isEn ? 'M vs F' : 'ወ / ሴ'; ?></span>
                    </div>
                    <div style="position: relative; height: 240px; width: 100%;">
                        <canvas id="chartGenderBar"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Program Breakdown Performance Table -->
        <div class="border rounded-3 p-3 bg-white shadow-sm mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-table text-secondary me-1"></i>
                    <?php echo $isEn ? 'Program-Wise Attendance Summary Table' : 'የመርሐ-ግብራት አቴንዳንስ ማጠቃለያ ሰንጠረዥ'; ?>
                </h6>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportDashboardSummaryCSV()">
                    <i class="bi bi-file-earmark-excel"></i> <?php echo $isEn ? 'Export CSV' : 'በExcel አውርድ'; ?>
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="dashProgramSummaryTable">
                    <thead class="table-dark small">
                        <tr>
                            <th><?php echo $isEn ? 'Program Type' : 'የመርሐ-ግብር አይነት'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Total Sessions' : 'ጠቅላላ ክፍለ-ጊዜ'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Present (P)' : 'የተገኙበት (P)'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Leave (L)' : 'ፈቃድ (L)'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Absent (A)' : 'ቀሪ (A)'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Attendance Rate' : 'የተሳትፎ መጠን (%)'; ?></th>
                            <th class="text-center"><?php echo $isEn ? 'Status' : 'ደረጃ'; ?></th>
                        </tr>
                    </thead>
                    <tbody id="dashProgramSummaryTbody" class="small">
                        <!-- Rendered dynamically -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 6. At-Risk / Consecutive Absent Alert Shortcut -->
        <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <div class="text-danger fs-4"><i class="bi bi-shield-fill-exclamation"></i></div>
                <div>
                    <strong class="text-dark"><?php echo $isEn ? 'Absence Alert Monitoring:' : 'ተከታታይ ቀሪዎች ክትትል፦'; ?></strong>
                    <span class="text-muted ms-1" id="dashAtRiskNotice">0 <?php echo $isEn ? 'members currently have 3+ consecutive absences.' : 'ተማሪዎች ለ3 ወይም ከዚያ በላይ ተከታታይ ቀናት ቀርተዋል።'; ?></span>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm fw-bold" onclick="document.querySelector('[data-tab=\'alerts-tab\']').click();">
                🚨 <?php echo $isEn ? 'View Consecutive Absences' : 'ተከታታይ ቀሪዎችን ተመልከት'; ?>
            </button>
        </div>

    </div>
</div>

<!-- ========================================================================
     TAB 3: SINGLE MEMBER ATTENDANCE HISTORY
======================================================================== -->
<div id="single-history-tab" class="tab-pane-content">
    <div class="card-wb">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h3 class="card-title-bar mb-0 border-0 p-0">
                <i class="bi bi-person-badge text-secondary"></i>
                <?php echo htmlspecialchars($t['single_title']); ?>
            </h3>
            <button type="button" onclick="refreshStudentHistoryData()" class="btn-wb-outline" style="padding: 6px 14px; font-size: 13px;">
                <i class="bi bi-arrow-repeat"></i>
                <?php echo htmlspecialchars($t['btn_refresh']); ?>
            </button>
        </div>

        <!-- Category Selector -->
        <div class="category-btn-group mb-3">
            <button type="button" class="cat-btn" onclick="loadPartStatsCategory('all')"><?php echo htmlspecialchars($t['cat_all']); ?></button>
            <button type="button" class="cat-btn" onclick="loadPartStatsCategory('learning')"><?php echo htmlspecialchars($t['cat_learning']); ?></button>
            <button type="button" class="cat-btn" onclick="loadPartStatsCategory('graduated')"><?php echo htmlspecialchars($t['cat_completed']); ?></button>
            <button type="button" class="cat-btn" onclick="loadPartStatsCategory('other')"><?php echo htmlspecialchars($t['cat_other']); ?></button>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small text-dark mb-1"><?php echo htmlspecialchars($t['single_search_lbl']); ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="partStatsSearch" class="form-control" 
                       placeholder="<?php echo htmlspecialchars($t['single_search_ph']); ?>" onkeyup="filterPartStatsSearch()">
            </div>
        </div>

        <!-- Student selector container -->
        <div id="partStatsNamesListContainer" class="p-2 bg-light border rounded-3 mb-3" style="max-height: 240px; overflow-y:auto; display:none;"></div>

        <!-- Dual Date Range Filter (EC + GC) -->
        <div class="row g-2 p-3 bg-light rounded-3 border mb-3">
            <!-- From Date (EC + GC) -->
            <div class="col-md-5">
                <label class="form-label small fw-bold mb-1"><?php echo htmlspecialchars($t['lbl_from_date']); ?></label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white fw-bold text-secondary small" style="font-size:11px;">🇪🇹 ዓ.ም (E.C.)</span>
                    <input type="text" id="partStatsDateFrom" readonly placeholder="<?php echo htmlspecialchars($t['ph_att_date']); ?>" 
                           onclick="openDualCalendar('partStatsDateFrom', 'partStatsDateFromGC')" 
                           class="form-control" style="background:#fff; cursor:pointer;">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('partStatsDateFrom', 'partStatsDateFromGC')">
                        <i class="bi bi-calendar3"></i>
                    </button>
                    <input type="hidden" id="partStatsDateFromGC">
                </div>
            </div>

            <!-- To Date (EC + GC) -->
            <div class="col-md-5">
                <label class="form-label small fw-bold mb-1"><?php echo htmlspecialchars($t['lbl_to_date']); ?></label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white fw-bold text-secondary small" style="font-size:11px;">🇪🇹 ዓ.ም (E.C.)</span>
                    <input type="text" id="partStatsDateTo" readonly placeholder="<?php echo htmlspecialchars($t['ph_att_date']); ?>" 
                           onclick="openDualCalendar('partStatsDateTo', 'partStatsDateToGC')" 
                           class="form-control" style="background:#fff; cursor:pointer;">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('partStatsDateTo', 'partStatsDateToGC')">
                        <i class="bi bi-calendar3"></i>
                    </button>
                    <input type="hidden" id="partStatsDateToGC">
                </div>
            </div>

            <!-- Clear & Refresh Buttons -->
            <div class="col-md-2 d-flex align-items-end gap-1">
                <button type="button" onclick="clearPartStatsDateFilter()" class="btn btn-outline-danger btn-sm" title="<?php echo htmlspecialchars($t['btn_clear']); ?>" style="flex:1;">
                    <?php echo htmlspecialchars($t['btn_clear']); ?>
                </button>
                <button type="button" onclick="refreshStudentHistoryData()" class="btn btn-outline-primary btn-sm" title="<?php echo htmlspecialchars($t['btn_refresh']); ?>" style="flex:1;">
                    <i class="bi bi-arrow-repeat"></i> <?php echo htmlspecialchars($t['btn_refresh']); ?>
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <div id="selectedPartStudentTitle" class="fw-bold text-secondary fs-6"></div>
            <div id="partTableActionButtons" style="display:none; gap:8px;">
                <button type="button" onclick="refreshStudentHistoryData()" class="btn btn-sm btn-outline-primary" title="<?php echo htmlspecialchars($t['btn_refresh']); ?>">
                    <i class="bi bi-arrow-repeat"></i> <?php echo htmlspecialchars($t['btn_refresh']); ?>
                </button>
                <?php if (!$isVisitor || $visitorCanDownload): ?>
                <button type="button" onclick="printIndividualStatsTable()" class="btn btn-sm btn-primary">
                    <i class="bi bi-printer"></i> <?php echo htmlspecialchars($t['btn_print_pdf']); ?>
                </button>
                <button type="button" onclick="downloadIndividualStatsExcel()" class="btn btn-sm btn-success">
                    <i class="bi bi-file-earmark-excel"></i> <?php echo htmlspecialchars($t['btn_excel']); ?>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div id="partStatsTableContainer" class="table-responsive">
            <p class="text-center text-muted py-4"><?php echo htmlspecialchars($t['single_prompt']); ?></p>
        </div>
    </div>
</div>

<!-- ========================================================================
     TAB 4: ENGAGEMENT LEVEL REPORT (የተሳትፎ ደረጃ ሪፖርት)
======================================================================== -->
<div id="engagement-report-tab" class="tab-pane-content">
    <div class="card-wb">
        <h3 class="card-title-bar">
            <i class="bi bi-award-fill text-secondary"></i>
            <?php echo htmlspecialchars($t['engagement_title']); ?>
        </h3>
        <div id="engagementReportContainer">
            <!-- Rendered dynamically -->
        </div>
    </div>
</div>

<!-- ========================================================================
     TAB 5: ATTENDANCE RANGE SEARCH (በቀን መፈለጊያ - DUAL CALENDAR)
======================================================================== -->
<div id="range-search-tab" class="tab-pane-content">
    <div class="card-wb">
        <h3 class="card-title-bar">
            <i class="bi bi-search text-secondary"></i>
            <?php echo htmlspecialchars($t['range_title']); ?>
        </h3>

        <div class="row g-3 mb-3">
            <!-- From Date (Dual EC + GC) -->
            <div class="col-md-6">
                <label class="form-label fw-bold small text-dark mb-1"><?php echo htmlspecialchars($t['lbl_from_date']); ?></label>
                <div class="input-group">
                    <span class="input-group-text bg-light fw-bold text-secondary small">🇪🇹 ዓ.ም (E.C.)</span>
                    <input type="text" id="searchFromDate" readonly placeholder="<?php echo htmlspecialchars($t['ph_att_date']); ?>" 
                           onclick="openDualCalendar('searchFromDate', 'searchFromDateGC')" class="form-control" style="background:#fff; cursor:pointer;">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('searchFromDate', 'searchFromDateGC')">
                        <i class="bi bi-calendar3"></i>
                    </button>
                    <input type="hidden" id="searchFromDateGC">
                </div>
            </div>

            <!-- To Date (Dual EC + GC) -->
            <div class="col-md-6">
                <label class="form-label fw-bold small text-dark mb-1"><?php echo htmlspecialchars($t['lbl_to_date']); ?></label>
                <div class="input-group">
                    <span class="input-group-text bg-light fw-bold text-secondary small">🇪🇹 ዓ.ም (E.C.)</span>
                    <input type="text" id="searchToDate" readonly placeholder="<?php echo htmlspecialchars($t['ph_att_date']); ?>" 
                           onclick="openDualCalendar('searchToDate', 'searchToDateGC')" class="form-control" style="background:#fff; cursor:pointer;">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('searchToDate', 'searchToDateGC')">
                        <i class="bi bi-calendar3"></i>
                    </button>
                    <input type="hidden" id="searchToDateGC">
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
            <button type="button" class="btn-wb-primary" onclick="searchAttendanceRange()">
                <i class="bi bi-funnel-fill"></i>
                <?php echo htmlspecialchars($t['btn_search']); ?>
            </button>
            <?php if (!$isVisitor || $visitorCanDownload): ?>
            <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="printRangeSearchReport()">
                <i class="bi bi-printer"></i> <?php echo $isEn ? 'Print / PDF' : 'አትም / PDF'; ?>
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="downloadRangeSearchExcel()">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </button>
            <?php endif; ?>
        </div>

        <div id="rangeTableContainer" class="table-responsive"></div>
    </div>
</div>

<!-- ========================================================================
     TAB 6: CONSECUTIVE ABSENCES (10+ Sessions Alert)
======================================================================== -->
<div id="alerts-tab" class="tab-pane-content">
    <div class="card-wb">
        <!-- Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h3 class="card-title-bar mb-0 border-0 p-0 text-danger">
                    <i class="bi bi-shield-exclamation text-danger me-2"></i>
                    <?php echo htmlspecialchars($t['alerts_title']); ?>
                </h3>
                <p class="text-muted small mb-0 mt-1">
                    <?php echo $isEn ? 'Identify, follow up, and support students who have missed multiple consecutive church sessions.' : 'ተከታታይ ክፍለ-ጊዜዎችን የቀሩ ተማሪዎችን መከታተያ፣ ማስታወቂያ መስጫ እና መቆጣጠሪያ ማዕከል።'; ?>
                </p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadConsecutiveAbsents()">
                    <i class="bi bi-arrow-repeat"></i> <?php echo htmlspecialchars($t['btn_refresh']); ?>
                </button>
                <?php if (!$isVisitor || $visitorCanDownload): ?>
                <button type="button" class="btn btn-sm btn-primary" onclick="printAbsenceAlertsReport()">
                    <i class="bi bi-printer"></i> <?php echo htmlspecialchars($t['btn_print']); ?>
                </button>
                <button type="button" class="btn btn-sm btn-success" onclick="downloadAbsenceAlertsExcel()">
                    <i class="bi bi-file-earmark-excel"></i> <?php echo htmlspecialchars($t['btn_excel']); ?>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- KPI Absence Counter Cards -->
        <div class="row g-2 mb-3">
            <div class="col-md-3 col-6">
                <div class="p-3 bg-white border border-danger rounded-3 shadow-sm d-flex align-items-center gap-3" style="border-left: 5px solid #dc2626 !important;">
                    <div class="fs-2 text-danger"><i class="bi bi-exclamation-octagon-fill"></i></div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo $isEn ? 'Critical (10+ Days)' : 'ቀይ ማስጠንቀቂያ (10+)'; ?></div>
                        <div class="fs-4 fw-bold text-danger" id="kpiAlertCount10">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-white border border-warning rounded-3 shadow-sm d-flex align-items-center gap-3" style="border-left: 5px solid #ea580c !important;">
                    <div class="fs-2 text-warning"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo $isEn ? 'High Risk (5–9 Days)' : 'ከፍተኛ አደጋ (5–9)'; ?></div>
                        <div class="fs-4 fw-bold text-warning" id="kpiAlertCount5">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-white border border-info rounded-3 shadow-sm d-flex align-items-center gap-3" style="border-left: 5px solid #f59e0b !important;">
                    <div class="fs-2 text-secondary"><i class="bi bi-bell-fill"></i></div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo $isEn ? 'Warning (3–4 Days)' : 'ማስጠንቀቂያ (3–4)'; ?></div>
                        <div class="fs-4 fw-bold text-dark" id="kpiAlertCount3">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-white border rounded-3 shadow-sm d-flex align-items-center gap-3" style="border-left: 5px solid #64748b !important;">
                    <div class="fs-2 text-muted"><i class="bi bi-person-x-fill"></i></div>
                    <div>
                        <div class="text-muted small fw-bold"><?php echo $isEn ? 'Inactive / Away' : 'ከአገልግሎት የራቁ'; ?></div>
                        <div class="fs-4 fw-bold text-muted" id="kpiAlertCountInactive">0</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Controls Bar -->
        <div class="p-3 bg-light rounded-3 border mb-3">
            <div class="row g-2 align-items-center">
                <!-- Threshold Level Filter -->
                <div class="col-lg-5 col-md-12">
                    <label class="form-label small fw-bold text-dark mb-1">
                        <?php echo $isEn ? 'Absence Alert Severity Threshold:' : 'የቀሪ ማስጠንቀቂያ ደረጃ (Threshold)፦'; ?>
                    </label>
                    <div class="d-flex flex-wrap gap-1" id="alertThresholdButtons">
                        <button type="button" class="level-filter-btn active-low" id="threshBtn_10" onclick="setAbsenceThreshold(10)">
                            🚨 <?php echo $isEn ? '10+ Sessions' : '10+ ክፍለ-ጊዜ'; ?>
                        </button>
                        <button type="button" class="level-filter-btn" id="threshBtn_5" onclick="setAbsenceThreshold(5)">
                            ⚠️ <?php echo $isEn ? '5+ Sessions' : '5+ ክፍለ-ጊዜ'; ?>
                        </button>
                        <button type="button" class="level-filter-btn" id="threshBtn_3" onclick="setAbsenceThreshold(3)">
                            🟡 <?php echo $isEn ? '3+ Sessions' : '3+ ክፍለ-ጊዜ'; ?>
                        </button>
                        <button type="button" class="level-filter-btn" id="threshBtn_1" onclick="setAbsenceThreshold(1)">
                            📋 <?php echo $isEn ? 'All Missed (1+)' : 'ማናቸውም ቀሪ (1+)'; ?>
                        </button>
                    </div>
                </div>

                <!-- Category Dropdown -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">
                        <?php echo $isEn ? 'Class Category:' : 'የክፍል ምድብ፦'; ?>
                    </label>
                    <select id="alertCategorySelect" class="form-select form-select-sm" onchange="onAbsenceCategoryChange(this.value)">
                        <option value="all"><?php echo $isEn ? '🌟 All Classes' : '🌟 ሁሉም ክፍሎች'; ?></option>
                        <option value="learning"><?php echo $isEn ? '📖 Grades 1 - 12' : '📖 ከ1ኛ - 12ኛ ክፍል'; ?></option>
                        <option value="graduated"><?php echo $isEn ? '🎓 Graduated' : '🎓 ያጠናቀቁ'; ?></option>
                        <option value="other"><?php echo $isEn ? '✨ Other Categories' : '✨ ሌሎች ክፍሎች'; ?></option>
                    </select>
                </div>

                <!-- Live Search Box -->
                <div class="col-lg-4 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">
                        <?php echo $isEn ? 'Search Student (Name, ID, Phone, Class):' : 'ተማሪ ፈልግ (በስም፣ ID፣ ስልክ)፦'; ?>
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="alertSearchInput" class="form-control" 
                               placeholder="<?php echo $isEn ? 'Type name, ID (e.g. WB-000001)...' : 'ስም፣ መለያ ቁጥር፣ ስልክ...'; ?>" 
                               onkeyup="onAbsenceSearchChange(this.value)">
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div id="consecutiveAbsentsContainer" class="table-responsive">
            <p class="text-center text-muted py-4"><?php echo htmlspecialchars($t['alerts_loading']); ?></p>
        </div>
    </div>
</div>

<!-- 7. PROGRAM ATTENDANCE REPORT TAB -->
<div id="program-report-tab" class="tab-pane-content">
    <div class="card-wb p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold mb-1" style="color: var(--wb-accent);">
                    <i class="bi bi-journal-check me-2"></i>
                    <?php echo $isEn ? 'Program Attendance & Repetition Report' : 'የመርሐ-ግብር የአቴንዳንስ እና የድግግሞሽ ሪፖርት'; ?>
                </h5>
                <p class="text-muted small mb-0">
                    <?php echo $isEn ? 'Filter by program and date interval to see how many members attended and each member\'s attendance repetition.' : 'መርሐ-ግብር እና የቀን ገደብ በመምረጥ ስንት አባላት እንደተሳተፉ እና የእያንዳንዱን አባል የመገኘት ድግግሞሽ ይመልከቱ።'; ?>
                </p>
            </div>
            <?php if (!$isVisitor || $visitorCanDownload): ?>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-wb-primary fw-bold" onclick="printProgramReport()">
                    <i class="bi bi-printer-fill me-1"></i> <?php echo $isEn ? 'Print / PDF' : 'PDF / አትም'; ?>
                </button>
                <button type="button" class="btn btn-sm btn-success fw-bold" onclick="downloadProgramReportExcel()">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> <?php echo $isEn ? 'Excel Export' : 'Excel አውርድ'; ?>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <div class="row g-2 align-items-end mb-3 p-3 bg-light border rounded-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Program Type' : 'የመርሐ-ግብር ዓይነት'; ?></label>
                <select id="progRepType" class="form-select form-select-sm" onchange="generateProgramReport()">
                    <option value="ALL"><?php echo $isEn ? 'All Programs (ሁሉም)' : 'ሁሉም መርሐ-ግብሮች (All)'; ?></option>
                    <option value="ፀሎት"><?php echo $isEn ? '💖 Prayer (ፀሎት)' : '💖 ፀሎት'; ?></option>
                    <option value="ትምህርት"><?php echo $isEn ? '📖 Education (ትምህርት)' : '📖 ትምህርት'; ?></option>
                    <option value="ፅዋ"><?php echo $isEn ? '🥛 Tsiwa / Fellowship (ፅዋ)' : '🥛 ፅዋ'; ?></option>
                    <option value="መዝሙር"><?php echo $isEn ? '🎶 Hymn / Choir (መዝሙር)' : '🎶 መዝሙር'; ?></option>
                    <option value="ልዩ ጉባኤ"><?php echo $isEn ? '✨ Special Assembly (ልዩ ጉባኤ)' : '✨ ልዩ ጉባኤ'; ?></option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'Class Level' : 'የትምህርት ክፍል'; ?></label>
                <select id="progRepClass" class="form-select form-select-sm" onchange="generateProgramReport()">
                    <option value="ALL"><?php echo $isEn ? 'All Classes' : 'ሁሉም ክፍሎች'; ?></option>
                    <option value="1ኛ ክፍል"><?php echo $isEn ? 'Grade 1' : '1ኛ ክፍል'; ?></option>
                    <option value="2ኛ ክፍል"><?php echo $isEn ? 'Grade 2' : '2ኛ ክፍል'; ?></option>
                    <option value="3ኛ ክፍል"><?php echo $isEn ? 'Grade 3' : '3ኛ ክፍል'; ?></option>
                    <option value="4ኛ ክፍል"><?php echo $isEn ? 'Grade 4' : '4ኛ ክፍል'; ?></option>
                    <option value="5ኛ ክፍል"><?php echo $isEn ? 'Grade 5' : '5ኛ ክፍል'; ?></option>
                    <option value="6ኛ ክፍል"><?php echo $isEn ? 'Grade 6' : '6ኛ ክፍል'; ?></option>
                    <option value="7ኛ ክፍል"><?php echo $isEn ? 'Grade 7' : '7ኛ ክፍል'; ?></option>
                    <option value="8ኛ ክፍል"><?php echo $isEn ? 'Grade 8' : '8ኛ ክፍል'; ?></option>
                    <option value="9ኛ ክፍል"><?php echo $isEn ? 'Grade 9' : '9ኛ ክፍል'; ?></option>
                    <option value="10ኛ ክፍል"><?php echo $isEn ? 'Grade 10' : '10ኛ ክፍል'; ?></option>
                    <option value="11ኛ ክፍል"><?php echo $isEn ? 'Grade 11' : '11ኛ ክፍል'; ?></option>
                    <option value="12ኛ ክፍል"><?php echo $isEn ? 'Grade 12' : '12ኛ ክፍል'; ?></option>
                    <option value="ያጠናቀቁ"><?php echo $isEn ? 'Graduate' : 'ያጠናቀቁ'; ?></option>
                    <option value="ሌላ"><?php echo $isEn ? 'Other' : 'ሌላ'; ?></option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'From Date (E.C.)' : 'ከቀን (E.C.)'; ?></label>
                <div class="input-group input-group-sm">
                    <input type="text" id="progRepFromDate" readonly class="form-control bg-white" placeholder="<?php echo $isEn ? 'Start date...' : 'መነሻ ቀን...'; ?>" onclick="openDualCalendar('progRepFromDate', 'progRepFromDateGC')">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('progRepFromDate', 'progRepFromDateGC')"><i class="bi bi-calendar3"></i></button>
                    <input type="hidden" id="progRepFromDateGC">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold"><?php echo $isEn ? 'To Date (E.C.)' : 'እስከ ቀን (E.C.)'; ?></label>
                <div class="input-group input-group-sm">
                    <input type="text" id="progRepToDate" readonly class="form-control bg-white" placeholder="<?php echo $isEn ? 'End date...' : 'መጨረሻ ቀን...'; ?>" onclick="openDualCalendar('progRepToDate', 'progRepToDateGC')">
                    <button type="button" class="btn btn-outline-secondary" onclick="openDualCalendar('progRepToDate', 'progRepToDateGC')"><i class="bi bi-calendar3"></i></button>
                    <input type="hidden" id="progRepToDateGC">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="button" class="btn btn-sm btn-primary fw-bold flex-fill" onclick="generateProgramReport()">
                    <i class="bi bi-funnel-fill me-1"></i> <?php echo $isEn ? 'Filter' : 'አጣራ'; ?>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearProgramReportDates()">
                    <i class="bi bi-x-circle"></i> <?php echo $isEn ? 'Clear' : 'አጽዳ'; ?>
                </button>
            </div>
        </div>

        <div id="progRepSummaryRow" class="row g-2 mb-3"></div>
        <div id="progRepTableContainer" class="table-responsive"></div>
    </div>
</div>

<!-- DUAL CALENDAR MODAL (ETHIOPIAN + GREGORIAN INTERACTIVE) -->
<div id="globalDualCalendarModal" class="dual-cal-modal">
    <div class="dual-cal-card">
        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
            <span class="fw-bold small text-secondary">
                <i class="bi bi-calendar-range me-1"></i>
                <span id="calModalTitle"><?php echo htmlspecialchars($t['cal_title']); ?></span>
            </span>
            <button type="button" class="btn-close" style="font-size:10px;" onclick="closeDualCalendar()"></button>
        </div>

        <!-- Ethiopian Calendar Selectors (Month & Year) -->
        <div class="mb-2">
            <div class="badge bg-light text-dark border mb-1 fw-bold w-100 py-1" style="font-size:11px;">
                🇪🇹 <?php echo $isEn ? 'Select Ethiopian Month & Year' : 'የኢትዮጵያ ወር እና ዓመተ ምሕረት ይምረጡ'; ?>
            </div>
            <div id="ethioControls" class="d-flex gap-1">
                <select id="ethioMonthSelect" class="form-select form-select-sm fw-bold" onchange="renderDualCalendarGrid()">
                    <?php if ($isEn): ?>
                        <option value="1">Meskerem (መስከረም)</option>
                        <option value="2">Tikimt (ጥቅምት)</option>
                        <option value="3">Hidar (ኅዳር)</option>
                        <option value="4">Tahsas (ታኅሣሥ)</option>
                        <option value="5">Tir (ጥር)</option>
                        <option value="6">Yekatit (የካቲት)</option>
                        <option value="7">Megabit (መጋቢት)</option>
                        <option value="8">Miazia (ሚያዝያ)</option>
                        <option value="9">Ginbot (ግንቦት)</option>
                        <option value="10">Sene (ሰኔ)</option>
                        <option value="11">Hamle (ሐምሌ)</option>
                        <option value="12">Nehase (ነሐሴ)</option>
                        <option value="13">Pagume (ጳጉሜን)</option>
                    <?php else: ?>
                        <option value="1">መስከረም</option>
                        <option value="2">ጥቅምት</option>
                        <option value="3">ኅዳር</option>
                        <option value="4">ታኅሣሥ</option>
                        <option value="5">ጥር</option>
                        <option value="6">የካቲት</option>
                        <option value="7">መጋቢት</option>
                        <option value="8">ሚያዝያ</option>
                        <option value="9">ግንቦት</option>
                        <option value="10">ሰኔ</option>
                        <option value="11">ሐምሌ</option>
                        <option value="12">ነሐሴ</option>
                        <option value="13">ጳጉሜን</option>
                    <?php endif; ?>
                </select>
                <select id="ethioYearSelect" class="form-select form-select-sm fw-bold" onchange="renderDualCalendarGrid()"></select>
            </div>
        </div>

        <!-- Days Grid (1 to 30 or 1 to 5/6 for Pagume) -->
        <div id="dualCalendarGrid" class="cal-days-grid mb-2"></div>

        <!-- Live Selected Date Display -->
        <div class="dual-cal-preview mt-2 pt-2 border-top text-center">
            <span class="small fw-bold text-secondary">
                🇪🇹 <?php echo $isEn ? 'Selected Date:' : 'የተመረጠው ቀን፡'; ?> <b id="previewEcDate" class="text-primary fs-6">-</b>
            </span>
            <input type="hidden" id="previewGcDate">
            <div id="gregControls" style="display:none;"><select id="gregMonthSelect"></select><select id="gregYearSelect"></select></div>
            <div id="calendarWeekdays" style="display:none;"></div>
        </div>
    </div>
</div>

<!-- FULL SCREEN REPORT PREVIEW & PRINT MODAL -->
<div id="partStatsFullScreenModal">
    <div id="partStatsTopBar">
        <button type="button" id="psModalPrintBtn" class="btn btn-sm btn-primary">🖨️ <?php echo $isEn ? 'Print' : 'ፕሪንት'; ?></button>
        <button type="button" id="psModalPdfBtn" class="btn btn-sm btn-success">📥 <?php echo $isEn ? 'PDF Download' : 'ፒዲኤፍ'; ?></button>
        <button type="button" id="psModalExcelBtn" class="btn btn-sm btn-info text-white">📊 <?php echo $isEn ? 'Excel' : 'ኤክሴል'; ?></button>
        <button type="button" id="psModalCloseBtn" class="btn btn-sm btn-danger" onclick="closePartStatsModal()">❌ <?php echo $isEn ? 'Close' : 'ዝጋ'; ?></button>
    </div>
    <div id="partStatsScrollArea">
        <div id="partStatsSheet"></div>
    </div>
</div>

<!-- Print Container for window.print() -->
<div id="printArea" style="display:none;"></div>

<script>
// Language config & dynamic translation dictionary
const isEn = <?php echo $isEn ? 'true' : 'false'; ?>;
const currentLang = '<?php echo $lang; ?>';
const IS_VISITOR = <?php echo $isVisitor ? 'true' : 'false'; ?>;
const VISITOR_CAN_DOWNLOAD = <?php echo $visitorCanDownload ? 'true' : 'false'; ?>;

function logVisitorActivity(activity, details, referenceId = null) {
    if (!IS_VISITOR) return;
    try {
        fetch('api/visitors.php?action=log-activity', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ activity, details, reference_id: referenceId })
        }).catch(() => {});
    } catch (e) {}
}

function guardVisitorDownload(reportLabel) {
    if (IS_VISITOR && !VISITOR_CAN_DOWNLOAD) {
        showAlert(isEn ? 'Downloading/printing reports is disabled for your Visitor account by the Administrator.' : 'ሪፖርት ማውረድ/ማተም በዋና አስተዳዳሪ ተገድቧል።', 'warning');
        return false;
    }
    if (IS_VISITOR) {
        logVisitorActivity('VISITOR_DOWNLOAD_REPORT', `Visitor downloaded/printed: ${reportLabel}`);
    }
    return true;
}

// Global topbar language switcher
window.setLanguage = function(selectedLang) {
    const url = new URL(window.location.href);
    url.searchParams.set('lang', selectedLang);
    window.location.href = url.toString();
};

const T = {
    churchName: isEn ? "Entoto Menbere Sebhat Kidest Selasse Church" : "የእንጦጦ መንበረ ስብሐት ቅድስት ሥላሴ ቤተክርስቲያን",
    schoolName: isEn ? "Wuludebrihan Sunday School" : "ውሉደ ብርሐን ሰንበት ትምህርት ቤት",
    reportDateLbl: isEn ? "Date: " : "ቀን፡ ",
    noActiveStudents: isEn ? "No active members found in this class level!" : "በዚህ ክፍል ምንም ንቁ ተማሪ አልተገኘም!",
    pickDateWarn: isEn ? "Please pick an attendance date first!" : "እባክዎ መጀመሪያ የመርሀ ግብር ቀን ይምረጡ!",
    pickClassWarn: isEn ? "Please select a class level!" : "እባክዎ የክፍል ደረጃ ይምረጡ!",
    pickBothDatesWarn: isEn ? "Please select both From Date and To Date!" : "እባክዎ መጀመሪያ ከቀን እና እስከ ቀን ይምረጡ!",
    noRangeRecords: isEn ? "No attendance records found for this date range." : "በዚህ የቀን ገደብ ውስጥ የተገኘ መረጃ የለም።",
    noConsecutiveAbsents: isEn ? "No members have missed 10 consecutive sessions. All active!" : "ለተከታታይ 10 ቀናት የቀረ አባል የለም። ሁሉም ንቁ ናቸው!",
    alertsError: isEn ? "Unable to load absence alerts." : "ማሳወቂያዎችን ማምጣት አልተቻለም።",
    loadingStudents: isEn ? "Loading members..." : "አባላትን በመጫን ላይ ነው...",
    saveSuccess: isEn ? "✅ Attendance record saved successfully! " : "✅ የአቴንዳንስ ሪከርድ በተሳካ ሁኔታ ተቀምጧል! ",
    saveError: isEn ? "Error saving attendance" : "አቴንዳንስ ማስቀመጥ አልተቻለም",
    unassignedConfirm: isEn 
        ? "⚠️ Attention: Some student(s) have not been marked. Do you want to proceed?" 
        : "⚠️ ትኩረት፦ የተወሰኑ ተማሪዎች አቴንዳንስ አልተመረጠላቸውም። መቀጠል ይፈልጋሉ?",
    radioPresent: isEn ? "🟢 Present" : "🟢 የተገኘ (Present)",
    radioLeave: isEn ? "🟡 Leave" : "🟡 ፈቃድ (Leave)",
    radioAbsent: isEn ? "🔴 Absent" : "🔴 ቀሪ (Absent)",
    longAbsentDivider: isEn 
        ? "⚠️ Members absent for 10 or more consecutive sessions are listed below:" 
        : "⚠️ ለተከታታይ 10 ቀን እና ከዚያ በላይ የቀሩ (Absent) ተማሪዎች ከዚህ በታች ተዘርዝረዋል፦",
    consecBadge: isEn ? "consecutive absences" : "ቀን ተከታታይ ቀሪ",
    statusActive: isEn ? "Active" : "ንቁ (Active)",
    statusInactive: isEn ? "Inactive" : "የራቀ (Inactive)",
    levelHigh: isEn ? "High" : "ከፍተኛ",
    levelMedium: isEn ? "Medium" : "መካከለኛ",
    levelLow: isEn ? "Low" : "ዝቅተኛ",
    noData: isEn ? "No Data" : "መረጃ የለም",
    progSummaryTitle: isEn ? "📊 Member Program Participation Breakdown" : "📊 የአባላት የየእያንዳንዱ መርሃግብር የተሳትፎ አቴንዳንስ",
    colProgType: isEn ? "Program Type" : "የመርሀ ግብር አይነት",
    colTotalDays: isEn ? "Total Sessions" : "ጠቅላላ ቀን",
    colPresent: isEn ? "Present (P)" : "የተገኙበት (P)",
    colAbsent: isEn ? "Absent (A)" : "የቀሩበት (A)",
    colLeave: isEn ? "Leave (L)" : "ያስፈቀዱበት (L)",
    colRate: isEn ? "Rate (%)" : "የተሳትፎ ፐርሰንት",
    colLevel: isEn ? "Performance" : "ደረጃ",
    colMemberName: isEn ? "Member Name" : "የአባል ስም",
    colMemberId: isEn ? "Member ID" : "መለያ ቁጥር",
    colPhone: isEn ? "Phone" : "ስልክ",
    colDept: isEn ? "Department" : "የሚያገለግሉበት ክፍል",
    colClass: isEn ? "Class" : "ክፍል",
    colStatus: isEn ? "Status" : "ሁኔታ",
    colMissedCount: isEn ? "Missed Sessions" : "የቀረበት ክፍለ-ጊዜ",
    colAlertDate: isEn ? "Alert Date" : "የማስጠንቀቂያ ቀን",
    colActions: isEn ? "Actions" : "ተግባር",
    btnViewDossier: isEn ? "View Profile" : "ማኅደር እይ",
    backToListBtn: isEn ? "⬅️ Back to Members List" : "⬅️ የተማሪዎች ዝርዝርን መልሰህ አሳይ",
    statusHeader: isEn ? "Status: " : "ሁኔታ (Status)፦ ",
    regDateHeader: isEn ? "Registration Date: " : "የምዝገባ ቀን፦ ",
    reportPeriodHeader: isEn ? "Report Period: " : "የሪፖርቱ ጊዜ፦ ",
    overallRateHeader: isEn ? "Overall Participation: " : "አጠቃላይ ተሳትፎ፦ ",
    allHistoryHeader: isEn ? "Complete Record" : "አጠቃላይ ታሪክ",
    sinceRegHeader: isEn ? "Since Registration Date" : "ከምዝገባ ቀን ጀምሮ",
    daysSuffix: isEn ? " days" : " ቀን",
    sessionsSuffix: isEn ? " sessions" : " ቀናት",
    ecSuffix: isEn ? " E.C." : " ዓ.ም",
    colDateEc: isEn ? "Date (E.C.)" : "ቀን (ዓ.ም)",
    colDateGc: isEn ? "Date (G.C.)" : "ቀን (G.C.)"
};

// ==========================================================================
// 100% PRECISE BIDIRECTIONAL ETHIOPIAN <-> GREGORIAN CALENDAR CONVERTER
// ==========================================================================
const CalendarConverter = {
    monthsAm: ["መስከረም", "ጥቅምት", "ኅዳር", "ታኅሣሥ", "ጥር", "የካቲት", "መጋቢት", "ሚያዝያ", "ግንቦት", "ሰኔ", "ሐምሌ", "ነሐሴ", "ጳጉሜ"],
    monthsEn: ["Meskerem", "Tikimt", "Hidar", "Tahsas", "Tir", "Yekatit", "Megabit", "Miazia", "Ginbot", "Sene", "Hamle", "Nehase", "Pagume"],

    // Gregorian (Y, M, D) -> Julian Day Number
    gregorianToJDN(year, month, day) {
        const a = Math.floor((14 - month) / 12);
        const y = year + 4800 - a;
        const m = month + 12 * a - 3;
        return day + Math.floor((153 * m + 2) / 5) + 365 * y + Math.floor(y / 4) - Math.floor(y / 100) + Math.floor(y / 400) - 32045;
    },

    // JDN -> Gregorian (Y, M, D)
    jdnToGregorian(jdn) {
        const a = jdn + 32044;
        const b = Math.floor((4 * a + 3) / 146097);
        const c = a - Math.floor((146097 * b) / 4);
        const d = Math.floor((4 * c + 3) / 1461);
        const e = c - Math.floor((1461 * d) / 4);
        const m = Math.floor((5 * e + 2) / 153);
        const day = e - Math.floor((153 * m + 2) / 5) + 1;
        const month = m + 3 - 12 * Math.floor(m / 10);
        const year = 100 * b + d - 4800 + Math.floor(m / 10);
        return { year, month, day };
    },

    // Ethiopic (Y, M, D) -> Julian Day Number
    ethiopicToJDN(year, month, day) {
        const ERA = 1723856;
        return (ERA + 365) + 365 * (year - 1) + Math.floor(year / 4) + 30 * (month - 1) + day - 1;
    },

    // JDN -> Ethiopic (Y, M, D)
    jdnToEthiopic(jdn) {
        const r = (jdn - 1723856) % 1461;
        const n = (r % 365) + 365 * Math.floor(r / 1460);
        const year = 4 * Math.floor((jdn - 1723856) / 1461) + Math.floor(r / 365) - Math.floor(r / 1460);
        const month = Math.floor(n / 30) + 1;
        const day = (n % 30) + 1;
        return {
            year,
            month,
            day,
            monthAm: this.monthsAm[month - 1] || "",
            monthEn: this.monthsEn[month - 1] || ""
        };
    },

    // Gregorian (Date or Y, M, D) -> Ethiopic
    toEthiopic(gy, gm, gd) {
        if (gy instanceof Date) {
            gd = gy.getDate();
            gm = gy.getMonth() + 1;
            gy = gy.getFullYear();
        }
        const jdn = this.gregorianToJDN(gy, gm, gd);
        return this.jdnToEthiopic(jdn);
    },

    // Ethiopic (Y, M, D) -> Gregorian { year, month, day }
    toGregorian(ey, em, ed) {
        const jdn = this.ethiopicToJDN(ey, em, ed);
        return this.jdnToGregorian(jdn);
    }
};

// API Endpoints
const ATTENDANCE_API = 'api/attendance.php';
const MEMBERS_API = 'api/members.php';
const LEAVES_API = 'api/leaves.php';

// State Variables
let allStudents = [];
let attendanceRecords = [];
let tempAttList = [];
let approvedLeaves = []; // Stores approved leaves for quick cross-referencing

// Dual Calendar Modal State
let activeEcInputId = null;
let activeGcInputId = null;
let currentCalMode = 'ethio'; // 'ethio' or 'greg'

// Single Member & Participation Stats State
let currentlySelectedPartStudentId = null;
let currentPartStatsCategory = 'all';
let partStatsFromDate = '';
let partStatsToDate = '';

// Tab Navigation logic
document.querySelectorAll(".wb-tab-btn").forEach(btn => {
    btn.addEventListener("click", () => {
        document.querySelectorAll(".wb-tab-btn").forEach(b => b.classList.remove("active"));
        document.querySelectorAll(".tab-pane-content").forEach(p => p.classList.remove("active"));

        btn.classList.add("active");
        const target = btn.getAttribute("data-tab");
        const pane = document.getElementById(target);
        if (pane) pane.classList.add("active");

        if (target === 'dashboard-tab') {
            setTimeout(() => calculateDashboardStats(), 50);
        }
        if (target === 'alerts-tab') loadConsecutiveAbsents();
        if (target === 'engagement-report-tab') openEngagementLevelReportMenu('engagementReportContainer');
    });
});

// Toast / Alert Notification Helper
function showAlert(message, type = 'info') {
    const alertBox = document.createElement("div");
    alertBox.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow-lg`;
    alertBox.style.zIndex = "999999";
    alertBox.innerHTML = `
        <div>${message}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertBox);
    setTimeout(() => {
        alertBox.classList.remove("show");
        setTimeout(() => alertBox.remove(), 200);
    }, 4000);
}

// ==========================================================================
// DUAL CALENDAR MODAL CONTROLLER (ETHIOPIAN & GREGORIAN INTERACTIVE PICKER)
// ==========================================================================
function openDualCalendar(ecInputId, gcInputId) {
    activeEcInputId = ecInputId;
    activeGcInputId = gcInputId;

    populateDualCalendarYears();

    // Sync modal selection from current input if available
    let currentEcVal = ecInputId && document.getElementById(ecInputId) ? document.getElementById(ecInputId).value : "";
    if (currentEcVal) {
        let clean = currentEcVal.replace(" ዓ.ም", "").replace(" E.C.", "").trim().split(/[\/\-\.]/);
        if (clean.length === 3) {
            let m = parseInt(clean[1], 10);
            let y = parseInt(clean[2], 10);
            if (m >= 1 && m <= 13) document.getElementById("ethioMonthSelect").value = m;
            if (y >= 1990 && y <= 2040) document.getElementById("ethioYearSelect").value = y;
        }
    }

    let currentGcVal = gcInputId && document.getElementById(gcInputId) ? document.getElementById(gcInputId).value : "";
    if (currentGcVal && currentGcVal.includes("-")) {
        let parts = currentGcVal.split("-");
        let gy = parseInt(parts[0], 10);
        let gm = parseInt(parts[1], 10);
        if (gm >= 1 && gm <= 12) document.getElementById("gregMonthSelect").value = gm;
        if (gy >= 1990 && gy <= 2040) document.getElementById("gregYearSelect").value = gy;
    }

    document.getElementById("globalDualCalendarModal").style.display = "flex";
    switchCalMode(currentCalMode);
}

function closeDualCalendar() {
    document.getElementById("globalDualCalendarModal").style.display = "none";
}

function switchCalMode(mode) {
    currentCalMode = 'ethio';
    const ethControls = document.getElementById("ethioControls");
    if (ethControls) ethControls.style.display = "flex";
    renderDualCalendarGrid();
}

function populateDualCalendarYears() {
    const eySelect = document.getElementById("ethioYearSelect");
    if (eySelect.innerHTML === "") {
        const curEy = 2017;
        for (let y = curEy - 25; y <= curEy + 15; y++) {
            let opt = document.createElement("option");
            opt.value = y;
            opt.textContent = y + (isEn ? " E.C." : " ዓ.ም");
            if (y === curEy) opt.selected = true;
            eySelect.appendChild(opt);
        }
    }

    const gySelect = document.getElementById("gregYearSelect");
    if (gySelect.innerHTML === "") {
        const curGy = new Date().getFullYear();
        for (let y = curGy - 25; y <= curGy + 15; y++) {
            let opt = document.createElement("option");
            opt.value = y;
            opt.textContent = y + " G.C.";
            if (y === curGy) opt.selected = true;
            gySelect.appendChild(opt);
        }
    }
}

function renderDualCalendarGrid() {
    const grid = document.getElementById("dualCalendarGrid");
    grid.innerHTML = "";

    if (currentCalMode === 'ethio') {
        const m = parseInt(document.getElementById("ethioMonthSelect").value, 10);
        const y = parseInt(document.getElementById("ethioYearSelect").value, 10);
        const daysCount = (m === 13) ? 6 : 30;

        for (let d = 1; d <= daysCount; d++) {
            let btn = document.createElement("button");
            btn.type = "button";
            btn.className = "btn btn-outline-secondary btn-sm p-1";
            btn.innerText = d;
            btn.onclick = () => {
                let ecStr = `${d}/${m}/${y}` + T.ecSuffix;
                let greg = CalendarConverter.toGregorian(y, m, d);
                let gcStr = `${greg.year}-${String(greg.month).padStart(2,'0')}-${String(greg.day).padStart(2,'0')}`;
                applyDualCalendarSelection(ecStr, gcStr);
            };
            grid.appendChild(btn);
        }

        // Preview live
        let previewGreg = CalendarConverter.toGregorian(y, m, 1);
        if (document.getElementById("previewEcDate")) document.getElementById("previewEcDate").innerText = `1/${m}/${y}` + T.ecSuffix;
        if (document.getElementById("previewGcDate")) document.getElementById("previewGcDate").innerText = `${previewGreg.year}-${String(previewGreg.month).padStart(2,'0')}-01`;

    } else {
        const m = parseInt(document.getElementById("gregMonthSelect").value, 10);
        const y = parseInt(document.getElementById("gregYearSelect").value, 10);

        const firstDayIndex = new Date(y, m - 1, 1).getDay(); // 0 is Sunday
        const daysInMonth = new Date(y, m, 0).getDate();

        // Empty padding for weekday alignment
        for (let i = 0; i < firstDayIndex; i++) {
            let empty = document.createElement("div");
            grid.appendChild(empty);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            let btn = document.createElement("button");
            btn.type = "button";
            btn.className = "btn btn-outline-primary btn-sm p-1";
            btn.innerText = d;
            btn.onclick = () => {
                let gcStr = `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                let eth = CalendarConverter.toEthiopic(y, m, d);
                let ecStr = `${eth.day}/${eth.month}/${eth.year}` + T.ecSuffix;
                applyDualCalendarSelection(ecStr, gcStr);
            };
            grid.appendChild(btn);
        }

        // Preview live
        let previewEth = CalendarConverter.toEthiopic(y, m, 1);
        document.getElementById("previewGcDate").innerText = `${y}-${String(m).padStart(2,'0')}-01`;
        document.getElementById("previewEcDate").innerText = `${previewEth.day}/${previewEth.month}/${previewEth.year}` + T.ecSuffix;
    }
}

function applyDualCalendarSelection(ecDateStr, gcDateStr) {
    if (activeEcInputId && document.getElementById(activeEcInputId)) {
        document.getElementById(activeEcInputId).value = ecDateStr;
    }
    if (activeGcInputId && document.getElementById(activeGcInputId)) {
        document.getElementById(activeGcInputId).value = gcDateStr;
    }

    // Call change event handlers if applicable
    if (activeEcInputId === 'partStatsDateFrom' || activeEcInputId === 'partStatsDateTo') {
        refreshStatsIfSelected();
    }

    closeDualCalendar();
}

// Gregorian Date Input handler (syncs directly to EC input)
function onGregorianDateInput(gcInputId, ecInputId) {
    const gcVal = document.getElementById(gcInputId).value;
    if (!gcVal) return;
    const parts = gcVal.split("-");
    if (parts.length === 3) {
        const gy = parseInt(parts[0], 10);
        const gm = parseInt(parts[1], 10);
        const gd = parseInt(parts[2], 10);
        const eth = CalendarConverter.toEthiopic(gy, gm, gd);
        const ecStr = `${eth.day}/${eth.month}/${eth.year}` + T.ecSuffix;
        if (document.getElementById(ecInputId)) {
            document.getElementById(ecInputId).value = ecStr;
        }
    }
}

// Gregorian to Ethiopian Conversion Helper for Today
function toEthiopianDateString(dateObj) {
    let eth = CalendarConverter.toEthiopic(dateObj);
    return `${eth.day}/${eth.month}/${eth.year}` + T.ecSuffix;
}

// Normalized Record Date helper (returns EC string, GC string, and JDN for sorting/filtering)
function getRecordNormalizedDate(r) {
    let rawDate = (r.attendance_date || r.date || "").toString().trim();
    let rawEth = (r.attendance_date_eth || r.ethiopian_date || "").toString().trim();
    let rawDateGC = (r.gregorian_date || "").toString().trim();

    // 1. If it's already YYYY-MM-DD (Gregorian)
    if (/^\d{4}-\d{2}-\d{2}/.test(rawDate)) {
        let parts = rawDate.split("-");
        let gy = parseInt(parts[0], 10);
        let gm = parseInt(parts[1], 10);
        let gd = parseInt(parts[2], 10);
        let eth = CalendarConverter.toEthiopic(gy, gm, gd);
        return {
            ecStr: rawEth || (`${eth.day}/${eth.month}/${eth.year}` + T.ecSuffix),
            gcStr: `${gy}-${String(gm).padStart(2,'0')}-${String(gd).padStart(2,'0')}`,
            jdn: CalendarConverter.gregorianToJDN(gy, gm, gd)
        };
    }

    // 2. If it's a date string e.g. 14/3/2019 or 14/3/2017
    let isExplicitEC = rawDate.includes("ዓ.ም") || rawDate.includes("E.C.") || rawEth !== "";
    let clean = (rawEth || rawDate).replace(" ዓ.ም", "").replace(" E.C.", "").trim();
    let parts = clean.split(/[\/\-\.]/);
    if (parts.length === 3) {
        let d = parseInt(parts[0], 10);
        let m = parseInt(parts[1], 10);
        let y = parseInt(parts[2], 10);

        // If year <= 2023 or explicit Ethiopian, treat as Ethiopian year
        if (isExplicitEC || y <= 2023) {
            let greg = CalendarConverter.toGregorian(y, m, d);
            return {
                ecStr: `${d}/${m}/${y}` + T.ecSuffix,
                gcStr: `${greg.year}-${String(greg.month).padStart(2,'0')}-${String(greg.day).padStart(2,'0')}`,
                jdn: CalendarConverter.ethiopicToJDN(y, m, d)
            };
        } else {
            // Gregorian year (e.g. 2024, 2025, 2026...)
            let eth = CalendarConverter.toEthiopic(y, m, d);
            return {
                ecStr: `${eth.day}/${eth.month}/${eth.year}` + T.ecSuffix,
                gcStr: `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}`,
                jdn: CalendarConverter.gregorianToJDN(y, m, d)
            };
        }
    }

    return { ecStr: rawEth || rawDate, gcStr: rawDateGC || rawDate, jdn: 0 };
}

// Convert input date string to JDN (handles YYYY-MM-DD, DD/MM/YYYY, E.C. & G.C.)
function parseInputToJDN(dateStr, isGC = false) {
    if (!dateStr) return 0;
    let s = dateStr.toString().trim();
    if (!s) return 0;

    let isExplicitEC = s.includes("ዓ.ም") || s.includes("E.C.");
    let clean = s.replace(" ዓ.ም", "").replace(" E.C.", "").trim();

    // 1. Format YYYY-MM-DD
    if (/^\d{4}-\d{1,2}-\d{1,2}$/.test(clean)) {
        let p = clean.split("-");
        let gy = parseInt(p[0], 10);
        let gm = parseInt(p[1], 10);
        let gd = parseInt(p[2], 10);
        if (isExplicitEC || (gy <= 2023 && !isGC)) {
            return CalendarConverter.ethiopicToJDN(gy, gm, gd);
        }
        return CalendarConverter.gregorianToJDN(gy, gm, gd);
    }

    // 2. Format DD/MM/YYYY or D/M/YYYY
    let p = clean.split(/[\/\-\.]/);
    if (p.length === 3) {
        let d = parseInt(p[0], 10);
        let m = parseInt(p[1], 10);
        let y = parseInt(p[2], 10);

        if (isExplicitEC || (!isGC && y <= 2023)) {
            return CalendarConverter.ethiopicToJDN(y, m, d);
        }
        return CalendarConverter.gregorianToJDN(y, m, d);
    }

    return 0;
}

// Check other class selection
function checkOtherClassSelection() {
    let progClassVal = document.getElementById("attProgClass").value;
    let subContainer = document.getElementById("subCourseContainer");
    if (subContainer) {
        subContainer.style.display = (progClassVal === "ሌላ") ? "block" : "none";
    }
}

function toggleProgClassSelect() {
    // Event hook
}

// Load Students from DB
async function loadStudentsData() {
    try {
        const res = await fetch(`${MEMBERS_API}?action=list&per_page=1000`);
        const json = await res.json();
        if (json.success && json.data) {
            allStudents = json.data.members || json.data || [];
        }
    } catch (e) {
        console.error("Failed to load students:", e);
    }
}

// Load Attendance Records from backend API
async function loadAttendanceRecords() {
    try {
        const res = await fetch(`${ATTENDANCE_API}?action=records&startDate=2000-01-01&endDate=2099-12-31`);
        const json = await res.json();
        if (json.success && json.data) {
            attendanceRecords = json.data.records || [];
        }
    } catch (e) {
        console.error("Failed to load attendance records:", e);
    }
}

// Load Approved Leaves from Leaves API
async function loadApprovedLeaves() {
    try {
        const res = await fetch(`${LEAVES_API}?action=list&status=APPROVED`);
        const json = await res.json();
        if (json.success && json.data) {
            approvedLeaves = json.data.requests || [];
        }
    } catch (e) {
        console.error("Failed to load approved leaves:", e);
    }
}

// Normalize program names so spelling/DB variations (e.g. ጽዋ vs ፅዋ) match reliably
function normalizeProgramName(name) {
    if (!name) return '';
    let n = String(name).trim().toLowerCase();
    // Normalize Amharic Tsewa spelling (ጽዋ <-> ፅዋ)
    n = n.replace(/ጽዋ/g, 'ፅዋ');
    // Map common program_types DB names / codes to attendance dropdown values
    if (n.includes('ትምህርት') || n === 'studies') return 'ትምህርት';
    if (n.includes('ፀሎት') || n.includes('ጸሎት') || n === 'prayer' || n.includes('ቅዳሜ')) return 'ፀሎት';
    if (n.includes('መዝሙር') || n.includes('መዘምራን') || n === 'hymns') return 'መዝሙር';
    if (n.includes('ልዩ') || n.includes('ጉባኤ') || n === 'conference') return 'ልዩ ጉባኤ';
    if (n.includes('ፅዋ') || n === 'tsewa') return 'ፅዋ';
    return n;
}

// Check if a member has an active approved leave on the given date (GC) and program type
function getMemberLeaveOnDate(memberId, dateGc, progType) {
    if (!dateGc || !approvedLeaves.length) return null;
    const normTargetProg = normalizeProgramName(progType);
    return approvedLeaves.find(l => {
        if (String(l.member_id) !== String(memberId) || l.status !== 'APPROVED') return false;
        if (l.start_date_gc && l.end_date_gc) {
            let inDate = (dateGc >= l.start_date_gc && dateGc <= l.end_date_gc);
            if (!inDate) return false;

            // If leave specifies programs, ensure current progType is covered (or 'ALL')
            if (l.programs && l.programs !== 'ALL' && progType) {
                let progs = l.programs.split(',').map(p => p.trim()).filter(Boolean);
                let hasAll = progs.some(p => p.toUpperCase() === 'ALL');
                let hasProg = progs.some(p => normalizeProgramName(p) === normTargetProg);
                if (!hasAll && !hasProg) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }) || null;
}

// Load attendance list category helper
function loadAttendanceListCategory(category) {
    if (category === 'all') {
        document.getElementById("attProgClass").value = "all";
    } else if (category === 'learning') {
        document.getElementById("attProgClass").value = "1ኛ ክፍል";
    } else if (category === 'completed') {
        document.getElementById("attProgClass").value = "ያጠናቀቁ";
    } else if (category === 'other') {
        document.getElementById("attProgClass").value = "ሌላ";
    }
    checkOtherClassSelection();
    loadAttendanceList();
}

// Calculate consecutive absents for a student
function getConsecutiveAbsentsCount(studentId, progType) {
    let sortedRecords = [...attendanceRecords].sort((a, b) => {
        let numA = getRecordNormalizedDate(a).jdn;
        let numB = getRecordNormalizedDate(b).jdn;
        return numA - numB;
    });

    let count = 0;
    for (let i = sortedRecords.length - 1; i >= 0; i--) {
        let rec = sortedRecords[i];
        let rType = rec.program_type || rec.type;
        if (progType && rType !== progType) continue;

        let presents = rec.presents || [];
        let leaves = rec.leaves || [];
        let absents = rec.absents || [];

        // Check if individual record
        if (rec.member_id && rec.member_id === studentId) {
            if (rec.status === 'Absent' || rec.status === 'A') count++;
            else if (rec.status === 'Present' || rec.status === 'Leave' || rec.status === 'P' || rec.status === 'L') break;
            continue;
        }

        // Check if bulk record with arrays
        if (Array.isArray(absents) && absents.includes(studentId)) {
            count++;
        } else if ((Array.isArray(presents) && presents.includes(studentId)) || 
                   (Array.isArray(leaves) && leaves.includes(studentId))) {
            break;
        }
    }
    return count;
}

// ==========================================================================
// LOAD ATTENDANCE MARKING LIST (GRADES 1-12, GRADUATE, OTHER, ALL)
// ==========================================================================
async function loadAttendanceList() {
    let d = document.getElementById("attDate").value.trim();
    if (!d) {
        showAlert(T.pickDateWarn, "warning");
        return;
    }

    let type = document.getElementById("attProgramType").value;
    let mainClass = document.getElementById("attProgClass").value.trim();
    let subCourse = document.getElementById("attSubCourseFilter")?.value.trim() || "";

    if (!mainClass) {
        showAlert(T.pickClassWarn, "warning");
        return;
    }

    const container = document.getElementById("attStudentList");
    container.innerHTML = `<div class="text-center py-4 text-muted"><div class="spinner-border text-secondary mb-2" role="status"></div><p class="small">${T.loadingStudents}</p></div>`;
    document.getElementById("attendanceSheet").style.display = "block";

    if (!approvedLeaves.length) {
        await loadApprovedLeaves();
    }

    // Filter active members
    let activeStudents = allStudents.filter(s => s.reason !== "በእረፍተ ስጋ" && s.status !== "Deceased");

    if (mainClass === "all" || mainClass === "ሁሉም") {
        // Keep all active members
    } else if (mainClass === "ያጠናቀቁ" || mainClass.toLowerCase().includes("graduat")) {
        activeStudents = activeStudents.filter(s => {
            let c = (s.current_class || s.cls || '').trim();
            return c.includes("ያጠናቀቁ") || c.includes("የተጠናቀቁ") || c.toLowerCase().includes("graduat") || c.includes("ጨረሱ");
        });
    } else if (mainClass === "ሌላ" || mainClass.toLowerCase().includes("other")) {
        activeStudents = activeStudents.filter(s => {
            let c = (s.current_class || s.cls || '').trim();
            let hasNumber = /\d+/.test(c);
            let graduated = c.includes("ያጠናቀቁ") || c.includes("የተጠናቀቁ") || c.toLowerCase().includes("graduat");
            let isGeneralOther = !hasNumber && !graduated && c !== "";
            if (!isGeneralOther) return false;
            if (subCourse && subCourse !== "") {
                return c.toLowerCase().includes(subCourse.toLowerCase());
            }
            return true;
        });
    } else {
        // Grade 1 through 12 match (e.g. "2ኛ ክፍል", "2ተኛ ክፍል", "Grade 2", "ሁለተኛ ክፍል", etc.)
        const amharicOrdinals = {
            'አንደኛ': 1, '1ኛ': 1, '1ተኛ': 1,
            'ሁለተኛ': 2, '2ኛ': 2, '2ተኛ': 2,
            'ሦስተኛ': 3, 'ሶስተኛ': 3, '3ኛ': 3, '3ተኛ': 3,
            'አራተኛ': 4, '4ኛ': 4, '4ተኛ': 4,
            'አምስተኛ': 5, '5ኛ': 5, '5ተኛ': 5,
            'ስድስተኛ': 6, '6ኛ': 6, '6ተኛ': 6,
            'ሰባተኛ': 7, 'ሰባትኛ': 7, '7ኛ': 7, '7ተኛ': 7,
            'ስምንተኛ': 8, '8ኛ': 8, '8ተኛ': 8,
            'ዘጠነኛ': 9, '9ኛ': 9, '9ተኛ': 9,
            'አስረኛ': 10, 'አሥረኛ': 10, '10ኛ': 10, '10ተኛ': 10,
            'አስራ አንደኛ': 11, 'አሥራ አንደኛ': 11, '11ኛ': 11, '11ተኛ': 11,
            'አስራ ሁለተኛ': 12, 'አሥራ ሁለተኛ': 12, '12ኛ': 12, '12ተኛ': 12
        };

        function extractGradeNumber(str) {
            if (!str) return null;
            let s = str.trim().toLowerCase();
            let numMatch = s.match(/\d+/);
            if (numMatch) return parseInt(numMatch[0], 10);
            for (let word in amharicOrdinals) {
                if (s.includes(word)) return amharicOrdinals[word];
            }
            return null;
        }

        let targetNum = extractGradeNumber(mainClass);

        activeStudents = activeStudents.filter(s => {
            let c = (s.current_class || s.cls || '').trim();
            // If student has graduated, don't include in Grade 1-12 unless specifically looking for it
            if (c.includes("ያጠናቀቁ") || c.includes("የተጠናቀቁ") || c.toLowerCase().includes("graduat")) {
                return false;
            }
            let sNum = extractGradeNumber(c);
            if (targetNum !== null && sNum !== null) {
                return targetNum === sNum;
            }
            return c.toLowerCase().includes(mainClass.toLowerCase()) || mainClass.toLowerCase().includes(c.toLowerCase());
        });
    }

    if (activeStudents.length === 0) {
        let selectedLabel = document.getElementById("attProgClass").options[document.getElementById("attProgClass").selectedIndex]?.text || mainClass;
        container.innerHTML = `
            <div class="card-wb p-4 text-center my-3 border rounded-3 bg-light">
                <div class="display-6 mb-2">🔍</div>
                <h5 class="fw-bold text-dark mb-2">
                    ${isEn ? `No students found registered under "${selectedLabel}"` : `በ"${selectedLabel}" ስር የተመዘገበ ተማሪ አልተገኘም`}
                </h5>
                <p class="text-muted small mb-3">
                    ${isEn ? 'There are currently no active students assigned to this class level in the system.' : 'በአሁኑ ሰዓት በዚህ የክፍል ደረጃ የተመዘገበ ንቁ ተማሪ አልተገኘም።'}
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="document.getElementById('attProgClass').value='all'; checkOtherClassSelection(); loadAttendanceList();">
                        🌟 ${isEn ? 'Show All Classes (View All Students)' : 'ሁሉንም ክፍሎች አሳይ (ሁሉንም ተማሪዎች)'}
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('attProgClass').value='6ኛ ክፍል'; checkOtherClassSelection(); loadAttendanceList();">
                        Grade 6
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('attProgClass').value='8ኛ ክፍል'; checkOtherClassSelection(); loadAttendanceList();">
                        Grade 8
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('attProgClass').value='10ኛ ክፍል'; checkOtherClassSelection(); loadAttendanceList();">
                        Grade 10
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('attProgClass').value='11ኛ ክፍል'; checkOtherClassSelection(); loadAttendanceList();">
                        Grade 11
                    </button>
                </div>
            </div>
        `;
        return;
    }

    // Separate normal vs consecutive 10+ absents
    let normalStudents = [];
    let longAbsentStudents = [];

    activeStudents.forEach(s => {
        let consecAbs = getConsecutiveAbsentsCount(s.id, type);
        if (consecAbs >= 10) {
            longAbsentStudents.push({ ...s, consecCount: consecAbs });
        } else {
            normalStudents.push({ ...s, consecCount: consecAbs });
        }
    });

    // Sort alphabetically
    normalStudents.sort((a, b) => (a.full_name || a.name || '').localeCompare(b.full_name || b.name || '', isEn ? 'en' : 'am'));
    longAbsentStudents.sort((a, b) => (a.full_name || a.name || '').localeCompare(b.full_name || b.name || '', isEn ? 'en' : 'am'));

    let finalOrdered = [...normalStudents, ...longAbsentStudents];

    let selectedDateGc = document.getElementById("attDateGC")?.value || "";
    if (!selectedDateGc && d) {
        let clean = d.replace(" ዓ.ም", "").replace(" E.C.", "").trim();
        let parts = clean.split(/[\/\-\.]/);
        if (parts.length === 3) {
            let ed = parseInt(parts[0], 10);
            let em = parseInt(parts[1], 10);
            let ey = parseInt(parts[2], 10);
            let greg = CalendarConverter.toGregorian(ey, em, ed);
            selectedDateGc = `${greg.year}-${String(greg.month).padStart(2,'0')}-${String(greg.day).padStart(2,'0')}`;
        }
    }
    tempAttList = finalOrdered.map(s => {
        let activeLeave = getMemberLeaveOnDate(s.id, selectedDateGc, type);
        return {
            id: s.id,
            name: s.full_name || s.name,
            christianName: s.christian_name || s.christianName || '',
            cls: s.current_class || s.cls || '',
            dept: s.department || s.currentServingDept || '',
            phone: s.phone || '',
            isLongAbsent: s.consecCount >= 10,
            consecCount: s.consecCount,
            activeLeave: activeLeave,
            status: activeLeave ? "L" : "P" // Auto select Leave if approved leave active
        };
    });

    renderTempAttendanceList();
}

function renderTempAttendanceList() {
    const container = document.getElementById("attStudentList");
    let html = '';
    let hasDividerShown = false;

    tempAttList.forEach(item => {
        if (item.isLongAbsent && !hasDividerShown) {
            hasDividerShown = true;
            html += `
                <div class="long-absent-divider">
                    ${T.longAbsentDivider}
                </div>
            `;
        }

        let badgeText = item.isLongAbsent 
            ? `<span class="badge bg-danger ms-2">${item.consecCount} ${T.consecBadge}</span>` 
            : '';

        let leaveBadge = item.activeLeave
            ? `<span class="badge bg-warning text-dark border ms-2" title="${item.activeLeave.reason || ''}">✈️ ${isEn ? 'On Approved Leave' : 'በፈቃድ ላይ'} (${item.activeLeave.leave_type})</span>`
            : '';

        html += `
            <div class="att-student-card ${item.isLongAbsent ? 'long-absent' : ''}" 
                 data-member-id="${item.id}" data-name="${(item.name || '').toLowerCase()}" data-phone="${(item.phone || '').toLowerCase()}">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <strong class="text-dark fs-6">👤 ${item.name}</strong>
                        ${badgeText} ${leaveBadge}
                        ${item.christianName ? `<span class="text-muted small">(${item.christianName})</span>` : ''}
                        <span class="badge bg-light text-dark border ms-1 fw-bold">ID: ${item.id}</span>
                        <div class="text-muted small">${item.cls || 'No Class'} ${item.dept ? '• ' + item.dept : ''} ${item.phone ? '• 📞 ' + item.phone : ''}</div>
                    </div>
                </div>
                <div class="att-radio-group">
                    <label class="att-radio-label text-success">
                        <input type="radio" name="rad_${item.id}" value="P" ${item.status === 'P' ? 'checked' : ''} onchange="updateTempAtt('${item.id}','P')">
                        ${T.radioPresent}
                    </label>
                    <label class="att-radio-label text-warning" style="color:#d97706 !important;">
                        <input type="radio" name="rad_${item.id}" value="L" ${item.status === 'L' ? 'checked' : ''} onchange="updateTempAtt('${item.id}','L')">
                        ${T.radioLeave}
                    </label>
                    <label class="att-radio-label text-danger">
                        <input type="radio" name="rad_${item.id}" value="A" ${item.status === 'A' ? 'checked' : ''} onchange="updateTempAtt('${item.id}','A')">
                        ${T.radioAbsent}
                    </label>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

function updateTempAtt(id, val) {
    let item = tempAttList.find(x => x.id === id);
    if (item) item.status = val;
}

// Instant filter on Member Name, ID, Phone or Class
function filterAttendanceListOnly() {
    let q = document.getElementById("attSearchBox").value.toLowerCase().trim();
    document.querySelectorAll("#attStudentList .att-student-card").forEach(card => {
        let txt = card.innerText.toLowerCase();
        let memberId = (card.getAttribute("data-member-id") || "").toLowerCase();
        let name = (card.getAttribute("data-name") || "").toLowerCase();
        let phone = (card.getAttribute("data-phone") || "").toLowerCase();
        card.style.display = (txt.includes(q) || memberId.includes(q) || name.includes(q) || phone.includes(q)) ? "" : "none";
    });
}

function resetMarking() {
    tempAttList = [];
    document.getElementById("attStudentList").innerHTML = "";
    document.getElementById("attendanceSheet").style.display = "none";
    document.getElementById("attProgClass").value = "all";
    checkOtherClassSelection();
}

// Save bulk attendance with dual dates
async function saveAttendanceSheet() {
    if (IS_VISITOR) {
        showAlert(isEn ? 'Visitors cannot mark or save attendance.' : 'ጎብኚዎች አቴንዳንስ መሙላት አይችሉም።', 'danger');
        return;
    }
    let d = document.getElementById("attDate").value.trim();
    let dGC = document.getElementById("attDateGC").value.trim();
    let type = document.getElementById("attProgramType").value;
    let mainClass = document.getElementById("attProgClass").value.trim();
    let subCourse = document.getElementById("attSubCourseFilter")?.value.trim() || "";

    let pClass = mainClass;
    if (mainClass === "ሌላ" && subCourse !== "") {
        pClass = `ሌላ - ${subCourse}`;
    }

    if (!d || tempAttList.length === 0) {
        showAlert(T.pickDateWarn, "warning");
        return;
    }

    let unassigned = tempAttList.filter(x => !x.status || x.status === "");
    if (unassigned.length > 0) {
        if (!confirm(T.unassignedConfirm)) {
            return;
        }
    }

    let pDate = dGC;
    if (!pDate && d) {
        let clean = d.replace(" ዓ.ም", "").replace(" E.C.", "").trim();
        let parts = clean.split(/[\/\-\.]/);
        if (parts.length === 3) {
            let ed = parseInt(parts[0], 10);
            let em = parseInt(parts[1], 10);
            let ey = parseInt(parts[2], 10);
            let greg = CalendarConverter.toGregorian(ey, em, ed);
            pDate = `${greg.year}-${String(greg.month).padStart(2,'0')}-${String(greg.day).padStart(2,'0')}`;
        }
    }

    let records = tempAttList.map(item => {
        return {
            member_id: item.id,
            date: pDate || d,
            ethiopian_date: d,
            gregorian_date: dGC || pDate,
            program_type: type,
            class_level: pClass,
            status: item.status === 'P' ? 'Present' : (item.status === 'L' ? 'Leave' : 'Absent'),
            notes: null
        };
    });

    try {
        const response = await fetch(`${ATTENDANCE_API}?action=bulk`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ records })
        });
        const res = await response.json();
        if (res.success) {
            showAlert(`${T.saveSuccess}(${records.length} ${isEn ? 'members' : 'አባላት'})`, 'success');
            resetMarking();
            await loadAttendanceRecords();
            calculateDashboardStats();
        } else {
            showAlert(res.message || T.saveError, "danger");
        }
    } catch (e) {
        console.error(e);
        showAlert(isEn ? "Cannot connect to server!" : "ሰርቨሩ ጋር መገናኘት አልተቻለም!", "danger");
    }
}

// Single Student Attendance Metrics Calculator
function calculateSingleStudentMetrics(studentId) {
    let sObj = allStudents.find(x => x.id === studentId);
    if (!sObj) {
        return { presentCount: 0, absentCount: 0, leaveCount: 0, rate: 0, status: T.statusInactive, level: T.levelLow, totalEvents: 0 };
    }

    let presentCount = 0;
    let leaveCount = 0;
    let absentCount = 0;
    let totalEvents = 0;

    let regJDN = parseInputToJDN(sObj.registration_date || sObj.regDate);
    let classChangeJDN = parseInputToJDN(sObj.class_change_date || sObj.classChangeDate);

    attendanceRecords.forEach(r => {
        if (r.member_id && r.member_id !== studentId) return;

        let norm = getRecordNormalizedDate(r);
        if (!norm.jdn) return;

        if (regJDN && norm.jdn < regJDN) return;
        if (classChangeJDN && norm.jdn < classChangeJDN) return;

        let rStatus = r.status;
        if (rStatus === 'Present' || rStatus === 'P') {
            presentCount++;
            totalEvents++;
        } else if (rStatus === 'Leave' || rStatus === 'L') {
            leaveCount++;
            totalEvents++;
        } else if (rStatus === 'Absent' || rStatus === 'A') {
            absentCount++;
            totalEvents++;
        }
    });

    let totalAttended = presentCount + leaveCount;
    let rate = totalEvents > 0 ? Math.round((totalAttended / totalEvents) * 100) : 0;
    let isInactive = sObj.reason && sObj.reason !== "የለም" && sObj.reason !== "";
    let status = isInactive ? T.statusInactive : T.statusActive;
    let level = totalEvents === 0 ? T.noData : (rate >= 75 ? T.levelHigh : (rate >= 50 ? T.levelMedium : T.levelLow));

    return { presentCount, absentCount, leaveCount, rate, status, totalEvents, level };
}

// Dashboard Chart Instances Store
let dashCharts = {
    statusPie: null,
    programBar: null,
    classBar: null,
    trendLine: null,
    genderBar: null
};

// Refresh Dashboard Data
async function refreshDashboardData() {
    await loadStudentsData();
    await loadAttendanceRecords();
    await loadApprovedLeaves();
    calculateDashboardStats();
    showAlert(isEn ? "Dashboard updated with latest records!" : "ዳሽቦርዱ በአዲሱ መረጃ ታድሷል!", "success");
}

// Export Program Summary to CSV
function exportDashboardSummaryCSV() {
    if (!guardVisitorDownload('Dashboard Summary Excel')) return;
    const table = document.getElementById("dashProgramSummaryTable");
    if (!table) return;

    let csv = "\ufeff";
    for (let row of table.rows) {
        let rData = [];
        for (let cell of row.cells) {
            let txt = (cell.innerText || cell.textContent || "").replace(/\r?\n|\r/g, " ").trim();
            rData.push(`"${txt.replace(/"/g, '""')}"`);
        }
        csv += rData.join(",") + "\n";
    }

    let blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `attendance_program_summary_${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
}

// Professional Attendance Analytics Calculator & Chart Renderer
function calculateDashboardStats() {
    let validStudents = allStudents.filter(s => s.reason !== "በእረፍተ ስጋ" && s.status !== "Deceased");
    let selectedProg = document.getElementById("dashProgramFilter") ? document.getElementById("dashProgramFilter").value : "all";

    // Filter attendance records by selected program if applicable
    let relevantRecords = attendanceRecords;
    if (selectedProg && selectedProg !== "all") {
        relevantRecords = attendanceRecords.filter(r => (r.program_type || '').includes(selectedProg));
    }

    // 1. KPI Counts
    let totalRecordsCount = relevantRecords.length;
    let presentCount = 0;
    let leaveCount = 0;
    let absentCount = 0;

    relevantRecords.forEach(r => {
        let st = r.status;
        if (st === 'Present' || st === 'P') presentCount++;
        else if (st === 'Leave' || st === 'L') leaveCount++;
        else if (st === 'Absent' || st === 'A') absentCount++;
    });

    let totalSessions = presentCount + leaveCount + absentCount;
    let overallRate = totalSessions > 0 ? Math.round(((presentCount + leaveCount) / totalSessions) * 100) : 0;
    let leaveRate = totalSessions > 0 ? Math.round((leaveCount / totalSessions) * 100) : 0;
    let absentRate = totalSessions > 0 ? Math.round((absentCount / totalSessions) * 100) : 0;

    // Update Top Attendance KPIs
    if (document.getElementById("dashTotalRecords")) {
        document.getElementById("dashTotalRecords").innerText = totalRecordsCount.toLocaleString();
    }
    if (document.getElementById("dashActiveStudentsSubtitle")) {
        document.getElementById("dashActiveStudentsSubtitle").innerText = `${validStudents.length} ${isEn ? 'Active Students' : 'ንቁ ተማሪዎች'}`;
    }
    if (document.getElementById("dashAvgRate")) {
        document.getElementById("dashAvgRate").innerText = `${overallRate}%`;
    }
    if (document.getElementById("dashPresentCountSub")) {
        document.getElementById("dashPresentCountSub").innerText = `${presentCount} ${isEn ? 'Present sessions' : 'የተገኙ ክፍለ-ጊዜያት'}`;
    }
    if (document.getElementById("dashLeaveSessions")) {
        document.getElementById("dashLeaveSessions").innerText = leaveCount.toLocaleString();
    }
    if (document.getElementById("dashLeaveRateSub")) {
        document.getElementById("dashLeaveRateSub").innerText = `${leaveRate}% ${isEn ? 'of all sessions' : 'ከጠቅላላው'}`;
    }
    if (document.getElementById("dashAbsentSessions")) {
        document.getElementById("dashAbsentSessions").innerText = absentCount.toLocaleString();
    }
    if (document.getElementById("dashAbsentRateSub")) {
        document.getElementById("dashAbsentRateSub").innerText = `${absentRate}% ${isEn ? 'absence rate' : 'የቀሪ መጠን'}`;
    }

    // 2. Student Participation Tiers (High / Medium / Low) & At Risk Count
    let h = 0, m = 0, l = 0, atRiskCount = 0;
    validStudents.forEach(s => {
        let metrics = calculateSingleStudentMetrics(s.id);
        let rate = metrics.rate || 0;
        if (metrics.totalEvents === 0) {
            // No sessions recorded yet
            h++; // Default clean slate
        } else if (rate >= 75) {
            h++;
        } else if (rate >= 50) {
            m++;
        } else {
            l++;
        }

        let consec = getConsecutiveAbsentsCount(s.id, selectedProg !== "all" ? selectedProg : null);
        if (consec >= 3) {
            atRiskCount++;
        }
    });

    if (document.getElementById("highRateCount")) document.getElementById("highRateCount").innerText = h;
    if (document.getElementById("mediumRateCount")) document.getElementById("mediumRateCount").innerText = m;
    if (document.getElementById("lowRateCount")) document.getElementById("lowRateCount").innerText = l;
    if (document.getElementById("dashAtRiskNotice")) {
        document.getElementById("dashAtRiskNotice").innerText = `${atRiskCount} ${isEn ? 'members currently have 3+ consecutive absences.' : 'ተማሪዎች ለ3 ወይም ከዚያ በላይ ተከታታይ ቀናት ቀርተዋል።'}`;
    }

    // 3. Program Breakdown Table & Data Prep
    const programsList = [
        { key: "ትምህርት", name: isEn ? "📖 Education / Doctrine" : "📖 ትምህርት" },
        { key: "ፀሎት", name: isEn ? "💖 Prayer" : "💖 ፀሎት" },
        { key: "ልዩ ጉባኤ", name: isEn ? "✨ Special Assembly" : "✨ ልዩ ጉባኤ" },
        { key: "ፅዋ", name: isEn ? "🥛 Tsiwa / Fellowship" : "🥛 ፅዋ" },
        { key: "መዝሙር", name: isEn ? "🎶 Hymn / Choir" : "🎶 መዝሙር" }
    ];

    let progSummaryHtml = "";
    let progChartLabels = [];
    let progChartRates = [];

    let sumProgTotal = 0, sumProgPres = 0, sumProgLeave = 0, sumProgAbs = 0;

    programsList.forEach(p => {
        let pRecs = attendanceRecords.filter(r => (r.program_type || '').includes(p.key));
        let pPres = pRecs.filter(r => r.status === 'Present' || r.status === 'P').length;
        let pLeave = pRecs.filter(r => r.status === 'Leave' || r.status === 'L').length;
        let pAbs = pRecs.filter(r => r.status === 'Absent' || r.status === 'A').length;
        let pTotal = pPres + pLeave + pAbs;
        let pRate = pTotal > 0 ? Math.round(((pPres + pLeave) / pTotal) * 100) : 0;

        sumProgTotal += pTotal;
        sumProgPres  += pPres;
        sumProgLeave += pLeave;
        sumProgAbs   += pAbs;

        progChartLabels.push(p.name);
        progChartRates.push(pRate);

        let badgeClass = pRate >= 75 ? "bg-success" : (pRate >= 50 ? "bg-warning text-dark" : (pTotal === 0 ? "bg-secondary" : "bg-danger"));
        let badgeLabel = pRate >= 75 ? (isEn ? "High" : "ከፍተኛ") : (pRate >= 50 ? (isEn ? "Medium" : "መካከለኛ") : (pTotal === 0 ? (isEn ? "No Data" : "መረጃ የለም") : (isEn ? "Low" : "ዝቅተኛ")));

        progSummaryHtml += `
            <tr>
                <td class="fw-bold text-dark">${p.name}</td>
                <td class="text-center fw-semibold">${pTotal}</td>
                <td class="text-center text-success fw-bold">${pPres}</td>
                <td class="text-center text-warning fw-bold" style="color:#d97706 !important;">${pLeave}</td>
                <td class="text-center text-danger fw-bold">${pAbs}</td>
                <td class="text-center">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px; max-width: 70px;">
                            <div class="progress-bar ${pRate >= 75 ? 'bg-success' : (pRate >= 50 ? 'bg-warning' : 'bg-danger')}" style="width:${pRate}%"></div>
                        </div>
                        <span class="fw-bold">${pRate}%</span>
                    </div>
                </td>
                <td class="text-center"><span class="badge ${badgeClass}">${badgeLabel}</span></td>
            </tr>
        `;
    });

    const sumProgRate = sumProgTotal > 0 ? Math.round(((sumProgPres + sumProgLeave) / sumProgTotal) * 100) : 0;
    const sumBadgeClass = sumProgRate >= 75 ? "bg-success" : (sumProgRate >= 50 ? "bg-warning text-dark" : (sumProgTotal === 0 ? "bg-secondary" : "bg-danger"));
    const sumBadgeLabel = sumProgRate >= 75 ? (isEn ? "High" : "ከፍተኛ") : (sumProgRate >= 50 ? (isEn ? "Medium" : "መካከለኛ") : (sumProgTotal === 0 ? (isEn ? "No Data" : "መረጃ የለም") : (isEn ? "Low" : "ዝቅተኛ")));

    progSummaryHtml += `
        <tr style="background:#f5eedc; font-weight:700; border-top:2px solid #8B4513;">
            <td>${isEn ? 'Total' : 'ጠቅላላ (Total)'}</td>
            <td class="text-center">${sumProgTotal}</td>
            <td class="text-center text-success">${sumProgPres}</td>
            <td class="text-center text-warning" style="color:#d97706 !important;">${sumProgLeave}</td>
            <td class="text-center text-danger">${sumProgAbs}</td>
            <td class="text-center">${sumProgRate}%</td>
            <td class="text-center"><span class="badge ${sumBadgeClass}">${sumBadgeLabel}</span></td>
        </tr>
    `;

    const tbody = document.getElementById("dashProgramSummaryTbody");
    if (tbody) tbody.innerHTML = progSummaryHtml;

    // 4. Class-wise Attendance Data Prep
    let classMap = {};
    validStudents.forEach(s => {
        let cls = (s.current_class || s.cls || 'Unassigned').trim();
        if (!classMap[cls]) {
            classMap[cls] = { total: 0, attended: 0 };
        }
    });

    relevantRecords.forEach(r => {
        let sObj = validStudents.find(x => x.id === r.member_id);
        let cls = sObj ? (sObj.current_class || sObj.cls || 'Unassigned').trim() : (r.class_level || 'Other');
        if (!classMap[cls]) classMap[cls] = { total: 0, attended: 0 };
        classMap[cls].total++;
        if (r.status === 'Present' || r.status === 'P' || r.status === 'Leave' || r.status === 'L') {
            classMap[cls].attended++;
        }
    });

    let classLabels = Object.keys(classMap).slice(0, 7);
    let classRates = classLabels.map(c => {
        let d = classMap[c];
        return d.total > 0 ? Math.round((d.attended / d.total) * 100) : 100;
    });

    // 5. Gender Participation Data Prep
    let maleRecords = relevantRecords.filter(r => {
        let sObj = validStudents.find(x => x.id === r.member_id);
        return sObj && (sObj.gender === 'Male' || sObj.gender === 'ወንድ');
    });
    let femaleRecords = relevantRecords.filter(r => {
        let sObj = validStudents.find(x => x.id === r.member_id);
        return sObj && (sObj.gender === 'Female' || sObj.gender === 'ሴት');
    });

    let maleAttended = maleRecords.filter(r => r.status === 'Present' || r.status === 'P' || r.status === 'Leave' || r.status === 'L').length;
    let femaleAttended = femaleRecords.filter(r => r.status === 'Present' || r.status === 'P' || r.status === 'Leave' || r.status === 'L').length;
    let maleRate = maleRecords.length > 0 ? Math.round((maleAttended / maleRecords.length) * 100) : 100;
    let femaleRate = femaleRecords.length > 0 ? Math.round((femaleAttended / femaleRecords.length) * 100) : 100;

    // 6. Timeline Trend Data Prep (Last 10 Marked Dates)
    let dateGroupMap = {};
    relevantRecords.forEach(r => {
        let dStr = r.attendance_date || r.date || 'Unknown';
        if (!dateGroupMap[dStr]) {
            dateGroupMap[dStr] = { present: 0, absent: 0, leave: 0, total: 0 };
        }
        dateGroupMap[dStr].total++;
        if (r.status === 'Present' || r.status === 'P') dateGroupMap[dStr].present++;
        else if (r.status === 'Leave' || r.status === 'L') dateGroupMap[dStr].leave++;
        else if (r.status === 'Absent' || r.status === 'A') dateGroupMap[dStr].absent++;
    });

    let sortedDates = Object.keys(dateGroupMap).sort().slice(-10);
    let trendLabels = sortedDates.length > 0 ? sortedDates : [new Date().toISOString().slice(0, 10)];
    let trendPresentData = trendLabels.map(d => dateGroupMap[d] ? dateGroupMap[d].present : 0);
    let trendAbsentData = trendLabels.map(d => dateGroupMap[d] ? dateGroupMap[d].absent : 0);

    // 7. Render Charts via Chart.js
    if (typeof Chart === 'undefined') return;

    // Destroy prior chart instances to prevent canvas reuse errors
    if (dashCharts.statusPie) dashCharts.statusPie.destroy();
    if (dashCharts.programBar) dashCharts.programBar.destroy();
    if (dashCharts.classBar) dashCharts.classBar.destroy();
    if (dashCharts.trendLine) dashCharts.trendLine.destroy();
    if (dashCharts.genderBar) dashCharts.genderBar.destroy();

    // Chart 1: Donut Status Distribution
    const ctxPie = document.getElementById("chartStatusPie");
    if (ctxPie) {
        let pieData = totalSessions > 0 ? [presentCount, leaveCount, absentCount] : [1, 0, 0];
        let pieLabels = isEn 
            ? ['Present (🟢)', 'Leave (🟡)', 'Absent (🔴)'] 
            : ['የተገኙ (Present)', 'ፈቃድ (Leave)', 'ቀሪ (Absent)'];

        dashCharts.statusPie = new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieData,
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                let val = ctx.raw || 0;
                                let pct = totalSessions > 0 ? Math.round((val / totalSessions) * 100) : 0;
                                return ` ${ctx.label}: ${val} (${pct}%)`;
                            }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }

    // Chart 2: Program Attendance Bar Chart
    const ctxProg = document.getElementById("chartProgramBar");
    if (ctxProg) {
        dashCharts.programBar = new Chart(ctxProg, {
            type: 'bar',
            data: {
                labels: progChartLabels,
                datasets: [{
                    label: isEn ? 'Attendance Rate (%)' : 'የተሳትፎ መጠን (%)',
                    data: progChartRates,
                    backgroundColor: '#3b82f6',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { min: 0, max: 100, ticks: { callback: v => v + '%' } },
                    x: { ticks: { font: { size: 10 } } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // Chart 3: Class Attendance Horizontal Bar Chart
    const ctxClass = document.getElementById("chartClassBar");
    if (ctxClass) {
        dashCharts.classBar = new Chart(ctxClass, {
            type: 'bar',
            data: {
                labels: classLabels.length > 0 ? classLabels : ['No Classes'],
                datasets: [{
                    label: isEn ? 'Rate (%)' : 'ተሳትፎ (%)',
                    data: classRates.length > 0 ? classRates : [100],
                    backgroundColor: '#8b5cf6',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { min: 0, max: 100, ticks: { callback: v => v + '%' } },
                    y: { ticks: { font: { size: 10 } } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // Chart 4: Historical Session Attendance Trend
    const ctxTrend = document.getElementById("chartTrendLine");
    if (ctxTrend) {
        dashCharts.trendLine = new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: isEn ? 'Present (P)' : 'የተገኙ',
                        data: trendPresentData,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 4
                    },
                    {
                        label: isEn ? 'Absent (A)' : 'ቀሪ',
                        data: trendAbsentData,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.05)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { font: { size: 10 } } }
                },
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                }
            }
        });
    }

    // Chart 5: Gender Participation Bar Chart
    const ctxGender = document.getElementById("chartGenderBar");
    if (ctxGender) {
        dashCharts.genderBar = new Chart(ctxGender, {
            type: 'bar',
            data: {
                labels: [isEn ? 'Male (ወንድ)' : 'ወንድሞች', isEn ? 'Female (ሴት)' : 'እህቶች'],
                datasets: [{
                    label: isEn ? 'Attendance Rate (%)' : 'የተሳትፎ መጠን (%)',
                    data: [maleRate, femaleRate],
                    backgroundColor: ['#0284c7', '#ec4899'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { min: 0, max: 100, ticks: { callback: v => v + '%' } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
}

// Single member participation stats
function loadPartStatsCategory(cat) {
    currentPartStatsCategory = cat;
    buildPartStatsNamesList();
    let listContainer = document.getElementById("partStatsNamesListContainer");
    if (listContainer) listContainer.style.display = "block";
}

function filterPartStatsSearch() {
    buildPartStatsNamesList();
}

function buildPartStatsNamesList() {
    let searchBox = document.getElementById("partStatsSearch");
    let q = searchBox ? searchBox.value.toLowerCase().trim() : "";

    let valid = allStudents.filter(s => s.reason !== "በእረፍተ ስጋ" && s.status !== "Deceased");
    let filtered = [];

    if (currentPartStatsCategory === "all") {
        filtered = valid;
    } else if (currentPartStatsCategory === "learning") {
        filtered = valid.filter(s => {
            let c = (s.current_class || s.cls || "").toString().trim();
            let isGrad = c.includes("ያጠናቀቁ") || c.includes("ጨረሱ") || c.toLowerCase().includes("graduat");
            let numMatch = c.match(/\d+/);
            let isG1to12 = numMatch ? (parseInt(numMatch[0], 10) >= 1 && parseInt(numMatch[0], 10) <= 12) : false;
            return !isGrad && (isG1to12 || c === "");
        });
    } else if (currentPartStatsCategory === "graduated") {
        filtered = valid.filter(s => {
            let c = (s.current_class || s.cls || "").toString().trim();
            return c.includes("ያጠናቀቁ") || c.includes("ጨረሱ") || c.toLowerCase().includes("graduat");
        });
    } else if (currentPartStatsCategory === "other") {
        filtered = valid.filter(s => {
            let c = (s.current_class || s.cls || "").toString().trim();
            let isGrad = c.includes("ያጠናቀቁ") || c.includes("ጨረሱ") || c.toLowerCase().includes("graduat");
            let numMatch = c.match(/\d+/);
            let isG1to12 = numMatch ? (parseInt(numMatch[0], 10) >= 1 && parseInt(numMatch[0], 10) <= 12) : false;
            return !isGrad && !isG1to12 && c !== "";
        });
    } else {
        filtered = valid;
    }

    if (q) {
        filtered = filtered.filter(s => {
            let name = (s.full_name || s.name || "").toLowerCase();
            let christianName = (s.christian_name || s.christianName || "").toLowerCase();
            let id = (s.id || "").toLowerCase();
            let phone = (s.phone || "").toString().toLowerCase();
            let cls = (s.current_class || s.cls || "").toLowerCase();
            return name.includes(q) || christianName.includes(q) || id.includes(q) || phone.includes(q) || cls.includes(q);
        });
    }

    let listContainer = document.getElementById("partStatsNamesListContainer");
    if (!listContainer) return;

    if (filtered.length === 0) {
        listContainer.innerHTML = `<div class="p-2 text-danger small">⚠️ ${isEn ? 'No members found!' : 'ምንም አባላት አልተገኙም!'}</div>`;
        listContainer.style.display = "block";
        return;
    }

    filtered.sort((a, b) => (a.full_name || a.name || "").localeCompare(b.full_name || b.name || "", isEn ? "en" : "am"));

    let html = "";
    filtered.forEach(s => {
        html += `
            <div onclick="showIndividualStudentStats('${s.id}')" 
                 class="p-2 border-bottom bg-white rounded-2 mb-1 d-flex justify-content-between align-items-center" style="cursor:pointer;">
                <div>
                    <strong>👤 ${s.full_name || s.name}</strong> 
                    <span class="badge bg-light text-dark border ms-1">ID: ${s.id}</span>
                    <span class="text-muted small ms-2">(${s.current_class || s.cls || (isEn ? "No Class" : "ክፍል የለውም")} | ${s.phone || ''})</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary py-0" style="font-size:11px;">Select</button>
            </div>
        `;
    });
    listContainer.innerHTML = html;
    listContainer.style.display = "block";
}

function refreshStatsIfSelected() {
    partStatsFromDate = document.getElementById("partStatsDateFrom")?.value || "";
    partStatsToDate = document.getElementById("partStatsDateTo")?.value || "";

    if (currentlySelectedPartStudentId) {
        showIndividualStudentStats(currentlySelectedPartStudentId);
    }
}

function clearPartStatsDateFilter() {
    partStatsFromDate = "";
    partStatsToDate = "";
    if (document.getElementById("partStatsDateFrom")) document.getElementById("partStatsDateFrom").value = "";
    if (document.getElementById("partStatsDateFromGC")) document.getElementById("partStatsDateFromGC").value = "";
    if (document.getElementById("partStatsDateTo")) document.getElementById("partStatsDateTo").value = "";
    if (document.getElementById("partStatsDateToGC")) document.getElementById("partStatsDateToGC").value = "";

    if (currentlySelectedPartStudentId) {
        showIndividualStudentStats(currentlySelectedPartStudentId);
    }
}

// Refresh student attendance history data directly from server
async function refreshStudentHistoryData() {
    showAlert(isEn ? "Refreshing attendance records..." : "የአቴንዳንስ መረጃዎችን በማደስ ላይ...", "info");
    await loadAttendanceRecords();
    calculateDashboardStats();
    if (currentlySelectedPartStudentId) {
        showIndividualStudentStats(currentlySelectedPartStudentId);
    }
    showAlert(isEn ? "✅ Attendance data refreshed successfully!" : "✅ የአቴንዳንስ መረጃው በተሳካ ሁኔታ ታድሷል!", "success");
}

function showIndividualStudentStats(studentId) {
    currentlySelectedPartStudentId = studentId;
    let s = allStudents.find(x => x.id === studentId);
    if (!s) return;
    if (IS_VISITOR) {
        logVisitorActivity('VISITOR_VIEW_PROFILE', `Visitor viewed attendance profile: ${s.full_name || s.name} (${s.id})`, s.id);
    }

    let listContainer = document.getElementById("partStatsNamesListContainer");
    if (listContainer) listContainer.style.display = "none";

    let titleText = document.getElementById("selectedPartStudentTitle");
    let actionsBox = document.getElementById("partTableActionButtons");

    if (titleText) titleText.innerText = `📊 ${isEn ? 'Summary: ' : 'ማጠቃለያ፦ '}${s.full_name || s.name} [ID: ${s.id}] (${s.current_class || s.cls || (isEn ? "No Class" : "የለውም")})`;
    if (actionsBox) actionsBox.style.display = "flex";

    let studentRegDate = s.registration_date || s.regDate || "";

    const progConfigs = [
        { key: "ፀሎት", name: isEn ? "💖 Prayer" : "💖 ፀሎት" },
        { key: "ትምህርት", name: isEn ? "📖 Education" : "📖 ትምህርት" },
        { key: "ፅዋ", name: isEn ? "🥛 Tsiwa / Fellowship" : "🥛 ፅዋ" },
        { key: "ልዩ ጉባኤ", name: isEn ? "✨ Special Assembly" : "✨ ልዩ ጉባኤ" },
        { key: "መዝሙር", name: isEn ? "🎶 Hymn / Choir" : "🎶 መዝሙር" }
    ];

    partStatsFromDate = document.getElementById("partStatsDateFrom")?.value?.trim() || "";
    partStatsToDate = document.getElementById("partStatsDateTo")?.value?.trim() || "";
    let fromGCVal = document.getElementById("partStatsDateFromGC")?.value?.trim() || "";
    let toGCVal = document.getElementById("partStatsDateToGC")?.value?.trim() || "";

    let fromJDN = parseInputToJDN(partStatsFromDate || fromGCVal, !partStatsFromDate);
    let toJDN = parseInputToJDN(partStatsToDate || toGCVal, !partStatsToDate);

    let progsData = [];
    let overallTotal = 0;
    let overallPresent = 0;
    let overallLeave = 0;

    progConfigs.forEach(prog => {
        let total = 0;
        let present = 0;
        let leave = 0;

        attendanceRecords.forEach(r => {
            if (r.member_id && r.member_id !== studentId) return;

            let rType = (r.program_type || r.type || "").toString().trim();
            let matches = false;
            if (rType === prog.key) {
                matches = true;
            } else if (prog.key === "ትምህርት" && (rType === "" || rType === "Sunday Service" || rType.toLowerCase().includes("educat"))) {
                matches = true;
            } else if (prog.key === "ፀሎት" && rType.toLowerCase().includes("pray")) {
                matches = true;
            } else if (prog.key === "ፅዋ" && rType.toLowerCase().includes("tsiwa")) {
                matches = true;
            } else if (prog.key === "ልዩ ጉባኤ" && (rType.toLowerCase().includes("special") || rType.toLowerCase().includes("assembly"))) {
                matches = true;
            } else if (prog.key === "መዝሙር" && (rType.toLowerCase().includes("hymn") || rType.toLowerCase().includes("choir"))) {
                matches = true;
            }
            if (!matches) return;

            let norm = getRecordNormalizedDate(r);
            if (!norm.jdn) return;

            if (fromJDN && norm.jdn < fromJDN) return;
            if (toJDN && norm.jdn > toJDN) return;

            total++;
            let rStatus = (r.status || "").toString().trim();
            if (rStatus === 'Present' || rStatus === 'P') {
                present++;
            } else if (rStatus === 'Leave' || rStatus === 'L' || rStatus === 'Excused') {
                leave++;
            }
        });

        let absent = total > (present + leave) ? total - (present + leave) : 0;
        let progRate = total > 0 ? Math.round(((present + leave) / total) * 100) : 0;
        let progLevel = progRate >= 75 ? T.levelHigh : (progRate >= 50 ? T.levelMedium : T.levelLow);

        overallTotal += total;
        overallPresent += present;
        overallLeave += leave;

        progsData.push({
            name: prog.name,
            total,
            present,
            absent,
            leave,
            rate: progRate,
            level: progLevel
        });
    });

    let overallAbsent = overallTotal > (overallPresent + overallLeave) ? overallTotal - (overallPresent + overallLeave) : 0;
    let overallRate = overallTotal > 0 ? Math.round(((overallPresent + overallLeave) / overallTotal) * 100) : 0;
    let overallLevel = overallRate >= 75 ? T.levelHigh : (overallRate >= 50 ? T.levelMedium : T.levelLow);
    let isInactive = s.reason && s.reason !== "የለም" && s.reason !== "";
    let statusText = isInactive ? T.statusInactive : T.statusActive;

    let dualDateRangeText = "";
    if (partStatsFromDate || partStatsToDate) {
        dualDateRangeText = `🇪🇹 ${partStatsFromDate || (isEn ? 'Start' : 'መጀመሪያ')} - ${partStatsToDate || (isEn ? 'Today' : 'ዛሬ')}`;
        if (fromGCVal || toGCVal) {
            dualDateRangeText += ` | 🌐 (${fromGCVal || 'Start'} to ${toGCVal || 'Today'})`;
        }
    }

    let infoHeaderHtml = `
        <div class="p-3 bg-light rounded-3 border mb-3 small" style="line-height:1.7;">
            <div>🟢 <b>${T.statusHeader}</b> <span class="fw-bold text-primary">${statusText}</span> ${isInactive ? '<span class="text-danger fw-bold">(' + s.reason + ')</span>' : ''}</div>
            ${studentRegDate ? `<div>📅 <b>${T.regDateHeader}</b> <span>${studentRegDate}</span></div>` : ''}
            ${dualDateRangeText ? `<div>📅 <b>${T.reportPeriodHeader}</b> <span class="fw-bold text-warning">${dualDateRangeText}</span></div>` : ''}
            <div>📈 <b>${T.overallRateHeader}</b> <span class="fw-bold text-success">${overallRate}% (${overallLevel})</span></div>
        </div>
    `;

    let tableHtml = `
        <table id="individualStatsTable" class="wb-table">
            <thead>
                <tr>
                    <th>${T.colProgType}</th>
                    <th style="text-align:center;">${T.colTotalDays}</th>
                    <th style="text-align:center;">${T.colPresent}</th>
                    <th style="text-align:center;">${T.colAbsent}</th>
                    <th style="text-align:center;">${T.colLeave}</th>
                    <th style="text-align:center;">${T.colRate}</th>
                    <th style="text-align:center;">${T.colLevel}</th>
                </tr>
            </thead>
            <tbody>
    `;

    progsData.forEach(p => {
        tableHtml += `
            <tr>
                <td class="fw-bold">${p.name}</td>
                <td style="text-align:center;">${p.total}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-success fw-bold">${p.present}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-danger fw-bold">${p.absent}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-warning fw-bold">${p.leave}${T.daysSuffix}</td>
                <td style="text-align:center;" class="fw-bold">${p.rate}%</td>
                <td style="text-align:center;">${p.level}</td>
            </tr>
        `;
    });

    tableHtml += `</tbody>
        <tfoot>
            <tr style="background:#f5eedc; font-weight:700; border-top:2px solid #8B4513;">
                <td>${isEn ? 'Total' : 'ጠቅላላ (Total)'}</td>
                <td style="text-align:center;">${overallTotal}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-success">${overallPresent}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-danger">${overallAbsent}${T.daysSuffix}</td>
                <td style="text-align:center;" class="text-warning">${overallLeave}${T.daysSuffix}</td>
                <td style="text-align:center;">${overallRate}%</td>
                <td style="text-align:center;">${overallLevel}</td>
            </tr>
        </tfoot>
    </table>`;

    let rangeEmptyNotice = (overallTotal === 0 && (fromJDN || toJDN)) ? `
        <div class="alert alert-warning py-2 px-3 small d-flex justify-content-between align-items-center mb-3">
            <span><i class="bi bi-info-circle-fill me-1"></i> ${isEn ? 'No attendance records found in this specific date range. Click <b>Clear Dates</b> to view all records.' : 'በተመረጡት ቀናት ውስጥ ምንም የአቴንዳንስ መረጃ አልተገኘም። ሙሉውን ታሪክ ለማየት «ቀናትን አጽዳ» የሚለውን ይጫኑ።'}</span>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearPartStatsDateFilter()">❌ ${isEn ? 'Clear Dates' : 'ቀናትን አጽዳ'}</button>
        </div>
    ` : '';

    const backButton = `<button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="document.getElementById('partStatsNamesListContainer').style.display='block';">${T.backToListBtn}</button>`;

    document.getElementById("partStatsTableContainer").innerHTML = backButton + infoHeaderHtml + rangeEmptyNotice + tableHtml;
}

// Print / PDF Modal for Individual Stats with Dual Calendar Header
function printIndividualStatsTable() {
    let s = allStudents.find(x => x.id === currentlySelectedPartStudentId);
    if (!s) return;

    let fromGCVal = document.getElementById("partStatsDateFromGC")?.value || "";
    let toGCVal = document.getElementById("partStatsDateToGC")?.value || "";

    let dateTextHeader = T.allHistoryHeader;
    if (partStatsFromDate || partStatsToDate) {
        dateTextHeader = `🇪🇹 ${isEn ? 'From ' : 'ከ '}${partStatsFromDate || (isEn ? 'Start' : 'መጀመሪያ')} ${isEn ? 'to ' : 'እስከ '}${partStatsToDate || (isEn ? 'Today' : 'ዛሬ')}`;
        if (fromGCVal || toGCVal) {
            dateTextHeader += ` | 🌐 (${fromGCVal || 'Start'} - ${toGCVal || 'Today'})`;
        }
    } else if (s.registration_date || s.regDate) {
        dateTextHeader = `${T.sinceRegHeader} (${s.registration_date || s.regDate})`;
    }

    let tableCont = document.getElementById("individualStatsTable");
    if (!tableCont) return;

    let now = new Date();
    let todayEth = toEthiopianDateString(now);
    let todayGreg = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;

    let memberDossierCard = `
        <div style="border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; margin-bottom:14px; background:#f8fafc; display:flex; align-items:center; gap:14px;">
            <div style="width:48px; height:48px; border-radius:50%; background:#f1f5f9; border:2px solid #8B4513; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:16px; color:#5D4037;">
                ${(s.full_name || s.name || 'አ').slice(0, 2)}
            </div>
            <div>
                <div style="font-size:14px; font-weight:bold; color:#0f172a;">${s.full_name || s.name} ${s.christian_name || s.christianName ? `<span style="color:#64748b; font-size:12px;">(${s.christian_name || s.christianName})</span>` : ''}</div>
                <div style="font-size:11.5px; color:#475569; margin-top:2px;">
                    <b>መለያ ቁጥር (ID):</b> ${s.id} &nbsp;|&nbsp; <b>ክፍል:</b> ${s.current_class || s.cls || (isEn ? "No Class" : "የለውም")} &nbsp;|&nbsp; <b>የሚያገለግሉበት:</b> ${s.department || s.currentServingDept || '-'}
                </div>
            </div>
        </div>
    `;

    let docHtml = buildOfficialPrintDocument({
        title: isEn ? "Official Member Attendance & Participation Dossier" : "የአባል የግል የአቴንዳንስና የተሳትፎ ማኅደር",
        docId: s.id,
        statusText: (s.reason && s.reason !== "የለም") ? "Inactive / የራቀ" : "Active / የጸና",
        subtitleMeta: `<b>የሪፖርት ጊዜ፦</b> <span style="color:#c2410c;">${dateTextHeader}</span> &nbsp;|&nbsp; <b>ስልክ፦</b> ${s.phone || '-'}`,
        body: memberDossierCard + tableCont.outerHTML
    });

    triggerPrint(docHtml);
}

function closePartStatsModal() {
    document.getElementById("partStatsFullScreenModal").style.display = "none";
}

function downloadIndividualStatsExcel() {
    if (!guardVisitorDownload('Individual Attendance Stats Excel')) return;
    let s = allStudents.find(x => x.id === currentlySelectedPartStudentId);
    let table = document.getElementById("individualStatsTable");
    if (!table || !s) return;

    let csv = "\ufeff" + `${isEn ? 'Student Name' : 'የተማሪ ስም'}: ${s.full_name || s.name},ID: ${s.id},${isEn ? 'Class' : 'ክፍል'}: ${s.current_class || s.cls || (isEn ? "No Class" : "የለውም")}\n\n`;
    for (let row of table.rows) {
        let rData = [];
        for (let cell of row.cells) {
            let txt = (cell.innerText || cell.textContent || "").replace(/\r?\n|\r/g, " ").trim();
            rData.push(`"${txt.replace(/"/g, '""')}"`);
        }
        csv += rData.join(",") + "\n";
    }

    let blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `${s.full_name || s.name}_Participation_Stats.csv`;
    link.click();
}

// ========================================================
// Engagement Level Report (የተሳትፎ ደረጃ ሪፖርት)
// ========================================================
let engagementCurrentCategory = 'all'; // 'all', 'learning', 'graduated', 'other'
let engagementCurrentGrade = 'all';    // 'all', '1'..'12', 'none'
let engagementCurrentLevel = 'all';    // 'all', 'high', 'medium', 'low'
let engagementSearchQuery = '';

function openEngagementLevelReportMenu(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;

    let html = `
        <div style="font-family: inherit;">
            <!-- Category Filter Buttons -->
            <div class="mb-3">
                <label class="form-label small fw-bold text-dark mb-1">
                    ${isEn ? '1. Filter by Student Category:' : '1. የተማሪዎች ምድብ መምረጫ፦'}
                </label>
                <div class="category-btn-group mb-2">
                    <button type="button" class="cat-btn active-cat" id="engCat_all" onclick="setEngagementCategory('all')">
                        🌟 ${isEn ? 'All Classes' : 'ሁሉም ክፍሎች'}
                    </button>
                    <button type="button" class="cat-btn" id="engCat_learning" onclick="setEngagementCategory('learning')">
                        📖 ${isEn ? 'Grades 1 - 12' : 'ከ1ኛ - 12ኛ ክፍል'}
                    </button>
                    <button type="button" class="cat-btn" id="engCat_graduated" onclick="setEngagementCategory('graduated')">
                        🎓 ${isEn ? 'Graduated' : 'ያጠናቀቁ'}
                    </button>
                    <button type="button" class="cat-btn" id="engCat_other" onclick="setEngagementCategory('other')">
                        ✨ ${isEn ? 'Other Categories' : 'ሌላ ልዩ ክፍሎች'}
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-1 align-items-center mt-2" id="engGradePills">
                    <span class="small fw-bold text-muted me-1">${isEn ? 'Class:' : 'ክፍል፦'}</span>
                    <button type="button" class="btn btn-xs btn-dark fw-bold py-0 px-2" id="engGrade_all" onclick="setEngagementGrade('all')">${isEn ? 'All' : 'ሁሉም'}</button>
                    ${[1,2,3,4,5,6,7,8,9,10,11,12].map(g => `<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="engGrade_${g}" onclick="setEngagementGrade('${g}')">${isEn ? 'Grade ' + g : g + 'ኛ ክፍል'}</button>`).join('')}
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="engGrade_none" onclick="setEngagementGrade('none')">${isEn ? 'No Class' : 'ክፍል የሌላቸው'}</button>
                </div>
            </div>

            <!-- Performance Level (High, Medium, Low) & Search Bar -->
            <div class="row g-2 align-items-center mb-3 p-3 bg-light rounded-3 border">
                <div class="col-lg-7 col-md-12">
                    <label class="form-label small fw-bold text-dark mb-1 d-block">
                        ${isEn ? '2. Filter by Attendance Level (High, Medium, Low):' : '2. በተሳትፎ ደረጃ አጣራ (ከፍተኛ፣ መካከለኛ፣ ዝቅተኛ)፦'}
                    </label>
                    <div class="d-flex flex-wrap gap-2" id="engLevelButtons">
                        <button type="button" class="level-filter-btn active-all" id="engLevel_all" onclick="setEngagementLevel('all')">
                            🌟 ${isEn ? 'All Levels' : 'ሁሉም ደረጃዎች'} (<span id="engCount_all">0</span>)
                        </button>
                        <button type="button" class="level-filter-btn" id="engLevel_high" onclick="setEngagementLevel('high')">
                            🥇 ${isEn ? 'High (≥75%)' : 'ከፍተኛ (≥75%)'} (<span id="engCount_high">0</span>)
                        </button>
                        <button type="button" class="level-filter-btn" id="engLevel_medium" onclick="setEngagementLevel('medium')">
                            🥈 ${isEn ? 'Medium (50-74%)' : 'መካከለኛ (50-74%)'} (<span id="engCount_medium">0</span>)
                        </button>
                        <button type="button" class="level-filter-btn" id="engLevel_low" onclick="setEngagementLevel('low')">
                            🥉 ${isEn ? 'Low (<50%)' : 'ዝቅተኛ (<50%)'} (<span id="engCount_low">0</span>)
                        </button>
                    </div>
                </div>

                <div class="col-lg-5 col-md-12">
                    <label class="form-label small fw-bold text-dark mb-1">
                        ${isEn ? 'Search Member (Name, ID, Phone, Class):' : 'ተማሪ በስም፣ መለያ ቁጥር፣ ስልክ ወይም ክፍል ፈልግ፦'}
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="engSearchInput" class="form-control" 
                               placeholder="${isEn ? 'Type name, ID, phone, class...' : 'ስም፣ መለያ ቁጥር (ID)፣ ስልክ...'}" 
                               onkeyup="onEngagementSearchChange(this.value)">
                    </div>
                </div>
            </div>

            <!-- Toolbar Header: Title, Count & Action Buttons (Refresh, Print, Excel) -->
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <div class="fw-bold text-dark" id="engagementReportTitleText" style="font-size:14px;"></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshEngagementData()" title="${isEn ? 'Refresh' : 'አድስ'}">
                        <i class="bi bi-arrow-repeat"></i> ${isEn ? 'Refresh' : 'አድስ'}
                    </button>
                    ${(!IS_VISITOR || VISITOR_CAN_DOWNLOAD) ? `
                    <button type="button" class="btn btn-sm btn-primary" onclick="printEngagementReportDirect()">
                        <i class="bi bi-printer"></i> ${isEn ? 'Print' : 'አትም'}
                    </button>
                    <button type="button" class="btn btn-sm btn-success" onclick="downloadEngagementExcelDirect()">
                        <i class="bi bi-file-earmark-excel"></i> ${isEn ? 'Excel' : 'ኤክሴል'}
                    </button>` : ''}
                </div>
            </div>

            <!-- Member List Table Container (Shown immediately) -->
            <div id="engagementReportTableContainer" class="table-responsive"></div>
        </div>
    `;

    container.innerHTML = html;
    renderEngagementList();
}

function setEngagementCategory(cat) {
    engagementCurrentCategory = cat;
    if (cat === 'graduated' || cat === 'other') {
        engagementCurrentGrade = 'all';
        document.querySelectorAll('#engGradePills button').forEach(b => {
            b.className = b.id === 'engGrade_all' ? 'btn btn-xs btn-dark fw-bold py-0 px-2' : 'btn btn-xs btn-outline-secondary py-0 px-2';
        });
    }
    ['all', 'learning', 'graduated', 'other'].forEach(c => {
        let btn = document.getElementById(`engCat_${c}`);
        if (btn) {
            if (c === cat) btn.classList.add('active-cat');
            else btn.classList.remove('active-cat');
        }
    });
    renderEngagementList();
}

function setEngagementGrade(grade) {
    engagementCurrentGrade = grade;
    if (grade !== 'all' && grade !== 'none' && engagementCurrentCategory !== 'learning') {
        engagementCurrentCategory = 'learning';
        ['all', 'learning', 'graduated', 'other'].forEach(c => {
            let btn = document.getElementById(`engCat_${c}`);
            if (btn) {
                if (c === 'learning') btn.classList.add('active-cat');
                else btn.classList.remove('active-cat');
            }
        });
    }
    document.querySelectorAll('#engGradePills button').forEach(b => {
        b.className = b.id === `engGrade_${grade}` ? 'btn btn-xs btn-dark fw-bold py-0 px-2' : 'btn btn-xs btn-outline-secondary py-0 px-2';
    });
    renderEngagementList();
}

function setEngagementLevel(level) {
    engagementCurrentLevel = level;
    const btnMap = {
        'all': 'active-all',
        'high': 'active-high',
        'medium': 'active-medium',
        'low': 'active-low'
    };
    Object.keys(btnMap).forEach(k => {
        let btn = document.getElementById(`engLevel_${k}`);
        if (btn) {
            btn.classList.remove('active-all', 'active-high', 'active-medium', 'active-low');
            if (k === level) btn.classList.add(btnMap[k]);
        }
    });
    renderEngagementList();
}

function onEngagementSearchChange(val) {
    engagementSearchQuery = (val || '').toLowerCase().trim();
    renderEngagementList();
}

function renderEngagementList() {
    const tableContainer = document.getElementById('engagementReportTableContainer');
    if (!tableContainer) return;

    let baseList = allStudents.filter(s => s.reason !== "በእረፍተ ስጋ" && s.status !== "Deceased");

    // Filter by Category
    baseList = baseList.filter(s => {
        let c = (s.current_class || s.cls || "").toString().trim();
        let isGrad = c.includes("ያጠናቀቁ") || c.includes("ጨረሱ") || c.toLowerCase().includes("graduat");
        let numMatch = c.match(/\d+/);
        let isG1to12 = numMatch ? (parseInt(numMatch[0], 10) >= 1 && parseInt(numMatch[0], 10) <= 12) : false;

        if (engagementCurrentCategory === 'all') {
            if (engagementCurrentGrade === 'none') return c === "";
            if (engagementCurrentGrade !== 'all') return !isGrad && numMatch && numMatch[0] === engagementCurrentGrade;
            return true;
        }
        if (engagementCurrentCategory === 'learning') {
            if (engagementCurrentGrade === 'none') return c === "";
            if (engagementCurrentGrade !== 'all') return !isGrad && numMatch && numMatch[0] === engagementCurrentGrade;
            return !isGrad && (isG1to12 || c === "");
        }
        if (engagementCurrentCategory === 'graduated') return isGrad;
        if (engagementCurrentCategory === 'other') return !isGrad && !isG1to12 && c !== "";
        return true;
    });

    let countHigh = 0;
    let countMedium = 0;
    let countLow = 0;

    let evaluatedStudents = baseList.map(s => {
        let m = calculateSingleStudentMetrics(s.id);
        let rate = m ? (m.rate || 0) : 0;
        let level = (rate >= 75) ? 'high' : ((rate >= 50) ? 'medium' : 'low');

        if (level === 'high') countHigh++;
        else if (level === 'medium') countMedium++;
        else countLow++;

        return { ...s, metrics: m, rate, level };
    });

    if (document.getElementById('engCount_all')) document.getElementById('engCount_all').innerText = evaluatedStudents.length;
    if (document.getElementById('engCount_high')) document.getElementById('engCount_high').innerText = countHigh;
    if (document.getElementById('engCount_medium')) document.getElementById('engCount_medium').innerText = countMedium;
    if (document.getElementById('engCount_low')) document.getElementById('engCount_low').innerText = countLow;

    let filtered = evaluatedStudents;
    if (engagementCurrentLevel !== 'all') {
        filtered = filtered.filter(s => s.level === engagementCurrentLevel);
    }

    if (engagementSearchQuery) {
        filtered = filtered.filter(s => {
            let name = (s.full_name || s.name || "").toLowerCase();
            let christianName = (s.christian_name || s.christianName || "").toLowerCase();
            let id = (s.id || "").toLowerCase();
            let phone = (s.phone || "").toString().toLowerCase();
            let cls = (s.current_class || s.cls || "").toLowerCase();
            let dept = (s.department || s.currentServingDept || "").toLowerCase();
            return name.includes(engagementSearchQuery) || 
                   christianName.includes(engagementSearchQuery) || 
                   id.includes(engagementSearchQuery) || 
                   phone.includes(engagementSearchQuery) || 
                   cls.includes(engagementSearchQuery) ||
                   dept.includes(engagementSearchQuery);
        });
    }

    filtered.sort((a, b) => (a.full_name || a.name || "").localeCompare(b.full_name || b.name || "", isEn ? "en" : "am"));

    let catNames = {
        'all': isEn ? 'All Classes' : 'ሁሉም ክፍሎች',
        'learning': isEn ? 'Grades 1-12' : 'ከ1ኛ - 12ኛ ክፍል',
        'graduated': isEn ? 'Graduated' : 'ያጠናቀቁ',
        'other': isEn ? 'Other Categories' : 'ልዩ ልዩ ክፍሎች'
    };
    let levelNames = {
        'all': isEn ? 'All Levels' : 'ሁሉም ደረጃዎች',
        'high': isEn ? 'High (≥75%)' : 'ከፍተኛ (≥75%)',
        'medium': isEn ? 'Medium (50-74%)' : 'መካከለኛ (50-74%)',
        'low': isEn ? 'Low (<50%)' : 'ዝቅተኛ (<50%)'
    };

    let titleTextEl = document.getElementById('engagementReportTitleText');
    if (titleTextEl) {
        titleTextEl.innerHTML = `📋 <b>${catNames[engagementCurrentCategory]}</b> &bull; <span>${levelNames[engagementCurrentLevel]}</span>: <span class="badge bg-secondary ms-1">${filtered.length} ${isEn ? 'members' : 'ተማሪዎች'}</span>`;
    }

    if (filtered.length === 0) {
        tableContainer.innerHTML = `
            <div class="alert alert-warning py-3 text-center small fw-bold">
                ⚠️ ${isEn ? 'No members found matching the selected category and level filter.' : 'በተመረጠው ምድብ እና ደረጃ ምንም አባላት አልተገኙም።'}
            </div>
        `;
        return;
    }

    let html = `
        <table id="engagementFinalTable" class="wb-table">
            <thead>
                <tr>
                    <th style="width:40px; text-align:center;">#</th>
                    <th>${T.colName}</th>
                    <th>${T.colMemberId}</th>
                    <th>${T.colPhone}</th>
                    <th>${T.colClass}</th>
                    <th>${T.colDept}</th>
                    <th style="text-align:center;">${T.colStatus}</th>
                    <th style="text-align:center;">${T.colRate}</th>
                    <th style="text-align:center;">${T.colLevel}</th>
                    <th style="text-align:center;">${T.colActions}</th>
                </tr>
            </thead>
            <tbody>
    `;

    filtered.forEach((s, idx) => {
        let isInactive = s.reason && s.reason !== "የለም" && s.reason !== "";
        let levelBadge = '';
        if (s.level === 'high') {
            levelBadge = `<span class="badge bg-success" style="font-size:11px;">🥇 ${isEn ? 'High' : 'ከፍተኛ'}</span>`;
        } else if (s.level === 'medium') {
            levelBadge = `<span class="badge bg-warning text-dark" style="font-size:11px;">🥈 ${isEn ? 'Medium' : 'መካከለኛ'}</span>`;
        } else {
            levelBadge = `<span class="badge bg-danger" style="font-size:11px;">🥉 ${isEn ? 'Low' : 'ዝቅተኛ'}</span>`;
        }

        let rateColor = s.rate >= 75 ? '#16a34a' : (s.rate >= 50 ? '#d97706' : '#dc2626');

        html += `
            <tr>
                <td style="text-align:center;" class="text-muted small">${idx + 1}</td>
                <td>
                    <strong class="text-dark">👤 ${s.full_name || s.name}</strong>
                    ${s.christian_name || s.christianName ? `<div class="text-muted small">(${s.christian_name || s.christianName})</div>` : ''}
                </td>
                <td><span class="badge bg-light text-dark border fw-bold">${s.id}</span></td>
                <td>${s.phone || '-'}</td>
                <td><span class="badge bg-light text-secondary border">${s.current_class || s.cls || (isEn ? 'No Class' : 'የለውም')}</span></td>
                <td>${s.department || s.currentServingDept || '-'}</td>
                <td style="text-align:center;">
                    <span class="badge ${isInactive ? 'bg-danger' : 'bg-success'}">
                        ${isInactive ? T.statusInactive : T.statusActive}
                    </span>
                </td>
                <td style="text-align:center;">
                    <span class="fw-bold" style="color: ${rateColor}; font-size:13.5px;">${s.rate}%</span>
                    <div class="progress mt-1" style="height: 5px;">
                        <div class="progress-bar" style="width: ${s.rate}%; background-color: ${rateColor};"></div>
                    </div>
                </td>
                <td style="text-align:center;">${levelBadge}</td>
                <td style="text-align:center;">
                    <div class="d-flex justify-content-center gap-1">
                        <button type="button" onclick="viewStudentHistoryDirect('${s.id}')" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:11px;" title="${isEn ? 'View History' : 'የአቴንዳንስ ታሪክ'}">
                            <i class="bi bi-clock-history"></i> ${isEn ? 'History' : 'ታሪክ'}
                        </button>
                        ${!IS_VISITOR ? `<a href="member-profile.php?id=${encodeURIComponent(s.id)}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:11px;" title="${isEn ? 'View Profile' : 'ማኅደር'}">
                            <i class="bi bi-person"></i>
                        </a>` : ''}
                    </div>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    tableContainer.innerHTML = html;
}

function viewStudentHistoryDirect(memberId) {
    const historyBtn = document.querySelector('.wb-tab-btn[data-tab="single-history-tab"]');
    if (historyBtn) historyBtn.click();
    showIndividualStudentStats(memberId);
}

function printEngagementReportDirect() {
    let tbl = document.getElementById("engagementFinalTable");
    if (!tbl) return;

    let title = document.getElementById('engagementReportTitleText')?.innerText || (isEn ? "Members Engagement Report" : "የተማሪዎች ተሳትፎ ሪፖርት");
    let countHigh = document.getElementById("engCounterHigh")?.innerText || "0";
    let countMed = document.getElementById("engCounterMed")?.innerText || "0";
    let countLow = document.getElementById("engCounterLow")?.innerText || "0";

    let subtitleMeta = `<b>የሪፖርቱ አይነት፦</b> ${title} &nbsp;|&nbsp; <b>ከፍተኛ፦</b> ${countHigh} &nbsp;|&nbsp; <b>መካከለኛ፦</b> ${countMed} &nbsp;|&nbsp; <b>ዝቅተኛ፦</b> ${countLow}`;

    let docHtml = buildOfficialPrintDocument({
        title: isEn ? "Members Participation & Engagement Dossier" : "የአባላት ተሳትፎ ደረጃ ሪፖርት ሰነድ",
        subtitleMeta: subtitleMeta,
        body: tbl.outerHTML
    });

    triggerPrint(docHtml);
}

function downloadEngagementExcelDirect() {
    if (!guardVisitorDownload('Engagement Report Excel')) return;
    let table = document.getElementById("engagementFinalTable");
    if (!table) return;

    let title = (document.getElementById('engagementReportTitleText')?.innerText || 'Engagement_Report').replace(/\s+/g, '_');
    let csv = "\ufeff" + `"${title}"\n\n`;
    for (let row of table.rows) {
        let rData = [];
        for (let cell of row.cells) {
            if (cell.cellIndex === row.cells.length - 1) continue;
            let txt = (cell.innerText || cell.textContent || "").replace(/\r?\n|\r/g, " ").trim();
            rData.push(`"${txt.replace(/"/g, '""')}"`);
        }
        csv += rData.join(",") + "\n";
    }

    let blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `${title}.csv`;
    link.click();
}

async function refreshEngagementData() {
    showAlert(isEn ? "Refreshing records..." : "መረጃዎችን በማደስ ላይ...", "info");
    await loadAttendanceRecords();
    calculateDashboardStats();
    renderEngagementList();
    showAlert(isEn ? "✅ Data refreshed!" : "✅ መረጃው ታድሷል!", "success");
}

// ========================================================
// Attendance Range Search (DUAL CALENDAR ENABLED)
// ========================================================
function searchAttendanceRange() {
    let fromEC = document.getElementById("searchFromDate").value.trim();
    let toEC = document.getElementById("searchToDate").value.trim();
    let fromGC = document.getElementById("searchFromDateGC").value.trim();
    let toGC = document.getElementById("searchToDateGC").value.trim();

    const container = document.getElementById("rangeTableContainer");

    if ((!fromEC && !fromGC) || (!toEC && !toGC)) {
        showAlert(T.pickBothDatesWarn, "warning");
        return;
    }

    let fromJDN = parseInputToJDN(fromEC || fromGC, !fromEC);
    let toJDN = parseInputToJDN(toEC || toGC, !toEC);

    let filtered = attendanceRecords.filter(r => {
        let norm = getRecordNormalizedDate(r);
        if (!norm.jdn) return false;
        return norm.jdn >= fromJDN && norm.jdn <= toJDN;
    });

    if (filtered.length === 0) {
        container.innerHTML = `<div class="alert alert-warning py-3 text-center small">${T.noRangeRecords}</div>`;
        return;
    }

    let html = `
        <table class="wb-table">
            <thead>
                <tr>
                    <th>${T.colDateEc}</th>
                    <th>${T.colMember}</th>
                    <th>${T.colProgram}</th>
                    <th>${T.colClass}</th>
                    <th>${T.colStatus}</th>
                </tr>
            </thead>
            <tbody>
    `;

    filtered.forEach(r => {
        let member = allStudents.find(s => s.id === r.member_id);
        let mName = member ? (member.full_name || member.name) : r.member_id;
        let norm = getRecordNormalizedDate(r);
        let badge = (r.status === 'Present' || r.status === 'P') ? '<span class="badge bg-success">P</span>' : ((r.status === 'Leave' || r.status === 'L') ? '<span class="badge bg-warning text-dark">L</span>' : '<span class="badge bg-danger">A</span>');

        html += `
            <tr>
                <td class="fw-bold text-primary">${norm.ecStr}</td>
                <td class="fw-bold">${mName} <span class="badge bg-light text-dark border ms-1">ID: ${r.member_id}</span></td>
                <td>${r.program_type || r.type}</td>
                <td>${r.class_level || r.progClass || '-'}</td>
                <td>${badge}</td>
            </tr>
        `;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

// Consecutive Absences Alert (10+ Sessions)
let absenceFilterThreshold = 10;
let absenceFilterCategory = 'all';
let absenceSearchQuery = '';

function setAbsenceThreshold(val) {
    absenceFilterThreshold = val;
    [10, 5, 3, 1].forEach(t => {
        let btn = document.getElementById(`threshBtn_${t}`);
        if (btn) {
            btn.classList.remove('active-low', 'active-medium', 'active-all');
            if (t === val) {
                if (t === 10) btn.classList.add('active-low');
                else if (t === 5) btn.classList.add('active-medium');
                else btn.classList.add('active-all');
            }
        }
    });
    renderAbsenceAlertsTable();
}

function onAbsenceCategoryChange(val) {
    absenceFilterCategory = val;
    renderAbsenceAlertsTable();
}

function onAbsenceSearchChange(val) {
    absenceSearchQuery = (val || '').toLowerCase().trim();
    renderAbsenceAlertsTable();
}

async function loadConsecutiveAbsents() {
    const container = document.getElementById("consecutiveAbsentsContainer");
    if (!container) return;

    container.innerHTML = `<div class="text-center py-4 text-muted"><div class="spinner-border text-danger mb-2" role="status"></div><p class="small">${T.alertsLoading}</p></div>`;

    if (attendanceRecords.length === 0) {
        await loadAttendanceRecords();
    }
    renderAbsenceAlertsTable();
}

function renderAbsenceAlertsTable() {
    const container = document.getElementById("consecutiveAbsentsContainer");
    if (!container) return;

    let validStudents = allStudents.filter(s => s.reason !== "በእረፍተ ስጋ" && s.status !== "Deceased");

    let kpi10 = 0;
    let kpi5 = 0;
    let kpi3 = 0;
    let kpiInactive = 0;

    let studentsWithStats = validStudents.map(s => {
        let consec = getConsecutiveAbsentsCount(s.id);
        let m = calculateSingleStudentMetrics(s.id);
        let isInactive = s.reason && s.reason !== "የለም" && s.reason !== "";

        if (consec >= 10) kpi10++;
        else if (consec >= 5) kpi5++;
        else if (consec >= 3) kpi3++;

        if (isInactive) kpiInactive++;

        let studentRecs = attendanceRecords
            .filter(r => r.member_id === s.id)
            .sort((a, b) => getRecordNormalizedDate(b).jdn - getRecordNormalizedDate(a).jdn);

        let lastPresentRec = studentRecs.find(r => r.status === 'Present' || r.status === 'P');
        let lastAbsentRec = studentRecs.find(r => r.status === 'Absent' || r.status === 'A');

        let lastPresentDate = lastPresentRec ? getRecordNormalizedDate(lastPresentRec) : null;
        let lastAbsentDate = lastAbsentRec ? getRecordNormalizedDate(lastAbsentRec) : null;

        return {
            ...s,
            consecCount: consec,
            totalMissed: m.absentCount,
            totalPresent: m.presentCount,
            rate: m.rate,
            isInactive,
            lastPresentDate,
            lastAbsentDate
        };
    });

    if (document.getElementById('kpiAlertCount10')) document.getElementById('kpiAlertCount10').innerText = kpi10;
    if (document.getElementById('kpiAlertCount5')) document.getElementById('kpiAlertCount5').innerText = kpi5;
    if (document.getElementById('kpiAlertCount3')) document.getElementById('kpiAlertCount3').innerText = kpi3;
    if (document.getElementById('kpiAlertCountInactive')) document.getElementById('kpiAlertCountInactive').innerText = kpiInactive;

    let filtered = studentsWithStats.filter(s => s.consecCount >= absenceFilterThreshold);

    filtered = filtered.filter(s => {
        let c = (s.current_class || s.cls || "").toString().trim();
        let isGrad = c.includes("ያጠናቀቁ") || c.includes("ጨረሱ") || c.toLowerCase().includes("graduat");
        let numMatch = c.match(/\d+/);
        let isG1to12 = numMatch ? (parseInt(numMatch[0], 10) >= 1 && parseInt(numMatch[0], 10) <= 12) : false;

        if (absenceFilterCategory === 'all') return true;
        if (absenceFilterCategory === 'learning') return !isGrad && (isG1to12 || c === "");
        if (absenceFilterCategory === 'graduated') return isGrad;
        if (absenceFilterCategory === 'other') return !isGrad && !isG1to12 && c !== "";
        return true;
    });

    if (absenceSearchQuery) {
        filtered = filtered.filter(s => {
            let name = (s.full_name || s.name || "").toLowerCase();
            let christianName = (s.christian_name || s.christianName || "").toLowerCase();
            let id = (s.id || "").toLowerCase();
            let phone = (s.phone || "").toString().toLowerCase();
            let cls = (s.current_class || s.cls || "").toLowerCase();
            return name.includes(absenceSearchQuery) || 
                   christianName.includes(absenceSearchQuery) || 
                   id.includes(absenceSearchQuery) || 
                   phone.includes(absenceSearchQuery) || 
                   cls.includes(absenceSearchQuery);
        });
    }

    filtered.sort((a, b) => {
        if (b.consecCount !== a.consecCount) return b.consecCount - a.consecCount;
        return (a.full_name || a.name || "").localeCompare(b.full_name || b.name || "", isEn ? "en" : "am");
    });

    if (filtered.length === 0) {
        let msg = (absenceFilterThreshold >= 10)
            ? (isEn 
                ? "🎉 Excellent Spiritual Attendance! No active students currently have 10 or more consecutive absences." 
                : "🎉 ድንቅ መንፈሳዊ ተሳትፎ! በአሁኑ ወቅት ለተከታታይ 10 ቀናት እና ከዚያ በላይ የቀረ ተማሪ የለም።")
            : (isEn 
                ? `No students found with ${absenceFilterThreshold}+ consecutive absences in this filter.` 
                : `በዚህ ምድብ ለ${absenceFilterThreshold}+ ተከታታይ ክፍለ-ጊዜያት የቀረ ተማሪ አልተገኘም።`);

        container.innerHTML = `
            <div class="p-4 text-center bg-light rounded-3 border">
                <div class="fs-1 text-success mb-2"><i class="bi bi-patch-check-fill"></i></div>
                <h5 class="fw-bold text-dark">${msg}</h5>
                <p class="text-muted small mb-3">${isEn ? 'All monitored members are active and maintaining regular participation.' : 'ሁሉም አባላት ንቁ ተሳትፎ እያደረጉ ይገኛሉ።'}</p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="setAbsenceThreshold(3)">
                        <i class="bi bi-funnel"></i> ${isEn ? 'View Students with 3+ Absences' : 'የ3+ ቀናት ቀሪዎችን ተመልከት'}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setAbsenceThreshold(1)">
                        <i class="bi bi-list-ul"></i> ${isEn ? 'View All Absences (1+)' : 'ሁሉንም ቀሪዎች አሳይ'}
                    </button>
                </div>
            </div>
        `;
        return;
    }

    let html = `
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <span class="small fw-bold text-dark">
                🚨 ${isEn ? 'Found' : 'የተገኙ'}: <span class="badge bg-danger">${filtered.length} ${isEn ? 'students' : 'ተማሪዎች'}</span> (${isEn ? 'Threshold' : 'ደረጃ'}: ${absenceFilterThreshold}+ ${isEn ? 'sessions' : 'ቀናት'})
            </span>
        </div>
        <table id="absenceAlertsTable" class="wb-table">
            <thead>
                <tr>
                    <th style="width:40px; text-align:center;">#</th>
                    <th>${T.colMemberName}</th>
                    <th>${T.colMemberId}</th>
                    <th>${T.colClass}</th>
                    <th>${T.colPhone}</th>
                    <th style="text-align:center;">${isEn ? 'Consecutive Absences' : 'ተከታታይ ቀሪ'}</th>
                    <th style="text-align:center;">${isEn ? 'Total Missed' : 'ጠቅላላ ቀሪ'}</th>
                    <th>${isEn ? 'Last Attended (Dual)' : 'የመጨረሻ የተገኘበት (ዓ.ም / G.C.)'}</th>
                    <th>${isEn ? 'Last Absence (Dual)' : 'የመጨረሻ የቀረበት (ዓ.ም / G.C.)'}</th>
                    <th style="text-align:center;">${T.colActions}</th>
                </tr>
            </thead>
            <tbody>
    `;

    filtered.forEach((s, idx) => {
        let badgeClass = s.consecCount >= 10 ? 'bg-danger' : (s.consecCount >= 5 ? 'bg-warning text-dark' : 'bg-secondary');
        let lastPresStr = s.lastPresentDate ? `🇪🇹 ${s.lastPresentDate.ecStr} <div class="text-muted small">🌐 ${s.lastPresentDate.gcStr}</div>` : `<span class="text-muted small">${isEn ? 'No record' : 'መረጃ የለም'}</span>`;
        let lastAbsStr = s.lastAbsentDate ? `🇪🇹 ${s.lastAbsentDate.ecStr} <div class="text-muted small">🌐 ${s.lastAbsentDate.gcStr}</div>` : `<span class="text-muted small">${isEn ? 'No record' : 'መረጃ የለም'}</span>`;

        html += `
            <tr class="${s.consecCount >= 10 ? 'table-danger' : ''}">
                <td style="text-align:center;" class="text-muted small">${idx + 1}</td>
                <td>
                    <strong class="text-dark">👤 ${s.full_name || s.name}</strong>
                    ${s.christian_name || s.christianName ? `<div class="text-muted small">(${s.christian_name || s.christianName})</div>` : ''}
                </td>
                <td><span class="badge bg-light text-dark border fw-bold">${s.id}</span></td>
                <td><span class="badge bg-light text-secondary border">${s.current_class || s.cls || (isEn ? 'No Class' : 'ክፍል የለውም')}</span></td>
                <td>
                    ${s.phone ? `<a href="tel:${s.phone}" class="text-primary text-decoration-none fw-bold"><i class="bi bi-telephone-fill me-1"></i>${s.phone}</a>` : '<span class="text-muted">-</span>'}
                </td>
                <td style="text-align:center;">
                    <span class="badge ${badgeClass} fs-6 px-2 py-1">${s.consecCount} ${isEn ? 'days' : 'ቀናት'}</span>
                </td>
                <td style="text-align:center;" class="text-danger fw-bold">
                    ${s.totalMissed} ${isEn ? 'days' : 'ቀናት'}
                </td>
                <td>${lastPresStr}</td>
                <td>${lastAbsStr}</td>
                <td style="text-align:center;">
                    <div class="d-flex justify-content-center gap-1">
                        <button type="button" onclick="viewStudentHistoryDirect('${s.id}')" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:11px;" title="${isEn ? 'View History' : 'የአቴንዳንስ ታሪክ'}">
                            <i class="bi bi-clock-history"></i> ${isEn ? 'History' : 'ታሪክ'}
                        </button>
                        ${!IS_VISITOR ? `<a href="member-profile.php?id=${encodeURIComponent(s.id)}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:11px;" title="${isEn ? 'View Profile' : 'ማኅደር'}">
                            <i class="bi bi-person"></i>
                        </a>` : ''}
                    </div>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    container.innerHTML = html;
}

function printAbsenceAlertsReport() {
    let tbl = document.getElementById("absenceAlertsTable");
    if (!tbl) return;

    let title = `${isEn ? 'Consecutive Absences Alert Dossier' : 'የተከታታይ ቀሪዎች ማስጠንቀቂያ ሪፖርት'} (${absenceFilterThreshold}+ ${isEn ? 'Sessions' : 'ቀናት'})`;

    let docHtml = buildOfficialPrintDocument({
        title: title,
        statusText: "🚨 Critical Review Required / ክትትል የሚሻ",
        subtitleMeta: `<b>የማስጠንቀቂያ መነሻ መስፈርት፦</b> ተከታታይ ${absenceFilterThreshold} እና ከዚያ በላይ ክፍለ-ጊዜዎችን የቀሩ ተማሪዎች ማጠቃለያ`,
        body: tbl.outerHTML
    });

    triggerPrint(docHtml);
}

function triggerPrint(htmlContent) {
    if (!guardVisitorDownload('Printable Attendance Report')) return;
    let printArea = document.getElementById("printArea");
    if (!printArea) {
        printArea = document.createElement("div");
        printArea.id = "printArea";
        document.body.appendChild(printArea);
    }
    printArea.innerHTML = htmlContent;
    printArea.style.display = "block";
    document.body.classList.add("printing-report");

    // Clean up after print dialog closes
    const cleanup = () => {
        document.body.classList.remove("printing-report");
        printArea.style.display = "none";
        printArea.innerHTML = "";
        window.removeEventListener("afterprint", cleanup);
    };
    window.addEventListener("afterprint", cleanup);

    // Short delay to ensure DOM and KaTeX/fonts layout render before browser rasterizes
    setTimeout(() => {
        window.print();
    }, 120);
}
function buildOfficialPrintDocument(opts) {
    let now = new Date();
    let todayEth = toEthiopianDateString(now);
    let todayGreg = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;

    let churchNameAm = <?php echo json_encode($orgNameAm, JSON_UNESCAPED_UNICODE); ?>;
    let churchNameEn = <?php echo json_encode($orgNameEn, JSON_UNESCAPED_UNICODE); ?>;
    let churchLogoPath = <?php echo json_encode($orgLogoPath, JSON_UNESCAPED_UNICODE); ?>;
    let logoHtml = churchLogoPath
        ? `<img src="${churchLogoPath}" alt="Logo" style="width:52px; height:52px; object-fit:contain; border-radius:50%; margin:0 auto 4px auto; display:block; border:1.5px solid #8B4513;">`
        : `<div style="width:48px; height:48px; border:2px solid #8B4513; border-radius:50%; margin:0 auto 4px auto; display:flex; align-items:center; justify-content:center; font-size:24px; color:#8B4513; line-height:1;">✝</div>`;
    let docTitle = opts.title || "የአቴንዳንስ ሪፖርት (Official Attendance Report)";
    let docId = opts.docId || "WB-ATT-" + Math.floor(100000 + Math.random() * 900000);
    let statusText = opts.statusText || "Active / የጸና";
    let subtitleMeta = opts.subtitleMeta || "";
    let contentBody = opts.body || "";

    return `
        <div style="font-family:'Noto Sans Ethiopic', 'Inter', sans-serif; color:#1e293b; max-width:850px; margin:0 auto; padding:15px; background:#fff;">
            <!-- Official Header Letterhead -->
            <div style="text-align:center; position:relative; padding-bottom:12px; margin-bottom:12px; border-bottom:1.5px solid #5D4037;">
                <!-- Official Logo Badge -->
                ${logoHtml}
                <h2 style="margin:2px 0; font-size:17px; font-weight:700; color:#5D4037;">${churchNameAm}</h2>
                <h3 style="margin:1px 0; font-size:13px; font-weight:600; color:#8B4513;">${churchNameEn}</h3>
                <div style="margin-top:3px; font-size:12.5px; font-weight:bold; color:#1e293b;">
                    ${docTitle}
                </div>
            </div>

            <!-- Top Meta Strip -->
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:11px; font-weight:600; color:#64748b; padding-bottom:8px; margin-bottom:14px; border-bottom:1px solid #e2e8f0; flex-wrap:wrap; gap:6px;">
                <div><span style="color:#0f172a;">መለያ ቁጥር (Doc ID):</span> <b>${docId}</b></div>
                <div><span style="color:#0f172a;">ሁኔታ (Status):</span> <b style="color:#16a34a;">${statusText}</b></div>
                <div><span style="color:#0f172a;">የታተመበት ቀን:</span> 🇪🇹 <b>${todayEth}</b></div>
            </div>

            ${subtitleMeta ? `
            <!-- Subtitle Context Box -->
            <div style="background:#fdfbf7; border:1px solid #E6C98E; border-left:4px solid #8B4513; padding:8px 12px; border-radius:6px; margin-bottom:14px; font-size:11.5px; color:#1e293b;">
                ${subtitleMeta}
            </div>` : ''}

            <!-- Report Body Content -->
            <div style="margin-bottom:20px;">
                ${contentBody}
            </div>

            <!-- Official Three-Signature Strip -->
            <div style="margin-top:34px; padding-top:14px; border-top:1px solid #94a3b8; display:flex; justify-content:space-between; font-size:11px; font-weight:600; color:#334155; text-align:center;">
                <div style="width:30%;">
                    <div style="margin-bottom:30px;">የአባሉ / የመዝጋቢው ፊርማ</div>
                    <div style="border-top:1px dashed #64748b; padding-top:4px;">ፊርማ (Signature)</div>
                </div>
                <div style="width:30%;">
                    <div style="margin-bottom:30px;">የመዝገብና HR ኃላፊ ፊርማ</div>
                    <div style="border-top:1px dashed #64748b; padding-top:4px;">የክፍሉ ኃላፊ (Dept Head)</div>
                </div>
                <div style="width:30%;">
                    <div style="margin-bottom:30px;">የሰ/ት/ቤቱ ዋና አስተዳዳሪና ማኅተም</div>
                    <div style="border-top:1px dashed #64748b; padding-top:4px;">ዋና አስተዳዳሪ (Administrator)</div>
                </div>
            </div>
        </div>
    `;
}

// 1. Attendance Marking Sheet Print / PDF
function printAttendanceSheetReport() {
    let listContainer = document.getElementById("attStudentList");
    if (!listContainer || tempAttList.length === 0) {
        showAlert(isEn ? "No members loaded to print!" : "የሚታተም የተማሪ ዝርዝር አልተገኘም!", "warning");
        return;
    }

    let pDate = document.getElementById("attDate")?.value || "";
    let pDateGC = document.getElementById("attDateGC")?.value || "";
    let pType = document.getElementById("attProgramType")?.value || "";
    let pClass = document.getElementById("attProgClass")?.options[document.getElementById("attProgClass").selectedIndex]?.text || "";

    let bodyHtml = `
        <table style="width:100%; border-collapse:collapse; font-size:11px; border:1px solid #cbd5e1;">
            <thead>
                <tr style="background:#f5eedc; color:#5D4037;">
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:center; width:35px;">#</th>
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:left;">የተማሪ ሙሉ ስም (Student Name)</th>
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:left;">መለያ ቁጥር (ID)</th>
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:left;">ክፍል (Class)</th>
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:center;">ሁኔታ (Status)</th>
                    <th style="padding:6px; border:1px solid #cbd5e1; text-align:center; width:90px;">ፊርማ (Sign)</th>
                </tr>
            </thead>
            <tbody>
    `;

    tempAttList.forEach((item, idx) => {
        let stLabel = item.status === 'P' ? '<span style="color:#16a34a; font-weight:bold;">🟢 የተገኘ (P)</span>' : (item.status === 'L' ? '<span style="color:#d97706; font-weight:bold;">🟡 ፈቃድ (L)</span>' : '<span style="color:#dc2626; font-weight:bold;">🔴 ቀሪ (A)</span>');
        bodyHtml += `
            <tr style="background:${idx % 2 === 0 ? '#ffffff' : '#f8fafc'};">
                <td style="padding:6px; border:1px solid #cbd5e1; text-align:center;">${idx + 1}</td>
                <td style="padding:6px; border:1px solid #cbd5e1;"><b>${item.name}</b> ${item.christianName ? `(${item.christianName})` : ''}</td>
                <td style="padding:6px; border:1px solid #cbd5e1;">${item.id}</td>
                <td style="padding:6px; border:1px solid #cbd5e1;">${item.cls || '-'}</td>
                <td style="padding:6px; border:1px solid #cbd5e1; text-align:center;">${stLabel}</td>
                <td style="padding:6px; border:1px solid #cbd5e1;"></td>
            </tr>
        `;
    });
    bodyHtml += `</tbody></table>`;

    let docHtml = buildOfficialPrintDocument({
        title: isEn ? "Attendance Marking & Roll-Call Sheet" : "የአቴንዳንስ መመዝገቢያና የጥሪ ፎርም",
        subtitleMeta: `<b>የመርሐ-ግብር ቀን፦</b> 🇪🇹 ${pDate} (🌐 ${pDateGC}) &nbsp;|&nbsp; <b>መርሐ-ግብር፦</b> ${pType} &nbsp;|&nbsp; <b>ክፍል፦</b> ${pClass} &nbsp;|&nbsp; <b>ጠቅላላ ተማሪዎች፦</b> ${tempAttList.length}`,
        body: bodyHtml
    });

    triggerPrint(docHtml);
}

function downloadAttendanceSheetExcel() {
    if (tempAttList.length === 0) return;
    let title = `Attendance_Marking_Sheet_${new Date().toISOString().slice(0, 10)}`;
    let csv = "\ufeff" + `"${title}"\n\n`;
    csv += `"No","Member Name","Christian Name","Member ID","Class","Status","Phone"\n`;
    tempAttList.forEach((item, idx) => {
        let st = item.status === 'P' ? 'Present' : (item.status === 'L' ? 'Leave' : 'Absent');
        csv += `"${idx + 1}","${(item.name || '').replace(/"/g, '""')}","${(item.christianName || '').replace(/"/g, '""')}","${item.id}","${(item.cls || '').replace(/"/g, '""')}","${st}","${item.phone || ''}"\n`;
    });

    let blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `${title}.csv`;
    link.click();
}

// 2. Dashboard Executive Summary Print / PDF
function printDashboardReport() {
    let progTable = document.getElementById("dashProgramSummaryTable");
    let totalRecs = document.getElementById("dashTotalRecords")?.innerText || "0";
    let avgRate = document.getElementById("dashAvgRate")?.innerText || "0%";
    let leave = document.getElementById("dashLeaveSessions")?.innerText || "0";
    let absent = document.getElementById("dashAbsentSessions")?.innerText || "0";
    let high = document.getElementById("highRateCount")?.innerText || "0";
    let med = document.getElementById("mediumRateCount")?.innerText || "0";
    let low = document.getElementById("lowRateCount")?.innerText || "0";

    let kpiCardsHtml = `
        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:8px; margin-bottom:14px; text-align:center;">
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#eff6ff;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">ጠቅላላ ሪከርድ</div>
                <div style="font-size:16px; font-weight:bold; color:#1d4ed8;">${totalRecs}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#f0fdf4;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">አጠቃላይ ተሳትፎ</div>
                <div style="font-size:16px; font-weight:bold; color:#16a34a;">${avgRate}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#fffbeb;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">ፈቃድ (Leaves)</div>
                <div style="font-size:16px; font-weight:bold; color:#d97706;">${leave}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#fef2f2;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">ቀሪ (Absences)</div>
                <div style="font-size:16px; font-weight:bold; color:#dc2626;">${absent}</div>
            </div>
        </div>
        <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:14px; font-size:11px; font-weight:bold;">
            <div style="flex:1; border:1px solid #a7f3d0; background:#ecfdf5; padding:6px 10px; border-radius:4px; color:#065f46;">🥇 ከፍተኛ ተሳትፎ (≥75%): ${high} አባላት</div>
            <div style="flex:1; border:1px solid #fde68a; background:#fffbeb; padding:6px 10px; border-radius:4px; color:#92400e;">🥈 መካከለኛ (50-74%): ${med} አባላት</div>
            <div style="flex:1; border:1px solid #fecaca; background:#fef2f2; padding:6px 10px; border-radius:4px; color:#991b1b;">🥉 ዝቅተኛ (<50%): ${low} አባላት</div>
        </div>
    `;

    let bodyHtml = kpiCardsHtml + (progTable ? progTable.outerHTML : '');

    let docHtml = buildOfficialPrintDocument({
        title: isEn ? "Official Attendance & Participation Analytics Dossier" : "የአቴንዳንስና የተሳትፎ አጠቃላይ ዳሽቦርድ ሪፖርት",
        subtitleMeta: `<b>የሪፖርቱ ዘርፍ፦</b> አጠቃላይ የሰንበት ትምህርት ቤት የተማሪዎች የተሳትፎ ሁኔታና የመርሐ-ግብር ንጽጽር`,
        body: bodyHtml
    });

    triggerPrint(docHtml);
}

// 3. Date Range Search Print / PDF & Excel
function printRangeSearchReport() {
    let tbl = document.querySelector("#rangeTableContainer table");
    if (!tbl) {
        showAlert(isEn ? "Please search records first!" : "እባክዎ መጀመሪያ ሪከርዶችን ይፈልጉ!", "warning");
        return;
    }

    let fromEC = document.getElementById("searchFromDate")?.value || "";
    let toEC = document.getElementById("searchToDate")?.value || "";
    let fromGC = document.getElementById("searchFromDateGC")?.value || "";
    let toGC = document.getElementById("searchToDateGC")?.value || "";

    let docHtml = buildOfficialPrintDocument({
        title: isEn ? "Attendance Range Search Dossier" : "የቀን ገደብ የአቴንዳንስ ሪከርድ ሰነድ",
        subtitleMeta: `<b>የተመረጠበት የቀን ገደብ፦</b> 🇪🇹 ከ ${fromEC || 'ጅምር'} እስከ ${toEC || 'ዛሬ'} &nbsp;|&nbsp; 🌐 (${fromGC || 'Start'} - ${toGC || 'Today'})`,
        body: tbl.outerHTML
    });

    triggerPrint(docHtml);
}

function downloadRangeSearchExcel() {
    if (!guardVisitorDownload('Attendance Range Search Excel')) return;
    let tbl = document.querySelector("#rangeTableContainer table");
    if (!tbl) return;

    let title = `Attendance_Range_Records_${new Date().toISOString().slice(0, 10)}`;
    let csv = "\ufeff" + `"${title}"\n\n`;
    for (let row of tbl.rows) {
        let rData = [];
        for (let cell of row.cells) {
            let txt = (cell.innerText || cell.textContent || "").replace(/\r?\n|\r/g, " ").trim();
            rData.push(`"${txt.replace(/"/g, '""')}"`);
        }
        csv += rData.join(",") + "\n";
    }

    let blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `${title}.csv`;
    link.click();
}

// Global Print Active Page Content Dispatcher
function printActivePageContent() {
    // Find active tab
    const activeTab = document.querySelector(".tab-pane-content.active");
    if (!activeTab) {
        window.print();
        return;
    }

    const tabId = activeTab.id;
    if (tabId === 'marking-tab') {
        if (tempAttList.length > 0) {
            printAttendanceSheetReport();
        } else {
            // If no list loaded yet, load and print
            loadAttendanceList();
            setTimeout(() => printAttendanceSheetReport(), 500);
        }
    } else if (tabId === 'dashboard-tab') {
        printDashboardReport();
    } else if (tabId === 'single-history-tab') {
        if (currentlySelectedPartStudentId) {
            printIndividualStatsTable();
        } else {
            showAlert(isEn ? "Please select a student from the list first to print their history!" : "እባክዎ መጀመሪያ የተማሪውን የግል ታሪክ ይምረጡ!", "info");
        }
    } else if (tabId === 'engagement-report-tab') {
        printEngagementReportDirect();
    } else if (tabId === 'range-search-tab') {
        let tbl = document.querySelector("#rangeTableContainer table");
        if (tbl) {
            printRangeSearchReport();
        } else {
            showAlert(isEn ? "Please search records first!" : "እባክዎ መጀመሪያ ሪከርዶችን ይፈልጉ!", "warning");
        }
    } else if (tabId === 'alerts-tab') {
        printAbsenceAlertsReport();
    } else if (tabId === 'program-report-tab') {
        printProgramReport();
    } else {
        window.print();
    }
}

// ==========================================================================
// PROGRAM ATTENDANCE & REPETITION REPORT
// ==========================================================================
let lastProgramReportRows = [];

function clearProgramReportDates() {
    if (document.getElementById("progRepFromDate")) document.getElementById("progRepFromDate").value = "";
    if (document.getElementById("progRepFromDateGC")) document.getElementById("progRepFromDateGC").value = "";
    if (document.getElementById("progRepToDate")) document.getElementById("progRepToDate").value = "";
    if (document.getElementById("progRepToDateGC")) document.getElementById("progRepToDateGC").value = "";
    generateProgramReport();
}

function generateProgramReport() {
    const progType = document.getElementById("progRepType")?.value || "ALL";
    const clsFilter = document.getElementById("progRepClass")?.value || "ALL";
    const fromGC = document.getElementById("progRepFromDateGC")?.value || "";
    const toGC = document.getElementById("progRepToDateGC")?.value || "";
    const fromJDN = fromGC ? parseInputToJDN(fromGC) : null;
    const toJDN = toGC ? parseInputToJDN(toGC) : null;

    const normTarget = progType === "ALL" ? "ALL" : normalizeProgramName(progType);

    let filteredRecs = attendanceRecords.filter(r => {
        if (normTarget !== "ALL") {
            let rProg = normalizeProgramName(r.program_type || r.programType || '');
            if (rProg !== normTarget) return false;
        }
        if (clsFilter !== "ALL") {
            const mId = String(r.member_id || r.memberId || '');
            const mObj = allStudents.find(s => String(s.id) === mId) || {};
            const mCls = (mObj.current_class || mObj.cls || r.class_level || '').trim();
            if (clsFilter === "ያጠናቀቁ") {
                if (!mCls.includes("ያጠናቀቁ") && !mCls.includes("የተጠናቀቁ") && !mCls.toLowerCase().includes("graduat")) return false;
            } else if (clsFilter === "ሌላ") {
                if (/\d+/.test(mCls) || mCls.includes("ያጠናቀቁ") || mCls === "") return false;
            } else {
                const targetNum = clsFilter.match(/\d+/)?.[0];
                const mNum = mCls.match(/\d+/)?.[0];
                if (targetNum && mNum) {
                    if (targetNum !== mNum) return false;
                } else if (!mCls.includes(clsFilter)) {
                    return false;
                }
            }
        }
        let rJDN = parseInputToJDN(r.gregorian_date || r.date || r.ethiopian_date);
        if (fromJDN !== null && rJDN !== null && rJDN < fromJDN) return false;
        if (toJDN !== null && rJDN !== null && rJDN > toJDN) return false;
        return true;
    });

    const memberMap = new Map();
    const seenMemberSessions = new Set();
    let totalPresent = 0, totalLeave = 0, totalAbsent = 0;

    filteredRecs.forEach(r => {
        const mId = String(r.member_id || r.memberId || '');
        if (!mId) return;
        const rProg = normalizeProgramName(r.program_type || r.programType || '');
        const rDate = String(r.gregorian_date || r.date || r.ethiopian_date || '');
        const sessionKey = `${mId}_${rProg}_${rDate}`;
        if (seenMemberSessions.has(sessionKey)) return;
        seenMemberSessions.add(sessionKey);
        if (!memberMap.has(mId)) {
            const mObj = allStudents.find(s => String(s.id) === mId) || {};
            memberMap.set(mId, {
                id: mId,
                name: mObj.full_name || mObj.name || r.member_name || mId,
                cls: mObj.current_class || mObj.cls || '-',
                dept: mObj.department || mObj.currentServingDept || '-',
                present: 0,
                leave: 0,
                absent: 0,
                total: 0
            });
        }
        const entry = memberMap.get(mId);
        const st = (r.status || '').toLowerCase();
        if (st === 'present' || st === 'p') { entry.present++; totalPresent++; }
        else if (st === 'leave' || st === 'l') { entry.leave++; totalLeave++; }
        else if (st === 'absent' || st === 'a') { entry.absent++; totalAbsent++; }
        entry.total++;
    });

    lastProgramReportRows = Array.from(memberMap.values()).sort((a, b) => b.present - a.present || a.name.localeCompare(b.name));
    const uniqueAttended = lastProgramReportRows.filter(x => x.present > 0).length;
    const totalSessionsHeld = new Set(filteredRecs.map(r => `${r.program_type || r.programType || ''}_${r.gregorian_date || r.date || r.ethiopian_date || ''}`)).size;
    window.lastProgramSessionsHeld = totalSessionsHeld;

    const sumRow = document.getElementById("progRepSummaryRow");
    if (sumRow) {
        sumRow.innerHTML = `
            <div class="col-6 col-md"><div class="p-2 border rounded bg-white text-center"><div class="small text-muted">${isEn ? 'Program Held' : 'የተካሄደበት ጊዜ'}</div><div class="fs-5 fw-bold text-dark">${totalSessionsHeld}</div></div></div>
            <div class="col-6 col-md"><div class="p-2 border rounded bg-white text-center"><div class="small text-muted">${isEn ? 'Members Attended' : 'የተሳተፉ አባላት'}</div><div class="fs-5 fw-bold text-primary">${uniqueAttended}</div></div></div>
            <div class="col-6 col-md"><div class="p-2 border rounded bg-white text-center"><div class="small text-muted">${isEn ? 'Total Present' : 'ጠቅላላ መገኘት'}</div><div class="fs-5 fw-bold text-success">${totalPresent}</div></div></div>
            <div class="col-6 col-md"><div class="p-2 border rounded bg-white text-center"><div class="small text-muted">${isEn ? 'Total Leave' : 'ጠቅላላ ፈቃድ'}</div><div class="fs-5 fw-bold text-warning">${totalLeave}</div></div></div>
            <div class="col-6 col-md"><div class="p-2 border rounded bg-white text-center"><div class="small text-muted">${isEn ? 'Total Absent' : 'ጠቅላላ ቀሪ'}</div><div class="fs-5 fw-bold text-danger">${totalAbsent}</div></div></div>
        `;
    }

    const container = document.getElementById("progRepTableContainer");
    if (!container) return;

    if (lastProgramReportRows.length === 0) {
        container.innerHTML = `<p class="text-center text-muted py-4">${isEn ? 'No attendance records found for this program and date range.' : 'ለዚህ መርሐ-ግብር እና የቀን ገደብ ምንም ሪከርድ አልተገኘም።'}</p>`;
        return;
    }

    let html = `
        <table class="table table-sm table-bordered table-hover align-middle mb-0" id="progRepTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>${isEn ? 'Member ID' : 'መለያ ቁጥር'}</th>
                    <th>${isEn ? 'Full Name' : 'ሙሉ ስም'}</th>
                    <th>${isEn ? 'Class' : 'ክፍል'}</th>
                    <th>${isEn ? 'Department' : 'የአገልግሎት ክፍል'}</th>
                    <th class="text-center">${isEn ? 'Program Held' : 'የተካሄደበት ጊዜ'}</th>
                    <th class="text-center">${isEn ? 'Attended (Repetition)' : 'የተገኘበት ድግግሞሽ'}</th>
                    <th class="text-center">${isEn ? 'Leave' : 'ፈቃድ'}</th>
                    <th class="text-center">${isEn ? 'Absent' : 'ቀሪ'}</th>
                    <th class="text-center">${isEn ? 'Rate (%)' : 'መቶኛ (%)'}</th>
                </tr>
            </thead>
            <tbody>
                ${lastProgramReportRows.map((r, idx) => {
                    const rate = r.total > 0 ? Math.round(((r.present + r.leave) / r.total) * 100) : 0;
                    return `
                        <tr>
                            <td>${idx + 1}</td>
                            <td><span class="badge bg-light text-dark border">${r.id}</span></td>
                            <td class="fw-bold">${r.name}</td>
                            <td>${r.cls}</td>
                            <td>${r.dept}</td>
                            <td class="text-center fw-bold text-dark">${totalSessionsHeld}</td>
                            <td class="text-center fw-bold text-success">${r.present}</td>
                            <td class="text-center text-warning fw-bold">${r.leave}</td>
                            <td class="text-center text-danger fw-bold">${r.absent}</td>
                            <td class="text-center fw-bold">${rate}%</td>
                        </tr>
                    `;
                }).join('')}
            </tbody>
            <tfoot>
                <tr style="background:#f5eedc; font-weight:700; border-top:2px solid #8B4513;">
                    <td colspan="5">${isEn ? 'Total' : 'ጠቅላላ (Total)'} (${lastProgramReportRows.length})</td>
                    <td class="text-center">${totalSessionsHeld}</td>
                    <td class="text-center text-success">${totalPresent}</td>
                    <td class="text-center text-warning">${totalLeave}</td>
                    <td class="text-center text-danger">${totalAbsent}</td>
                    <td class="text-center">${(totalPresent + totalLeave + totalAbsent) > 0 ? Math.round(((totalPresent + totalLeave) / (totalPresent + totalLeave + totalAbsent)) * 100) : 0}%</td>
                </tr>
            </tfoot>
        </table>
    `;
    container.innerHTML = html;
}

function printProgramReport() {
    const tbl = document.getElementById("progRepTable");
    if (!tbl) {
        showAlert(isEn ? "No data to print!" : "ለማተም ምንም መረጃ የለም!", "warning");
        return;
    }
    const progType = document.getElementById("progRepType")?.value || "ALL";
    const clsFilter = document.getElementById("progRepClass")?.value || "ALL";
    const fromEC = document.getElementById("progRepFromDate")?.value || (isEn ? "Start" : "ጅምር");
    const toEC = document.getElementById("progRepToDate")?.value || (isEn ? "Today" : "ዛሬ");

    const uniqueAttended = lastProgramReportRows.filter(x => x.present > 0).length;
    const totalSessionsHeld = window.lastProgramSessionsHeld || 0;
    const totalPresent = lastProgramReportRows.reduce((acc, r) => acc + r.present, 0);
    const totalLeave = lastProgramReportRows.reduce((acc, r) => acc + r.leave, 0);
    const totalAbsent = lastProgramReportRows.reduce((acc, r) => acc + r.absent, 0);

    const summaryHtml = `
        <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:8px; margin-bottom:14px; text-align:center;">
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#f1f5f9;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">${isEn ? 'Program Held' : 'የተካሄደበት ጊዜ'}</div>
                <div style="font-size:16px; font-weight:bold; color:#0f172a;">${totalSessionsHeld}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#f8fafc;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">${isEn ? 'Members Attended' : 'የተሳተፉ አባላት'}</div>
                <div style="font-size:16px; font-weight:bold; color:#0f172a;">${uniqueAttended}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#f0fdf4;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">${isEn ? 'Total Present' : 'ጠቅላላ መገኘት'}</div>
                <div style="font-size:16px; font-weight:bold; color:#16a34a;">${totalPresent}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#fffbeb;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">${isEn ? 'Total Leave' : 'ጠቅላላ ፈቃድ'}</div>
                <div style="font-size:16px; font-weight:bold; color:#d97706;">${totalLeave}</div>
            </div>
            <div style="border:1px solid #cbd5e1; border-radius:6px; padding:8px; background:#fef2f2;">
                <div style="font-size:10px; color:#64748b; font-weight:bold;">${isEn ? 'Total Absent' : 'ጠቅላላ ቀሪ'}</div>
                <div style="font-size:16px; font-weight:bold; color:#dc2626;">${totalAbsent}</div>
            </div>
        </div>
    `;

    const docHtml = buildOfficialPrintDocument({
        title: isEn ? `Program Attendance Report (${progType})` : `የመርሐ-ግብር አቴንዳንስ ሪፖርት (${progType})`,
        subtitleMeta: `<b>${isEn ? 'Program:' : 'መርሐ-ግብር፦'}</b> ${progType} &nbsp;|&nbsp; <b>${isEn ? 'Class:' : 'ክፍል፦'}</b> ${clsFilter} &nbsp;|&nbsp; <b>${isEn ? 'Period:' : 'የቀን ገደብ፦'}</b> ${fromEC} — ${toEC}`,
        body: summaryHtml + tbl.outerHTML
    });
    triggerPrint(docHtml);
}

function downloadProgramReportExcel() {
    if (!guardVisitorDownload('Program Attendance Report Excel')) return;
    const tbl = document.getElementById("progRepTable");
    if (!tbl) {
        showAlert(isEn ? "No data to export!" : "ለማውረድ ምንም መረጃ የለም!", "warning");
        return;
    }
    const progType = document.getElementById("progRepType")?.value || "ALL";
    let csv = "\ufeff" + `"Program Attendance Report - ${progType}"\n\n`;
    for (let row of tbl.rows) {
        let rData = [];
        for (let cell of row.cells) {
            let txt = (cell.innerText || cell.textContent || "").replace(/\r?\n|\r/g, " ").trim();
            rData.push(`"${txt.replace(/"/g, '""')}"`);
        }
        csv += rData.join(",") + "\n";
    }
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `Program_Attendance_${progType}_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

// Initial Data Loading on Window Ready (populates both Ethiopian and Gregorian dates)
window.addEventListener("load", async () => {
    let now = new Date();
    let todayEth = toEthiopianDateString(now);
    let todayGreg = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;

    if (document.getElementById("attDate")) document.getElementById("attDate").value = todayEth;
    if (document.getElementById("attDateGC")) document.getElementById("attDateGC").value = todayGreg;

    await loadStudentsData();
    await loadAttendanceRecords();
    await loadApprovedLeaves();
    calculateDashboardStats();
});
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
