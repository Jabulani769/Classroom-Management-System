<?php
// teacher/grade-assignment.php
$pageTitle = "Grade Assignment";
require_once '../includes/config.php';
require_once '../includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: assignments.php");
    exit();
}
$assignmentId = $_GET['id'];
$userId = $_SESSION['user_id'];

// Get assignment and verify teacher
$stmt = $pdo->prepare("SELECT a.*, c.class_id, c.class_name, c.class_color, c.teacher_id FROM assignments a JOIN classes c ON a.class_id = c.class_id WHERE a.assignment_id = ?");
$stmt->execute([$assignmentId]);
$assignment = $stmt->fetch();
if (!$assignment || $assignment['teacher_id'] != $userId) {
    header("Location: assignments.php");
    exit();
}
$classId = $assignment['class_id'];

// Get submissions
$stmt = $pdo->prepare("SELECT s.*, u.username, u.profile_picture FROM submissions s JOIN users u ON s.student_id = u.user_id WHERE s.assignment_id = ? AND (s.grade IS NULL OR s.grade = '')");
$stmt->execute([$assignmentId]);
$submissions = $stmt->fetchAll();

include '../includes/header.php';
?>
<style>
    .grade-section { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.07); max-width: 700px; margin: 40px auto; }
    .grade-section h2 { margin-bottom: 20px; }
    .student-list { margin-top: 30px; }
    .student-row { display: flex; align-items: center; gap: 18px; background: #f9f9f9; border-radius: 8px; padding: 18px; margin-bottom: 16px; box-shadow: 0 1px 6px rgba(0,0,0,0.04); }
    .student-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #eee; }
    .student-name { font-weight: 600; font-size: 1.1rem; }
    .submission-meta { font-size: 0.95rem; color: #888; }
    .view-btn { background: var(--primary); color: #fff; border: none; padding: 8px 18px; border-radius: 4px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background 0.2s; }
    .view-btn:hover { background: var(--primary-dark, #0056b3); }
    @media (max-width: 600px) { .grade-section { padding: 10px; } .student-row { padding: 10px; flex-direction: column; align-items: flex-start; } }
</style>
<div class="grade-section">
    <h2>Grade Assignment: <?php echo htmlspecialchars($assignment['title']); ?></h2>
    <div class="student-list">
        <?php if (empty($submissions)): ?>
            <p>No submissions yet.</p>
        <?php else: ?>
            <?php foreach ($submissions as $submission): ?>
                <div class="student-row">
                    <img src="../uploads/profiles/<?php echo htmlspecialchars($submission['profile_picture'] ?: 'default-avatar.jpg'); ?>" class="student-avatar" alt="Avatar">
                    <span class="student-name"><?php echo htmlspecialchars($submission['username']); ?></span>
                    <span class="submission-meta">Submitted: <?php echo (new DateTime($submission['submitted_at']))->format('M j, Y g:i A'); ?></span>
                    <a href="view-submission.php?submission_id=<?php echo $submission['submission_id']; ?>" class="view-btn" style="background:var(--primary-dark,#0056b3);margin-right:8px;">View</a>
                    <a href="grade-student.php?assignment_id=<?php echo $assignmentId; ?>&submission_id=<?php echo $submission['submission_id']; ?>" class="view-btn">Grade</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
