<?php
session_start();
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Set up logging
$log_file = __DIR__.'/../logs/submission_errors.log';
ini_set('error_log', $log_file);

// Create logs directory if it doesn't exist
if (!file_exists(__DIR__.'/../logs')) {
    mkdir(__DIR__.'/../logs', 0755, true);
}

// Custom logging function
function log_submission_attempt($student_id, $assignment_id, $status, $details = '') {
    $log_entry = sprintf(
        "[%s] Student %d attempted submission for assignment %d: %s. %s\n",
        date('Y-m-d H:i:s'),
        $student_id,
        $assignment_id,
        $status,
        $details
    );
    file_put_contents(__DIR__.'/../logs/submission.log', $log_entry, FILE_APPEND);
}

// Only students can submit
if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

// Prevent directory traversal
if (strpos($_SERVER['REQUEST_URI'], '../') !== false) {
    header("HTTP/1.1 400 Bad Request");
    die("Invalid request");
}

$student_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get active assignments for student's classes
$assignments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.assignment_id, a.title, a.due_date, c.class_name
        FROM assignments a
        JOIN classes c ON a.class_id = c.class_id
        JOIN class_members cm ON c.class_id = cm.class_id
        WHERE cm.user_id = ? 
        AND cm.status = 'active'
        AND a.due_date > NOW()
        ORDER BY a.due_date ASC
    ");
    $stmt->execute([$student_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Assignment load error: " . $e->getMessage());
    $error = "Could not load assignments. Please try again.";
}

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = $_POST['assignment_id'];
    $content = trim($_POST['content'] ?? '');
    
    log_submission_attempt($student_id, $assignment_id, 'started');

    // Validate assignment belongs to student's class
    try {
        $stmt = $pdo->prepare("
            SELECT 1 FROM assignments a
            JOIN class_members cm ON a.class_id = cm.class_id
            WHERE a.assignment_id = ? AND cm.user_id = ? AND cm.status = 'active'
        ");
        $stmt->execute([$assignment_id, $student_id]);
        
        if (!$stmt->fetch()) {
            $error = "Invalid assignment selection";
            log_submission_attempt($student_id, $assignment_id, 'failed', 'Invalid assignment selection');
        }
    } catch (PDOException $e) {
        error_log("Assignment validation error: " . $e->getMessage());
        $error = "Submission validation failed";
        log_submission_attempt($student_id, $assignment_id, 'failed', 'Validation error: '.$e->getMessage());
    }

    // File handling
    $file_path = null;
    $original_filename = null;
    
    if (!$error && isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['attachment'];
        $original_filename = basename($file['name']);
        $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
        
        // Validate file
        $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($file_ext, $allowed_extensions)) {
            $error = "Only these file types are allowed: " . implode(', ', $allowed_extensions);
            log_submission_attempt($student_id, $assignment_id, 'failed', 'Invalid file type');
        } elseif ($file['size'] > $max_size) {
            $error = "File size exceeds 10MB limit";
            log_submission_attempt($student_id, $assignment_id, 'failed', 'File too large');
        } else {
            // Create secure filename
            $secure_filename = sprintf(
                'sub_%d_%d_%s.%s',
                $student_id,
                time(),
                bin2hex(random_bytes(4)),
                $file_ext
            );
            
            $upload_dir = __DIR__.'/../uploads/submissions/';
            $file_path = 'uploads/submissions/' . $secure_filename;
            $full_path = __DIR__.'/../'.$file_path;
            
            // Verify upload directory is within project root
            $project_root = realpath(__DIR__.'/../');
            if (strpos(realpath($upload_dir), $project_root) !== 0) {
                $error = "System error. Please contact administrator.";
                log_submission_attempt($student_id, $assignment_id, 'failed', 'Invalid upload path');
            } else {
                // Create directory if it doesn't exist
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        $error = "System error. Please contact administrator.";
                        log_submission_attempt($student_id, $assignment_id, 'failed', 'Could not create upload directory');
                    }
                }
                
                // Verify directory is writable
                if (!is_writable($upload_dir)) {
                    $error = "System error. Please contact administrator.";
                    log_submission_attempt($student_id, $assignment_id, 'failed', 'Upload directory not writable');
                } else {
                    if (!move_uploaded_file($file['tmp_name'], $full_path)) {
                        $last_error = error_get_last();
                        error_log("File move failed: " . print_r($last_error, true));
                        $error = "Failed to save your file. Please try again.";
                        log_submission_attempt($student_id, $assignment_id, 'failed', 'File move error: '.print_r($last_error, true));
                    } else {
                        // Set proper file permissions
                        chmod($full_path, 0644);
                        
                        // Verify file content matches extension
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_file($finfo, $full_path);
                        finfo_close($finfo);
                        
                        $allowed_mimes = [
                            'pdf' => 'application/pdf',
                            'doc' => 'application/msword',
                            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'ppt' => 'application/vnd.ms-powerpoint',
                            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'jpg' => 'image/jpeg',
                            'jpeg' => 'image/jpeg',
                            'png' => 'image/png'
                        ];
                        
                        if (!in_array($mime, $allowed_mimes)) {
                            unlink($full_path);
                            $error = "Invalid file content. The file doesn't match its extension.";
                            log_submission_attempt($student_id, $assignment_id, 'failed', 'MIME type mismatch');
                        }
                        
                        // Optional virus scanning (if ClamAV is installed)
                        /*
                        $clamscan = shell_exec('clamscan --no-summary '.escapeshellarg($full_path));
                        if (strpos($clamscan, 'Infected files: 0') === false) {
                            unlink($full_path);
                            $error = "Virus detected in uploaded file";
                            log_submission_attempt($student_id, $assignment_id, 'failed', 'Virus detected');
                        }
                        */
                    }
                }
            }
        }
    }

    // Save to database
    if (!$error) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO submissions (
                    assignment_id, 
                    student_id, 
                    content, 
                    attachment_path, 
                    original_filename,
                    status,
                    submitted_at
                ) VALUES (?, ?, ?, ?, ?, 'submitted', NOW())
            ");
            $stmt->execute([
                $assignment_id,
                $student_id,
                $content,
                $file_path,
                $original_filename
            ]);
            
            // Notify teacher
            $submission_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, link, created_at)
                SELECT a.teacher_id, 'New Submission', ?, ?, NOW()
                FROM assignments a 
                WHERE a.assignment_id = ?
            ");
            $stmt->execute([
                "New submission for " . ($assignments[array_search($assignment_id, array_column($assignments, 'assignment_id'))]['title'] ?? 'assignment'),
                "grade-assignment.php?id=$submission_id",
                $assignment_id
            ]);
            
            $pdo->commit();
            $success = "Assignment submitted successfully!";
            log_submission_attempt($student_id, $assignment_id, 'success');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Submission error: " . $e->getMessage());
            
            // Clean up failed file upload
            if ($file_path && file_exists(__DIR__.'/../'.$file_path)) {
                unlink(__DIR__.'/../'.$file_path);
            }
            
            $error = "Submission failed. Please try again.";
            log_submission_attempt($student_id, $assignment_id, 'failed', 'Database error: '.$e->getMessage());
        }
    }
}

