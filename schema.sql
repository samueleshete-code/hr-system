-- ============================================================================
-- WULUDEBRIHAN SUNDAY SCHOOL MANAGEMENT SYSTEM
-- Complete MySQL Database Schema — v2 (Phase 5 Clean Rewrite)
-- Generated: November 2026
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS wuludebrihan_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE wuludebrihan_db;

-- ============================================================================
-- 1. SYSTEM SETTINGS & BRANDING
-- ============================================================================
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    org_name_am VARCHAR(255) NOT NULL DEFAULT 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት',
    org_name_en VARCHAR(255) NOT NULL DEFAULT 'Wuludebrihan Sunday School',
    parish_name VARCHAR(255) DEFAULT 'የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተ ክርስቲያን',
    id_prefix VARCHAR(10) NOT NULL DEFAULT 'WB-',
    id_validity VARCHAR(100) DEFAULT '2019 - 2021 ዓ.ም',
    default_lang ENUM('am', 'en') DEFAULT 'am',
    default_city VARCHAR(150) DEFAULT 'አዲስ አበባ (Addis Ababa)',
    theme_accent VARCHAR(50) DEFAULT 'classic',
    id_back_notice LONGTEXT,
    mask_fayda TINYINT(1) NOT NULL DEFAULT 1,
    show_qr_on_id TINYINT(1) NOT NULL DEFAULT 1,
    show_blood_on_id TINYINT(1) NOT NULL DEFAULT 0,
    logo_filename VARCHAR(255) DEFAULT NULL,
    stamp_filename VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. ADMINISTRATOR ACCOUNT
