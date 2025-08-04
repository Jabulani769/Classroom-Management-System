<?php 
$pageTitle = "Student Dashboard";
require_once '../includes/config.php';
require_once '../includes/db.php';

// Secure session start and user validation
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Enhanced function to get pending assignments with validation
function getPendingAssignments($pdo, $userId) {
    try {
        $sql = "SELECT a.assignment_id, a.title, a.due_date, c.class_name, c.class_id 
                FROM assignments a
                JOIN classes c ON a.class_id = c.class_id
                JOIN class_members cm ON c.class_id = cm.class_id
                WHERE cm.user_id = :userId
                AND cm.status = 'active'
                AND a.due_date > NOW()
                AND NOT EXISTS (
                    SELECT 1 FROM submissions s 
                    WHERE s.assignment_id = a.assignment_id 
                    AND s.student_id = :userId
                )
                ORDER BY a.due_date ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Validate each assignment exists
        return array_filter($assignments, function($assignment) use ($pdo) {
            $check = $pdo->prepare("SELECT 1 FROM assignments WHERE assignment_id = ?");
            $check->execute([$assignment['assignment_id']]);
            return (bool)$check->fetch();
        });
        
    } catch (PDOException $e) {
        error_log("Database error in getPendingAssignments: " . $e->getMessage());
        return [];
    }
}

// Improved recent grades function
function getRecentGrades($pdo, $userId) {
    try {
        $sql = "SELECT a.title, a.assignment_id, c.class_name, s.grade, s.feedback, s.graded_at
                FROM submissions s
                JOIN assignments a ON s.assignment_id = a.assignment_id
                JOIN classes c ON a.class_id = c.class_id
                WHERE s.student_id = :userId
                AND s.grade IS NOT NULL
                ORDER BY s.graded_at DESC
                LIMIT 5";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Database error in getRecentGrades: " . $e->getMessage());
        return [];
    }
}

// Get data with error handling
try {
    $assignments = getPendingAssignments($pdo, $userId);
    $grades = getRecentGrades($pdo, $userId);
} catch (Exception $e) {
    error_log("Dashboard data loading error: " . $e->getMessage());
    $_SESSION['error'] = "Could not load dashboard data. Please try again.";
    $assignments = [];
    $grades = [];
}

include '../includes/header.php'; 
?>

