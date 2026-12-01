<?php
/**
 * Wuludebrihan Sunday School Management System
 * System Settings & Branding (የሲስተም ቅንብሮች እና አርማ)
 * Official Ethiopian Orthodox Church Theme & Operational Governance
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

// ── 1. Handle Full System JSON Backup Export ──────────────────────────────────
if (isset($_GET['export_backup']) && $isAdmin) {
    try {
        $settingsStmt = $db->query("SELECT * FROM system_settings LIMIT 1");
        $sysSettings  = $settingsStmt->fetch() ?: [];

        $adminStmt = $db->query("SELECT id, full_name, phone, title, email, created_at, updated_at FROM admin_accounts LIMIT 1");
        $admAccount = $adminStmt->fetch() ?: [];

        $hrStmt = $db->query("SELECT id, full_name, phone, department, email, status, created_at, updated_at FROM hr_officers ORDER BY full_name ASC");
        $hrList = $hrStmt->fetchAll() ?: [];

        $permsStmt = $db->query("SELECT hr_officer_id, permission_key, permission_label_am, permission_label_en, enabled FROM hr_permissions ORDER BY hr_officer_id, permission_key ASC");
        $permsList = $permsStmt->fetchAll() ?: [];

        $fieldsStmt = $db->query("SELECT * FROM form_fields ORDER BY display_order ASC");
        $fieldsList = $fieldsStmt->fetchAll() ?: [];

        $membersStmt = $db->query("SELECT id, full_name, christian_name, gender, birthdate, phone, department, current_class, status, registered_date, created_at FROM members ORDER BY id ASC");
        $membersList = $membersStmt->fetchAll() ?: [];

        $backupPayload = [
            'application'       => 'Wuludebrihan Sunday School MS',
            'version'           => '2.0.0',
            'exported_at'       => date('Y-m-d H:i:s'),
            'exported_by'       => $user['user_name'] ?? 'Administrator',
            'system_settings'   => $sysSettings,
            'admin_account'     => $admAccount,
            'hr_officers'       => $hrList,
            'hr_permissions'    => $permsList,
            'form_fields'       => $fieldsList,
            'members'           => $membersList,
            'members_count'     => count($membersList)
        ];

        (new AuthService())->logAudit(
            'BACKUP_EXPORTED',
            $user['user_id'],
            $user['user_role'],
            'Full system JSON backup downloaded (' . count($membersList) . ' members)',
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="wuludebrihan_system_backup_' . date('Y-m-d_His') . '.json"');
        echo json_encode($backupPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } catch (\Exception $e) {
        die('Error generating backup: ' . htmlspecialchars($e->getMessage()));
    }
}

// ── 2. Fetch Current Settings ────────────────────────────────────────────────
$stmt     = $db->query('SELECT * FROM system_settings LIMIT 1');
$settings = $stmt->fetch() ?: [];

$successMsg = '';
$errorMsg   = '';

// ── 3. Handle Form Submission (Save or Reset) ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    try {
        $action = $_POST['action'] ?? 'save';

        if ($action === 'reset') {
            // Reset to defaults
            $defaultQuery = "UPDATE system_settings SET 
                org_name_am = 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት',
                org_name_en = 'Wuludebrihan Sunday School',
                parish_name = 'የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተ ክርስቲያን',
                id_prefix = 'WB-',
                id_validity = '2019 - 2021 ዓ.ም',
                default_lang = 'am',
                default_city = 'አዲስ አበባ (Addis Ababa)',
                theme_accent = 'classic',
                id_back_notice = 'ይህ መታወቂያ የውሉደ ብርሃን ሰንበት ትምህርት ቤት ንብረት ነው። ቢጠፋ በአቅራቢያዎ ለሚገኝ የሰንበት ት/ቤት ጽ/ቤት ወይም ከታች በተጠቀሰው ስልክ ያሳውቁ።',
                mask_fayda = 1,
                show_qr_on_id = 1,
                show_blood_on_id = 0,
                updated_at = NOW()";

            $db->exec($defaultQuery);
            (new AuthService())->logAudit('SETTINGS_RESET', $user['user_id'], $user['user_role'], 'System settings reset to standard defaults', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $successMsg = $isEn
                ? 'System settings were reset to the default values.'
                : 'የሲስተም ቅንብሮች በተሳካ ሁኔታ ወደ መጀመሪያው ነባሪ ሁኔታ ተመልሰዋል (Reset Defaults)!';
        } else {
            // Normal Save
            $logoFilename  = $settings['logo_filename'] ?? null;
            $stampFilename = $settings['stamp_filename'] ?? null;

            $uploadDir = __DIR__ . '/uploads/branding';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Remove logo if requested
            if (!empty($_POST['remove_logo'])) {
                if ($logoFilename && file_exists($uploadDir . '/' . $logoFilename)) {
                    @unlink($uploadDir . '/' . $logoFilename);
                }
                $logoFilename = null;
            }

            // Upload new logo
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['logo'];
                $allowedMimes = ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/x-png', 'image/webp', 'image/svg+xml', 'image/svg', 'image/gif'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];

                if ((in_array($mime, $allowedMimes) || in_array($ext, $allowedExts)) && $file['size'] <= 10 * 1024 * 1024) {
                    $newName = 'logo_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newName)) {
                        $logoFilename = $newName;
                    }
                } else {
                    $errorMsg = $isEn
                        ? 'The logo file type is not allowed, or the file is larger than 10MB.'
                        : 'የአርማ ፋይል ዓይነት አይፈቀድም ወይም መጠኑ ከ 10MB በላይ ነው።';
                }
            }

            // Remove stamp if requested
            if (!empty($_POST['remove_stamp'])) {
                if ($stampFilename && file_exists($uploadDir . '/' . $stampFilename)) {
                    @unlink($uploadDir . '/' . $stampFilename);
                }
                $stampFilename = null;
            }

            // Upload new stamp
            if (isset($_FILES['stamp']) && $_FILES['stamp']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['stamp'];
                $allowedMimes = ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/x-png', 'image/webp', 'image/svg+xml', 'image/svg', 'image/gif'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];

                if ((in_array($mime, $allowedMimes) || in_array($ext, $allowedExts)) && $file['size'] <= 10 * 1024 * 1024) {
                    $newName = 'stamp_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newName)) {
                        $stampFilename = $newName;
                    }
                } else {
                    $errorMsg = $isEn
                        ? 'The stamp file type is not allowed, or the file is larger than 10MB.'
                        : 'የማኅተም ፋይል ዓይነት አይፈቀድም ወይም መጠኑ ከ 10MB በላይ ነው።';
                }
            }

            $fields = [
                'org_name_am', 'org_name_en', 'parish_name', 'id_prefix',
                'id_validity', 'default_lang', 'default_city', 'theme_accent',
                'id_back_notice'
            ];

            $sets = [];
            $params = [];

            foreach ($fields as $f) {
                if (isset($_POST[$f])) {
                    $sets[] = "$f=?";
                    $params[] = trim($_POST[$f]);
                }
            }

            $sets[] = 'mask_fayda=?';
            $params[] = isset($_POST['mask_fayda']) ? 1 : 0;

            $sets[] = 'show_qr_on_id=?';
            $params[] = isset($_POST['show_qr_on_id']) ? 1 : 0;

            $sets[] = 'show_blood_on_id=?';
            $params[] = isset($_POST['show_blood_on_id']) ? 1 : 0;

            $sets[] = 'logo_filename=?';
            $params[] = $logoFilename;

            $sets[] = 'stamp_filename=?';
            $params[] = $stampFilename;

            $sets[] = 'updated_at=NOW()';

            $sql = 'UPDATE system_settings SET ' . implode(',', $sets) . ' WHERE id=1';
            $db->prepare($sql)->execute($params);

            // Update session language if requested
            if (!empty($_POST['default_lang'])) {
                $_SESSION['language'] = $_POST['default_lang'];
                $lang = $_SESSION['language'];
                $isEn = ($lang === 'en');
            }

            (new AuthService())->logAudit(
                'SETTINGS_UPDATE',
                $user['user_id'],
                $user['user_role'],
                'System settings and organization branding updated',
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            );

            $successMsg = $isEn
                ? 'System settings and branding were saved.'
                : 'የሲስተም ቅንብሮች እና አርማ በተሳካ ሁኔታ ተቀምጠዋል!';

            // Check if AJAX request
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => $successMsg,
                    'logo_filename' => $logoFilename,
                    'stamp_filename' => $stampFilename,
                    'logo_url' => $logoFilename ? 'uploads/branding/' . $logoFilename : null,
                    'stamp_url' => $stampFilename ? 'uploads/branding/' . $stampFilename : null
                ]);
                exit;
            }
        }

        // Refresh settings
        $stmt     = $db->query('SELECT * FROM system_settings LIMIT 1');
        $settings = $stmt->fetch() ?: [];

    } catch (\Exception $e) {
        $errorMsg = ($isEn ? 'An error occurred: ' : 'ስህተት ተከስቷል: ') . $e->getMessage();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $errorMsg]);
            exit;
        }
    }
}

$pageVars = [
    'title'      => $isEn ? 'System Settings & Branding' : 'System Settings & Branding — የሲስተም ቅንብሮች',
    'activePage' => 'settings',
];
include APP_DIR . '/views/layout.php';

// Branding paths
$logoPath = null;
if (!empty($settings['logo_filename']) && file_exists(__DIR__ . '/uploads/branding/' . $settings['logo_filename'])) {
    $logoPath = 'uploads/branding/' . htmlspecialchars($settings['logo_filename']);
}

$stampPath = null;
if (!empty($settings['stamp_filename']) && file_exists(__DIR__ . '/uploads/branding/' . $settings['stamp_filename'])) {
    $stampPath = 'uploads/branding/' . htmlspecialchars($settings['stamp_filename']);
}
?>

<!-- CDNs: Bootstrap Icons & Google Fonts -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & SYSTEM SETTINGS STYLING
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

/* ── Header ─────────────────────────────────────────────────────────────── */
.set-header-wrap {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 6px;
}
.set-header-wrap h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
    line-height: 1.25;
}
.set-header-wrap p {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.set-header-btns {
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
    padding: 8px 20px;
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
    padding: 16px 18px;
    box-shadow: 0 3px 12px rgba(93, 64, 55, 0.04);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    min-height: 110px;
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
    font-size: 11px;
    font-weight: 700;
    color: #7d6b5c;
    margin-bottom: 3px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.kpi-val {
    font-size: 15px;
    font-weight: 700;
    color: var(--wb-accent);
    line-height: 1.25;
}
.kpi-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.kpi-subtext {
    font-size: 11.5px;
    margin-top: 8px;
    display: flex;
    align-items: center;
    gap: 4px;
    color: #8c7b6c;
}

/* ── Two Column Layout Grid ──────────────────────────────────────────────── */
.two-col-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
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
    padding: 22px 24px;
    display: flex;
    flex-direction: column;
}
.card-wb-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f0e9d8;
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

/* ── Logo & Stamp Upload Containers ──────────────────────────────────────── */
.branding-upload-box {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 16px;
    background: #faf7f2;
    border: 1px solid #ebd9b5;
    border-radius: 10px;
    margin-bottom: 16px;
}
.brand-emblem-box {
    width: 72px;
    height: 72px;
    background: var(--wb-primary);
    color: var(--wb-secondary);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: bold;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    flex-shrink: 0;
    overflow: hidden;
    border: 2px solid var(--wb-secondary);
}
.brand-emblem-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.brand-stamp-box {
    width: 66px;
    height: 66px;
    background: #ffffff;
    color: var(--wb-secondary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    font-weight: bold;
    box-shadow: 0 3px 8px rgba(0,0,0,0.08);
    flex-shrink: 0;
    overflow: hidden;
    border: 2px dashed var(--wb-secondary);
}
.brand-stamp-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

/* ── Form Inputs ─────────────────────────────────────────────────────────── */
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
    color: #c62828;
}
.form-control-wb {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    font-size: 13px;
    font-family: inherit;
    transition: border-color 0.2s, box-shadow 0.2s;
    background: #ffffff;
    box-sizing: border-box;
    color: var(--wb-dark);
}
.form-control-wb:focus {
    outline: none;
    border-color: var(--wb-secondary);
    box-shadow: 0 0 0 3px rgba(139,69,19,0.12);
}
.form-control-wb[readonly], .form-control-wb:disabled {
    background-color: #f5f2eb;
    cursor: not-allowed;
}

/* Custom Modern Toggle Switch */
.switch-wb {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    flex-shrink: 0;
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

.switch-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    background: #ffffff;
    border: 1px solid #ebd9b5;
    border-radius: 8px;
    margin-bottom: 8px;
}
.switch-item-row:last-child {
    margin-bottom: 0;
}
.switch-item-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--wb-accent);
}
.switch-item-desc {
    font-size: 11px;
    color: #7d6b5c;
    margin-top: 1px;
}

