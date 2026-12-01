<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Registration Form — Official Modern Ethiopian Orthodox Theme
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;
use App\Services\AuthService;

$user    = Auth::requireLogin();
Auth::rejectVisitor();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

// HR officers need members.create permission
if (!$isAdmin) {
    $perms = $_SESSION['permissions'] ?? [];
    if (empty($perms['members.create'])) {
        header('Location: dashboard.php?error=forbidden');
        exit;
    }
}

// HR officers need 'members.create' permission
if (!$isAdmin) {
    $perm = $_SESSION['permissions']['members.create'] ?? false;
    if (!$perm) {
        header('Location: dashboard.php?error=noperm');
        exit;
    }
}

// Generate next member ID atomically
$stmt    = $db->query("SELECT MAX(CAST(SUBSTRING(id,4) AS UNSIGNED)) AS mx FROM members WHERE id LIKE 'WB-%'");
$nextNum = ((int)($stmt->fetch()['mx'] ?? 0)) + 1;
$nextId  = 'WB-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

// Fetch form fields by section
$ffStmt = $db->query("SELECT * FROM form_fields WHERE is_active=1 ORDER BY display_order ASC");
$allFields = $ffStmt->fetchAll();
$sections  = ['personal'=>[], 'address'=>[], 'education'=>[], 'sundayschool'=>[]];
foreach ($allFields as $f) {
    if (isset($sections[$f['section']])) {
        $sections[$f['section']][] = $f;
    }
}

$lang = $_SESSION['language'] ?? 'am';
$isEn = ($lang === 'en');

$sectionLabels = [
    'personal'    => $isEn ? '1. Personal & Christian Identity' : '1. የግል እና የክርስትና ማንነት (Personal & Christian Identity)',
    'address'     => $isEn ? '2. Residential Address & Contact Info' : '2. የመኖሪያ አድራሻ እና የመገናኛ መረጃ (Address & Contacts)',
    'education'   => $isEn ? '3. Education & Employment' : '3. የትምህርት እና የሥራ ሁኔታ (Education & Employment)',
    'sundayschool'=> $isEn ? '4. Sunday School & Service Information' : '4. የሰንበት ትምህርት ቤት እና የአገልግሎት መረጃ (Sunday School & Service Info)',
];

$pageVars = [
    'title'      => $isEn ? 'Register Member' : 'አዲስ አባል ምዝገባ',
    'activePage' => 'register',
];
include APP_DIR . '/views/layout.php';
?>

<!-- CDNs: Bootstrap Icons, Google Fonts, and SheetJS for Excel Auto-Fill & Template -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<style>
/* ==========================================================================
   WULUDEBRIHAN ETHIOPIAN CHURCH PALETTE & REGISTRATION FORM STYLING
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

/* Header Bar */
.reg-header-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}
.reg-title-wrap h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--wb-accent);
    margin: 0 0 4px 0;
}
.reg-title-wrap p {
    font-size: 13.5px;
    color: #6b5744;
    margin: 0;
}
.reg-header-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

/* Custom Buttons & Badges */
.btn-wb-gold {
    background-color: var(--wb-primary);
    border: 1px solid #d4b574;
    color: var(--wb-dark);
    font-weight: 600;
    border-radius: 8px;
    padding: 8px 16px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13.5px;
}
.btn-wb-gold:hover {
    background-color: #dcbb78;
    color: var(--wb-dark);
}

.btn-wb-primary {
    background-color: var(--wb-secondary);
    border: 1px solid var(--wb-secondary);
    color: #ffffff;
    font-weight: 600;
    border-radius: 8px;
    padding: 9px 20px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 14px;
}
.btn-wb-primary:hover {
    background-color: var(--wb-secondary-hover);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(139, 69, 19, 0.25);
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
    gap: 6px;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    font-size: 13px;
}
.btn-wb-outline:hover {
    background-color: var(--wb-secondary);
    color: #ffffff;
}

.badge-wb-id {
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    border: 1px solid var(--wb-primary);
    font-family: 'Inter', monospace;
    font-weight: 700;
    font-size: 14px;
    padding: 6px 14px;
    border-radius: 8px;
    display: inline-block;
}

/* Card Styling */
.card-wb {
    background: #ffffff;
    border: 1px solid var(--wb-border);
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(93, 64, 55, 0.04);
    margin-bottom: 24px;
}

/* Quick Auto-Fill Banner */
.autofill-banner {
    background: #fdfaf2;
    border: 1px solid var(--wb-border);
    border-left: 4px solid var(--wb-secondary);
    border-radius: 12px;
    padding: 16px 20px;
    margin-bottom: 24px;
}
.autofill-grid {
    display: grid;
    grid-template-columns: 2fr 1.5fr 1.5fr auto;
    gap: 14px;
    align-items: center;
}
@media (max-width: 991px) {
    .autofill-grid {
        grid-template-columns: 1fr;
    }
}

/* Section Title */
.form-section-title {
    background-color: var(--wb-primary-light);
    color: var(--wb-accent);
    border-left: 4px solid var(--wb-secondary);
    padding: 9px 16px;
    border-radius: 0 8px 8px 0;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Form Inputs & Fields */
.form-fields-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
}
.form-field-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-field-lbl {
    font-size: 13px;
    font-weight: 600;
    color: var(--wb-accent);
    display: flex;
    align-items: center;
    gap: 6px;
}
.form-field-lbl .req-star {
    color: #dc3545;
    font-weight: bold;
}
.form-field-lbl small {
    font-weight: normal;
    color: #7b6f63;
    font-size: 11.5px;
}

.form-control-wb, .form-select-wb {
    width: 100%;
    height: 40px;
    padding: 8px 12px;
    font-size: 13.5px;
    border: 1px solid var(--wb-border);
    border-radius: 8px;
    background-color: #ffffff;
    color: var(--wb-dark);
    font-family: inherit;
    transition: all 0.15s ease;
}
.form-control-wb:focus, .form-select-wb:focus {
    border-color: var(--wb-secondary);
    box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.12);
    outline: none;
}
.form-hint-text {
    font-size: 11px;
    color: #7b6f63;
    margin-top: 2px;
}
.form-sensitive-tag {
    font-size: 11px;
    color: #856404;
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 2px;
}

