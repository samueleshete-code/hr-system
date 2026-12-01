<?php
/**
 * Wuludebrihan Sunday School Management System
 * Blank Member Registration Form — Printable / Save as PDF (A4)
 * Dynamically mirrors all active fields from form_fields + status & photo space.
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user    = Auth::requireLogin();
$db      = Database::getInstance()->getConnection();
$isAdmin = ($user['user_role'] === 'ADMIN');

if (!$isAdmin) {
    $perms = $_SESSION['permissions'] ?? [];
    if (empty($perms['members.create']) && empty($perms['members.view'])) {
        header('Location: dashboard.php?error=forbidden');
        exit;
    }
}

// Load system settings (logo, org name, parish, stamp)
$settings = [];
try {
    $settings = $db->query('SELECT * FROM system_settings LIMIT 1')->fetch() ?: [];
} catch (\Exception $e) {}

$orgNameAm     = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn     = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$parishName    = $settings['parish_name'] ?? 'ደብረ ብሥራት ቅዱስ ዮሐንስ ወንጌላዊ ወቅድስት አርሴማ ቤተክርስቲያን';
$logoFilename  = $settings['logo_filename'] ?? '';
$stampFilename = $settings['stamp_filename'] ?? '';

$logoUrl = '';
if ($logoFilename && file_exists(__DIR__ . '/uploads/branding/' . $logoFilename)) {
    $logoUrl = 'uploads/branding/' . htmlspecialchars($logoFilename);
}
$stampUrl = '';
if ($stampFilename && file_exists(__DIR__ . '/uploads/branding/' . $stampFilename)) {
    $stampUrl = 'uploads/branding/' . htmlspecialchars($stampFilename);
}

// Fetch active form fields grouped by section (exact same query as register-member.php)
$ffStmt    = $db->query("SELECT * FROM form_fields WHERE is_active=1 ORDER BY display_order ASC");
$allFields = $ffStmt ? $ffStmt->fetchAll() : [];
$sections  = ['personal' => [], 'address' => [], 'education' => [], 'sundayschool' => []];
foreach ($allFields as $f) {
    if ($f['field_type'] === 'readonly_id') continue;
    if (isset($sections[$f['section']])) {
        $sections[$f['section']][] = $f;
    }
}

$sectionTitles = [
    'personal'     => '1. የግል እና የክርስትና ማንነት (Personal & Christian Identity)',
    'address'      => '2. የመኖሪያ አድራሻ እና የመገናኛ መረጃ (Address & Contact Info)',
    'education'    => '3. የትምህርት እና የሥራ ሁኔታ (Education & Employment)',
    'sundayschool' => '4. የሰንበት ትምህርት ቤት እና የአገልግሎት መረጃ (Sunday School & Service Info)',
];

$ecDate = \App\Services\AuthService::getEthiopianDateStatic();
?>
<!DOCTYPE html>
<html lang="am">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>የአባልነት መመዝገቢያ ቅጽ (PDF) — <?php echo htmlspecialchars($orgNameAm); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'Noto Sans Ethiopic', 'Inter', 'Segoe UI', Arial, sans-serif;
        font-size: 12px;
        color: #222;
        background: #f0ece3;
        padding: 20px;
    }

    /* Top Print Toolbar */
    .print-toolbar {
        max-width: 210mm;
        margin: 0 auto 14px auto;
        background: #ffffff;
        border: 1px solid #e5dec9;
        border-radius: 10px;
        padding: 10px 16px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 2px 8px rgba(93, 64, 55, 0.08);
    }
    .toolbar-info {
        font-size: 12.5px;
        color: #5D4037;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .toolbar-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-print {
        background: #8B4513;
        color: #fff;
        border: none;
        padding: 8px 18px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
    }
    .btn-print:hover { background: #70360e; }
    .btn-back {
        background: #fff;
        color: #5D4037;
        border: 1px solid #d4c5a9;
        padding: 7px 14px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
    }
    .btn-back:hover { background: #faf5ea; }

    /* A4 Sheet */
    .a4-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        background: #ffffff;
        padding: 12mm 14mm;
        border: 1px solid #e0d6c2;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }

    /* Official Header with Logo, Title & Photo Space */
    .form-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        border-bottom: 2.5px solid #8B4513;
        padding-bottom: 10px;
        margin-bottom: 10px;
    }
    .header-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
    }
    .brand-logo-box {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        border: 2px solid #8B4513;
        background: #fdf8ee;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .brand-logo-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .brand-logo-box .cross-fallback {
        font-size: 32px;
        color: #8B4513;
        font-weight: 700;
        line-height: 1;
    }
    .brand-titles .parish-name {
        font-size: 10.5px;
        color: #5D4037;
        font-weight: 600;
        margin-bottom: 2px;
    }
    .brand-titles h1 {
        font-size: 16.5px;
        color: #8B4513;
        font-weight: 700;
        line-height: 1.25;
    }
    .brand-titles .org-en {
        font-size: 11px;
        color: #666;
        margin-top: 1px;
    }
    .form-doc-title {
        display: inline-block;
        margin-top: 6px;
        padding: 3px 10px;
        background: #f4e7c8;
        border: 1px solid #d9b872;
        border-radius: 4px;
        font-size: 11.5px;
        font-weight: 700;
        color: #5D4037;
    }

    /* Passport Photo Space (3x4 cm) */
    .photo-space-box {
        width: 30mm;
        height: 36mm;
        border: 1.8px dashed #8B4513;
        border-radius: 6px;
        background: #fcfaf5;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 6px;
        flex-shrink: 0;
        color: #7b6652;
    }
    .photo-space-box i {
        font-size: 22px;
        color: #b49a78;
        margin-bottom: 4px;
    }
    .photo-space-box .photo-lbl-am {
        font-size: 10px;
        font-weight: 700;
        color: #5D4037;
        line-height: 1.2;
    }
    .photo-space-box .photo-lbl-en {
        font-size: 8.5px;
        color: #777;
        margin-top: 2px;
    }

    /* Office Use Meta Strip */
    .meta-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: #faf6ed;
        border: 1px solid #e5dec9;
        border-radius: 5px;
        padding: 6px 10px;
        margin-bottom: 10px;
        font-size: 11px;
    }
    .meta-strip .meta-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .meta-strip .blank-line {
        display: inline-block;
        border-bottom: 1px solid #666;
        min-width: 110px;
        height: 14px;
    }

    /* Section & Field Table */
    .form-section {
        margin-bottom: 10px;
        break-inside: avoid;
    }
    .section-bar {
        background: #f4e7c8;
        color: #5D4037;
        border-left: 4px solid #8B4513;
        font-weight: 700;
        font-size: 11.5px;
        padding: 4px 9px;
        margin-bottom: 0;
    }
    .fields-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .fields-table td {
        border: 1px solid #d8ceb8;
        padding: 5px 8px;
        vertical-align: top;
        width: 50%;
    }
    .field-lbl {
        font-size: 10px;
        font-weight: 700;
        color: #4a3728;
        margin-bottom: 3px;
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .field-lbl small {
        font-weight: 500;
        color: #6b5744;
        font-size: 9.5px;
    }
    .req-star { color: #b91c1c; }
    .write-line {
        border-bottom: 1px dotted #999;
        height: 16px;
        width: 100%;
    }
    .checkbox-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 12px;
        padding-top: 2px;
        font-size: 10.5px;
        color: #333;
    }
    .cb-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .cb-box {
        display: inline-block;
        width: 11px;
        height: 11px;
        border: 1.2px solid #5D4037;
        border-radius: 2px;
        flex-shrink: 0;
    }

    /* Signature & Stamp Footer */
    .declaration-box {
        border: 1px solid #d8ceb8;
        background: #fcfaf6;
        border-radius: 5px;
        padding: 7px 10px;
        font-size: 10.5px;
        color: #444;
        margin-top: 8px;
        margin-bottom: 12px;
        line-height: 1.45;
    }
    .sig-footer {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
        margin-top: 14px;
        padding-top: 8px;
        break-inside: avoid;
    }
    .sig-col {
        flex: 1;
        text-align: center;
        font-size: 10.5px;
        color: #4a3728;
    }
    .sig-line {
        border-top: 1px solid #333;
        margin-top: 24px;
        padding-top: 4px;
        font-weight: 600;
    }
    .stamp-col {
        width: 90px;
        text-align: center;
        flex-shrink: 0;
    }
    .stamp-box {
        width: 78px;
        height: 78px;
        margin: 0 auto;
        border: 1px dashed #b49a78;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        color: #8b7762;
        overflow: hidden;
    }
    .stamp-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        opacity: 0.85;
    }

    .form-credit-footer {
        margin-top: 10px;
        padding-top: 6px;
        border-top: 1px solid #e5dec9;
        text-align: center;
        font-size: 9.5px;
        color: #777;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }
        body {
            background: #ffffff !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print { display: none !important; }
        .a4-sheet {
            width: 100% !important;
            min-height: auto !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
    }
</style>
</head>
<body>

<!-- Non-printable Toolbar -->
<div class="print-toolbar no-print">
    <div class="toolbar-info">
        <i class="bi bi-file-earmark-pdf-fill text-danger fs-5"></i>
        <span>ባዶ የአባልነት መመዝገቢያ ቅጽ (Blank Member Registration Form — A4 PDF)</span>
    </div>
    <div class="toolbar-actions">
        <a href="register-member.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> ወደ ምዝገባ ተመለስ (Back)
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            <i class="bi bi-printer-fill"></i> አትም / PDF አውርድ (Print / Save as PDF)
        </button>
    </div>
</div>

<!-- Printable A4 Form -->
<div class="a4-sheet">

    <!-- Header: Logo + Title + Photo Space -->
    <div class="form-header">
        <div class="header-brand">
            <div class="brand-logo-box">
                <?php if ($logoUrl): ?>
                    <img src="<?php echo $logoUrl; ?>" alt="Logo">
                <?php else: ?>
                    <span class="cross-fallback">✝</span>
                <?php endif; ?>
            </div>
            <div class="brand-titles">
                <div class="parish-name"><?php echo htmlspecialchars($parishName); ?></div>
                <h1><?php echo htmlspecialchars($orgNameAm); ?></h1>
                <div class="org-en"><?php echo htmlspecialchars($orgNameEn); ?></div>
                <div class="form-doc-title">
                    ኦፊሴላዊ የአባልነት መመዝገቢያ ቅጽ / OFFICIAL MEMBER REGISTRATION FORM
                </div>
            </div>
        </div>

        <!-- Dedicated Passport Photo Space -->
        <div class="photo-space-box">
            <i class="bi bi-person-bounding-box"></i>
            <div class="photo-lbl-am">የአባል ፎቶግራፍ<br>(3 x 4)</div>
            <div class="photo-lbl-en">Attach Photo Here</div>
        </div>
    </div>

    <!-- Office Use Bar -->
    <div class="meta-strip">
        <div class="meta-item">
            <strong>የአባል መለያ (Member ID):</strong>
            <span class="blank-line" style="min-width: 100px;"></span>
        </div>
        <div class="meta-item">
            <strong>የምዝገባ ቀን (Reg. Date):</strong>
            <span class="blank-line" style="min-width: 105px;"></span>
        </div>
        <div class="meta-item">
            <strong>የታተመበት ቀን:</strong>
            <span><?php echo htmlspecialchars($ecDate); ?></span>
        </div>
    </div>

    <!-- Dynamic Form Sections (matching register-member.php) -->
    <?php foreach ($sections as $sectionKey => $fields): ?>
        <?php if (empty($fields)) continue; ?>
        <div class="form-section">
            <div class="section-bar"><?php echo htmlspecialchars($sectionTitles[$sectionKey] ?? $sectionKey); ?></div>
            <table class="fields-table">
                <?php
                $chunks = array_chunk($fields, 2);
                foreach ($chunks as $pair):
                ?>
                <tr>
                    <?php foreach ($pair as $field):
                        $labelAm = htmlspecialchars($field['label_am'] ?? '');
                        $labelEn = htmlspecialchars($field['label_en'] ?? '');
                        $opts    = ($field['options_json'] !== null) ? (json_decode($field['options_json'], true) ?: []) : [];
                    ?>
                    <td>
                        <div class="field-lbl">
                            <span><?php echo $labelAm; ?></span>
                            <?php if ($labelEn && $labelEn !== $labelAm): ?>
                                <small>(<?php echo $labelEn; ?>)</small>
                            <?php endif; ?>
                            <?php if (!empty($field['is_required'])): ?>
                                <span class="req-star">*</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($field['field_type'] === 'select' && !empty($opts) && count($opts) <= 6): ?>
                            <div class="checkbox-group">
                                <?php foreach ($opts as $opt):
                                    $parts = explode('|', $opt, 2);
                                    $lbl   = trim($parts[1] ?? $parts[0]);
                                ?>
                                    <span class="cb-item">
                                        <span class="cb-box"></span>
                                        <span><?php echo htmlspecialchars($lbl); ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="write-line"></div>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                    <?php if (count($pair) === 1): ?>
                        <td></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endforeach; ?>

    <!-- Section 5: Membership Status & Registry Dates -->
    <div class="form-section">
        <div class="section-bar">5. የአባልነት ሁኔታና ምዝገባ — ለቢሮ አገልግሎት (Member Status &amp; Registry — Office Use)</div>
        <table class="fields-table">
            <tr>
                <td>
                    <div class="field-lbl">የአባልነት ሁኔታ <small>(Member Status)</small> <span class="req-star">*</span></div>
                    <div class="checkbox-group">
                        <span class="cb-item"><span class="cb-box"></span> ንቁ (Active)</span>
                        <span class="cb-item"><span class="cb-box"></span> ያልተንቀሳቀሰ (Inactive)</span>
                    </div>
                </td>
                <td>
                    <div class="field-lbl">ክፍል ያደገበት ቀን <small>(Class Upgrade Date E.C.)</small></div>
                    <div class="write-line"></div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="field-lbl">የተመረቁበት ቀን <small>(Graduation Date E.C.)</small></div>
                    <div class="write-line"></div>
                </td>
                <td>
                    <div class="field-lbl">የአገልግሎት ክፍል ለውጥ ቀን <small>(Dept. Change Date E.C.)</small></div>
                    <div class="write-line"></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Declaration -->
    <div class="declaration-box">
        <strong>ማረጋገጫ (Declaration):</strong>
        ከላይ የሞላሁት መረጃ ሁሉ ትክክለኛና እውነተኛ መሆኑን በፊርማዬ አረጋግጣለሁ።
        <em>(I hereby declare that all information provided above is true and accurate to the best of my knowledge.)</em>
    </div>

    <!-- Signatures & Stamp -->
    <div class="sig-footer">
        <div class="sig-col">
            <div class="sig-line">የአባሉ ስምና ፊርማ / Member Name &amp; Signature</div>
        </div>
        <div class="sig-col">
            <div class="sig-line">የመዝጋቢ ባለሙያ ስምና ፊርማ / Registrar Signature</div>
        </div>
        <div class="stamp-col">
            <div class="stamp-box">
                <?php if ($stampUrl): ?>
                    <img src="<?php echo $stampUrl; ?>" alt="Official Stamp">
                <?php else: ?>
                    ማህተም<br>(Stamp)
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>
