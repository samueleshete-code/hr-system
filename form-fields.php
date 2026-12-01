<?php
/**
 * Dynamic Form Fields Management
 * CRUD for customizable form fields
 */

function handleFormFields($method, $action, $id) {
    requireAuth();
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET FORM FIELDS (List or Single)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single field
                $stmt = $db->prepare("
                    SELECT * FROM form_fields WHERE id = ?
                ");
                $stmt->execute([$id]);
                $field = $stmt->fetch();
                
                if (!$field) {
                    return sendError('Field not found', 404);
                }
                
                if ($field['options_json']) {
                    $field['options'] = json_decode($field['options_json'], true);
                }
                
                return sendSuccess($field, 'Field fetched');
            } else {
                // Fetch all fields, optionally filtered by section
                $section = $_GET['section'] ?? null;
                
                $query = "SELECT * FROM form_fields WHERE 1=1";
                $params = [];
                
                if ($section) {
                    $query .= " AND section = ?";
                    $params[] = $section;
                }
                
                $query .= " ORDER BY display_order ASC";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $fields = $stmt->fetchAll();
                
                // Parse JSON options
                foreach ($fields as &$field) {
                    if ($field['options_json']) {
                        $field['options'] = json_decode($field['options_json'], true);
                    }
                }
                
                return sendSuccess($fields, 'Fields fetched');
            }
            break;
        
        // ====================================================================
        // POST - CREATE NEW FORM FIELD (Admin only)
        // ====================================================================
        case 'POST':
            requireAdmin();
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            $fieldKey = sanitizeInput($data['field_key'] ?? '');
            $section = sanitizeInput($data['section'] ?? '');
            $labelAm = sanitizeInput($data['label_am'] ?? '');
            $labelEn = sanitizeInput($data['label_en'] ?? '');
            $fieldType = $data['field_type'] ?? 'text';
            
            if (!$fieldKey || !$section || !$labelAm) {
                return sendError('Field key, section, and Amharic label required', 400);
            }
            
            try {
                $optionsJson = isset($data['options']) ? json_encode($data['options']) : null;
                
                $stmt = $db->prepare("
                    INSERT INTO form_fields (
                        field_key, section, label_am, label_en, field_type,
                        options_json, placeholder, col_span, is_required,
                        show_in_table, is_sensitive, display_order
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $fieldKey,
                    $section,
                    $labelAm,
                    $labelEn,
                    $fieldType,
                    $optionsJson,
                    $data['placeholder'] ?? '',
                    $data['col_span'] ?? 'col-md-4',
                    $data['is_required'] ? 1 : 0,
                    $data['show_in_table'] ? 1 : 0,
                    $data['is_sensitive'] ? 1 : 0,
                    intval($data['display_order'] ?? 0)
                ]);
                
                $fieldId = $db->lastInsertId();
                
                logAudit('FORM_FIELD_CREATED', "Created form field $fieldKey");
                
                return sendSuccess(['id' => $fieldId], 'Form field created', 201);
            } catch (Exception $e) {
                return sendError('Error creating field: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT - UPDATE FORM FIELD (Admin only)
        // ====================================================================
        case 'PUT':
            if (!$id) {
                return sendError('Field ID required', 400);
            }
            
            requireAdmin();
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            try {
                $updates = [];
                $params = [];
                
                if (isset($data['label_am'])) {
                    $updates[] = "label_am = ?";
                    $params[] = sanitizeInput($data['label_am']);
                }
                if (isset($data['label_en'])) {
                    $updates[] = "label_en = ?";
                    $params[] = sanitizeInput($data['label_en']);
                }
                if (isset($data['field_type'])) {
                    $updates[] = "field_type = ?";
                    $params[] = $data['field_type'];
                }
                if (isset($data['options'])) {
                    $updates[] = "options_json = ?";
                    $params[] = json_encode($data['options']);
                }
                if (isset($data['is_required'])) {
                    $updates[] = "is_required = ?";
                    $params[] = $data['is_required'] ? 1 : 0;
                }
                if (isset($data['show_in_table'])) {
                    $updates[] = "show_in_table = ?";
                    $params[] = $data['show_in_table'] ? 1 : 0;
                }
                if (isset($data['display_order'])) {
                    $updates[] = "display_order = ?";
                    $params[] = intval($data['display_order']);
                }
                
                if (empty($updates)) {
                    return sendError('No fields to update', 400);
                }
                
                $params[] = $id;
                $query = "UPDATE form_fields SET " . implode(', ', $updates) . " WHERE id = ?";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                
                logAudit('FORM_FIELD_UPDATED', "Updated form field ID $id");
                
                return sendSuccess(['id' => $id], 'Form field updated');
            } catch (Exception $e) {
                return sendError('Error updating field: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE - REMOVE FORM FIELD (Admin only, non-core fields only)
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Field ID required', 400);
            }
            
            requireAdmin();
            
            try {
                // Check if field is core (cannot delete core fields)
                $stmt = $db->prepare("SELECT is_core FROM form_fields WHERE id = ?");
                $stmt->execute([$id]);
                $field = $stmt->fetch();
                
                if (!$field) {
                    return sendError('Field not found', 404);
                }
                
                if ($field['is_core']) {
                    return sendError('Cannot delete core system fields', 403);
                }
                
                $deleteStmt = $db->prepare("DELETE FROM form_fields WHERE id = ?");
                $deleteStmt->execute([$id]);
                
                logAudit('FORM_FIELD_DELETED', "Deleted form field ID $id");
                
                return sendSuccess([], 'Form field deleted');
            } catch (Exception $e) {
                return sendError('Error deleting field: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}
