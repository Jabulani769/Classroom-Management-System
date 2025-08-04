<?php
// This must be at the VERY TOP with no whitespace before
require_once 'config.php';

// Verify session exists
if (empty($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <title>Classroom Portal</title>
    <style>
        /* Base styles that all dashboards will use */
        :root {
            --primary: #4a6bff;
            --primary-dark: #3a56d4;
            --secondary: #f8f9fa;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --dark: #343a40;
            --light: #f8f9fa;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --sidebar-width: 250px;
            --header-height: 60px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #c0bebe23;
            color: #333;
            line-height: 1.6;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark);
            color: white;
            position: fixed;
            height: 100vh;
            transition: all 0.3s ease;
            z-index: 100;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            transition: all 0.3s ease;
        }

        .header {
            height: var(--header-height);
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 90;
        }

        .content-area {
            padding: 20px;
        }

        .username {
            font-weight: bold;
            /* color: var(--primary); */
            padding-right: 10px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 80%;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.shifted {
                margin-left: 80%;
            }
        }

        /* Add more base styles as needed */
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content" id="mainContent">
            <header class="header">
                <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
                <div class="user-actions">
                    <?php
                    // Fetch user profile picture for header
                    $headerPfp = 'default-avatar.jpg';
                    if (isset($_SESSION['user_id'])) {
                        try {
                            $pfpStmt = $pdo->prepare('SELECT profile_picture FROM users WHERE user_id = ?');
                            $pfpStmt->execute([$_SESSION['user_id']]);
                            $pfpRow = $pfpStmt->fetch(PDO::FETCH_ASSOC);
                            if ($pfpRow && !empty($pfpRow['profile_picture'])) {
                                $headerPfp = $pfpRow['profile_picture'];
                            }
                        } catch (Exception $e) {}
                    }
                    ?>
                    <img src="/classroom-portal/uploads/profiles/<?php echo htmlspecialchars($headerPfp); ?>" alt="Profile" class="profile-avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;margin-right:10px;vertical-align:middle;" onerror="this.src='/classroom-portal/images/default-avatar.jpg'">
                    <span class="username"><?php echo $_SESSION['username']; ?></span>
                    <a href="../auth/login.php" title="logout" class="logout-btn"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
                </div>
            </header>

            <main class="content-area">
                <!-- Content will be loaded here -->