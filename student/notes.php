<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$class_id = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if (!$class_id) {
    header("Location: dashboard.php?error=invalid_class");
    exit();
}

// Get notes for this class
$stmt = $pdo->prepare("SELECT n.*, u.username as teacher_name FROM notes n JOIN users u ON n.teacher_id = u.user_id WHERE n.class_id = ? ORDER BY n.uploaded_at DESC");
$stmt->execute([$class_id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Track downloads
$downloaded = [];
if (isset($_SESSION['downloaded_notes'])) {
    $downloaded = $_SESSION['downloaded_notes'];
}

include '../includes/header.php';
?>

<style>
    .notes-section { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 700px; margin: 40px auto; }
    .notes-section h2 { margin-bottom: 20px; }
    .note-item { padding: 18px 0; border-bottom: 1px solid #eee; display: flex; align-items: center; justify-content: space-between; }
    .note-title { font-weight: 600; }
    .note-meta { font-size: 0.95rem; color: #888; }
    .btn-download { background: var(--primary); color: #fff; border: none; padding: 7px 18px; border-radius: 4px; font-weight: 600; cursor: pointer; }
</style>

<div class="notes-section">
    <h2>Lecture Notes</h2>
    <?php if (empty($notes)): ?>
        <p>No notes uploaded for this class yet.</p>
    <?php else: ?>
        <?php foreach ($notes as $note): ?>
            <div class="note-item">
                <div>
                    <div class="note-title"><?php echo htmlspecialchars($note['title']); ?></div>
                    <div class="note-meta">Uploaded by <?php echo htmlspecialchars($note['teacher_name']); ?> on <?php echo (new DateTime($note['uploaded_at']))->format('M j, Y g:i A'); ?></div>
                </div>
                <button class="btn-download" onclick="handleDownload('<?php echo $note['note_id']; ?>', '<?php echo htmlspecialchars($note['filename']); ?>', '<?php echo htmlspecialchars($note['original_name']); ?>')">
                    Download
                </button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function handleDownload(noteId, filename, originalName) {
    var downloaded = JSON.parse(localStorage.getItem('downloaded_notes') || '[]');
    if (downloaded.includes(noteId)) {
        if (!confirm('You have already downloaded this note. Do you want to download it again?')) {
            return;
        }
    }
    downloaded.push(noteId);
    localStorage.setItem('downloaded_notes', JSON.stringify(downloaded));
    window.location.href = '../uploads/notes/' + filename;
}
</script>

<?php include '../includes/footer.php'; ?>
