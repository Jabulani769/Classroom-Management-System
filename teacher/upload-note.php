<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$class_id = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if (!$class_id) {
    header("Location: dashboard.php?error=invalid_class");
    exit();
}

// Handle file upload
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['note_file'])) {
    $allowed = ['pdf','ppt','pptx','doc','docx','xls','xlsx'];
    $file = $_FILES['note_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        $message = 'Invalid file type.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'File upload error.';
    } else {
        $filename = uniqid()."_".preg_replace('/[^A-Za-z0-9_.-]/','_',$file['name']);
        $dest = __DIR__.'/../uploads/notes/'.$filename;
        if (!is_dir(__DIR__.'/../uploads/notes')) {
            mkdir(__DIR__.'/../uploads/notes', 0777, true);
        }
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $note_title = trim($_POST['note_title'] ?? '');
            $stmt = $pdo->prepare("INSERT INTO notes (class_id, teacher_id, filename, original_name, title, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$class_id, $_SESSION['user_id'], $filename, $file['name'], $note_title]);
            $message = 'Note uploaded successfully.';
        } else {
            $message = 'Failed to save file.';
        }
    }
}

include '../includes/header.php';
?>

<style>
    .upload-section { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 500px; margin: 40px auto; }
    .upload-section h2 { margin-bottom: 20px; }
    .form-group { margin-bottom: 18px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
    .form-group input[type="text"], .form-group input[type="file"] { width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #eee; }
    .btn-upload { background: var(--primary); color: #fff; border: none; padding: 10px 22px; border-radius: 4px; font-weight: 600; cursor: pointer; }
    .message { margin-bottom: 18px; color: green }
</style>

<div class="upload-section">
    <h2>Upload Lecture Notes</h2>
    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="note_title">Note Title</label>
            <input type="text" name="note_title" id="note_title" required>
        </div>
        <div class="form-group">
            <label for="note_file">Select File (pdf, ppt, pptx, doc, docx, xls, xlsx)</label>
            <input type="file" name="note_file" id="note_file" required>
        </div>
        <button type="submit" class="btn-upload">Upload Note</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
