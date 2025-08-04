<?php
// viewer.php: Securely preview uploaded files (PDF, images, etc.)
session_start();
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/db.php';

// Only allow logged-in users
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

// Validate file parameter
if (!isset($_GET['file'])) {
    http_response_code(400);
    echo 'No file specified.';
    exit();
}

$file = $_GET['file'];
$baseDir = realpath(__DIR__ . '/uploads');
$filePath = realpath(__DIR__ . '/' . $file);

// Security: Ensure file is inside uploads directory
if (!$filePath || strpos($filePath, $baseDir) !== 0) {
    http_response_code(403);
    echo 'Access denied.';
    exit();
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
];

if (!isset($mimeTypes[$ext])) {
    echo '<p>Preview not supported for this file type. <a href="' . htmlspecialchars($file) . '" download>Download file</a></p>';
    exit();
}

$mime = $mimeTypes[$ext];

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>File Preview</title>
    <style>
        body { background: #f8f9fa; margin: 0; padding: 0; }
        .viewer-container { max-width: 900px; margin: 2rem auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); padding: 2rem; }
        .file-frame { width: 100%; min-height: 80vh; border: none; background: #eee; }
        .download-link { display: inline-block; margin-top: 1rem; color: #4a6bff; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="viewer-container">
        <h2>File Preview</h2>
        <?php if ($ext === 'pdf'): ?>
            <iframe class="file-frame" src="<?php echo htmlspecialchars($file); ?>"></iframe>
        <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
            <img src="<?php echo htmlspecialchars($file); ?>" class="file-frame" style="object-fit: contain;" alt="Preview">
        <?php endif; ?>
        <a href="<?php echo htmlspecialchars($file); ?>" class="download-link" download>Download file</a>
    </div>
</body>
</html>