/* ── Live Branding Preview Showcase Card ─────────────────────────────────── */
.branding-preview-card {
    background: linear-gradient(135deg, #fdfbf7 0%, #f6efe2 100%);
    border: 1.5px dashed #ebd9b5;
    border-radius: 12px;
    padding: 16px 20px;
    margin-top: 18px;
}
.id-mockup-strip {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 4px 12px rgba(139,69,19,0.06);
}

/* ── Alert Notifications ─────────────────────────────────────────────────── */
.alert-wb {
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 13.5px;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}
.alert-wb-success {
    background: #e8f5e9;
    border: 1px solid #c8e6c9;
    color: #2e7d32;
}
.alert-wb-error {
    background: #ffebee;
    border: 1px solid #ffcdd2;
    color: #c62828;
}
.alert-wb-warning {
    background: #fff8e1;
    border: 1px solid #ffecb3;
    color: #b78103;
}
</style>

<!-- ── PAGE HEADER ──────────────────────────────────────────────────────── -->
<div class="set-header-wrap">
    <div>
        <h2><i class="bi bi-gear-wide-connected" style="color:var(--wb-secondary); margin-right:6px;"></i> <span data-i18n="set_title"><?php echo $isEn ? 'System Settings & Branding' : 'የሲስተም ቅንብሮች እና አርማ'; ?></span></h2>
        <p data-i18n="set_subtitle"><?php echo $isEn ? 'Upload the Sunday School logo, update organization names, and configure ID card and system defaults' : 'የሰንበት ትምህርት ቤቱን አርማ (Logo)፣ ስያሜ፣ የመታወቂያ ካርድ መረጃ እና የሲስተም አጠቃቀም ቅንብሮችን ያስተካክሉ'; ?></p>
    </div>
    <div class="set-header-btns">
        <?php if ($isAdmin): ?>
            <button type="button" class="btn-wb-primary" id="btnHeaderSave" onclick="submitSettingsForm()">
                <i class="bi bi-check-circle-fill"></i> <span data-i18n="btn_save_settings"><?php echo $isEn ? 'Save Settings' : 'ቅንብሮችን አስቀምጥ (Save Settings)'; ?></span>
            </button>
            <button type="button" class="btn-wb-outline" onclick="triggerResetDefaults()">
                <i class="bi bi-arrow-counterclockwise"></i> <span data-i18n="btn_reset_settings"><?php echo $isEn ? 'Reset to Defaults' : 'ወደ መጀመሪያው መልስ'; ?></span>
            </button>
        <?php endif; ?>
        <a href="?export_backup=1" class="btn-wb-gold">
            <i class="bi bi-database-down"></i> <?php echo $isEn ? 'Download Backup (JSON)' : 'Backup አውርድ (JSON)'; ?>
        </a>
    </div>
</div>

<!-- ── ACCESS CONTROL NOTICE ────────────────────────────────────────────── -->
<?php if (!$isAdmin): ?>
    <div class="alert-wb alert-wb-warning">
        <i class="bi bi-shield-lock-fill" style="font-size:20px; flex-shrink:0;"></i>
        <div>
            <strong><?php echo $isEn ? 'Access control:' : 'የመዳረሻ ገደብ (Access Control):'; ?></strong> <?php echo $isEn ? 'Only the System Administrator can change system settings and the logo. You can view this page only.' : 'የሲስተም ቅንብሮችን እና አርማ (Logo) መቀየር የሚችለው ዋና አስተዳዳሪ (Administrator) ብቻ ነው። እርስዎ መረጃዎችን የማየት ብቻ ፈቃድ አልዎት።'; ?>
        </div>
    </div>
<?php endif; ?>

<!-- ── SUCCESS / ERROR ALERTS ───────────────────────────────────────────── -->
<?php if ($successMsg): ?>
    <div class="alert-wb alert-wb-success">
        <i class="bi bi-check-circle-fill" style="font-size:20px; flex-shrink:0;"></i>
        <div><strong><?php echo $isEn ? 'Success!' : 'ተሳክቷል!'; ?></strong> <?php echo htmlspecialchars($successMsg); ?></div>
    </div>
<?php endif; ?>

<?php if ($errorMsg): ?>
    <div class="alert-wb alert-wb-error">
        <i class="bi bi-exclamation-triangle-fill" style="font-size:20px; flex-shrink:0;"></i>
        <div><strong><?php echo $isEn ? 'Error!' : 'ስህተት!'; ?></strong> <?php echo htmlspecialchars($errorMsg); ?></div>
    </div>
<?php endif; ?>

<!-- ── 4 KPI SUMMARY CARDS ──────────────────────────────────────────────── -->
<div class="kpi-grid">
    <!-- Card 1: Org Identity -->
    <div class="kpi-card" style="border-left: 4px solid var(--wb-secondary);">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Sunday School Name' : 'የሰንበት ት/ቤት መጠሪያ'; ?></div>
                <div class="kpi-val" style="font-size:13.5px;"><?php echo htmlspecialchars($isEn ? ($settings['org_name_en'] ?? 'Wuludebrihan') : ($settings['org_name_am'] ?? 'ውሉደ ብርሃን')); ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#efebe7; color:var(--wb-secondary);">
                <i class="bi bi-brightness-high-fill"></i>
            </div>
        </div>
        <div class="kpi-subtext">
            <i class="bi bi-globe"></i> <?php echo htmlspecialchars($settings['org_name_en'] ?? 'Wuludebrihan'); ?>
        </div>
    </div>

    <!-- Card 2: ID Config -->
    <div class="kpi-card" style="border-left: 4px solid #1976d2;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'ID Prefix' : 'የመታወቂያ ቅድመ-ቅጥያ'; ?></div>
                <div class="kpi-val" style="color:#1976d2; font-family:monospace;"><?php echo htmlspecialchars($settings['id_prefix'] ?? 'WB-'); ?></div>
            </div>
            <div class="kpi-icon-box" style="background:#e3f2fd; color:#1976d2;">
                <i class="bi bi-person-vcard-fill"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#1976d2;">
            <i class="bi bi-calendar3"></i> <?php echo $isEn ? 'Period:' : 'ዘመን:'; ?> <?php echo htmlspecialchars($settings['id_validity'] ?? '2019 - 2021'); ?>
        </div>
    </div>

    <!-- Card 3: Privacy & Security -->
    <div class="kpi-card" style="border-left: 4px solid #2e7d32;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Data Protection' : 'የመረጃ ደህንነት ቁጥጥር'; ?></div>
                <div class="kpi-val" style="color:#2e7d32;">
                    <?php echo ($settings['mask_fayda'] ?? 1) ? ($isEn ? 'Fayda masking is on' : 'የፋይዳ ጥበቃ ነቅቷል') : ($isEn ? 'Exposed' : 'የተጋለጠ'); ?>
                </div>
            </div>
            <div class="kpi-icon-box" style="background:#e8f5e9; color:#2e7d32;">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#2e7d32;">
            <i class="bi bi-qr-code"></i> <?php echo $isEn ? 'QR verification:' : 'QR ማረጋገጫ:'; ?> <?php echo ($settings['show_qr_on_id'] ?? 1) ? ($isEn ? 'Show' : 'አሳይ') : ($isEn ? 'Hide' : 'ደብቅ'); ?>
        </div>
    </div>

    <!-- Card 4: Locale & Theme -->
    <div class="kpi-card" style="border-left: 4px solid #b78103;">
        <div class="kpi-card-top">
            <div>
                <div class="kpi-label"><?php echo $isEn ? 'Default Language & City' : 'ነባሪ ቋንቋና ከተማ'; ?></div>
                <div class="kpi-val" style="color:#b78103;">
                    <?php echo ($settings['default_lang'] ?? 'am') === 'am' ? ($isEn ? 'Amharic' : 'አማርኛ') : 'English'; ?>
                </div>
            </div>
            <div class="kpi-icon-box" style="background:#fff8e1; color:#b78103;">
                <i class="bi bi-palette-fill"></i>
            </div>
        </div>
        <div class="kpi-subtext" style="color:#7d6b5c;">
            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($settings['default_city'] ?? 'አዲስ አበባ'); ?>
        </div>
    </div>
</div>

<!-- ── MAIN SETTINGS FORM ──────────────────────────────────────────────── -->
<form id="settingsForm" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" id="formAction" value="save">
    <input type="hidden" name="remove_logo" id="inputRemoveLogo" value="0">
    <input type="hidden" name="remove_stamp" id="inputRemoveStamp" value="0">

    <div class="two-col-grid">
        <!-- ── COLUMN 1: LOGOS & IDENTITY ──────────────────────────────────── -->
        <div class="card-wb">
            <div class="card-wb-header">
                <h3>
                    <i class="bi bi-image-fill" style="color:var(--wb-secondary);"></i> <span data-i18n="set_logo_sec"><?php echo $isEn ? '1. Logo, Seal & Identity' : '1. አርማ፣ ማኅተም እና መጠሪያ (Logos & Identity)'; ?></span>
                </h3>
                <span class="card-wb-badge"><i class="bi bi-patch-check"></i> <?php echo $isEn ? 'Primary identity' : 'ዋና መለያ'; ?></span>
            </div>

            <!-- Primary Sunday School Logo Upload Box -->
            <div class="branding-upload-box">
                <div id="settingsLogoPreviewBox" class="brand-emblem-box">
                    <?php if ($logoPath): ?>
                        <img src="<?php echo $logoPath; ?>" alt="Logo" id="logoPreviewImg">
                    <?php else: ?>
                        <i class="bi bi-brightness-high-fill" id="logoPlaceholderIcon"></i>
                    <?php endif; ?>
                </div>
                <div style="flex:1;">
                    <label class="form-label" style="font-size:12.5px; font-weight:700; color:var(--wb-accent); margin-bottom:4px; display:block;">
                        <span data-i18n="lbl_upload_logo"><?php echo $isEn ? 'Upload primary logo' : 'ዋና አርማ ይጫኑ (Primary Sunday School Logo)'; ?></span>
                    </label>
                    <input type="file" name="logo" id="setLogoFileInput" class="form-control-wb" style="padding:6px 10px; font-size:12px; margin-bottom:6px;" accept="image/*" onchange="previewLogoFile(event)" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <span style="font-size:11px; color:#8c7b6c;" data-i18n="logo_hint"><?php echo $isEn ? 'PNG, JPG, or SVG — shown on ID cards and reports' : 'PNG, JPG ወይም SVG — በመታወቂያ ካርድና ሪፖርት ላይ ይታያል'; ?></span>
                        <?php if ($isAdmin): ?>
                            <button type="button" class="btn btn-sm" style="background:#ffebee; color:#c62828; border:1px solid #ffcdd2; border-radius:6px; padding:2px 8px; font-size:11px;" onclick="removeLogo()">
                                <i class="bi bi-trash"></i> <span data-i18n="btn_remove_logo"><?php echo $isEn ? 'Remove logo' : 'አርማ አንሳ'; ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Official Seal / Stamp Upload Box -->
            <div class="branding-upload-box">
                <div id="settingsStampPreviewBox" class="brand-stamp-box">
                    <?php if ($stampPath): ?>
                        <img src="<?php echo $stampPath; ?>" alt="Stamp" id="stampPreviewImg">
                    <?php else: ?>
                        <i class="bi bi-patch-check-fill" id="stampPlaceholderIcon"></i>
                    <?php endif; ?>
                </div>
                <div style="flex:1;">
                    <label class="form-label" style="font-size:12.5px; font-weight:700; color:var(--wb-accent); margin-bottom:4px; display:block;">
                        <?php echo $isEn ? 'Official seal / secondary logo' : 'ኦፊሴላዊ ማኅተም / ሁለተኛ አርማ (Official Seal / Stamp)'; ?>
                    </label>
                    <input type="file" name="stamp" id="setStampFileInput" class="form-control-wb" style="padding:6px 10px; font-size:12px; margin-bottom:6px;" accept="image/*" onchange="previewStampFile(event)" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <span style="font-size:11px; color:#8c7b6c;"><?php echo $isEn ? 'Shown on the ID card signature area and on documents' : 'በመታወቂያ ካርድ ጀርባ የፊርማ ቦታና ሰነዶች ላይ ይታያል'; ?></span>
                        <?php if ($isAdmin): ?>
                            <button type="button" class="btn btn-sm" style="background:#ffebee; color:#c62828; border:1px solid #ffcdd2; border-radius:6px; padding:2px 8px; font-size:11px;" onclick="removeStamp()">
                                <i class="bi bi-trash"></i> <?php echo $isEn ? 'Remove seal' : 'ማኅተም አንሳ'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Organization Name Amharic -->
            <div class="form-group-wb">
                <label><span data-i18n="lbl_org_name_am"><?php echo $isEn ? 'Organization name (Amharic)' : 'የሰንበት ት/ቤቱ ስም በአማርኛ (Organization Name - Amharic)'; ?></span> <span class="req">*</span></label>
                <input type="text" name="org_name_am" id="setOrgNameAm" class="form-control-wb" value="<?php echo htmlspecialchars($settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት'); ?>" required onkeyup="updateLivePreview()" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
            </div>

            <!-- Organization Name English -->
            <div class="form-group-wb">
                <label><span data-i18n="lbl_org_name_en"><?php echo $isEn ? 'Organization name (English)' : 'የሰንበት ት/ቤቱ ስም በእንግሊዝኛ (Organization Name - English)'; ?></span> <span class="req">*</span></label>
                <input type="text" name="org_name_en" id="setOrgNameEn" class="form-control-wb" value="<?php echo htmlspecialchars($settings['org_name_en'] ?? 'Wuludebrihan Sunday School'); ?>" required onkeyup="updateLivePreview()" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
            </div>

            <!-- Parish / Church Name -->
            <div class="form-group-wb" style="margin-bottom:0;">
                <label data-i18n="lbl_parish_name"><?php echo $isEn ? 'Parish / church name' : 'የደብሩ / አጥቢያ ቤተ ክርስቲያን ስም (Parish / Church Name)'; ?></label>
                <input type="text" name="parish_name" id="setParishName" class="form-control-wb" value="<?php echo htmlspecialchars($settings['parish_name'] ?? 'የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተ ክርስቲያን'); ?>" onkeyup="updateLivePreview()" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
            </div>

            <!-- Live Branding Preview Strip -->
            <div class="branding-preview-card">
                <div style="font-size:11px; font-weight:700; color:var(--wb-secondary); text-transform:uppercase; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <i class="bi bi-eye-fill"></i> <?php echo $isEn ? 'Live branding preview:' : 'የቀጥታ ገጽታ ዕይታ (Live Branding Preview):'; ?>
                </div>
                <div class="id-mockup-strip">
                    <div id="livePreviewEmblem" style="width:40px; height:40px; background:var(--wb-primary); color:var(--wb-secondary); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; font-weight:bold; overflow:hidden; flex-shrink:0;">
                        <?php if ($logoPath): ?>
                            <img src="<?php echo $logoPath; ?>" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <i class="bi bi-brightness-high-fill"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div id="previewOrgAm" style="font-size:13.5px; font-weight:700; color:var(--wb-accent);"><?php echo htmlspecialchars($settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት'); ?></div>
                        <div id="previewOrgEn" style="font-size:11px; color:#7d6b5c;"><?php echo htmlspecialchars($settings['org_name_en'] ?? 'Wuludebrihan Sunday School'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── COLUMN 2: ID CARD & SYSTEM OPERATIONAL SETTINGS ──────────────── -->
        <div class="card-wb" style="justify-content:space-between;">
            <div>
                <div class="card-wb-header">
                    <h3>
                        <i class="bi bi-sliders" style="color:var(--wb-secondary);"></i> <span data-i18n="set_ops_sec"><?php echo $isEn ? '2. ID Card & System Settings' : '2. የመታወቂያ ካርድ እና የሲስተም አጠቃቀም ቅንብሮች'; ?></span>
                    </h3>
                    <span class="card-wb-badge"><i class="bi bi-card-heading"></i> ID & Ops</span>
                </div>

                <!-- 3 Inputs Row: ID Prefix, ID Validity, Default Lang -->
                <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px; margin-bottom:14px;">
                    <div class="form-group-wb" style="margin-bottom:0;">
                        <label><span data-i18n="lbl_id_prefix"><?php echo $isEn ? 'ID prefix' : 'የመለያ ቅድመ-ቅጥያ'; ?></span> <small>(Prefix)</small></label>
                        <input type="text" name="id_prefix" id="setIdPrefix" class="form-control-wb" value="<?php echo htmlspecialchars($settings['id_prefix'] ?? 'WB-'); ?>" maxlength="6" style="font-family:monospace; font-weight:700;" onkeyup="updateLivePreview()" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    <div class="form-group-wb" style="margin-bottom:0;">
                        <label><span data-i18n="lbl_id_validity"><?php echo $isEn ? 'ID validity' : 'የመታወቂያ ዘመን'; ?></span> <small>(Validity)</small></label>
                        <input type="text" name="id_validity" id="setIdValidity" class="form-control-wb" value="<?php echo htmlspecialchars($settings['id_validity'] ?? '2019 - 2021 ዓ.ም'); ?>" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    <div class="form-group-wb" style="margin-bottom:0;">
                        <label><?php echo $isEn ? 'Default language' : 'ነባሪ ቋንቋ'; ?> <small>(Language)</small></label>
                        <select name="default_lang" id="setDefaultLang" class="form-control-wb" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <option value="am" <?php echo ($settings['default_lang'] ?? 'am') === 'am' ? 'selected' : ''; ?>><?php echo $isEn ? 'Amharic' : 'አማርኛ (Amharic)'; ?></option>
                            <option value="en" <?php echo ($settings['default_lang'] ?? 'am') === 'en' ? 'selected' : ''; ?>>English</option>
                        </select>
                    </div>
                </div>

                <!-- 2 Inputs Row: Default City, Brand Theme -->
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:14px;">
                    <div class="form-group-wb" style="margin-bottom:0;">
                        <label data-i18n="lbl_default_city"><?php echo $isEn ? 'Default city' : 'ነባሪ ከተማ (Default City)'; ?></label>
                        <input type="text" name="default_city" id="setDefaultCity" class="form-control-wb" value="<?php echo htmlspecialchars($settings['default_city'] ?? 'አዲስ አበባ (Addis Ababa)'); ?>" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    <div class="form-group-wb" style="margin-bottom:0;">
                        <label><?php echo $isEn ? 'Brand theme' : 'የሲስተም ቀለም (Brand Theme)'; ?></label>
                        <select name="theme_accent" id="setThemeAccent" class="form-control-wb" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <option value="classic" <?php echo ($settings['theme_accent'] ?? 'classic') === 'classic' ? 'selected' : ''; ?>><?php echo $isEn ? 'Classic Gold & Brown' : 'ወርቅ እና ቡናማ (Classic Gold & Brown)'; ?></option>
                            <option value="royal" <?php echo ($settings['theme_accent'] ?? 'classic') === 'royal' ? 'selected' : ''; ?>><?php echo $isEn ? 'Royal Blue & Gold' : 'ሰማያዊ እና ወርቅ (Royal Blue & Gold)'; ?></option>
                            <option value="emerald" <?php echo ($settings['theme_accent'] ?? 'classic') === 'emerald' ? 'selected' : ''; ?>><?php echo $isEn ? 'Emerald & Gold' : 'አረንጓዴ እና ወርቅ (Emerald & Gold)'; ?></option>
                        </select>
                    </div>
                </div>

                <!-- ID Card Back Notice -->
                <div class="form-group-wb">
                    <label data-i18n="lbl_id_back_notice"><?php echo $isEn ? 'ID card back notice' : 'የመታወቂያ ካርድ ጀርባ ማሳሰቢያ (ID Card Back Notice)'; ?></label>
                    <textarea name="id_back_notice" id="setIdBackNotice" class="form-control-wb" rows="2" <?php echo !$isAdmin ? 'readonly' : ''; ?>><?php echo htmlspecialchars($settings['id_back_notice'] ?? 'ይህ መታወቂያ የውሉደ ብርሃን ሰንበት ትምህርት ቤት ንብረት ነው። ቢጠፋ በአቅራቢያዎ ለሚገኝ የሰንበት ት/ቤት ጽ/ቤት ወይም ከታች በተጠቀሰው ስልክ ያሳውቁ።'); ?></textarea>
                </div>

                <!-- Feature Switch Toggles Box -->
                <div style="background:#faf7f2; border:1px solid #ebd9b5; border-radius:10px; padding:12px; margin-bottom:16px;">
                    <div class="switch-item-row">
                        <div>
                            <div class="switch-item-title"><i class="bi bi-shield-lock-fill" style="color:var(--wb-secondary);"></i> <span data-i18n="lbl_mask_fayda"><?php echo $isEn ? 'Mask Fayda ID in the directory' : 'Fayda ID ደብቅ (Mask Fayda in Directory)'; ?></span></div>
                            <div class="switch-item-desc"><?php echo $isEn ? 'Hides Fayda numbers in the member directory table' : 'በአባላት መዝገብ ሰንጠረዥ ላይ የፋይዳ ቁጥር እንዳይጋለጥ ይሸፍናል'; ?></div>
                        </div>
                        <label class="switch-wb">
                            <input type="checkbox" name="mask_fayda" id="setMaskFayda" <?php echo ($settings['mask_fayda'] ?? 1) ? 'checked' : ''; ?> <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <span class="slider-wb"></span>
                        </label>
                    </div>

                    <div class="switch-item-row">
                        <div>
                            <div class="switch-item-title"><i class="bi bi-qr-code-scan" style="color:var(--wb-secondary);"></i> <span data-i18n="lbl_show_qr_id"><?php echo $isEn ? 'Show a QR code on the ID card' : 'በመታወቂያ ካርድ ላይ QR ኮድ አሳይ'; ?></span></div>
                            <div class="switch-item-desc"><?php echo $isEn ? 'Prints a QR code so the card can be verified with a camera' : 'የአባሉን መታወቂያ በካሜራ ለማረጋገጥ የሚያስችል QR ኮድ ያትማል'; ?></div>
                        </div>
                        <label class="switch-wb">
                            <input type="checkbox" name="show_qr_on_id" id="setShowQrOnId" <?php echo ($settings['show_qr_on_id'] ?? 1) ? 'checked' : ''; ?> <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <span class="slider-wb"></span>
                        </label>
                    </div>

                    <div class="switch-item-row">
                        <div>
                            <div class="switch-item-title"><i class="bi bi-droplet-fill" style="color:#c62828;"></i> <?php echo $isEn ? 'Show blood type on the ID card' : 'የደም ዓይነት (Blood Type) በመታወቂያ ላይ አሳይ'; ?></div>
                            <div class="switch-item-desc"><?php echo $isEn ? 'Prints the member’s blood type on the card when it is on file' : 'የአባሉ የደም ዓይነት በመረጃው ውስጥ ካለ በመታወቂያ ካርዱ ላይ ያትማል'; ?></div>
                        </div>
                        <label class="switch-wb">
                            <input type="checkbox" name="show_blood_on_id" id="setShowBloodOnId" <?php echo ($settings['show_blood_on_id'] ?? 0) ? 'checked' : ''; ?> <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <span class="slider-wb"></span>
                        </label>
                    </div>
                </div>

                <!-- Full System Backup Box -->
                <div style="background:#ffffff; border:1px solid var(--wb-border); border-radius:10px; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div>
                        <strong style="color:var(--wb-accent); font-size:13px; display:flex; align-items:center; gap:6px;">
                            <i class="bi bi-database-down" style="color:var(--wb-secondary);"></i> <?php echo $isEn ? 'Full system backup (JSON):' : 'የሲስተም ሙሉ መረጃ ቅጂ (JSON Backup):'; ?>
                        </strong>
                        <span style="font-size:11.5px; color:#8c7b6c;"><?php echo $isEn ? 'Includes members, HR officers, form fields, and settings' : 'ሁሉንም አባላት፣ HR ባለሙያዎች፣ የቅጽ መስኮች እና ቅንብሮችን የያዘ'; ?></span>
                    </div>
                    <a href="?export_backup=1" class="btn-wb-outline" style="font-size:12px; padding:6px 14px;">
                        <i class="bi bi-download"></i> <?php echo $isEn ? 'Download backup' : 'Backup አውርድ'; ?>
                    </a>
                </div>
            </div>

            <!-- Bottom Action Buttons -->
            <div style="border-top:1px solid #f0e9d8; padding-top:16px; margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                <?php if ($isAdmin): ?>
                    <button type="button" class="btn btn-secondary" onclick="triggerResetDefaults()">
                        <i class="bi bi-arrow-counterclockwise"></i> <?php echo $isEn ? 'Reset to defaults' : 'ወደ ነባሪ መልስ'; ?>
                    </button>
                    <button type="button" class="btn-wb-primary" id="btnSaveSettings" onclick="submitSettingsForm()">
                        <i class="bi bi-check-circle-fill"></i> <span data-i18n="btn_save_settings"><?php echo $isEn ? 'Save Settings' : 'ቅንብሮችን አስቀምጥ (Save Settings)'; ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<!-- ── JAVASCRIPT LOGIC ─────────────────────────────────────────────────── -->
<script>
var isEn = <?php echo $isEn ? 'true' : 'false'; ?>;
function tx(en, am) { return isEn ? en : am; }

// Floating Toast Notification
function showToast(type, msg) {
    var toastBox = document.getElementById('toastBox');
    if (!toastBox) {
        toastBox = document.createElement('div');
        toastBox.id = 'toastBox';
        toastBox.style.cssText = 'position:fixed; top:24px; right:24px; z-index:100000; display:flex; flex-direction:column; gap:10px;';
        document.body.appendChild(toastBox);
    }
    var t = document.createElement('div');
    t.className = 'toast-msg ' + type;
    t.style.cssText = 'padding:12px 18px; border-radius:10px; color:#fff; font-size:13px; font-weight:600; box-shadow:0 6px 18px rgba(0,0,0,0.18); display:flex; align-items:center; gap:10px; background:' + (type === 'success' ? '#2e7d32' : '#c62828') + ';';
    var icon = (type === 'success') ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-exclamation-triangle-fill"></i>';
    t.innerHTML = icon + ' <span>' + msg + '</span>';
    toastBox.appendChild(t);
    setTimeout(function() {
        t.style.opacity = '0';
        t.style.transition = 'opacity 0.3s ease';
        setTimeout(function(){ t.remove(); }, 300);
    }, 3500);
}

// Submit Settings Form (AJAX + Fallback)
function submitSettingsForm() {
    var form = document.getElementById('settingsForm');
    if (!form) return;

    var btn1 = document.getElementById('btnHeaderSave');
    var btn2 = document.getElementById('btnSaveSettings');
    if (btn1) { btn1.disabled = true; btn1.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...'); }
    if (btn2) { btn2.disabled = true; btn2.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + tx('Saving...', 'በማስቀመጥ ላይ...'); }

    var formData = new FormData(form);

    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            if (d.logo_url) {
                var sLogo = document.getElementById('sidebarLogoEmblem');
                if (sLogo) sLogo.innerHTML = '<img src="' + d.logo_url + '?t=' + Date.now() + '" alt="Logo" style="width:100%; height:100%; object-fit:cover; display:block; border-radius:12px;">';
            }
            showToast('success', d.message || tx('System settings and branding were saved.', 'የሲስተም ቅንብሮች እና አርማ በተሳካ ሁኔታ ተቀምጠዋል!'));
            setTimeout(function() {
                window.location.reload();
            }, 700);
        } else {
            if (btn1) { btn1.disabled = false; btn1.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save Settings', 'ቅንብሮችን አስቀምጥ'); }
            if (btn2) { btn2.disabled = false; btn2.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + tx('Save Settings', 'ቅንብሮችን አስቀምጥ (Save Settings)'); }
            showToast('error', d.message || tx('An error occurred', 'ስህተት ተከስቷል'));
        }
    })
    .catch(function(err) {
        form.submit();
    });
}

// Live Image Preview for Sunday School Primary Logo
function previewLogoFile(event) {
    var file = event.target.files[0];
    if (!file) return;

    var reader = new FileReader();
    reader.onload = function(e) {
        var box = document.getElementById('settingsLogoPreviewBox');
        if (box) {
            box.innerHTML = '<img src="' + e.target.result + '" alt="Logo" id="logoPreviewImg" style="width:100%; height:100%; object-fit:cover;">';
        }
        var liveBox = document.getElementById('livePreviewEmblem');
        if (liveBox) {
            liveBox.innerHTML = '<img src="' + e.target.result + '" style="width:100%; height:100%; object-fit:cover;">';
        }
        document.getElementById('inputRemoveLogo').value = '0';
    };
    reader.readAsDataURL(file);
}

// Remove Logo Action
function removeLogo() {
    if (!confirm(tx('Remove the primary Sunday School logo?', 'ዋናውን የሰንበት ትምህርት ቤት አርማ ማንሳት ይፈልጋሉ?'))) return;
    var box = document.getElementById('settingsLogoPreviewBox');
    if (box) {
        box.innerHTML = '<i class="bi bi-brightness-high-fill" id="logoPlaceholderIcon"></i>';
    }
    var liveBox = document.getElementById('livePreviewEmblem');
    if (liveBox) {
        liveBox.innerHTML = '<i class="bi bi-brightness-high-fill"></i>';
    }
    document.getElementById('setLogoFileInput').value = '';
    document.getElementById('inputRemoveLogo').value = '1';
}

// Live Image Preview for Official Seal / Stamp
function previewStampFile(event) {
    var file = event.target.files[0];
    if (!file) return;

    var reader = new FileReader();
    reader.onload = function(e) {
        var box = document.getElementById('settingsStampPreviewBox');
        if (box) {
            box.innerHTML = '<img src="' + e.target.result + '" alt="Stamp" id="stampPreviewImg" style="width:100%; height:100%; object-fit:cover;">';
        }
        document.getElementById('inputRemoveStamp').value = '0';
    };
    reader.readAsDataURL(file);
}

// Remove Stamp Action
function removeStamp() {
    if (!confirm(tx('Remove the official seal?', 'ኦፊሴላዊውን ማኅተም ማንሳት ይፈልጋሉ?'))) return;
    var box = document.getElementById('settingsStampPreviewBox');
    if (box) {
        box.innerHTML = '<i class="bi bi-patch-check-fill" id="stampPlaceholderIcon"></i>';
    }
    document.getElementById('setStampFileInput').value = '';
    document.getElementById('inputRemoveStamp').value = '1';
}

// Live text updates for preview strip
function updateLivePreview() {
    var orgAm = document.getElementById('setOrgNameAm').value.trim() || 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
    var orgEn = document.getElementById('setOrgNameEn').value.trim() || 'Wuludebrihan Sunday School';

    var pAm = document.getElementById('previewOrgAm');
    if (pAm) pAm.textContent = orgAm;

    var pEn = document.getElementById('previewOrgEn');
    if (pEn) pEn.textContent = orgEn;
}

// Trigger Reset to Defaults
function triggerResetDefaults() {
    if (!confirm(tx('Reset all system settings to the original defaults?', 'እርግጠኛ ነዎት ሁሉንም የሲስተም ቅንብሮች ወደ መጀመሪያው ነባሪ ሁኔታ (Reset Defaults) መመለስ ይፈልጋሉ?'))) {
        return;
    }
    document.getElementById('formAction').value = 'reset';
    document.getElementById('settingsForm').submit();
}
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>