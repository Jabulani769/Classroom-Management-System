<!-- teacher/classes.php -->
<?php
$pageTitle = "My Classes";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only teachers can view this page
if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$classes = getUserClasses($pdo, $userId, 'teacher');

include '../includes/header.php';
?>

<style>
    .classes-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }
    
    .class-card {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
        position: relative;
    }
    
    .class-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.15);
    }
    
    .class-card .header {
        height: 100px;
        background: var(--primary);
        position: relative;
    }
    
    .class-card .content {
        padding: 20px;
    }
    
    .class-card h3 {
        margin-bottom: 10px;
    }
    
    .class-card .class-code {
        background: #f5f5f5;
        padding: 5px 10px;
        border-radius: 4px;
        font-family: monospace;
        display: inline-block;
        margin-top: 10px;
        font-size: 0.9rem;
    }
    
    .class-card .stats {
        display: flex;
        justify-content: space-between;
        margin-top: 15px;
        font-size: 0.9rem;
    }
    
    .class-card .stat {
        text-align: center;
    }
    
    .class-card .stat .number {
        font-weight: bold;
        font-size: 1.1rem;
    }
    
    .create-class-card {
        display: flex;
        align-items: center;
        justify-content: center;
        background: white;
        border-radius: 8px;
        border: 2px dashed #ddd;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .create-class-card:hover {
        border-color: var(--primary);
        background: #f5f8ff;
    }
    
    .create-class-card .content {
        text-align: center;
        padding: 20px;
    }
    
    .create-class-card .icon {
        font-size: 2rem;
        margin-bottom: 10px;
        color: var(--primary);
    }

    @media (max-width: 768px) {
        .classes-container {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    @media (max-width: 480px) {
        .classes-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="content-area">    
    <div class="classes-container">
        <?php foreach ($classes as $class): 
            // Get student count for this class
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM class_members 
                                  WHERE class_id = ? AND status = 'active'");
            $stmt->execute([$class['class_id']]);
            $studentCount = $stmt->fetch()['count'];
            
            // Get assignment count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assignments 
                                  WHERE class_id = ?");
            $stmt->execute([$class['class_id']]);
            $assignmentCount = $stmt->fetch()['count'];
        ?>
            <div class="class-card" onclick="location.href='class.php?id=<?php echo $class['class_id']; ?>'">
                <div class="content">
                    <h3><?php echo htmlspecialchars($class['class_name']); ?></h3>
                    <div class="class-code">Code: <?php echo htmlspecialchars($class['class_code']); ?></div>
                    
                    <div class="stats">
                        <div class="stat">
                            <div class="number"><?php echo $studentCount; ?></div>
                            <div class="label">Students</div>
                        </div>
                        <div class="stat">
                            <div class="number"><?php echo $assignmentCount; ?></div>
                            <div class="label">Assignments</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="class-card create-class-card" onclick="location.href='create-class.php'">
            <div class="content">
                <div class="icon">+</div>
                <h3>Create New Class</h3>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>