-- ============================================================================
CREATE TABLE IF NOT EXISTS admin_accounts (
    id VARCHAR(50) PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    title VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. HR OFFICERS
-- ============================================================================
CREATE TABLE IF NOT EXISTS hr_officers (
    id VARCHAR(50) PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    department VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) UNIQUE DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. HR PERMISSIONS MATRIX (per-officer, per-permission)
-- FIXED: composite unique key instead of global permission_key unique
-- ============================================================================
CREATE TABLE IF NOT EXISTS hr_permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    hr_officer_id VARCHAR(50) NOT NULL,
    permission_key VARCHAR(100) NOT NULL,
    permission_label_am VARCHAR(255) DEFAULT NULL,
    permission_label_en VARCHAR(255) DEFAULT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_hr_permission (hr_officer_id, permission_key),
    FOREIGN KEY (hr_officer_id) REFERENCES hr_officers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. DYNAMIC FORM FIELDS CONFIGURATION
-- ============================================================================
CREATE TABLE IF NOT EXISTS form_fields (
    id INT PRIMARY KEY AUTO_INCREMENT,
    field_key VARCHAR(100) NOT NULL UNIQUE,
    section ENUM('personal','address','education','sundayschool') NOT NULL DEFAULT 'personal',
    label_am VARCHAR(255) DEFAULT NULL,
    label_en VARCHAR(255) DEFAULT NULL,
    field_type VARCHAR(50) NOT NULL DEFAULT 'text',
    options_json LONGTEXT DEFAULT NULL COMMENT 'JSON array of options for select fields',
    placeholder VARCHAR(255) DEFAULT NULL,
    default_value VARCHAR(255) DEFAULT NULL,
    col_span VARCHAR(20) NOT NULL DEFAULT 'col-md-4',
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    show_in_table TINYINT(1) NOT NULL DEFAULT 0,
    is_sensitive TINYINT(1) NOT NULL DEFAULT 0,
    is_core TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Core fields cannot be deleted',
    is_masked TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. MEMBERS (CORE TABLE)
-- ============================================================================
CREATE TABLE IF NOT EXISTS members (
    id VARCHAR(50) PRIMARY KEY,

    -- Section 1: Personal Information
    fayda_id VARCHAR(255) DEFAULT NULL COMMENT 'Encrypted Fayda national ID',
    full_name VARCHAR(255) NOT NULL,
    christian_name VARCHAR(255) DEFAULT NULL,
    gender ENUM('Male','Female') DEFAULT NULL,
    dob_eth VARCHAR(100) DEFAULT NULL COMMENT 'Ethiopian date as entered',
    dob_gregorian DATE DEFAULT NULL COMMENT 'Converted Gregorian date if provided',
    marital_status VARCHAR(100) DEFAULT NULL,
    clergy_rank VARCHAR(100) DEFAULT NULL,
    confessor_name VARCHAR(255) DEFAULT NULL,
    confessor_phone VARCHAR(30) DEFAULT NULL,

    -- Section 2: Address & Contact
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(255) DEFAULT NULL,
    city VARCHAR(150) DEFAULT NULL,
    sub_city VARCHAR(150) DEFAULT NULL,
    woreda VARCHAR(50) DEFAULT NULL,
    house_no VARCHAR(50) DEFAULT NULL,
    kebele VARCHAR(100) DEFAULT NULL,
    emerg_contact_name VARCHAR(255) DEFAULT NULL,
    emerg_contact_relation VARCHAR(100) DEFAULT NULL,
    emerg_contact_phone VARCHAR(30) DEFAULT NULL,

    -- Section 3: Education & Employment
    education_level VARCHAR(150) DEFAULT NULL,
    field_of_study VARCHAR(150) DEFAULT NULL,
    profession VARCHAR(150) DEFAULT NULL,
    workplace VARCHAR(255) DEFAULT NULL,
    languages VARCHAR(255) DEFAULT NULL,
    music_skills VARCHAR(255) DEFAULT NULL,
    art_skills VARCHAR(255) DEFAULT NULL,

    -- Section 4: Sunday School Info
    join_year INT DEFAULT NULL,
    current_class VARCHAR(100) DEFAULT NULL,
    class_change_date VARCHAR(100) DEFAULT NULL COMMENT 'Ethiopian date of last annual class upgrade',
    class_change_date_gc DATE DEFAULT NULL COMMENT 'Gregorian date of last annual class upgrade',
    graduation_date VARCHAR(100) DEFAULT NULL COMMENT 'Ethiopian graduation date',
    graduation_date_gc DATE DEFAULT NULL COMMENT 'Gregorian graduation date',
    department VARCHAR(255) DEFAULT NULL,
    department_change_date VARCHAR(100) DEFAULT NULL COMMENT 'Ethiopian date of last 3-year department change',
    department_change_date_gc DATE DEFAULT NULL COMMENT 'Gregorian date of last 3-year department change',
    member_position VARCHAR(100) DEFAULT 'መደበኛ',
    blood_type VARCHAR(10) DEFAULT NULL,

    -- Physical ID Card (denormalised for quick display; full history in member_id_cards)
    physical_card_issued TINYINT(1) NOT NULL DEFAULT 0,
    physical_card_serial VARCHAR(100) DEFAULT NULL,
    physical_card_issued_date VARCHAR(100) DEFAULT NULL,
    physical_card_issued_by VARCHAR(255) DEFAULT NULL,

    -- Status & Files
    status ENUM('Active','Inactive','Archived') NOT NULL DEFAULT 'Active',
    photo_filename VARCHAR(255) DEFAULT NULL,
    photo_path VARCHAR(500) DEFAULT NULL,

    -- Audit fields
    registered_by VARCHAR(100) DEFAULT NULL,
    registered_date VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_phone (phone),
    INDEX idx_department (department),
    INDEX idx_status (status),
    INDEX idx_current_class (current_class),
    INDEX idx_gender (gender),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. MEMBER CUSTOM FIELD VALUES (for configurable form fields)
-- ============================================================================
CREATE TABLE IF NOT EXISTS member_custom_field_values (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(50) NOT NULL,
    field_key VARCHAR(100) NOT NULL,
    field_value LONGTEXT DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_member_field (member_id, field_key),
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. MEMBER SERVICE HISTORY
-- ============================================================================
CREATE TABLE IF NOT EXISTS service_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(50) NOT NULL,
    department VARCHAR(255) DEFAULT NULL,
    position VARCHAR(100) DEFAULT NULL,
    start_date_eth VARCHAR(100) DEFAULT NULL,
    end_date_eth VARCHAR(100) DEFAULT NULL COMMENT 'NULL means current',
    notes TEXT DEFAULT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    recorded_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_member_id (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8B. MEMBER CLASS PROGRESSION HISTORY (Annual Class Upgrades)
-- ============================================================================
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. MEMBER DOCUMENTS & UPLOADS
-- ============================================================================
CREATE TABLE IF NOT EXISTS member_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(50) NOT NULL,
    document_type VARCHAR(100) DEFAULT NULL COMMENT 'e.g. photo, registration_form, certificate',
    file_name VARCHAR(255) DEFAULT NULL COMMENT 'Internal storage filename',
    file_path VARCHAR(500) DEFAULT NULL COMMENT 'Full path in private storage',
    original_filename VARCHAR(255) DEFAULT NULL,
    file_size INT DEFAULT NULL COMMENT 'bytes',
    mime_type VARCHAR(100) DEFAULT NULL,
    uploaded_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_member_id (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. MEMBER ID CARD ISSUANCE HISTORY
-- ============================================================================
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. SENSITIVE CHANGE REQUESTS (APPROVAL WORKFLOW)
-- ============================================================================
CREATE TABLE IF NOT EXISTS sensitive_change_requests (
    id VARCHAR(50) PRIMARY KEY,
    member_id VARCHAR(50) NOT NULL,
    field_key VARCHAR(100) DEFAULT NULL,
    field_label_am VARCHAR(255) DEFAULT NULL,
    field_label_en VARCHAR(255) DEFAULT NULL,
    old_value LONGTEXT DEFAULT NULL,
    new_value LONGTEXT NOT NULL,
    reason LONGTEXT NOT NULL,
    requested_by VARCHAR(100) NOT NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
    reviewed_by VARCHAR(100) DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    review_note TEXT DEFAULT NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_member_id (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. LEAVE REQUESTS
-- ============================================================================
CREATE TABLE IF NOT EXISTS leave_requests (
    id VARCHAR(50) PRIMARY KEY,
    member_id VARCHAR(50) NOT NULL,
    member_name VARCHAR(255) DEFAULT NULL,
    department VARCHAR(255) DEFAULT NULL,
    leave_type VARCHAR(150) NOT NULL,
    start_date_eth VARCHAR(100) DEFAULT NULL,
    end_date_eth VARCHAR(100) DEFAULT NULL,
    num_days INT DEFAULT NULL,
    reason LONGTEXT NOT NULL,
    submitted_by VARCHAR(100) NOT NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
    reviewed_by VARCHAR(100) DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    review_note TEXT DEFAULT NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_member_id (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 13. ATTENDANCE SESSIONS
-- ============================================================================
CREATE TABLE IF NOT EXISTS attendance_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_date_eth VARCHAR(100) DEFAULT NULL,
    session_date DATE DEFAULT NULL,
    department VARCHAR(255) DEFAULT NULL COMMENT 'NULL = all departments',
    session_type VARCHAR(100) NOT NULL DEFAULT 'Sunday Service',
    created_by VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session_date (session_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 14. ATTENDANCE RECORDS
-- ============================================================================
CREATE TABLE IF NOT EXISTS attendance_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT DEFAULT NULL,
    member_id VARCHAR(50) NOT NULL,
    attendance_date_eth VARCHAR(100) DEFAULT NULL,
    attendance_date DATE DEFAULT NULL,
    status ENUM('Present','Absent','Late','Excused') NOT NULL DEFAULT 'Present',
    recorded_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_session_member (session_id, member_id),
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES attendance_sessions(id) ON DELETE SET NULL,
    INDEX idx_member_id (member_id),
    INDEX idx_attendance_date (attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 15. NOTIFICATIONS
-- ============================================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type VARCHAR(100) NOT NULL COMMENT 'leave_request, sensitive_change, etc.',
    title VARCHAR(255) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    reference_id VARCHAR(100) DEFAULT NULL COMMENT 'ID of the related record',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_is_read (is_read),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 16. IMMUTABLE AUDIT LOG
-- ============================================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    timestamp_ec VARCHAR(100) DEFAULT NULL,
    actor_id VARCHAR(100) DEFAULT NULL,
    actor_name VARCHAR(255) DEFAULT NULL,
    actor_role VARCHAR(50) DEFAULT NULL,
    action_type VARCHAR(100) NOT NULL,
    action_details LONGTEXT DEFAULT NULL,
    reference_id VARCHAR(100) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action_type (action_type),
    INDEX idx_actor_id (actor_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- DEFAULT DATA
-- ============================================================================

-- System Settings (from JSON backup)
INSERT INTO system_settings (
    org_name_am, org_name_en, parish_name,
    id_prefix, id_validity, default_lang, default_city,
    id_back_notice, mask_fayda, show_qr_on_id, show_blood_on_id
) VALUES (
    'ውሉደ ብርሃን ሰንበት ትምህርት ቤት',
    'Wuludebrihan Sunday School',
    'የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተ ክርስቲያን',
    'WB-',
    '2019 - 2021 ዓ.ም',
    'am',
    'አዲስ አበባ (Addis Ababa)',
    'ይህ መታወቂያ የውሉደ ብርሃን ሰንበት ትምህርት ቤት ንብረት ነው። ቢጠፋ በአቅራቢያዎ ለሚገኝ የሰንበት ት/ቤት ጽ/ቤት ወይም ከታች በተጠቀሰው ስልክ ያሳውቁ።',
    1, 1, 0
);

-- ============================================================================
-- FORM FIELDS SEED (all 31 fields from JSON backup)
-- ============================================================================
INSERT INTO form_fields (field_key, section, label_am, label_en, field_type, options_json, placeholder, default_value, col_span, is_required, show_in_table, is_sensitive, is_core, is_masked, display_order) VALUES

-- Personal section
('id',            'personal', 'የአባል መለያ ቁጥር',          'Unique Member ID',              'readonly_id', NULL, NULL, NULL, 'col-md-3', 1, 1, 0, 1, 0, 1),
('faydaId',       'personal', 'የፋይዳ መለያ ቁጥር',           'Fayda National ID',             'text',        NULL, '12-digit FAN', NULL, 'col-md-3', 0, 1, 1, 0, 1, 2),
('fullName',      'personal', 'ሙሉ ስም እስከ አያት',           'Full Name (Up to Grandfather)',  'text',        NULL, 'ምሳሌ፡ ዲያቆን ዮሐንስ ተስፋዬ ገብረማርያም', NULL, 'col-md-6', 1, 1, 1, 1, 0, 3),
('christianName', 'personal', 'የክርስትና ስም',               'Christian Name',                 'text',        NULL, 'ምሳሌ፡ ወልደ ገብርኤል', NULL, 'col-md-4', 1, 0, 0, 0, 0, 4),
('gender',        'personal', 'ጾታ',                       'Gender',                         'select',      '["Male|ወንድ (Male)","Female|ሴት (Female)"]', NULL, NULL, 'col-md-2', 1, 1, 0, 1, 0, 5),
('dobEth',        'personal', 'የትውልድ ቀን (ኢ.ዓ)',           'Date of Birth (Ethiopian)',      'eth_dob',     NULL, NULL, NULL, 'col-md-6', 1, 0, 1, 1, 0, 6),
('marital',       'personal', 'የጋብቻ ሁኔታ',                 'Marital Status',                 'select',      '["ያላገባ/ች (Single)","ያገባ/ች (Married)","መነኩሴ (Monastic)"]', NULL, NULL, 'col-md-3', 0, 0, 0, 0, 0, 7),
('clergy',        'personal', 'የክህነት ደረጃ',                'Clergy Rank',                    'select',      '["ምእመን (Laity)","ዲያቆን (Deacon)","ቀሲስ (Priest)","መዘምር (Chanter)"]', NULL, NULL, 'col-md-3', 0, 0, 0, 0, 0, 8),
('confessor',     'personal', 'የንስሐ አባት ስም',              'Confessor\'s Name',              'text',        NULL, 'መልአከ ሰላም አባ...', NULL, 'col-md-3', 0, 0, 0, 0, 0, 9),
('confessorPhone','personal', 'የንስሐ አባት ስልክ',             'Confessor\'s Phone',             'tel',         NULL, '0911...', NULL, 'col-md-3', 0, 0, 0, 0, 0, 10),

-- Address section
('phone',         'address',  'የግል ስልክ ቁጥር',             'Personal Phone Number',          'tel',         NULL, '+251 9...', NULL, 'col-md-6', 1, 1, 0, 1, 0, 20),
('email',         'address',  'ኢሜይል',                     'Email Address',                  'email',       NULL, 'name@example.com', NULL, 'col-md-6', 0, 0, 0, 0, 0, 21),
('city',          'address',  'ከተማ',                       'City',                           'text',        NULL, NULL, 'አዲስ አበባ (Addis Ababa)', 'col-md-3', 0, 0, 0, 0, 0, 22),
('subcity',       'address',  'ክፍለ ከተማ',                   'Sub-city',                       'text',        NULL, 'ቦሌ / የካ / አራዳ...', NULL, 'col-md-3', 0, 0, 0, 0, 0, 23),
('woreda',        'address',  'ወረዳ',                       'Woreda',                         'text',        NULL, '04', NULL, 'col-md-2', 0, 0, 0, 0, 0, 24),
('houseNo',       'address',  'የቤት ቁጥር',                   'House Number',                   'text',        NULL, 'አዲስ / 124', NULL, 'col-md-2', 0, 0, 0, 0, 0, 25),
('kebele',        'address',  'ልዩ ቦታ / ቀበሌ',               'Kebele / Local Name',            'text',        NULL, 'ሰሚት / ካዛንቺስ', NULL, 'col-md-2', 0, 0, 0, 0, 0, 26),
('emergName',     'address',  'የአደጋ ጊዜ ተጠሪ ስም',            'Emergency Contact Name',         'text',        NULL, NULL, NULL, 'col-md-4', 1, 0, 0, 0, 0, 27),
('emergRel',      'address',  'ዝምድና',                      'Relationship',                   'text',        NULL, 'ወላጅ / ወንድም / እህት', NULL, 'col-md-4', 0, 0, 0, 0, 0, 28),
('emergPhone',    'address',  'የተጠሪ ስልክ ቁጥር',              'Emergency Contact Phone',        'tel',         NULL, NULL, NULL, 'col-md-4', 1, 0, 0, 0, 0, 29),

-- Education section
('eduLevel',      'education','የትምህርት ደረጃ',               'Education Level',                'select',      '["የመጀመሪያ ደረጃ (Primary School)","ሁለተኛ ደረጃ (High School)","ዲፕሎማ (Diploma)","የመጀመሪያ ዲግሪ (BSc/BA)","ሁለተኛ ዲግሪ (MSc/MA)","ዶክትሬት (PhD)"]', NULL, NULL, 'col-md-3', 0, 0, 0, 0, 0, 30),
('fieldOfStudy',  'education','የትምህርት መስክ',               'Field of Study',                 'text',        NULL, 'ሶፍትዌር ምህንድስና / አካውንቲንግ', NULL, 'col-md-3', 0, 0, 0, 0, 0, 31),
('profession',    'education','ሙያ',                        'Profession',                     'text',        NULL, 'መምህር / መሐንዲስ / ተማሪ', NULL, 'col-md-3', 0, 0, 0, 0, 0, 32),
('workplace',     'education','የመሥሪያ ቤት / ትምህርት ቤት ስም',   'Workplace / Institution',        'text',        NULL, NULL, NULL, 'col-md-3', 0, 0, 0, 0, 0, 33),
('languages',     'education','የሚችሏቸው ቋንቋዎች',              'Spoken Languages',               'text',        NULL, NULL, 'አማርኛ፣ ግዕዝ፣ እንግሊዝኛ', 'col-md-4', 0, 0, 0, 0, 0, 34),
('musicSkills',   'education','የዜማ እና መሣሪያ ክህሎት',          'Music & Liturgical Skills',      'text',        NULL, 'በገና፣ መሰንቆ፣ ከበሮ፣ ጽናጽል...', NULL, 'col-md-4', 0, 0, 0, 0, 0, 35),
('artSkills',     'education','የኪነ-ጥበብ ተሰጥኦ',               'Artistic Abilities',             'text',        NULL, 'ሥነ-ጽሑፍ፣ ሥዕል፣ ድራማ...', NULL, 'col-md-4', 0, 0, 0, 0, 0, 36),

-- Sunday School section
('joinYear',      'sundayschool','የገቡበት ዓ.ም',              'Joining Year (E.C.)',            'number',      NULL, NULL, '2019', 'col-md-2', 0, 0, 0, 0, 0, 40),
('currentClass',  'sundayschool','የአሁኑ የትምህርት ክፍል',         'Current Grade Level',           'select',      '["1ኛ ክፍል","2ተኛ ክፍል","3ተኛ ክፍል","4ተኛ ክፍል","5ተኛ ክፍል","6ተኛ ክፍል","7ተኛ ክፍል","8ተኛ ክፍል","9ተኛ ክፍል","10ኛ ክፍል","11ኛ ክፍል","12ተኛ ክፍል ያጠናቀቀ/ች"]', NULL, NULL, 'col-md-3', 1, 1, 0, 1, 0, 41),
('department',    'sundayschool','የአገልግሎት ክፍል',             'Service Department',             'select',      '["ትምህርት እና ስልጠና ክፍል","መርሐ ግብር እና ጉባኤያት ክፍል","መረጃ እና የውስጥ ግንኙነት ክፍል","መዝሙር እና ሥነ ጥበባት ክፍል","የሰው ሀብት አስተዳደር ክፍል","ልማት እና በጎ አድራጎት ክፍል","በጀት እና ንብረት አስተዳደር ክፍል"]', NULL, NULL, 'col-md-4', 1, 1, 0, 1, 0, 42),
('position',      'sundayschool','የአባል ሁኔታ',                'Member Status',                  'select',      '["መደበኛ","ልዩ መደበኛ","የክብር አባል"]', NULL, 'መደበኛ', 'col-md-3', 1, 1, 0, 0, 0, 43);

-- ============================================================================
-- MEMBER SEED DATA (7 real records from JSON backup)
-- NOTE: Fayda IDs stored as plain text here — in production the application
--       encrypts them on insert. These are seeded for initial setup only.
-- ============================================================================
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
(
    'WB-000001','492810483921',
    'ዲያቆን ዮሐንስ ተስፋዬ ገብረማርያም','ወልደ ገብርኤል','Male',
    'መስከረም 14 ቀን 1994 ዓ.ም','ያላገባ/ች (Single)',
    'ዲያቆን (Deacon)','መልአከ ሰላም አባ ገብረሕይወት','0911223344',
    '+251 911 245 890','yohannes.tesfaye@wuludebrihan.org',
    'አዲስ አበባ (Addis Ababa)','የካ','08','412','ኮተቤ',
    'ወ/ሮ አስቴር ካሳ','እናት','+251 911 602 114',
    'የመጀመሪያ ዲግሪ (BSc/BA)','ሲቪል ምህንድስና','ሲቪል መሐንዲስ','የኢትዮጵያ ኮንስትራክሽን ሥራዎች',
    'አማርኛ፣ ግዕዝ፣ እንግሊዝኛ','በገና፣ ከበሮ እና ጽናጽል','ሥነ-ጽሑፍ',
    2012,'12ተኛ ክፍል ያጠናቀቀ/ች','መዝሙር እና ሥነ ጥበባት ክፍል','መደበኛ',
    'Active','ጥቅምት 3 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000002','837492019482',
    'ቅድስት አለማየሁ ወልደሰንበት','ወለተ ማርያም','Female',
    'የካቲት 21 ቀን 1996 ዓ.ም','ያላገባ/ች (Single)',
    'ምእመን (Laity)','ቀሲስ ታደሰ ኃይሉ','0911998877',
    '+251 922 839 102','kidist.alemayehu@example.com',
    'አዲስ አበባ (Addis Ababa)','ቦሌ','03','109','ገርጂ',
    'አቶ አለማየሁ ወልደሰንበት','አባት','+251 911 441 908',
    'ሁለተኛ ዲግሪ (MSc/MA)','አካውንቲንግ እና ፋይናንስ','ሲኒየር ኦዲተር','የኢትዮጵያ ንግድ ባንክ',
    'አማርኛ፣ እንግሊዝኛ፣ ትግርኛ','መሰንቆ','የመዝሙር ዝግጅት',
    2014,'12ተኛ ክፍል ያጠናቀቀ/ች','በጀት እና ንብረት አስተዳደር ክፍል','ልዩ መደበኛ',
    'Active','ጥቅምት 10 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000003','619203847561',
    'ብርሃኑ መኮንን ደስታ','ገብረ ሚካኤል','Male',
    'ግንቦት 12 ቀን 1992 ዓ.ም','ያገባ/ች (Married)',
    'መዘምር (Chanter)','አባ ጳውሎስ ዘደብረ ሊባኖስ','0912334455',
    '+251 913 774 320','birhanu.mekonnen@example.com',
    'አዲስ አበባ (Addis Ababa)','አራዳ','05','88','ፒያሳ',
    'ወ/ሮ ትዕግስት ታምራት','ባለቤት','+251 912 330 891',
    'የመጀመሪያ ዲግሪ (BSc/BA)','የኢትዮጵያ ቋንቋዎችና ሥነ-ጽሑፍ','መምህር','ዳግማዊ ምኒልክ መሰናዶ ት/ቤት',
    'አማርኛ፣ ግዕዝ፣ ኦሮምኛ','ቅኔ እና ዜማ','ድራማና ሥነ-ጽሑፍ',
    2010,'12ተኛ ክፍል ያጠናቀቀ/ች','ትምህርት እና ስልጠና ክፍል','የክብር አባል',
    'Active','ጥቅምት 18 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000004','748392015647',
    'ሰላማዊት ጌታቸው አበበ','ወለተ ኪዳን','Female',
    'ኅዳር 29 ቀን 1998 ዓ.ም','ያላገባ/ች (Single)',
    'ምእመን (Laity)','ቀሲስ ዳዊት ብርሃኑ','0911556677',
    '+251 930 118 452','selamawit.g@example.com',
    'አዲስ አበባ (Addis Ababa)','ለሚ ኩራ','09','215','ሰሚት',
    'ወ/ሮ ሙሉነሽ በላይ','እናት','+251 911 892 340',
    'የመጀመሪያ ዲግሪ (BSc/BA)','ኮምፒውተር ሳይንስ','ሶፍትዌር ዴቨሎፐር','አይቲ ፓርክ',
    'አማርኛ፣ እንግሊዝኛ','በገና','ግራፊክ ዲዛይን፣ ሥዕል',
    2016,'11ኛ ክፍል','መረጃ እና የውስጥ ግንኙነት ክፍል','መደበኛ',
    'Active','ኅዳር 1 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000005','302918475610',
    'ታምራት ኃይለማርያም ካሳ','ኃይለ ጊዮርጊስ','Male',
    'ሐምሌ 7 ቀን 1995 ዓ.ም','ያላገባ/ች (Single)',
    'ምእመን (Laity)','መልአከ ሰላም አባ ገብረሕይወት','0911223344',
    '+251 918 552 091','tamirat.h@example.com',
    'አዲስ አበባ (Addis Ababa)','ጉለሌ','02','54','ሽሮ ሜዳ',
    'አቶ ኃይለማርያም ካሳ','አባት','+251 911 209 874',
    'ዲፕሎማ (Diploma)','ኤሌክትሪካል ቴክኖሎጂ','ቴክኒሻን','ኢትዮ ቴሌኮም',
    'አማርኛ','የድምፅ መሣሪያዎች ቁጥጥር','መደበኛ',
    2015,'10ኛ ክፍል','መርሐ ግብር እና ጉባኤያት ክፍል','መደበኛ',
    'Inactive','ኅዳር 4 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000006','958473625140',
    'መቅደስ ዘውዱ ታደሰ','አመተ ሥላሴ','Female',
    'ጳጉሜ 3 ቀን 1997 ዓ.ም','ያላገባ/ች (Single)',
    'ምእመን (Laity)','ቀሲስ ታደሰ ኃይሉ','0911998877',
    '+251 944 612 789','mekdes.zewdu@example.com',
    'አዲስ አበባ (Addis Ababa)','ቂርቆስ','04','301','ካዛንቺስ',
    'ወ/ሮ ዘውዲቱ አበበ','እናት','+251 911 774 123',
    'የመጀመሪያ ዲግሪ (BSc/BA)','ነርሲንግ','ነርስ','ቅዱስ ጳውሎስ ሆስፒታል',
    'አማርኛ፣ እንግሊዝኛ','በገና','መደበኛ',
    2017,'8ተኛ ክፍል','ልማት እና በጎ አድራጎት ክፍል','ልዩ መደበኛ',
    'Active','ኅዳር 6 ቀን 2019 ዓ.ም','ADMIN-01'
),
(
    'WB-000007','719283746519',
    'ዳንኤል ተክለሃይማኖት ገብረጻድቅ','ተክለ ሃይማኖት','Male',
    'ጥቅምት 14 ቀን 1997 ዓ.ም','ያላገባ/ች (Single)',
    'ዲያቆን (Deacon)','ቀሲስ ዳዊት ብርሃኑ','0911556677',
    '+251 911 498 210','daniel.tekle@wuludebrihan.org',
    'አዲስ አበባ (Addis Ababa)','ቦሌ','07','182','ቡልቡላ',
    'ወ/ሮ ፅጌረዳ አለሙ','እናት','+251 911 334 902',
    'የመጀመሪያ ደረጃ (Primary School)','አጠቃላይ ትምህርት','ተማሪ','ውሉደ ብርሃን ት/ቤት',
    'አማርኛ፣ ግዕዝ','በገና እና ከበሮ','መዝሙር ዝግጅት',
    2019,'6ተኛ ክፍል','የሰው ሀብት አስተዳደር ክፍል','መደበኛ',
    'Active','ኅዳር 9 ቀን 2019 ዓ.ም','ADMIN-01'
);

-- ID card record for WB-000006 (only member with issued card in backup)
INSERT INTO member_id_cards (member_id, card_serial, issued_by, issued_date_eth, is_current)
VALUES ('WB-000006', 'CARD-2019-006', 'Admin - ቀሲስ ዳዊት ብርሃኑ', 'ኅዳር 7 ቀን 2019 ዓ.ም', 1);

UPDATE members SET
    physical_card_issued = 1,
    physical_card_serial = 'CARD-2019-006',
    physical_card_issued_date = 'ኅዳር 7 ቀን 2019 ዓ.ም',
    physical_card_issued_by = 'Admin - ቀሲስ ዳዊት ብርሃኑ'
WHERE id = 'WB-000006';

-- Service history for existing members
INSERT INTO service_history (member_id, department, position, start_date_eth, end_date_eth, is_current, recorded_by) VALUES
('WB-000001', 'መዝሙር እና ሥነ ጥበባት ክፍል', 'መደበኛ አባልና ዲያቆን', 'መስከረም 1 ቀን 2017 ዓ.ም', NULL, 1, 'ADMIN-01'),
('WB-000002', 'በጀት እና ንብረት አስተዳደር ክፍል', 'ልዩ መደበኛ — ሲኒየር ኦዲተር', 'ጥቅምት 1 ቀን 2017 ዓ.ም', NULL, 1, 'ADMIN-01'),
('WB-000003', 'ትምህርት እና ስልጠና ክፍል', 'የክብር አባል — መዘምር', 'ጥቅምት 1 ቀን 2015 ዓ.ም', NULL, 1, 'ADMIN-01'),
('WB-000004', 'መረጃ እና የውስጥ ግንኙነት ክፍል', 'ሶፍትዌር ዴቨሎፐር', 'ሐምሌ 1 ቀን 2016 ዓ.ም', NULL, 1, 'ADMIN-01'),
('WB-000006', 'ልማት እና በጎ አድራጎት ክፍል', 'ልዩ መደበኛ — ነርስ', 'ጥቅምት 1 ቀን 2017 ዓ.ም', NULL, 1, 'ADMIN-01'),
('WB-000007', 'የሰው ሀብት አስተዳደር ክፍል', 'ተማሪ አባል', 'ሰኔ 1 ቀን 2019 ዓ.ም', NULL, 1, 'ADMIN-01');

-- HR Officers (from JSON backup — no passwords; use setup to assign passwords)
INSERT INTO admin_accounts (id, full_name, phone, title, email, password_hash) VALUES
('ADMIN-01', 'samuel eshete', '0991849032', 'Administrator', 'admin@wuludebrihan.org', '$2y$10$U7v0p2169BqHauFz7eE69.45sL55gT2MsmzR9Z3yq6xK9eWc3uW8K')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`), `phone` = VALUES(`phone`), `title` = VALUES(`title`), `email` = VALUES(`email`), `password_hash` = VALUES(`password_hash`);

INSERT INTO hr_officers (id, full_name, phone, department, status, created_by) VALUES
('HR-001', 'ቤተልሔም አሰፋ',  '+251 912 345 678', 'የአባላት መዝገብ እና HR ባለሙያ',       'Active', 'ADMIN-01'),
('HR-002', 'ሳሙኤል ታደሰ',   '+251 911 789 012', 'የመገኘት እና መረጃ ክትትል HR', 'Active', 'ADMIN-01');

-- Default permissions for both HR officers (all disabled; admin enables as needed)
INSERT INTO hr_permissions (hr_officer_id, permission_key, permission_label_am, permission_label_en, enabled) VALUES
('HR-001','members.view',      'አባላትን ማየት',              'View Members',              1),
('HR-001','members.create',    'አዲስ አባል መዝገብ',           'Register Members',          1),
('HR-001','members.edit',      'የአባል መረጃ ማስተካከል',        'Edit Member Info',          0),
('HR-001','members.archive',   'አባልን ማስወገድ',             'Archive Members',           0),
('HR-001','members.export',    'ሪፖርት ማውጣት',             'Export Reports',            0),
('HR-001','leaves.view',       'ፈቃዶችን ማየት',              'View Leave Requests',       1),
('HR-001','leaves.approve',    'ፈቃዶችን ማጽደቅ',            'Approve Leave Requests',    0),
('HR-001','documents.upload',  'ሰነዶች መጫን',               'Upload Documents',          1),
('HR-001','documents.download','ሰነዶች ማውረድ',              'Download Documents',        1),
('HR-001','reports.view',      'ሪፖርቶችን ማየት',             'View Reports',              1),
('HR-001','reports.export',    'ሪፖርቶችን ወደ Excel ወረዳ',    'Export Reports',            0),
('HR-001','attendance.manage', 'መገኘትን ማስተዳደር',           'Manage Attendance',         1),

('HR-002','members.view',      'አባላትን ማየት',              'View Members',              1),
('HR-002','members.create',    'አዲስ አባል መዝገብ',           'Register Members',          0),
('HR-002','members.edit',      'የአባል መረጃ ማስተካከል',        'Edit Member Info',          0),
('HR-002','members.archive',   'አባልን ማስወገድ',             'Archive Members',           0),
('HR-002','members.export',    'ሪፖርት ማውጣት',             'Export Reports',            0),
('HR-002','leaves.view',       'ፈቃዶችን ማየት',              'View Leave Requests',       1),
('HR-002','leaves.approve',    'ፈቃዶችን ማጽደቅ',            'Approve Leave Requests',    0),
('HR-002','documents.upload',  'ሰነዶች መጫን',               'Upload Documents',          0),
('HR-002','documents.download','ሰነዶች ማውረድ',              'Download Documents',        1),
('HR-002','reports.view',      'ሪፖርቶችን ማየት',             'View Reports',              1),
('HR-002','reports.export',    'ሪፖርቶችን ወደ Excel ወረዳ',    'Export Reports',            0),
('HR-002','attendance.manage', 'መገኘትን ማስተዳደር',           'Manage Attendance',         1);

-- Seed audit log
INSERT INTO audit_logs (timestamp_ec, actor_id, actor_name, actor_role, action_type, action_details, ip_address) VALUES
('ጥቅምት 3 ቀን 2019 ዓ.ም',  'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ዲያቆን ዮሐንስ ተስፋዬ ገብረማርያም (WB-000001)', '127.0.0.1'),
('ጥቅምት 10 ቀን 2019 ዓ.ም', 'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ቅድስት አለማየሁ ወልደሰንበት (WB-000002)', '127.0.0.1'),
('ጥቅምት 18 ቀን 2019 ዓ.ም', 'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ብርሃኑ መኮንን ደስታ (WB-000003)', '127.0.0.1'),
('ኅዳር 1 ቀን 2019 ዓ.ም',   'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ሰላማዊት ጌታቸው አበበ (WB-000004)', '127.0.0.1'),
('ኅዳር 4 ቀን 2019 ዓ.ም',   'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ታምራት ኃይለማርያም ካሳ (WB-000005)', '127.0.0.1'),
('ኅዳር 6 ቀን 2019 ዓ.ም',   'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: መቅደስ ዘውዱ ታደሰ (WB-000006)', '127.0.0.1'),
('ኅዳር 7 ቀን 2019 ዓ.ም',   'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'ID_CARD_ISSUED',  'መታወቂያ ካርድ ተሰጠ: መቅደስ ዘውዱ ታደሰ (WB-000006) — CARD-2019-006', '127.0.0.1'),
('ኅዳር 9 ቀን 2019 ዓ.ም',   'ADMIN-01', 'ቀሲስ ዳዊት ብርሃኑ', 'ADMIN', 'MEMBER_REGISTER', 'አዲስ አባል ተመዘገበ: ዳንኤል ተክለሃይማኖት ገብረጻድቅ (WB-000007)', '127.0.0.1');
