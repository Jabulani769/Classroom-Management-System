<?php
// teacher/view-submission.php
require_once '../includes/config.php';
require_once '../includes/db.php';
if (!isset($_GET['submission_id'])) {
    echo "<p>Submission not found.</p>";
    exit();
}
$submissionId = $_GET['submission_id'];
$stmt = $pdo->prepare("SELECT s.*, u.username, a.title as assignment_title FROM submissions s JOIN users u ON s.student_id = u.user_id JOIN assignments a ON s.assignment_id = a.assignment_id WHERE s.submission_id = ?");
$stmt->execute([$submissionId]);
$submission = $stmt->fetch();
if (!$submission) {
    echo "<p>Submission not found.</p>";
    exit();
}
// Defensive: handle missing file_path
$file = isset($submission['file_path']) && $submission['file_path'] ? $submission['file_path'] : null;
$fileName = $file ? basename($file) : '';
$fileExt = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
$viewable = $file && in_array($fileExt, ['pdf', 'png', 'jpg', 'jpeg', 'gif']);
include '../includes/header.php';
?>
<div class="grade-section" style="max-width:800px;margin:40px auto;">
    <h2>Submission by <?php echo htmlspecialchars($submission['username']); ?></h2>
    <p><strong>Assignment:</strong> <?php echo htmlspecialchars($submission['assignment_title']); ?></p>
    <div style="margin:30px 0;">
        <?php if ($viewable && file_exists("../".$file)): ?>
            <?php if ($fileExt === 'pdf'): ?>
                <iframe src="../<?php echo htmlspecialchars($file); ?>" width="100%" height="600" style="border:1px solid #eee;"></iframe>
            <?php else: ?>
                <img src="../<?php echo htmlspecialchars($file); ?>" alt="Submission Image" style="max-width:100%;max-height:600px;display:block;margin:auto;">
            <?php endif; ?>
        <?php else: ?>
            <div style="padding:30px;text-align:center;background:#f8f9fa;border-radius:8px;">
                <p style="color:#888;font-size:1.1em;">Preview not available for this file type.</p>
                <a href="../<?php echo htmlspecialchars($file); ?>" download class="view-btn" style="background:var(--primary);margin-top:10px;">Download Submission</a>
            </div>
        <?php endif; ?>
    </div>
    <a href="grade-assignment.php?id=<?php echo $submission['assignment_id']; ?>" class="btn btn-secondary">Back to Grading</a>
</div>
<?php include '../includes/footer.php'; ?>
