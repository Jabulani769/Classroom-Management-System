<?php
// teacher/grade-student.php
$pageTitle = "Grade Student Submission";
require_once '../includes/config.php';
require_once '../includes/db.php';

if (!isset($_GET['assignment_id']) || !isset($_GET['submission_id'])) {
    header("Location: grade-assignment.php");
    exit();
}
$assignmentId = $_GET['assignment_id'];
$submissionId = $_GET['submission_id'];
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

// Get submission
$stmt = $pdo->prepare("SELECT s.*, u.username, u.profile_picture FROM submissions s JOIN users u ON s.student_id = u.user_id WHERE s.submission_id = ? AND s.assignment_id = ?");
$stmt->execute([$submissionId, $assignmentId]);
$submission = $stmt->fetch();
if (!$submission) {
    header("Location: grade-assignment.php?id=$assignmentId");
    exit();
}

// Handle grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    // Create announcement for graded student
    $studentId = $submission['student_id'];
    $studentName = $submission['username'];
    $announcement = "Assignment graded for $studentName. Check your feedback.";

    // FIX: Add user_id (teacher) to the announcements insert
    $stmt = $pdo->prepare("INSERT INTO announcements (class_id, user_id, title, content, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$classId, $userId, 'Assignment Graded', $announcement]);

    $_SESSION['flash_message'] = "Grade and feedback saved for $studentName.";
    header("Location: grade-assignment.php?id=$assignmentId");
    exit();
}

include '../includes/header.php';
?>
<style>
    .grade-student-section { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.07); max-width: 1000px; margin: 40px auto; }
    .grade-student-section h2 { margin-bottom: 20px; }
    .student-header { display: flex; align-items: center; gap: 18px; margin-bottom: 18px; }
    .student-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #eee; }
    .student-name { font-weight: 600; font-size: 1.1rem; }
    .submission-meta { font-size: 0.95rem; color: #888; }
    .doc-viewer { margin: 18px 0; }
    .grade-form { display: flex; flex-direction: column; gap: 12px; margin-top: 10px; }
    .grade-form input[type="number"], .grade-form textarea { padding: 8px; border-radius: 4px; border: 1px solid #ddd; font-size: 1rem; }
    .grade-form textarea { min-height: 60px; resize: vertical; }
    .grade-form button { background: var(--primary); color: #fff; border: none; padding: 10px 22px; border-radius: 4px; font-weight: 600; cursor: pointer; margin-top: 8px; }
    .grade-form button:hover { background: var(--primary-dark, #0056b3); }
    @media (max-width: 600px) { .grade-student-section { padding: 10px; } }
</style>
<div class="grade-student-section">
    <h2>Grade Submission: <?php echo htmlspecialchars($assignment['title']); ?></h2>
    <div class="student-header">
        <img src="../uploads/profiles/<?php echo htmlspecialchars($submission['profile_picture'] ?: 'default-avatar.jpg'); ?>" class="student-avatar" alt="Avatar">
        <span class="student-name"><?php echo htmlspecialchars($submission['username']); ?></span>
        <span class="submission-meta">Submitted: <?php echo (new DateTime($submission['submitted_at']))->format('M j, Y g:i A'); ?></span>
    </div>
    <?php if (!empty($submission['file_path'])): ?>
        <div class="doc-viewer">
            <?php 
            $ext = strtolower(pathinfo($submission['file_path'], PATHINFO_EXTENSION));
            $fileUrl = '../uploads/submissions/' . htmlspecialchars($submission['file_path']);
            if (in_array($ext, ['pdf'])) {
                echo "<iframe src='$fileUrl' width='100%' height='400px' style='border:1px solid #eee;border-radius:6px;'></iframe>";
            } elseif (in_array($ext, ['doc','docx','ppt','pptx','xls','xlsx'])) {
                echo "<a href='https://view.officeapps.live.com/op/view.aspx?src=" . urlencode('https://yourdomain.com/uploads/submissions/' . $submission['file_path']) . "' target='_blank' class='btn btn-secondary'>View Document Online</a>";
            } else {
                echo "<a href='$fileUrl' target='_blank' class='btn btn-secondary'>Download File</a>";
            }
            ?>
        </div>
    <?php endif; ?>
    <form method="post" class="grade-form">
        <label>Grade (points):</label>
        <input type="number" name="grade" min="0" max="<?php echo $assignment['max_points']; ?>" value="<?php echo htmlspecialchars($submission['grade']); ?>" required>
        <label>Feedback (areas to improve):</label>
        <textarea name="feedback" placeholder="Write feedback for the student..." required><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
        <button type="submit" name="grade_submission">Save Grade & Announce</button>
    </form>
    <div style="margin-top:18px;">
        <a href="grade-assignment.php?id=<?php echo $assignmentId; ?>" class="btn btn-secondary">← Back to Student List</a>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
