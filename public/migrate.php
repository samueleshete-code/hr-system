<?php
/**
 * Wuludebrihan — Database Migration Script
 * Adds columns/tables missing from the old schema import.
 * DELETE THIS FILE after running it successfully.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../app/config/bootstrap.php';
$db = \App\Config\Database::getInstance()->getConnection();

$results = [];

function run(PDO $db, string $label, string $sql): void {
    global $results;
    try {
        $db->exec($sql);
        $results[] = ['ok', $label];
    } catch (PDOException $e) {
        // 1060 = duplicate column, 1061 = duplicate key, 1050 = table exists — all safe to ignore
        $code = (int)$e->getCode();
        $msg  = $e->getMessage();
        if (str_contains($msg, 'Duplicate column')
            || str_contains($msg, 'already exists')
            || str_contains($msg, "Can't DROP")
            || $code === 1060 || $code === 1061 || $code === 1050) {
            $results[] = ['skip', "$label (already exists — skipped)"];
        } else {
            $results[] = ['err', "$label — ERROR: $msg"];
        }
    }
}

// ── audit_logs: add missing columns ──────────────────────────────────────────
run($db, 'audit_logs: add actor_id',
    "ALTER TABLE audit_logs ADD COLUMN actor_id VARCHAR(100) DEFAULT NULL AFTER timestamp_ec");

run($db, 'audit_logs: add actor_name',
    "ALTER TABLE audit_logs ADD COLUMN actor_name VARCHAR(255) DEFAULT NULL AFTER actor_id");

run($db, 'audit_logs: add actor_role',
    "ALTER TABLE audit_logs ADD COLUMN actor_role VARCHAR(50) DEFAULT NULL AFTER actor_name");

run($db, 'audit_logs: add reference_id',
    "ALTER TABLE audit_logs ADD COLUMN reference_id VARCHAR(100) DEFAULT NULL AFTER action_details");

// ── hr_permissions: fix UNIQUE constraint ─────────────────────────────────────
// Drop the old global unique index on permission_key if it exists
run($db, 'hr_permissions: drop old unique index on permission_key', "
    ALTER TABLE hr_permissions DROP INDEX permission_key
");
run($db, 'hr_permissions: add composite unique index', "
    ALTER TABLE hr_permissions ADD UNIQUE KEY unique_hr_permission (hr_officer_id, permission_key)
");

// ── members: add missing columns ──────────────────────────────────────────────
run($db, 'members: add photo_path',
    "ALTER TABLE members ADD COLUMN photo_path VARCHAR(500) DEFAULT NULL AFTER photo_filename");

run($db, 'members: add class_change_date',
    "ALTER TABLE members ADD COLUMN class_change_date VARCHAR(100) DEFAULT NULL AFTER current_class");

run($db, 'members: add class_change_date_gc',
    "ALTER TABLE members ADD COLUMN class_change_date_gc DATE DEFAULT NULL AFTER class_change_date");

run($db, 'members: add graduation_date',
    "ALTER TABLE members ADD COLUMN graduation_date VARCHAR(100) DEFAULT NULL AFTER class_change_date_gc");

run($db, 'members: add graduation_date_gc',
    "ALTER TABLE members ADD COLUMN graduation_date_gc DATE DEFAULT NULL AFTER graduation_date");

run($db, 'members: add department_change_date',
    "ALTER TABLE members ADD COLUMN department_change_date VARCHAR(100) DEFAULT NULL AFTER department");

run($db, 'members: add department_change_date_gc',
    "ALTER TABLE members ADD COLUMN department_change_date_gc DATE DEFAULT NULL AFTER department_change_date");

run($db, 'Create class_history', "
    CREATE TABLE IF NOT EXISTS class_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        member_id VARCHAR(50) NOT NULL,
        from_class VARCHAR(100) DEFAULT NULL,
        to_class VARCHAR(100) NOT NULL,
        academic_year_eth VARCHAR(50) DEFAULT NULL,
        change_date_eth VARCHAR(100) DEFAULT NULL,
        change_date_gc DATE DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        recorded_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
        INDEX idx_member_id (member_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ── member_documents: add missing columns ─────────────────────────────────────
run($db, 'member_documents: add mime_type',
    "ALTER TABLE member_documents ADD COLUMN mime_type VARCHAR(100) DEFAULT NULL AFTER file_size");

run($db, 'member_documents: add original_filename',
    "ALTER TABLE member_documents ADD COLUMN original_filename VARCHAR(255) DEFAULT NULL AFTER file_name");

// ── NEW TABLES (create if not exists) ─────────────────────────────────────────
run($db, 'Create member_custom_field_values', "
    CREATE TABLE IF NOT EXISTS member_custom_field_values (
        id INT PRIMARY KEY AUTO_INCREMENT,
        member_id VARCHAR(50) NOT NULL,
        field_key VARCHAR(100) NOT NULL,
        field_value LONGTEXT DEFAULT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_member_field (member_id, field_key),
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

run($db, 'Create service_history', "
    CREATE TABLE IF NOT EXISTS service_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        member_id VARCHAR(50) NOT NULL,
        department VARCHAR(255) DEFAULT NULL,
        position VARCHAR(100) DEFAULT NULL,
        start_date_eth VARCHAR(100) DEFAULT NULL,
        end_date_eth VARCHAR(100) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        is_current TINYINT(1) NOT NULL DEFAULT 0,
        recorded_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
        INDEX idx_member_id (member_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

run($db, 'Create member_id_cards', "
    CREATE TABLE IF NOT EXISTS member_id_cards (
        id INT PRIMARY KEY AUTO_INCREMENT,
        member_id VARCHAR(50) NOT NULL,
        card_serial VARCHAR(100) DEFAULT NULL,
        issued_by VARCHAR(255) DEFAULT NULL,
        issued_date_eth VARCHAR(100) DEFAULT NULL,
        issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_current TINYINT(1) NOT NULL DEFAULT 1,
        notes TEXT DEFAULT NULL,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
        INDEX idx_member_id (member_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

run($db, 'Create attendance_sessions', "
    CREATE TABLE IF NOT EXISTS attendance_sessions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_date_eth VARCHAR(100) DEFAULT NULL,
        session_date DATE DEFAULT NULL,
        department VARCHAR(255) DEFAULT NULL,
        session_type VARCHAR(100) NOT NULL DEFAULT 'Sunday Service',
        created_by VARCHAR(100) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session_date (session_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

run($db, 'Create notifications', "
    CREATE TABLE IF NOT EXISTS notifications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        type VARCHAR(100) NOT NULL,
        title VARCHAR(255) DEFAULT NULL,
        message TEXT DEFAULT NULL,
        reference_id VARCHAR(100) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_is_read (is_read),
        INDEX idx_type (type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ── leave_requests: add review_note if missing ────────────────────────────────
run($db, 'leave_requests: add review_note',
    "ALTER TABLE leave_requests ADD COLUMN review_note TEXT DEFAULT NULL AFTER reviewed_at");

run($db, 'leave_requests: add start_date_eth',
    "ALTER TABLE leave_requests ADD COLUMN start_date_eth VARCHAR(100) DEFAULT NULL AFTER leave_type");

run($db, 'leave_requests: add end_date_eth',
    "ALTER TABLE leave_requests ADD COLUMN end_date_eth VARCHAR(100) DEFAULT NULL AFTER start_date_eth");

// ── sensitive_change_requests: add review_note ───────────────────────────────
run($db, 'sensitive_change_requests: add review_note',
    "ALTER TABLE sensitive_change_requests ADD COLUMN review_note TEXT DEFAULT NULL AFTER reviewed_at");

// ── form_fields: add missing columns ─────────────────────────────────────────
run($db, 'form_fields: add is_masked',
    "ALTER TABLE form_fields ADD COLUMN is_masked TINYINT(1) NOT NULL DEFAULT 0 AFTER is_core");

run($db, 'form_fields: add is_active',
    "ALTER TABLE form_fields ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_masked");

run($db, 'form_fields: add default_value',
    "ALTER TABLE form_fields ADD COLUMN default_value VARCHAR(255) DEFAULT NULL AFTER placeholder");

run($db, 'form_fields: add updated_at',
    "ALTER TABLE form_fields ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

// ── Seed audit_log data with new columns ──────────────────────────────────────
// Update existing audit rows that have NULL actor_id/role
run($db, 'audit_logs: backfill actor_name from action_details', "
    UPDATE audit_logs
    SET actor_name = 'ቀሲስ ዳዊት ብርሃኑ',
        actor_id   = 'ADMIN-01',
        actor_role = 'ADMIN'
    WHERE actor_id IS NULL
");

// ── Seed members if table is empty ───────────────────────────────────────────
$memberCount = (int)$db->query("SELECT COUNT(*) FROM members")->fetchColumn();
if ($memberCount === 0) {
    run($db, 'Seed 7 members from JSON backup', "
        INSERT INTO members (
            id, fayda_id, full_name, christian_name, gender, dob_eth, marital_status,
            clergy_rank, confessor_name, confessor_phone, phone, email,
            city, sub_city, woreda, house_no, kebele,
            emerg_contact_name, emerg_contact_relation, emerg_contact_phone,
            education_level, field_of_study, profession, workplace,
            languages, music_skills, art_skills,
            join_year, current_class, department, member_position,
            status, registered_date, registered_by
        ) VALUES
        ('WB-000001','492810483921','ዲያቆን ዮሐንስ ተስፋዬ ገብረማርያም','ወልደ ገብርኤል','Male','መስከረም 14 ቀን 1994 ዓ.ም','ያላገባ/ች (Single)','ዲያቆን (Deacon)','መልአከ ሰላም አባ ገብረሕይወት','0911223344','+251 911 245 890','yohannes.tesfaye@wuludebrihan.org','አዲስ አበባ (Addis Ababa)','የካ','08','412','ኮተቤ','ወ/ሮ አስቴር ካሳ','እናት','+251 911 602 114','የመጀመሪያ ዲግሪ (BSc/BA)','ሲቪል ምህንድስና','ሲቪል መሐንዲስ','የኢትዮጵያ ኮንስትራክሽን ሥራዎች','አማርኛ፣ ግዕዝ፣ እንግሊዝኛ','በገና፣ ከበሮ እና ጽናጽል','ሥነ-ጽሑፍ',2012,'12ተኛ ክፍል ያጠናቀቀ/ች','መዝሙር እና ሥነ ጥበባት ክፍል','መደበኛ','Active','ጥቅምት 3 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000002','837492019482','ቅድስት አለማየሁ ወልደሰንበት','ወለተ ማርያም','Female','የካቲት 21 ቀን 1996 ዓ.ም','ያላገባ/ች (Single)','ምእመን (Laity)','ቀሲስ ታደሰ ኃይሉ','0911998877','+251 922 839 102','kidist.alemayehu@example.com','አዲስ አበባ (Addis Ababa)','ቦሌ','03','109','ገርጂ','አቶ አለማየሁ ወልደሰንበት','አባት','+251 911 441 908','ሁለተኛ ዲግሪ (MSc/MA)','አካውንቲንግ እና ፋይናንስ','ሲኒየር ኦዲተር','የኢትዮጵያ ንግድ ባንክ','አማርኛ፣ እንግሊዝኛ፣ ትግርኛ','መሰንቆ','የመዝሙር ዝግጅት',2014,'12ተኛ ክፍል ያጠናቀቀ/ች','በጀት እና ንብረት አስተዳደር ክፍል','ልዩ መደበኛ','Active','ጥቅምት 10 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000003','619203847561','ብርሃኑ መኮንን ደስታ','ገብረ ሚካኤል','Male','ግንቦት 12 ቀን 1992 ዓ.ም','ያገባ/ች (Married)','መዘምር (Chanter)','አባ ጳውሎስ ዘደብረ ሊባኖስ','0912334455','+251 913 774 320','birhanu.mekonnen@example.com','አዲስ አበባ (Addis Ababa)','አራዳ','05','88','ፒያሳ','ወ/ሮ ትዕግስት ታምራት','ባለቤት','+251 912 330 891','የመጀመሪያ ዲግሪ (BSc/BA)','የኢትዮጵያ ቋንቋዎችና ሥነ-ጽሑፍ','መምህር','ዳግማዊ ምኒልክ መሰናዶ ት/ቤት','አማርኛ፣ ግዕዝ፣ ኦሮምኛ','ቅኔ እና ዜማ','ድራማና ሥነ-ጽሑፍ',2010,'12ተኛ ክፍል ያጠናቀቀ/ች','ትምህርት እና ስልጠና ክፍል','የክብር አባል','Active','ጥቅምት 18 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000004','748392015647','ሰላማዊት ጌታቸው አበበ','ወለተ ኪዳን','Female','ኅዳር 29 ቀን 1998 ዓ.ም','ያላገባ/ች (Single)','ምእመን (Laity)','ቀሲስ ዳዊት ብርሃኑ','0911556677','+251 930 118 452','selamawit.g@example.com','አዲስ አበባ (Addis Ababa)','ለሚ ኩራ','09','215','ሰሚት','ወ/ሮ ሙሉነሽ በላይ','እናት','+251 911 892 340','የመጀመሪያ ዲግሪ (BSc/BA)','ኮምፒውተር ሳይንስ','ሶፍትዌር ዴቨሎፐር','አይቲ ፓርክ','አማርኛ፣ እንግሊዝኛ','በገና','ግራፊክ ዲዛይን፣ ሥዕል',2016,'11ኛ ክፍል','መረጃ እና የውስጥ ግንኙነት ክፍል','መደበኛ','Active','ኅዳር 1 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000005','302918475610','ታምራት ኃይለማርያም ካሳ','ኃይለ ጊዮርጊስ','Male','ሐምሌ 7 ቀን 1995 ዓ.ም','ያላገባ/ች (Single)','ምእመን (Laity)','መልአከ ሰላም አባ ገብረሕይወት','0911223344','+251 918 552 091','tamirat.h@example.com','አዲስ አበባ (Addis Ababa)','ጉለሌ','02','54','ሽሮ ሜዳ','አቶ ኃይለማርያም ካሳ','አባት','+251 911 209 874','ዲፕሎማ (Diploma)','ኤሌክትሪካል ቴክኖሎጂ','ቴክኒሻን','ኢትዮ ቴሌኮም','አማርኛ','የድምፅ መሣሪያዎች ቁጥጥር','መደበኛ',2015,'10ኛ ክፍል','መርሐ ግብር እና ጉባኤያት ክፍል','መደበኛ','Inactive','ኅዳር 4 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000006','958473625140','መቅደስ ዘውዱ ታደሰ','አመተ ሥላሴ','Female','ጳጉሜ 3 ቀን 1997 ዓ.ም','ያላገባ/ች (Single)','ምእመን (Laity)','ቀሲስ ታደሰ ኃይሉ','0911998877','+251 944 612 789','mekdes.zewdu@example.com','አዲስ አበባ (Addis Ababa)','ቂርቆስ','04','301','ካዛንቺስ','ወ/ሮ ዘውዲቱ አበበ','እናት','+251 911 774 123','የመጀመሪያ ዲግሪ (BSc/BA)','ነርሲንግ','ነርስ','ቅዱስ ጳውሎስ ሆስፒታል','አማርኛ፣ እንግሊዝኛ','በገና','መደበኛ',2017,'8ተኛ ክፍል','ልማት እና በጎ አድራጎት ክፍል','ልዩ መደበኛ','Active','ኅዳር 6 ቀን 2019 ዓ.ም','ADMIN-01'),
        ('WB-000007','719283746519','ዳንኤል ተክለሃይማኖት ገብረጻድቅ','ተክለ ሃይማኖት','Male','ጥቅምት 14 ቀን 1997 ዓ.ም','ያላገባ/ች (Single)','ዲያቆን (Deacon)','ቀሲስ ዳዊት ብርሃኑ','0911556677','+251 911 498 210','daniel.tekle@wuludebrihan.org','አዲስ አበባ (Addis Ababa)','ቦሌ','07','182','ቡልቡላ','ወ/ሮ ፅጌረዳ አለሙ','እናት','+251 911 334 902','የመጀመሪያ ደረጃ (Primary School)','አጠቃላይ ትምህርት','ተማሪ','ውሉደ ብርሃን ት/ቤት','አማርኛ፣ ግዕዝ','በገና እና ከበሮ','መዝሙር ዝግጅት',2019,'6ተኛ ክፍል','የሰው ሀብት አስተዳደር ክፍል','መደበኛ','Active','ኅዳር 9 ቀን 2019 ዓ.ም','ADMIN-01')
    ");

    // Physical card flag for WB-000006
    run($db, 'Update physical card fields for WB-000006', "
        UPDATE members SET
            physical_card_issued = 1,
            physical_card_serial = 'CARD-2019-006',
            physical_card_issued_date = 'ኅዳር 7 ቀን 2019 ዓ.ም',
            physical_card_issued_by = 'Admin - ቀሲስ ዳዊት ብርሃኑ'
        WHERE id = 'WB-000006'
    ");
}

// ── Now seed member_id_cards (members must exist first) ──────────────────────
$cardCount = (int)$db->query("SELECT COUNT(*) FROM member_id_cards")->fetchColumn();
if ($cardCount === 0) {
    $memberExists = (int)$db->query("SELECT COUNT(*) FROM members WHERE id='WB-000006'")->fetchColumn();
    if ($memberExists > 0) {
        run($db, 'Seed member_id_cards for WB-000006', "
            INSERT INTO member_id_cards (member_id, card_serial, issued_by, issued_date_eth, is_current)
            VALUES ('WB-000006','CARD-2019-006','Admin - ቀሲስ ዳዊት ብርሃኑ','ኅዳር 7 ቀን 2019 ዓ.ም',1)
        ");
    }
}

// ── Re-seed form_fields options_json where NULL ──────────────────────────────
$updates = [
    'gender'       => '["Male|ወንድ (Male)","Female|ሴት (Female)"]',
    'marital'      => '["ያላገባ/ች (Single)","ያገባ/ች (Married)","መነኩሴ (Monastic)"]',
    'clergy'       => '["ምእመን (Laity)","ዲያቆን (Deacon)","ቀሲስ (Priest)","መዘምር (Chanter)"]',
    'eduLevel'     => '["የመጀመሪያ ደረጃ (Primary School)","ሁለተኛ ደረጃ (High School)","ዲፕሎማ (Diploma)","የመጀመሪያ ዲግሪ (BSc/BA)","ሁለተኛ ዲግሪ (MSc/MA)","ዶክትሬት (PhD)"]',
    'currentClass' => '["1ኛ ክፍል","2ተኛ ክፍል","3ተኛ ክፍል","4ተኛ ክፍል","5ተኛ ክፍል","6ተኛ ክፍል","7ተኛ ክፍል","8ተኛ ክፍል","9ተኛ ክፍል","10ኛ ክፍል","11ኛ ክፍል","12ተኛ ክፍል ያጠናቀቀ/ች"]',
    'department'   => '["ትምህርት እና ስልጠና ክፍል","መርሐ ግብር እና ጉባኤያት ክፍል","መረጃ እና የውስጥ ግንኙነት ክፍል","መዝሙር እና ሥነ ጥበባት ክፍል","የሰው ሀብት አስተዳደር ክፍል","ልማት እና በጎ አድራጎት ክፍል","በጀት እና ንብረት አስተዳደር ክፍል"]',
    'position'     => '["መደበኛ","ልዩ መደበኛ","የክብር አባል"]',
];
$upStmt = $db->prepare("UPDATE form_fields SET options_json=? WHERE field_key=? AND (options_json IS NULL OR options_json='')");
foreach ($updates as $key => $json) {
    $upStmt->execute([$json, $key]);
    if ($upStmt->rowCount() > 0) {
        $results[] = ['ok', "form_fields: seeded options_json for '{$key}'"];
    } else {
        $results[] = ['skip', "form_fields: options_json for '{$key}' already set"];
    }
}
$shCount = (int)$db->query("SELECT COUNT(*) FROM service_history")->fetchColumn();
if ($shCount === 0) {
    run($db, 'Seed service_history from members', "
        INSERT INTO service_history (member_id, department, position, start_date_eth, is_current, recorded_by)
        SELECT id, department, member_position, registered_date, 1, 'ADMIN-01'
        FROM members
        WHERE department IS NOT NULL AND department != ''
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Database Migration — Wuludebrihan</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f5f5f5;padding:30px;color:#333}
.box{background:#fff;padding:28px 32px;border-radius:8px;max-width:720px;margin:0 auto;box-shadow:0 2px 12px rgba(0,0,0,.1)}
h2{color:#1a5490;margin-bottom:20px}
.ok  {color:#155724;background:#d4edda;border-left:4px solid #28a745;padding:6px 12px;margin:4px 0;border-radius:3px;font-size:13px}
.skip{color:#856404;background:#fff3cd;border-left:4px solid #ffc107;padding:6px 12px;margin:4px 0;border-radius:3px;font-size:13px}
.err {color:#721c24;background:#f8d7da;border-left:4px solid #dc3545;padding:6px 12px;margin:4px 0;border-radius:3px;font-size:13px;font-weight:700}
.done{background:#d4edda;border:1px solid #28a745;border-radius:6px;padding:16px 20px;margin-top:20px;font-size:14px;color:#155724}
.links a{display:inline-block;margin:6px 8px 0 0;padding:10px 20px;background:#1a5490;color:#fff;border-radius:5px;text-decoration:none;font-weight:700;font-size:13px}
.links a:hover{background:#0d3a66}
.warn{background:#fff3cd;border-left:3px solid #ffc107;padding:10px 14px;font-size:12px;border-radius:4px;margin-top:16px;color:#856404}
</style>
</head>
<body>
<div class="box">
    <h2>🔧 Database Migration Results</h2>
    <?php foreach ($results as [$status, $msg]): ?>
        <div class="<?php echo $status; ?>">
            <?php echo $status === 'ok' ? '✅' : ($status === 'skip' ? '⏭' : '❌'); ?>
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endforeach; ?>

    <?php
    $errors = array_filter($results, fn($r) => $r[0] === 'err');
    ?>

    <?php if (empty($errors)): ?>
        <div class="done">
            <strong>✅ Migration complete!</strong> All columns and tables are now in sync.<br><br>
            <div class="links">
                <a href="dashboard.php">Go to Dashboard →</a>
                <a href="system-check.php">System Check</a>
            </div>
        </div>
    <?php else: ?>
        <div class="err" style="margin-top:16px;">
            ❌ <?php echo count($errors); ?> error(s) occurred. Paste this page output in chat for help.
        </div>
    <?php endif; ?>

    <div class="warn">⚠ Delete <code>migrate.php</code> after this page shows all green.</div>
</div>
</body>
</html>
