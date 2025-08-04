<?php
$pageTitle = "My Assignments";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only students can access this page
if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all'; // all, pending, submitted, graded
$classFilter = $_GET['class_id'] ?? '';

// Get student's assignments with submission status
$sql = "SELECT a.assignment_id, a.title, a.description, a.due_date, a.max_points,
               c.class_id, c.class_name, c.class_color,
               s.submission_id, s.submitted_at, s.status, s.grade, s.feedback
        FROM assignments a
        JOIN classes c ON a.class_id = c.class_id
        JOIN class_members cm ON c.class_id = cm.class_id
        LEFT JOIN submissions s ON a.assignment_id = s.assignment_id AND s.student_id = :userId
        WHERE cm.user_id = :userId AND cm.status = 'active'";

// Apply filters
$params = ['userId' => $userId];

if ($filter === 'pending') {
    $sql .= " AND (s.submission_id IS NULL OR s.status = 'draft') AND a.due_date > NOW()";
} elseif ($filter === 'submitted') {
    $sql .= " AND s.submission_id IS NOT NULL AND s.grade IS NULL";
} elseif ($filter === 'graded') {
    $sql .= " AND s.grade IS NOT NULL";
} elseif ($filter === 'late') {
    $sql .= " AND s.status = 'late'";
}

if (!empty($classFilter)) {
    $sql .= " AND a.class_id = :classId";
    $params['classId'] = $classFilter;
}

$sql .= " ORDER BY a.due_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

// Get student's classes for filter dropdown
$classes = getUserClasses($pdo, $userId, 'student');

include '../includes/header.php';
?>

<style>
    .assignments-container {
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
        min-width: 150px;
    }
    
    .btn {
        padding: 8px 15px;
        border-radius: 4px;
        text-decoration: none;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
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
    
    .btn-secondary {
        background: #f5f5f5;
        color: var(--dark);
        border: 1px solid #ddd;
    }
    
    .assignment-list {
        display: grid;
        gap: 15px;
    }
    
    .assignment-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: all 0.3s;
        border-left: 4px solid var(--primary);
    }
    
    .assignment-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .assignment-card-header {
        padding: 15px;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .assignment-card-title {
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
    
    .assignment-card-body {
        padding: 15px;
    }
    
    .assignment-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 10px;
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .assignment-card-description {
        line-height: 1.6;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .assignment-card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 15px 15px;
    }
    
    .assignment-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-pending {
        background: #fff3e0;
        color: #e65100;
    }
    
    .status-submitted {
        background: #e8f5e9;
        color: #2e7d32;
    }
    
    .status-late {
        background: #ffebee;
        color: #c62828;
    }
    
    .status-graded {
        background: #e3f2fd;
        color: #1565c0;
    }
    
    .grade-display {
        font-weight: bold;
    }
    
    .due-date {
        font-size: 0.9rem;
    }
    
    .btn-small {
        padding: 6px 12px;
        font-size: 0.9rem;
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
        
        .assignment-card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .class-tag {
            margin-left: 0;
        }
        
        .assignment-card-footer {
            flex-direction: column;
            gap: 10px;
            align-items: flex-start;
        }
    }
</style>

<div class="content-area">
    <h1 class="page-title">My Assignments</h1>
    
    <div class="filters">
        <div class="filter-group">
            <label for="statusFilter" class="filter-label">Filter by:</label>
            <select id="statusFilter" class="filter-select" onchange="applyFilters()">
                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Assignments</option>
                <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="submitted" <?php echo $filter === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                <option value="graded" <?php echo $filter === 'graded' ? 'selected' : ''; ?>>Graded</option>
                <option value="late" <?php echo $filter === 'late' ? 'selected' : ''; ?>>Late</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label for="classFilter" class="filter-label">Class:</label>
            <select id="classFilter" class="filter-select" onchange="applyFilters()">
                <option value="">All Classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?php echo $class['class_id']; ?>"
                        <?php echo $classFilter == $class['class_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button onclick="resetFilters()" class="btn btn-secondary">
            Reset Filters
        </button>
    </div>
    
    <div class="assignments-container">
        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3>No assignments found</h3>
                <p>You don't have any assignments matching these filters</p>
            </div>
        <?php else: ?>
            <div class="assignment-list">
                <?php foreach ($assignments as $assignment): 
                    $dueDate = new DateTime($assignment['due_date']);
                    $now = new DateTime();
                    $isPastDue = $dueDate < $now;
                    $hasSubmission = !empty($assignment['submission_id']);
                    $isGraded = !empty($assignment['grade']);
                    
                    // Determine status
                    if ($isGraded) {
                        $status = 'graded';
                        $statusText = 'Graded';
                    } elseif ($hasSubmission && $assignment['status'] === 'late') {
                        $status = 'late';
                        $statusText = 'Submitted Late';
                    } elseif ($hasSubmission) {
                        $status = 'submitted';
                        $statusText = 'Submitted';
                    } else {
                        $status = $isPastDue ? 'late' : 'pending';
                        $statusText = $isPastDue ? 'Late' : 'Pending';
                    }
                ?>
                    <div class="assignment-card" style="border-left-color: <?php echo $assignment['class_color']; ?>">
                        <div class="assignment-card-header" style="background: <?php echo $assignment['class_color']; ?>">
                            <h3 class="assignment-card-title"><?php echo htmlspecialchars($assignment['title']); ?></h3>
                            <span class="class-tag"><?php echo htmlspecialchars($assignment['class_name']); ?></span>
                        </div>
                        <div class="assignment-card-body">
                            <div class="assignment-card-meta">
                                <div class="due-date">
                                    <span>📅 Due: <?php echo $dueDate->format('M j, Y g:i A'); ?></span>
                                    <?php if ($isPastDue && !$hasSubmission): ?>
                                        <span style="color: var(--danger);">(Past Due)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="assignment-status status-<?php echo $status; ?>">
                                    <span><?php echo $statusText; ?></span>
                                    <?php if ($isGraded): ?>
                                        <span class="grade-display"><?php echo $assignment['grade']; ?>
                                            <?php if ($assignment['max_points']): ?>
                                                /<?php echo $assignment['max_points']; ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="assignment-card-description">
                                <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
                            </div>
                        </div>
                        <div class="assignment-card-footer">
                            <div>
                                <?php if ($status === 'graded' && !empty($assignment['feedback'])): ?>
                                    <span>Feedback available</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($status === 'pending' || $status === 'late'): ?>
                                    <a href="submit-assignment.php?id=<?php echo $assignment['assignment_id']; ?>" 
                                       class="btn btn-primary btn-small">
                                        <?php echo $status === 'late' ? 'Submit Late' : 'Submit Now'; ?>
                                    </a>
                                <?php elseif ($status === 'submitted'): ?>
                                    <a href="view-submission.php?id=<?php echo $assignment['submission_id']; ?>" 
                                       class="btn btn-primary btn-small">
                                        View Submission
                                    </a>
                                <?php elseif ($status === 'graded'): ?>
                                    <a href="view-submission.php?id=<?php echo $assignment['submission_id']; ?>" 
                                       class="btn btn-primary btn-small">
                                        View Details
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function applyFilters() {
        const statusFilter = document.getElementById('statusFilter').value;
        const classFilter = document.getElementById('classFilter').value;
        
        let url = 'assignments.php?filter=' + statusFilter;
        if (classFilter) {
            url += '&class_id=' + classFilter;
        }
        
        window.location.href = url;
    }
    
    function resetFilters() {
        window.location.href = 'assignments.php';
    }
    
    // Add animation when page loads
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.assignment-card');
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