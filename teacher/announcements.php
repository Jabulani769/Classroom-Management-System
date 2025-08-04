<?php
$pageTitle = "Announcements";
require_once '../includes/config.php';
require_once '../includes/db.php';

if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$classFilter = $_GET['class_id'] ?? '';

$sql = "SELECT a.announcement_id, a.title, a.content, a.created_at, 
               c.class_id, c.class_name, c.class_color
        FROM announcements a
        JOIN classes c ON a.class_id = c.class_id
        WHERE c.teacher_id = :userId";

$params = ['userId' => $userId];

if (!empty($classFilter)) {
    $sql .= " AND a.class_id = :classId";
    $params['classId'] = $classFilter;
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

// Get teacher's classes for filter dropdown
$classes = getUserClasses($pdo, $userId, 'teacher');

// Handle deletion if ?delete=ID is set
if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];

    // Fetch the announcement and confirm ownership/admin
    $stmt = $pdo->prepare("
        SELECT a.announcement_id, c.teacher_id
        FROM announcements a
        JOIN classes c ON a.class_id = c.class_id
        WHERE a.announcement_id = :id
    ");
    $stmt->execute(['id' => $deleteId]);
    $announcement = $stmt->fetch();

    if ($announcement) {
        if ($announcement['teacher_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'admin') {
            $deleteStmt = $pdo->prepare("DELETE FROM announcements WHERE announcement_id = :id");
            $deleteStmt->execute(['id' => $deleteId]);
            $_SESSION['success'] = "Announcement deleted successfully.";
        } else {
            $_SESSION['error'] = "You are not authorized to delete this announcement.";
        }
    } else {
        $_SESSION['error'] = "Announcement not found.";
    }

    // Redirect to remove query string
    header("Location: announcements.php" . (!empty($classFilter) ? "?class_id=$classFilter" : ""));
    exit();
}


include '../includes/header.php';
?>

<style>
    .announcements-container {
        margin-top: 20px;
    }
    
    .filters {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .filter-label {
        font-weight: 600;
    }
    
    .filter-select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background: white;
    }
    
    .filter-btn {
        padding: 8px 15px;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .filter-btn:hover {
        background: var(--primary-dark);
    }
    
    .announcement-list {
        display: grid;
        gap: 15px;
    }
    
    .announcement-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transition: all 0.3s;
        border-left: 4px solid var(--primary);
    }
    
    .announcement-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .announcement-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 10px;
    }
    
    .announcement-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 5px;
    }
    
    .class-tag {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        background: #f5f5f5;
        margin-right: 10px;
    }
    
    .announcement-date {
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 10px;
    }
    
    .announcement-content {
        margin: 15px 0;
        line-height: 1.6;
    }
    
    .announcement-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
    }
    
    .action-btn {
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s;
        border: 1px solid #ddd;
        background: white;
    }
    
    .action-btn:hover {
        background: #f5f5f5;
    }
    
    .action-btn.delete {
        color: var(--danger);
        border-color: var(--danger);
    }
    
    .action-btn.delete:hover {
        background: #ffebee;
    }
    
    .no-announcements {
        text-align: center;
        padding: 40px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    @media (max-width: 768px) {
        .filters {
            flex-direction: column;
        }
        
        .announcement-header {
            flex-direction: column;
            gap: 10px;
        }
        
        .announcement-actions {
            flex-wrap: wrap;
        }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Announcements</h1>
    
    <div class="filters">
        <div class="filter-group">
            <span class="filter-label">Class:</span>
            <select class="filter-select" id="classFilter">
                <option value="">All Classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>" 
                        <?php echo $classFilter == $class['class_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button class="filter-btn" onclick="applyFilters()">Apply Filters</button>
        <button class="filter-btn" onclick="resetFilters()">Reset</button>
        <button class="filter-btn" onclick="location.href='create-announcement.php'">
            + New Announcement
        </button>
    </div>
    
    <div class="announcements-container">
        <?php if (empty($announcements)): ?>
            <div class="no-announcements">
                <h3>No announcements found</h3>
                <p>Create your first announcement to share with your class</p>
                <button onclick="location.href='create-announcement.php'" class="btn-primary">
                    Create Announcement
                </button>
            </div>
        <?php else: ?>
            <div class="announcement-list">
                <?php foreach ($announcements as $announcement): 
                    $createdAt = new DateTime($announcement['created_at']);
                ?>
                    <div class="announcement-card" style="border-left-color: <?php echo $announcement['class_color']; ?>">
                        <div class="announcement-header">
                            <div>
                                <h3 class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                <span class="class-tag" style="background: <?php echo $announcement['class_color']; ?>20; color: <?php echo $announcement['class_color']; ?>">
                                    <?php echo htmlspecialchars($announcement['class_name']); ?>
                                </span>
                                <span class="announcement-date">
                                    Posted: <?php echo $createdAt->format('M j, Y g:i A'); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="announcement-content">
                            <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                        </div>
                        
                        <div class="announcement-actions">
                            <button class="action-btn delete" 
                                    onclick="confirmDelete(<?php echo $announcement['announcement_id']; ?>)">
                                Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Apply filters
    function applyFilters() {
        const classFilter = document.getElementById('classFilter').value;
        let url = 'announcements.php';
        
        if (classFilter) {
            url += '?class_id=' + classFilter;
        }
        
        window.location.href = url;
    }
    
    // Reset filters
    function resetFilters() {
        window.location.href = 'announcements.php';
    }
    
    // Confirm before deleting
    function confirmDelete(announcementId) {
        if (confirm('Are you sure you want to delete this announcement?')) {
            window.location.href = `announcements.php?delete=${announcementId}`;
        }
    }
    
    // Add animation when page loads
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.announcement-card');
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