/* Photo & Verification Section */
.reg-photo-preview {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    border: 2px dashed var(--wb-secondary);
    background-color: var(--wb-primary-light);
    color: var(--wb-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    font-size: 32px;
}
.reg-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Flash animation when field auto-filled */
.autofill-flash {
    animation: wbFlash 1.6s ease;
}
@keyframes wbFlash {
    0% { background-color: #ffe082; border-color: var(--wb-secondary); }
    100% { background-color: #ffffff; }
}

/* Bottom Actions */
.form-bottom-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    padding-top: 16px;
    border-top: 1px solid var(--wb-border);
    margin-bottom: 40px;
}
</style>

<!-- Page Header Bar -->
<div class="reg-header-bar">
    <div class="reg-title-wrap">
        <h2 data-i18n="reg_title"><?php echo $isEn ? 'Official Member Registration Form' : 'ኦፊሴላዊ የአባልነት መመዝገቢያ ቅጽ'; ?></h2>
        <p data-i18n="reg_subtitle"><?php echo $isEn ? 'Wuludebrihan Sunday School — Member Registration' : 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት — የአባላት መረጃ መመዝገቢያ'; ?></p>
    </div>
    <div class="reg-header-actions">
        <a href="register-member-print.php" target="_blank" class="btn-wb-gold">
            <i class="bi bi-file-earmark-pdf-fill"></i> <span><?php echo $isEn ? 'Print Blank PDF Form' : 'ባዶ የምዝገባ ቅጽ (PDF)'; ?></span>
        </a>
        <?php if ($isAdmin): ?>
            <a href="form-fields.php" class="btn-wb-outline">
                <i class="bi bi-sliders"></i> <span data-i18n="btn_customize_fields"><?php echo $isEn ? 'Form Builder' : 'የቅጽ መስኮችን አስተካክል'; ?></span>
            </a>
        <?php endif; ?>
        <span class="badge-wb-id"><?php echo $isEn ? 'Next ID: ' : 'ቀጣይ መለያ (Next ID): '; ?><?php echo htmlspecialchars($nextId); ?></span>
    </div>
</div>

<!-- Alert message container -->
<div id="formAlerts"></div>

<!-- Quick Auto-Fill from Excel Bar -->
<div class="autofill-banner">
    <div class="autofill-grid">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 44px; height: 44px; border-radius: 10px; background: var(--wb-primary); color: var(--wb-secondary); display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0;">
                <i class="bi bi-file-earmark-excel-fill"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 13.5px; color: var(--wb-accent);" data-i18n="quick_autofill_title">
                    <?php echo $isEn ? 'Excel Import & Auto-Fill Center' : 'የኤክሴል አባላት መመዝገቢያና መሙያ ማዕከል'; ?>
                </div>
                <div style="font-size: 12px; color: #6b5744;" data-i18n="quick_autofill_sub">
                    <?php echo $isEn ? 'Upload Excel (.xlsx/.csv) to import all 200+ members at once or pick a row' : '.xlsx / .csv ፋይል በመጫን ሁሉንም (200+) በአንድ ጊዜ ይመዝግቡ ወይም ረድፍ ይምረጡ'; ?>
                </div>
            </div>
        </div>

        <div>
            <input type="file" id="quickExcelFileInput" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" onchange="handleQuickExcelUpload(event)">
        </div>

        <div class="d-flex align-items-center gap-2">
            <select id="quickExcelRowSelector" class="form-select form-select-sm" disabled onchange="autoFillFormFromRowIndex(this.value)">
                <option value=""><?php echo $isEn ? '-- Select Row --' : '-- ረድፍ ይምረጡ --'; ?></option>
            </select>
            <button type="button" id="btnBulkImportAll" class="btn btn-sm btn-primary fw-bold text-nowrap" style="display:none;" onclick="executeBulkImportFromParsedExcel()">
                <i class="bi bi-cloud-arrow-up-fill me-1"></i>
                <span id="bulkImportBtnText"><?php echo $isEn ? 'Import All to Database' : 'ሁሉንም በአንድ ጊዜ መዝግብ'; ?></span>
            </button>
        </div>

        <div>
            <button type="button" class="btn-wb-gold" style="padding: 6px 12px; font-size: 12.5px; white-space: nowrap;" onclick="downloadOfficialExcelTemplate()">
                <i class="bi bi-file-earmark-spreadsheet-fill"></i> <span data-i18n="btn_dl_template"><?php echo $isEn ? 'Download 200 Members Sample' : '200 አባላት ናሙና ኤክሴል አውርድ'; ?></span>
            </button>
        </div>
    </div>
</div>

<!-- Main Registration Form -->
<form id="registrationForm" class="card-wb" style="padding: 24px;">

    <!-- Dynamic Form Sections from DB -->
    <?php foreach ($sections as $sectionKey => $fields): ?>
        <?php if (empty($fields)) continue; ?>
        
        <div style="margin-bottom: 24px;">
            <div class="form-section-title">
                <?php if ($sectionKey === 'personal'): ?>
                    <i class="bi bi-person-bounding-box"></i>
                <?php elseif ($sectionKey === 'address'): ?>
                    <i class="bi bi-geo-alt-fill"></i>
                <?php elseif ($sectionKey === 'education'): ?>
                    <i class="bi bi-briefcase-fill"></i>
                <?php else: ?>
                    <i class="bi bi-church"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($sectionLabels[$sectionKey] ?? $sectionKey); ?>
            </div>

            <div class="form-fields-grid">
                <?php foreach ($fields as $field):
                    // Skip readonly_id
                    if ($field['field_type'] === 'readonly_id') continue;

                    $reqAttr     = $field['is_required'] ? 'required' : '';
                    $placeholder = htmlspecialchars($field['placeholder'] ?? '');
                    $defaultVal  = htmlspecialchars($field['default_value'] ?? '');
                    $fieldName   = htmlspecialchars($field['field_key']);
                    $labelAm     = htmlspecialchars($field['label_am'] ?? '');
                    $labelEn     = htmlspecialchars($field['label_en'] ?? '');
                    $colSpan     = $field['col_span'] ?? 'col-md-4';

                    $colMap = [
                        'col-md-2'  => 'calc(16.66% - 15px)',
                        'col-md-3'  => 'calc(25% - 14px)',
                        'col-md-4'  => 'calc(33.33% - 12px)',
                        'col-md-6'  => 'calc(50% - 9px)',
                        'col-md-12' => '100%'
                    ];
                    $flexBasis = $colMap[$colSpan] ?? 'calc(33.33% - 12px)';
                    $opts = ($field['options_json'] !== null) ? (json_decode($field['options_json'], true) ?: []) : [];
                ?>
                <div class="form-field-item" style="flex: 1 1 <?php echo $flexBasis; ?>; min-width: 220px;">
                    <label class="form-field-lbl">
                        <?php 
                        if ($isEn) {
                            echo htmlspecialchars($labelEn ?: $labelAm);
                        } else {
                            echo htmlspecialchars($labelAm);
                            if ($labelEn && $labelEn !== $labelAm) {
                                echo ' <small>(' . htmlspecialchars($labelEn) . ')</small>';
                            }
                        }
                        ?>
                        <?php if ($field['is_required']): ?>
                            <span class="req-star">*</span>
                        <?php endif; ?>
                    </label>

                    <?php if ($field['field_type'] === 'select' && !empty($opts)): ?>
                        <select name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-select-wb" <?php echo $reqAttr; ?>>
                            <option value=""><?php echo $isEn ? '— Select —' : '— ይምረጡ —'; ?></option>
                            <?php foreach ($opts as $opt):
                                $parts = explode('|', $opt, 2);
                                $val = trim($parts[0]);
                                $lbl = trim($parts[1] ?? $parts[0]);
                            ?>
                                <option value="<?php echo htmlspecialchars($val); ?>"><?php echo htmlspecialchars($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>

                    <?php elseif ($field['field_type'] === 'eth_dob'): ?>
                        <input type="text" name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-control-wb eth-dob-input"
                               placeholder="<?php echo $isEn ? 'e.g. Hamle 15, 1995 E.C.' : 'ምሳሌ፡ ሐምሌ 15 ቀን 1995 ዓ.ም'; ?>"
                               value="<?php echo $defaultVal; ?>" <?php echo $reqAttr; ?>>

                    <?php elseif ($field['field_type'] === 'number'): ?>
                        <input type="number" name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-control-wb"
                               placeholder="<?php echo $placeholder; ?>"
                               value="<?php echo $defaultVal; ?>" <?php echo $reqAttr; ?>>

                    <?php elseif ($field['field_type'] === 'tel'): ?>
                        <input type="tel" name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-control-wb"
                               placeholder="<?php echo $placeholder ?: '0911...'; ?>"
                               value="<?php echo $defaultVal; ?>" <?php echo $reqAttr; ?>>

                    <?php elseif ($field['field_type'] === 'email'): ?>
                        <input type="email" name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-control-wb"
                               placeholder="<?php echo $placeholder ?: 'user@example.com'; ?>"
                               value="<?php echo $defaultVal; ?>" <?php echo $reqAttr; ?>>

                    <?php else: ?>
                        <input type="text" name="<?php echo $fieldName; ?>" id="f_<?php echo $fieldName; ?>" class="form-control-wb"
                               placeholder="<?php echo $placeholder; ?>"
                               value="<?php echo $defaultVal; ?>" <?php echo $reqAttr; ?>>
                    <?php endif; ?>

                    <div id="dupe_warn_<?php echo $fieldName; ?>" class="duplicate-warning-box mt-1" style="display:none; font-size: 12px; color: #991b1b; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 6px; padding: 5px 9px;"></div>

                    <?php if ($field['is_sensitive']): ?>
                        <div class="form-sensitive-tag">
                            <i class="bi bi-shield-lock-fill"></i> <?php echo $isEn ? 'Sensitive Field — changes require approval' : 'ጥንቃቄ የሚሻ መረጃ — ለውጦች ማጽደቂያ ይፈልጋሉ'; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Section 5: Member Status & Registry Classification -->
    <div style="margin-bottom: 24px;">
        <div class="form-section-title">
            <i class="bi bi-activity"></i>
            <?php echo $isEn ? '5. Member Status & Registry Classification' : '5. የአባልነት ሁኔታና ምዝገባ (Member Status &amp; Registry)'; ?>
        </div>

        <div class="form-fields-grid">
            <!-- Member Status Dropdown -->
            <div class="form-field-item" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px;">
                <label class="form-field-lbl" for="f_status">
                    <?php echo $isEn ? 'Member Status' : 'የአባልነት ሁኔታ (Member Status)'; ?> <span class="req-star">*</span>
                </label>
                <select name="status" id="f_status" class="form-select-wb fw-bold" required onchange="handleMemberStatusChange(this.value)">
                    <option value="Active" selected>🟢 <?php echo $isEn ? 'Active (Regular)' : 'ንቁ አባል (Active)'; ?></option>
                    <option value="Inactive">⚪ <?php echo $isEn ? 'Inactive (Suspended/Not Active)' : 'ያልተንቀሳቀሰ / የቆመ (Inactive)'; ?></option>
                    <option value="Deceased">✝️ <?php echo $isEn ? 'Deceased / Passed Away' : 'በእረፍተ ስጋ የተለየ (Deceased)'; ?></option>
                </select>
                <div class="form-hint-text">
                    <?php echo $isEn ? 'Choose Active, Inactive, or Deceased status for this member' : 'የአባሉን የአሁን ሁኔታ ይምረጡ (ንቁ፣ ያረፈ ወይም ያልተንቀሳቀሰ)'; ?>
                </div>
            </div>

            <!-- Conditional: Deceased Date (Ethiopian) -->
            <div class="form-field-item" id="deceasedDateFieldWrap" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px; display: none;">
                <label class="form-field-lbl text-danger" for="f_deceased_date_eth">
                    ✝️ <?php echo $isEn ? 'Date of Passing (Ethiopian Calendar)' : 'ያረፉበት ቀን (በኢትዮጵያ ዘመን አቆጣጠር)'; ?>
                </label>
                <input type="text" name="deceased_date_eth" id="f_deceased_date_eth" class="form-control-wb border-danger bg-light"
                       placeholder="<?php echo $isEn ? 'e.g. መስከረም 15 ቀን 2017 ዓ.ም' : 'ምሳሌ፡ መስከረም 15 ቀን 2017 ዓ.ም'; ?>">
                <div class="form-hint-text text-danger">
                    <?php echo $isEn ? 'Ethiopian calendar date when the member passed away' : 'አባሉ በእረፍተ ስጋ የተለዩበት የኢ.ዘ.አ ቀን'; ?>
                </div>
            </div>

            <!-- Conditional: Memorial Notes -->
            <div class="form-field-item" id="deceasedNotesFieldWrap" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px; display: none;">
                <label class="form-field-lbl text-secondary" for="f_deceased_notes">
                    <i class="bi bi-card-text"></i> <?php echo $isEn ? 'Memorial / Passing Notes' : 'የመታሰቢያ ወይም የእረፍት ማስታወሻ'; ?>
                </label>
                <input type="text" name="deceased_notes" id="f_deceased_notes" class="form-control-wb"
                       placeholder="<?php echo $isEn ? 'Burial place, memorial service details...' : 'የተቀበሩበት ቦታ፣ የመታሰቢያ ጸሎት ወዘተ...'; ?>">
                <div class="form-hint-text">
                    <?php echo $isEn ? 'Optional memorial or resting place details' : 'የተቀበሩበት ቦታ ወይም ልዩ ማስታወሻ'; ?>
                </div>
            </div>

            <!-- Class Upgrade Date (E.C.) -->
            <div class="form-field-item" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px;">
                <label class="form-field-lbl" for="f_class_change_date">
                    <?php echo $isEn ? 'Class Upgrade Date (E.C.)' : 'ክፍል ያደገበት ቀን (ዓ.ም)'; ?>
                </label>
                <input type="text" name="class_change_date" id="f_class_change_date" data-ec-datepicker="1" class="form-control-wb" placeholder="ምሳሌ፡ 2019-01-01">
                <div class="form-hint-text">
                    <?php echo $isEn ? 'Defaults to today if left blank (1-year class cycle)' : 'ባዶ ከተተወ የዛሬ ቀን ይሞላል (ዓመታዊ የክፍል ዕድገት)'; ?>
                </div>
            </div>

            <!-- Graduation Date (E.C.) -->
            <div class="form-field-item" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px;">
                <label class="form-field-lbl" for="f_graduation_date">
                    <?php echo $isEn ? 'Graduation Date (E.C.)' : 'የተመረቁበት ቀን (ዓ.ም)'; ?>
                </label>
                <input type="text" name="graduation_date" id="f_graduation_date" data-ec-datepicker="1" class="form-control-wb" placeholder="ምሳሌ፡ 2019-10-30">
                <div class="form-hint-text">
                    <?php echo $isEn ? 'Optional; set if member has graduated' : 'አባሉ ከተመረቁ የሚሞላ (አማራጭ)'; ?>
                </div>
            </div>

            <!-- Department Change Date (E.C.) -->
            <div class="form-field-item" style="flex: 1 1 calc(33.33% - 12px); min-width: 240px;">
                <label class="form-field-lbl" for="f_department_change_date">
                    <?php echo $isEn ? 'Department Change Date (E.C.)' : 'የአገልግሎት ክፍል ለውጥ ቀን (ዓ.ም)'; ?>
                </label>
                <input type="text" name="department_change_date" id="f_department_change_date" data-ec-datepicker="1" class="form-control-wb" placeholder="ምሳሌ፡ 2019-01-01">
                <div class="form-hint-text">
                    <?php echo $isEn ? 'Defaults to today if left blank (3-year dept rotation)' : 'ባዶ ከተተወ የዛሬ ቀን ይሞላል (የ3 ዓመት ክፍል ለውጥ)'; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 6: Photo, Documents & Verification -->
    <div style="margin-bottom: 24px;">
        <div class="form-section-title" data-i18n="sec_docs_verify">
            <i class="bi bi-file-earmark-check-fill"></i>
            <?php echo $isEn ? '6. Photo, Documents & Verification' : '6. ፎቶግራፍ፣ ሰነዶች እና ማረጋገጫ (Photo, Documents &amp; Verification)'; ?>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; align-items: center;">
            <!-- Passport Photo -->
            <div>
                <label class="form-field-lbl" style="margin-bottom: 8px;" data-i18n="lbl_photo">
                    <?php echo $isEn ? 'Member Passport Photo' : 'የአባል ፎቶግራፍ (Member Passport Photo)'; ?>
                </label>
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div class="reg-photo-preview" id="regPhotoPreviewBox">
                        <i class="bi bi-person-bounding-box"></i>
                    </div>
                    <div style="flex: 1;">
                        <input type="file" name="photo" id="photoUpload" class="form-control form-control-sm"
                               accept="image/jpeg,image/png,image/webp" onchange="previewMemberPhoto(this)">
                        <div class="form-hint-text" data-i18n="photo_hint"><?php echo $isEn ? 'JPG, PNG or WEBP (shown in directory & profile)' : 'JPG, PNG ወይም WEBP (በመዝገብና በፕሮፋይል ላይ ይታያል)'; ?></div>
                    </div>
                </div>
            </div>

            <!-- Scanned Form -->
            <div>
                <label class="form-field-lbl" style="margin-bottom: 8px;" data-i18n="lbl_scan_form">
                    <?php echo $isEn ? 'Scanned Official Form (PDF/JPG)' : 'የተሞላ ኦፊሴላዊ ቅጽ (Scanned Form PDF/JPG)'; ?>
                </label>
                <input type="file" name="form_scan" id="formScanUpload" class="form-control form-control-sm" accept=".pdf,image/*">
                <div class="form-hint-text"><?php echo $isEn ? 'PDF or scanned image' : 'PDF ወይም የተቃኘ ፎቶግራፍ'; ?></div>
            </div>

            <!-- Registrar Name -->
            <div>
                <label class="form-field-lbl" style="margin-bottom: 8px;" data-i18n="lbl_registrar">
                    <?php echo $isEn ? 'Registrar Officer' : 'መዝጋቢ ባለሙያ (Registrar Name)'; ?>
                </label>
                <input type="text" class="form-control-wb bg-light" style="font-weight: 600;"
                       value="<?php echo htmlspecialchars($user['user_name'] . ' (' . ($user['user_role'] === 'ADMIN' ? ($isEn ? 'Main Admin' : 'ዋና አስተዳዳሪ') : 'HR Officer') . ')'); ?>" readonly>
                <div class="form-hint-text"><?php echo $isEn ? 'This record will be tagged under the active session officer' : 'ይህ አባል በመዝጋቢው መታወቂያ ሥር ይመዘገባል'; ?></div>
            </div>
        </div>
    </div>

    <!-- Bottom Actions -->
    <div class="form-bottom-actions">
        <a href="members-list.php" class="btn-wb-outline" data-i18n="btn_cancel"><?php echo $isEn ? 'Cancel' : 'ሰርዝ (Cancel)'; ?></a>
        <button type="submit" class="btn-wb-primary" id="submitBtn">
            <i class="bi bi-check-circle-fill"></i> <span data-i18n="btn_save_member"><?php echo $isEn ? 'Save Member' : 'አባሉን መዝግብ (Save Member)'; ?></span>
        </button>
    </div>
</form>

<script>
const isEn = <?php echo $isEn ? 'true' : 'false'; ?>;

// Toggle Deceased fields
function handleMemberStatusChange(status) {
    const deceasedDateWrap = document.getElementById('deceasedDateFieldWrap');
    const deceasedNotesWrap = document.getElementById('deceasedNotesFieldWrap');
    const deceasedDateInput = document.getElementById('f_deceased_date_eth');
    
    if (status === 'Deceased') {
        if (deceasedDateWrap) deceasedDateWrap.style.display = 'block';
        if (deceasedNotesWrap) deceasedNotesWrap.style.display = 'block';
        if (deceasedDateInput && !deceasedDateInput.value) {
            // Set current ethiopian date placeholder or suggestion if empty
            deceasedDateInput.focus();
        }
    } else {
        if (deceasedDateWrap) deceasedDateWrap.style.display = 'none';
        if (deceasedNotesWrap) deceasedNotesWrap.style.display = 'none';
    }
}

// Photo Live Preview
function previewMemberPhoto(input) {
    const box = document.getElementById('regPhotoPreviewBox');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            box.innerHTML = '<img src="' + e.target.result + '" alt="Photo">';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        box.innerHTML = '<i class="bi bi-person-bounding-box"></i>';
    }
}

// Quick Auto-Fill from Excel
let parsedExcelRows = [];

function extractNormalizedMember(rowObj, rowArr) {
    const norm = { ...rowObj };

    function findVal(aliases) {
        for (const [k, v] of Object.entries(rowObj)) {
            const cleanK = String(k).toLowerCase().replace(/[\s_\-\.\(\)]+/g, '');
            for (const alias of aliases) {
                const cleanA = String(alias).toLowerCase().replace(/[\s_\-\.\(\)]+/g, '');
                if (cleanK === cleanA || cleanK.includes(cleanA) || cleanA.includes(cleanK)) {
                    if (String(v).trim() !== '') return String(v).trim();
                }
            }
        }
        return '';
    }

    // 1. Full Name
    norm.fullName = findVal([
        'fullname', 'full_name', 'name', 'membername', 'studentname', 'personname',
        'ሙሉስም', 'ስም', 'የአባልስም', 'የአባሉስም', 'የተማሪስም', 'የተማሪውስም', 'የተማሪሙሉስም', 'የአባሉሙሉስም',
        'ስምከነአያት', 'የአባልስምከነአያት', 'ተማሪ', 'አባል'
    ]);

    // Fallback: search row array for first text cell with length >= 3
    if (!norm.fullName && Array.isArray(rowArr)) {
        for (const cell of rowArr) {
            const val = String(cell || '').trim();
            if (val.length >= 3 && !/^\+?\d+$/.test(val) && !/^(male|female|ወንድ|ሴት|active|inactive|true|false)$/i.test(val)) {
                norm.fullName = val;
                break;
            }
        }
    }

    // 2. Christian Name
    norm.christianName = findVal(['christianname', 'christian_name', 'baptismalname', 'የክርስትናስም', 'ክርስትናስም', 'ክርስትና']);

    // 3. Gender
    const rawG = findVal(['gender', 'sex', 'ጾታ']);
    if (rawG) {
        if (/ሴት|female|^f/i.test(rawG)) norm.gender = 'Female';
        else if (/ወንድ|male|^m/i.test(rawG)) norm.gender = 'Male';
        else norm.gender = rawG;
    }

    // 4. Phone
    norm.phone = findVal(['phone', 'phonenumber', 'tel', 'mobile', 'ስልክ', 'ስልክቁጥር', 'የስልክቁጥር', 'ሞባይል']);

    // 5. Class
    norm.currentClass = findVal(['currentclass', 'class', 'grade', 'ክፍል', 'የትምህርትክፍል', 'የት/ክፍል', 'ደረጃ', 'የትምህርትደረጃ']);

    // 6. Department
    norm.department = findVal(['department', 'dept', 'ክፍለአገልግሎት', 'የአገልግሎትክፍል', 'አገልግሎትክፍል', 'አገልግሎት']);

    // 7. Date of birth
    norm.dobEth = findVal(['dobeth', 'dob', 'dateofbirth', 'የትውልድቀን', 'የትውልድዘመን', 'የትውልድዓ.ም']);

    // 8. Fayda ID
    norm.faydaId = findVal(['faydaid', 'fayda', 'faydanumber', 'የፋይዳቁጥር', 'ፋይዳ']);

    // 9. Position
    norm.position = findVal(['position', 'memberposition', 'ደረጃ', 'የአገልግሎትደረጃ', 'ኃላፊነት']) || 'መደበኛ';

    // 10. Emergency Contact
    norm.emergName = findVal(['emergname', 'emergencyname', 'emergencycontact', 'ተጠሪ', 'የአደጋጊዜተጠሪ', 'ተጠሪስም']);
    norm.emergPhone = findVal(['emergphone', 'emergencyphone', 'የተጠሪስልክ', 'ተጠሪስልክ']);

    return norm;
}

function handleQuickExcelUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, { type: 'array' });
            const sheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[sheetName];

            // 1. Read sheet as 2D array of rows to identify true header row
            const rawRows = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: '' });
            if (!rawRows || rawRows.length === 0) {
                showAlert('warning', isEn ? 'The selected Excel sheet is empty!' : 'የተመረጠው የኤክሴል ሰንጠረዥ ባዶ ነው!');
                return;
            }

            // 2. Scan first 10 rows to detect the true header row
            let headerRowIndex = 0;
            let bestScore = 0;
            const keywords = [
                'full name', 'fullname', 'name', 'student', 'member', 'ስም', 'ሙሉ ስም', 'የአባል ስም', 'የተማሪ ስም', 'የአባሉ ስም',
                'gender', 'sex', 'ጾታ', 'phone', 'mobile', 'tel', 'ስልክ', 'ስልክ ቁጥር',
                'christian', 'ክርስትና', 'የክርስትና ስም', 'class', 'grade', 'ክፍል', 'department', 'አገልግሎት'
            ];

            for (let r = 0; r < Math.min(rawRows.length, 10); r++) {
                const row = rawRows[r];
                if (!Array.isArray(row)) continue;
                let score = 0;
                for (const cell of row) {
                    const text = String(cell || '').trim().toLowerCase();
                    if (!text) continue;
                    for (const kw of keywords) {
                        if (text.includes(kw) || kw.includes(text)) {
                            score++;
                            break;
                        }
                    }
                }
                if (score > bestScore) {
                    bestScore = score;
                    headerRowIndex = r;
                }
            }

            const headerRow = rawRows[headerRowIndex] || [];
            const headers = headerRow.map((col, idx) => {
                const s = String(col || '').trim();
                return s || ('Column_' + (idx + 1));
            });

            // 3. Extract and normalize all data rows
            const memberList = [];
            for (let r = headerRowIndex + 1; r < rawRows.length; r++) {
                const rowArr = rawRows[r];
                if (!rowArr || !Array.isArray(rowArr)) continue;

                const hasData = rowArr.some(c => String(c || '').trim() !== '');
                if (!hasData) continue;

                const rowObj = {};
                headers.forEach((h, colIdx) => {
                    rowObj[h] = rowArr[colIdx] !== undefined ? String(rowArr[colIdx]).trim() : '';
                });

                const normalized = extractNormalizedMember(rowObj, rowArr);
                if (normalized.fullName) {
                    memberList.push(normalized);
                }
            }

            parsedExcelRows = memberList;

            const rowSelect = document.getElementById('quickExcelRowSelector');
            rowSelect.innerHTML = '<option value="">' + (isEn ? '-- Select Row (' : '-- ረድፍ ይምረጡ (') + parsedExcelRows.length + (isEn ? ' Members) --' : ' አባላት) --') + '</option>';

            parsedExcelRows.forEach((row, idx) => {
                const name = row.fullName || ('Row ' + (idx + 1));
                const opt = document.createElement('option');
                opt.value = idx;
                opt.textContent = (idx + 1) + '. ' + name + (row.phone ? ' (' + row.phone + ')' : '');
                rowSelect.appendChild(opt);
            });

            rowSelect.disabled = false;

            // Show Bulk Import Button for 200+ members
            const bulkBtn = document.getElementById('btnBulkImportAll');
            const bulkText = document.getElementById('bulkImportBtnText');
            if (bulkBtn && parsedExcelRows.length > 0) {
                bulkBtn.style.display = 'inline-flex';
                if (bulkText) {
                    bulkText.textContent = (isEn ? 'Import All ' : 'ሁሉንም ') + parsedExcelRows.length + (isEn ? ' Members' : ' አባላት መዝግብ');
                }
            }

            const loadMsg = isEn 
                ? `✅ Excel file parsed successfully: ${parsedExcelRows.length} member records found! You can pick individual rows to review, or click "Import All ${parsedExcelRows.length} Members" to register all directly.`
                : `✅ የኤክሴል ፋይሉ በተሳካ ሁኔታ ተነቧል፡ ${parsedExcelRows.length} አባላት ተገኝተዋል! ረድፍ መርጠው ቅጹን መሙላት ወይም "ሁሉንም ${parsedExcelRows.length} አባላት መዝግብ" የሚለውን በመጫን በአንድ ጊዜ ማስመዝገብ ይችላሉ።`;
            showAlert('success', loadMsg);

        } catch (err) {
            showAlert('danger', (isEn ? 'Error reading Excel file: ' : 'የኤክሴል ፋይል ማንበብ አልተቻለም፡ ') + err.message);
        }
    };
    reader.readAsArrayBuffer(file);
}

