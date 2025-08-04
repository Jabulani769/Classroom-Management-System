<?php
$pageTitle = "Assignment Details";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if assignment ID is provided
if (!isset($_GET['id'])) {
    header("Location: assignments.php");
    exit();
}

$assignmentId = $_GET['id'];
$userId = $_SESSION['user_id'];

// Get assignment details - updated query
$stmt = $pdo->prepare("SELECT a.*, c.class_name, c.class_color, c.class_id, 
                       c.teacher_id, u.username as teacher_name
                       FROM assignments a
                       JOIN classes c ON a.class_id = c.class_id
                       JOIN users u ON c.teacher_id = u.user_id
                       WHERE a.assignment_id = ?");
$stmt->execute([$assignmentId]);
$assignment = $stmt->fetch();

// Verify assignment exists and teacher owns it
if (!$assignment || $assignment['teacher_id'] != $userId) {
    header("Location: assignments.php");
    exit();
}

// Get submission stats
$stmt = $pdo->prepare("SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as on_time,
                        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                        SUM(CASE WHEN grade IS NOT NULL THEN 1 ELSE 0 END) as graded
                       FROM submissions
                       WHERE assignment_id = ?");
$stmt->execute([$assignmentId]);
$stats = $stmt->fetch();

// Get class members count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM class_members 
                      WHERE class_id = ? AND status = 'active'");
$stmt->execute([$assignment['class_id']]);
$classSize = $stmt->fetch()['count'];

include '../includes/header.php';
?>
<style>
    .assignment-header {
        background: <?php echo $assignment['class_color']; ?>;
        color: white;
        padding: 30px;
        border-radius: 8px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
    }
    
    .assignment-header h1 {
        margin-bottom: 10px;
    }
    
    .assignment-meta {
        display: flex;
        gap: 20px;
        margin-top: 15px;
        flex-wrap: wrap;
    }
    
    .meta-item {
        background: rgba(255,255,255,0.2);
        padding: 8px 15px;
        border-radius: 4px;
        font-size: 0.9rem;
    }
    
    .assignment-content {
        background: white;
        border-radius: 8px;
        padding: 30px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }
    
    .assignment-description {
        line-height: 1.6;
        margin-bottom: 20px;
    }
    
    .attachment-container {
        margin-top: 20px;
        border-top: 1px solid #eee;
        padding-top: 20px;
    }
    
    .attachment-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        background: #f5f5f5;
        border-radius: 4px;
        text-decoration: none;
        color: #333;
        transition: all 0.3s;
    }
    
    .attachment-link:hover {
        background: #e9e9e9;
        transform: translateY(-2px);
    }
    
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        text-align: center;
    }
    
    .stat-card .number {
        font-size: 2rem;
        font-weight: bold;
        color: <?php echo $assignment['class_color']; ?>;
        margin-bottom: 5px;
    }
    
    .stat-card .label {
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .progress-container {
        margin-top: 10px;
        height: 8px;
        background: #f0f0f0;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-bar {
        height: 100%;
        background: <?php echo $assignment['class_color']; ?>;
    }
    
    .action-buttons {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        flex-wrap: wrap;
    }
    
    .action-btn {
        padding: 12px 20px;
        border-radius: 4px;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .action-btn.primary {
        background: var(--primary);
        color: white;
        border: none;
    }
    
    .action-btn.primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .action-btn.secondary {
        background: white;
        color: var(--primary);
        border: 1px solid var(--primary);
    }
    
    .action-btn.secondary:hover {
        background: #f5f8ff;
        transform: translateY(-2px);
    }
    
    @media (max-width: 768px) {
        .stats-container {
            grid-template-columns: 1fr 1fr;
        }
        
        .assignment-meta {
            flex-direction: column;
            gap: 10px;
        }
    }
    
    @media (max-width: 480px) {
        .stats-container {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .action-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="content-area">
    <div class="assignment-header">
        <h1><?php echo htmlspecialchars($assignment['title']); ?></h1>
        <p>For <?php echo htmlspecialchars($assignment['class_name']); ?></p>
        
        <div class="assignment-meta">
            <div class="meta-item">
                <span>📅</span> Due: <?php echo (new DateTime($assignment['due_date']))->format('M j, Y g:i A'); ?>
            </div>
            
            <?php if ($assignment['max_points']): ?>
                <div class="meta-item">
                    <span>🏆</span> Max Points: <?php echo $assignment['max_points']; ?>
                </div>
            <?php endif; ?>
            
            <div class="meta-item">
                <span>👨‍🏫</span> Created by <?php echo htmlspecialchars($assignment['teacher_name']); ?>
            </div>
        </div>
    </div>
    
    <div class="stats-container">
        <div class="stat-card">
            <div class="number"><?php echo $stats['total'] ?? 0; ?>/<?php echo $classSize; ?></div>
            <div class="label">Submissions</div>
            <div class="progress-container">
                <div class="progress-bar" style="width: <?php echo $classSize > 0 ? ($stats['total'] / $classSize * 100) : 0; ?>%"></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="number"><?php echo $stats['on_time'] ?? 0; ?></div>
            <div class="label">On Time</div>
        </div>
        
        <div class="stat-card">
            <div class="number"><?php echo $stats['late'] ?? 0; ?></div>
            <div class="label">Late</div>
        </div>
        
        <div class="stat-card">
            <div class="number"><?php echo $stats['graded'] ?? 0; ?></div>
            <div class="label">Graded</div>
            <div class="progress-container">
                <div class="progress-bar" style="width: <?php echo $stats['total'] > 0 ? ($stats['graded'] / $stats['total'] * 100) : 0; ?>%"></div>
            </div>
        </div>
    </div>
    
    <div class="assignment-content">
        <h3>Assignment Description</h3>
        <div class="assignment-description">
            <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
        </div>
        
        <?php if (isset($assignment['attachment_path']) && !empty($assignment['attachment_path'])): ?>
            <div class="attachment-container">
                <h3>Attached File</h3>
                <a href="../uploads/assignments/<?php echo htmlspecialchars($assignment['attachment_path']); ?>" 
                class="attachment-link" download>
                    <span>📎</span>
                    <span>Download Attachment</span>
                </a>
            </div>
        <?php endif; ?>
    </div>


    <div class="action-buttons">
        <button class="action-btn primary" 
                onclick="window.location.href='grade-assignment.php?id=<?= htmlspecialchars($assignmentId) ?>'">
            <span>📝</span> Grade Submissions
        </button>

        <button class="action-btn secondary" 
                onclick="location.href='assignments.php'">
            <span>←</span> Back to Assignments
        </button>
    </div>
</div>

<?php include '../includes/footer.php'; ?>