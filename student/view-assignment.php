<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Enhanced authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../auth/login.php");
    exit();
}

// Validate assignment ID
$assignment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$assignment_id || $assignment_id < 1) {
    $_SESSION['error'] = "Invalid assignment specified";
    header("Location: dashboard.php");
    exit();
}

// Fetch assignment details with enhanced security check
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.class_name, c.class_id, u.username as teacher_name
        FROM assignments a
        JOIN classes c ON a.class_id = c.class_id
        JOIN users u ON a.teacher_id = u.user_id
        JOIN class_members cm ON c.class_id = cm.class_id
        WHERE a.assignment_id = ? 
        AND cm.user_id = ?
        AND cm.status = 'active'
        AND c.is_active = 1
    ");
    $stmt->execute([$assignment_id, $_SESSION['user_id']]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        $_SESSION['error'] = "Assignment not found or you don't have access";
        header("Location: dashboard.php");
        exit();
    }
    
    // Format dates and check status
    $due_date = new DateTime($assignment['due_date']);
    $assignment['formatted_due_date'] = $due_date->format('F j, Y \a\t g:i A');
    $assignment['is_past_due'] = (new DateTime()) > $due_date;
    
} catch (PDOException $e) {
    error_log("Database error in view-assignment: " . $e->getMessage());
    $_SESSION['error'] = "Database error occurred";
    header("Location: dashboard.php");
    exit();
}

