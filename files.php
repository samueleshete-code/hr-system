<?php
/**
 * File Upload & Download Management
 * Member photos, documents, etc.
 */

function handleFiles($method, $action, $id) {
    requireAuth();
    
    $db = getDBConnection();
    
    // Create uploads directory if it doesn't exist
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    switch ($method) {
        // ====================================================================
        // GET - DOWNLOAD FILE OR LIST MEMBER DOCUMENTS
        // ====================================================================
        case 'GET':
            if ($id) {
                // Download specific file
                $stmt = $db->prepare("
                    SELECT filename, original_filename, file_size 
                    FROM member_documents WHERE id = ?
                ");
                $stmt->execute([$id]);
                $doc = $stmt->fetch();
                
                if (!$doc) {
                    return sendError('Document not found', 404);
                }
                
                $filePath = UPLOAD_DIR . $doc['filename'];
                
                if (!file_exists($filePath)) {
                    return sendError('File not found on server', 404);
                }
                
                logAudit('FILE_DOWNLOADED', "Downloaded document " . $doc['original_filename']);
                
                // Send file for download
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $doc['original_filename'] . '"');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
                exit;
            } else {
                // List member's documents
                $memberId = $_GET['member_id'] ?? null;
                
                if (!$memberId) {
                    return sendError('Member ID required', 400);
                }
                
                $stmt = $db->prepare("
                    SELECT id, member_id, document_type, original_filename, file_size, uploaded_at
                    FROM member_documents WHERE member_id = ?
                    ORDER BY uploaded_at DESC
                ");
                $stmt->execute([$memberId]);
                $docs = $stmt->fetchAll();
                
                return sendSuccess($docs, 'Documents fetched');
            }
            break;
        
        // ====================================================================
        // POST - UPLOAD FILE
        // ====================================================================
        case 'POST':
            $memberId = $_POST['member_id'] ?? null;
            $documentType = $_POST['document_type'] ?? 'general';
            
            if (!$memberId || !isset($_FILES['file'])) {
                return sendError('Member ID and file required', 400);
            }
            
            $file = $_FILES['file'];
            
            // Validate file
            $maxSize = 50 * 1024 * 1024; // 50MB
            if ($file['size'] > $maxSize) {
                return sendError('File too large (max 50MB)', 400);
            }
            
            // Allowed file types
            $allowedMimes = [
                'image/jpeg', 'image/png', 'image/gif',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ];
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedMimes)) {
                return sendError('File type not allowed', 400);
            }
            
            try {
                // Generate unique filename
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $uniqueName = generateID('DOC-') . '.' . $ext;
                $filePath = UPLOAD_DIR . $uniqueName;
                
                if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                    return sendError('Failed to save file', 500);
                }
                
                // Record in database
                $stmt = $db->prepare("
                    INSERT INTO member_documents (
                        member_id, document_type, filename, original_filename, file_size, uploaded_by
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $memberId,
                    $documentType,
                    $uniqueName,
                    $file['name'],
                    $file['size'],
                    getCurrentUser()
                ]);
                
                $docId = $db->lastInsertId();
                
                logAudit('FILE_UPLOADED', "Uploaded document for member $memberId: " . $file['name']);
                
                return sendSuccess([
                    'id' => $docId,
                    'filename' => $uniqueName,
                    'original_filename' => $file['name']
                ], 'File uploaded successfully', 201);
            } catch (Exception $e) {
                return sendError('Error uploading file: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE - REMOVE DOCUMENT
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Document ID required', 400);
            }
            
            try {
                $stmt = $db->prepare("
                    SELECT filename, original_filename FROM member_documents WHERE id = ?
                ");
                $stmt->execute([$id]);
                $doc = $stmt->fetch();
                
                if (!$doc) {
                    return sendError('Document not found', 404);
                }
                
                // Delete file from server
                $filePath = UPLOAD_DIR . $doc['filename'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                // Delete record from database
                $deleteStmt = $db->prepare("DELETE FROM member_documents WHERE id = ?");
                $deleteStmt->execute([$id]);
                
                logAudit('FILE_DELETED', "Deleted document: " . $doc['original_filename']);
                
                return sendSuccess([], 'Document deleted');
            } catch (Exception $e) {
                return sendError('Error deleting document: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}
