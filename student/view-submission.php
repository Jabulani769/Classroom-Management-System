<?php
session_start();
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Only students can access
if ($_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch all submissions for the logged-in student
$stmt = $pdo->prepare("SELECT s.*, a.title, a.due_date, a.max_points, c.class_name
                      FROM submissions s
                      JOIN assignments a ON s.assignment_id = a.assignment_id
                      JOIN classes c ON a.class_id = c.class_id
                      WHERE s.student_id = ?
                      ORDER BY s.submitted_at DESC");
$stmt->execute([$userId]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__.'/../includes/header.php';
?>

<style>
    .container { max-width: 900px; margin: 2rem auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); padding: 2rem; }
    h2 { color: #2c3e50; margin-bottom: 1.5rem; font-weight: 600; border-bottom: 2px solid #f1f3f5; padding-bottom: 0.5rem; }
    .submission-list { margin-top: 2rem; }
    .submission-card { background: #f8f9fa; border-radius: 8px; margin-bottom: 1.5rem; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .submission-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
    .submission-title { font-size: 1.1rem; font-weight: 600; }
    .submission-meta { font-size: 0.95rem; color: #6c757d; }
    .submission-status { font-weight: 500; border-radius: 4px; padding: 2px 8px; margin-left: 10px; }
    .status-graded { background: #e3f2fd; color: #1565c0; }
    .status-late { background: #ffebee; color: #c62828; }
    .status-submitted { background: #e8f5e9; color: #2e7d32; }
    .status-needs_revision { background: #fff3cd; color: #856404; }
    .submission-content { margin-top: 1rem; }
    .submission-actions { margin-top: 1rem; }
    .btn { display: inline-block; padding: 0.5rem 1.2rem; border-radius: 4px; font-weight: 500; text-align: center; cursor: pointer; transition: all 0.3s; text-decoration: none; }
    .btn-primary { background: #4a6bff; color: white; border: none; }
    .btn-primary:hover { background: #3a56d4; }
    .btn-secondary { background: #f5f5f5; color: #333; border: 1px solid #ddd; }
    .feedback-box { background: #fff; border-radius: 6px; padding: 1rem; margin-top: 1rem; border-left: 4px solid #4a6bff; }
    .attachment-link {
        display: inline-block; 
        margin-top: 0.5rem; 
        color: #4a6bff; 
        text-decoration: underline; 
        gap: 3px;
        }
    .space {
        margin-left: 8px;
    }
</style>

<div class="container">
    <h2>My Submissions</h2>
    <div class="submission-list">
        <?php if (empty($submissions)): ?>
            <div class="empty-state">
                <h4>No submissions found.</h4>
                <p>You haven't submitted any assignments yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($submissions as $submission): ?>
                <div class="submission-card">
                    <div class="submission-header">
                        <div>
                            <span class="submission-title"><?php echo htmlspecialchars($submission['title']); ?></span>
                            <span class="submission-meta">for <?php echo htmlspecialchars($submission['class_name']); ?></span>
                        </div>
                        <div>
                            <span class="submission-meta">Due: <?php echo date('M j, Y g:i A', strtotime($submission['due_date'])); ?></span>
                        </div>
                    </div>
                    <div>
                        <span class="submission-status status-<?php echo htmlspecialchars($submission['status']); ?>">
                            <?php echo ucfirst($submission['status']); ?>
                        </span>
                        <?php if ($submission['grade'] !== null): ?>
                            <span class="submission-status status-graded">Graded: <?php echo $submission['grade']; ?><?php if ($submission['max_points']): ?>/<?php echo $submission['max_points']; ?><?php endif; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="submission-content">
                        <strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($submission['submitted_at'])); ?><br>
                        <?php if (!empty($submission['content'])): ?>
                            <div style="margin-top: 0.5rem;"><strong>Your Response:</strong><br><?php echo nl2br(htmlspecialchars($submission['content'])); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($submission['attachment_path'])): ?>
                            <a href="../<?php echo htmlspecialchars($submission['attachment_path']); ?>" class="attachment-link" download>Download Attachment</a> |
                            <a href="../viewer.php?file=<?php echo urlencode($submission['attachment_path']); ?>" class="attachment-link space" target="_blank">View Online</a>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($submission['feedback'])): ?>
                        <div class="feedback-box">
                            <strong>Teacher Feedback:</strong><br>
                            <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
