<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireUser();

$pageTitle = 'View GPA History';

// Get all semester GPAs
$stmt = $pdo->prepare("
    SELECT sg.*, 
           (SELECT COUNT(*) FROM results r WHERE r.user_id = sg.user_id AND r.year = sg.year AND r.semester = sg.semester) as course_count
    FROM semester_gpa sg
    WHERE sg.user_id = ?
    ORDER BY sg.year, sg.semester
");
$stmt->execute([$_SESSION['user_id']]);
$semesters = $stmt->fetchAll();

// Calculate CGPA
$totalPoints = 0;
$totalCredits = 0;
foreach ($semesters as $sem) {
    $totalPoints += $sem['gpa'] * $sem['total_credits'];
    $totalCredits += $sem['total_credits'];
}
$cgpa = $totalCredits > 0 ? $totalPoints / $totalCredits : 0;

require_once '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Faculty GPA System</a>
        <div class="navbar-nav ms-auto">
            <a href="dashboard.php" class="btn btn-light btn-sm me-2">Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-custom">
    <h2 class="mb-4">GPA History</h2>
    
    <!-- CGPA Card -->
    <div class="card mb-4 bg-primary text-white">
        <div class="card-body text-center">
            <h4>Cumulative GPA (CGPA)</h4>
            <div class="gpa-display text-white"><?php echo number_format($cgpa, 2); ?></div>
            <p class="mb-0">Total Credits: <?php echo $totalCredits; ?></p>
        </div>
    </div>
    
    <?php if ($semesters): ?>
        <?php foreach ($semesters as $sem): ?>
            <div class="card mb-3">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <strong>Year <?php echo $sem['year']; ?> - Semester <?php echo $sem['semester']; ?></strong>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-success">GPA: <?php echo number_format($sem['gpa'], 2); ?></span>
                            <span class="badge bg-info"><?php echo $sem['total_credits']; ?> Credits</span>
                            <span class="badge bg-secondary"><?php echo $sem['course_count']; ?> Courses</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    // Get course results for this semester
                    $stmt = $pdo->prepare("
                        SELECT r.*, c.course_code, c.course_name, c.credits
                        FROM results r
                        JOIN courses c ON r.course_id = c.id
                        WHERE r.user_id = ? AND r.year = ? AND r.semester = ?
                        ORDER BY c.course_code
                    ");
                    $stmt->execute([$_SESSION['user_id'], $sem['year'], $sem['semester']]);
                    $results = $stmt->fetchAll();
                    ?>
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Grade</th>
                                    <th>Grade Point</th>
                                    <th>Points</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $result): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['course_code']); ?></td>
                                        <td><?php echo htmlspecialchars($result['course_name']); ?></td>
                                        <td><?php echo $result['credits']; ?></td>
                                        <td><span class="badge bg-primary"><?php echo $result['grade']; ?></span></td>
                                        <td><?php echo number_format($result['grade_point'], 2); ?></td>
                                        <td><?php echo number_format($result['grade_point'] * $result['credits'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-end">
                        <small class="text-muted">
                            Calculated on: <?php echo date('F j, Y', strtotime($sem['created_at'] ?? 'now')); ?>
                        </small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">
            <h5>No GPA Records Yet</h5>
            <p>You haven't calculated any semester GPA yet.</p>
            <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

