<?php
/**
 * System Settings Management
 * Organization branding, ID card settings, etc.
 */

function handleSettings($method, $action, $id) {
    requireAuth();
    
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET SYSTEM SETTINGS
        // ====================================================================
        case 'GET':
            try {
                $stmt = $db->prepare("SELECT * FROM system_settings LIMIT 1");
                $stmt->execute();
                $settings = $stmt->fetch();
                
                if (!$settings) {
                    return sendError('System settings not found', 404);
                }
                
                return sendSuccess($settings, 'System settings fetched');
            } catch (Exception $e) {
                return sendError('Error fetching settings: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT - UPDATE SYSTEM SETTINGS (Admin only)
        // ====================================================================
        case 'PUT':
            requireAdmin();
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            try {
                $updates = [];
                $params = [];
                
                $allowedFields = [
                    'org_name_am', 'org_name_en', 'parish_name', 'id_prefix',
                    'id_validity', 'default_lang', 'default_city', 'theme_accent',
                    'id_back_notice', 'mask_fayda', 'show_qr_on_id', 'show_blood_on_id'
                ];
                
                foreach ($allowedFields as $field) {
                    if (isset($data[$field])) {
                        $updates[] = "$field = ?";
                        
                        if (in_array($field, ['mask_fayda', 'show_qr_on_id', 'show_blood_on_id'])) {
                            $params[] = $data[$field] ? 1 : 0;
                        } else {
                            $params[] = sanitizeInput($data[$field]);
                        }
                    }
                }
                
                if (empty($updates)) {
                    return sendError('No fields to update', 400);
                }
                
                $query = "UPDATE system_settings SET " . implode(', ', $updates);
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                
                logAudit('SYSTEM_SETTINGS_UPDATED', 'System settings updated');
                
                return sendSuccess(['updated' => count($updates)], 'System settings updated');
            } catch (Exception $e) {
                return sendError('Error updating settings: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}
