<?php
session_start();
require_once "../includes/db.php"; // Uses $pdo, not $conn

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: register.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format.";
        header("Location: register.php");
        exit();
    }

    if (!in_array($role, ['student', 'teacher'])) {
        $_SESSION['error'] = "Invalid role selected.";
        header("Location: register.php");
        exit();
    }

    // Check for existing email
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "Email is already registered.";
        header("Location: register.php");
        exit();
    }

    // Insert new user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$username, $email, $hashed_password, $role])) {
        $_SESSION['success'] = "Registration successful. Please log in.";
        header("Location: register.php");
    } else {
        $_SESSION['error'] = "Something went wrong. Try again.";
        header("Location: register.php");
    }
} else {
    header("Location: register.php");
    exit();
}
