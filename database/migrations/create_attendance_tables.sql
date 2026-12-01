-- ============================================================================
-- Wuludebrihan Sunday School - Attendance System Database Schema
-- ============================================================================

-- ============================================================================
-- 1. ATTENDANCE RECORDS TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS attendance_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(20) NOT NULL,
    attendance_date DATE NOT NULL,
    program_type ENUM('Prayer', 'ልዩ ጉባኤ', 'Tsewa', 'Hymns', 'Studies') NOT NULL,
    class_level VARCHAR(50) NOT NULL,
    status ENUM('Present', 'Absent', 'Leave') NOT NULL DEFAULT 'Absent',
    notes LONGTEXT NULL,
    marked_by VARCHAR(50) NOT NULL DEFAULT 'System',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Indexes for fast queries
    INDEX idx_member_date (member_id, attendance_date),
    INDEX idx_program_date (program_type, attendance_date),
    INDEX idx_class_date (class_level, attendance_date),
    UNIQUE KEY unique_attendance (member_id, attendance_date, program_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. ATTENDANCE SUMMARY TABLE (Cached for performance)
-- ============================================================================
CREATE TABLE IF NOT EXISTS attendance_summary (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(20) NOT NULL UNIQUE,
    total_marked INT DEFAULT 0,
    total_present INT DEFAULT 0,
    total_absent INT DEFAULT 0,
    total_leave INT DEFAULT 0,
    attendance_rate DECIMAL(5, 2) DEFAULT 0.00,
    consecutive_absences INT DEFAULT 0,
    last_absence_date DATE NULL,
    last_marked_date DATE NULL,
    engagement_level ENUM('High', 'Medium', 'Low') DEFAULT 'Low',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_engagement (engagement_level),
    INDEX idx_attendance_rate (attendance_rate DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PROGRAM TYPES MASTER TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS program_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    name_english VARCHAR(100) NOT NULL,
    name_amharic VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. CLASS LEVELS MASTER TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS class_levels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    name_amharic VARCHAR(100),
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. ABSENCE ALERTS TABLE (for 10+ consecutive absences)
-- ============================================================================
CREATE TABLE IF NOT EXISTS absence_alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id VARCHAR(20) NOT NULL,
    alert_type ENUM('Consecutive_Absences', 'Low_Participation') NOT NULL,
    consecutive_days INT NOT NULL,
    alert_date DATE NOT NULL,
    is_resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_member_date (member_id, alert_date),
    INDEX idx_resolved (is_resolved),
    INDEX idx_alert_type (alert_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. ATTENDANCE AUDIT LOG TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS attendance_audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    record_id INT,
    action VARCHAR(50) NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20),
    changed_by VARCHAR(100),
    ip_address VARCHAR(45),
    change_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (record_id) REFERENCES attendance_records(id) ON DELETE SET NULL,
    INDEX idx_created_at (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. INSERT DEFAULT PROGRAM TYPES
-- ============================================================================
INSERT IGNORE INTO program_types (code, name_english, name_amharic, description) VALUES
('PRAYER', 'Prayer', 'ፀሎት', 'Regular prayer session'),
('CONFERENCE', 'Special Conference', 'ልዩ ጉባኤ', 'Special conference or meeting'),
('TSEWA', 'Tsewa', 'ጽዋ', 'Fasting and spiritual study'),
('HYMNS', 'Hymns', 'መዝሙር', 'Hymn study and singing'),
('STUDIES', 'Studies', 'ትምህርት', 'Religious studies and education');

-- ============================================================================
-- 8. INSERT DEFAULT CLASS LEVELS
-- ============================================================================
INSERT IGNORE INTO class_levels (code, name, name_amharic, sort_order) VALUES
('1A', 'Class 1A', '1ኛ ክፍል ሀ', 1),
('1B', 'Class 1B', '1ኛ ክፍል ለ', 2),
('2A', 'Class 2A', '2ኛ ክፍል ሀ', 3),
('2B', 'Class 2B', '2ኛ ክፍል ለ', 4),
('3A', 'Class 3A', '3ኛ ክፍል ሀ', 5),
('3B', 'Class 3B', '3ኛ ክፍል ለ', 6),
('4A', 'Class 4A', '4ኛ ክፍል ሀ', 7),
('4B', 'Class 4B', '4ኛ ክፍል ለ', 8),
('5A', 'Class 5A', '5ኛ ክፍል ሀ', 9),
('5B', 'Class 5B', '5ኛ ክፍል ለ', 10),
('6A', 'Class 6A', '6ኛ ክፍል ሀ', 11),
('6B', 'Class 6B', '6ኛ ክፍል ለ', 12),
('7A', 'Class 7A', '7ኛ ክፍል ሀ', 13),
('7B', 'Class 7B', '7ኛ ክፍል ለ', 14),
('8A', 'Class 8A', '8ኛ ክፍል ሀ', 15),
('8B', 'Class 8B', '8ኛ ክፍል ለ', 16),
('9A', 'Class 9A', '9ኛ ክፍል ሀ', 17),
('9B', 'Class 9B', '9ኛ ክፍል ለ', 18),
('10A', 'Class 10A', '10ኛ ክፍል ሀ', 19),
('10B', 'Class 10B', '10ኛ ክፍል ለ', 20),
('11A', 'Class 11A', '11ኛ ክፍል ሀ', 21),
('11B', 'Class 11B', '11ኛ ክፍል ለ', 22),
('12A', 'Class 12A', '12ኛ ክፍል ሀ', 23),
('12B', 'Class 12B', '12ኛ ክፍል ለ', 24),
('GRAD', 'Graduated', 'ያጠናቀቁ', 25),
('OTHER', 'Other', 'ሌላ', 26);
