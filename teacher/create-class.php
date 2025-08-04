<!-- teacher/create-class.php -->
<?php
$pageTitle = "Create New Class";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only teachers can create classes
if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $className = trim($_POST['class_name']);
    $description = trim($_POST['description']);
    $classColor = $_POST['class_color'] ?? '#3f51b5';
    
    // Generate unique class code
    $classCode = generateClassCode();
    
    try {
        $stmt = $pdo->prepare("INSERT INTO classes (class_name, class_code, teacher_id, description, class_color) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$className, $classCode, $userId, $description, $classColor]);
        
        $classId = $pdo->lastInsertId();
        
        // Redirect to class page with success message
        $_SESSION['flash_message'] = "Class created successfully! Your class code is: $classCode";
        header("Location: class.php?id=$classId");
        exit();
    } catch (PDOException $e) {
        $error = "Error creating class: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<style>
    .create-class-form {
        max-width: 600px;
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
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 16px;
        transition: border-color 0.3s;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
    }
    
    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }
    
    .color-options {
        display: flex;
        gap: 10px;
        margin-top: 10px;
    }
    
    .color-option {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        border: 2px solid transparent;
        transition: transform 0.2s;
    }
    
    .color-option:hover {
        transform: scale(1.1);
    }
    
    .color-option.selected {
        border-color: #333;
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
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Create New Class</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert error" style="max-width: 600px; margin: 0 auto 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="create-class-form" id="createClassForm">
        <div class="form-group">
            <label for="class_name">Class Name</label>
            <input type="text" id="class_name" name="class_name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description (Optional)</label>
            <textarea id="description" name="description" class="form-control"></textarea>
        </div>
        
        <div class="form-group">
            <label>Class Color</label>
            <input type="hidden" id="class_color" name="class_color" value="#3f51b5">
            <div class="color-options">
                <div class="color-option selected" style="background: #3f51b5;" data-color="#3f51b5"></div>
                <div class="color-option" style="background: #4CAF50;" data-color="#4CAF50"></div>
                <div class="color-option" style="background: #FF5722;" data-color="#FF5722"></div>
                <div class="color-option" style="background: #9C27B0;" data-color="#9C27B0"></div>
                <div class="color-option" style="background: #2196F3;" data-color="#2196F3"></div>
                <div class="color-option" style="background: #607D8B;" data-color="#607D8B"></div>
            </div>
        </div>
        
        <button type="submit" class="btn-submit">
            <span>🏫</span> Create Class
        </button>
    </form>
</div>

<script>
    // Color selection
    document.querySelectorAll('.color-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.color-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            this.classList.add('selected');
            document.getElementById('class_color').value = this.dataset.color;
        });
    });
    
    // Form submission animation
    document.getElementById('createClassForm').addEventListener('submit', function(e) {
        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="spinner"></span> Creating...';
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