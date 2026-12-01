<?php
/**
 * Wuludebrihan Sunday School Management System
 * Leave Requests & Attendance Excuse Center — Official Modern Ethiopian Orthodox Theme
 * 
 * Deeply integrates:
 * 1. Member Information (photo, class, department, phone, christian name, direct profile link)
 * 2. Multi-Program Selection (Education, Prayer, Hymns, Conferences, etc. - multiple at once)
 * 3. Attendance System (automatic leave marking filtered by selected programs, live attendance stats)
 * 4. Pure Ethiopian Calendar (E.C.) date pickers & calculation (Gregorian removed from UI)
 * 5. Live Leave Countdown & Automated HR/Admin Expiration Notifications
 */

require_once __DIR__ . '/app/config/bootstrap.php';
require_once __DIR__ . '/app/helpers/EthiopianCalendarHelper.php';

use App\Middleware\Auth;
use App\Config\Database;
use App\Helpers\EthiopianCalendarHelper;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');
$perms   = $_SESSION['permissions'] ?? [];
$canReview = $isAdmin || !empty($perms['leaves.approve']);

// HR officers need leaves.view permission
if (!$isAdmin && empty($perms['leaves.view'])) {
    header('Location: dashboard.php?error=forbidden');
    exit;
}

$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

// ── Overall Stats ────────────────────────────────────────────────────────────
$today = date('Y-m-d');
$stmt = $db->query("SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN status='PENDING'  THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN status='APPROVED' THEN 1 ELSE 0 END) AS approved,
    SUM(CASE WHEN status='REJECTED' THEN 1 ELSE 0 END) AS rejected
FROM leave_requests");
$stats = $stmt->fetch() ?: ['total'=>0, 'pending'=>0, 'approved'=>0, 'rejected'=>0];

// Active leaves today count
$activeTodayStmt = $db->prepare("
    SELECT COUNT(*) FROM leave_requests 
    WHERE status='APPROVED' 
      AND ((start_date_gc IS NOT NULL AND start_date_gc <= ? AND end_date_gc >= ?)
           OR (submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)))
");
$activeTodayStmt->execute([$today, $today]);
$activeTodayCount = (int)($activeTodayStmt->fetchColumn() ?: 0);

// Active leaves today list with days left
$activeTodayListStmt = $db->prepare("
    SELECT lr.*, m.full_name, m.christian_name, m.department, m.current_class, m.phone, m.photo_path
    FROM leave_requests lr
    JOIN members m ON m.id = lr.member_id
    WHERE lr.status = 'APPROVED'
      AND ((lr.start_date_gc IS NOT NULL AND lr.start_date_gc <= ? AND lr.end_date_gc >= ?)
           OR (lr.submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)))
    ORDER BY lr.start_date_gc DESC, m.full_name ASC
");
$activeTodayListStmt->execute([$today, $today]);
$activeLeavesToday = $activeTodayListStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// ── Fetch Program Types for Multi-Program Selector ───────────────────────────
$programTypes = $db->query("SELECT * FROM program_types WHERE is_active=1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
if (empty($programTypes)) {
    // Default fallback programs
    $programTypes = [
        ['code' => 'STUDIES',    'name_amharic' => 'ትምህርት',   'name_english' => 'Education / Studies'],
        ['code' => 'PRAYER',     'name_amharic' => 'ፀሎት',     'name_english' => 'Prayer Session'],
        ['code' => 'HYMNS',      'name_amharic' => 'መዝሙር',    'name_english' => 'Hymn / Choir'],
        ['code' => 'CONFERENCE', 'name_amharic' => 'ልዩ ጉባኤ',  'name_english' => 'Special Conference'],
        ['code' => 'TSEWA',      'name_amharic' => 'ጽዋ',      'name_english' => 'Tsewa / Fasting']
    ];
}

// ── Fetch Leaves Joined with Member & Attendance Summary ─────────────────────
$stmt2 = $db->query("SELECT 
        lr.*,
        m.full_name AS member_name,
        m.christian_name,
        m.department AS member_dept,
        m.current_class,
        m.phone AS member_phone,
        m.gender AS member_gender,
        m.photo_path,
        m.status AS member_status,
        COALESCE(att.total_marked, 0) AS total_marked,
        COALESCE(att.total_present, 0) AS total_present,
        COALESCE(att.total_absent, 0) AS total_absent,
        COALESCE(att.total_leave, 0) AS total_leave,
        COALESCE(att.attendance_rate, 0) AS attendance_rate,
        COALESCE(att.consecutive_absences, 0) AS consecutive_absences,
        COALESCE(att.engagement_level, 'None') AS engagement_level
    FROM leave_requests lr
    LEFT JOIN members m ON m.id = lr.member_id
    LEFT JOIN attendance_summary att ON att.member_id = lr.member_id
    ORDER BY FIELD(lr.status,'PENDING','APPROVED','REJECTED'), lr.submitted_at DESC");
$leaves = $stmt2->fetchAll(PDO::FETCH_ASSOC) ?: [];

// ── Active Members with Attendance Stats for Modal ────────────────────────────
$mStmt = $db->query("SELECT 
        m.id, m.full_name, m.christian_name, m.department, m.current_class, m.phone, m.photo_path, m.gender,
        COALESCE(att.total_marked, 0) AS total_marked,
        COALESCE(att.total_present, 0) AS total_present,
        COALESCE(att.total_absent, 0) AS total_absent,
        COALESCE(att.total_leave, 0) AS total_leave,
        COALESCE(att.attendance_rate, 0) AS attendance_rate,
        COALESCE(att.consecutive_absences, 0) AS consecutive_absences
    FROM members m
    LEFT JOIN attendance_summary att ON att.member_id = m.id
    WHERE m.status='Active' 
    ORDER BY m.full_name ASC");
$activeMembers = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$leaveTypes = [
    'የሕክምና ፈቃድ'           => ['en' => 'Medical Leave',         'am' => 'የሕክምና ፈቃድ',        'icon' => 'bi-hospital-fill',     'color' => '#dc3545'],
    'የትምህርት እና ፈተና ፈቃድ'    => ['en' => 'Academic Leave',        'am' => 'የትምህርት እና ፈተና ፈቃድ',   'icon' => 'bi-mortarboard-fill',  'color' => '#0d6efd'],
    'የጉዞ እና የቤተሰብ ጉዳይ'    => ['en' => 'Travel / Family',       'am' => 'የጉዞ እና የቤተሰብ ጉዳይ',   'icon' => 'bi-airplane-fill',     'color' => '#6f42c1'],
    'የሥራ ዝውውር / እረፍት'      => ['en' => 'Work / Personal Leave', 'am' => 'የሥራ ዝውውር / እረፍት',     'icon' => 'bi-briefcase-fill',    'color' => '#d97706'],
    'የጋብቻ / ወሊድ ፈቃድ'       => ['en' => 'Marriage / Maternity',  'am' => 'የጋብቻ / ወሊድ ፈቃድ',      'icon' => 'bi-heart-fill',        'color' => '#d63384'],
];

$leaveTypeInfo = function ($value) use ($isEn, $leaveTypes) {
    if (isset($leaveTypes[$value])) {
        return [
            'label' => $isEn ? $leaveTypes[$value]['en'] : $leaveTypes[$value]['am'],
            'icon'  => $leaveTypes[$value]['icon'],
            'color' => $leaveTypes[$value]['color']
        ];
    }
    return ['label' => $value, 'icon' => 'bi-calendar-check', 'color' => '#4b5563'];
};

// Avatar Initials Helper
function getMemberInitials($fullName, $gender = 'Male') {
    $name = trim((string)$fullName);
    if (!$name) return ($gender === 'Female') ? '👩' : '🧑';
    $parts = preg_split('/\s+/u', $name);
    if (count($parts) >= 2) {
        $c1 = mb_substr($parts[0], 0, 1, 'UTF-8');
        $c2 = mb_substr($parts[1], 0, 1, 'UTF-8');
        return $c1 . $c2;
    }
    return mb_substr($parts[0], 0, 2, 'UTF-8');
}

// Current Ethiopian Date for Initial Values
$currEth = EthiopianCalendarHelper::getCurrentEthDate();

$pageVars = [
    'title'      => $isEn ? 'Leave Requests & Attendance Excuse Center' : 'Leave Requests — የአባላት ፈቃዶች እና አቴንዳንስ',
    'activePage' => 'leaves',
];
include APP_DIR . '/views/layout.php';
?>

<!-- CDNs: Bootstrap Icons, Google Fonts, and SheetJS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js">
// Open Edit Leave Modal & Prepopulate Data
async function openEditLeaveModal(id) {
    try {
        const res = await fetch(`api/leaves.php?action=get&id=${encodeURIComponent(id)}`);
        const json = await res.json();
        if (!json.success || !json.data) {
            alert(json.message || t('Failed to load leave details.', 'የፈቃዱን ዝርዝር መጫን አልተቻለም'));
            return;
        }

        const l = json.data.leave;
        const progs = json.data.programs_arr || ['ALL'];

        document.getElementById('editLeaveId').value = l.id;
        document.getElementById('editLeaveIdBadge').innerText = l.id;
        document.getElementById('editMemberName').innerText = `${l.member_name} ${l.christian_name ? '(' + l.christian_name + ')' : ''}`;
        document.getElementById('editMemberMeta').innerText = `ID: ${l.member_id} • ${l.current_class || 'No Class'} • ${l.department || 'No Dept'} • 📞 ${l.phone || 'No Phone'}`;

        const av = document.getElementById('editMemberAvatar');
        if (l.photo_path) {
            av.innerHTML = `<img src="${l.photo_path}" alt="Photo">`;
        } else {
            av.innerText = (l.member_name || 'MB').substring(0, 2);
        }

        document.getElementById('editLeaveType').value = l.leave_type;
        document.getElementById('editLeaveDays').value = l.num_days || 1;
        document.getElementById('editLeaveReason').value = l.reason || '';

        // Check/uncheck programs
        document.querySelectorAll('input[name="edit_programs[]"]').forEach(chk => {
            if (progs.includes('ALL') || progs.includes(chk.value)) {
                chk.checked = true;
            } else {
                chk.checked = false;
            }
        });

        // Parse start date in Ethiopic from start_date_gc or use converter
        if (l.start_date_gc) {
            const parts = l.start_date_gc.split('-');
            if (parts.length === 3) {
                const sEth = EthCal.jdnToEthiopic(EthCal.ethiopicToJDN(2019, 1, 1)); // fallback
                // Calculate from GC to Eth
                const gY = parseInt(parts[0]), gM = parseInt(parts[1]), gD = parseInt(parts[2]);
                const a = Math.floor((14 - gM) / 12);
                const y = gY + 4800 - a;
                const m = gM + 12 * a - 3;
                const jdn = gD + Math.floor((153 * m + 2) / 5) + 365 * y + Math.floor(y / 4) - Math.floor(y / 100) + Math.floor(y / 400) - 32045;
                const ethStart = EthCal.jdnToEthiopic(jdn);

                document.getElementById('editStartEthYear').value = ethStart.year;
                document.getElementById('editStartEthMonth').value = ethStart.month;
                document.getElementById('editStartEthDay').value = ethStart.day;
            }
        }

        calculateEditEthEndDate();

        const modalEl = document.getElementById('editLeaveModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

    } catch (e) {
        console.error(e);
        alert(t('Network error loading leave details.', 'የመረብ ስህተት ተፈጥሯል'));
    }
}

// Toggle edit programs
function toggleAllEditPrograms() {
    const checkboxes = document.querySelectorAll('input[name="edit_programs[]"]');
    const allChecked = Array.from(checkboxes).every(c => c.checked);
    checkboxes.forEach(c => c.checked = !allChecked);
}

// Calculate Edit Ethiopian End Date automatically
function calculateEditEthEndDate() {
    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;
    const days   = parseInt(document.getElementById('editLeaveDays').value) || 1;

    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    document.getElementById('editStartEthPreview').innerText = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;

    const endEth = EthCal.addDays(sYear, sMonth, sDay, Math.max(1, days));

    document.getElementById('editEndEthYear').value = endEth.year;
    document.getElementById('editEndEthMonth').value = endEth.month;
    document.getElementById('editEndEthDay').value = endEth.day;

    const eMonthName = EthCal.monthsAm[endEth.month - 1] || '';
    document.getElementById('editEndEthPreview').innerText = `${eMonthName} ${endEth.day} ቀን ${endEth.year} ዓ.ም`;
}

// When manual adjustments are made to return date in Edit Modal
function onEditEndEthDateManuallyChanged() {
    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('editEndEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('editEndEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('editEndEthDay').value) || sDay;

    const diff = EthCal.diffDays(sYear, sMonth, sDay, eYear, eMonth, eDay);
    if (diff > 0) {
        document.getElementById('editLeaveDays').value = diff;
        const eMonthName = EthCal.monthsAm[eMonth - 1] || '';
        document.getElementById('editEndEthPreview').innerText = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;
    }
}

// Submit Edit Leave Request
function submitEditLeave(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitEditLeave');
    btn.disabled = true;

    const id = document.getElementById('editLeaveId').value;
    const selectedProgs = [];
    document.querySelectorAll('input[name="edit_programs[]"]:checked').forEach(c => {
        selectedProgs.push(c.value);
    });

    if (selectedProgs.length === 0) {
        alert(t('Please select at least one program.', 'እባክዎ ቢያንስ አንድ መርሃ-ግብር ይምረጡ'));
        btn.disabled = false;
        return;
    }

    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('editEndEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('editEndEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('editEndEthDay').value) || sDay;

    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    const eMonthName = EthCal.monthsAm[eMonth - 1] || '';

    const startEthStr = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;
    const endEthStr   = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;

    const startGcObj = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(sYear, sMonth, sDay));
    const endGcObj   = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(eYear, eMonth, eDay));

    const payload = {
        id: id,
        leave_type: document.getElementById('editLeaveType').value,
        num_days: parseInt(document.getElementById('editLeaveDays').value) || 1,
        programs: selectedProgs,
        start_date_eth: startEthStr,
        end_date_eth: endEthStr,
        start_date_gc: startGcObj.formatted,
        end_date_gc: endGcObj.formatted,
        start_eth_year: sYear,
        start_eth_month: sMonth,
        start_eth_day: sDay,
        end_eth_year: eYear,
        end_eth_month: eMonth,
        end_eth_day: eDay,
        reason: document.getElementById('editLeaveReason').value.trim()
    };

    fetch('api/leaves.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Leave request updated successfully!', 'የፈቃድ ጥያቄው መረጃ በተሳካ ሁኔታ ተሻሽሏል!'));
            location.reload();
        } else {
            alert(d.message || t('Update failed.', 'ማሻሻል አልተቻለም'));
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert(t('Network error.', 'የመረብ ስህተት'));
        btn.disabled = false;
    });
}

