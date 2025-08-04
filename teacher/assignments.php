<?php
$pageTitle = "My Assignments";
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Only teachers can view this page
if ($_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all'; // all, active, past
$classFilter = $_GET['class_id'] ?? '';

// Base query - fixed syntax and improved selection
$sql = "SELECT a.*, c.class_name, c.class_color,
               (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.assignment_id) as submission_count
        FROM assignments a
        JOIN classes c ON a.class_id = c.class_id
        WHERE c.teacher_id = :userId";

// Apply filters
$params = ['userId' => $userId];

if ($filter === 'active') {
    $sql .= " AND a.due_date >= NOW()";
} elseif ($filter === 'past') {
    $sql .= " AND a.due_date < NOW()";
}

if (!empty($classFilter) && is_numeric($classFilter)) {
    $sql .= " AND a.class_id = :classId";
    $params['classId'] = $classFilter;
}

$sql .= " ORDER BY a.due_date ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $assignments = [];
    $error = "Could not load assignments. Please try again.";
}

// Get teacher's classes for filter dropdown
$classes = getUserClasses($pdo, $userId, 'teacher');

include '../includes/header.php';
?>

<style>
    /* Main Container */
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    /* Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .page-title {
        font-size: 2rem;
        color: #2c3e50;
        margin: 0;
    }
    
    /* Filter Card */
    .filter-card {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
    }
    
    .form-group {
        margin-bottom: 0;
    }
    
    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #495057;
    }
    
    .form-select, .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #ced4da;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.15s;
    }
    
    .form-select:focus, .form-control:focus {
        border-color: #4a6bff;
        outline: 0;
        box-shadow: 0 0 0 3px rgba(74, 107, 255, 0.2);
    }

    .d-flex {
        margin-top: auto;
        padding: 4px 0;
    }
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        gap: 8px;
    }
    
    .btn-primary {
        background-color: #4a6bff;
        color: white;
        border: none;
    }
    
    .btn-primary:hover {
        background-color: #3a56d4;
        transform: translateY(-1px);
    }
    
    .btn-success {
        background-color: #28a745;
        color: white;
        border: none;
    }
    
    .btn-success:hover {
        background-color: #218838;
        transform: translateY(-1px);
    }
    
    /* Table */
    .table-responsive {
        overflow-x: auto;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .table th {
        background-color: #f8f9fa;
        padding: 12px 15px;
        text-align: left;
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #e9ecef;
    }
    
    .table td {
        padding: 12px 15px;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }
    
    .table tr:hover {
        background-color: #f8f9fa;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .bg-primary {
        background-color: #4a6bff;
        color: white;
    }
    
    .bg-warning {
        background-color: #ffc107;
        color: #212529;
    }
    
    /* Action Buttons */
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        transition: all 0.2s;
    }
    
    .action-btn:hover {
        transform: scale(1.1);
    }
    
    .btn-outline-primary {
        color: #4a6bff;
        border: 1px solid #4a6bff;
        background-color: transparent;
    }
    
    .btn-outline-primary:hover {
        background-color: #4a6bff;
        color: white;
    }
    
    .btn-outline-secondary {
        color: #6c757d;
        border: 1px solid #6c757d;
        background-color: transparent;
    }
    
    .btn-outline-secondary:hover {
        background-color: #6c757d;
        color: white;
    }
    
    /* Alerts */
    .alert {
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
    }
    
    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border-left: 4px solid #dc3545;
    }
    
    .alert-info {
        background-color: #d1ecf1;
        color: #0c5460;
        border-left: 4px solid #17a2b8;
    }
    
    /* Icons */
    .fas {
        font-size: 0.9rem;
    }
    
    /* Responsive Adjustments */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .filter-form {
            grid-template-columns: 1fr;
        }
        
        .table th, .table td {
            padding: 8px 10px;
        }
    }
</style>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">My Assignments</h1>
        <a href="create-assignment.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Create New Assignment
        </a>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- Filter Controls -->
    <div class="filter-card">
        <form method="get" class="filter-form">
            <div class="form-group">
                <label for="filter" class="form-label">Time Filter</label>
                <select name="filter" id="filter" class="form-select">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Assignments</option>
                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active Assignments</option>
                    <option value="past" <?= $filter === 'past' ? 'selected' : '' ?>>Past Assignments</option>
                </select>
            </div>
            <div class="form-group">
                <label for="class_id" class="form-label">Filter by Class</label>
                <select name="class_id" id="class_id" class="form-select">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['class_id'] ?>" 
                            <?= $classFilter == $class['class_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group d-flex align-items-end">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
            </div>
        </form>
    </div>
    
    <?php if (empty($assignments)): ?>
        <div class="alert alert-info">
            No assignments found matching your criteria.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Class</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td>
                                <a href="view-submissions.php?id=<?= $assignment['assignment_id'] ?>" style="color: #4a6bff; text-decoration: none;">
                                    <?= htmlspecialchars($assignment['title']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge" style="background-color: <?= $assignment['class_color'] ?>; color: white;">
                                    <?= htmlspecialchars($assignment['class_name']) ?>
                                </span>
                            </td>
                            <td>
                                <?= date('M j, Y g:i A', strtotime($assignment['due_date'])) ?>
                                <?php if (strtotime($assignment['due_date']) < time()): ?>
                                    <span class="badge bg-warning">Past Due</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary">
                                    <?= $assignment['submission_count'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="view-submissions.php?id=<?= $assignment['assignment_id'] ?>" 
                                   class="action-btn btn-outline-primary" title="View Submissions">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>