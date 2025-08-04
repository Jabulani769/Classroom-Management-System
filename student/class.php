<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Get class ID
$class_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$class_id) {
    header("Location: dashboard.php?error=invalid_class");
    exit();
}

// Verify user has access to this class
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username as teacher_name 
        FROM classes c
        JOIN users u ON c.teacher_id = u.user_id
        JOIN class_members cm ON c.class_id = cm.class_id
        WHERE c.class_id = ? 
        AND cm.user_id = ?
        AND cm.status = 'active'
        AND c.is_active = 1
    ");
    $stmt->execute([$class_id, $_SESSION['user_id']]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$class) {
        header("Location: dashboard.php?error=class_not_found");
        exit();
    }
    
    // Get class members
    $members_stmt = $pdo->prepare("
        SELECT u.user_id, u.username, u.profile_picture, cm.role, cm.joined_at
        FROM class_members cm
        JOIN users u ON cm.user_id = u.user_id
        WHERE cm.class_id = ?
        AND cm.status = 'active'
        ORDER BY 
            CASE WHEN cm.role = 'teacher' THEN 1 ELSE 2 END,
            u.username ASC
    ");
    $members_stmt->execute([$class_id]);
    $members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get active assignments
    $assignments_stmt = $pdo->prepare("
        SELECT a.*, 
               (SELECT COUNT(*) FROM submissions s 
                WHERE s.assignment_id = a.assignment_id 
                AND s.student_id = ?) as submitted
        FROM assignments a
        WHERE a.class_id = ?
        AND a.due_date > NOW()
        ORDER BY a.due_date ASC
    ");
    $assignments_stmt->execute([$_SESSION['user_id'], $class_id]);
    $assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent announcements
    $announcements_stmt = $pdo->prepare("
        SELECT * FROM announcements
        WHERE class_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $announcements_stmt->execute([$class_id]);
    $announcements = $announcements_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // DEBUG: Show the actual database error on the page (remove after debugging)
    echo '<div style="background:#fee;color:#900;padding:20px;margin:30px 0;border:2px solid #900;font-family:monospace;">';
    echo '<strong>Database error:</strong> ' . htmlspecialchars($e->getMessage());
    echo '</div>';
    exit();
}

include '../includes/header.php';
?>

<style>
    .class-header {
        background: <?php echo $class['class_color'] ?: 'var(--primary)'; ?>;
        color: white;
        padding: 30px;
        border-radius: 8px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
    }
    
    .class-header::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
    }
    
    .class-title {
        font-size: 2.2rem;
        margin-bottom: 5px;
        position: relative;
        z-index: 1;
    }
    
    .class-teacher {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }
    
    .teacher-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
    }
    
    .class-description {
        margin-bottom: 20px;
        position: relative;
        z-index: 1;
        line-height: 1.6;
    }
    
    .class-code {
        background: rgba(0,0,0,0.2);
        padding: 8px 15px;
        border-radius: 20px;
        font-family: monospace;
        display: inline-block;
        position: relative;
        z-index: 1;
    }
    
    .class-sections {
        display: grid;
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    @media (min-width: 992px) {
        .class-sections {
            grid-template-columns: 2fr 1fr;
        }
    }
    
    .section-card {
        background: white;
        border-radius: 8px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .section-title {
        font-size: 1.3rem;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .assignment-item {
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .assignment-item:last-child {
        border-bottom: none;
    }
    
    .assignment-title {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .assignment-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        font-size: 0.9rem;
        color: var(--gray);
        margin-bottom: 10px;
    }
    
    .assignment-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-not-submitted {
        background: #ffec99;
        color: #5f3f00;
    }
    
    .status-submitted {
        background: #b2f2bb;
        color: #0b5e1a;
    }
    
    .member-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px 0;
    }
    
    .member-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .member-info {
        flex-grow: 1;
    }
    
    .member-name {
        font-weight: 500;
    }
    
    .member-role {
        font-size: 0.8rem;
        color: var(--gray);
    }
    
    .member-teacher {
        color: <?php echo $class['class_color'] ?: 'var(--primary)'; ?>;
        font-weight: 600;
    }
    
    .announcement-item {
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .announcement-content {
        margin-top: 10px;
        line-height: 1.6;
    }
    
    .announcement-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .announcement-author {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .author-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .view-all-link {
        display: block;
        text-align: right;
        margin-top: 15px;
        color: <?php echo $class['class_color'] ?: 'var(--primary)'; ?>;
    }
</style>

<div class="content-area">
    <div class="class-header">

        <h1 class="class-title"><?php echo htmlspecialchars($class['class_name']); ?></h1>

        <div class="class-teacher">
            <?php
            $teacher = null;
            foreach ($members as $m) {
                if ($m['role'] === 'teacher') {
                    $teacher = $m;
                    break;
                }
            }
            // Debug output for troubleshooting
            // echo '<pre>'; var_dump($teacher); echo '</pre>'; // Uncomment for debugging
            $teacher_image = 'default-avatar.jpg';
            if ($teacher && !empty($teacher['profile_picture'])) {
                $teacher_image = $teacher['profile_picture'];
            } else {
                // Fallback: try to get teacher's profile picture from users table if not in members
                try {
                    $teacher_id = $class['teacher_id'] ?? null;
                    if ($teacher_id) {
                        $t_stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE user_id = ? LIMIT 1");
                        $t_stmt->execute([$teacher_id]);
                        $t_row = $t_stmt->fetch(PDO::FETCH_ASSOC);
                        if ($t_row && !empty($t_row['profile_picture'])) {
                            $teacher_image = $t_row['profile_picture'];
                        }
                    }
                } catch (PDOException $e) {
                    // Ignore DB error for fallback
                }
            }
            ?>
            <img src="../uploads/profiles/<?php echo htmlspecialchars($teacher_image); ?>"
                 alt="Teacher"
                 class="teacher-avatar"
                 onerror="this.src='../images/default-avatar.jpg'">
            <span>Taught by <?php echo htmlspecialchars($class['teacher_name']); ?></span>
        </div>
        
        <?php if (isset($class['class_description']) && $class['class_description']): ?>
            <div class="class-description">
                <?php echo nl2br(htmlspecialchars($class['class_description'])); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($class['class_code']): ?>
            <div class="class-code">
                Class Code: <?php echo htmlspecialchars($class['class_code']); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="class-sections">
        <div class="main-section">
            <!-- Assignments Section -->
            <div class="section-card">
                <h2 class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    Active Assignments
                </h2>
                
                <?php if (empty($assignments)): ?>
                    <p>No active assignments right now.</p>
                <?php else: ?>
                    <?php foreach ($assignments as $assignment): 
                        $due_date = new DateTime($assignment['due_date']);
                        $now = new DateTime();
                        $interval = $now->diff($due_date);
                    ?>
                        <div class="assignment-item">
                            <div class="assignment-title">
                                <?php echo htmlspecialchars($assignment['title']); ?>
                            </div>
                            <div class="assignment-meta">
                                <span>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    Due: <?php echo $due_date->format('M j, Y g:i A'); ?>
                                </span>
                                <span>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path d="M12 2L15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2z"></path>
                                    </svg>
                                    Points: <?php echo $assignment['max_points'] ?: 'N/A'; ?>
                                </span>
                                <span class="assignment-status <?php echo $assignment['submitted'] ? 'status-submitted' : 'status-not-submitted'; ?>">
                                    <?php echo $assignment['submitted'] ? 'Submitted' : 'Not Submitted'; ?>
                                </span>
                            </div>
                            <a href="view-assignment.php?id=<?php echo $assignment['assignment_id']; ?>" 
                               class="btn btn-small">
                                <?php echo $assignment['submitted'] ? 'View Submission' : 'View Assignment'; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                    <a href="assignments.php?class_id=<?php echo $class_id; ?>" class="view-all-link">
                        View all assignments →
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Announcements Section -->
            <div class="section-card">
                <h2 class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    Recent Announcements
                </h2>
                
                <?php if (empty($announcements)): ?>
                    <p>No announcements yet.</p>
                <?php else: ?>
                    <?php foreach ($announcements as $announcement): 
                        $created_at = new DateTime($announcement['created_at']);
                    ?>
                        <div class="announcement-item">
                            <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                            <div class="announcement-meta">
                                <span><?php echo $created_at->format('M j, Y g:i A'); ?></span>
                            </div>
                            <div class="announcement-content">
                                <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <a href="announcements.php?class_id=<?php echo $class_id; ?>" class="view-all-link">
                        View all announcements →
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="sidebar-section">
            <!-- Class Members Section -->
            <div class="section-card">
                <h2 class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Class Members
                </h2>
                
                <?php foreach ($members as $member): 
                    $joined_date = new DateTime($member['joined_at']);
                ?>
                    <div class="member-item">
                        <?php
                        $profile_img = !empty($member['profile_picture']) ? $member['profile_picture'] : 'default-avatar.jpg';
                        ?>
                        <img src="../uploads/profiles/<?php echo htmlspecialchars($profile_img); ?>"
                             alt="<?php echo htmlspecialchars($member['username']); ?>"
                             class="member-avatar"
                             onerror="this.onerror=null;this.src='../images/default-avatar.jpg';">
                        <div class="member-info">
                            <div class="member-name <?php echo $member['role'] === 'teacher' ? 'member-teacher' : ''; ?>">
                                <?php echo htmlspecialchars($member['username']); ?>
                            </div>
                            <div class="member-role">
                                <?php echo ucfirst($member['role']); ?> • Joined <?php echo $joined_date->format('M Y'); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Class Resources Section -->
            <div class="section-card">
                <h2 class="section-title">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    Class Resources
                </h2>
                
                <div class="resources-list">
                    <a href="notes.php?class_id=<?php echo $class_id; ?>" class="resource-item btn btn-primary" style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;margin-top:8px;text-decoration:none;font-weight:600;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        Lecture Notes
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>