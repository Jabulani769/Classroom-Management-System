<?php
session_start();
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch current user info
$stmt = $pdo->prepare('SELECT username, email, profile_picture FROM users WHERE user_id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $profile_picture = $user['profile_picture'];

    // Handle profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($ext, $allowed)) {
            $filename = $user_id.'_'.time().'.'.$ext;
            $target = 'uploads/profiles/'.$filename;
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target)) {
                $profile_picture = $filename;
            } else {
                $error = 'Failed to upload image.';
            }
        } else {
            $error = 'Invalid image format.';
        }
    }

    if (!$error) {
        $update = $pdo->prepare('UPDATE users SET username = ?, email = ?, profile_picture = ? WHERE user_id = ?');
        $update->execute([$username, $email, $profile_picture, $user_id]);
        $success = 'Profile updated successfully!';
        // Refresh user info
        $user['username'] = $username;
        $user['email'] = $email;
        $user['profile_picture'] = $profile_picture;
    }
}

include __DIR__.'/includes/header.php';
?>

<style>
.profile-container { max-width: 500px; margin: 2rem auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); padding: 2rem; }
.profile-avatar { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #4a6bff; margin-bottom: 1rem; }
.form-group { margin-bottom: 1.2rem; }
label { font-weight: 500; }
input[type="text"], input[type="email"] { width: 100%; padding: 0.6rem; border-radius: 5px; border: 1px solid #ccc; }
input[type="file"] { margin-top: 0.5rem; }
.btn { background: #4a6bff; color: #fff; border: none; padding: 0.7rem 1.5rem; border-radius: 5px; font-weight: 600; cursor: pointer; }
.btn:hover { background: #3a56d4; }
.success-msg { color: #2e7d32; margin-bottom: 1rem; }
.error-msg { color: #c62828; margin-bottom: 1rem; }
</style>

<div class="profile-container">
    <h2>Edit Profile</h2>
    <?php if ($success): ?><div class="success-msg"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error-msg"><?php echo $error; ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div style="text-align:center;">
            <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_picture'] ?: 'default-avatar.jpg'); ?>" class="profile-avatar" onerror="this.src='images/default-avatar.jpg'">
        </div>
        <div class="form-group">
            <label for="username">Name</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="form-group">
            <label for="profile_picture">Profile Picture</label>
            <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
        </div>
        <button type="submit" class="btn">Save Changes</button>
    </form>
</div>

<?php include __DIR__.'/includes/footer.php'; ?>
