<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Deduplication Service
 * 
 * Enforces strict single-registration rule:
 * - 1 Member Only Register Once (አንድ አባል አንድ ጊዜ ብቻ ይመዘገባል)
 * - Detects duplicates by Full Name, Phone, and Fayda ID
 * - Cleans and removes existing duplicate records from database
 */

namespace App\Services;

use App\Config\Database;
use PDO;

class MemberDeduplicationService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Normalize a full name for duplicate comparison
     * Collapses extra spaces, trims, and converts to lowercase
     */
    public static function normalizeName($name): string
    {
        if ($name === null) return '';
        $clean = trim((string)$name);
        $clean = preg_replace('/\s+/u', ' ', $clean);
        return mb_strtolower($clean, 'UTF-8');
    }

    /**
     * Normalize phone number for duplicate comparison
     * Strips non-digits; compares last 9 digits (handles +251 9... vs 09...)
     */
    public static function normalizePhone($phone): string
    {
        if ($phone === null) return '';
        $digits = preg_replace('/\D/', '', (string)$phone);
        if (strlen($digits) >= 9) {
            return substr($digits, -9);
        }
        return $digits;
    }

    /**
     * Check if a member is already registered in the system
     * Checks full name, phone number, and optional Fayda ID.
     * 
     * @param string $fullName
     * @param string|null $phone
     * @param string|null $faydaId
     * @param string|null $excludeId (when updating an existing member)
     * @return array|null Null if unique, array of duplicate info if found
     */
    public function checkDuplicate($fullName, $phone = null, $faydaId = null, $excludeId = null): ?array
    {
        $normName = self::normalizeName($fullName);
        if ($normName === '') {
            return null;
        }

        // 1. Check Full Name uniqueness
        $sql = "SELECT id, full_name, phone, current_class, department, registered_date, status 
                FROM members 
                WHERE LOWER(TRIM(full_name)) = ?";
        $params = [$normName];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $matchName = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($matchName) {
            return [
                'exists'       => true,
                'field'        => 'fullName',
                'matched_by'   => 'name',
                'member_id'    => $matchName['id'],
                'full_name'    => $matchName['full_name'],
                'phone'        => $matchName['phone'],
                'class'        => $matchName['current_class'],
                'department'   => $matchName['department'],
                'message_am'   => "ይህ አባል አስቀድሞ በመለያ ቁጥር {$matchName['id']} ተመዝግቧል (አንድ አባል አንድ ጊዜ ብቻ ነው መመዝገብ የሚችለው)",
                'message_en'   => "Member '{$matchName['full_name']}' is already registered under ID {$matchName['id']}. Each member can only register once."
            ];
        }

        // 2. Check Phone uniqueness (if phone is provided)
        $normPhone = self::normalizePhone($phone);
        if ($normPhone !== '' && strlen($normPhone) >= 9) {
            $rawPhone = trim((string)$phone);
            $sqlPhone = "SELECT id, full_name, phone, current_class, department, status 
                         FROM members 
                         WHERE phone = ? 
                            OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?";
            $paramsPhone = [$rawPhone, "%$normPhone"];

            if ($excludeId) {
                $sqlPhone .= " AND id != ?";
                $paramsPhone[] = $excludeId;
            }

            $sqlPhone .= " LIMIT 1";
            $stmtP = $this->db->prepare($sqlPhone);
            $stmtP->execute($paramsPhone);
            $matchPhone = $stmtP->fetch(PDO::FETCH_ASSOC);

            if ($matchPhone) {
                return [
                    'exists'     => true,
                    'field'      => 'phone',
                    'matched_by' => 'phone',
                    'member_id'  => $matchPhone['id'],
                    'full_name'  => $matchPhone['full_name'],
                    'phone'      => $matchPhone['phone'],
                    'class'      => $matchPhone['current_class'],
                    'department' => $matchPhone['department'],
                    'message_am' => "ይህ ስልክ ቁጥር አስቀድሞ ለ {$matchPhone['full_name']} ({$matchPhone['id']}) ተመዝግቧል",
                    'message_en' => "Phone number {$phone} is already registered to {$matchPhone['full_name']} ({$matchPhone['id']})."
                ];
            }
        }

        // 3. Check Fayda ID uniqueness (if faydaId is provided)
        if ($faydaId !== null && trim((string)$faydaId) !== '') {
            $faydaClean = trim((string)$faydaId);
            $sqlFayda = "SELECT id, full_name, fayda_id FROM members WHERE fayda_id = ?";
            $paramsF = [$faydaClean];
            if ($excludeId) {
                $sqlFayda .= " AND id != ?";
                $paramsF[] = $excludeId;
            }
            $sqlFayda .= " LIMIT 1";
            $stmtF = $this->db->prepare($sqlFayda);
            $stmtF->execute($paramsF);
            $matchFayda = $stmtF->fetch(PDO::FETCH_ASSOC);

            if ($matchFayda) {
                return [
                    'exists'     => true,
                    'field'      => 'faydaId',
                    'matched_by' => 'fayda_id',
                    'member_id'  => $matchFayda['id'],
                    'full_name'  => $matchFayda['full_name'],
                    'message_am' => "ይህ የፋይዳ ቁጥር አስቀድሞ ለ {$matchFayda['full_name']} ({$matchFayda['id']}) ተመዝግቧል",
                    'message_en' => "Fayda ID is already registered to {$matchFayda['full_name']} ({$matchFayda['id']})."
                ];
            }
        }

        return null;
    }

    /**
     * Find all duplicate records currently in the database
     */
    public function findDuplicates(): array
    {
        // 1. By Full Name
        $stmt = $this->db->query("
            SELECT LOWER(TRIM(full_name)) as norm_name, full_name, COUNT(*) as cnt, GROUP_CONCAT(id ORDER BY id ASC) as ids
            FROM members
            WHERE full_name IS NOT NULL AND TRIM(full_name) != ''
            GROUP BY LOWER(TRIM(full_name))
            HAVING cnt > 1
        ");
        $nameDupes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. By Phone (where phone is non-empty)
        $stmtP = $this->db->query("
            SELECT phone, COUNT(*) as cnt, GROUP_CONCAT(id ORDER BY id ASC) as ids
            FROM members
            WHERE phone IS NOT NULL AND TRIM(phone) != ''
            GROUP BY phone
            HAVING cnt > 1
        ");
        $phoneDupes = $stmtP->fetchAll(PDO::FETCH_ASSOC);

        $totalDuplicateRecords = 0;
        foreach ($nameDupes as $d) {
            $totalDuplicateRecords += ((int)$d['cnt'] - 1);
        }

        return [
            'duplicate_groups_count'   => count($nameDupes),
            'duplicate_records_count'  => $totalDuplicateRecords,
            'by_name'                  => $nameDupes,
            'by_phone'                 => $phoneDupes,
        ];
    }

    /**
     * Remove all duplicate member records from the database
     * Preserves the earliest (lowest ID) primary record for each unique member,
     * reassigns or deletes dependent records, and deletes the redundant duplicates.
     * 
     * @param string|null $actorId Admin user ID for audit log
     * @return array Results summary
     */
    public function removeDuplicates(?string $actorId = null): array
    {
        $this->db->beginTransaction();
        try {
            // Find duplicate groups by full_name
            $stmt = $this->db->query("
                SELECT LOWER(TRIM(full_name)) as norm_name, COUNT(*) as cnt
                FROM members
                WHERE full_name IS NOT NULL AND TRIM(full_name) != ''
                GROUP BY LOWER(TRIM(full_name))
                HAVING cnt > 1
            ");
            $dupeGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalGroups = count($dupeGroups);
            $totalRemoved = 0;
            $keptList = [];
            $removedList = [];

            $childTables = [
                'service_history',
                'class_history',
                'attendance_records',
                'absence_alerts',
                'attendance_summary',
                'leave_requests',
                'member_custom_field_values',
                'member_documents',
                'member_id_cards',
                'sensitive_change_requests'
            ];

            foreach ($dupeGroups as $g) {
                $normName = $g['norm_name'];
                $stmtM = $this->db->prepare("
                    SELECT id, full_name, phone, current_class, department, created_at 
                    FROM members 
                    WHERE LOWER(TRIM(full_name)) = ? 
                    ORDER BY id ASC
                ");
                $stmtM->execute([$normName]);
                $members = $stmtM->fetchAll(PDO::FETCH_ASSOC);

                if (count($members) <= 1) {
                    continue;
                }

                // Canonical primary member to keep
                $primary = array_shift($members);
                $primaryId = $primary['id'];
                $keptList[] = [
                    'id'   => $primaryId,
                    'name' => $primary['full_name']
                ];

                // Duplicate IDs to remove
                $dupeIds = array_column($members, 'id');
                $removedList = array_merge($removedList, $dupeIds);

                // Clean child tables for duplicates
                $inClause = implode(',', array_map(function($id) {
                    return $this->db->quote($id);
                }, $dupeIds));

                foreach ($childTables as $table) {
                    try {
                        $this->db->exec("DELETE FROM {$table} WHERE member_id IN ({$inClause})");
                    } catch (\Exception $e) {
                        // Table may not have rows or may be optional
                    }
                }

                // Delete duplicate members
                $deleted = $this->db->exec("DELETE FROM members WHERE id IN ({$inClause})");
                $totalRemoved += $deleted;
            }

            // Also check for duplicate phones where names might have differed slightly
            $stmtPhone = $this->db->query("
                SELECT phone, COUNT(*) as cnt, GROUP_CONCAT(id ORDER BY id ASC) as ids
                FROM members
                WHERE phone IS NOT NULL AND TRIM(phone) != ''
                GROUP BY phone
                HAVING cnt > 1
            ");
            $phoneGroups = $stmtPhone->fetchAll(PDO::FETCH_ASSOC);

            foreach ($phoneGroups as $pg) {
                $ids = explode(',', $pg['ids']);
                if (count($ids) <= 1) continue;
                $keepId = array_shift($ids);
                $dupeIds = $ids;
                $inClause = implode(',', array_map(function($id) {
                    return $this->db->quote($id);
                }, $dupeIds));

                foreach ($childTables as $table) {
                    try {
                        $this->db->exec("DELETE FROM {$table} WHERE member_id IN ({$inClause})");
                    } catch (\Exception $e) {}
                }
                $deleted = $this->db->exec("DELETE FROM members WHERE id IN ({$inClause})");
                $totalRemoved += $deleted;
                $removedList = array_merge($removedList, $dupeIds);
            }

            $this->db->commit();

            // Log audit record
            $actor = $actorId ?: ($_SESSION['user_id'] ?? 'SYSTEM');
            $role  = $_SESSION['user_role'] ?? 'ADMIN';
            $auditDesc = "የተደገሙ {$totalRemoved} የአባላት መረጃዎች ተሰርዘዋል (Cleaned {$totalRemoved} duplicate member records across {$totalGroups} groups).";

            (new AuthService())->logAudit(
                'MEMBER_DEDUPLICATION',
                $actor,
                $role,
                $auditDesc,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            );

            $remainingTotal = (int)$this->db->query("SELECT COUNT(*) FROM members")->fetchColumn();

            return [
                'success'           => true,
                'groups_cleaned'    => $totalGroups,
                'removed_count'     => $totalRemoved,
                'remaining_total'   => $remainingTotal,
                'kept_members'      => $keptList,
                'removed_ids'       => $removedList,
                'message'           => "ተደራራቢ የሆኑ {$totalRemoved} አባላት በተሳካ ሁኔታ ተወግደዋል። አሁን በሲስተሙ ውስጥ {$remainingTotal} ልዩ አባላት ብቻ ይገኛሉ።"
            ];

        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Deduplication error: " . $e->getMessage());
            throw $e;
        }
    }
}
