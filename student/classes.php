
<?php
$pageTitle = "My Classes";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only students can access this page
if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle class joining
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_code'])) {
    $classCode = trim($_POST['class_code']);
    
    if (empty($classCode)) {
        $error = "Please enter a class code";
    } else {
        // Check if class exists and is active
        $stmt = $pdo->prepare("SELECT class_id, class_name FROM classes 
                              WHERE class_code = ? AND is_active = 1");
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
                try {
                    $stmt = $pdo->prepare("INSERT INTO class_members 
                                          (class_id, user_id) 
                                          VALUES (?, ?)");
                    $stmt->execute([$class['class_id'], $userId]);
                    
                    $success = "You have successfully joined " . htmlspecialchars($class['class_name']);
                    
                    // Clear the form
                    $_POST['class_code'] = '';
                    
                } catch (PDOException $e) {
                    $error = "Error joining class: " . $e->getMessage();
                }
            }
        } else {
            $error = "Invalid class code or class is no longer active";
        }
    }
}

// Get student's current classes with student counts
$currentClasses = [];
$stmt = $pdo->prepare("SELECT c.class_id, c.class_name, c.class_code, c.class_color, 
                              u.username as teacher_name,
                              (SELECT COUNT(*) FROM class_members 
                               WHERE class_id = c.class_id AND status = 'active') as student_count
                       FROM classes c
                       JOIN users u ON c.teacher_id = u.user_id
                       JOIN class_members cm ON c.class_id = cm.class_id
                       WHERE cm.user_id = ? AND cm.status = 'active'
                       ORDER BY c.class_name");
$stmt->execute([$userId]);
$currentClasses = $stmt->fetchAll();

// Get other available classes (that student isn't enrolled in)
$availableClasses = [];
if (!empty($currentClasses)) {
    $excludedIds = array_column($currentClasses, 'class_id');
    $placeholders = rtrim(str_repeat('?,', count($excludedIds)), ',');
    
    $sql = "SELECT c.class_id, c.class_name, c.class_code, c.class_color, 
                   u.username as teacher_name, 
                   (SELECT COUNT(*) FROM class_members 
                    WHERE class_id = c.class_id AND status = 'active') as student_count
            FROM classes c
            JOIN users u ON c.teacher_id = u.user_id
            WHERE c.is_active = 1 AND c.class_id NOT IN ($placeholders)
            ORDER BY c.class_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($excludedIds);
    $availableClasses = $stmt->fetchAll();
}

include '../includes/header.php';
?>

<style>
    a {
        text-decoration: none;
    }
    .classes-container {
        margin-top: 20px;
    }
    
    .join-class-form {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }
    
    .form-group {
        margin-bottom: 15px;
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
    }
    
    .btn {
        padding: 10px 20px;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
        border: none;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .class-section {
        margin-bottom: 30px;
    }
    
    .section-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 15px;
        color: var(--primary);
    }
    
    .class-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 15px;
    }
    
    .class-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: all 0.3s;
        border-left: 4px solid var(--primary);
    }
    
    .class-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .class-card-header {
        padding: 15px;
        color: white;
    }
    
    .class-card-body {
        padding: 15px;
    }
    
    .class-card-title {
        margin: 0 0 10px 0;
        font-size: 1.1rem;
    }
    
    .class-card-meta {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 10px;
    }
    
    .student-count {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .class-card-footer {
        padding: 0 15px 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .btn-small {
        padding: 6px 12px;
        font-size: 0.9rem;
    }
    
    .alert {
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
    
    .alert-error {
        background: #ffebee;
        color: #c62828;
        border-left: 4px solid #c62828;
    }
    
    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border-left: 4px solid #2e7d32;
    }
    
    .empty-state {
        text-align: center;
        padding: 30px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .empty-state-icon {
        font-size: 2rem;
        opacity: 0.5;
        margin-bottom: 15px;
    }
    
    @media (max-width: 768px) {
        .class-list {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="content-area">    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <div class="join-class-form">
        <h2 class="section-title">Join a New Class</h2>
        <form method="POST">
            <div class="form-group">
                <label for="class_code">Enter Class Code</label>
                <input type="text" id="class_code" name="class_code" class="form-control" 
                       value="<?php echo isset($_POST['class_code']) ? htmlspecialchars($_POST['class_code']) : ''; ?>" 
                       placeholder="enter code" required>
            </div>
            <button type="submit" class="btn btn-primary">
                Join Class
            </button>
        </form>
    </div>
    
    <div class="class-section">
        <h2 class="section-title">My Current Classes</h2>
        
        <?php if (empty($currentClasses)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🏫</div>
                <h3>No classes yet</h3>
                <p>Join your first class using a class code from your teacher</p>
            </div>
        <?php else: ?>
            <div class="class-list">
                <?php foreach ($currentClasses as $class): ?>
                    <div class="class-card" style="border-left-color: <?php echo $class['class_color']; ?>">
                        <div class="class-card-header" style="background: <?php echo $class['class_color']; ?>">
                            <h3 class="class-card-title"><?php echo htmlspecialchars($class['class_name']); ?></h3>
                        </div>
                        <div class="class-card-body">
                            <div class="class-card-meta">
                                <div>Teacher: <?php echo htmlspecialchars($class['teacher_name']); ?></div>
                                <div class="student-count">
                                    <span><i class="fa-solid fa-users"></i></span>
                                    <span><?php echo $class['student_count']; ?> students</span>
                                </div>
                            </div>
                        </div>
                        <div class="class-card-footer">
                            <span class="class-code">Code: <?php echo htmlspecialchars($class['class_code']); ?></span>
                            <a href="class.php?id=<?php echo $class['class_id']; ?>" class="btn btn-primary btn-small">
                                View Class
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($availableClasses)): ?>
        <div class="class-section">
            <h2 class="section-title">Other Available Classes</h2>
            <div class="class-list">
                <?php foreach ($availableClasses as $class): ?>
                    <div class="class-card" style="border-left-color: <?php echo $class['class_color']; ?>">
                        <div class="class-card-header" style="background: <?php echo $class['class_color']; ?>">
                            <h3 class="class-card-title"><?php echo htmlspecialchars($class['class_name']); ?></h3>
                        </div>
                        <div class="class-card-body">
                            <div class="class-card-meta">
                                <div>Teacher: <?php echo htmlspecialchars($class['teacher_name']); ?></div>
                                <div class="student-count">
                                    <span>👥</span>
                                    <span><?php echo $class['student_count']; ?> students</span>
                                </div>
                            </div>
                        </div>
                        <div class="class-card-footer">
                            <span>Ask teacher for code</span>
                            <button class="btn btn-primary btn-small" 
                                    onclick="document.getElementById('class_code').value = '<?php echo htmlspecialchars($class['class_code']); ?>'">
                                Use This Code
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // Add animation when page loads
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.class-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.5s ease ' + (index * 0.1) + 's';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);
        });
    });
</script>

<?php include '../includes/footer.php'; ?>