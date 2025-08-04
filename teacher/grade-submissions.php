<?php
$pageTitle = "Grade Submissions";
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Define clean_input if not already defined

// Verify teacher is logged in
if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}


$assignmentId = $_GET['id'] ?? null;
$teacherId = $_SESSION['user_id'];

if (!$assignmentId) {
    header("Location: assignments.php");
    exit();
}

// Get assignment details with class information
$stmt = $pdo->prepare("SELECT a.*, c.class_name, c.class_color, c.class_id 
                      FROM assignments a
                      JOIN classes c ON a.class_id = c.class_id
                      WHERE a.assignment_id = ? AND c.teacher_id = ?");
$stmt->execute([$assignmentId, $teacherId]);
$assignment = $stmt->fetch();

if (!$assignment) {
    header("Location: assignments.php");
    exit();
}

// Get all submissions with student details
$stmt = $pdo->prepare("SELECT s.*, u.username as student_name, u.email as student_email,
                      (SELECT COUNT(*) FROM grade_comments WHERE submission_id = s.submission_id) as comment_count
                      FROM submissions s
                      JOIN users u ON s.student_id = u.user_id
                      WHERE s.assignment_id = ?
                      ORDER BY s.submitted_at DESC");
$stmt->execute([$assignmentId]);
$submissions = $stmt->fetchAll();

// Handle grading submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['grade_submission'])) {
        // Handle main grade submission
        $submissionId = $_POST['submission_id'];
        $grade = filter_input(INPUT_POST, 'grade', FILTER_VALIDATE_FLOAT, [
            'options' => [
                'min_range' => 0,
                'max_range' => $assignment['max_points']
            ]
        ]);
        $feedback = clean_input($_POST['feedback'] ?? '');
        $status = $_POST['status'] ?? 'graded';

        if ($grade === false) {
            $error = "Please enter a valid grade between 0 and " . $assignment['max_points'];
        } else {
            try {
                $pdo->beginTransaction();
                
                // Update submission
                $stmt = $pdo->prepare("UPDATE submissions 
                                     SET grade = ?, feedback = ?, status = ?, graded_at = NOW()
                                     WHERE submission_id = ?");
                $stmt->execute([$grade, $feedback, $status, $submissionId]);
                
                // Create notification for student
                $notificationTitle = "Your assignment has been graded";
                $notificationMessage = "You received $grade/{$assignment['max_points']} for {$assignment['title']}";
                
                $stmt = $pdo->prepare("INSERT INTO notifications 
                                      (user_id, title, message, link, created_at)
                                      SELECT student_id, ?, ?, ?, NOW()
                                      FROM submissions WHERE submission_id = ?");
                $stmt->execute([
                    $notificationTitle,
                    $notificationMessage,
                    "student/view-submission.php?id=$submissionId",
                    $submissionId
                ]);
                
                $pdo->commit();
                $success = "Grade submitted successfully!";
                
                // Refresh submissions data
                $stmt = $pdo->prepare("SELECT s.*, u.username as student_name 
                                     FROM submissions s
                                     JOIN users u ON s.student_id = u.user_id
                                     WHERE s.assignment_id = ?");
                $stmt->execute([$assignmentId]);
                $submissions = $stmt->fetchAll();
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Grading error: " . $e->getMessage());
                $error = "Failed to save grade. Please try again.";
            }
        }
    } elseif (isset($_POST['add_comment'])) {
        // Handle adding comments
        $submissionId = $_POST['submission_id'];
        $comment = clean_input($_POST['comment'] ?? '');
        
        if (!empty($comment)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO grade_comments 
                                      (submission_id, teacher_id, comment, created_at)
                                      VALUES (?, ?, ?, NOW())");
                $stmt->execute([$submissionId, $teacherId, $comment]);
                $commentSuccess = "Comment added successfully!";
            } catch (PDOException $e) {
                error_log("Comment error: " . $e->getMessage());
                $commentError = "Failed to add comment.";
            }
        }
    }
}

include '../includes/header.php';
?>

<style>
    /* [Previous CSS styles remain the same] */
    
    /* Additional styles for comments and rubrics */
    .comments-section {
        margin-top: 20px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
    }
    
    .comment {
        padding: 10px;
        margin-bottom: 10px;
        background: white;
        border-radius: 4px;
        border-left: 3px solid #4a6bff;
    }
    
    .comment-meta {
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 5px;
    }
    
    .rubric-container {
        margin-top: 20px;
        padding: 15px;
        background: #f1f8fe;
        border-radius: 6px;
    }
    
    .rubric-item {
        margin-bottom: 10px;
    }
    
    .rubric-criteria {
        font-weight: 500;
    }
    
    .rubric-points {
        font-weight: 600;
        color: #4a6bff;
    }
    
    .toggle-comments {
        background: none;
        border: none;
        color: #4a6bff;
        cursor: pointer;
        padding: 0;
        font-size: 0.9rem;
    }
</style>

<div class="grading-container">
    <div class="assignment-header">
        <h1 class="assignment-title"><?= htmlspecialchars($assignment['title']) ?></h1>
        <div class="d-flex justify-content-between align-items-center">
            <p><?= htmlspecialchars($assignment['class_name']) ?></p>
            <a href="edit-assignment.php?id=<?= $assignmentId ?>" class="btn btn-sm btn-outline-light">
                <i class="fas fa-edit"></i> Edit Assignment
            </a>
        </div>
        
        <div class="assignment-meta">
            <div class="meta-item">
                📅 Due: <?= date('M j, Y g:i A', strtotime($assignment['due_date'])) ?>
                <?php if (strtotime($assignment['due_date']) < time()): ?>
                    <span class="badge bg-warning text-dark">Past Due</span>
                <?php endif; ?>
            </div>
            <div class="meta-item">
                🏆 Max Points: <?= $assignment['max_points'] ?>
            </div>
            <div class="meta-item">
                👥 Submissions: <?= count($submissions) ?>
            </div>
            <div class="meta-item">
                <a href="class.php?id=<?= $assignment['class_id'] ?>" class="text-white">
                    <i class="fas fa-users"></i> View Class
                </a>
            </div>
        </div>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif (isset($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <div class="d-flex justify-content-between mb-3">
        <a href="assignments.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Assignments
        </a>
        <div>
            <a href="gradebook.php?class_id=<?= $assignment['class_id'] ?>" class="btn btn-outline-primary">
                <i class="fas fa-book"></i> View Gradebook
            </a>
            <a href="export-grades.php?assignment_id=<?= $assignmentId ?>" class="btn btn-success">
                <i class="fas fa-file-export"></i> Export Grades
            </a>
        </div>
    </div>
    
    <div class="submissions-list">
        <?php if (empty($submissions)): ?>
            <div class="empty-state">
                <h3>No submissions yet</h3>
                <p>Students haven't submitted any work for this assignment.</p>
                <a href="view-assignment.php?id=<?= $assignmentId ?>" class="btn btn-primary">
                    View Assignment Details
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($submissions as $submission): ?>
                <div class="submission-item" id="submission-<?= $submission['submission_id'] ?>">
                    <div class="submission-header">
                        <div>
                            <span class="student-name">
                                <a href="student-profile.php?id=<?= $submission['student_id'] ?>" style="color: inherit;">
                                    <?= htmlspecialchars($submission['student_name']) ?>
                                </a>
                            </span>
                            <div class="submission-meta">
                                <span>Submitted: <?= date('M j, Y g:i A', strtotime($submission['submitted_at'])) ?></span>
                                <span class="submission-status <?= $submission['status'] === 'late' ? 'status-late' : 'status-submitted' ?>">
                                    <?= ucfirst($submission['status']) ?>
                                </span>
                                <?php if (!empty($submission['graded_at'])): ?>
                                    <span class="submission-status status-graded">
                                        Graded on <?= date('M j', strtotime($submission['graded_at'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (!empty($submission['grade'])): ?>
                                <div class="grade-display">
                                    <?= $submission['grade'] ?> <span class="max-grade">/ <?= $assignment['max_points'] ?></span>
                                </div>
                            <?php endif; ?>
                            <button class="toggle-comments" onclick="toggleComments(<?= $submission['submission_id'] ?>)">
                                <i class="fas fa-comments"></i> <?= $submission['comment_count'] ?> comments
                            </button>
                        </div>
                    </div>
                    
                    <?php if (!empty($submission['content'])): ?>
                        <div class="submission-content">
                            <h4>Student's Response:</h4>
                            <p><?= nl2br(htmlspecialchars($submission['content'])) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($submission['attachment_path'])): ?>
                        <div class="attachment-container">
                            <h4>Attached File:</h4>
                            <div class="d-flex gap-2">
                                <a href="../<?= htmlspecialchars($submission['attachment_path']) ?>" 
                                   class="btn btn-outline-primary btn-sm" download>
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <a href="../viewer.php?file=<?= urlencode($submission['attachment_path']) ?>" 
                                   target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-eye"></i> Preview
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="grade-form">
                        <input type="hidden" name="submission_id" value="<?= $submission['submission_id'] ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="grade-<?= $submission['submission_id'] ?>" class="form-label">Grade</label>
                                    <input type="number" name="grade" id="grade-<?= $submission['submission_id'] ?>" 
                                           class="form-control" step="0.01" min="0" max="<?= $assignment['max_points'] ?>" 
                                           value="<?= htmlspecialchars($submission['grade'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status-<?= $submission['submission_id'] ?>" class="form-label">Status</label>
                                    <select name="status" id="status-<?= $submission['submission_id'] ?>" class="form-control">
                                        <option value="graded" <?= ($submission['status'] ?? '') === 'graded' ? 'selected' : '' ?>>Graded</option>
                                        <option value="needs_revision" <?= ($submission['status'] ?? '') === 'needs_revision' ? 'selected' : '' ?>>Needs Revision</option>
                                        <option value="resubmitted" <?= ($submission['status'] ?? '') === 'resubmitted' ? 'selected' : '' ?>>Resubmitted</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="feedback-<?= $submission['submission_id'] ?>" class="form-label">Feedback</label>
                            <textarea name="feedback" id="feedback-<?= $submission['submission_id'] ?>" 
                                      class="form-control" rows="4"><?= htmlspecialchars($submission['feedback'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="submission-actions">
                            <button type="submit" name="grade_submission" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Grade
                            </button>
                            <button type="button" class="btn btn-outline-secondary" 
                                    onclick="window.location.href='email-feedback.php?submission_id=<?= $submission['submission_id'] ?>'">
                                <i class="fas fa-envelope"></i> Email Feedback
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty($submission['feedback'])): ?>
                        <div class="feedback-container">
                            <h4>Feedback:</h4>
                            <p><?= nl2br(htmlspecialchars($submission['feedback'])) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Comments Section -->
                    <div class="comments-section" id="comments-<?= $submission['submission_id'] ?>" style="display: none;">
                        <h5>Grading Comments</h5>
                        <?php
                        // Get comments for this submission
                        $stmt = $pdo->prepare("SELECT gc.*, u.username as teacher_name 
                                              FROM grade_comments gc
                                              JOIN users u ON gc.teacher_id = u.user_id
                                              WHERE gc.submission_id = ?
                                              ORDER BY gc.created_at DESC");
                        $stmt->execute([$submission['submission_id']]);
                        $comments = $stmt->fetchAll();
                        
                        if (!empty($comments)): ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment">
                                    <div class="comment-meta">
                                        By <?= htmlspecialchars($comment['teacher_name']) ?> 
                                        on <?= date('M j, Y g:i A', strtotime($comment['created_at'])) ?>
                                    </div>
                                    <p><?= nl2br(htmlspecialchars($comment['comment'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No comments yet.</p>
                        <?php endif; ?>
                        
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="submission_id" value="<?= $submission['submission_id'] ?>">
                            <div class="form-group">
                                <label for="comment-<?= $submission['submission_id'] ?>" class="form-label">Add Comment</label>
                                <textarea name="comment" id="comment-<?= $submission['submission_id'] ?>" 
                                          class="form-control" rows="2" placeholder="Add a comment about this submission..."></textarea>
                            </div>
                            <button type="submit" name="add_comment" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> Add Comment
                            </button>
                            <?php if (isset($commentError) && $_POST['submission_id'] == $submission['submission_id']): ?>
                                <div class="text-danger mt-2"><?= htmlspecialchars($commentError) ?></div>
                            <?php elseif (isset($commentSuccess) && $_POST['submission_id'] == $submission['submission_id']): ?>
                                <div class="text-success mt-2"><?= htmlspecialchars($commentSuccess) ?></div>
                            <?php endif; ?>
                        </form>
                    </div>
                    
                    <!-- Rubric Section (if available) -->
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM rubrics WHERE assignment_id = ?");
                    $stmt->execute([$assignmentId]);
                    $rubric = $stmt->fetch();
                    
                    if ($rubric): ?>
                        <div class="rubric-container">
                            <h5>Grading Rubric</h5>
                            <?php
                            $stmt = $pdo->prepare("SELECT * FROM rubric_items WHERE rubric_id = ?");
                            $stmt->execute([$rubric['rubric_id']]);
                            $rubricItems = $stmt->fetchAll();
                            
                            foreach ($rubricItems as $item): ?>
                                <div class="rubric-item">
                                    <div class="rubric-criteria"><?= htmlspecialchars($item['criteria']) ?></div>
                                    <div class="rubric-points">Points: <?= $item['points'] ?></div>
                                    <div class="rubric-description"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleComments(submissionId) {
        const commentsSection = document.getElementById(`comments-${submissionId}`);
        if (commentsSection.style.display === 'none') {
            commentsSection.style.display = 'block';
        } else {
            commentsSection.style.display = 'none';
        }
    }
    
    // Auto-expand comments if there was a comment error/success
    <?php if (isset($_POST['add_comment'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            toggleComments(<?= $_POST['submission_id'] ?>);
            document.getElementById(`comment-<?= $_POST['submission_id'] ?>`).focus();
        });
    <?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>