<?php
$pageTitle = "Announcement Details";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if announcement ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: announcements.php");
    exit();
}

$announcementId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

// Get announcement details with class information
$stmt = $pdo->prepare("SELECT a.*, c.class_name, c.class_color, u.username AS teacher_name
                      FROM announcements a
                      JOIN classes c ON a.class_id = c.class_id
                      JOIN users u ON c.teacher_id = u.user_id
                      WHERE a.announcement_id = ?");
$stmt->execute([$announcementId]);
$announcement = $stmt->fetch();

// Verify student has access to this announcement
$hasAccess = false;
if ($announcement) {
    $stmt = $pdo->prepare("SELECT 1 FROM class_members 
                          WHERE class_id = ? AND user_id = ? AND status = 'active'");
    $stmt->execute([$announcement['class_id'], $userId]);
    $hasAccess = (bool)$stmt->fetch();
}

if (!$announcement || !$hasAccess) {
    header("Location: announcements.php");
    exit();
}

// Mark announcement as read in notifications
$stmt = $pdo->prepare("UPDATE notifications 
                      SET is_read = 1 
                      WHERE user_id = ? AND link LIKE ?");
$stmt->execute([$userId, "%view-announcement.php?id=$announcementId%"]);

include '../includes/header.php';
?>

<style>
    .announcement-container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
        animation: fadeIn 0.5s ease-out;
    }
    
    .announcement-header {
        background: <?php echo $announcement['class_color']; ?>;
        color: white;
        padding: 25px;
    }
    
    .announcement-title {
        margin: 0;
        font-size: 1.5rem;
    }
    
    .announcement-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 15px;
        font-size: 0.9rem;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
        background: rgba(255,255,255,0.2);
        padding: 5px 10px;
        border-radius: 4px;
    }
    
    .announcement-content {
        padding: 25px;
        line-height: 1.7;
    }
    
    .announcement-actions {
        padding: 0 25px 25px;
        display: flex;
        justify-content: space-between;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 4px;
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #f5f5f5;
        color: var(--dark);
    }
    
    .btn-secondary:hover {
        background: #e0e0e0;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @media (max-width: 600px) {
        .announcement-meta {
            flex-direction: column;
            gap: 8px;
        }
        
        .announcement-actions {
            flex-direction: column;
            gap: 10px;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="content-area">
    <div class="announcement-container">
        <div class="announcement-header">
            <h1 class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></h1>
            <div class="announcement-meta">
                <div class="meta-item">
                    <span><?php echo htmlspecialchars($announcement['class_name']); ?></span>
                </div>
                <div class="meta-item">
                    <span><?php echo htmlspecialchars($announcement['teacher_name']); ?></span>
                </div>
                <div class="meta-item">
                    <span><?php echo date('M j, Y \a\t g:i A', strtotime($announcement['created_at'])); ?></span>
                </div>
            </div>
        </div>
        
        <div class="announcement-content">
            <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
        </div>
        
        <div class="announcement-actions">
            <a href="announcements.php" class="btn btn-secondary">
                <span>←</span> Back to Announcements
            </a>
            <a href="class.php?id=<?php echo $announcement['class_id']; ?>" class="btn btn-primary">
                Go to Class
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>