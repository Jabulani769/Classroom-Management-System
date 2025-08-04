<?php
session_start();
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: teacher/dashboard.php");
            break;
        case 'student':
            header("Location: student/dashboard.php");
            break;
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Classroom Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(to right, #3f51b5, #5a55ae);
            color: #fff;
        }

        .container {
            max-width: 700px;
            margin: 100px auto;
            padding: 40px;
            background: rgba(0, 0, 0, 0.25);
            border-radius: 15px;
            text-align: center;
        }

        h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }

        p {
            font-size: 1.1rem;
            margin-bottom: 40px;
        }

        .buttons a {
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            padding: 12px 25px;
            border-radius: 8px;
            background-color: #fff;
            color: #3f51b5;
            font-weight: bold;
            transition: 0.3s;
        }

        .buttons a:hover {
            background-color: #e0e0e0;
        }

        .icon {
            font-size: 4rem;
            margin-bottom: 15px;
            color: #fff;
        }

        footer {
            margin-top: 60px;
            font-size: 0.9rem;
            color: #ddd;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="icon">
        <i class="fas fa-school"></i>
    </div>
    <h1>Welcome to the Classroom Portal</h1>
    <p>Manage assignments, classes, and submissions in a secure and modern platform built for students and teachers.</p>

    <div class="buttons">
        <a href="auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
        <a href="auth/register.php"><i class="fas fa-user-plus"></i> Register</a>
    </div>

    <footer>&copy; <?= date("Y") ?> Classroom Portal. All rights reserved.</footer>
</div>

</body>
</html>
