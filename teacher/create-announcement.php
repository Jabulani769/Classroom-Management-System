<?php
$pageTitle = "Create Announcement";
require_once '../includes/config.php';
require_once '../includes/db.php';

if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Get teacher's classes
$classes = getUserClasses($pdo, $userId, 'teacher');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $classId = $_POST['class_id'];
    
    if (empty($title) || empty($content) || empty($classId)) {
        $error = "All fields are required";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO announcements 
                                  (class_id, user_id, title, content) 
                                  VALUES (?, ?, ?, ?)");
            $stmt->execute([$classId, $userId, $title, $content]);
            
            $success = "Announcement created successfully!";
            // Clear form on success
            $title = $content = $classId = '';
            
        } catch (PDOException $e) {
            $error = "Error creating announcement: " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<style>
    .announcement-form-container {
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
        min-height: 200px;
        resize: vertical;
    }
    
    .btn-submit {
        background: var(--primary);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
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
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Create New Announcement</h1>
    
    <?php if ($error): ?>
        <div class="alert error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="announcement-form-container">
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" class="form-control" 
                   value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="class_id">Class</label>
            <select id="class_id" name="class_id" class="form-control" required>
                <option value="">Select a class</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>"
                        <?php echo (isset($classId) && $classId == $class['class_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="content">Content</label>
            <textarea id="content" name="content" class="form-control" required><?php 
                echo isset($content) ? htmlspecialchars($content) : ''; 
            ?></textarea>
        </div>
        
        <button type="submit" class="btn-submit">
            <span>📢</span> Post Announcement
        </button>
    </form>
</div>

<script>
    // Form submission animation
    document.querySelector('form').addEventListener('submit', function(e) {
        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="spinner"></span> Posting...';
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
</script>

<?php include '../includes/footer.php'; ?>