include __DIR__.'/../includes/header.php';
?>

<style>
    /* Main Container */
    .container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 2rem;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    /* Typography */
    h2 {
        color: #2c3e50;
        margin-bottom: 1.5rem;
        font-weight: 600;
        border-bottom: 2px solid #f1f3f5;
        padding-bottom: 0.5rem;
    }

    /* Alerts */
    .alert {
        padding: 1rem;
        border-radius: 5px;
        margin-bottom: 1.5rem;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border-left: 4px solid #dc3545;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border-left: 4px solid #28a745;
    }

    /* Form Elements */
    .form-group {
        margin-bottom: 1.5rem;
    }

    label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #495057;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ced4da;
        border-radius: 5px;
        font-size: 1rem;
        transition: border-color 0.3s;
    }

    .form-control:focus {
        border-color: #4a6bff;
        outline: none;
        box-shadow: 0 0 0 3px rgba(74, 107, 255, 0.2);
    }

    textarea.form-control {
        min-height: 150px;
        resize: vertical;
    }

    /* File Upload */
    .form-control-file {
        width: 100%;
    }

    .text-muted {
        font-size: 0.85rem;
        color: #6c757d !important;
    }

    /* Buttons */
    .btn {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        border-radius: 5px;
        font-weight: 500;
        text-align: center;
        white-space: nowrap;
        vertical-align: middle;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-primary {
        background-color: #4a6bff;
        color: white;
        border: none;
    }

    .btn-primary:hover {
        background-color: #3a56d4;
        transform: translateY(-2px);
    }

    .btn-link {
        color: #4a6bff;
        text-decoration: none;
        background: none;
        border: none;
        padding: 0;
    }

    /* Assignment Selector */
    select option {
        padding: 0.5rem;
    }

    /* Responsive Adjustments */
    @media (max-width: 768px) {
        .container {
            padding: 1.5rem;
            margin: 1rem;
        }
        
        h2 {
            font-size: 1.5rem;
        }
    }
</style>

<!-- HTML Form -->
<div class="container">
    <h2>Submit Assignment</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <strong>Error:</strong> <?= htmlspecialchars($error) ?>
            <?php if (strpos($error, 'contact administrator') !== false): ?>
                <p class="mt-2">Please report this issue to your teacher or system administrator.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
            <a href="my-submissions.php" class="btn btn-link">View My Submissions</a>
        </div>
    <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Select Assignment:</label>
                <select name="assignment_id" class="form-control" required>
                    <option value="">-- Choose Assignment --</option>
                    <?php foreach ($assignments as $a): ?>
                        <option value="<?= $a['assignment_id'] ?>">
                            <?= htmlspecialchars($a['class_name']) ?> - 
                            <?= htmlspecialchars($a['title']) ?> 
                            (Due: <?= date('M j, g:i a', strtotime($a['due_date'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Text Response (optional):</label>
                <textarea name="content" class="form-control" rows="5"></textarea>
            </div>
            
            <div class="form-group">
                <label>File Attachment (optional):</label>
                <input type="file" name="attachment" class="form-control-file">
                <small class="text-muted">Max 10MB (PDF, DOC, PPT, JPG, PNG)</small>
            </div>
            
            <button type="submit" name="submit_assignment" class="btn btn-primary">
                Submit Assignment
            </button>
        </form>
    <?php endif; ?>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>