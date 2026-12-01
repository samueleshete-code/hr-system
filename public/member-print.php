<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Profile — Official Dossier / Print / PDF Format
 * Matches the official printed member profile document with Church branding
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

$user     = Auth::requireLogin();
$db       = Database::getInstance()->getConnection();
$memberId = trim($_GET['id'] ?? '');

if (!$memberId) {
    header('Location: members-list.php');
    exit;
}

// Load member
$stmt = $db->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    die('Member not found: ' . htmlspecialchars($memberId));
}

// Load system settings
$settings = $db->query('SELECT * FROM system_settings LIMIT 1')->fetch() ?: [];
$orgNameAm   = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn   = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$parishName  = $settings['parish_name'] ?? 'ደብረ ብሥራት ቅዱስ ዮሐንስ ወንጌላዊ ወቅድስት አርሴማ ቤተክርስቲያን';
$maskFayda   = (bool)($settings['mask_fayda'] ?? true);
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

// Ethiopian date
$ecDate = \App\Services\AuthService::getEthiopianDateStatic();

// Mask Fayda ID
$faydaDisplay = '';
if ($member['fayda_id']) {
    if ($maskFayda) {
        $fayda = $member['fayda_id'];
        $faydaDisplay = '****-****-' . substr($fayda, -4);
    } else {
        $faydaDisplay = $member['fayda_id'];
    }
}

