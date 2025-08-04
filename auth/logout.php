<?php
// auth/logout.php
// This page now shows a confirmation popup before logging out
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: ../auth/login.php?logout=success");
    exit();
}

include '../includes/header.php';
?>
<style>
    .logout-confirm-container {
        max-width: 400px;
        margin: 80px auto;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        padding: 40px 30px;
        text-align: center;
    }
    .logout-confirm-container h2 {
        margin-bottom: 18px;
    }
    .logout-confirm-container p {
        margin-bottom: 28px;
        color: #555;
    }
    .logout-btn, .cancel-btn {
        padding: 10px 28px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 1rem;
        border: none;
        margin: 0 8px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .logout-btn {
        background: var(--primary);
        color: #fff;
    }
    .logout-btn:hover {
        background: var(--primary-dark, #0056b3);
    }
    .cancel-btn {
        background: #eee;
        color: #333;
    }
    .cancel-btn:hover {
        background: #ddd;
    }
</style>
<div class="logout-confirm-container">
    <h2>Confirm Logout</h2>
    <p>Are you sure you want to log out?</p>
    <form method="post">
        <button type="submit" name="confirm_logout" class="logout-btn">Log Out</button>
        <button type="button" class="cancel-btn" onclick="window.history.back()">Cancel</button>
    </form>
</div>
<?php include '../includes/footer.php'; ?>
exit();
?>