<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireAdmin();

$pageTitle = 'View Students';

// Get all students with their CGPA
$stmt = $pdo->query("
    SELECT 
        u.id,
        u.name,
        u.index_number,
        u.email,
        d.code as department,
        COALESCE(AVG(sg.gpa), 0) as cgpa,
        COUNT(DISTINCT CONCAT(sg.year, '-', sg.semester)) as semesters_completed
    FROM users u
    JOIN departments d ON u.department_id = d.id
    LEFT JOIN semester_gpa sg ON u.id = sg.user_id
    GROUP BY u.id, u.name, u.index_number, u.email, d.code
    ORDER BY d.code, u.index_number
");
$students = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Faculty GPA System - Admin</a>
        <div class="navbar-nav ms-auto">
            <a href="dashboard.php" class="btn btn-light btn-sm me-2">Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-custom">
    <h2 class="mb-4">Registered Students</h2>
    
    <div class="card">
        <div class="card-header">All Students (<?php echo count($students); ?>)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Index Number</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Semesters Completed</th>
                            <th>CGPA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['index_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($student['department']); ?></span></td>
                                <td><?php echo $student['semesters_completed']; ?></td>
                                <td>
                                    <strong class="text-primary">
                                        <?php echo number_format($student['cgpa'], 2); ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No students registered yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

