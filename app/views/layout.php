<?php
/**
 * Wuludebrihan Sunday School Management System
 * Shared Layout — Header + Sidebar + Page Shell
 */

// Inline translations — no external helper dependency
$_lang = $_SESSION['language'] ?? 'am';
$_nav = ($_lang === 'en') ? [
    'menu'      => 'MAIN MENU',
    'session'   => 'Active Session',
    'logout'    => 'Logout',
    'role_lbl'  => 'Role',
    'role_admin'=> 'Administrator',
    'role_hr'   => 'HR Officer',
    'nav' => [
        'dashboard'  => 'Dashboard',
        'members'    => 'Members',
        'register'   => 'Register Member',
        'profile'    => 'Member Profile',
        'reports'    => 'Reports',
        'leaves'     => 'Leave Requests',
        'formfields' => 'Form Builder',
        'approvals'  => 'Approvals',
        'hrstaff'    => 'HR & Admin',
        'settings'   => 'Settings',
    ],
] : [
    'menu'      => 'ዋና ማውጫ / MAIN MENU',
    'session'   => 'ንቁ ክፍለ-ጊዜ',
    'logout'    => 'ወጣ (Logout)',
    'role_lbl'  => 'ሚና / ተጠቃሚ',
    'role_admin'=> 'ዋና አስተዳዳሪ',
    'role_hr'   => 'HR ባለሙያ',
    'nav' => [
        'dashboard'  => 'ዳሽቦርድ',
        'members'    => 'የአባላት መዝገብ',
        'register'   => 'አዲስ አባል ምዝገባ',
        'profile'    => 'የአባል ግለ-ታሪክ',
        'reports'    => 'የሪፖርት ማዕከል',
        'leaves'     => 'Leave Requests — ፈቃዶች',
        'formfields' => 'የቅጽ መስኮች አስተዳደር',
        'approvals'  => 'የማጽደቂያ ማዕከል',
        'hrstaff'    => 'አስተዳዳሪ፣ HR እና ፈቃዶች',
        'settings'   => 'የሲስተም ቅንብሮች',
    ],
];

use App\Services\AuthService;
use App\Config\Database;

$pageTitle  = $pageVars['title']      ?? 'ውሉደ ብርሃን ሰ/ት/ቤት';
$activePage = $pageVars['activePage'] ?? '';

// Notification count & pending requests
$notifCount = 0;
$pendingChanges = [];
$pendingLeaves = [];
$allSessionAccounts = [];
$currentActiveAccountId = $_SESSION['user_id'] ?? 'ADMIN-01';