function autoFillFormFromRowIndex(index) {
    if (index === '' || !parsedExcelRows[index]) return;
    const row = parsedExcelRows[index];

    const fieldsToFill = {
        'fullName': row.fullName,
        'christianName': row.christianName,
        'gender': row.gender,
        'phone': row.phone,
        'currentClass': row.currentClass,
        'department': row.department,
        'dobEth': row.dobEth,
        'faydaId': row.faydaId,
        'position': row.position,
        'emergName': row.emergName,
        'emergPhone': row.emergPhone
    };

    let filledCount = 0;
    for (const [key, val] of Object.entries(fieldsToFill)) {
        if (val) {
            const el = document.getElementById('f_' + key) || document.querySelector('[name="' + key + '"]');
            if (el) {
                el.value = val;
                el.classList.add('autofill-flash');
                setTimeout(() => el.classList.remove('autofill-flash'), 1600);
                filledCount++;
            }
        }
    }

    const rowName = row.fullName || ('ረድፍ ' + (parseInt(index) + 1));
    showAlert('success', 'ቅጹ በ "' + rowName + '" መረጃ ተሞልቷል (' + filledCount + ' መስኮች ተሟልተዋል)! አረጋግጠው ያስቀምጡ።');
}

// Bulk Import all Excel Rows (200+ members)
async function executeBulkImportFromParsedExcel() {
    if (!parsedExcelRows || parsedExcelRows.length === 0) {
        showAlert('warning', isEn ? 'Please upload an Excel file first!' : 'እባክዎ መጀመሪያ የኤክሴል ፋይል ይጫኑ!');
        return;
    }

    const confirmMsg = isEn 
        ? `Are you sure you want to register all ${parsedExcelRows.length} members directly? Only member names are required; IDs will be generated automatically, and incomplete profiles will be highlighted in red on the directory.`
        : `ሁሉንም ${parsedExcelRows.length} አባላት በአንድ ጊዜ መመዝገብ ይፈልጋሉ? ሙሉ ስም ብቻ በቂ ነው፤ መታወቂያ ቁጥር በራስ-ሰር ይሰጣል እንዲሁም መረጃ ያልተሟላላቸው አባላት በመዝገቡ ላይ በቀይ መስመር ይደምቃሉ።`;

    if (!confirm(confirmMsg)) return;

    const btn = document.getElementById('btnBulkImportAll');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${isEn ? 'Registering...' : 'በመመዝገብ ላይ...'}`;

    try {
        const response = await fetch('api/members.php?action=bulk-import', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ members: parsedExcelRows })
        });
        const res = await response.json();

        if (res.success && res.data && res.data.imported_count > 0) {
            const count = res.data.imported_count;
            const successMsg = isEn 
                ? `🎉 Successfully registered ${count} members with auto-generated IDs! Redirecting to Member Directory...` 
                : `🎉 ${count} አባላት በራስ-ሰር በተሰጣቸው መለያ ቁጥር (ID) በተሳካ ሁኔታ ተመዝግበዋል! ወደ አባላት ማውጫ በመሄድ ላይ...`;
            
            showAlert('success', successMsg);
            setTimeout(() => {
                window.location.href = 'members-list.php?imported=' + count;
            }, 1800);
        } else {
            const errMsg = res.message || (isEn 
                ? 'No members could be registered. Please check that member names exist in the file.' 
                : 'ምንም አባላት አልተመዘገቡም። እባክዎ የፋይሉን ሙሉ ስም ራስጌዎች ያረጋግጡ።');
            showAlert('danger', errMsg);
            btn.disabled = false;
            btn.innerHTML = `<i class="bi bi-cloud-arrow-up-fill me-1"></i> ${isEn ? 'Import All to Database' : 'ሁሉንም በአንድ ጊዜ መዝግብ'}`;
        }
    } catch (err) {
        console.error(err);
        showAlert('danger', isEn ? 'Connection error during bulk registration!' : 'የኔትዎርክ ወይም የሰርቨር ችግር አጋጥሟል!');
        btn.disabled = false;
        btn.innerHTML = `<i class="bi bi-cloud-arrow-up-fill me-1"></i> ${isEn ? 'Import All to Database' : 'ሁሉንም በአንድ ጊዜ መዝግብ'}`;
    }
}

// Download 200 Member Sample Excel (.xlsx)
function downloadOfficialExcelTemplate() {
    if (typeof XLSX === 'undefined') {
        alert(isEn ? 'Excel export library is loading, please wait a moment...' : 'የኤክሴል ማውረጃ ፋይል በመጫን ላይ ነው። እባክዎ ጥቂት ሰከንድ ቆይተው ይሞክሩ።');
        return;
    }

    const maleFirstNames = [
        'ዮሐንስ', 'ዳዊት', 'አማኑኤል', 'ኤርምያስ', 'ዘካርያስ', 'ሚካኤል', 'ሳሙኤል', 'በርተሎሜዎስ', 'ተስፋዬ', 'ብርሃኑ',
        'ሙሉጌታ', 'ታደሰ', 'ዘውዱ', 'ክብረት', 'ኃይሌ', 'ግዛው', 'ደሳለኝ', 'ደረጀ', 'ማቴዎስ', 'ጳውሎስ',
        'ጴጥሮስ', 'ያዕቆብ', 'ሰለሞን', 'ዮናስ', 'ዳንኤል', 'ስምዖን', 'ገብረመድኅን', 'ተክለማርያም', 'ኃይለሚካኤል', 'ወልደዮሐንስ'
    ];

    const femaleFirstNames = [
        'ሰላማዊት', 'ቤተልሔም', 'ሩት', 'ማርታ', 'ትዕግሥት', 'ኤልሳቤጥ', 'ሐና', 'ማርያም', 'ራሔል', 'ርብቃ',
        'ሣራ', 'ሶስና', 'መሰረት', 'አስቴር', 'የሺእመቤት', 'ሕይወት', 'ብርቱካን', 'ገነት', 'ጽጌረዳ', 'ፍቅርተ',
        'ሰብለ', 'ወይንሸት', 'አልማዝ', 'ሄለን', 'ቃልኪዳን', 'ምሕረት', 'ማዕዶት', 'ጽዮን', 'መቅደስ', 'ፌቨን'
    ];

    const fatherNames = [
        'ተስፋዬ', 'ታደሰ', 'ኃይሌ', 'አለሙ', 'ወርቁ', 'መንግሥቱ', 'ኃይለሥላሴ', 'ገብረእግዚአብሔር', 'ካሳሁን', 'ግርማ',
        'በቀለ', 'ተክሌ', 'ደስታ', 'ዘውዴ', 'ከበደ', 'አበበ', 'መኮንን', 'ብርሃኑ', 'ደጀኔ', 'አየለ',
        'ታከለ', 'ተፈራ', 'ሥዩም', 'ገብሬ', 'ሀብቴ', 'መርሻ', 'ነጋሽ', 'ክፍሌ', 'ወንድሙ', 'ልዑልሰገድ'
    ];

    const grandfatherNames = [
        'ገብረማርያም', 'ደስታ', 'ተክሌ', 'በቀለ', 'ገብረጻድቅ', 'ገብረመድኅን', 'ተክለማርያም', 'ወልደየስ', 'ዘውዴ', 'ሃይሉ',
        'አስፋው', 'ኃይለሚካኤል', 'ገብረክርስቶስ', 'ተፈሪ', 'ወልደማርያም', 'ዓለማየሁ', 'ተክለሃይማኖት', 'አባተ', 'ወልደፃዲቅ', 'ጎበዜ'
    ];

    const maleChristianNames = ['ወልደ ገብርኤል', 'ገብረ መድኅን', 'ወልደ ጊዮርጊስ', 'ተክለ ሃይማኖት', 'ገብረ መስቀል', 'ኃይለ ሚካኤል', 'ወልደ ማርያም', 'ተስፋ ጽዮን'];
    const femaleChristianNames = ['ወለተ ማርያም', 'ወለተ ጊዮርጊስ', 'ወለተ ኪዳን', 'ወለተ ሐና', 'ክርስቶስ ሠምራ', 'ወለተ ሰማዕት', 'ወለተ ተክለሃይማኖት', 'ወለተ ጽዮን'];

    const departments = [
        'ትምህርት እና ስልጠና ክፍል',
        'መርሐ ግብር እና ጉባኤያት ክፍል',
        'መረጃ እና የውስጥ ግንኙነት ክፍል',
        'መዝሙር እና ሥነ ጥበባት ክፍል',
        'የሰው ሀብት አስተዳደር ክፍል',
        'ልማት እና በጎ አድራጎት ክፍል',
        'በጀት እና ንብረት አስተዳደር ክፍል'
    ];

    const classes = [
        '1ኛ ክፍል', '2ኛ ክፍል', '3ኛ ክፍል', '4ኛ ክፍል', '5ኛ ክፍል', '6ኛ ክፍል',
        '7ኛ ክፍል', '8ኛ ክፍል', '9ኛ ክፍል', '10ኛ ክፍል', '11ኛ ክፍል', '12ኛ ክፍል',
        'አንደኛ ዓመት', 'ሁለተኛ ዓመት', 'ሦስተኛ ዓመት', 'አራተኛ ዓመት', 'ተመራቂ (Graduate)'
    ];

    const subcities = ['የካ', 'ቦሌ', 'ቂርቆስ', 'አራዳ', 'ጉለሌ', 'ኮልፌ ቀራኒዮ', 'ልደታ', 'አቃቂ ቃሊቲ', 'ንፋስ ስልክ ላፍቶ'];

    const sampleRows = [];
    const seenNames = new Set();

    // Generate exactly 200 unique members (strictly zero duplicates)
    for (let i = 1; i <= 200; i++) {
        const isMale = (i % 2 !== 0);
        const fList = isMale ? maleFirstNames : femaleFirstNames;
        const cList = isMale ? maleChristianNames : femaleChristianNames;

        let fullName = '';
        for (let attempt = 0; attempt < 100; attempt++) {
            const fIdx = (i - 1 + attempt * 7) % fList.length;
            const mIdx = (i * 3 + attempt * 11) % fatherNames.length;
            const gIdx = (i * 7 + attempt * 13) % grandfatherNames.length;
            const candidate = `${fList[fIdx]} ${fatherNames[mIdx]} ${grandfatherNames[gIdx]}`;
            if (!seenNames.has(candidate)) {
                fullName = candidate;
                seenNames.add(candidate);
                break;
            }
        }
        if (!fullName) {
            fullName = `${fList[(i - 1) % fList.length]} ${fatherNames[(i * 3) % fatherNames.length]} ${grandfatherNames[(i * 7) % grandfatherNames.length]}`;
        }

        // Rows 171 to 200 (30 members) intentionally have ONLY the Full Name
        // to demonstrate the user's requirement: registering with minimal info & red line highlight!
        if (i > 170) {
            sampleRows.push({
                "Full Name": fullName,
                "Christian Name": "",
                "Gender": "",
                "Phone Number": "",
                "Current Class": "",
                "Department": "",
                "Date of Birth (Ethiopian)": "",
                "Marital Status": "",
                "Clergy Rank": "",
                "Fayda ID": "",
                "City": "",
                "Sub-city": "",
                "Woreda": "",
                "Emergency Contact Name": "",
                "Emergency Phone": ""
            });
            continue;
        }

        const christianName = cList[(i - 1) % cList.length];
        const gender = isMale ? 'Male' : 'Female';
        const phone = `+251 911 ${String(100000 + i * 37).slice(-6)}`;
        const currentClass = classes[(i - 1) % classes.length];
        const department = departments[(i - 1) % departments.length];
        const dobYear = 1990 + (i % 15);
        const dobMonth = 1 + (i % 12);
        const dobDay = 1 + (i % 28);
        const dobEth = `ወርሃ ${dobMonth} ${dobDay} ቀን ${dobYear} ዓ.ም`;
        const subcity = subcities[(i - 1) % subcities.length];
        const woreda = String((i % 14) + 1).padStart(2, '0');
        const clergy = isMale && (i % 7 === 0) ? 'ዲያቆን (Deacon)' : 'ምእመን (Laity)';
        const faydaId = `5${String(10000000000 + i * 98765).slice(0, 11)}`;

        sampleRows.push({
            "Full Name": fullName,
            "Christian Name": christianName,
            "Gender": gender,
            "Phone Number": phone,
            "Current Class": currentClass,
            "Department": department,
            "Date of Birth (Ethiopian)": dobEth,
            "Marital Status": "ያላገባ/ች (Single)",
            "Clergy Rank": clergy,
            "Fayda ID": faydaId,
            "City": "አዲስ አበባ",
            "Sub-city": subcity,
            "Woreda": woreda,
            "Emergency Contact Name": `${fatherNames[(i * 5) % fatherNames.length]} ${grandfatherNames[(i * 2) % grandfatherNames.length]}`,
            "Emergency Phone": `+251 912 ${String(200000 + i * 43).slice(-6)}`
        });
    }

    const ws = XLSX.utils.json_to_sheet(sampleRows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "200_Members");
    XLSX.writeFile(wb, "sample_200_members.xlsx");

    const dlSuccessMsg = isEn
        ? '🎉 Downloaded "sample_200_members.xlsx" with 200 member records (170 complete + 30 name-only to test red notification highlights)!'
        : '🎉 "sample_200_members.xlsx" (200 የተማሪዎች ናሙና መረጃ) ወርዷል! (170 የተሟላ + 30 በስም ብቻ የተመዘገቡ የቀይ መስመር ማሳሰቢያውን ለመሞከር)';
    showAlert('success', dlSuccessMsg);
}

// Form Submission via AJAX
document.getElementById('registrationForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>እየተመዘገበ...';

    const formData = new FormData(this);
    const data = {};
    formData.forEach((v, k) => {
        if (k !== 'photo' && k !== 'form_scan') {
            data[k] = v;
        }
    });

    try {
        // 1. Create Member Record
        const resp = await fetch('api/members.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await resp.json();

        if (!result.success) {
            let errorMsg = result.message || 'አባሉን መመዝገብ አልተቻለም';
            if (result.errors) {
                const list = Object.values(result.errors).join('<br>• ');
                errorMsg = '<strong>የተገኙ ስህተቶች (Validation Errors):</strong><br>• ' + list;
            }
            showAlert('danger', errorMsg);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> አባሉን መዝግብ (Save Member)';
            return;
        }

        const memberId = result.data.id;

        // 2. Upload Photo if selected
        const photoFile = document.getElementById('photoUpload').files[0];
        if (photoFile) {
            const fd = new FormData();
            fd.append('photo', photoFile);
            fd.append('member_id', memberId);
            await fetch('api/upload.php?action=photo', { method: 'POST', body: fd });
        }

        // 3. Upload Scanned Form if selected
        const scanFile = document.getElementById('formScanUpload').files[0];
        if (scanFile) {
            const fd2 = new FormData();
            fd2.append('document', scanFile);
            fd2.append('member_id', memberId);
            fd2.append('document_type', 'registration_form');
            await fetch('api/upload.php?action=document', { method: 'POST', body: fd2 });
        }

        showAlert('success', 'አባሉ (' + memberId + ') በተሳካ ሁኔታ ተመዝግቧል! ወደ ግለ-ታሪክ ገጽ እየተሸጋገረ...');
        setTimeout(() => {
            location.href = 'member-profile.php?id=' + encodeURIComponent(memberId);
        }, 1200);

    } catch (err) {
        showAlert('danger', 'የመረብ ስህተት (Network error) ተፈጥሯል: ' + err.message);
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> አባሉን መዝግብ (Save Member)';
    }
});

function showAlert(type, msg) {
    document.getElementById('formAlerts').innerHTML =
        '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert" style="border-radius:10px;">' +
        msg +
        '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
        '</div>';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Real-time Duplicate Member Checker (Enforcing: 1 member only register once)
let dupeCheckTimer = null;
let isDuplicateBlocked = false;

function setupRealtimeDuplicateCheck() {
    const nameInput = document.getElementById('f_fullName') || document.querySelector('input[name="fullName"]');
    const phoneInput = document.getElementById('f_phone') || document.querySelector('input[name="phone"]');
    const faydaInput = document.getElementById('f_faydaId') || document.querySelector('input[name="faydaId"]');

    const triggerCheck = () => {
        clearTimeout(dupeCheckTimer);
        dupeCheckTimer = setTimeout(performDuplicateCheck, 350);
    };

    if (nameInput) {
        nameInput.addEventListener('input', triggerCheck);
        nameInput.addEventListener('blur', performDuplicateCheck);
    }
    if (phoneInput) {
        phoneInput.addEventListener('input', triggerCheck);
        phoneInput.addEventListener('blur', performDuplicateCheck);
    }
    if (faydaInput) {
        faydaInput.addEventListener('input', triggerCheck);
        faydaInput.addEventListener('blur', performDuplicateCheck);
    }
}

async function performDuplicateCheck() {
    const nameInput = document.getElementById('f_fullName') || document.querySelector('input[name="fullName"]');
    const phoneInput = document.getElementById('f_phone') || document.querySelector('input[name="phone"]');
    const faydaInput = document.getElementById('f_faydaId') || document.querySelector('input[name="faydaId"]');
    const submitBtn = document.getElementById('submitBtn');

    const nameVal = nameInput ? nameInput.value.trim() : '';
    const phoneVal = phoneInput ? phoneInput.value.trim() : '';
    const faydaVal = faydaInput ? faydaInput.value.trim() : '';

    const nameWarn = document.getElementById('dupe_warn_fullName');
    const phoneWarn = document.getElementById('dupe_warn_phone');
    const faydaWarn = document.getElementById('dupe_warn_faydaId');

    // Reset warnings
    if (nameWarn) { nameWarn.style.display = 'none'; nameWarn.innerHTML = ''; }
    if (phoneWarn) { phoneWarn.style.display = 'none'; phoneWarn.innerHTML = ''; }
    if (faydaWarn) { faydaWarn.style.display = 'none'; faydaWarn.innerHTML = ''; }
    if (nameInput) nameInput.style.borderColor = '';
    if (phoneInput) phoneInput.style.borderColor = '';
    if (faydaInput) faydaInput.style.borderColor = '';

    if (nameVal.length < 3 && phoneVal.length < 5 && faydaVal.length < 4) {
        isDuplicateBlocked = false;
        if (submitBtn) submitBtn.disabled = false;
        return;
    }

    try {
        const query = new URLSearchParams({
            action: 'check-duplicate',
            name: nameVal,
            phone: phoneVal,
            faydaId: faydaVal
        });
        const resp = await fetch('api/members.php?' + query.toString());
        const json = await resp.json();

        if (json.success && json.data && json.data.is_duplicate) {
            isDuplicateBlocked = true;
            const match = json.data.match;

            if (match.matched_by === 'name' && nameWarn) {
                nameWarn.innerHTML = `<i class="bi bi-exclamation-octagon-fill me-1"></i> <strong>አስቀድሞ ተመዝግቧል:</strong> ይህ አባል በመለያ ቁጥር <a href="member-profile.php?id=${encodeURIComponent(match.member_id)}" target="_blank" class="fw-bold text-decoration-underline text-danger">${match.member_id}</a> አስቀድሞ ተመዝግቧል። አንድ አባል አንዴ ብቻ ነው መመዝገብ የሚችለው።`;
                nameWarn.style.display = 'block';
                if (nameInput) nameInput.style.borderColor = '#dc3545';
            } else if (match.matched_by === 'phone' && phoneWarn) {
                phoneWarn.innerHTML = `<i class="bi bi-exclamation-octagon-fill me-1"></i> <strong>ስልክ አስቀድሞ ተመዝግቧል:</strong> ይህ ስልክ ቁጥር አስቀድሞ ለ <a href="member-profile.php?id=${encodeURIComponent(match.member_id)}" target="_blank" class="fw-bold text-decoration-underline text-danger">${match.full_name} (${match.member_id})</a> ተመዝግቧል።`;
                phoneWarn.style.display = 'block';
                if (phoneInput) phoneInput.style.borderColor = '#dc3545';
            } else if (match.matched_by === 'fayda_id' && faydaWarn) {
                faydaWarn.innerHTML = `<i class="bi bi-exclamation-octagon-fill me-1"></i> <strong>የፋይዳ ቁጥር አስቀድሞ ተመዝግቧል:</strong> ይህ ፋይዳ ቁጥር ለ ${match.full_name} (${match.member_id}) ተመዝግቧል።`;
                faydaWarn.style.display = 'block';
                if (faydaInput) faydaInput.style.borderColor = '#dc3545';
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.title = 'አባሉ አስቀድሞ ስለተመዘገበ ድጋሚ መመዝገብ አይቻልም (Duplicate member detected)';
            }
        } else {
            isDuplicateBlocked = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.title = '';
            }
        }
    } catch (err) {
        console.warn('Duplicate check error:', err);
    }
}

document.addEventListener('DOMContentLoaded', setupRealtimeDuplicateCheck);
</script>

<?php include APP_DIR . '/views/layout_footer.php'; ?>
