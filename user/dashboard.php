<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireUser();

$pageTitle = 'Student Dashboard';

// Get student's semester GPAs
$stmt = $pdo->prepare("
    SELECT year, semester, gpa, total_credits 
    FROM semester_gpa 
    WHERE user_id = ?
    ORDER BY year, semester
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

// Get department name
$stmt = $pdo->prepare("SELECT d.name FROM departments d JOIN users u ON d.id = u.department_id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$deptName = $stmt->fetchColumn();

require_once '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Faculty GPA System</a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text text-white me-3">
                <?php echo htmlspecialchars($_SESSION['user_name']); ?> 
                (<?php echo htmlspecialchars($_SESSION['user_index']); ?>)
            </span>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container-custom">
    <h2 class="mb-4">Student Dashboard</h2>
    
    <!-- Student Info Card -->
    <div class="card mb-4">
        <div class="card-header">My Information</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong>Name:</strong><br>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </div>
                <div class="col-md-3">
                    <strong>Index Number:</strong><br>
                    <?php echo htmlspecialchars($_SESSION['user_index']); ?>
                </div>
                <div class="col-md-3">
                    <strong>Department:</strong><br>
                    <?php echo htmlspecialchars($deptName); ?>
                </div>
                <div class="col-md-3">
                    <strong>CGPA:</strong><br>
                    <span class="gpa-display" style="font-size: 1.5rem;"><?php echo number_format($cgpa, 2); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Calculate New GPA</div>
                <div class="card-body">
                    <form action="calculate_gpa.php" method="GET">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Year</label>
                                <select name="year" class="form-select" required>
                                    <option value="">Choose...</option>
                                    <option value="1">Year 1</option>
                                    <option value="2">Year 2</option>
                                    <option value="3">Year 3</option>
                                    <option value="4">Year 4</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Select Semester</label>
                                <select name="semester" class="form-select" required>
                                    <option value="">Choose...</option>
                                    <option value="1">Semester 1</option>
                                    <option value="2">Semester 2</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100">Start Calculation</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Quick Links</div>
                <div class="card-body">
                    <a href="view_gpa.php" class="btn btn-success w-100 mb-2">View GPA History</a>
                    <a href="dashboard.php" class="btn btn-info w-100">Refresh Dashboard</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- GPA Summary -->
    <div class="card">
        <div class="card-header">Semester GPA Summary</div>
        <div class="card-body">
            <?php if ($semesters): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th>Semester</th>
                                <th>GPA</th>
                                <th>Credits</th>
                                <th>Date Calculated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($semesters as $sem): ?>
                                <tr>
                                    <td>Year <?php echo $sem['year']; ?></td>
                                    <td>Semester <?php echo $sem['semester']; ?></td>
                                    <td><strong class="text-primary"><?php echo number_format($sem['gpa'], 2); ?></strong></td>
                                    <td><?php echo $sem['total_credits']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($sem['created_at'] ?? 'now')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-info">
                                <th colspan="2">Overall CGPA</th>
                                <th colspan="3" class="text-primary"><?php echo number_format($cgpa, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center my-4">
                    No GPA records yet. Start by calculating your semester GPA above.
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>