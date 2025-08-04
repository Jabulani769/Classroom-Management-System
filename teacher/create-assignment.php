<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = $_POST['class_id'] ?? null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];
    $max_points = (int)$_POST['max_points'];
    $teacher_id = $_SESSION['user_id'];
    $filePath = null;

    // file upload
    if (!empty($_FILES['assignment_file']['name'])) {
        $uploadDir = '../uploads/assignments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . '_' . basename($_FILES['assignment_file']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $targetFile)) {
            $filePath = 'uploads/assignments/' . $fileName;
        } else {
            $_SESSION['error'] = "Failed to upload file.";
            header("Location: create-assignment.php");
            exit;
        }
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO assignments 
            (class_id, teacher_id, title, description, due_date, max_points, file_path, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        // REMOVED THE DUPLICATE EXECUTE CALL
        $stmt->execute([
            $class_id,
            $teacher_id,
            $title,
            $description,
            $due_date,
            $max_points,
            $filePath 
        ]);

        $_SESSION['success'] = "Assignment created successfully!";
        header("Location: assignments.php");
        exit;
    } catch (PDOException $e) {
        // TEMPORARILY SHOW ERROR FOR DEBUGGING
        die("DB Error: " . $e->getMessage());
    }
}

// Fetch classes for dropdown
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT class_id, class_name FROM classes WHERE teacher_id = ?");
$stmt->execute([$userId]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$classes) {
    $_SESSION['error'] = "You have no classes. Please create a class first.";
    header("Location: create-class.php");
    exit;
}

include '../includes/header.php';
?>

<style>
    .assignment-form-container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        animation: fadeIn 0.5s ease-out;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 16px;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(74, 107, 255, 0.2);
    }
    
    textarea.form-control {
        min-height: 150px;
    }
    
    .file-upload {
        position: relative;
        margin-bottom: 20px;
    }
    
    .file-upload-input {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }
    
    .file-upload-label {
        display: block;
        padding: 30px;
        border: 2px dashed #ddd;
        border-radius: 8px;
        text-align: center;
        transition: all 0.3s;
    }
    
    .file-upload-label:hover {
        border-color: var(--primary);
        background: #f5f8ff;
    }
    
    .file-upload-icon {
        font-size: 2rem;
        color: var(--primary);
        margin-bottom: 10px;
    }
    
    .file-upload-text {
        font-size: 1rem;
        color: var(--gray);
    }
    
    .file-name {
        margin-top: 10px;
        font-size: 0.9rem;
        color: var(--primary);
        display: none;
    }
    
    .btn-submit {
        width: 100%;
        padding: 12px;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .btn-submit:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .alert {
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
    
    .alert.error {
        background: #ffebee;
        color: #c62828;
        border-left: 4px solid #c62828;
    }
    
    .alert.success {
        background: #e8f5e9;
        color: #2e7d32;
        border-left: 4px solid #2e7d32;
    }
    
    .two-columns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    @media (max-width: 768px) {
        .two-columns {
            grid-template-columns: 1fr;
        }
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Create New Assignment</h1>
    
    <?php if ($error): ?>
        <div class="alert error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php else: ?>
        <form enctype="multipart/form-data" method="POST" class="assignment-form-container" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            
            <div class="form-group">
                <label for="title">Assignment Title *</label>
                <input type="text" id="title" name="title" class="form-control" required 
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control"><?php 
                    echo htmlspecialchars($_POST['description'] ?? ''); 
                ?></textarea>
            </div>
            
            <div class="two-columns">
                <div class="form-group">
                    <label for="class_id">Class *</label>
                    <select id="class_id" name="class_id" class="form-control" required>
                        <option value="">Select a class</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo $class['class_id']; ?>" 
                                <?php echo (isset($_POST['class_id']) && $_POST['class_id'] == $class['class_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="due_date">Due Date *</label>
                    <input type="datetime-local" id="due_date" name="due_date" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="two-columns">
                <div class="form-group">
                    <label for="max_points">Maximum Points (Optional)</label>
                    <input type="number" id="max_points" name="max_points" class="form-control" min="0" step="0.01"
                           value="<?php echo htmlspecialchars($_POST['max_points'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Attachment (Optional)</label>
                    <div class="file-upload">
                        <input type="file" id="attachment" name="assignment_file" class="file-upload-input" 
                               accept=".pdf,.doc,.docx,.ppt,.pptx">
                        <label for="attachment" class="file-upload-label">
                            <div class="file-upload-icon">📎</div>
                            <div class="file-upload-text">Click to upload file (PDF, DOC, PPT)</div>
                            <div class="file-name" id="fileName"></div>
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                Create Assignment
            </button>
        </form>
    <?php endif; ?>
</div>

<script>
    // File upload display
    document.getElementById('attachment').addEventListener('change', function(e) {
        const fileNameDisplay = document.getElementById('fileName');
        if (this.files.length > 0) {
            fileNameDisplay.textContent = this.files[0].name;
            fileNameDisplay.style.display = 'block';
        } else {
            fileNameDisplay.style.display = 'none';
        }
    });
    
    // Form submission animation
    document.querySelector('form').addEventListener('submit', function(e) {
        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="spinner"></span> Creating Assignment...';
        btn.disabled = true;
        
        // Add spinner CSS
        const style = document.createElement('style');
        style.textContent = `
            .spinner {
                display: inline-block;
                width: 16px;
                height: 16px;
                border: 2px solid rgba(255,255,255,0.3);
                border-radius: 50%;
                border-top-color: white;
                animation: spin 1s ease-in-out infinite;
            }
            
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    });
    
    // Set minimum datetime for due date (current time)
    const now = new Date();
    // Format as YYYY-MM-DDTHH:MM (local datetime)
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    
    document.getElementById('due_date').min = `${year}-${month}-${day}T${hours}:${minutes}`;
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
