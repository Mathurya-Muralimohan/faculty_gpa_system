<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireAdmin();

$pageTitle = 'Admin Dashboard';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalStudents = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
$totalCourses = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as total FROM semester_gpa");
$studentsWithGPA = $stmt->fetch()['total'];

require_once '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Faculty GPA System - Admin</a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text text-white me-3">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-custom">
    <h2 class="mb-4">Admin Dashboard</h2>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-primary"><?php echo $totalStudents; ?></h3>
                    <p class="text-muted mb-0">Total Students</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $totalCourses; ?></h3>
                    <p class="text-muted mb-0">Total Courses</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?php echo $studentsWithGPA; ?></h3>
                    <p class="text-muted mb-0">Students with GPA</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Quick Actions</div>
                <div class="card-body">
                    <a href="manage_courses.php" class="btn btn-primary w-100 mb-2">Manage Courses</a>
                    <a href="view_students.php" class="btn btn-success w-100">View Students</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Recent Activity</div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->query("
                        SELECT u.name, sg.gpa, sg.year, sg.semester, sg.created_at
                        FROM semester_gpa sg
                        JOIN users u ON sg.user_id = u.id
                        ORDER BY sg.created_at DESC
                        LIMIT 5
                    ");
                    $recent = $stmt->fetchAll();
                    ?>
                    
                    <?php if ($recent): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recent as $activity): ?>
                                <li class="list-group-item">
                                    <small>
                                        <strong><?php echo htmlspecialchars($activity['name']); ?></strong> 
                                        - Year <?php echo $activity['year']; ?> Sem <?php echo $activity['semester']; ?>
                                        - GPA: <?php echo $activity['gpa']; ?>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted">No recent activity</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

