<?php
// Sanitize and trim user input
function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
// Calculate letter grade from percentage
function calculateLetterGrade($percentage) {
    if ($percentage >= 90) return 'A';
    if ($percentage >= 80) return 'B';
    if ($percentage >= 70) return 'C';
    if ($percentage >= 60) return 'D';
    return 'F';
}

// Generate a random class code
function generateClassCode($length = 8) {
    $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// Check if user has access to a class
function hasClassAccess($pdo, $userId, $classId, $role) {
    if ($role === 'admin') return true;
    
    if ($role === 'teacher') {
        // Check if user is either the class teacher OR assigned as teacher in class_members
        $stmt = $pdo->prepare("
            SELECT 1 FROM (
                SELECT teacher_id FROM classes WHERE class_id = :classId
                UNION
                SELECT user_id FROM class_members 
                WHERE class_id = :classId AND user_id = :userId AND role = 'teacher'
            ) AS teachers
            WHERE teacher_id = :userId
        ");
        $stmt->execute(['classId' => $classId, 'userId' => $userId]);
        return $stmt->fetch() !== false;
    }
    
    // For students
    $stmt = $pdo->prepare("
        SELECT 1 FROM class_members 
        WHERE class_id = :classId AND user_id = :userId AND status = 'active'
    ");
    $stmt->execute(['classId' => $classId, 'userId' => $userId]);
    return $stmt->fetch() !== false;
}

// Get user's classes
function getUserClasses($pdo, $userId, $role) {
    if ($role === 'admin') {
        $sql = "SELECT c.class_id, c.class_name, c.class_code, u.username as teacher_name 
                FROM classes c
                JOIN users u ON c.teacher_id = u.user_id
                WHERE c.is_active = 1
                ORDER BY c.class_name";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if ($role === 'teacher') {
        $sql = "SELECT class_id, class_name, class_code FROM classes 
                WHERE teacher_id = :userId AND is_active = 1
                ORDER BY class_name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // For students
    $sql = "SELECT c.class_id, c.class_name, c.class_code, u.username as teacher_name
            FROM class_members cm
            JOIN classes c ON cm.class_id = c.class_id
            JOIN users u ON c.teacher_id = u.user_id
            WHERE cm.user_id = :userId AND cm.status = 'active' AND c.is_active = 1
            ORDER BY c.class_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Display file preview with security checks
function displayFilePreview($storedFilename, $originalName = null) {
    // Validate input
    if (empty($storedFilename)) {
        return '<div class="file-error">No file specified</div>';
    }

    // Security checks
    $storedFilename = basename($storedFilename);
    if (!preg_match('/^[a-zA-Z0-9_-]+\.[a-zA-Z0-9]{2,5}$/', $storedFilename)) {
        return '<div class="file-error">Invalid filename format</div>';
    }

    $baseDir = __DIR__.'/../uploads/submissions/';
    $filePath = $baseDir . $storedFilename;
    $fileUrl = '../uploads/submissions/' . rawurlencode($storedFilename);
    $displayName = htmlspecialchars($originalName ?: $storedFilename, ENT_QUOTES, 'UTF-8');
    
    // File existence check
    if (!file_exists($filePath) || !is_file($filePath)) {
        return '<div class="file-error">
                File not found: <strong>' . $displayName . '</strong>
                ' . ($originalName ? '<small>(Stored as: ' . htmlspecialchars($storedFilename, ENT_QUOTES, 'UTF-8') . '</small>' : '') . '
                </div>';
    }

    // Get extension
    $extension = strtolower(pathinfo($storedFilename, PATHINFO_EXTENSION));
    
    // Generate preview based on type
    switch ($extension) {
        case 'pdf':
            return '<embed src="' . $fileUrl . '" 
                    type="application/pdf" 
                    class="file-preview pdf-preview"
                    title="' . $displayName . '"
                    width="100%" height="600px">';
        
        case 'doc':
        case 'docx':
            $officeUrl = 'https://view.officeapps.live.com/op/embed.aspx?src=' .
                urlencode(
                    (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') .
                    $_SERVER['HTTP_HOST'] .
                    str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname(__DIR__)) . '/uploads/submissions/' .
                    rawurlencode($storedFilename)
                );
            
            return '<iframe src="' . $officeUrl . '" 
                    class="file-preview doc-preview"
                    title="' . $displayName . '"
                    width="100%" height="600px"
                    frameborder="0"></iframe>';
        
        case 'ppt':
        case 'pptx':
            $officeUrl = 'https://view.officeapps.live.com/op/embed.aspx?src=' .
                urlencode(
                    (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') .
                    $_SERVER['HTTP_HOST'] .
                    str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname(__DIR__)) . '/uploads/submissions/' .
                    rawurlencode($storedFilename)
                );
            
            return '<iframe src="' . $officeUrl . '" 
                    class="file-preview ppt-preview"
                    title="' . $displayName . '"
                    width="100%" height="600px"
                    frameborder="0"></iframe>';
        
        case 'jpg':
        case 'jpeg':
        case 'png':
        case 'gif':
            return '<img src="' . $fileUrl . '" 
                   class="file-preview image-preview"
                   alt="' . $displayName . '"
                   style="max-width: 100%; max-height: 600px;">';
        
        default:
            return '<a href="' . $fileUrl . '" 
                   download="' . $displayName . '" 
                   class="download-btn">
                   Download ' . $displayName . '</a>';
    }
}

// Format date consistently
function formatDate($dateString, $format = 'F j, Y \a\t g:i A') {
    if (empty($dateString)) return "Not submitted";
    try {
        $date = new DateTime($dateString);
        return $date->format($format);
    } catch (Exception $e) {
        return "Invalid date";
    }
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}
?>