// Helper
function field(string $label, ?string $value): void {
    $v = ($value && trim($value) !== '' && $value !== '--') ? htmlspecialchars($value) : '--';
    echo "<tr><td class=\"fl\">{$label}</td><td class=\"fv\">{$v}</td></tr>";
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($memberId); ?> - <?php echo htmlspecialchars($member['full_name']); ?> | ኦፊሴላዊ መገለጫ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: 'Noto Sans Ethiopic', 'Segoe UI', Arial, sans-serif;
        font-size: 13px;
        color: #333;
        background: #fdfdfd;
        padding: 24px 32px;
    }

    /* ── Header ── */
    .doc-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid #8B4513;
        padding-bottom: 12px;
        margin-bottom: 18px;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .brand-logo-print {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 2.5px solid #8B4513;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fbf7ee;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(139,69,19,0.18);
    }

    .brand-logo-print img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .brand-logo-print .cross-fallback {
        font-size: 36px;
        color: #8B4513;
        font-weight: bold;
        line-height: 1;
    }

    .doc-header .org h1 {
        font-size: 18px;
        color: #8B4513;
        font-weight: 700;
        margin-bottom: 2px;
    }

    .doc-header .org .parish-line {
        font-size: 11px;
        color: #5D4037;
        font-weight: 600;
    }

    .doc-header .org p {
        font-size: 11px;
        color: #666;
        margin-top: 1px;
    }

    .doc-header .meta {
        text-align: right;
        font-size: 12px;
        color: #444;
    }

    .doc-header .meta .member-id-badge {
        font-size: 14px;
        font-weight: 700;
        color: #8B4513;
        background: #f4e7c8;
        border: 1px solid #E6C98E;
        padding: 3px 10px;
        border-radius: 6px;
        display: inline-block;
        margin-top: 4px;
    }

    /* ── Profile card ── */
    .profile-card {
        display: flex;
        gap: 20px;
        border: 1px solid #e5dec9;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 18px;
        background: #faf8f5;
    }

    .profile-photo {
        width: 95px;
        height: 105px;
        border: 2px solid #d4c8ad;
        border-radius: 6px;
        overflow: hidden;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f0ede6;
        font-size: 26px;
        color: #888;
        text-align: center;
    }

    .profile-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-info { flex: 1; }

    .profile-info .member-name {
        font-size: 20px;
        font-weight: 700;
        color: #5D4037;
        margin-bottom: 2px;
    }

    .profile-info .christian-name {
        font-size: 13px;
        color: #8B4513;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .profile-info .badges {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }

    .badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 700;
    }

    .badge-id      { background: #f4e7c8; color: #8B4513; border: 1px solid #E6C98E; }
    .badge-active  { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .badge-clergy  { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
    .badge-regdate { background: #f0f0f0; color: #555; border: 1px solid #ddd; }

    /* ── Sections ── */
    .section {
        margin-bottom: 14px;
        border: 1px solid #e5dec9;
        border-radius: 6px;
        overflow: hidden;
        page-break-inside: avoid;
    }

    .section-title {
        background: linear-gradient(90deg, #5D4037 0%, #70483c 100%);
        color: #fff;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 700;
        border-bottom: 1px solid #e5dec9;
    }

    table.fields {
        width: 100%;
        border-collapse: collapse;
    }

    table.fields tr:nth-child(even) {
        background: #fdfbf7;
    }

    table.fields td {
        padding: 5px 14px;
        border-bottom: 1px solid #f0eae1;
        vertical-align: top;
    }

    table.fields tr:last-child td {
        border-bottom: none;
    }

    td.fl {
        width: 42%;
        font-weight: 600;
        color: #555;
        font-size: 12px;
    }

    td.fv {
        color: #222;
        font-size: 12px;
    }

    /* ── Footer ── */
    .doc-footer {
        margin-top: 18px;
        padding-top: 12px;
        border-top: 1px dashed #c5b496;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        color: #444;
        page-break-inside: avoid;
    }

    .footer-stamp-area {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .official-stamp-box {
        width: 80px;
        height: 80px;
        border: 1px dashed #b5a484;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4px;
        overflow: hidden;
    }

    .official-stamp-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .signature-line {
        text-align: right;
    }

    .signature-line .line {
        display: inline-block;
        width: 170px;
        border-bottom: 1px solid #555;
        margin-bottom: 4px;
    }

    /* ── Print ── */
    @media print {
        body { padding: 8mm 12mm; background: white; }
        .no-print { display: none !important; }
        @page { margin: 8mm; size: A4 portrait; }
    }

    /* ── Screen action bar ── */
    .action-bar {
        margin-bottom: 16px;
        display: flex;
        gap: 10px;
    }

    .btn {
        padding: 8px 18px;
        border-radius: 6px;
        border: none;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: all 0.2s ease;
    }

    .btn-print  { background: #8B4513; color: white; }
    .btn-back   { background: #6c757d; color: white; }
    .btn-print:hover { background: #70360e; }
    .btn-back:hover  { background: #5a6268; }
</style>
</head>
<body>

<!-- Action bar (hidden in print) -->
<div class="action-bar no-print">
    <a href="member-profile.php?id=<?php echo urlencode($memberId); ?>" class="btn btn-back">← ተመለስ (Back)</a>
    <button class="btn btn-print" onclick="window.print()">🖨️ አትም / PDF አስቀምጥ (Print / Save PDF)</button>
</div>

<!-- Document Header -->
<div class="doc-header">
    <div class="header-left">
        <div class="brand-logo-print">
            <?php if ($logoUrl): ?>
                <img src="<?php echo $logoUrl; ?>" alt="Logo">
            <?php else: ?>
                <div class="cross-fallback">✝</div>
            <?php endif; ?>
        </div>
        <div class="org">
            <h1><?php echo htmlspecialchars($orgNameAm); ?></h1>
            <div class="parish-line"><?php echo htmlspecialchars($parishName); ?></div>
            <p><?php echo htmlspecialchars($orgNameEn); ?> — Official Member Dossier</p>
        </div>
    </div>
    <div class="meta">
        <div>ቀን: <?php echo htmlspecialchars($ecDate); ?></div>
        <div class="member-id-badge"><?php echo htmlspecialchars($memberId); ?></div>
    </div>
</div>

<!-- Profile Card -->
<div class="profile-card">
    <div class="profile-photo">
        <?php if ($member['photo_path']): ?>
            <img src="api/photo.php?id=<?php echo urlencode($memberId); ?>" alt="Photo">
        <?php else: ?>
            <span><?php echo $member['gender'] === 'Female' ? '👩' : '🧑'; ?></span>
        <?php endif; ?>
    </div>

    <div class="profile-info">
        <div class="member-name"><?php echo htmlspecialchars($member['full_name']); ?></div>
        <div class="christian-name">
            የክርስትና ስም (Christian Name):
            <strong><?php echo htmlspecialchars($member['christian_name'] ?? '--'); ?></strong>
        </div>
        <div class="badges">
            <span class="badge badge-id">ID: <?php echo htmlspecialchars($memberId); ?></span>
            <span class="badge badge-active">ሁኔታ: <?php echo htmlspecialchars($member['status']); ?></span>
            <?php if (!empty($member['blood_type'])): ?>
                <span class="badge" style="background:#fce8e6; color:#c5221f; border:1px solid #fad2cf;">🩸 ደም: <?php echo htmlspecialchars($member['blood_type']); ?></span>
            <?php endif; ?>
            <?php if ($member['clergy_rank'] && $member['clergy_rank'] !== 'ምእመን (Laity)'): ?>
                <span class="badge badge-clergy"><?php echo htmlspecialchars($member['clergy_rank']); ?></span>
            <?php endif; ?>
            <span class="badge badge-regdate">የተመዘገበበት ቀን: <?php echo htmlspecialchars($member['registered_date'] ?? '--'); ?></span>
        </div>
    </div>
</div>

<!-- Section 1: Personal Information -->
<div class="section">
    <div class="section-title">1. የግል መረጃ (PERSONAL INFORMATION)</div>
    <table class="fields">
        <?php
        field('የፋይዳ መለያ ቁጥር', $faydaDisplay ?: null);
        field('ጾታ', $member['gender'] === 'Male' ? 'ወንድ (Male)' : ($member['gender'] === 'Female' ? 'ሴት (Female)' : $member['gender']));
        field('የትውልድ ቀን (ኢ.ዓ)', $member['dob_eth']);
        field('የጋብቻ ሁኔታ', $member['marital_status']);
        field('የደም ዓይነት', $member['blood_type'] ?? null);
        field('የክህነት ደረጃ', $member['clergy_rank']);
        field('የንስሐ አባት ስም', $member['confessor_name']);
        field('የንስሐ አባት ስልክ', $member['confessor_phone']);
        ?>
    </table>
</div>

<!-- Section 2: Address & Contact -->
<div class="section">
    <div class="section-title">2. አድራሻ እና መገናኛ (ADDRESS & CONTACT)</div>
    <table class="fields">
        <?php
        field('የግል ስልክ ቁጥር', $member['phone']);
        field('ኢሜይል', $member['email']);
        field('ከተማ', $member['city']);
        field('ክፍለ ከተማ', $member['sub_city']);
        field('ወረዳ', $member['woreda']);
        field('የቤት ቁጥር', $member['house_no']);
        field('ልዩ ቦታ / ቀበሌ', $member['kebele']);
        field('የአደጋ ጊዜ ተጠሪ ስም', $member['emerg_contact_name']);
        field('ዝምድና', $member['emerg_contact_relation']);
        field('የተጠሪ ስልክ ቁጥር', $member['emerg_contact_phone']);
        ?>
    </table>
</div>

<!-- Section 3: Education & Employment -->
<div class="section">
    <div class="section-title">3. ትምህርት እና ሥራ (EDUCATION & EMPLOYMENT)</div>
    <table class="fields">
        <?php
        field('የትምህርት ደረጃ', $member['education_level']);
        field('የትምህርት መስክ', $member['field_of_study']);
        field('ሙያ', $member['profession']);
        field('የመሥሪያ ቤት / ትምህርት ቤት ስም', $member['workplace']);
        field('የሚችሏቸው ቋንቋዎች', $member['languages']);
        field('የዜማ እና መሣሪያ ክህሎት', $member['music_skills']);
        field('የኪነ-ጥበብ ተሰጥኦ', $member['art_skills']);
        ?>
    </table>
</div>

<!-- Section 4: Sunday School Info -->
<div class="section">
    <div class="section-title">4. የሰንበት ትምህርት ቤት መረጃ (SUNDAY SCHOOL INFO)</div>
    <table class="fields">
        <?php
        field('የገቡበት ዓ.ም', $member['join_year'] ? (string)$member['join_year'] : null);
        field('የአሁኑ የትምህርት ክፍል', $member['current_class']);
        field('ክፍል ያደገበት ቀን', $member['class_change_date'] ?? null);
        field('የተመረቁበት ቀን', $member['graduation_date'] ?? null);
        field('የአገልግሎት ክፍል', $member['department']);
        field('የክፍል ለውጥ ቀን', $member['department_change_date'] ?? null);
        field('የአሁን አገልግሎት / ኃላፊነት',
            ($member['member_position'] ?? 'መደበኛ') . ' አባል (Member)');
        ?>
    </table>
</div>

<!-- Footer with Official Stamp and Signature -->
<div class="doc-footer">
    <div class="footer-stamp-area" style="margin-left:auto;">
        <?php if ($stampUrl): ?>
            <div class="official-stamp-box" title="ይፋዊ ማህተም">
                <img src="<?php echo $stampUrl; ?>" alt="Official Stamp">
            </div>
        <?php endif; ?>

        <div class="signature-line">
            <div class="line">&nbsp;</div><br>
            የሰ/ት/ቤቱ አስተዳደር ማረጋገጫ ፊርማ
        </div>
    </div>
</div>

</body>
</html>
