<!-- includes/sidebar.php -->
 <style>
    .sidebar {
        width: 250px;
        background-color: #3f51b5;
        color: #fff;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        overflow-y: auto;
        padding-top: 20px;
    }

    .sidebar-header {
        /* text-align: center; */
        /* font-size: 1.5rem; */
        /* font-weight: bold; */
        /* padding: 10px 20px; */
        margin-bottom: 35px;
        /* border-bottom: 1px solid rgba(255,255,255,0.2); */
    }

    .sidebar-nav ul {
        list-style-type: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-nav ul li {
        margin: 0;
    }

    .sidebar-nav ul li a {
        display: flex;
        align-items: center;
        color: #ffffff;
        text-decoration: none;
        padding: 12px 20px;
        transition: background 0.3s ease;
    }

    .sidebar-nav ul li a:hover {
        background-color: #206ab4ff;
    }

    .sidebar-nav ul li a span {
        margin-right: 10px;
        font-size: 1.2rem;
    }

    /* Content wrapper */
    .main-content {
        margin-left: 250px;
        padding: 20px;
        flex-grow: 1;
    }

    @media (max-width: 768px) {
        .sidebar {
            width: 200px;
        }

        .main-content {
            margin-left: 200px;
        }
    }

    @media (max-width: 576px) {
        .sidebar {
            position: absolute;
            left: -250px;
            transition: left 0.3s ease;
        }

        .sidebar.show {
            left: 0;
        }

        .main-content {
            margin-left: 0;
        }
    }
</style>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header"></div>
    <nav class="sidebar-nav">
        <ul>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="/classroom-portal/admin/dashboard.php" class="active"><span><i class="fa-solid fa-house"></i></span> Dashboard</a></li>
                <li><a href="/classroom-portal/admin/users.php"><span><i class="fa-solid fa-users"></i></span> Manage Users</a></li>
                <li><a href="/classroom-portal/admin/classes.php"><span><i class="fa-solid fa-chalkboard-user"></i></span> Manage Classes</a></li>
                <li><a href="/classroom-portal/admin/reports.php"><span><i class="fa-solid fa-chart-simple"></i></span> Reports</a></li>

                <li><a href="/classroom-portal/auth/logout.php"><span><i class="fa-solid fa-arrow-right-from-bracket"></i></span> Logout</a></li>
            <?php elseif ($_SESSION['role'] === 'teacher'): ?>
                <li><a href="/classroom-portal/teacher/dashboard.php" class="active"><span><i class="fa-solid fa-house"></i></span> Dashboard</a></li>
                <li><a href="/classroom-portal/teacher/classes.php"><span><i class="fa-solid fa-chalkboard-user"></i></span> My Classes</a></li>
                <li><a href="/classroom-portal/teacher/assignments.php"><span><i class="fa-solid fa-file"></i></span> Assignments</a></li>
                <!-- <li><a href="/classroom-portal/teacher/grades.php"><span><i class="fa-solid fa-marker"></i></span> Grades</a></li> -->
                <li><a href="/classroom-portal/teacher/view-submissions.php"><span><i class="fa-solid fa-inbox"></i></span> View Submissions</a></li>
                <li><a href="/classroom-portal/teacher/announcements.php"><span><i class="fa-solid fa-bullhorn"></i></span> Announcements</a></li>
                <li><a href="/classroom-portal/edit-profile.php"><span><i class="fa-solid fa-user-pen"></i></span> Edit Profile</a></li>
                <li><a href="/classroom-portal/auth/logout.php"><span><i class="fa-solid fa-arrow-right-from-bracket"></i></span> Logout</a></li>
            <?php else: ?>
                <li><a href="/classroom-portal/student/dashboard.php" class="active"><span><i class="fa-solid fa-house"></i></span> Dashboard</a></li>
                <li><a href="/classroom-portal/student/classes.php"><span><i class="fa-solid fa-chalkboard-user"></i></span> My Classes</a></li>
                <li><a href="/classroom-portal/student/assignments.php"><span><i class="fa-solid fa-file"></i></span> Assignments</a></li>
                <li><a href="/classroom-portal/student/grades.php"><span><i class="fa-solid fa-marker"></i></span> Grades</a></li>
                <li><a href="/classroom-portal/student/announcements.php"><span><i class="fa-solid fa-bullhorn"></i></span> Announcements</a></li>
                <li><a href="/classroom-portal/edit-profile.php"><span><i class="fa-solid fa-user-pen"></i></span> Edit Profile</a></li>
                <li><a href="/classroom-portal/auth/logout.php"><span><i class="fa-solid fa-arrow-right-from-bracket"></i></span>Logout</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>