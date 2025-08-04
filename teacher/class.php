<!-- teacher/class.php -->
<?php
$pageTitle = "Class Details";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if class ID is provided
if (!isset($_GET['id'])) {
    header("Location: classes.php");
    exit();
}

$classId = $_GET['id'];
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

// Verify user has access to this class
if (!hasClassAccess($pdo, $userId, $classId, $userRole)) {
    header("Location: classes.php");
    exit();
}

// Get class details
$stmt = $pdo->prepare("SELECT c.*, u.username as teacher_name 
                      FROM classes c
                      JOIN users u ON c.teacher_id = u.user_id
                      WHERE c.class_id = ?");
$stmt->execute([$classId]);
$class = $stmt->fetch();

if (!$class) {
    header("Location: classes.php");
    exit();
}

// Get class members
$stmt = $pdo->prepare("SELECT u.user_id, u.username, u.email, u.profile_picture
                      FROM class_members cm
                      JOIN users u ON cm.user_id = u.user_id
                      WHERE cm.class_id = ? AND cm.status = 'active'
                      ORDER BY u.username");
$stmt->execute([$classId]);
$members = $stmt->fetchAll();

// Get recent assignments
$stmt = $pdo->prepare("SELECT a.assignment_id, a.title, a.due_date, 
                      (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.assignment_id) as submissions_count
                      FROM assignments a
                      WHERE a.class_id = ?
                      ORDER BY a.due_date DESC
                      LIMIT 5");
$stmt->execute([$classId]);
$assignments = $stmt->fetchAll();

// Check for flash message
$flashMessage = '';
if (isset($_SESSION['flash_message'])) {
    $flashMessage = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

include '../includes/header.php';
?>

<style>
    :root {
        --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.05), 0 1px 3px rgba(0, 0, 0, 0.1);
        --transition: all 0.2s ease;
    }
    
    .content-area {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .class-header {
        background: <?php echo $class['class_color']; ?>;
        color: white;
        padding: 40px;
        border-radius: 12px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
        box-shadow: var(--card-shadow);
    }
    
    .class-header::after {
        content: '';
        position: absolute;
        top: -50px;
        right: -50px;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
    }
    
    .class-header h1 {
        margin: 0 0 8px 0;
        font-size: 2rem;
        font-weight: 700;
    }
    
    .class-header .teacher-name {
        opacity: 0.9;
        font-size: 1.1rem;
        margin-bottom: 15px;
    }
    
    .class-header .class-code {
        background: rgba(0,0,0,0.15);
        padding: 8px 16px;
        border-radius: 20px;
        font-family: monospace;
        display: inline-block;
        font-size: 0.9rem;
        letter-spacing: 1px;
    }
    
    .class-description {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--card-shadow);
    }
    
    .class-description h3 {
        margin-top: 0;
        margin-bottom: 15px;
        color: <?php echo $class['class_color']; ?>;
    }
    
    .class-description p {
        margin: 0;
        line-height: 1.6;
        color: #555;
    }
    
    .class-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 25px 20px;
        box-shadow: var(--card-shadow);
        text-align: center;
        transition: var(--transition);
    }
    
    .stat-card:hover {
        transform: translateY(-3px);
    }
    
    .stat-card .number {
        font-size: 2.2rem;
        font-weight: 700;
        color: <?php echo $class['class_color']; ?>;
        margin-bottom: 5px;
    }
    
    .stat-card .label {
        font-size: 0.95rem;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .section-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--card-shadow);
    }
    
    .section-title {
        margin: 0 0 20px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: <?php echo $class['class_color']; ?>;
    }
    
    .section-title h2 {
        margin: 0;
        font-size: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .section-title svg {
        width: 24px;
        height: 24px;
    }
    
    .members-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 20px;
    }
    
    .member-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: var(--card-shadow);
        display: flex;
        align-items: center;
        transition: var(--transition);
        border: 1px solid rgba(0,0,0,0.05);
    }
    
    .member-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 15px rgba(0,0,0,0.1);
    }
    
    .member-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #f5f5f5;
        margin-right: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    
    .member-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .member-info {
        overflow: hidden;
    }
    
    .member-info h4 {
        margin: 0 0 4px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .member-info p {
        margin: 0;
        font-size: 0.85rem;
        color: #666;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .assignments-list {
        display: grid;
        gap: 15px;
    }
    
    .assignment-item {
        background: white;
        padding: 18px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: var(--transition);
        border-left: 4px solid <?php echo $class['class_color']; ?>;
    }
    
    .assignment-item:hover {
        transform: translateY(-2px);
    }
    
    .assignment-info h4 {
        margin: 0 0 6px 0;
        font-size: 1.1rem;
    }
    
    .assignment-info p {
        margin: 0;
        font-size: 0.9rem;
        color: #666;
    }
    
    .submissions-count {
        background: <?php echo $class['class_color']; ?>;
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        min-width: 80px;
        text-align: center;
    }
    
    .resources-list {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .link-btn {
        font-size: 16px;
        text-decoration: none;
        color: <?php echo $class['class_color']; ?>;
    }
    .link-btn:hover {
        text-decoration: underline;
    }
    .resource-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        background: <?php echo $class['class_color']; ?>;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition);
    }
    
    .resource-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(219, 213, 213, 0.1);
    }
    
    .resource-item svg {
        width: 18px;
        height: 18px;
    }
    
    .btn-primary {
        color: black;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-primary:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
    
    .btn-primary svg {
        width: 16px;
        height: 16px;
    }
    
    .flash-message {
        position: fixed;
        top: 20px;
        right: 20px;
        background: var(--success);
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s forwards, fadeOut 0.3s forwards 3s;
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
    }
    
    @media (max-width: 768px) {
        .class-stats {
            grid-template-columns: 1fr 1fr;
        }
        
        .members-list {
            grid-template-columns: 1fr 1fr;
        }
        
        .section-title {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }
    }
    
    @media (max-width: 480px) {
        .class-header {
            padding: 30px 20px;
        }
        
        .class-stats {
            grid-template-columns: 1fr;
        }
        
        .members-list {
            grid-template-columns: 1fr;
        }
        
        .input-group {
            flex-direction: column;
        }
        
        .input-group input {
            border-radius: 8px 8px 0 0;
            border-right: 1px solid #ddd;
            border-bottom: none;
        }
        
        .input-group button {
            border-radius: 0 0 8px 8px;
        }
    }
</style>

<div class="content-area">
    <?php if ($flashMessage): ?>
        <div class="flash-message">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <?php echo htmlspecialchars($flashMessage); ?>
        </div>
    <?php endif; ?>
    
    <div class="class-header">
        <h1><?php echo htmlspecialchars($class['class_name']); ?></h1>
        <div class="teacher-name">Taught by <?php echo htmlspecialchars($class['teacher_name']); ?></div>
        
        <?php if ($userRole === 'teacher'): ?>
            <div class="class-code"><?php echo htmlspecialchars($class['class_code']); ?></div>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($class['description'])): ?>
        <div class="class-description">
            <h3>Class Description</h3>
            <p><?php echo nl2br(htmlspecialchars($class['description'])); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="class-stats">
        <div class="stat-card">
            <div class="number"><?php echo count($members); ?></div>
            <div class="label">Students</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo count($assignments); ?></div>
            <div class="label">Assignments</div>
        </div>
        <div class="stat-card">
            <div class="number">
                <?php 
                $totalSubmissions = array_reduce($assignments, function($carry, $item) {
                    return $carry + $item['submissions_count'];
                }, 0);
                echo $totalSubmissions;
                ?>
            </div>
            <div class="label">Submissions</div>
        </div>
    </div>
    
    <div class="section-card">
        <div class="section-title">
            <h2>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Class Members
            </h2>
        </div>
        
        <div class="members-list">
            <?php foreach ($members as $member): ?>
                <div class="member-card">
                    <div class="member-avatar">
                        <?php
                        $profile_img = !empty($member['profile_picture']) ? $member['profile_picture'] : 'default-avatar.jpg';
                        ?>
                        <img src="../uploads/profiles/<?php echo htmlspecialchars($profile_img); ?>"
                             alt="Avatar"
                             onerror="this.onerror=null;this.src='../assets/default-avatar.png';">
                    </div>
                    <div class="member-info">
                        <h4><?php echo htmlspecialchars($member['username']); ?></h4>
                        <p><?php echo htmlspecialchars($member['email']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="section-card">
        <h2 class="section-title">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
            Class Resources
        </h2>
        <div class="resources-list">
            <a href="upload-note.php?class_id=<?php echo $classId; ?>" class="resource-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                Upload Lecture Notes
            </a>
        </div>
    </div>

    <div class="section-card">
        <div class="section-title">
            <h2>
                Recent Assignments
            </h2>
            <a href="assignments.php?class_id=<?php echo $classId; ?>" class="link-btn">
                View All
            </a>
        </div>
        
        <div class="assignments-list">
            <?php if (empty($assignments)): ?>
                <p style="color: #666; text-align: center;">No assignments have been created yet.</p>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): 
                    $dueDate = new DateTime($assignment['due_date']);
                ?>
                    <div class="assignment-item">
                        <div class="assignment-info">
                            <h4><?php echo htmlspecialchars($assignment['title']); ?></h4>
                            <p>Due: <?php echo $dueDate->format('M j, Y \a\t g:i A'); ?></p>
                        </div>
                        <div class="submissions-count">
                            <?php echo $assignment['submissions_count']; ?> submitted
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Copy to clipboard
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            // Fallback for older browsers
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            alert('Copied to clipboard!');
        });
    }
    
    // Close modal
    document.querySelector('.close-modal').addEventListener('click', function() {
        document.getElementById('inviteModal').style.display = 'none';
    });
    
    // Close when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target == document.getElementById('inviteModal')) {
            document.getElementById('inviteModal').style.display = 'none';
        }
    });
    
    // Add CSS for modal
    const style = document.createElement('style');
    style.textContent = `
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            transition: all 0.3s ease;
        }
        
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            transform: scale(0.9);
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .close-modal {
            float: right;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .invite-methods {
            display: grid;
            gap: 30px;
            margin-top: 20px;
        }
        
        .method {
            padding: 20px;
            border-radius: 8px;
            background: var(--secondary);
        }
        
        .method h4 {
            margin-bottom: 15px;
        }
        
        .code-display {
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 2px;
            text-align: center;
            margin: 15px 0;
            padding: 15px;
            background: white;
            border-radius: 4px;
            font-family: monospace;
        }
        
        .input-group {
            display: flex;
            margin: 15px 0;
        }
        
        .input-group input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
            border-right: none;
        }
        
        .input-group button {
            border-radius: 0 4px 4px 0;
        }
        
        @media (max-width: 600px) {
            .invite-methods {
                grid-template-columns: 1fr;
            }
            
            .input-group {
                flex-direction: column;
            }
            
            .input-group input {
                border-radius: 4px 4px 0 0;
                border-right: 1px solid #ddd;
                border-bottom: none;
            }
            
            .input-group button {
                border-radius: 0 0 4px 4px;
            }
        }
    `;
    document.head.appendChild(style);
</script>

<?php include '../includes/footer.php'; ?>