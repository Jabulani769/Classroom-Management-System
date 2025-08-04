<!-- student/join-class.php -->
<?php
$pageTitle = "Join Class";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only students can join classes
if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classCode = trim($_POST['class_code']);
    
    // Validate class code
    if (empty($classCode)) {
        $error = "Please enter a class code";
    } else {
        // Check if class exists
        $stmt = $pdo->prepare("SELECT class_id FROM classes WHERE class_code = ? AND is_active = 1");
        $stmt->execute([$classCode]);
        $class = $stmt->fetch();
        
        if ($class) {
            // Check if student is already in the class
            $stmt = $pdo->prepare("SELECT 1 FROM class_members 
                                  WHERE class_id = ? AND user_id = ?");
            $stmt->execute([$class['class_id'], $userId]);
            
            if ($stmt->fetch()) {
                $error = "You are already a member of this class";
            } else {
                // Join the class
                $stmt = $pdo->prepare("INSERT INTO class_members (class_id, user_id) 
                                      VALUES (?, ?)");
                $stmt->execute([$class['class_id'], $userId]);
                
                $success = "You have successfully joined the class!";
            }
        } else {
            $error = "Invalid class code or class is no longer active";
        }
    }
}

include '../includes/header.php';
?>

<style>
    .join-class-container {
        max-width: 500px;
        margin: 0 auto;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        animation: fadeIn 0.5s ease-out;
    }
    
    .join-class-container h1 {
        margin-bottom: 20px;
        text-align: center;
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
    <div class="join-class-container">
        <h1>Join a Class</h1>
        
        <?php if ($error): ?>
            <div class="alert error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success">
                <?php echo htmlspecialchars($success); ?>
                <p>You will be redirected to your dashboard shortly...</p>
            </div>
            <script>
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 2000);
            </script>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label for="class_code">Enter Class Code</label>
                    <input type="text" id="class_code" name="class_code" class="form-control" 
                           placeholder="e.g., ABCD1234" required>
                </div>
                
                <button type="submit" class="btn-submit">
                    Join Class
                </button>
            </form>
            
            <div style="margin-top: 20px; text-align: center;">
                <p>Get the class code from your teacher</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>