<?php
$pageTitle = "Announcements";
require_once '../includes/config.php';
require_once '../includes/db.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$classFilter = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

// Base query for announcements
$sql = "SELECT a.announcement_id, a.title, a.content, a.created_at,
               c.class_id, c.class_name, c.class_color,
               u.username AS teacher_name
        FROM announcements a
        JOIN classes c ON a.class_id = c.class_id
        JOIN users u ON c.teacher_id = u.user_id
        JOIN class_members cm ON c.class_id = cm.class_id
        WHERE cm.user_id = :userId AND cm.status = 'active'";

$params = ['userId' => $userId];

// Add class filter if specified
if ($classFilter > 0) {
    $sql .= " AND a.class_id = :classId";
    $params['classId'] = $classFilter;
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

// Get student's classes for filter dropdown
$classes = getUserClasses($pdo, $userId, 'student');

include '../includes/header.php';
?>

<style>
    .announcements-container {
        margin-top: 20px;
    }
    
    .filters {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
        align-items: center;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .filter-label {
        font-weight: 600;
        white-space: nowrap;
    }
    
    .filter-select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        min-width: 200px;
    }
    
    .btn {
        padding: 8px 15px;
        border-radius: 4px;
        text-decoration: none;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
        border: none;
        cursor: pointer;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #f5f5f5;
        color: var(--dark);
        border: 1px solid #ddd;
    }
    
    .announcement-list {
        display: grid;
        gap: 15px;
    }
    
    .announcement-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: all 0.3s;
    }
    
    .announcement-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .announcement-card-header {
        padding: 15px;
        background: var(--primary);
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .announcement-card-title {
        margin: 0;
        font-size: 1.1rem;
        flex: 1;
    }
    
    .class-tag {
        background: rgba(255,255,255,0.2);
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        margin-left: 10px;
    }
    
    .announcement-card-body {
        padding: 15px;
    }
    
    .announcement-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 10px;
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .announcement-card-content {
        line-height: 1.6;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .announcement-card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 15px 15px;
    }
    
    .announcement-date {
        font-size: 0.8rem;
        color: var(--gray);
    }
    
    .empty-state {
        text-align: center;
        padding: 40px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .empty-state-icon {
        font-size: 2.5rem;
        opacity: 0.5;
        margin-bottom: 15px;
    }
    
    @media (max-width: 768px) {
        .filters {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .announcement-card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .class-tag {
            margin-left: 0;
        }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Announcements</h1>
    
    <div class="filters">
        <div class="filter-group">
            <label for="classFilter" class="filter-label">Filter by Class:</label>
            <select id="classFilter" class="filter-select" onchange="applyFilters()">
                <option value="0">All Classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>"
                        <?php echo $classFilter === $class['class_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button onclick="resetFilters()" class="btn btn-secondary">
            Reset Filters
        </button>
    </div>
    
    <div class="announcements-container">
        <?php if (empty($announcements)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📢</div>
                <h3>No announcements found</h3>
                <p>You don't have any announcements yet. Check back later!</p>
            </div>
        <?php else: ?>
            <div class="announcement-list">
                <?php foreach ($announcements as $announcement): 
                    $createdAt = new DateTime($announcement['created_at']);
                    $contentPreview = strlen($announcement['content']) > 200 
                        ? substr($announcement['content'], 0, 200) . '...' 
                        : $announcement['content'];
                ?>
                    <div class="announcement-card" style="border-left: 4px solid <?php echo $announcement['class_color']; ?>">
                        <div class="announcement-card-header" style="background: <?php echo $announcement['class_color']; ?>">
                            <h3 class="announcement-card-title"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                            <span class="class-tag"><?php echo htmlspecialchars($announcement['class_name']); ?></span>
                        </div>
                        <div class="announcement-card-body">
                            <div class="announcement-card-meta">
                                <span>Posted by <?php echo htmlspecialchars($announcement['teacher_name']); ?></span>
                                <span><?php echo $createdAt->format('M j, Y \a\t g:i A'); ?></span>
                            </div>
                            <div class="announcement-card-content">
                                <?php echo nl2br(htmlspecialchars($contentPreview)); ?>
                            </div>
                        </div>
                        <div class="announcement-card-footer">
                            <span class="announcement-date">
                                <?php echo time_elapsed_string($announcement['created_at']); ?>
                            </span>
                            <a href="view-announcement.php?id=<?php echo $announcement['announcement_id']; ?>" class="btn btn-primary">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function applyFilters() {
        const classId = document.getElementById('classFilter').value;
        if (classId > 0) {
            window.location.href = `announcements.php?class_id=${classId}`;
        } else {
            window.location.href = 'announcements.php';
        }
    }
    
    function resetFilters() {
        window.location.href = 'announcements.php';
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

<?php 
// Helper function to show time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    // Calculate weeks separately without modifying the DateInterval object
    $weeks = floor($diff->d / 7);
    $days = $diff->d % 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    // Replace the days with our calculated weeks and remaining days
    $values = array(
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $weeks,
        'd' => $days,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s,
    );
    
    $result = array();
    foreach ($string as $k => $v) {
        if ($values[$k]) {
            $result[] = $values[$k] . ' ' . $v . ($values[$k] > 1 ? 's' : '');
        }
    }

    if (!$full) $result = array_slice($result, 0, 1);
    return $result ? implode(', ', $result) . ' ago' : 'just now';
}


include '../includes/footer.php'; 
?>