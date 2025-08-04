<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT s.*, a.title AS assignment_title, c.class_name
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.assignment_id
    JOIN classes c ON a.class_id = c.class_id
    WHERE s.student_id = ?
    ORDER BY s.submission_date DESC
");
$stmt->execute([$student_id]);
$submissions = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<style>
    .container {
        max-width: 800px;
        margin: 30px auto;
        padding: 25px;
        background: #f8f8f8;
        border-radius: 8px;
        font-family: Arial, sans-serif;
        box-shadow: 0 0 10px rgba(0,0,0,0.08);
    }

    h2 {
        text-align: center;
        color: #333;
    }

    .submission-box {
        background: #fff;
        border: 1px solid #ddd;
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 5px;
    }

    .label {
        font-weight: bold;
        margin-top: 10px;
        display: inline-block;
    }

    .status {
        font-weight: bold;
        padding: 5px 10px;
        border-radius: 4px;
        color: white;
    }

    .status.submitted {
        background-color: #4caf50;
    }

    .status.late {
        background-color: #f44336;
    }

    .grade {
        font-weight: bold;
        color: #3f51b5;
    }

    .download-link {
        color: #3f51b5;
        text-decoration: underline;
        display: inline-block;
        margin-top: 5px;
    }

    .feedback {
        background-color: #e3f2fd;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
    }
</style>

<div class="container">
    <h2>My Submissions</h2>

    <?php if (empty($submissions)): ?>
        <p>You haven't submitted any assignments yet.</p>
    <?php else: ?>
        <?php foreach ($submissions as $sub): ?>
            <div class="submission-box">
                <p><span class="label">Class:</span> <?= htmlspecialchars($sub['class_name']) ?></p>
                <p><span class="label">Assignment:</span> <?= htmlspecialchars($sub['assignment_title']) ?></p>
                <p><span class="label">Submitted on:</span> <?= $sub['submission_date'] ?></p>
                <p><span class="label">Status:</span> 
                    <span class="status <?= $sub['status'] ?>">
                        <?= ucfirst($sub['status']) ?>
                    </span>
                </p>

                <?php if ($sub['attachment_path']): ?>
                    <a class="download-link" href="<?= $sub['attachment_path'] ?>" target="_blank">Download Attachment</a>
                <?php endif; ?>

                <?php if ($sub['grade'] !== null): ?>
                    <p><span class="label">Grade:</span> <span class="grade"><?= $sub['grade'] ?>/100</span></p>
                <?php endif; ?>

                <?php if ($sub['feedback']): ?>
                    <div class="feedback">
                        <strong>Teacher Feedback:</strong><br>
                        <?= nl2br(htmlspecialchars($sub['feedback'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
