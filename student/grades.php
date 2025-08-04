<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get all graded submissions for the logged-in user
try {
    $stmt = $pdo->prepare("
            SELECT s.submission_id, s.assignment_id, a.title AS assignment_title, a.due_date, s.grade, s.graded_at, s.feedback
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.assignment_id
        WHERE s.student_id = ?
            AND s.grade IS NOT NULL
        ORDER BY s.graded_at DESC, a.due_date DESC
    ");
    $stmt->execute([$user_id]);
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo '<div style="background:#fee;color:#900;padding:20px;margin:30px 0;border:2px solid #900;font-family:monospace;">';
    echo '<strong>Database error:</strong> ' . htmlspecialchars($e->getMessage());
    echo '</div>';
    exit();
}

include '../includes/header.php';
?>

<style>
    .grades-header {
        background: var(--primary);
        color: white;
        padding: 30px;
        border-radius: 8px;
        margin-bottom: 30px;
    }
    .grades-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }
    .grades-table th, .grades-table td {
        padding: 12px 15px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }
    .grades-table th {
        background: #f8f9fa;
        font-weight: 600;
    }
    .feedback {
        color: #555;
        font-size: 0.95rem;
    }
</style>

<div class="content-area">
    <div class="grades-header">
        <h1>Your Grades</h1>
        <p>View marks and feedback for your submitted assignments.</p>
    </div>

    <?php if (empty($grades)): ?>
        <p>You have no graded submissions yet.</p>
    <?php else: ?>
        <table class="grades-table">
            <thead>
                <tr>
                    <th>Assignment</th>
                    <th>Due Date</th>
                    <th>Marks</th>
                    <th>Graded At</th>
                    <th>Feedback</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grades as $grade): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($grade['assignment_title']); ?></td>
                        <td><?php echo (new DateTime($grade['due_date']))->format('M j, Y'); ?></td>
                        <td><?php echo htmlspecialchars($grade['grade']); ?></td>
                        <td><?php echo $grade['graded_at'] ? (new DateTime($grade['graded_at']))->format('M j, Y g:i A') : 'N/A'; ?></td>
                        <td class="feedback">
                            <?php
                            $feedback = trim($grade['feedback']);
                            echo $feedback !== '' ? nl2br(htmlspecialchars($feedback)) : '<em>No feedback</em>';
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