// Handle file download
if (isset($_GET['download']) && $assignment['file_path']) {
    $file_path = realpath(__DIR__.'/../'.$assignment['file_path']);
    
    // Security check - verify path is within project directory
    if (strpos($file_path, realpath(__DIR__.'/../')) !== false) {
        if (file_exists($file_path)) {
            header('Content-Description: File Transfer');
            header('Content-Type: ' . mime_content_type($file_path));
            header('Content-Disposition: attachment; filename="'.basename($file_path).'"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit;
        }
    }
    $_SESSION['error'] = "File not available for download";
    header("Location: view-assignment.php?id=$assignment_id");
    exit();
}

include '../includes/header.php';
?>

<style>
    .assignment-view-container {
        max-width: 900px;
        margin: 0 auto;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    
    .assignment-header {
        border-bottom: 1px solid #eee;
        padding-bottom: 20px;
        margin-bottom: 20px;
    }
    
    .assignment-title {
        font-size: 1.8rem;
        color: var(--primary);
        margin-bottom: 10px;
    }
    
    .assignment-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 15px;
        color: var(--gray);
    }
    
    .assignment-meta span {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .assignment-description {
        height: auto;
        line-height: 1.3;
        white-space: pre-wrap;
    }
    
    .file-preview-container {
        margin-top: 30px;
        border-top: 1px solid #eee;
        padding-top: 20px;
    }
    
    .file-info {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
        padding: 15px;
        background: #f9f9f9;
        border-radius: 8px;
    }
    
    .file-icon {
        font-size: 2rem;
        flex-shrink: 0;
    }
    
    .file-details {
        flex-grow: 1;
    }
    
    .file-name {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .file-size {
        color: var(--gray);
        font-size: 0.9rem;
    }
    
    .preview-wrapper {
        margin-top: 20px;
    }
    
    .file-preview {
        width: 100%;
        border: 1px solid #eee;
        border-radius: 4px;
    }
    
    .pdf-preview {
        height: 70vh;
        min-height: 500px;
    }
    
    .image-preview {
        max-height: 70vh;
        width: auto;
        max-width: 100%;
        display: block;
        margin: 0 auto;
    }
    
    .office-preview-options {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .preview-options {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 15px;
    }
    
    .option-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.2s;
    }
    
    .option-btn.download {
        background: var(--primary);
        color: white;
    }
    
    .option-btn.download:hover {
        background: var(--primary-dark);
    }
    
    .option-btn.view {
        background: #f0f0f0;
        color: var(--text);
    }
    
    .option-btn.view:hover {
        background: #e0e0e0;
    }
    
    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 30px;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.2s;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .btn-secondary {
        background: #f0f0f0;
        color: var(--text);
    }
    
    .btn-secondary:hover {
        background: #e0e0e0;
    }
    
    .status-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-due {
        background: #fff3bf;
        color: #5f3f00;
    }
    
    .status-overdue {
        background: #ffc9c9;
        color: #c92a2a;
    }
    
    @media (max-width: 768px) {
        .assignment-view-container {
            padding: 20px;
        }
        
        .assignment-meta {
            flex-direction: column;
            gap: 8px;
        }
        
        .preview-options, .action-buttons {
            flex-direction: column;
        }
        
        .option-btn, .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="content-area">
    <div class="assignment-view-container">
        <div class="assignment-header">
            <h1 class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></h1>
            <div class="assignment-meta">
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M3 21h18M19 21V7l-6-6H5a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14zM9 3v4h6V3"></path>
                    </svg>
                    <?php echo htmlspecialchars($assignment['class_name']); ?>
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <?php echo htmlspecialchars($assignment['teacher_name']); ?>
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    Due: <?php echo $assignment['formatted_due_date']; ?>
                    <?php if ($assignment['is_past_due']): ?>
                        <span class="status-badge status-overdue">Overdue</span>
                    <?php else: ?>
                        <span class="status-badge status-due">Due Soon</span>
                    <?php endif; ?>
                </span>
                <?php if ($assignment['max_points']): ?>
                    <span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M12 2L15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2z"></path>
                        </svg>
                        Points: <?php echo $assignment['max_points']; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($assignment['description']): ?>
            <div class="assignment-description">
                <!-- <h3>Assignment Description</h3> -->
                <p><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($assignment['file_path']): ?>
            <div class="file-preview-container">
                <h3>Assignment Attachment</h3>
                
                <?php
                $file_path = '../' . $assignment['file_path'];
                $file_ext = strtolower(pathinfo($assignment['file_path'], PATHINFO_EXTENSION));
                $file_size = file_exists($file_path) ? filesize($file_path) : 0;
                $file_size_formatted = $file_size ? formatFileSize($file_size) : 'Unknown size';
                ?>
                
                <div class="file-info">
                    <div class="file-icon">
                        <?php 
                        $icons = [
                            'pdf' => '📄',
                            'doc' => '📝', 'docx' => '📝',
                            'ppt' => '📊', 'pptx' => '📊',
                            'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️'
                        ];
                        echo $icons[$file_ext] ?? '📁';
                        ?>
                    </div>
                    <div class="file-details">
                        <div class="file-name"><?php echo htmlspecialchars(basename($assignment['file_path'])); ?></div>
                        <div class="file-size"><?php echo $file_size_formatted; ?></div>
                    </div>
                </div>
                
                <div class="preview-wrapper">
                    <?php if (file_exists($file_path)): ?>
                        <div class="office-preview-options">
                            <div class="preview-options">
                                <?php if ($file_ext === 'pdf'): ?>
                                    <iframe src="../<?php echo htmlspecialchars($assignment['file_path']); ?>#toolbar=0" class="file-preview pdf-preview" title="PDF Preview"></iframe>
                                <?php elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                    <img src="../<?php echo htmlspecialchars($assignment['file_path']); ?>" class="file-preview image-preview" alt="Assignment Attachment">
                                <?php elseif (in_array($file_ext, ['doc', 'docx', 'ppt', 'pptx'])): ?>
                                    <iframe src="https://view.officeapps.live.com/op/embed.aspx?src=<?php echo urlencode((isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/../' . $assignment['file_path']); ?>" class="file-preview pdf-preview" style="background:#fff;" frameborder="0"></iframe>
                                    <script>
                                        document.addEventListener('DOMContentLoaded', function() {
                                            var officeFrame = document.querySelector('.file-preview.pdf-preview');
                                            if (officeFrame) {
                                                officeFrame.onerror = function() {
                                                    alert('Preview failed. Please download the file to view it.');
                                                };
                                            }
                                        });
                                    </script>
                                <?php else: ?>
                                    <script>alert('Preview not supported for this file type. Please download the file.');</script>
                                <?php endif; ?>
                                <a href="view-assignment.php?id=<?php echo $assignment_id; ?>&download=1" class="option-btn download">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    Download File
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="office-preview-options">
                            <p>Attachment file not found. Please contact your teacher.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="action-buttons">
            <a href="submit-assignment.php?id=<?php echo $assignment_id; ?>" class="btn btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M12 19V5M5 12l7-7 7 7"></path>
                </svg>
                Submit Your Work
            </a>
            <a href="class.php?id=<?php echo $assignment['class_id']; ?>" class="btn btn-secondary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Back to Class
            </a>
        </div>
    </div>
</div>

<script>
// Enhance the PDF viewer experience
document.addEventListener('DOMContentLoaded', function() {
    // Add PDF.js fallback if browser doesn't support embedded PDFs
    const pdfPreviews = document.querySelectorAll('.pdf-preview');
    pdfPreviews.forEach(iframe => {
        iframe.onerror = function() {
            this.parentElement.innerHTML = `
                <div class="office-preview-options">
                    <p>Your browser has trouble displaying PDFs. Try these options:</p>
                    <div class="preview-options">
                        <a href="${iframe.src}" target="_blank" class="option-btn view">
                            Open PDF in New Tab
                        </a>
                        <a href="${iframe.src.replace('#toolbar=0', '')}&download=1" class="option-btn download">
                            Download PDF
                        </a>
                    </div>
                </div>
            `;
        };
    });
    
    // Track assignment views
    fetch('track-view.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            assignment_id: <?php echo $assignment_id; ?>,
            action: 'view'
        })
    }).catch(error => console.error('Tracking error:', error));
});
</script>

<?php include '../includes/footer.php'; ?>