// Delete Leave Request
function deleteLeave(id) {
    if (!confirm(t('Are you sure you want to delete this leave request? If approved, linked attendance records will be restored.', 'እርግጠኛ ነዎት ይህንን የፈቃድ ጥያቄ መሰረዝ ይፈልጋሉ? የጸደቀ ፈቃድ ከሆነ የተያያዙት የአቴንዳንስ መዝገቦች ወደ ቀድሞ ሁኔታቸው ይመለሳሉ።'))) {
        return;
    }

    fetch('api/leaves.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Leave request deleted successfully!', 'የፈቃድ ጥያቄው በተሳካ ሁኔታ ተሰርዟል!'));
            location.reload();
        } else {
            alert(d.message || t('Delete failed.', 'መሰረዝ አልተቻለም'));
        }
    })
    .catch(() => alert(t('Network error.', 'የመረብ ስህተት')));
}

</script>

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & ENHANCED LEAVES STYLES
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
    --wb-gold: #c59b27;
}

body, .main-content {
    font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif !important;
}

/* Header */
.leaves-header-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}
.leaves-title-wrap h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
}
.leaves-title-wrap p {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.leaves-header-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

/* Buttons */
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
    font-size: 13px;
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
    font-size: 13px;
}
.btn-wb-primary:hover {
    background-color: var(--wb-secondary-hover);
    color: #ffffff;
    box-shadow: 0 3px 8px rgba(139, 69, 19, 0.3);
}
.btn-wb-outline {
    background-color: #ffffff;
    border: 1px solid var(--wb-border);
    color: var(--wb-accent);
    font-weight: 600;
    border-radius: 8px;
    padding: 8px 14px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13px;
}
.btn-wb-outline:hover {
    background-color: var(--wb-light);
    border-color: #d4b574;
    color: var(--wb-secondary);
}

