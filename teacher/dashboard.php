<?php 
$pageTitle = "Teacher Dashboard";
require_once '../includes/config.php';
require_once '../includes/db.php';

if (isset($_GET['error'])) {
    $error = $_GET['error'];
    if ($error === 'submission_not_found') {
        echo '<div class="alert alert-danger">Submission not found.</div>';
    }
}


$userId = $_SESSION['user_id'];

// Get classes taught by this teacher
function getTeacherClasses($pdo, $userId) {
    $sql = "SELECT class_id, class_name, class_color FROM classes WHERE teacher_id = :userId AND is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get assignments needing grading
function getAssignmentsToGrade($pdo, $userId) {
    $sql = "SELECT a.assignment_id, a.title, a.due_date, c.class_name, c.class_color,
                   COUNT(s.submission_id) as total_submissions,
                   SUM(CASE WHEN s.grade IS NOT NULL AND s.grade != '' THEN 1 ELSE 0 END) as graded_count
            FROM assignments a
            JOIN classes c ON a.class_id = c.class_id
            LEFT JOIN submissions s ON a.assignment_id = s.assignment_id
            WHERE c.teacher_id = :userId
            AND a.due_date < NOW()
            GROUP BY a.assignment_id
            HAVING total_submissions > 0 AND graded_count < total_submissions
            ORDER BY a.due_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get upcoming assignments (not yet due)
function getUpcomingAssignments($pdo, $userId) {
    $sql = "SELECT a.assignment_id, a.title, a.due_date, c.class_name, c.class_color
            FROM assignments a
            JOIN classes c ON a.class_id = c.class_id
            WHERE c.teacher_id = :userId
            AND a.due_date >= NOW()
            ORDER BY a.due_date ASC
            LIMIT 5";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get recent announcements
function getRecentAnnouncements($pdo, $userId) {
    $sql = "SELECT a.announcement_id, a.title, a.created_at, c.class_name, c.class_color
            FROM announcements a
            JOIN classes c ON a.class_id = c.class_id
            WHERE c.teacher_id = :userId
            ORDER BY a.created_at DESC
            LIMIT 3";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$classes = getTeacherClasses($pdo, $userId);
$assignmentsToGrade = getAssignmentsToGrade($pdo, $userId);
$upcomingAssignments = getUpcomingAssignments($pdo, $userId);
$recentAnnouncements = getRecentAnnouncements($pdo, $userId);

include '../includes/header.php'; 
?>

<style>
    /* Universal notification alert styles using primary blue */
    .notification-alert {
        background: #fff;
        color: var(--primary, #1976d2);
        font-size: 1.05rem;
        margin-bottom: 24px;
        border-radius: 12px;
        box-shadow: 0 2px 8px 0 rgba(30, 42, 80, 0.18);
        padding: 18px 22px 12px 22px;
        position: relative;
    }
    .notification-alert strong {
        color: var(--primary, #1976d2);
        letter-spacing: 0.5px;
    }
    .notification-alert ul {
        margin: 12px 0 0 0;
        padding: 0;
        list-style: none;
    }
    .notification-alert li {
        margin-bottom: 10px;
        padding-left: 0;
        line-height: 1.6;
        font-size: 1em;
        border-left: 3px solid var(--primary, #1976d2);
        padding-left: 10px;
        background: rgba(25, 118, 210, 0.07);
        border-radius: 4px;
        list-style: none;
    }
    .clear-btn {
        background: linear-gradient(90deg, var(--primary, #adb3b9ff) 60%, #7394afff 100%);
        color: #fff;
        border: none;
        padding: 8px 22px;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s, box-shadow 0.2s;
        margin-left: 18px;
        box-shadow: 0 2px 8px 0 rgba(25, 118, 210, 0.10);
        outline: none;
    }
    .clear-btn:hover, .clear-btn:focus {
        background: linear-gradient(90deg, #1565c0 60%, var(--primary, #1976d2) 100%);
        color: #e3f2fd;
        box-shadow: 0 4px 16px 0 rgba(25, 118, 210, 0.18);
    }
    /* Teacher-specific styles */
    .dashboard-section {
        margin-bottom: 30px;
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }
    
    .section-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--primary);
    }
    
    .view-all {
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .upcoming-assignments,
    .grading-needed,
    .recent-announcements,
    .class-list {
        display: grid;
        gap: 15px;
    }
    
    .assignment-card,
    .announcement-card,
    .class-card {
        background: white;
        border-radius: 8px;
        padding: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border-left: 3px solid var(--primary);
    }
    
    .assignment-card:hover,
    .announcement-card:hover,
    .class-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .assignment-card h3,
    .announcement-card h3 {
        margin-bottom: 5px;
        font-size: 1rem;
    }
    
    .meta-info {
        display: flex;
        gap: 10px;
        font-size: 0.8rem;
        color: var(--gray);
        margin-bottom: 10px;
    }
    
    .class-tag {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        margin-right: 8px;
    }
    
    .progress-container {
        margin-top: 10px;
    }
    
    .progress-bar {
        height: 6px;
        background: #f0f0f0;
        border-radius: 3px;
        overflow: hidden;
        margin-bottom: 3px;
    }
    
    .progress-fill {
        height: 100%;
        background: var(--success);
    }
    
    .progress-text {
        font-size: 0.8rem;
        color: var(--gray);
    }
    
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }
    
    .action-btn {
        background: white;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .action-btn:hover {
        /* background: var(--primary); */
        color: black;
        transform: translateY(-3px);
    }
    
    .action-btn .icon {
        font-size: 1.5rem;
        margin-bottom: 8px;
    }
    
    .empty-state {
        text-align: center;
        padding: 30px;
        color: var(--gray);
    }
    
    .empty-state .icon {
        font-size: 2rem;
        margin-bottom: 10px;
        opacity: 0.5;
    }
    
    @media (max-width: 768px) {
        .quick-actions {
            grid-template-columns: 1fr 1fr;
        }
        
        .upcoming-assignments,
        .grading-needed,
        .recent-announcements,
        .class-list {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 480px) {
        .quick-actions {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="content-area">    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <div class="action-btn" onclick="location.href='create-assignment.php'">
            <span class="icon">📝</span>
            <span>Create Assignment</span>
        </div>
        <div class="action-btn" onclick="location.href='create-class.php'">
            <span class="icon">🏫</span>
            <span>Create Class</span>
        </div>
        <div class="action-btn" onclick="location.href='grade-submissions.php'">
            <span class="icon">✏️</span>
            <span>Grade Submissions</span>
        </div>
    </div>
    <!-- Alert for new submissions -->
    <?php
    // Handle clear notifications
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_notifications'])) {
        $_SESSION['cleared_notifications'] = $_POST['clear_ids'] ?? [];
    }
    $cleared = isset($_SESSION['cleared_notifications']) ? $_SESSION['cleared_notifications'] : [];
    if (!is_array($cleared)) $cleared = [];
    // Get recent ungraded submissions (last 5, not cleared)
    $stmt = $pdo->prepare("SELECT s.submission_id, s.submitted_at, u.username, a.title as assignment_title, c.class_name
        FROM submissions s
        JOIN users u ON s.student_id = u.user_id
        JOIN assignments a ON s.assignment_id = a.assignment_id
        JOIN classes c ON a.class_id = c.class_id
        WHERE c.teacher_id = ? AND (s.grade IS NULL OR s.grade = '')
        ORDER BY s.submitted_at DESC LIMIT 10");
    $stmt->execute([$userId]);
    $recentUngraded = array_filter($stmt->fetchAll(PDO::FETCH_ASSOC), function($row) use ($cleared) {
        return !in_array($row['submission_id'], $cleared);
    });
    ?>
    <?php if (!empty($recentUngraded)): ?>
        <form method="post" id="clearNotificationsForm">
        <div class="alert alert-warning notification-alert" style="margin-top:30px; position:relative; border-radius:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:1.1em; color:var(--primary);">New Submissions</strong>
                <button type="submit" name="clear_notifications" class="clear-btn">Clear All</button>
            </div>
            <ul style="margin:10px 0 0 18px;">
                <?php foreach ($recentUngraded as $sub): ?>
                    <li style="margin-bottom:7px;">
                        <input type="hidden" name="clear_ids[]" value="<?php echo $sub['submission_id']; ?>">
                        <span style="font-weight:600; color:var(--primary);"><?php echo htmlspecialchars($sub['username']); ?></span>
                        submitted <span style="font-weight:600; color:#333;">"<?php echo htmlspecialchars($sub['assignment_title']); ?>"</span>
                        for <span style="color:#666;">"<?php echo htmlspecialchars($sub['class_name']); ?>"</span>
                        <span style="color:#888; font-size:0.9em;">(<?php echo (new DateTime($sub['submitted_at']))->format('M j, Y g:i A'); ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        </form>


    <?php endif; ?>

    <?php
    // Get recent class joins (last 5)
    $stmt = $pdo->prepare("SELECT u.username, c.class_name, cm.joined_at
        FROM class_members cm
        JOIN users u ON cm.user_id = u.user_id
        JOIN classes c ON cm.class_id = c.class_id
        WHERE c.teacher_id = ? AND cm.status = 'active'
        ORDER BY cm.joined_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $recentJoins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <?php if (!empty($recentJoins)): ?>
        <div class="dashboard-section" style="margin-top:30px;">
            <h3 style="margin-bottom:12px; color:var(--primary);">Recent Class Joins</h3>
            <ul style="margin:0 0 0 18px;">
                <?php foreach ($recentJoins as $join): ?>
                    <li>
                        <span style="font-weight:600; color:var(--primary);"><?php echo htmlspecialchars($join['username']); ?></span>
                        joined <span style="color:#666;">"<?php echo htmlspecialchars($join['class_name']); ?>"</span>
                        <span style="color:#888; font-size:0.9em;">(<?php echo (new DateTime($join['joined_at']))->format('M j, Y g:i A'); ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>