<?php 
$pageTitle = "Admin Dashboard";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only allow admin access
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Get system statistics
function getSystemStats($pdo) {
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Active classes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes WHERE is_active = 1");
    $stats['active_classes'] = $stmt->fetch()['count'];
    
    // Assignments this week
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM assignments 
                         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['assignments_week'] = $stmt->fetch()['count'];
    
    // Submission rate
    $stmt = $pdo->query("SELECT 
                            (SELECT COUNT(*) FROM submissions WHERE status = 'submitted') as submitted,
                            (SELECT COUNT(*) FROM submissions WHERE status = 'late') as late,
                            (SELECT COUNT(*) FROM assignments) as total_assignments,
                            (SELECT COUNT(DISTINCT user_id) FROM class_members WHERE status = 'active') as total_students");
    $result = $stmt->fetch();
    
    $totalSubmissions = $result['submitted'] + $result['late'];
    $possibleSubmissions = $result['total_assignments'] * $result['total_students'];
    
    $stats['submission_rate'] = $possibleSubmissions > 0 
        ? round(($totalSubmissions / $possibleSubmissions) * 100) 
        : 0;
    
    return $stats;
}

// Get recent activity
function getRecentActivity($pdo) {
    $sql = "(
                SELECT 'assignment_created' as type, a.title, c.class_name, u.username, a.created_at as timestamp
                FROM assignments a
                JOIN classes c ON a.class_id = c.class_id
                JOIN users u ON c.teacher_id = u.user_id
                ORDER BY a.created_at DESC
                LIMIT 5
            ) UNION ALL (
                SELECT 'submission' as type, a.title, c.class_name, u.username, s.submitted_at as timestamp
                FROM submissions s
                JOIN assignments a ON s.assignment_id = a.assignment_id
                JOIN classes c ON a.class_id = c.class_id
                JOIN users u ON s.student_id = u.user_id
                ORDER BY s.submitted_at DESC
                LIMIT 5
            ) UNION ALL (
                SELECT 'grade' as type, a.title, c.class_name, u.username, s.graded_at as timestamp
                FROM submissions s
                JOIN assignments a ON s.assignment_id = a.assignment_id
                JOIN classes c ON a.class_id = c.class_id
                JOIN users u ON s.student_id = u.user_id
                WHERE s.graded_at IS NOT NULL
                ORDER BY s.graded_at DESC
                LIMIT 5
            ) ORDER BY timestamp DESC LIMIT 10";
    
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$stats = getSystemStats($pdo);
$activity = getRecentActivity($pdo);

include '../includes/header.php'; 
?>

<style>
    /* Admin-specific styles */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    .stat-card h3 {
        color: var(--gray);
        font-size: 1rem;
        margin-bottom: 10px;
    }

    .stat-card .value {
        font-size: 2rem;
        font-weight: bold;
        color: var(--primary);
    }

    .recent-activity {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .activity-item {
        padding: 10px 0;
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        align-items: center;
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--light-gray);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        flex-shrink: 0;
    }

    @media (max-width: 600px) {
        .stats-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="content-area">    
    <div class="stats-container">
        <div class="stat-card">
            <h3>Total Users</h3>
            <div class="value"><?php echo $stats['total_users']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Active Classes</h3>
            <div class="value"><?php echo $stats['active_classes']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Assignments This Week</h3>
            <div class="value"><?php echo $stats['assignments_week']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Submissions Rate</h3>
            <div class="value"><?php echo $stats['submission_rate']; ?>%</div>
        </div>
    </div>

    <div class="recent-activity">
        <h2>Recent Activity</h2>
        <div class="activity-list">
            <?php if (empty($activity)): ?>
                <div class="no-activity">
                    <p>No recent activity to display.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activity as $item): 
                    $timestamp = new DateTime($item['timestamp']);
                    $icon = '';
                    $action = '';
                    
                    switch ($item['type']) {
                        case 'assignment_created':
                            $icon = '📝';
                            $action = 'created assignment "' . $item['title'] . '" in "' . $item['class_name'] . '"';
                            break;
                        case 'submission':
                            $icon = '📤';
                            $action = 'submitted "' . $item['title'] . '" in "' . $item['class_name'] . '"';
                            break;
                        case 'grade':
                            $icon = '📊';
                            $action = 'graded "' . $item['title'] . '" in "' . $item['class_name'] . '"';
                            break;
                    }
                ?>
                    <div class="activity-item">
                        <div class="activity-icon"><?php echo $icon; ?></div>
                        <div>
                            <p><strong><?php echo htmlspecialchars($item['username']); ?></strong> <?php echo $action; ?></p>
                            <small><?php echo $timestamp->format('M j, Y g:i A'); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