<style>
    /* Student-specific styles */
    .pending-assignments {
        margin-bottom: 30px;
    }

    .assignment-item {
        background: white;
        border-radius: 8px;
        padding: 15px 20px;
        margin-bottom: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }

    .assignment-item {
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
    }
    .assignment-item.urgent {
        border-left-color: #ff6b6b;
        background-color: #fff5f5;
    }
    .assignment-item.warning {
        border-left-color: #ffd166;
        background-color: #fffcf4;
    }
    .action-btn {
        transition: all 0.2s ease;
    }
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .grade-item {
        border-left: 3px solid var(--primary);
    }
    .feedback-preview {
        cursor: pointer;
        color: var(--primary);
        text-decoration: underline;
    }
    .graded-date {
        font-size: 0.8rem;
        color: #666;
    }
    .assignment-item.urgent {
        border-left-color: var(--danger);
    }

    .assignment-item.warning {
        border-left-color: var(--warning);
    }

    .assignment-info h3 {
        margin-bottom: 5px;
    }

    .assignment-info .class-name {
        color: var(--gray);
        font-size: 0.9rem;
    }

    .assignment-due {
        text-align: right;
    }

    .due-date {
        font-weight: bold;
    }

    .due-in {
        font-size: 0.8rem;
        color: var(--gray);
    }

    .action-btn {
        background: var(--primary);
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .action-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
    }

    .recent-grades {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .grade-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 10px;
        border-bottom: 1px solid var(--light-gray);
    }

    .grade-item:last-child {
        border-bottom: none;
    }

    .grade-value {
        font-weight: bold;
        color: var(--success);
    }

    @media (max-width: 600px) {
        .assignment-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .assignment-due {
            text-align: left;
            margin-top: 10px;
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .action-btn {
            margin-top: 10px;
        }
    }
</style>

<div class="content-area">
    <h1 class="page-title">Student Dashboard</h1>
    
    <div class="pending-assignments">
        <h2>Pending Assignments</h2>
        
        <?php if (empty($assignments)): ?>
            <div class="no-assignments">
                <p>You have no pending assignments!</p>
            </div>
        <?php else: ?>
            <?php foreach ($assignments as $assignment): 
                $dueDate = new DateTime($assignment['due_date']);
                $now = new DateTime();
                $interval = $now->diff($dueDate);
                $isUrgent = $interval->days < 2;
                $isWarning = $interval->days < 5;
                $assignmentId = $assignment['assignment_id'] ?? 0;
            ?>
                <div class="assignment-item <?php echo $isUrgent ? 'urgent' : ($isWarning ? 'warning' : ''); ?>">
                    <div class="assignment-info">
                        <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                        <div class="class-name"><?php echo htmlspecialchars($assignment['class_name']); ?></div>
                    </div>
                    <div class="assignment-due">
                        <div class="due-date">
                            Due: <?php echo $dueDate->format('M j, Y'); ?>
                        </div>
                        <div class="due-in">
                            <?php 
                            if ($interval->d == 0 && $interval->m == 0 && $interval->y == 0) {
                                echo "Today at " . $dueDate->format('g:i A');
                            } elseif ($interval->d == 1) {
                                echo "Tomorrow";
                            } else {
                                echo $interval->days . " days left";
                            }
                            ?>
                        </div>
                        <button class="action-btn" 
                                data-assignment-id="<?php echo (int)$assignmentId; ?>"
                                onclick="viewAssignment(<?php echo (int)$assignmentId; ?>)">
                            <?php echo htmlspecialchars($isUrgent ? 'View Now' : 'Start Assignment'); ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="recent-grades">
        <h2>Recently Graded</h2>
        
        <?php if (empty($grades)): ?>
            <div class="no-grades">
                <p>No graded assignments yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($grades as $grade): 
                $gradedDate = !empty($grade['graded_at']) ? new DateTime($grade['graded_at']) : null;
                $assignmentId = $grade['assignment_id'] ?? 0;
            ?>
                <div class="grade-item" id="grade-announcement-<?php echo (int)$assignmentId; ?>">
                    <div class="assignment-info">
                        <h3><?php echo htmlspecialchars($grade['title']); ?></h3>
                        <div class="class-name"><?php echo htmlspecialchars($grade['class_name']); ?></div>
                        <?php if (!empty($grade['feedback'])): ?>
                            <button class="dismiss-btn" onclick="dismissAnnouncement(<?php echo (int)$assignmentId; ?>)">Dismiss</button>
                        <?php endif; ?>
                    </div>
                    <div class="grade-value">
                        <?php echo calculateLetterGrade($grade['grade']); ?> (<?php echo $grade['grade']; ?>%)
                        <div class="graded-date">
                            <?php if ($gradedDate): ?>
                                Graded: <?php echo $gradedDate->format('M j, Y'); ?>
                            <?php else: ?>
                                <span style="color:#888;">Graded date unknown</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3 id="modal-title"></h3>
        <div id="modal-feedback"></div>
    </div>
</div>

<script>
// Dismiss announcement functionality
function dismissAnnouncement(assignmentId) {
    // Optionally, send AJAX to server to persist dismissal
    document.getElementById('grade-announcement-' + assignmentId).style.display = 'none';
    // TODO: Persist dismissal in DB or session if needed
}
// Improved assignment viewing with error handling
function viewAssignment(assignmentId) {
    if (!assignmentId || assignmentId <= 0) {
        alert("Invalid assignment ID");
        return;
    }
    
    // Show loading state
    const btn = document.querySelector(`button[data-assignment-id="${assignmentId}"]`);
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Loading...';
    }
    
    // Redirect to view page
    window.location.href = `view-assignment.php?id=${assignmentId}`;
}

// Feedback modal functionality
function showFeedback(assignmentId) {
    fetch(`get-feedback.php?id=${assignmentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modal-title').textContent = data.title;
                document.getElementById('modal-feedback').innerHTML = `
                    <p><strong>Grade:</strong> ${data.grade}% (${data.letterGrade})</p>
                    <div class="feedback-content">${data.feedback}</div>
                `;
                document.getElementById('feedbackModal').style.display = 'block';
            } else {
                alert(data.error || 'Failed to load feedback');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load feedback');
        });
}

// Close modal
document.querySelector('.close-modal').addEventListener('click', function() {
    document.getElementById('feedbackModal').style.display = 'none';
});

// Close when clicking outside
window.addEventListener('click', function(event) {
    if (event.target == document.getElementById('feedbackModal')) {
        document.getElementById('feedbackModal').style.display = 'none';
    }
});

// Add spinner CSS dynamically
const style = document.createElement('style');
style.textContent = `
    .spinner {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255,255,255,0.3);
        border-radius: 50%;
        border-top-color: white;
        animation: spin 1s ease-in-out infinite;
    }
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);
</script>

<?php include '../includes/footer.php'; ?>