try {
    $db = Database::getInstance()->getConnection();
    $pcStmt = $db->query("SELECT id, member_name, field_name, field_label_am, field_label_en, new_value, created_at FROM sensitive_change_requests WHERE status='PENDING' ORDER BY created_at DESC LIMIT 5");
    $pendingChanges = $pcStmt ? $pcStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $plStmt = $db->query("SELECT id, member_name, leave_type, reason, submitted_at AS created_at FROM leave_requests WHERE status='PENDING' ORDER BY submitted_at DESC LIMIT 5");
    $pendingLeaves = $plStmt ? $plStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    // Query unread notifications (e.g. LEAVE_EXPIRED, LEAVE_PENDING)
    $notifRows = [];
    try {
        $nStmt = $db->query("SELECT * FROM notifications WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5");
        $notifRows = $nStmt ? $nStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (\Exception $nex) {}

    $notifCount = count($pendingChanges) + count($pendingLeaves) + count($notifRows);

    // Dynamic accounts: Admin + Active HR Officers
    $adminRow = $db->query("SELECT * FROM admin_accounts LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($adminRow) {
        $allSessionAccounts[] = [
            'id'    => $adminRow['id'],
            'role'  => 'ADMIN',
            'name'  => $adminRow['full_name'],
            'label' => ($_lang === 'en')
                ? '👑 Main Admin (Admin) — ' . $adminRow['full_name']
                : '👑 ዋና አስተዳዳሪ (Admin) — ' . $adminRow['full_name'],
        ];
    }

    $hrRows = $db->query("SELECT * FROM hr_officers WHERE status='Active' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($hrRows as $hr) {
        $allSessionAccounts[] = [
            'id'    => $hr['id'],
            'role'  => 'HR',
            'name'  => $hr['full_name'],
            'label' => ($_lang === 'en')
                ? '👤 HR Officer (HR) — ' . $hr['full_name']
                : '👤 የHR ባለሙያ (HR) — ' . $hr['full_name'],
        ];
    }
} catch (\Exception $e) {
    $notifCount = 0;
}

// System settings
$settings  = [];
try {
    $stmt     = $db->query("SELECT * FROM system_settings LIMIT 1");
    $settings = $stmt->fetch() ?: [];
} catch (\Exception $e) {}

$orgNameAm = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰ/ት/ቤት';
$orgNameEn = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';

// Sunday School Logo
$sysLogoUrl = null;
if (!empty($settings['logo_filename']) && file_exists(PUBLIC_DIR . '/uploads/branding/' . $settings['logo_filename'])) {
    $sysLogoUrl = 'uploads/branding/' . htmlspecialchars($settings['logo_filename']);
}

// Brand theme accent colors
$themeAccent = $settings['theme_accent'] ?? 'classic';
$themePrimary = '#8B4513';
$themePrimaryHover = '#70360e';
$themeAccentColor = '#5D4037';
$sidebarBg = 'linear-gradient(180deg, #3e1f0d 0%, #5D4037 55%, #6d4c41 100%)';

if ($themeAccent === 'royal') {
    $themePrimary = '#1565c0';
    $themePrimaryHover = '#0d47a1';
    $themeAccentColor = '#0d233a';
    $sidebarBg = 'linear-gradient(180deg, #0d233a 0%, #1565c0 55%, #1976d2 100%)';
} elseif ($themeAccent === 'emerald') {
    $themePrimary = '#2e7d32';
    $themePrimaryHover = '#1b5e20';
    $themeAccentColor = '#1c3d1e';
    $sidebarBg = 'linear-gradient(180deg, #132e15 0%, #1c3d1e 55%, #2e7d32 100%)';
}

$ecDate = AuthService::getEthiopianDateStatic();
$gcDate = date('M j, Y');

// Navigation
// Resolve role BEFORE building nav (used in the loop below)
$userRole  = $_SESSION['user_role'] ?? 'HR_OFFICER';
$isAdmin   = ($userRole === 'ADMIN');
$isVisitor = ($userRole === 'VISITOR');

// All possible nav items — visibility controlled below by role + permissions
$allNavItems = [
    'dashboard'  => [$_nav['nav']['dashboard'],  'dashboard.php',       '📊', null],
    'members'    => [$_nav['nav']['members'],     'members-list.php',    '👥', 'members.view'],
    'deceased'   => [($_lang === 'en') ? 'Deceased Members' : 'በእረፍተ ስጋ የተለዩ', 'deceased-members.php', '🕊️', 'members.view'],
    'register'   => [$_nav['nav']['register'],    'register-member.php', '➕', 'members.create'],
    'profile'    => [$_nav['nav']['profile'],     'member-profile.php',  '👤', 'members.view'],
    'reports'    => [$_nav['nav']['reports'],     'reports.php',         '📋', 'reports.export'],
    'attendance' => [($_lang === 'en') ? 'Attendance System' : 'የአባላት ክትትል (Attendance)', 'attendance.php', '📅', null],
    'leaves'     => [$_nav['nav']['leaves'],      'leaves.php',          '📅', 'leaves.view'],
    'formfields' => [$_nav['nav']['formfields'],  'form-fields.php',     '🔧', null],  // admin only handled below
    'approvals'  => [$_nav['nav']['approvals'],   'approvals.php',       '✅', 'leaves.approve'],
    'hrstaff'    => [$_nav['nav']['hrstaff'],     'hr-staff.php',        '⚙️', null],  // always visible
    'settings'   => [$_nav['nav']['settings'],    'settings.php',        '🛠️', null],  // admin only handled below
    'manual'     => [($_lang === 'en') ? 'System Manual (PDF)' : 'የሲስተም መመሪያ (PDF)', 'system-manual.php', '📖', null],
];

// Build the final nav items list for this user
$navItems = [];
$hrPermissions = $_SESSION['permissions'] ?? [];
foreach ($allNavItems as $key => $item) {
    [$label, $url, $icon, $permRequired] = $item;
    if ($isVisitor) {
        // Visitor ONLY sees the Attendance page
        if ($key === 'attendance') {
            $navItems[$key] = [$label, $url, $icon];
        }
        continue;
    }
    if ($isAdmin) {
        // Admin sees everything
        $navItems[$key] = [$label, $url, $icon];
    } else {
        // HR Officer: apply permission gates
        // These pages are admin-only
        if (in_array($key, ['formfields', 'settings'])) continue;
        // Dashboard and HR staff page always visible
        if ($permRequired === null) {
            $navItems[$key] = [$label, $url, $icon];
        } elseif (isset($hrPermissions[$permRequired]) && $hrPermissions[$permRequired]) {
            $navItems[$key] = [$label, $url, $icon];
        }
        // leaves.approve gate also unlocks approvals page
        if ($key === 'approvals' && isset($hrPermissions['leaves.view']) && $hrPermissions['leaves.view']) {
            $navItems[$key] = [$label, $url, $icon];
        }
    }
}

$navBadges = [
    'leaves'    => $notifCount,
    'approvals' => $notifCount,
];

$userName  = htmlspecialchars($_SESSION['user_name'] ?? 'samuel eshete');
$userPhone = htmlspecialchars($_SESSION['user_phone'] ?? '0991849032');
// $userRole and $isAdmin already set above
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — <?php echo htmlspecialchars($orgNameAm); ?></title>
    <?php if ($sysLogoUrl): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo $sysLogoUrl; ?>">
        <link rel="shortcut icon" href="<?php echo $sysLogoUrl; ?>">
    <?php endif; ?>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Noto Sans Ethiopic & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- System Bilingual Dictionary & Translation Engine -->
    <script src="js/i18n.js"></script>
    <style>
        /* ============================================================
           WULUDEBRIHAN — Brand Color System
           --wb-primary:        #E6C98E  (gold)
           --wb-primary-light:  #f4e7c8
           --wb-secondary:      #8B4513  (saddle brown = main action color)
           --wb-secondary-hover:#70360e
           --wb-dark:           #333333
           --wb-light:          #F9F9F9
           --wb-accent:         #5D4037  (dark brown headings)
           --wb-border:         #e5dec9
           --sidebar-width:     270px
        ============================================================ */
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        :root {
            --primary:       <?php echo $themePrimary; ?>;
            --primary-hover: <?php echo $themePrimaryHover; ?>;
            --gold:          #E6C98E;
            --gold-dark:     #d4af70;
            --gold-light:    #f4e7c8;
            --accent:        <?php echo $themeAccentColor; ?>;
            --bg:            #F9F9F9;
            --white:         #ffffff;
            --text:          #333333;
            --muted:         #6b5744;
            --border:        #e5dec9;
            --sidebar-w:     270px;
            --wb-primary:    #E6C98E;
            --wb-secondary:  <?php echo $themePrimary; ?>;
            --wb-secondary-hover: <?php echo $themePrimaryHover; ?>;
            --wb-accent:     <?php echo $themeAccentColor; ?>;
            --wb-border:     #e5dec9;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* ── SIDEBAR ─────────────────────────────────────────────── */
        .sidebar {
            width: var(--sidebar-w);
            min-height: 100vh;
            background: <?php echo $sidebarBg; ?>;
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }

        .sidebar-logo {
            padding: 20px 18px 16px;
            border-bottom: 1px solid rgba(230,201,142,0.25);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-logo .logo-icon {
            width: 44px; height: 44px;
            background: var(--gold);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
            color: var(--accent);
        }

        .sidebar-logo .logo-text h2 {
            font-size: 13px; font-weight: 700;
            line-height: 1.3; color: var(--gold);
        }

        .sidebar-logo .logo-text p {
            font-size: 11px; opacity: 0.72; margin-top: 2px;
        }

        .nav-label {
            padding: 14px 18px 6px;
            font-size: 10px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            color: rgba(230,201,142,0.5);
        }

        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 11px 18px;
            color: rgba(255,255,255,0.80);
            text-decoration: none; font-size: 13.5px;
            transition: background 0.18s, color 0.18s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover { background: rgba(230,201,142,0.12); color: var(--gold); }

        .nav-item.active {
            background: rgba(230,201,142,0.20);
            color: var(--gold);
            border-left-color: var(--gold);
            font-weight: 700;
        }

        .nav-item .nav-icon { font-size: 16px; min-width: 20px; text-align: center; }
        .nav-item .nav-text { flex: 1; line-height: 1.3; }

        .nav-badge {
            background: var(--gold); color: var(--accent);
            border-radius: 10px; padding: 1px 7px;
            font-size: 11px; font-weight: 700;
            min-width: 20px; text-align: center;
        }

        .sidebar-user {
            margin-top: auto;
            border-top: 1px solid rgba(230,201,142,0.2);
            padding: 14px 18px;
        }

        .sidebar-user .user-name { font-size: 13px; font-weight: 600; color: var(--gold); }
        .sidebar-user .user-phone { font-size: 11px; opacity: 0.62; margin-top: 2px; }

        .sidebar-session {
            display: flex; align-items: center;
            justify-content: space-between; margin-bottom: 10px;
        }

        .session-dot {
            width: 8px; height: 8px;
            background: #81c784; border-radius: 50%;
            display: inline-block; margin-right: 6px;
        }

        .session-label { font-size: 11px; opacity: 0.62; }

        .btn-logout {
            display: block; width: 100%; margin-top: 10px; padding: 8px;
            background: rgba(230,201,142,0.15);
            border: 1px solid rgba(230,201,142,0.35);
            color: var(--gold); border-radius: 5px;
            text-align: center; font-size: 12px; font-weight: 600;
            text-decoration: none; cursor: pointer;
            transition: background 0.18s;
        }

        .btn-logout:hover { background: rgba(230,201,142,0.28); }

        /* ── MAIN WRAPPER ─────────────────────────────────────────── */
        .main-wrapper {
            margin-left: var(--sidebar-w);
            flex: 1; display: flex; flex-direction: column; min-height: 100vh;
        }

        /* ── TOPBAR ───────────────────────────────────────────────── */
        .topbar {
            background: var(--white);
            border-bottom: 2px solid var(--gold);
            padding: 12px 28px;
            display: flex; align-items: center;
            justify-content: space-between; gap: 16px;
            position: sticky; top: 0; z-index: 900;
            box-shadow: 0 2px 6px rgba(139,69,19,0.08);
        }

        .topbar-left { display: flex; align-items: center; gap: 20px; }

        .topbar-date .ec-date { font-size: 14px; font-weight: 700; color: var(--accent); }
        .topbar-date .gc-date { font-size: 11px; color: var(--muted); margin-top: 2px; }

        .topbar-right { display: flex; align-items: center; gap: 16px; }

        .topbar-role { font-size: 12px; color: var(--muted); }
        .topbar-role strong { color: var(--primary); }

        .lang-toggle {
            display: flex;
            border: 1px solid var(--border); border-radius: 5px; overflow: hidden;
        }

        .lang-toggle button {
            padding: 5px 10px; font-size: 12px;
            border: none; background: none; cursor: pointer; color: var(--muted);
        }

        .lang-toggle button.active { background: var(--primary); color: white; }

        .notif-btn {
            position: relative; background: none; border: none;
            font-size: 20px; cursor: pointer;
            padding: 4px 8px; border-radius: 5px; transition: background 0.15s;
        }

        .notif-btn:hover { background: var(--gold-light); }

        .notif-count {
            position: absolute; top: -2px; right: -2px;
            background: #c62828; color: white;
            border-radius: 10px; font-size: 10px; font-weight: 700;
            padding: 1px 5px; min-width: 17px; text-align: center; line-height: 1.4;
        }

        /* ── PAGE CONTENT ─────────────────────────────────────────── */
        .main-content { flex: 1; padding: 24px 28px; }

        .page-header { margin-bottom: 24px; }
        .page-header h1 { font-size: 22px; color: var(--accent); font-weight: 700; }
        .page-header p  { font-size: 13px; color: var(--muted); margin-top: 4px; }
        .page-header-actions { display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap; }

        /* ── BUTTONS ──────────────────────────────────────────────── */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 18px; border-radius: 6px;
            font-size: 13px; font-weight: 600;
            cursor: pointer; border: none; text-decoration: none;
            transition: all 0.2s; line-height: 1;
        }

        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-hover); transform: translateY(-1px); box-shadow: 0 3px 10px rgba(139,69,19,0.3); }

        .btn-gold { background: var(--gold); color: var(--accent); font-weight: 700; }
        .btn-gold:hover { background: var(--gold-dark); }

        .btn-outline { background: transparent; border: 1.5px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }

        .btn-danger { background: #c62828; color: white; }
        .btn-danger:hover { background: #b71c1c; }

        .btn-secondary { background: #757575; color: white; }
        .btn-secondary:hover { background: #616161; }

        .btn-sm { padding: 6px 12px; font-size: 12px; }

        /* ── CARDS ────────────────────────────────────────────────── */
        .card {
            background: var(--white); border-radius: 10px;
            box-shadow: 0 2px 8px rgba(139,69,19,0.07);
            overflow: hidden; border: 1px solid var(--border);
        }

        .card-header {
            padding: 14px 20px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gold-light);
        }

        .card-header h3 { font-size: 14px; color: var(--accent); font-weight: 700; }
        .card-header p  { font-size: 12px; color: var(--muted); margin-top: 2px; }
        .card-body { padding: 20px; }

        /* ── STAT CARDS ───────────────────────────────────────────── */
        .stat-card {
            background: var(--white); border-radius: 10px;
            padding: 18px 20px;
            box-shadow: 0 2px 8px rgba(139,69,19,0.07);
            display: flex; flex-direction: column; gap: 6px;
            border: 1px solid var(--border);
            border-top: 3px solid var(--gold);
        }

        .stat-card .stat-label { font-size: 11px; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .stat-value { font-size: 32px; font-weight: 800; color: var(--accent); line-height: 1; }
        .stat-card .stat-sub   { font-size: 12px; color: var(--muted); }
        .stat-card .stat-icon  { font-size: 28px; align-self: flex-end; margin-top: -10px; opacity: 0.22; }

        /* ── BADGES ───────────────────────────────────────────────── */
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
        .badge-active   { background: #e8f5e9; color: #2e7d32; }
        .badge-inactive { background: #fff3e0; color: #e65100; }
        .badge-archived { background: #efebe9; color: #4e342e; }
        .badge-pending  { background: #fff8e1; color: #f57f17; }
        .badge-approved { background: #e8f5e9; color: #2e7d32; }
        .badge-rejected { background: #ffebee; color: #c62828; }
        .badge-gold     { background: var(--gold-light); color: var(--accent); border: 1px solid var(--gold); }

        /* ── TABLES ───────────────────────────────────────────────── */
        .table-container {
            background: var(--white); border-radius: 10px;
            box-shadow: 0 2px 8px rgba(139,69,19,0.07);
            overflow: hidden; border: 1px solid var(--border);
        }

        table { width: 100%; border-collapse: collapse; }

        thead { background: var(--gold-light); border-bottom: 2px solid var(--gold); }

        th {
            padding: 12px 14px; text-align: left;
            font-size: 11.5px; font-weight: 700;
            color: var(--accent); text-transform: uppercase;
            letter-spacing: 0.4px; white-space: nowrap;
        }

        td { padding: 12px 14px; font-size: 13px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: var(--gold-light); }
        .td-id { color: var(--primary); font-weight: 700; font-family: monospace; font-size: 12px; }

        /* ── FORMS ────────────────────────────────────────────────── */
        .form-group { margin-bottom: 18px; }

        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--accent); margin-bottom: 6px; }
        .form-label .required { color: #c62828; }

        .form-control {
            width: 100%; padding: 10px 12px;
            border: 1px solid var(--border); border-radius: 6px;
            font-size: 13px; font-family: inherit;
            background: white; color: var(--text);
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(139,69,19,0.12); }
        .form-hint { font-size: 11.5px; color: var(--muted); margin-top: 4px; }

        /* ── ALERTS ───────────────────────────────────────────────── */
        .alert { padding: 12px 16px; border-radius: 6px; font-size: 13px; margin-bottom: 16px; border-left: 4px solid; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border-color: #43a047; }
        .alert-error   { background: #ffebee; color: #c62828; border-color: #e53935; }
        .alert-warning { background: var(--gold-light); color: var(--accent); border-color: var(--gold); }
        .alert-info    { background: #fff8e1; color: var(--accent); border-color: var(--primary); }

        /* ── GRID ─────────────────────────────────────────────────── */
        .grid { display: grid; gap: 20px; }
        .grid-2 { grid-template-columns: repeat(2, 1fr); }
        .grid-3 { grid-template-columns: repeat(3, 1fr); }
        .grid-4 { grid-template-columns: repeat(4, 1fr); }
        .grid-6 { grid-template-columns: repeat(6, 1fr); }

        /* ── PAGINATION ───────────────────────────────────────────── */
        .pagination { display: flex; justify-content: center; gap: 4px; padding: 16px; }
        .page-link { padding: 7px 12px; border: 1px solid var(--border); border-radius: 5px; text-decoration: none; font-size: 13px; color: var(--primary); transition: all 0.15s; }
        .page-link:hover, .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }

        /* ── MODALS ───────────────────────────────────────────────── */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(62,31,13,0.55); z-index: 2000;
            align-items: center; justify-content: center; padding: 20px;
        }

        .modal-overlay.show { display: flex; }

        .modal {
            background: white; border-radius: 10px;
            box-shadow: 0 10px 40px rgba(93,64,55,0.35);
            max-width: 560px; width: 100%; max-height: 90vh; overflow-y: auto;
        }

        .modal-header {
            padding: 16px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: var(--gold-light);
        }

        .modal-header h3 { font-size: 15px; color: var(--accent); font-weight: 700; }
        .modal-close { background: none; border: none; font-size: 22px; cursor: pointer; color: var(--muted); line-height: 1; padding: 0 4px; }
        .modal-close:hover { color: var(--accent); }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 14px 24px; border-top: 1px solid var(--border); display: flex; gap: 10px; justify-content: flex-end; background: #fdf8f0; }

        /* ── MISC ─────────────────────────────────────────────────── */
        .access-notice { background: var(--gold-light); border: 1px solid var(--gold); border-radius: 6px; padding: 10px 14px; font-size: 12.5px; color: var(--accent); margin-bottom: 16px; }

        .empty-state { text-align: center; padding: 50px 20px; color: var(--muted); }
        .empty-state .empty-icon { font-size: 48px; margin-bottom: 12px; opacity: 0.32; }
        .empty-state h3 { font-size: 16px; color: var(--accent); margin-bottom: 6px; }

        .section-divider { font-size: 13px; font-weight: 700; color: var(--accent); padding: 10px 0 8px; border-bottom: 2px solid var(--gold); margin-bottom: 18px; }

        .text-muted   { color: var(--muted); }
        .text-primary { color: var(--primary); }
        .text-gold    { color: var(--gold-dark); }
        .fw-bold      { font-weight: 700; }
        .mb-0         { margin-bottom: 0; }
        .mt-16        { margin-top: 16px; }
        .d-flex       { display: flex; }
        .align-center { align-items: center; }
        .gap-8        { gap: 8px; }
        .gap-12       { gap: 12px; }
        .justify-between { justify-content: space-between; }

        .sidebar-toggle { display: none; background: none; border: none; font-size: 22px; cursor: pointer; padding: 4px; color: var(--accent); }

        /* ── RESPONSIVE ───────────────────────────────────────────── */
        @media (max-width: 1024px) { :root { --sidebar-w: 230px; } }

        @media (max-width: 768px) {
            :root { --sidebar-w: 270px; }
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
            .sidebar-toggle { display: block; }
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
            .grid-3 { grid-template-columns: repeat(2, 1fr); }
            .grid-6 { grid-template-columns: repeat(3, 1fr); }
            .main-content { padding: 16px; }
        }

        @media (max-width: 480px) {
            .grid-2, .grid-3, .grid-4, .grid-6 { grid-template-columns: 1fr; }
        }

        @media print {
            .sidebar, .topbar, .page-header-actions, .btn { display: none !important; }
            .main-wrapper { margin-left: 0 !important; }
        }

        /* ============================================================
           MEMBER PROFILE CUSTOM CSS — OFFICIAL DESIGN
        ============================================================ */
        :root {--wb-primary: #E6C98E;--wb-primary-light: #f4e7c8;--wb-secondary: #8B4513;--wb-secondary-hover: #70360e;--wb-dark: #333333;--wb-light: #F9F9F9;--wb-accent: #5D4037;--wb-border: #e5dec9;--sidebar-width: 270px;}body {font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif;background-color: var(--wb-light);color: var(--wb-dark);overflow-x: hidden;}/* Custom Scrollbar */::-webkit-scrollbar { width: 6px; height: 6px; }::-webkit-scrollbar-track { background: #f1f1f1; }::-webkit-scrollbar-thumb { background: #c5b496; border-radius: 4px; }::-webkit-scrollbar-thumb:hover { background: var(--wb-secondary); }/* Sidebar Styling */#sidebar {width: var(--sidebar-width);min-height: 100vh;background: linear-gradient(180deg, var(--wb-accent) 0%, #3e2923 100%);color: #fff;transition: all 0.3s ease;z-index: 1040;box-shadow: 2px 0 12px rgba(0,0,0,0.08);}.sidebar-brand {background-color: rgba(0, 0, 0, 0.18);border-bottom: 1px solid rgba(230, 201, 142, 0.25);padding: 1.25rem 1rem;}.brand-emblem {width: 44px;height: 44px;background: var(--wb-primary);color: var(--wb-secondary);border-radius: 12px;display: flex;align-items: center;justify-content: center;font-size: 1.4rem;font-weight: bold;box-shadow: 0 4px 8px rgba(0,0,0,0.2);flex-shrink: 0;overflow: hidden;}.brand-emblem img {width: 100%;height: 100%;object-fit: cover;display: block;}.nav-link-wb {color: rgba(255, 255, 255, 0.82);padding: 0.72rem 1.2rem;margin: 0.16rem 0.75rem;border-radius: 10px;display: flex;align-items: center;gap: 12px;font-weight: 500;transition: all 0.2s ease;cursor: pointer;text-decoration: none;}.nav-link-wb:hover {background-color: rgba(230, 201, 142, 0.16);color: var(--wb-primary);}.nav-link-wb.active {background-color: var(--wb-primary);color: var(--wb-dark);font-weight: 700;box-shadow: 0 4px 10px rgba(0,0,0,0.15);}.nav-link-wb i {font-size: 1.15rem;}/* Main Wrapper */#main-wrapper {flex: 1;min-width: 0;display: flex;flex-direction: column;}/* Top Navbar */.topbar-wb {background-color: #ffffff;border-bottom: 2px solid var(--wb-primary);padding: 0.75rem 1.5rem;position: sticky;top: 0;z-index: 1030;box-shadow: 0 2px 10px rgba(0,0,0,0.03);}.ethiopian-date-badge {background: linear-gradient(135deg, #fdf8ee 0%, var(--wb-primary-light) 100%);border: 1px solid var(--wb-primary);color: var(--wb-accent);border-radius: 10px;padding: 0.4rem 0.85rem;display: inline-flex;align-items: center;gap: 10px;}/* Brand Buttons & Badges */.btn-wb-primary {background-color: var(--wb-secondary);border-color: var(--wb-secondary);color: #fff;border-radius: 8px;font-weight: 500;transition: all 0.2s;}.btn-wb-primary:hover, .btn-wb-primary:focus {background-color: var(--wb-secondary-hover);border-color: var(--wb-secondary-hover);color: #fff;}.btn-wb-gold {background-color: var(--wb-primary);border-color: #d8b775;color: var(--wb-dark);border-radius: 8px;font-weight: 600;}.btn-wb-gold:hover {background-color: #dcbb78;color: var(--wb-dark);}.btn-wb-outline {border: 1px solid var(--wb-secondary);color: var(--wb-secondary);background: transparent;border-radius: 8px;}.btn-wb-outline:hover {background-color: var(--wb-secondary);color: #fff;}/* Cards */.card-wb {background: #ffffff;border: 1px solid var(--wb-border);border-radius: 14px;box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);transition: transform 0.2s ease, box-shadow 0.2s ease;}.kpi-card:hover {transform: translateY(-2px);box-shadow: 0 6px 18px rgba(93, 64, 55, 0.09);}.kpi-icon {width: 50px;height: 50px;border-radius: 12px;display: flex;align-items: center;justify-content: center;font-size: 1.45rem;}/* Section Headers in Forms */.form-section-title {background-color: var(--wb-primary-light);color: var(--wb-accent);border-left: 4px solid var(--wb-secondary);padding: 0.65rem 1rem;border-radius: 0 8px 8px 0;font-weight: 700;margin-bottom: 1.25rem;display: flex;align-items: center;gap: 8px;}/* Table Styling */.table-wb thead th {background-color: #f6efe0;color: var(--wb-accent);font-weight: 700;border-bottom: 2px solid var(--wb-primary);white-space: nowrap;}.table-wb tbody tr {vertical-align: middle;}/* Member Photo & Avatar Styles */.avatar-circle {width: 42px;height: 42px;border-radius: 50%;object-fit: cover;border: 2px solid var(--wb-primary);background-color: var(--wb-primary-light);color: var(--wb-secondary);display: inline-flex;align-items: center;justify-content: center;font-weight: 700;overflow: hidden;flex-shrink: 0;}.avatar-circle img {width: 100%;height: 100%;object-fit: cover;display: block;}.avatar-sm {width: 32px;height: 32px;font-size: 0.78rem;}.profile-photo-box {width: 112px;height: 112px;border-radius: 50%;background: var(--wb-primary-light);border: 3px solid var(--wb-secondary);color: var(--wb-secondary);font-size: 2.2rem;font-weight: 700;overflow: hidden;display: flex;align-items: center;justify-content: center;position: relative;}.profile-photo-box img {width: 100%;height: 100%;object-fit: cover;display: block;}.reg-photo-preview {width: 72px;height: 72px;border-radius: 50%;border: 2px dashed var(--wb-secondary);background-color: var(--wb-primary-light);color: var(--wb-secondary);display: flex;align-items: center;justify-content: center;overflow: hidden;flex-shrink: 0;}.reg-photo-preview img {width: 100%;height: 100%;object-fit: cover;}/* Mobile Responsive Sidebar */@media (max-width: 991.98px) {#sidebar {position: fixed;left: calc(-1 * var(--sidebar-width));top: 0;bottom: 0;z-index: 1050;}#sidebar.show, #sidebar.open {left: 0 !important;transform: translateX(0) !important;}.sidebar-backdrop {position: fixed;inset: 0;background: rgba(0,0,0,0.45);z-index: 1035;display: none;}.sidebar-backdrop.show {display: block;}}/* Switch styling */.form-check-input:checked {background-color: var(--wb-secondary);border-color: var(--wb-secondary);}.badge-wb-id {background-color: var(--wb-primary-light);color: var(--wb-secondary);border: 1px solid var(--wb-primary);font-family: 'Inter', monospace;font-weight: 600;}.timeline-item {position: relative;padding-left: 1.75rem;padding-bottom: 1.25rem;border-left: 2px solid var(--wb-primary);}.timeline-item::before {content: '';position: absolute;left: -7px;top: 4px;width: 12px;height: 12px;border-radius: 50%;background-color: var(--wb-secondary);border: 2px solid #fff;}/* Excel Upload Dropzone & Auto-Fill Highlight */.excel-dropzone {border: 2px dashed var(--wb-secondary);background-color: #fdf9f0;border-radius: 12px;padding: 1.75rem 1rem;text-align: center;cursor: pointer;transition: all 0.2s ease;}.excel-dropzone:hover, .excel-dropzone.dragover {background-color: var(--wb-primary-light);border-color: var(--wb-accent);}.autofill-flash {animation: wbFlash 1.6s ease;}@keyframes wbFlash {0% { background-color: #ffe082; border-color: var(--wb-secondary); }100% { background-color: #ffffff; }}/* =====================================================================OFFICIAL PRINT & PDF DOSSIER STYLES (Clean 2-Page Structured Layout)====================================================================== */#officialPrintDossier {display: none;}@media print {@page {size: A4 portrait;margin: 12mm 14mm;}body {background: #ffffff !important;color: #111111 !important;font-family: 'Noto Sans Ethiopic', 'Inter', sans-serif !important;-webkit-print-color-adjust: exact !important;print-color-adjust: exact !important;}/* Hide interactive app layout during print */#sidebar,#sidebarBackdrop,.topbar-wb,#wbToast,.no-print,#page-profile > :not(#officialPrintDossier) {display: none !important;}#main-wrapper,main,#page-profile {display: block !important;margin: 0 !important;padding: 0 !important;width: 100% !important;}/* Show the clean official 2-page dossier */#officialPrintDossier {display: block !important;width: 100% !important;}.dossier-header {text-align: center;border-bottom: 2px solid #8B4513;padding-bottom: 10px;margin-bottom: 14px;}.dossier-meta-bar {display: flex;justify-content: space-between;font-size: 11.5px;color: #444;margin-bottom: 14px;border-bottom: 1px solid #e5dec9;padding-bottom: 6px;}.dossier-identity-box {display: flex;align-items: center;gap: 18px;background: #fdf9f0;border: 1px solid #e5dec9;border-radius: 10px;padding: 12px 16px;margin-bottom: 16px;}.dossier-photo {width: 86px;height: 86px;border-radius: 50%;border: 3px solid #8B4513;overflow: hidden;flex-shrink: 0;display: flex;align-items: center;justify-content: center;background: #f4e7c8;font-weight: 700;font-size: 1.5rem;color: #8B4513;}.dossier-photo img {width: 100%;height: 100%;object-fit: cover;}.dossier-section-bar {background-color: #f4e7c8;color: #5D4037;border-left: 4px solid #8B4513;font-weight: 700;font-size: 13px;padding: 6px 10px;margin-top: 12px;margin-bottom: 0;}.dossier-table {width: 100%;border-collapse: collapse;font-size: 12px;margin-bottom: 12px;}.dossier-table td {border: 1px solid #dcd4c0;padding: 6px 10px;vertical-align: middle;}.dossier-table td.lbl-col {width: 42%;background-color: #faf7f0;font-weight: 600;color: #333;}.dossier-table td.val-col {width: 58%;color: #111;}.dossier-page-break {page-break-before: always;break-before: page;}.dossier-footer-box {margin-top: 20px;padding-top: 12px;border-top: 1.5px solid #8B4513;font-size: 12px;}.dossier-signature-row {display: flex;justify-content: space-between;align-items: flex-end;margin-top: 34px;}.dossier-sig-line {border-top: 1px solid #333;width: 220px;text-align: center;padding-top: 4px;font-size: 11.5px;font-weight: 600;}}
/* Solid High-Specificity Active Button & Outline Styling */
.btn.btn-wb-primary, .btn.btn-wb-primary.active, .btn-wb-primary, .btn-wb-primary.active, .btn-group > .btn.btn-wb-primary.active, .btn-group > .btn.btn-wb-primary { background-color: #8B4513 !important; border-color: #8B4513 !important; color: #ffffff !important; }
.btn.btn-wb-outline, .btn-wb-outline, .btn-group > .btn.btn-wb-outline { background-color: #ffffff !important; border: 1.5px solid #8B4513 !important; color: #8B4513 !important; }
.btn.btn-wb-outline:hover, .btn-wb-outline:hover { background-color: #8B4513 !important; color: #ffffff !important; }

/* ============================================================
   LIGHT & DARK MODE SUPPORT
============================================================ */
html[data-theme="dark"] {
    --bg: #121418;
    --white: #1b1e24;
    --text: #e6e8ec;
    --muted: #a4acb9;
    --border: #2e333d;
    --wb-light: #121418;
    --wb-dark: #e6e8ec;
    --wb-accent: #e6c98e;
    --wb-border: #2e333d;
    --wb-primary-light: #2a241b;
    --gold-light: #2a241b;
}
html[data-theme="dark"] body {
    background-color: #121418 !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .topbar-wb {
    background-color: #1b1e24 !important;
    border-bottom-color: #5a4626 !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .ethiopian-date-badge {
    background: linear-gradient(135deg, #252119 0%, #2e271c 100%) !important;
    border-color: #6b522c !important;
    color: #e6c98e !important;
}
html[data-theme="dark"] .card,
html[data-theme="dark"] .card-wb,
html[data-theme="dark"] .kpi-card,
html[data-theme="dark"] .prof-card,
html[data-theme="dark"] .modal-content,
html[data-theme="dark"] .dropdown-menu,
html[data-theme="dark"] .list-group-item {
    background-color: #1b1e24 !important;
    border-color: #2e333d !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .sidebar {
    background: linear-gradient(180deg, #2b211a 0%, #161311 100%) !important;
    border-right: 1px solid #2e333d;
}
html[data-theme="dark"] .kpi-label,
html[data-theme="dark"] .kpi-subtext,
html[data-theme="dark"] .page-subtitle,
html[data-theme="dark"] .dash-subtitle {
    color: #b0b8c5 !important;
}
html[data-theme="dark"] .kpi-num {
    color: #f4f6f9 !important;
}
html[data-theme="dark"] .card-wb-badge {
    background-color: #2b251b !important;
    color: #e6c98e !important;
    border: 1px solid #5a4626 !important;
}
html[data-theme="dark"] .btn-wb-gold,
html[data-theme="dark"] .btn-wb-gold:hover,
html[data-theme="dark"] .btn-wb-gold:focus {
    background-color: #E6C98E !important;
    border-color: #d4af70 !important;
    color: #231812 !important;
}
html[data-theme="dark"] .bg-white {
    background-color: #1b1e24 !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .bg-light,
html[data-theme="dark"] .modal-footer.bg-light,
html[data-theme="dark"] .modal-body.bg-light {
    background-color: #15171c !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .info-field-box,
html[data-theme="dark"] .physical-id-card-box,
html[data-theme="dark"] .excel-dropzone {
    background-color: #22262e !important;
    border-color: #343944 !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .info-field-lbl,
html[data-theme="dark"] .text-muted {
    color: #a4acb9 !important;
}
html[data-theme="dark"] .info-field-val,
html[data-theme="dark"] .text-dark {
    color: #e6e8ec !important;
}
html[data-theme="dark"] .table,
html[data-theme="dark"] .table-wb {
    --bs-table-bg: #1b1e24;
    --bs-table-color: #e6e8ec;
    --bs-table-border-color: #2e333d;
    --bs-table-striped-bg: #20242b;
    --bs-table-hover-bg: #262b34;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .table-wb thead th {
    background-color: #252932 !important;
    color: #e6c98e !important;
    border-bottom-color: #5a4626 !important;
}
html[data-theme="dark"] .form-control,
html[data-theme="dark"] .form-select,
html[data-theme="dark"] .form-control-wb,
html[data-theme="dark"] .form-select-wb {
    background-color: #22262e !important;
    border-color: #383e4a !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .form-control::placeholder {
    color: #7d8594 !important;
}
html[data-theme="dark"] .btn.btn-wb-outline,
html[data-theme="dark"] .btn-wb-outline {
    background-color: #1b1e24 !important;
    border-color: #c89f5d !important;
    color: #e6c98e !important;
}
html[data-theme="dark"] .btn.btn-wb-outline:hover,
html[data-theme="dark"] .btn-wb-outline:hover {
    background-color: #8B4513 !important;
    color: #ffffff !important;
}
html[data-theme="dark"] .btn-light {
    background-color: #252932 !important;
    border-color: #383e4a !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .ec-dp-popup {
    background-color: #1b1e24 !important;
    border-color: #4a4030 !important;
    color: #e6e8ec !important;
}
html[data-theme="dark"] .ec-dp-day {
    color: #e6e8ec !important;
}
html[data-theme="dark"] .ec-dp-day:hover {
    background-color: #2e271c !important;
}
html[data-theme="dark"] .ec-dp-select,
html[data-theme="dark"] .ec-dp-nav,
html[data-theme="dark"] .ec-dp-btn {
    background-color: #252932 !important;
    border-color: #383e4a !important;
    color: #e6c98e !important;
}
html[data-theme="dark"] .id-card-face,
html[data-theme="dark"] .id-card-face .bg-white,
html[data-theme="dark"] .id-card-face .text-dark {
    background-color: #ffffff !important;
    color: #222222 !important;
}
html[data-theme="dark"] .id-card-face .text-muted {
    color: #666666 !important;
}
.theme-toggle-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--wb-border);
    background: var(--white);
    color: var(--wb-accent);
    cursor: pointer;
    transition: all 0.2s ease;
}
.theme-toggle-btn:hover {
    background: var(--wb-primary-light);
}
    </style>
    <script>
    (function () {
        try {
            var t = localStorage.getItem('wb_theme') || 'light';
            if (t === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                document.documentElement.setAttribute('data-bs-theme', 'dark');
            }
        } catch (e) {}
    })();
    </script>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon" id="sidebarLogoEmblem" style="overflow:hidden; padding:0; display:flex; align-items:center; justify-content:center; border-radius:12px; background:var(--gold);">
            <?php if ($sysLogoUrl): ?>
                <img src="<?php echo $sysLogoUrl; ?>" alt="Logo" style="width:100%; height:100%; object-fit:cover; display:block; border-radius:12px;">
            <?php else: ?>
                <span style="font-size:22px; color:var(--accent);">✝</span>
            <?php endif; ?>
        </div>
        <div class="logo-text" style="flex:1;">
            <h2><?php echo htmlspecialchars(($_lang === 'en') ? 'Wuludebrihan Sunday School' : $orgNameAm); ?></h2>
            <p><?php echo htmlspecialchars(($_lang === 'en') ? ($settings['org_name_en'] ?? 'Menbere Sebhat Kidest Selasse Church') : ($settings['parish_name'] ?? 'መንበረ ስብሐት ቅድስት ሥላሴ ቤተክርስቲያን')); ?></p>
        </div>
        <button type="button" class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Close menu" style="color:#fff; font-size:24px; line-height:1; margin-left:4px;">&times;</button>
    </div>

    <div class="nav-label"><?php echo htmlspecialchars($_nav['menu']); ?></div>

    <?php foreach ($navItems as $key => [$label, $url, $icon]): ?>
        <?php
        $isActive = ($activePage === $key);
        $badge    = $navBadges[$key] ?? 0;
        $classes  = 'nav-item' . ($isActive ? ' active' : '');
        ?>
        <a href="<?php echo $url; ?>" class="<?php echo $classes; ?>">
            <span class="nav-icon"><?php echo $icon; ?></span>
            <span class="nav-text"><?php echo htmlspecialchars($label); ?></span>
            <?php if ($badge > 0): ?>
                <span class="nav-badge"><?php echo $badge; ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>

    <div class="sidebar-user">
        <div class="sidebar-session">
            <span><span class="session-dot"></span><span class="session-label"><?php echo htmlspecialchars($_nav['session']); ?></span></span>
        </div>
        <div class="user-name"><?php echo $userName; ?></div>
        <div class="user-phone"><?php echo $userPhone; ?></div>
        <div style="margin-top:6px;">
            <?php if ($isAdmin): ?>
                <span style="display:inline-flex; align-items:center; gap:4px; background:rgba(230,201,142,0.25); border:1px solid rgba(230,201,142,0.45); color:var(--gold); font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:20px; text-transform:uppercase; letter-spacing:0.6px;">
                    👑 <?php echo ($_lang === 'en') ? 'Super Admin' : 'ዋና አስተዳዳሪ'; ?>
                </span>
            <?php elseif ($isVisitor): ?>
                <span style="display:inline-flex; align-items:center; gap:4px; background:rgba(16,185,129,0.22); border:1px solid rgba(16,185,129,0.45); color:#a7f3d0; font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:20px; text-transform:uppercase; letter-spacing:0.6px;">
                    👁️ <?php echo ($_lang === 'en') ? 'Visitor (View & Report)' : 'ጎብኚ (Visitor)'; ?>
                </span>
            <?php else: ?>
                <span style="display:inline-flex; align-items:center; gap:4px; background:rgba(100,180,255,0.18); border:1px solid rgba(100,180,255,0.35); color:#a8d4ff; font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:20px; text-transform:uppercase; letter-spacing:0.6px;">
                    👤 <?php echo ($_lang === 'en') ? 'HR Officer' : 'HR ባለሙያ'; ?>
                </span>
            <?php endif; ?>
        </div>
        <a href="logout.php" class="btn-logout"><?php echo htmlspecialchars($_nav['logout']); ?></a>
    </div>
</nav>

<!-- MAIN WRAPPER -->
<div class="main-wrapper" id="main-wrapper">

    <!-- TOP NAVBAR -->
    <header class="topbar-wb d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary d-lg-none" type="button" onclick="toggleSidebar()" aria-label="Toggle Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <!-- Live Ethiopian Calendar Display -->
            <div class="ethiopian-date-badge">
                <i class="bi bi-calendar3 fs-5 text-secondary"></i>
                <div>
                    <div class="fw-bold lh-sm" id="ethiopianDateDisplay" style="font-size: 0.92rem;"><?php echo htmlspecialchars($ecDate); ?></div>
                    <div class="text-muted lh-sm" id="gregorianDateDisplay" style="font-size: 0.74rem;"><?php echo htmlspecialchars($gcDate); ?> G.C.</div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <!-- Light / Dark Mode Toggle -->
            <button type="button" class="theme-toggle-btn" id="themeToggleBtn" onclick="toggleThemeMode()" title="<?php echo ($_lang === 'en') ? 'Toggle Light / Dark Mode' : 'ብርሃን / ጨለማ ገጽታ ቀይር'; ?>" aria-label="Toggle Light/Dark Mode">
                <i class="bi bi-moon-stars-fill" id="themeToggleIcon"></i>
            </button>

            <!-- Language Toggle Switcher -->
            <div class="btn-group btn-group-sm" role="group" aria-label="Language Switcher">
                <button type="button" class="btn <?php echo ($_lang === 'am') ? 'btn-wb-primary active' : 'btn-wb-outline'; ?>" id="btnLangAm" onclick="setLanguage('am')">አማርኛ</button>
                <button type="button" class="btn <?php echo ($_lang === 'en') ? 'btn-wb-primary active' : 'btn-wb-outline'; ?>" id="btnLangEn" onclick="setLanguage('en')">English</button>
            </div>

            <!-- Notification Bell Dropdown (Admin & HR only) -->
            <?php if (!$isVisitor): ?>
            <div class="dropdown">
                <button class="btn btn-light border position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 38px; height: 38px;">
                    <i class="bi bi-bell-fill text-secondary"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifCountBadge" style="<?php echo ($notifCount > 0 ? '' : 'display:none;'); ?>"><?php echo $notifCount; ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width: 310px; border-radius: 12px;">
                    <li class="px-2 py-1 border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-bold small" data-i18n="notifications"><?php echo ($_lang === 'en') ? 'Notifications' : 'ማሳወቂያዎች'; ?></span>
                        <span class="badge bg-warning text-dark" id="notifDropdownCount"><?php echo $notifCount; ?></span>
                    </li>
                    <div id="notificationList" class="py-1" style="max-height: 250px; overflow-y: auto;">
                        <?php if ($notifCount === 0): ?>
                            <div class="text-center text-muted small py-3"><?php echo ($_lang === 'en') ? 'No new notifications' : 'ምንም አዲስ ማሳወቂያ የለም'; ?></div>
                        <?php else: ?>
                            <?php foreach ($pendingChanges as $pc): ?>
                                <li class="px-2 py-2 border-bottom small list-unstyled">
                                    <div class="fw-bold text-dark">#<?php echo htmlspecialchars($pc['id']); ?>: <?php echo htmlspecialchars($pc['member_name'] ?? 'Member'); ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <?php echo htmlspecialchars(($_lang === 'en') ? ($pc['field_label_en'] ?: $pc['field_name']) : ($pc['field_label_am'] ?: $pc['field_name'])); ?> →
                                        <span class="text-success fw-semibold"><?php echo htmlspecialchars($pc['new_value']); ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                            <?php foreach ($pendingLeaves as $pl): ?>
                                <li class="px-2 py-2 border-bottom small list-unstyled">
                                    <div class="fw-bold text-dark">Leave #<?php echo htmlspecialchars($pl['id']); ?>: <?php echo htmlspecialchars($pl['member_name'] ?? 'Member'); ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <?php echo htmlspecialchars($pl['leave_type']); ?> (<?php echo htmlspecialchars($pl['reason'] ?? ''); ?>)
                                    </div>
                                </li>
                            <?php endforeach; ?>
                            <?php foreach ($notifRows as $nr): ?>
                                <li class="px-2 py-2 border-bottom small list-unstyled" style="background-color: #fffbeb;">
                                    <div class="fw-bold text-dark d-flex align-items-center gap-1">
                                        <i class="bi bi-bell-fill text-warning" style="font-size:12px;"></i>
                                        <span><?php echo htmlspecialchars($nr['title']); ?></span>
                                    </div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <?php echo htmlspecialchars($nr['message']); ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <li class="border-top pt-1 text-center list-unstyled">
                        <a class="dropdown-item small text-primary fw-semibold rounded" href="approvals.php" data-i18n="view_all_approvals"><?php echo ($_lang === 'en') ? 'View All Approvals' : 'ሁሉንም ጥያቄዎች ይመልከቱ'; ?></a>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- GLOBAL ALERT / TOAST CONTAINER -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080">
        <div id="wbToast" class="toast align-items-center text-white border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2" id="wbToastMessage"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- PAGE CONTENT -->
    <div class="main-content">

<script>
function toggleSidebar() {
    var sb = document.getElementById('sidebar');
    if (sb) {
        sb.classList.toggle('open');
        sb.classList.toggle('show');
    }
}
document.addEventListener('click', function(e) {
    var sb = document.getElementById('sidebar');
    if (!sb || (!sb.classList.contains('open') && !sb.classList.contains('show'))) return;
    if (!sb.contains(e.target) && !e.target.closest('.sidebar-toggle') && !e.target.closest('[onclick*="toggleSidebar"]')) {
        sb.classList.remove('open', 'show');
    }
});
document.addEventListener('click', function(e) {
    var sb = document.getElementById('sidebar');
    if (sb && window.innerWidth <= 992 && !sb.contains(e.target) && !e.target.closest('[onclick="toggleSidebar()"]')) {
        sb.classList.remove('open');
    }
});
document.addEventListener('DOMContentLoaded', function() {
    if (typeof applyTranslations === 'function') {
        applyTranslations('<?php echo $_lang; ?>');
    }
});
function switchSessionAccount(accountId) {
    fetch('api/auth.php?action=switch-account', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ account_id: accountId })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            window.location.reload();
        } else {
            alert(d.message || 'Error switching account');
        }
    })
    .catch(e => {
        console.error(e);
        window.location.reload();
    });
}
function showToast(message, type = 'info') {
    const toastEl = document.getElementById('wbToast');
    const msgEl = document.getElementById('wbToastMessage');
    if (!toastEl || !msgEl) {
        alert(message);
        return;
    }
    const bgMap = {
        success: 'bg-success',
        danger: 'bg-danger',
        warning: 'bg-warning text-dark',
        info: 'bg-info text-dark',
        dark: 'bg-dark'
    };
    toastEl.className = 'toast align-items-center text-white border-0 shadow-lg ' + (bgMap[type] || 'bg-dark');
    msgEl.innerHTML = `<i class="bi bi-info-circle-fill fs-5"></i> <span>${message}</span>`;
    if (window.bootstrap && bootstrap.Toast) {
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
    } else {
        toastEl.classList.add('show');
        setTimeout(() => toastEl.classList.remove('show'), 4000);
    }
}
function navigateTo(page) {
    const pageMap = {
        dashboard: 'dashboard.php',
        members: 'members-list.php',
        deceased: 'deceased-members.php',
        register: 'register-member.php',
        profile: 'member-profile.php',
        reports: 'reports.php',
        attendance: 'attendance.php',
        leaves: 'leaves.php',
        formfields: 'form-fields.php',
        approvals: 'approvals.php',
        hrstaff: 'hr-staff.php',
        settings: 'settings.php',
        manual: 'system-manual.php'
    };
    if (pageMap[page]) {
        window.location.href = pageMap[page];
    } else {
        window.location.href = page + '.php';
    }
}
const EthiopicCalendar = {
    monthsAm: ["መስከረም", "ጥቅምት", "ኅዳር", "ታኅሣሥ", "ጥር", "የካቲት", "መጋቢት", "ሚያዝያ", "ግንቦት", "ሰኔ", "ሐምሌ", "ነሐሴ", "ጳጉሜ"],
    monthsEn: ["Meskerem", "Tikimt", "Hidar", "Tahsas", "Tir", "Yekatit", "Megabit", "Miazia", "Ginbot", "Sene", "Hamle", "Nehase", "Pagume"],
    gregorianToJDN(y, m, d) {
        const a = Math.floor((14 - m) / 12);
        const yr = y + 4800 - a;
        const mo = m + 12 * a - 3;
        return d + Math.floor((153 * mo + 2) / 5) + 365 * yr + Math.floor(yr / 4) - Math.floor(yr / 100) + Math.floor(yr / 400) - 32045;
    },
    gregorianToEthiopic(gy, gm, gd) {
        const jdn = this.gregorianToJDN(gy, gm, gd);
        const r = (jdn - 1723856) % 1461;
        const n = (r % 365) + 365 * Math.floor(r / 1460);
        const year = 4 * Math.floor((jdn - 1723856) / 1461) + Math.floor(r / 365) - Math.floor(r / 1460);
        const month = Math.floor(n / 30) + 1;
        const day = (n % 30) + 1;
        return { year, month, day, monthAm: this.monthsAm[month - 1], monthEn: this.monthsEn[month - 1] };
    }
};
function initLiveEthiopianDate() {
    const now = new Date();
    const eth = EthiopicCalendar.gregorianToEthiopic(now.getFullYear(), now.getMonth() + 1, now.getDate());
    const gregMonths = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    const ethEl = document.getElementById('ethiopianDateDisplay');
    const gregEl = document.getElementById('gregorianDateDisplay');
    if (ethEl) ethEl.textContent = `${eth.monthAm} ${eth.day} ቀን ${eth.year} ዓ.ም`;
    if (gregEl) gregEl.textContent = `${eth.monthEn} ${eth.day}, ${eth.year} E.C. | ${gregMonths[now.getMonth()]} ${now.getDate()}, ${now.getFullYear()} G.C.`;
}
function applyThemeMode(theme) {
    const isDark = (theme === 'dark');
    if (isDark) {
        document.documentElement.setAttribute('data-theme', 'dark');
        document.documentElement.setAttribute('data-bs-theme', 'dark');
    } else {
        document.documentElement.removeAttribute('data-theme');
        document.documentElement.setAttribute('data-bs-theme', 'light');
    }
    const icon = document.getElementById('themeToggleIcon');
    if (icon) {
        icon.className = isDark ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars-fill';
    }
    try { localStorage.setItem('wb_theme', isDark ? 'dark' : 'light'); } catch (e) {}
}
function toggleThemeMode() {
    const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    applyThemeMode(cur === 'dark' ? 'light' : 'dark');
}
document.addEventListener('DOMContentLoaded', function() {
    initLiveEthiopianDate();
    try {
        applyThemeMode(localStorage.getItem('wb_theme') || 'light');
    } catch (e) {}
});
</script>