/* 5 KPI Cards */
.leaves-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.kpi-card {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 6px rgba(93, 64, 55, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(93, 64, 55, 0.08);
}
.kpi-label {
    font-size: 12.5px;
    color: #7b6f63;
    font-weight: 600;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.kpi-val {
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
}

/* Active Leaves Banner */
.active-leaves-banner {
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-left: 5px solid #d97706;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 24px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.active-leaves-banner .title {
    font-weight: 700;
    font-size: 14.5px;
    color: #92400e;
    display: flex;
    align-items: center;
    gap: 8px;
}
.active-leaves-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 6px;
}
.active-chip {
    background: #ffffff;
    border: 1px solid #fcd34d;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 600;
    color: #78350f;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Table Card */
.leaves-table-wrap {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(93, 64, 55, 0.04);
    margin-bottom: 24px;
}
.leaves-table-topbar {
    padding: 14px 20px;
    border-bottom: 1px solid var(--wb-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #fdfbf7;
    flex-wrap: wrap;
    gap: 12px;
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
.table-wb td {
    padding: 12px 16px;
}

/* Member Column Display */
.member-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}
.member-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: var(--wb-primary);
    color: var(--wb-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
    flex-shrink: 0;
    overflow: hidden;
    border: 1px solid #d4b574;
}
.member-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.member-name-link {
    font-weight: 700;
    color: var(--wb-accent);
    text-decoration: none;
    font-size: 13.5px;
}
.member-name-link:hover {
    color: var(--wb-secondary);
    text-decoration: underline;
}
.member-meta-line {
    font-size: 11.5px;
    color: #6b5744;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 2px;
}
.badge-wb-id {
    font-family: monospace;
    font-weight: 700;
    background: #f1ebd8;
    color: var(--wb-accent);
    border: 1px solid #e1d3b2;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 11px;
}

/* Attendance cell inside table */
.att-stat-cell {
    font-size: 12px;
}
.att-rate-badge {
    padding: 3px 8px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 11px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.att-rate-high { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.att-rate-med  { background-color: #fef9c3; color: #854d0e; border: 1px solid #fef08a; }
.att-rate-low  { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

.att-counts-mini {
    display: flex;
    gap: 6px;
    font-size: 11px;
    color: #666;
    margin-top: 2px;
}

/* Status Badges */
.badge-pending {
    background-color: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.badge-approved {
    background-color: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.badge-rejected {
    background-color: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

/* Program Multi-Select Badges */
.prog-chip {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 12px;
    font-size: 10.5px;
    font-weight: 600;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    margin-right: 3px;
    margin-bottom: 2px;
}
.prog-chip.all {
    background: #f0fdf4;
    color: #15803d;
    border-color: #bbf7d0;
}

/* Countdown Badges */
.countdown-badge-active {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.countdown-badge-ended {
    background: #f3f4f6;
    color: #4b5563;
    border: 1px solid #e5e7eb;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.countdown-badge-upcoming {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Program Selector Grid in Modal */
.prog-select-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 8px;
}
.prog-check-card {
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 7px 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    background: #ffffff;
    transition: all 0.15s ease;
    user-select: none;
}
.prog-check-card:hover {
    border-color: var(--wb-secondary);
    background: #fdfaf3;
}
.prog-check-card input[type="checkbox"]:checked + label {
    font-weight: 700;
    color: var(--wb-secondary);
}
.prog-check-card:has(input[type="checkbox"]:checked) {
    border-color: var(--wb-secondary);
    background: #fff8f0;
}

/* Ethiopian Date Picker Boxes */
.eth-date-box {
    background: #faf7f0;
    border: 1px solid #e1d3b2;
    border-radius: 10px;
    padding: 10px 12px;
}
.eth-date-label {
    font-size: 11.5px;
    font-weight: 700;
    color: var(--wb-accent);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 5px;
}

/* Empty State Box */
.wb-empty-box {
    padding: 48px 24px;
    text-align: center;
    background-color: #ffffff;
}
.wb-empty-icon {
    font-size: 42px;
    color: #c5b59b;
    margin-bottom: 12px;
}

/* Modal Live Member Preview */
.member-preview-card {
    background: #faf7f0;
    border: 1px solid #e8dec8;
    border-radius: 10px;
    padding: 12px 16px;
    margin-top: 10px;
    display: flex;
    align-items: center;
    gap: 14px;
}
</style>

<div class="container-fluid py-3 px-4">
    <!-- Header Bar -->
    <div class="leaves-header-bar">
        <div class="leaves-title-wrap">
            <h2>
                <i class="bi bi-calendar-heart text-secondary me-2"></i>
                <span><?php echo $isEn ? 'Leave Requests & Attendance Excuse Center' : 'የአባላት ፈቃዶች እና አቴንዳንስ ማስተባበሪያ'; ?></span>
            </h2>
            <p><?php echo $isEn ? 'Manage member leave requests across multiple programs (Education, Prayer, etc.) with automatic attendance sync & Ethiopian calendar' : 'የአባላትን የፈቃድ ጥያቄዎች ለተለያዩ መርሃ-ግብሮች (ትምህርት፣ ፀሎት፣ ወዘተ) በኢትዮጵያ ዘመን አቆጣጠር መመዝገብና ከአቴንዳንስ ጋር ማገናኘት'; ?></p>
        </div>
        <div class="leaves-header-actions">
            <button type="button" class="btn-wb-gold" onclick="exportLeavesToExcel()">
                <i class="bi bi-file-earmark-excel-fill"></i> <span><?php echo $isEn ? 'Export Leaves (Excel)' : 'በExcel አውርድ'; ?></span>
            </button>
            <button type="button" class="btn-wb-outline" onclick="triggerExpiredCheck()">
                <i class="bi bi-bell-fill text-warning"></i> <span><?php echo $isEn ? 'Check Expired Leaves' : 'ያለቁ ፈቃዶችን አረጋግጥ'; ?></span>
            </button>
            <button type="button" class="btn-wb-primary" onclick="openNewLeaveModal()">
                <i class="bi bi-plus-circle-fill"></i> <span><?php echo $isEn ? '+ New Leave Request' : '+ አዲስ የፈቃድ ጥያቄ'; ?></span>
            </button>
        </div>
    </div>

    <!-- 5 KPI Cards -->
    <div class="leaves-kpi-grid">
        <div class="card-wb kpi-card">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Total Leave Requests' : 'ጠቅላላ የፈቃድ ጥያቄዎች'; ?></div>
                <div class="kpi-val"><?php echo (int)($stats['total'] ?? 0); ?></div>
            </div>
            <div class="kpi-icon" style="background: var(--wb-primary-light); color: var(--wb-secondary);">
                <i class="bi bi-calendar2-week-fill"></i>
            </div>
        </div>

        <div class="card-wb kpi-card">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Pending Approvals' : 'በመጠባበቅ ላይ (Pending)'; ?></div>
                <div class="kpi-val text-warning" style="color: #d97706 !important;"><?php echo (int)($stats['pending'] ?? 0); ?></div>
            </div>
            <div class="kpi-icon" style="background: #fff3cd; color: #856404;">
                <i class="bi bi-hourglass-split"></i>
            </div>
        </div>

        <div class="card-wb kpi-card">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Approved Leaves' : 'የጸደቁ ፈቃዶች (Approved)'; ?></div>
                <div class="kpi-val text-success" style="color: #198754;"><?php echo (int)($stats['approved'] ?? 0); ?></div>
            </div>
            <div class="kpi-icon" style="background: #d4edda; color: #155724;">
                <i class="bi bi-check-circle-fill"></i>
            </div>
        </div>

        <div class="card-wb kpi-card">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Rejected Requests' : 'ውድቅ የተደረጉ (Rejected)'; ?></div>
                <div class="kpi-val text-danger" style="color: #dc3545;"><?php echo (int)($stats['rejected'] ?? 0); ?></div>
            </div>
            <div class="kpi-icon" style="background: #f8d7da; color: #721c24;">
                <i class="bi bi-x-circle-fill"></i>
            </div>
        </div>

        <div class="card-wb kpi-card">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Active Leaves Today' : 'ዛሬ ፈቃድ ላይ ያሉ'; ?></div>
                <div class="kpi-val text-primary" style="color: #b45309 !important;"><?php echo $activeTodayCount; ?></div>
            </div>
            <div class="kpi-icon" style="background: #fef3c7; color: #b45309;">
                <i class="bi bi-person-walking"></i>
            </div>
        </div>
    </div>

    <!-- Active Leaves Today Banner with Countdown Badge -->
    <?php if (!empty($activeLeavesToday)): ?>
        <div class="active-leaves-banner">
            <div>
                <div class="title">
                    <i class="bi bi-person-fill-exclamation fs-5"></i>
                    <span><?php echo $isEn ? "Members On Approved Leave Today ({$activeTodayCount} Members)" : "ዛሬ በተፈቀደ ፈቃድ ላይ ያሉ አባላት ({$activeTodayCount} አባላት) — የቀናት ቆጣሪ"; ?></span>
                </div>
                <div class="active-leaves-chips">
                    <?php foreach ($activeLeavesToday as $al): 
                        $endGc = $al['end_date_gc'];
                        $daysLeft = $endGc ? max(0, (int)ceil((strtotime($endGc) - strtotime($today)) / 86400)) : 0;
                    ?>
                        <div class="active-chip">
                            <span class="badge-wb-id"><?php echo htmlspecialchars($al['member_id']); ?></span>
                            <a href="member-profile.php?id=<?php echo urlencode($al['member_id']); ?>" class="text-decoration-none text-dark fw-bold">
                                <?php echo htmlspecialchars($al['full_name']); ?>
                            </a>
                            <span class="text-muted small">(<?php echo htmlspecialchars($al['leave_type']); ?>)</span>
                            <span class="badge bg-warning text-dark border ms-1">
                                <i class="bi bi-hourglass-bottom me-1"></i><?php echo $daysLeft; ?> <?php echo $isEn ? 'days left' : 'ቀናት ቀሩት'; ?>
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-secondary p-0 px-1 border-0" onclick="viewMemberAttendance('<?php echo htmlspecialchars($al['member_id']); ?>')" title="View Attendance">
                                <i class="bi bi-calendar2-check text-success"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <a href="attendance.php" class="btn btn-sm btn-warning fw-bold text-nowrap">
                    <i class="bi bi-calendar2-check-fill me-1"></i> <?php echo $isEn ? 'Open Attendance Sheet' : 'ወደ አቴንዳንስ መዝገብ ሂድ'; ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Leaves Table Wrap -->
    <div class="leaves-table-wrap">
        <div class="leaves-table-topbar">
            <div style="font-weight: 700; color: var(--wb-accent); display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-card-checklist fs-5 text-secondary"></i>
                <span><?php echo $isEn ? 'Leave Requests Master Log (' . count($leaves) . ')' : 'የፈቃድ ጥያቄዎች እና የተማሪዎች ዝርዝር መዝገብ (' . count($leaves) . ')'; ?></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted fw-bold"><?php echo $isEn ? 'Filter Status:' : 'ሁኔታ አጣራ፡'; ?></span>
                <select class="form-select form-select-sm w-auto" id="leaveStatusFilter" onchange="filterLeaveRows(this.value)">
                    <option value="ALL"><?php echo $isEn ? 'All Statuses' : 'ሁሉም ሁኔታዎች'; ?></option>
                    <option value="PENDING"><?php echo $isEn ? 'Pending' : 'በመጠባበቅ ላይ (Pending)'; ?></option>
                    <option value="APPROVED"><?php echo $isEn ? 'Approved' : 'የጸደቁ (Approved)'; ?></option>
                    <option value="REJECTED"><?php echo $isEn ? 'Rejected' : 'ውድቅ የተደረጉ (Rejected)'; ?></option>
                </select>
            </div>
        </div>

        <?php if (empty($leaves)): ?>
            <div class="wb-empty-box">
                <div class="wb-empty-icon"><i class="bi bi-calendar2-x"></i></div>
                <h4 style="font-size: 16px; color: var(--wb-accent); margin-bottom: 6px;"><?php echo $isEn ? 'No leave requests recorded yet' : 'ምንም የተመዘገቡ የፈቃድ ጥያቄዎች የሉም'; ?></h4>
                <p style="font-size: 13px; color: #7b6f63; margin-bottom: 16px;"><?php echo $isEn ? 'Register an annual, academic, medical or personal leave request.' : 'የአባላትን የእረፍት፣ የትምህርት ወይም የሕክምና ፈቃድ ጥያቄ ለመመዝገብ ከታች ያለውን ቁልፍ ይጠቀሙ።'; ?></p>
                <button type="button" class="btn-wb-primary" onclick="openNewLeaveModal()">
                    <i class="bi bi-plus-circle-fill"></i> <span><?php echo $isEn ? '+ New Leave Request' : 'አዲስ የፈቃድ ጥያቄ መዝግብ'; ?></span>
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table-wb" id="leavesMasterTable">
                    <thead>
                        <tr>
                            <th><?php echo $isEn ? 'Leave ID' : 'መለያ (ID)'; ?></th>
                            <th><?php echo $isEn ? 'Member Information' : 'የአባል መረጃ (Member)'; ?></th>
                            <th><?php echo $isEn ? 'Programs Excused' : 'የተፈቀዱ መርሃ-ግብሮች'; ?></th>
                            <th><?php echo $isEn ? 'Attendance Status' : 'የአቴንዳንስ ሁኔታ'; ?></th>
                            <th><?php echo $isEn ? 'Leave Type' : 'የፈቃድ ዓይነት'; ?></th>
                            <th><?php echo $isEn ? 'Date (E.C.) & Days' : 'የፈቃድ ጊዜ (ኢ.ዓ)'; ?></th>
                            <th><?php echo $isEn ? 'Countdown / Status' : 'ቆጣሪ / ሁኔታ'; ?></th>
                            <th style="text-align: right;"><?php echo $isEn ? 'Actions' : 'ተግባራት'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaves as $l): 
                            $tInfo = $leaveTypeInfo($l['leave_type']);
                            $rate = (float)($l['attendance_rate'] ?? 0);
                            $rateClass = $rate >= 75 ? 'att-rate-high' : ($rate >= 50 ? 'att-rate-med' : 'att-rate-low');

                            // Calculate Countdown
                            $startGc = $l['start_date_gc'];
                            $endGc   = $l['end_date_gc'];
                            $countdownHtml = '';

                            if ($l['status'] === 'APPROVED' && $startGc && $endGc) {
                                if ($today >= $startGc && $today <= $endGc) {
                                    $remDays = max(0, (int)ceil((strtotime($endGc) - strtotime($today)) / 86400));
                                    $countdownHtml = '<span class="countdown-badge-active"><i class="bi bi-clock-history"></i> ' . $remDays . ' ' . ($isEn ? 'days left' : 'ቀናት ቀሩት') . '</span>';
                                } elseif ($today < $startGc) {
                                    $untilDays = max(1, (int)ceil((strtotime($startGc) - strtotime($today)) / 86400));
                                    $countdownHtml = '<span class="countdown-badge-upcoming"><i class="bi bi-hourglass-split"></i> ' . ($isEn ? "Starts in {$untilDays}d" : "ከ{$untilDays} ቀን በኋላ") . '</span>';
                                } else {
                                    $endedAgo = max(1, (int)floor((strtotime($today) - strtotime($endGc)) / 86400));
                                    $countdownHtml = '<span class="countdown-badge-ended"><i class="bi bi-check2-all"></i> ' . ($isEn ? "Ended {$endedAgo}d ago" : "ከ{$endedAgo} ቀን በፊት ያለቀ") . '</span>';
                                }
                            }

                            // Format Programs string
                            $progsRaw = $l['programs'] ?? 'ALL';
                            $progsList = ($progsRaw === 'ALL' || empty($progsRaw)) ? ['ALL'] : explode(',', $progsRaw);
                        ?>
                            <tr data-status="<?php echo htmlspecialchars($l['status']); ?>" data-member-id="<?php echo htmlspecialchars($l['member_id']); ?>">
                                <td>
                                    <span class="badge-wb-id"><?php echo htmlspecialchars(substr($l['id'], 0, 14)); ?></span>
                                    <div class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                        <?php echo date('M d, Y', strtotime($l['submitted_at'])); ?>
                                    </div>
                                </td>

                                <!-- Member Info Column -->
                                <td>
                                    <div class="member-cell">
                                        <div class="member-avatar">
                                            <?php if (!empty($l['photo_path'])): ?>
                                                <img src="<?php echo htmlspecialchars($l['photo_path']); ?>" alt="Photo" onerror="this.parentElement.innerHTML='<?php echo getMemberInitials($l['member_name'], $l['member_gender'] ?? 'Male'); ?>'">
                                            <?php else: ?>
                                                <?php echo getMemberInitials($l['member_name'], $l['member_gender'] ?? 'Male'); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="member-profile.php?id=<?php echo urlencode($l['member_id']); ?>" class="member-name-link" title="<?php echo $isEn ? 'View Profile' : 'ግለ-ታሪክ እይ'; ?>">
                                                <?php echo htmlspecialchars($l['member_name'] ?? $l['member_id']); ?>
                                            </a>
                                            <?php if (!empty($l['christian_name'])): ?>
                                                <span style="font-size: 11.5px; color: var(--wb-secondary); font-weight: 600;">(<?php echo htmlspecialchars($l['christian_name']); ?>)</span>
                                            <?php endif; ?>
                                            <div class="member-meta-line">
                                                <span class="badge bg-light text-dark border px-1"><?php echo htmlspecialchars($l['member_id']); ?></span>
                                                <span>• <?php echo htmlspecialchars($l['current_class'] ?? '—'); ?></span>
                                                <span>• <?php echo htmlspecialchars($l['member_dept'] ?? $l['department'] ?? '—'); ?></span>
                                                <?php if (!empty($l['member_phone'])): ?>
                                                    <span>• <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($l['member_phone']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Excused Programs Column -->
                                <td>
                                    <?php if (in_array('ALL', $progsList)): ?>
                                        <span class="prog-chip all"><i class="bi bi-stars me-1"></i><?php echo $isEn ? 'All Programs' : 'ሁሉም መርሃ-ግብራት'; ?></span>
                                    <?php else: ?>
                                        <?php foreach ($progsList as $pItem): ?>
                                            <span class="prog-chip"><?php echo htmlspecialchars(trim($pItem)); ?></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>

                                <!-- Attendance Integration Column -->
                                <td>
                                    <div class="att-stat-cell">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="att-rate-badge <?php echo $rateClass; ?>">
                                                <i class="bi bi-pie-chart-fill"></i> <?php echo number_format($rate, 1); ?>%
                                            </span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary p-0 px-2 py-0 border-0" onclick="viewMemberAttendance('<?php echo htmlspecialchars($l['member_id']); ?>')" title="<?php echo $isEn ? 'View Full Attendance History' : 'የተሟላ አቴንዳንስ ታሪክ እይ'; ?>" style="font-size: 12px; color: var(--wb-secondary);">
                                                <i class="bi bi-clock-history me-1"></i><?php echo $isEn ? 'History' : 'ታሪክ'; ?>
                                            </button>
                                        </div>
                                        <div class="att-counts-mini">
                                            <span title="Present" class="text-success fw-bold">P: <?php echo (int)$l['total_present']; ?></span>
                                            <span title="Leave" class="text-warning fw-bold" style="color:#d97706 !important;">L: <?php echo (int)$l['total_leave']; ?></span>
                                            <span title="Absent" class="text-danger fw-bold">A: <?php echo (int)$l['total_absent']; ?></span>
                                            <span title="Total Sessions">(<?php echo (int)$l['total_marked']; ?> <?php echo $isEn ? 'Sessions' : 'ክፍለ-ጊዜ'; ?>)</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Leave Type -->
                                <td>
                                    <span class="badge border" style="background-color: #ffffff; color: <?php echo $tInfo['color']; ?>; border-color: <?php echo $tInfo['color']; ?> !important; font-size: 12px; font-weight: 600;">
                                        <i class="bi <?php echo $tInfo['icon']; ?> me-1"></i>
                                        <?php echo htmlspecialchars($tInfo['label']); ?>
                                    </span>
                                </td>

                                <!-- Dates (E.C. Only) & Days -->
                                <td>
                                    <div style="font-size: 12.5px; font-weight: 600; color: #333;">
                                        <i class="bi bi-calendar3 me-1 text-muted"></i>
                                        <?php echo htmlspecialchars($l['start_date_eth'] ?: '—'); ?> — <?php echo htmlspecialchars($l['end_date_eth'] ?: '—'); ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="badge bg-secondary-subtle text-dark border px-2" style="font-size: 11px;">
                                            <?php echo (int)($l['num_days'] ?? 0); ?> <?php echo $isEn ? 'Days' : 'ቀናት'; ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Countdown & Status -->
                                <td>
                                    <?php if ($l['status'] === 'PENDING'): ?>
                                        <span class="badge-pending"><i class="bi bi-hourglass-split"></i> <?php echo $isEn ? 'Pending' : 'በመጠባበቅ ላይ'; ?></span>
                                    <?php elseif ($l['status'] === 'APPROVED'): ?>
                                        <span class="badge-approved"><i class="bi bi-check-circle-fill"></i> <?php echo $isEn ? 'Approved' : 'ጸድቋል'; ?></span>
                                        <div class="mt-1"><?php echo $countdownHtml; ?></div>
                                    <?php else: ?>
                                        <span class="badge-rejected"><i class="bi bi-x-circle-fill"></i> <?php echo $isEn ? 'Rejected' : 'ውድቅ ተደርጓል'; ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Action Column -->
                                <td style="text-align: right;">
                                    <div class="d-flex gap-1 justify-content-end align-items-center">
                                        <!-- View Profile button -->
                                        <a href="member-profile.php?id=<?php echo urlencode($l['member_id']); ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="<?php echo $isEn ? 'Member Profile' : 'የአባል ግለ-ታሪክ'; ?>">
                                            <i class="bi bi-person-bounding-box"></i>
                                        </a>

                                        <!-- Attendance history button -->
                                        <button type="button" class="btn btn-sm btn-outline-info py-1 px-2" onclick="viewMemberAttendance('<?php echo htmlspecialchars($l['member_id']); ?>')" title="<?php echo $isEn ? 'Attendance Details' : 'የአቴንዳንስ ዝርዝር'; ?>">
                                            <i class="bi bi-calendar2-check"></i>
                                        </button>

                                        <!-- Review buttons if pending -->
                                        <?php if ($canReview && $l['status'] === 'PENDING'): ?>
                                            <button type="button" class="btn btn-sm btn-success py-1 px-2" title="<?php echo $isEn ? 'Approve & Link to Attendance' : 'አጽድቅ እና ከአቴንዳንስ ጋር አገናኝ'; ?>" onclick="reviewLeave('<?php echo htmlspecialchars($l['id']); ?>', 'approve')">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger py-1 px-2" title="<?php echo $isEn ? 'Reject' : 'ውድቅ አድርግ'; ?>" onclick="reviewLeave('<?php echo htmlspecialchars($l['id']); ?>', 'reject')">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Sync attendance if approved -->
                                        <?php if ($isAdmin && $l['status'] === 'APPROVED'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2" title="<?php echo $isEn ? 'Re-sync Attendance' : 'አቴንዳንስን በድጋሚ አመሳክር'; ?>" onclick="syncLeaveAttendance('<?php echo htmlspecialchars($l['id']); ?>')">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Edit button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" title="<?php echo $isEn ? 'Edit Leave' : 'ፈቃድ አሻሽል'; ?>" onclick="openEditLeaveModal('<?php echo htmlspecialchars($l['id']); ?>')">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <!-- Delete button -->
                                        <?php if ($isAdmin || !empty($perms['leaves.approve'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" title="<?php echo $isEn ? 'Delete Leave' : 'ፈቃድ ሰርዝ'; ?>" onclick="deleteLeave('<?php echo htmlspecialchars($l['id']); ?>')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- =====================================================================
     MODAL 1: NEW LEAVE REQUEST MODAL (Multi-Program, E.C. Date Only)
====================================================================== -->
<div class="modal fade" id="newLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: var(--wb-primary-light); border-bottom: 2px solid var(--wb-primary);">
                <h6 class="modal-title fw-bold" style="color: var(--wb-accent);">
                    <i class="bi bi-calendar2-plus-fill me-2 text-secondary"></i>
                    <span><?php echo $isEn ? 'Submit Leave Request (Linked to Member & Attendance)' : 'አዲስ የፈቃድ ጥያቄ መመዝገቢያ (ከአባልና ከአቴንዳንስ ጋር የተገናኘ)'; ?></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="submitLeave(event)">
                <div class="modal-body p-4">
                    
                    <!-- Searchable Member Selection -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold">
                            <?php echo $isEn ? '1. Select Member (Search by Name, ID, or Phone) *' : '1. አባል ይምረጡ (በስም፣ በመለያ ቁጥር ወይም በስልክ ፈልግ) *'; ?>
                        </label>
                        <div class="input-group mb-2">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="memberSearchInput" class="form-control border-start-0" placeholder="<?php echo $isEn ? 'Type to filter member (e.g. WB-000001, Yohannes, 0911...)' : 'የአባል ስም፣ መለያ ቁጥር ወይም ስልክ ይተይቡ...'; ?>" oninput="filterModalMembers(this.value)">
                        </div>
                        <select id="leaveMember" class="form-select" required size="4" onchange="onModalMemberSelected(this.value)">
                            <option value="" disabled selected><?php echo $isEn ? '— Select member from list below —' : '— ከአባላት ዝርዝር ውስጥ ይምረጡ —'; ?></option>
                            <?php foreach ($activeMembers as $m): ?>
                                <option value="<?php echo htmlspecialchars($m['id']); ?>" 
                                        data-name="<?php echo htmlspecialchars($m['full_name']); ?>"
                                        data-christian="<?php echo htmlspecialchars($m['christian_name'] ?? ''); ?>"
                                        data-dept="<?php echo htmlspecialchars($m['department'] ?? ''); ?>"
                                        data-class="<?php echo htmlspecialchars($m['current_class'] ?? ''); ?>"
                                        data-phone="<?php echo htmlspecialchars($m['phone'] ?? ''); ?>"
                                        data-photo="<?php echo htmlspecialchars($m['photo_path'] ?? ''); ?>"
                                        data-rate="<?php echo htmlspecialchars($m['attendance_rate']); ?>"
                                        data-marked="<?php echo (int)$m['total_marked']; ?>"
                                        data-present="<?php echo (int)$m['total_present']; ?>"
                                        data-absent="<?php echo (int)$m['total_absent']; ?>"
                                        data-leave="<?php echo (int)$m['total_leave']; ?>"
                                        data-consecutive="<?php echo (int)$m['consecutive_absences']; ?>"
                                        data-gender="<?php echo htmlspecialchars($m['gender'] ?? 'Male'); ?>">
                                    <?php echo htmlspecialchars($m['id']) . ' — ' . htmlspecialchars($m['full_name']) . (!empty($m['christian_name']) ? ' (' . htmlspecialchars($m['christian_name']) . ')' : '') . ' • ' . htmlspecialchars($m['current_class'] ?? '') . ' [' . htmlspecialchars($m['attendance_rate']) . '% Attended]'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Live Member Preview Card (Hidden until selected) -->
                    <div id="modalMemberPreview" class="member-preview-card" style="display:none;">
                        <div class="member-avatar" id="prevAvatar" style="width:52px; height:52px; font-size:18px;"></div>
                        <div style="flex:1;">
                            <div class="d-flex align-items-center justify-content-between">
                                <h6 class="fw-bold mb-0" id="prevName" style="color:var(--wb-secondary);"></h6>
                                <span class="badge-wb-id" id="prevId"></span>
                            </div>
                            <div class="text-muted small" id="prevMeta" style="margin-top:2px;"></div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <span class="badge bg-success-subtle text-success border" id="prevRate"></span>
                                <span class="badge bg-light text-dark border" id="prevPresent"></span>
                                <span class="badge bg-light text-dark border" id="prevAbsent"></span>
                                <span class="badge bg-warning-subtle text-warning border" id="prevLeaves"></span>
                                <span class="badge bg-danger-subtle text-danger border" id="prevConsecutive" style="display:none;"></span>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- 2. Multi-Program Selector (Education, Prayer, etc.) -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">
                                <i class="bi bi-collection-fill me-1 text-secondary"></i>
                                <?php echo $isEn ? '2. Excused Programs (Select Multiple Programs at Once) *' : '2. የተፈቀዱ መርሃ-ግብሮች (በአንድ ጊዜ ለብዙ ፕሮግራሞች ይምረጡ) *'; ?>
                            </label>
                            <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 small fw-bold" onclick="toggleAllPrograms()">
                                <?php echo $isEn ? 'Select / Deselect All' : 'ሁሉንም ምረጥ / ሰርዝ'; ?>
                            </button>
                        </div>
                        <div class="prog-select-grid" id="progSelectGrid">
                            <?php foreach ($programTypes as $pt): 
                                $pName = $isEn ? ($pt['name_english'] ?? $pt['code']) : ($pt['name_amharic'] ?? $pt['code']);
                            ?>
                                <div class="prog-check-card" onclick="toggleProgCheckbox(this)">
                                    <input type="checkbox" name="programs[]" value="<?php echo htmlspecialchars($pt['name_amharic'] ?? $pt['code']); ?>" id="prog_<?php echo htmlspecialchars($pt['code']); ?>" checked class="form-check-input mt-0">
                                    <label for="prog_<?php echo htmlspecialchars($pt['code']); ?>" class="small mb-0 text-truncate" style="cursor:pointer; font-size:12px;">
                                        <?php echo htmlspecialchars($pName); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i>
                            <?php echo $isEn ? 'Leave will excuse this member specifically for the checked programs during attendance roll-calls.' : 'አባሉ በአቴንዳንስ ወቅት በተመረጡት መርሃ-ግብሮች ላይ ብቻ በፈቃድ (Leave) ይያዛል።'; ?>
                        </div>
                    </div>

                    <!-- 3. Leave Type & Days -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold"><?php echo $isEn ? '3. Leave Type *' : '3. የፈቃድ ዓይነት *'; ?></label>
                            <select id="leaveType" class="form-select" required>
                                <?php foreach ($leaveTypes as $value => $labels): ?>
                                    <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($isEn ? $labels['en'] : $labels['am']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold"><?php echo $isEn ? '4. Number of Days *' : '4. የቀናት ብዛት *'; ?></label>
                            <input type="number" id="leaveDays" class="form-control" min="1" max="180" required value="7" oninput="onLeaveDaysChange(this.value)">
                        </div>
                    </div>

                    <!-- 5. Ethiopian Calendar Date Pickers (GC Removed) -->
                    <div class="row g-3 mb-3">
                        <!-- Start Date (E.C.) -->
                        <div class="col-md-6">
                            <div class="eth-date-box">
                                <div class="eth-date-label">
                                    <i class="bi bi-calendar-event"></i>
                                    <span><?php echo $isEn ? '5. Start Date (E.C.) *' : '5. መጀመሪያ ቀን (የኢትዮጵያ ዘመን አቆጣጠር) *'; ?></span>
                                </div>
                                <div class="row g-1">
                                    <div class="col-5">
                                        <select id="startEthMonth" class="form-select form-select-sm" onchange="calculateEthEndDate()">
                                            <?php foreach (EthiopianCalendarHelper::$monthsAm as $mNum => $mAm): ?>
                                                <option value="<?php echo $mNum; ?>" <?php echo ($mNum == $currEth['month']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($isEn ? EthiopianCalendarHelper::$monthsEn[$mNum] : $mAm); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <select id="startEthDay" class="form-select form-select-sm" onchange="calculateEthEndDate()">
                                            <?php for ($d = 1; $d <= 30; $d++): ?>
                                                <option value="<?php echo $d; ?>" <?php echo ($d == $currEth['day']) ? 'selected' : ''; ?>><?php echo $d; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" id="startEthYear" class="form-control form-control-sm" value="<?php echo $currEth['year']; ?>" min="2000" max="2100" oninput="calculateEthEndDate()">
                                    </div>
                                </div>
                                <div class="text-muted small mt-1" id="startEthPreview" style="font-size:11px;">
                                    <?php echo htmlspecialchars($currEth['formatted_am']); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Return Date (E.C.) -->
                        <div class="col-md-6">
                            <div class="eth-date-box">
                                <div class="eth-date-label">
                                    <i class="bi bi-calendar-check"></i>
                                    <span><?php echo $isEn ? '6. Return Date (E.C.) *' : '6. መመለሻ ቀን (የኢትዮጵያ ዘመን አቆጣጠር) *'; ?></span>
                                </div>
                                <div class="row g-1">
                                    <div class="col-5">
                                        <select id="endEthMonth" class="form-select form-select-sm" onchange="onEndEthDateManuallyChanged()">
                                            <?php foreach (EthiopianCalendarHelper::$monthsAm as $mNum => $mAm): ?>
                                                <option value="<?php echo $mNum; ?>">
                                                    <?php echo htmlspecialchars($isEn ? EthiopianCalendarHelper::$monthsEn[$mNum] : $mAm); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <select id="endEthDay" class="form-select form-select-sm" onchange="onEndEthDateManuallyChanged()">
                                            <?php for ($d = 1; $d <= 30; $d++): ?>
                                                <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" id="endEthYear" class="form-control form-control-sm" value="<?php echo $currEth['year']; ?>" min="2000" max="2100" oninput="onEndEthDateManuallyChanged()">
                                    </div>
                                </div>
                                <div class="text-muted small mt-1" id="endEthPreview" style="font-size:11px;">
                                    —
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 7. Detailed Reason -->
                    <div class="mb-2">
                        <label class="form-label small fw-bold"><?php echo $isEn ? '7. Detailed Reason *' : '7. የፈቃዱ ዝርዝር ምክንያት *'; ?></label>
                        <textarea id="leaveReason" class="form-control" rows="3" required placeholder="<?php echo $isEn ? 'Explain why the member is taking leave...' : 'የፈቃዱን ዝርዝር ምክንያት እዚህ ያስገቡ...'; ?>"></textarea>
                    </div>

                    <!-- Notice about attendance link -->
                    <div class="alert alert-info py-2 px-3 mt-3 d-flex align-items-center gap-2" style="font-size:12px; border-radius:8px;">
                        <i class="bi bi-info-circle-fill text-info fs-5"></i>
                        <span><?php echo $isEn ? 'Attendance Link: When approved, this member will automatically be excused as "Leave" for the selected programs during this period, protecting their attendance record.' : 'የአቴንዳንስ ትስስር፡ ይህ ፈቃድ ሲጸድቅ አባሉ በተመረጡት መርሃ-ግብሮች ላይ በአቴንዳንስ መዝገብ በፈቃድ (Leave) ሁኔታ ይመዘገባል፤ የአቴንዳንስ ምጣኔው ይጠበቃል።'; ?></span>
                    </div>

                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
                    <button type="submit" class="btn btn-sm btn-wb-primary fw-bold px-3" id="btnSubmitLeave">
                        <i class="bi bi-send-fill me-1"></i> <span><?php echo $isEn ? 'Submit & Link Request' : 'ጥያቄውን መዝግብ'; ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================================================================
     MODAL 1B: EDIT LEAVE REQUEST MODAL (Ethiopian Calendar & Programs)
====================================================================== -->
<div class="modal fade" id="editLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: #fdfaf3; border-bottom: 2px solid var(--wb-secondary);">
                <h6 class="modal-title fw-bold" style="color: var(--wb-accent);">
                    <i class="bi bi-pencil-square me-2 text-secondary"></i>
                    <span><?php echo $isEn ? 'Edit Leave Request' : 'የፈቃድ ጥያቄ ማሻሻያ'; ?></span>
                    <span class="badge bg-secondary-subtle text-dark border ms-2" id="editLeaveIdBadge" style="font-size:11px;"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="submitEditLeave(event)">
                <input type="hidden" id="editLeaveId">
                <div class="modal-body p-4">
                    
                    <!-- Member Info Banner (Read Only) -->
                    <div class="p-3 mb-3 border rounded bg-light d-flex align-items-center gap-3">
                        <div class="member-avatar" id="editMemberAvatar" style="width:44px; height:44px;"></div>
                        <div>
                            <div class="fw-bold text-dark fs-6" id="editMemberName"></div>
                            <div class="text-muted small" id="editMemberMeta"></div>
                        </div>
                    </div>

                    <!-- Excused Programs Multi-Select -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">
                                <i class="bi bi-collection-fill me-1 text-secondary"></i>
                                <?php echo $isEn ? '1. Excused Programs *' : '1. የተፈቀዱ መርሃ-ግብሮች *'; ?>
                            </label>
                            <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 small fw-bold" onclick="toggleAllEditPrograms()">
                                <?php echo $isEn ? 'Select / Deselect All' : 'ሁሉንም ምረጥ / ሰርዝ'; ?>
                            </button>
                        </div>
                        <div class="prog-select-grid" id="editProgSelectGrid">
                            <?php foreach ($programTypes as $pt): 
                                $pName = $isEn ? ($pt['name_english'] ?? $pt['code']) : ($pt['name_amharic'] ?? $pt['code']);
                            ?>
                                <div class="prog-check-card" onclick="toggleProgCheckbox(this)">
                                    <input type="checkbox" name="edit_programs[]" value="<?php echo htmlspecialchars($pt['name_amharic'] ?? $pt['code']); ?>" id="edit_prog_<?php echo htmlspecialchars($pt['code']); ?>" class="form-check-input mt-0">
                                    <label for="edit_prog_<?php echo htmlspecialchars($pt['code']); ?>" class="small mb-0 text-truncate" style="cursor:pointer; font-size:12px;">
                                        <?php echo htmlspecialchars($pName); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Leave Type & Days -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold"><?php echo $isEn ? '2. Leave Type *' : '2. የፈቃድ ዓይነት *'; ?></label>
                            <select id="editLeaveType" class="form-select" required>
                                <?php foreach ($leaveTypes as $value => $labels): ?>
                                    <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($isEn ? $labels['en'] : $labels['am']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold"><?php echo $isEn ? '3. Number of Days *' : '3. የቀናት ብዛት *'; ?></label>
                            <input type="number" id="editLeaveDays" class="form-control" min="1" max="180" required oninput="calculateEditEthEndDate()">
                        </div>
                    </div>

                    <!-- Ethiopian Date Selectors (E.C. Only) -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="eth-date-box">
                                <div class="eth-date-label">
                                    <i class="bi bi-calendar-event"></i>
                                    <span><?php echo $isEn ? '4. Start Date (E.C.) *' : '4. መጀመሪያ ቀን (ኢ.ዓ) *'; ?></span>
                                </div>
                                <div class="row g-1">
                                    <div class="col-5">
                                        <select id="editStartEthMonth" class="form-select form-select-sm" onchange="calculateEditEthEndDate()">
                                            <?php foreach (EthiopianCalendarHelper::$monthsAm as $mNum => $mAm): ?>
                                                <option value="<?php echo $mNum; ?>">
                                                    <?php echo htmlspecialchars($isEn ? EthiopianCalendarHelper::$monthsEn[$mNum] : $mAm); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <select id="editStartEthDay" class="form-select form-select-sm" onchange="calculateEditEthEndDate()">
                                            <?php for ($d = 1; $d <= 30; $d++): ?>
                                                <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" id="editStartEthYear" class="form-control form-control-sm" min="2000" max="2100" oninput="calculateEditEthEndDate()">
                                    </div>
                                </div>
                                <div class="text-muted small mt-1" id="editStartEthPreview" style="font-size:11px;">—</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="eth-date-box">
                                <div class="eth-date-label">
                                    <i class="bi bi-calendar-check"></i>
                                    <span><?php echo $isEn ? '5. Return Date (E.C.) *' : '5. መመለሻ ቀን (ኢ.ዓ) *'; ?></span>
                                </div>
                                <div class="row g-1">
                                    <div class="col-5">
                                        <select id="editEndEthMonth" class="form-select form-select-sm" onchange="onEditEndEthDateManuallyChanged()">
                                            <?php foreach (EthiopianCalendarHelper::$monthsAm as $mNum => $mAm): ?>
                                                <option value="<?php echo $mNum; ?>">
                                                    <?php echo htmlspecialchars($isEn ? EthiopianCalendarHelper::$monthsEn[$mNum] : $mAm); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <select id="editEndEthDay" class="form-select form-select-sm" onchange="onEditEndEthDateManuallyChanged()">
                                            <?php for ($d = 1; $d <= 30; $d++): ?>
                                                <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" id="editEndEthYear" class="form-control form-control-sm" min="2000" max="2100" oninput="onEditEndEthDateManuallyChanged()">
                                    </div>
                                </div>
                                <div class="text-muted small mt-1" id="editEndEthPreview" style="font-size:11px;">—</div>
                            </div>
                        </div>
                    </div>

                    <!-- Reason -->
                    <div class="mb-2">
                        <label class="form-label small fw-bold"><?php echo $isEn ? '6. Detailed Reason *' : '6. የፈቃዱ ዝርዝር ምክንያት *'; ?></label>
                        <textarea id="editLeaveReason" class="form-control" rows="3" required></textarea>
                    </div>

                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal"><?php echo $isEn ? 'Cancel' : 'ሰርዝ'; ?></button>
                    <button type="submit" class="btn btn-sm btn-wb-primary fw-bold px-3" id="btnSubmitEditLeave">
                        <i class="bi bi-check-circle-fill me-1"></i> <span><?php echo $isEn ? 'Save Changes' : 'ለውጦችን መዝግብ'; ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================================================================
     MODAL 2: MEMBER ATTENDANCE POPUP MODAL
====================================================================== -->
<div class="modal fade" id="memberAttendanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: #fdfaf3; border-bottom: 2px solid var(--wb-primary);">
                <div class="d-flex align-items-center gap-2">
                    <div class="member-avatar" id="attModAvatar" style="width:40px; height:40px;"></div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="attModTitle" style="color:var(--wb-accent);"></h6>
                        <span class="text-muted small" id="attModSub"></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <!-- KPI mini row -->
                <div class="row g-2 mb-3 text-center">
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted small"><?php echo $isEn ? 'Attendance Rate' : 'የአቴንዳንስ ምጣኔ'; ?></div>
                            <h5 class="fw-bold mb-0 text-success" id="attModRate">0%</h5>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted small"><?php echo $isEn ? 'Present' : 'የተገኘ'; ?></div>
                            <h5 class="fw-bold mb-0 text-success" id="attModPresent">0</h5>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted small"><?php echo $isEn ? 'Authorized Leaves' : 'ፈቃድ የተወሰደ'; ?></div>
                            <h5 class="fw-bold mb-0 text-warning" id="attModLeave">0</h5>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <div class="text-muted small"><?php echo $isEn ? 'Unexcused Absents' : 'ያለፈቃድ የቀረ'; ?></div>
                            <h5 class="fw-bold mb-0 text-danger" id="attModAbsent">0</h5>
                        </div>
                    </div>
                </div>

                <!-- Last 15 Sessions Table -->
                <h6 class="fw-bold mb-2" style="font-size:13.5px; color:var(--wb-accent);">
                    <i class="bi bi-clock-history me-1"></i> <?php echo $isEn ? 'Recent Attendance Sessions (Last 15 Records)' : 'የቅርብ ጊዜ የአቴንዳንስ ክፍለ-ጊዜያት (የመጨረሻዎቹ 15)'; ?>
                </h6>
                <div class="table-responsive border rounded" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0" style="font-size:12px;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th><?php echo $isEn ? 'Date' : 'ቀን'; ?></th>
                                <th><?php echo $isEn ? 'Program' : 'መርሃ-ግብር'; ?></th>
                                <th><?php echo $isEn ? 'Class' : 'ክፍል'; ?></th>
                                <th><?php echo $isEn ? 'Status' : 'ሁኔታ'; ?></th>
                                <th><?php echo $isEn ? 'Notes' : 'ማስታወሻ'; ?></th>
                            </tr>
                        </thead>
                        <tbody id="attModSessionsBody">
                            <tr><td colspan="5" class="text-center py-3 text-muted"><?php echo $isEn ? 'Loading records...' : 'መረጃዎች በመጫን ላይ...'; ?></td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- Past Leave Requests for this Member -->
                <h6 class="fw-bold mt-3 mb-2" style="font-size:13.5px; color:var(--wb-accent);">
                    <i class="bi bi-calendar2-range me-1"></i> <?php echo $isEn ? 'Leave Requests History' : 'የተመዘገቡ የፈቃድ ጥያቄዎች ታሪክ'; ?>
                </h6>
                <div class="table-responsive border rounded" style="max-height: 180px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0" style="font-size:12px;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th><?php echo $isEn ? 'Type' : 'ዓይነት'; ?></th>
                                <th><?php echo $isEn ? 'Programs' : 'መርሃ-ግብር'; ?></th>
                                <th><?php echo $isEn ? 'Date Range' : 'የፈቃድ ጊዜ'; ?></th>
                                <th><?php echo $isEn ? 'Days' : 'ቀናት'; ?></th>
                                <th><?php echo $isEn ? 'Status' : 'ሁኔታ'; ?></th>
                            </tr>
                        </thead>
                        <tbody id="attModLeavesBody">
                            <tr><td colspan="5" class="text-center py-3 text-muted"><?php echo $isEn ? 'No past leaves' : 'ምንም ያለፈ ፈቃድ የለም'; ?></td></tr>
                        </tbody>
                    </table>
                </div>

            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="#" id="attModFullLink" class="btn btn-sm btn-outline-primary" target="_blank">
                    <i class="bi bi-box-arrow-up-right me-1"></i> <?php echo $isEn ? 'Open Full Attendance Profile' : 'የተሟላ የአቴንዳንስ ገጽ ክፈት'; ?>
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><?php echo $isEn ? 'Close' : 'ዝጋ'; ?></button>
            </div>
        </div>
    </div>
</div>

<script>
const IS_EN = <?php echo $isEn ? 'true' : 'false'; ?>;
function t(en, am) { return IS_EN ? en : am; }

// High-precision Ethiopian Calendar Math in JS
const EthCal = {
    monthsAm: ["መስከረም", "ጥቅምት", "ኅዳር", "ታኅሣሥ", "ጥር", "የካቲት", "መጋቢት", "ሚያዝያ", "ግንቦት", "ሰኔ", "ሐምሌ", "ነሐሴ", "ጳጉሜ"],
    monthsEn: ["Meskerem", "Tikimt", "Hidar", "Tahsas", "Tir", "Yekatit", "Megabit", "Miazia", "Ginbot", "Sene", "Hamle", "Nehase", "Pagume"],

    ethiopicToJDN(year, month, day) {
        const ERA = 1723856;
        return (ERA + 365) + 365 * (year - 1) + Math.floor(year / 4) + 30 * (month - 1) + day - 1;
    },

    jdnToEthiopic(jdn) {
        const r = (jdn - 1723856) % 1461;
        const n = (r % 365) + 365 * Math.floor(r / 1460);
        const year = 4 * Math.floor((jdn - 1723856) / 1461) + Math.floor(r / 365) - Math.floor(r / 1460);
        const month = Math.floor(n / 30) + 1;
        const day = (n % 30) + 1;
        return { year, month, day };
    },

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
        return {
            year,
            month,
            day,
            formatted: `${year}-${String(month).padStart(2,'0')}-${String(day).padStart(2,'0')}`
        };
    },

    // Add days to Ethiopic Date
    addDays(y, m, d, days) {
        const jdn = this.ethiopicToJDN(y, m, d) + (days - 1);
        return this.jdnToEthiopic(jdn);
    },

    // Difference in days between two Ethiopic dates
    diffDays(y1, m1, d1, y2, m2, d2) {
        const jdn1 = this.ethiopicToJDN(y1, m1, d1);
        const jdn2 = this.ethiopicToJDN(y2, m2, d2);
        return (jdn2 - jdn1) + 1;
    }
};

// Filter Table Rows by Status
function filterLeaveRows(status) {
    const rows = document.querySelectorAll('#leavesMasterTable tbody tr');
    rows.forEach(row => {
        if (status === 'ALL' || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Open New Leave Modal
function openNewLeaveModal() {
    const modalEl = document.getElementById('newLeaveModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    calculateEthEndDate();
}

// Filter modal members
function filterModalMembers(val) {
    const search = val.trim().toLowerCase();
    const select = document.getElementById('leaveMember');
    const options = select.options;
    for (let i = 0; i < options.length; i++) {
        const opt = options[i];
        if (opt.value === "") continue;
        const text = opt.text.toLowerCase();
        const phone = (opt.dataset.phone || '').toLowerCase();
        if (text.includes(search) || phone.includes(search)) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    }
}

// On Member Selected in Modal -> Show Live Preview & Attendance Info
function onModalMemberSelected(memberId) {
    const select = document.getElementById('leaveMember');
    const opt = select.options[select.selectedIndex];
    if (!opt || !opt.value) return;

    const preview = document.getElementById('modalMemberPreview');
    preview.style.display = 'flex';

    const name = opt.dataset.name;
    const christian = opt.dataset.christian;
    const dept = opt.dataset.dept;
    const cls = opt.dataset.class;
    const phone = opt.dataset.phone;
    const photo = opt.dataset.photo;
    const rate = parseFloat(opt.dataset.rate) || 0;
    const marked = parseInt(opt.dataset.marked) || 0;
    const present = parseInt(opt.dataset.present) || 0;
    const absent = parseInt(opt.dataset.absent) || 0;
    const leaves = parseInt(opt.dataset.leave) || 0;
    const consecutive = parseInt(opt.dataset.consecutive) || 0;

    // Avatar
    const av = document.getElementById('prevAvatar');
    if (photo) {
        av.innerHTML = `<img src="${photo}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
    } else {
        av.innerText = name.substring(0, 2);
    }

    document.getElementById('prevName').innerText = `${name} ${christian ? '(' + christian + ')' : ''}`;
    document.getElementById('prevId').innerText = memberId;
    document.getElementById('prevMeta').innerText = `${cls || 'No class'} • ${dept || 'No department'} • ${phone ? 'Tel: ' + phone : ''}`;

    document.getElementById('prevRate').innerHTML = `<i class="bi bi-pie-chart-fill me-1"></i>${rate.toFixed(1)}% Attended`;
    document.getElementById('prevPresent').innerText = `Present: ${present}`;
    document.getElementById('prevAbsent').innerText = `Absent: ${absent}`;
    document.getElementById('prevLeaves').innerText = `Past Leaves: ${leaves}`;

    const consecBadge = document.getElementById('prevConsecutive');
    if (consecutive >= 3) {
        consecBadge.style.display = 'inline-block';
        consecBadge.innerText = `⚠️ ${consecutive} consecutive absents`;
    } else {
        consecBadge.style.display = 'none';
    }
}

// Toggle program checkbox on card click
function toggleProgCheckbox(card) {
    const chk = card.querySelector('input[type="checkbox"]');
    if (chk) {
        chk.checked = !chk.checked;
    }
}

// Toggle select/deselect all programs
function toggleAllPrograms() {
    const checkboxes = document.querySelectorAll('input[name="programs[]"]');
    const allChecked = Array.from(checkboxes).every(c => c.checked);
    checkboxes.forEach(c => c.checked = !allChecked);
}

// Handle Number of Days change -> recalculates Ethiopian end date
function onLeaveDaysChange(val) {
    calculateEthEndDate();
}

// Calculate Ethiopian End Date automatically based on Start Date + Days
function calculateEthEndDate() {
    const sYear  = parseInt(document.getElementById('startEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('startEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('startEthDay').value) || 1;
    const days   = parseInt(document.getElementById('leaveDays').value) || 1;

    // Update start date text preview
    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    document.getElementById('startEthPreview').innerText = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;

    // Compute end date in Ethiopian Calendar
    const endEth = EthCal.addDays(sYear, sMonth, sDay, Math.max(1, days));

    document.getElementById('endEthYear').value = endEth.year;
    document.getElementById('endEthMonth').value = endEth.month;
    document.getElementById('endEthDay').value = endEth.day;

    const eMonthName = EthCal.monthsAm[endEth.month - 1] || '';
    document.getElementById('endEthPreview').innerText = `${eMonthName} ${endEth.day} ቀን ${endEth.year} ዓ.ም`;
}

// When user manually adjusts the Ethiopian End Date dropdowns -> recalculate Days
function onEndEthDateManuallyChanged() {
    const sYear  = parseInt(document.getElementById('startEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('startEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('startEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('endEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('endEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('endEthDay').value) || sDay;

    const diff = EthCal.diffDays(sYear, sMonth, sDay, eYear, eMonth, eDay);
    if (diff > 0) {
        document.getElementById('leaveDays').value = diff;
        const eMonthName = EthCal.monthsAm[eMonth - 1] || '';
        document.getElementById('endEthPreview').innerText = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;
    }
}

// Review Leave Request (Approve / Reject) with attendance sync
function reviewLeave(id, decision) {
    const promptMsg = decision === 'approve'
        ? t('Approve this leave request? This will automatically excuse any absences for the selected programs and link with the attendance system.', 'ይህንን የፈቃድ ጥያቄ ማጽደቅ ይፈልጋሉ? አባሉ ለተመረጡት መርሃ-ግብሮች በአቴንዳንስ መዝገብ ላይ በፈቃድ (Leave) ሁኔታ ይመዘገባል፤ ምጣኔው ይጠበቃል።')
        : t('Reject this leave request?', 'ይህንን የፈቃድ ጥያቄ ውድቅ ማድረግ ይፈልጋሉ?');
    
    if (!confirm(promptMsg)) return;

    fetch('api/leaves.php?action=' + decision, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ leave_id: id })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || (decision === 'approve' ? t('Leave request approved and synced with attendance!', 'የፈቃድ ጥያቄው ጸድቋል፤ ከአቴንዳንስ ጋር ተመሳክሯል!') : t('Leave request rejected.', 'የፈቃድ ጥያቄው ውድቅ ተደርጓል')));
            location.reload();
        } else {
            alert(d.message || t('Operation failed.', 'ስህተት ተፈጥሯል'));
        }
    })
    .catch(() => alert(t('Network error occurred.', 'የመረብ ስህተት ተፈጥሯል')));
}

// Trigger Expired Leaves Check & HR/Admin Notification
function triggerExpiredCheck() {
    fetch('api/leaves.php?action=check-expired')
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Expired leaves checked and notifications generated.', 'ያለቁ ፈቃዶች ተረጋግጠው ማሳወቂያዎች ተልከዋል'));
            location.reload();
        } else {
            alert(d.message || t('Check failed.', 'ማረጋገጥ አልተቻለም'));
        }
    })
    .catch(() => alert(t('Network error.', 'የመረብ ስህተት')));
}

// Sync approved leave to attendance
function syncLeaveAttendance(id) {
    if (!confirm(t('Sync this approved leave into attendance records?', 'ይህንን የጸደቀ ፈቃድ ከአቴንዳንስ ክፍለ-ጊዜያት ጋር ማመሳከር ይፈልጋሉ?'))) return;

    fetch('api/leaves.php?action=sync-attendance', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ leave_id: id })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Attendance synced successfully!', 'አቴንዳንስ በተሳካ ሁኔታ ተመሳክሯል!'));
            location.reload();
        } else {
            alert(d.message || t('Sync failed.', 'ማመሳከር አልተቻለም'));
        }
    })
    .catch(() => alert(t('Network error.', 'የመረብ ስህተት')));
}

// View Member Attendance in Popup Modal
async function viewMemberAttendance(memberId) {
    const modalEl = document.getElementById('memberAttendanceModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    document.getElementById('attModTitle').innerText = t('Loading member...', 'በመጫን ላይ...');
    document.getElementById('attModSub').innerText = memberId;
    document.getElementById('attModFullLink').href = `attendance.php?tab=single&member_id=${encodeURIComponent(memberId)}`;
    document.getElementById('attModSessionsBody').innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>${t('Loading attendance records...', 'የአቴንዳንስ መዝገቦች በመጫን ላይ...')}</td></tr>`;
    document.getElementById('attModLeavesBody').innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>${t('Loading past leaves...', 'ያለፉ ፈቃዶች በመጫን ላይ...')}</td></tr>`;

    try {
        const res = await fetch(`api/leaves.php?action=member-attendance&member_id=${encodeURIComponent(memberId)}`);
        const json = await res.json();

        if (json.success && json.data) {
            const m = json.data.member;
            const att = json.data.attendance;
            const records = json.data.recent_records || [];
            const pastLeaves = json.data.past_leaves || [];

            // Title & Subtitle
            document.getElementById('attModTitle').innerText = `${m.full_name} ${m.christian_name ? '(' + m.christian_name + ')' : ''}`;
            document.getElementById('attModSub').innerText = `ID: ${m.id} • ${m.current_class || 'No Class'} • ${m.department || 'No Dept'} • 📞 ${m.phone || 'No Phone'}`;

            // Avatar
            const av = document.getElementById('attModAvatar');
            if (m.photo_path) {
                av.innerHTML = `<img src="${m.photo_path}" alt="Photo">`;
            } else {
                av.innerText = m.full_name.substring(0, 2);
            }

            // KPIs
            const rate = parseFloat(att.attendance_rate) || 0;
            document.getElementById('attModRate').innerText = `${rate.toFixed(1)}%`;
            document.getElementById('attModPresent').innerText = att.total_present || 0;
            document.getElementById('attModLeave').innerText = att.total_leave || 0;
            document.getElementById('attModAbsent').innerText = att.total_absent || 0;

            // Sessions Table
            if (records.length === 0) {
                document.getElementById('attModSessionsBody').innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted">${t('No attendance sessions recorded yet for this member.', 'ምንም የአቴንዳንስ ክፍለ-ጊዜ አልተመዘገበም')}</td></tr>`;
            } else {
                let sHtml = '';
                records.forEach(r => {
                    let stBadge = '<span class="badge bg-secondary">' + r.status + '</span>';
                    if (r.status === 'Present') stBadge = '<span class="badge bg-success-subtle text-success border">Present</span>';
                    else if (r.status === 'Leave') stBadge = '<span class="badge bg-warning-subtle text-warning border fw-bold">Leave (ፈቃድ)</span>';
                    else if (r.status === 'Absent') stBadge = '<span class="badge bg-danger-subtle text-danger border">Absent</span>';

                    sHtml += `
                        <tr>
                            <td><strong>${r.attendance_date_eth || r.attendance_date}</strong></td>
                            <td>${r.program_type || '—'}</td>
                            <td>${r.class_level || '—'}</td>
                            <td>${stBadge}</td>
                            <td class="text-muted small">${r.notes || '—'}</td>
                        </tr>
                    `;
                });
                document.getElementById('attModSessionsBody').innerHTML = sHtml;
            }

            // Past Leaves Table
            if (pastLeaves.length === 0) {
                document.getElementById('attModLeavesBody').innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted">${t('No prior leave requests recorded.', 'ምንም ያለፈ የፈቃድ ጥያቄ የለም')}</td></tr>`;
            } else {
                let lHtml = '';
                pastLeaves.forEach(pl => {
                    let stBadge = pl.status === 'APPROVED' 
                        ? '<span class="badge bg-success">Approved</span>' 
                        : (pl.status === 'REJECTED' ? '<span class="badge bg-danger">Rejected</span>' : '<span class="badge bg-warning text-dark">Pending</span>');

                    lHtml += `
                        <tr>
                            <td><strong>${pl.leave_type}</strong></td>
                            <td><span class="small text-muted">${pl.programs || 'ALL'}</span></td>
                            <td>${pl.start_date_eth} — ${pl.end_date_eth}</td>
                            <td>${pl.num_days} ${t('Days', 'ቀናት')}</td>
                            <td>${stBadge}</td>
                        </tr>
                    `;
                });
                document.getElementById('attModLeavesBody').innerHTML = lHtml;
            }

        } else {
            alert(json.message || t('Could not load member details.', 'የአባሉን መረጃ መጫን አልተቻለም'));
        }
    } catch (e) {
        console.error(e);
        alert(t('Network error loading member attendance.', 'የመረብ ስህተት ተፈጥሯል'));
    }
}

// Submit New Leave Request (Pure Ethiopian Calendar + Multi-Program)
function submitLeave(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitLeave');
    btn.disabled = true;

    // Selected Programs
    const selectedProgs = [];
    document.querySelectorAll('input[name="programs[]"]:checked').forEach(c => {
        selectedProgs.push(c.value);
    });

    if (selectedProgs.length === 0) {
        alert(t('Please select at least one program (e.g. Studies, Prayer).', 'እባክዎ ቢያንስ አንድ መርሃ-ግብር (ትምህርት፣ ፀሎት፣ ወዘተ) ይምረጡ።'));
        btn.disabled = false;
        return;
    }

    // Ethiopian Dates
    const sYear  = parseInt(document.getElementById('startEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('startEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('startEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('endEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('endEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('endEthDay').value) || sDay;

    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    const eMonthName = EthCal.monthsAm[eMonth - 1] || '';

    const startEthStr = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;
    const endEthStr   = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;

    // Convert to Gregorian in background for database indexing
    const startGcObj = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(sYear, sMonth, sDay));
    const endGcObj   = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(eYear, eMonth, eDay));

    const payload = {
        member_id: document.getElementById('leaveMember').value,
        leave_type: document.getElementById('leaveType').value,
        num_days: parseInt(document.getElementById('leaveDays').value) || 1,
        programs: selectedProgs,
        start_date_eth: startEthStr,
        end_date_eth: endEthStr,
        start_date_gc: startGcObj.formatted,
        end_date_gc: endGcObj.formatted,
        start_eth_year: sYear,
        start_eth_month: sMonth,
        start_eth_day: sDay,
        end_eth_year: eYear,
        end_eth_month: eMonth,
        end_eth_day: eDay,
        reason: document.getElementById('leaveReason').value.trim()
    };

    if (!payload.member_id || !payload.reason || !payload.num_days) {
        alert(t('Please fill in all required fields.', 'እባክዎ ሁሉንም ግዴታ መስኮች ይሙሉ'));
        btn.disabled = false;
        return;
    }

    fetch('api/leaves.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Leave request submitted successfully!', 'የፈቃድ ጥያቄዎ በተሳካ ሁኔታ ቀርቧል!'));
            location.reload();
        } else {
            alert(d.message || t('The request could not be submitted.', 'ጥያቄውን ማቅረብ አልተቻለም'));
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert(t('Network error. Please try again.', 'የመረብ ስህተት ተፈጥሯል'));
        btn.disabled = false;
    });
}

// Export Leaves to Excel
function exportLeavesToExcel() {
    const rawLeaves = <?php echo json_encode($leaves, JSON_UNESCAPED_UNICODE); ?>;
    if (!rawLeaves || rawLeaves.length === 0) {
        alert(t('There are no leave records to export.', 'የሚወርድ የፈቃድ መረጃ የለም'));
        return;
    }

    const rows = rawLeaves.map(l => ({
        [t('Leave ID', 'የፈቃድ መለያ')]: l.id,
        [t('Member ID', 'የአባል መለያ')]: l.member_id,
        [t('Full Name', 'ሙሉ ስም')]: l.member_name || '--',
        [t('Christian Name', 'የክርስትና ስም')]: l.christian_name || '--',
        [t('Class', 'ክፍል')]: l.current_class || '--',
        [t('Department', 'የአገልግሎት ክፍል')]: l.member_dept || l.department || '--',
        [t('Phone', 'ስልክ')]: l.member_phone || '--',
        [t('Excused Programs', 'የተፈቀዱ መርሃ-ግብሮች')]: l.programs || 'ALL',
        [t('Attendance Rate', 'የአቴንዳንስ ምጣኔ')]: (parseFloat(l.attendance_rate) || 0) + '%',
        [t('Leave Type', 'የፈቃድ ዓይነት')]: l.leave_type,
        [t('Start Date (E.C.)', 'መጀመሪያ ቀን (ኢ.ዓ)')]: l.start_date_eth || '--',
        [t('Return Date (E.C.)', 'መመለሻ ቀን (ኢ.ዓ)')]: l.end_date_eth || '--',
        [t('Days', 'ቀናት')]: l.num_days || 0,
        [t('Status', 'ሁኔታ')]: l.status,
        [t('Reason', 'ምክንያት')]: l.reason || '--'
    }));

    if (typeof XLSX !== 'undefined') {
        const ws = XLSX.utils.json_to_sheet(rows);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Leave_Requests");
        XLSX.writeFile(wb, "Wuludebrihan_Leave_Requests.xlsx");
        alert(t('Leave report downloaded: Wuludebrihan_Leave_Requests.xlsx', 'የፈቃድ ሪፖርት (Wuludebrihan_Leave_Requests.xlsx) በተሳካ ሁኔታ ወርዷል!'));
    } else {
        alert(t('The Excel library is still loading. Please try again.', 'የኤክሴል ማውረጃ በመጫን ላይ ነው። ጥቂት ቆይተው ይሞክሩ።'));
    }
}

// Initial calculation on page load
document.addEventListener('DOMContentLoaded', () => {
    calculateEthEndDate();
});

// Open Edit Leave Modal & Prepopulate Data
async function openEditLeaveModal(id) {
    try {
        const res = await fetch(`api/leaves.php?action=get&id=${encodeURIComponent(id)}`);
        const json = await res.json();
        if (!json.success || !json.data) {
            alert(json.message || t('Failed to load leave details.', 'የፈቃዱን ዝርዝር መጫን አልተቻለም'));
            return;
        }

        const l = json.data.leave;
        const progs = json.data.programs_arr || ['ALL'];

        document.getElementById('editLeaveId').value = l.id;
        document.getElementById('editLeaveIdBadge').innerText = l.id;
        document.getElementById('editMemberName').innerText = `${l.member_name} ${l.christian_name ? '(' + l.christian_name + ')' : ''}`;
        document.getElementById('editMemberMeta').innerText = `ID: ${l.member_id} • ${l.current_class || 'No Class'} • ${l.department || 'No Dept'} • 📞 ${l.phone || 'No Phone'}`;

        const av = document.getElementById('editMemberAvatar');
        if (l.photo_path) {
            av.innerHTML = `<img src="${l.photo_path}" alt="Photo">`;
        } else {
            av.innerText = (l.member_name || 'MB').substring(0, 2);
        }

        document.getElementById('editLeaveType').value = l.leave_type;
        document.getElementById('editLeaveDays').value = l.num_days || 1;
        document.getElementById('editLeaveReason').value = l.reason || '';

        // Check/uncheck programs
        document.querySelectorAll('input[name="edit_programs[]"]').forEach(chk => {
            if (progs.includes('ALL') || progs.includes(chk.value)) {
                chk.checked = true;
            } else {
                chk.checked = false;
            }
        });

        // Parse start date in Ethiopic from start_date_gc or use converter
        if (l.start_date_gc) {
            const parts = l.start_date_gc.split('-');
            if (parts.length === 3) {
                const sEth = EthCal.jdnToEthiopic(EthCal.ethiopicToJDN(2019, 1, 1)); // fallback
                // Calculate from GC to Eth
                const gY = parseInt(parts[0]), gM = parseInt(parts[1]), gD = parseInt(parts[2]);
                const a = Math.floor((14 - gM) / 12);
                const y = gY + 4800 - a;
                const m = gM + 12 * a - 3;
                const jdn = gD + Math.floor((153 * m + 2) / 5) + 365 * y + Math.floor(y / 4) - Math.floor(y / 100) + Math.floor(y / 400) - 32045;
                const ethStart = EthCal.jdnToEthiopic(jdn);

                document.getElementById('editStartEthYear').value = ethStart.year;
                document.getElementById('editStartEthMonth').value = ethStart.month;
                document.getElementById('editStartEthDay').value = ethStart.day;
            }
        }

        calculateEditEthEndDate();

        const modalEl = document.getElementById('editLeaveModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

    } catch (e) {
        console.error(e);
        alert(t('Network error loading leave details.', 'የመረብ ስህተት ተፈጥሯል'));
    }
}

// Toggle edit programs
function toggleAllEditPrograms() {
    const checkboxes = document.querySelectorAll('input[name="edit_programs[]"]');
    const allChecked = Array.from(checkboxes).every(c => c.checked);
    checkboxes.forEach(c => c.checked = !allChecked);
}

// Calculate Edit Ethiopian End Date automatically
function calculateEditEthEndDate() {
    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;
    const days   = parseInt(document.getElementById('editLeaveDays').value) || 1;

    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    document.getElementById('editStartEthPreview').innerText = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;

    const endEth = EthCal.addDays(sYear, sMonth, sDay, Math.max(1, days));

    document.getElementById('editEndEthYear').value = endEth.year;
    document.getElementById('editEndEthMonth').value = endEth.month;
    document.getElementById('editEndEthDay').value = endEth.day;

    const eMonthName = EthCal.monthsAm[endEth.month - 1] || '';
    document.getElementById('editEndEthPreview').innerText = `${eMonthName} ${endEth.day} ቀን ${endEth.year} ዓ.ም`;
}

// When manual adjustments are made to return date in Edit Modal
function onEditEndEthDateManuallyChanged() {
    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('editEndEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('editEndEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('editEndEthDay').value) || sDay;

    const diff = EthCal.diffDays(sYear, sMonth, sDay, eYear, eMonth, eDay);
    if (diff > 0) {
        document.getElementById('editLeaveDays').value = diff;
        const eMonthName = EthCal.monthsAm[eMonth - 1] || '';
        document.getElementById('editEndEthPreview').innerText = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;
    }
}

// Submit Edit Leave Request
function submitEditLeave(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitEditLeave');
    btn.disabled = true;

    const id = document.getElementById('editLeaveId').value;
    const selectedProgs = [];
    document.querySelectorAll('input[name="edit_programs[]"]:checked').forEach(c => {
        selectedProgs.push(c.value);
    });

    if (selectedProgs.length === 0) {
        alert(t('Please select at least one program.', 'እባክዎ ቢያንስ አንድ መርሃ-ግብር ይምረጡ'));
        btn.disabled = false;
        return;
    }

    const sYear  = parseInt(document.getElementById('editStartEthYear').value) || 2019;
    const sMonth = parseInt(document.getElementById('editStartEthMonth').value) || 1;
    const sDay   = parseInt(document.getElementById('editStartEthDay').value) || 1;

    const eYear  = parseInt(document.getElementById('editEndEthYear').value) || sYear;
    const eMonth = parseInt(document.getElementById('editEndEthMonth').value) || sMonth;
    const eDay   = parseInt(document.getElementById('editEndEthDay').value) || sDay;

    const sMonthName = EthCal.monthsAm[sMonth - 1] || '';
    const eMonthName = EthCal.monthsAm[eMonth - 1] || '';

    const startEthStr = `${sMonthName} ${sDay} ቀን ${sYear} ዓ.ም`;
    const endEthStr   = `${eMonthName} ${eDay} ቀን ${eYear} ዓ.ም`;

    const startGcObj = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(sYear, sMonth, sDay));
    const endGcObj   = EthCal.jdnToGregorian(EthCal.ethiopicToJDN(eYear, eMonth, eDay));

    const payload = {
        id: id,
        leave_type: document.getElementById('editLeaveType').value,
        num_days: parseInt(document.getElementById('editLeaveDays').value) || 1,
        programs: selectedProgs,
        start_date_eth: startEthStr,
        end_date_eth: endEthStr,
        start_date_gc: startGcObj.formatted,
        end_date_gc: endGcObj.formatted,
        start_eth_year: sYear,
        start_eth_month: sMonth,
        start_eth_day: sDay,
        end_eth_year: eYear,
        end_eth_month: eMonth,
        end_eth_day: eDay,
        reason: document.getElementById('editLeaveReason').value.trim()
    };

    fetch('api/leaves.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Leave request updated successfully!', 'የፈቃድ ጥያቄው መረጃ በተሳካ ሁኔታ ተሻሽሏል!'));
            location.reload();
        } else {
            alert(d.message || t('Update failed.', 'ማሻሻል አልተቻለም'));
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert(t('Network error.', 'የመረብ ስህተት'));
        btn.disabled = false;
    });
}

// Delete Leave Request
function deleteLeave(id) {
    if (!confirm(t('Are you sure you want to delete this leave request? If approved, linked attendance records will be restored.', 'እርግጠኛ ነዎት ይህንን የፈቃድ ጥያቄ መሰረዝ ይፈልጋሉ? የጸደቀ ፈቃድ ከሆነ የተያያዙት የአቴንዳንስ መዝገቦች ወደ ቀድሞ ሁኔታቸው ይመለሳሉ።'))) {
        return;
    }

    fetch('api/leaves.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message || t('Leave request deleted successfully!', 'የፈቃድ ጥያቄው በተሳካ ሁኔታ ተሰርዟል!'));
            location.reload();
        } else {
            alert(d.message || t('Delete failed.', 'መሰረዝ አልተቻለም'));
        }
    })
    .catch(() => alert(t('Network error.', 'የመረብ ስህተት')));
}

</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
