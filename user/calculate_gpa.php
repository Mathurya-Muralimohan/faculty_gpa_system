<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireUser();

$pageTitle = 'Calculate GPA';
$year = $_GET['year'] ?? '';
$semester = $_GET['semester'] ?? '';
$success = '';
$error = '';

if (!$year || !$semester) {
    header('Location: dashboard.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grades = $_POST['grade'] ?? [];
    $courseIds = $_POST['course_id'] ?? [];
    
    if (empty($grades)) {
        $error = 'Please enter grades for at least one course';
    } else {
        try {
            $pdo->beginTransaction(); 
            
            $totalPoints = 0;
            $totalCredits = 0;
            
            // Delete existing results for this semester
            $stmt = $pdo->prepare("DELETE FROM results WHERE user_id = ? AND year = ? AND semester = ?");
            $stmt->execute([$_SESSION['user_id'], $year, $semester]);
            
            // Insert new results
            foreach ($grades as $courseId => $grade) {
                if (empty($grade)) continue;
                
                // Get course credits
                $stmt = $pdo->prepare("SELECT credits FROM courses WHERE id = ?");
                $stmt->execute([$courseId]);
                $credits = $stmt->fetchColumn();
                
                $gradePoint = getGradePoint($grade);
                
                $stmt = $pdo->prepare("
                    INSERT INTO results (user_id, course_id, grade, grade_point, year, semester)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $courseId, $grade, $gradePoint, $year, $semester]);
                
                $totalPoints += $gradePoint * $credits;
                $totalCredits += $credits;
            }
            
            // Calculate and save semester GPA
            $gpa = $totalCredits > 0 ? $totalPoints / $totalCredits : 0;
            
            $stmt = $pdo->prepare("
                INSERT INTO semester_gpa (user_id, year, semester, gpa, total_credits)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE gpa = ?, total_credits = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $year, $semester, $gpa, $totalCredits, $gpa, $totalCredits]);
            
            $pdo->commit();
            $success = 'GPA calculated and saved successfully! GPA: ' . number_format($gpa, 2);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to save GPA. Please try again.';
        }
    }
}

// Get courses for this semester
$stmt = $pdo->prepare("
    SELECT c.*, 
           r.grade as saved_grade
    FROM courses c
    LEFT JOIN results r ON c.id = r.course_id AND r.user_id = ? AND r.year = ? AND r.semester = ?
    WHERE c.department_id = ? AND c.year = ? AND c.semester = ?
    ORDER BY c.course_code
");
$stmt->execute([$_SESSION['user_id'], $year, $semester, $_SESSION['department_id'], $year, $semester]);
$courses = $stmt->fetchAll();

// Check if it's an internship semester
$hasInternship = false;
foreach ($courses as $course) {
    if ($course['has_internship']) {
        $hasInternship = true;
        break; 
    }
}

$grades = ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'E', 'F'];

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
    <h2 class="mb-4">Calculate GPA - Year <?php echo htmlspecialchars($year); ?> Semester <?php echo htmlspecialchars($semester); ?></h2>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <a href="dashboard.php" class="btn btn-sm btn-primary ms-3">Back to Dashboard</a>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($hasInternship && empty($courses)): ?>
        <div class="alert alert-info">
            <h5>Internship Semester</h5>
            <p>This is an internship semester. No courses are scheduled for GPA calculation.</p>
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    <?php elseif (empty($courses)): ?>
        <div class="alert alert-warning">
            <h5>No Courses Found</h5>
            <p>There are no courses registered for this semester yet. Please contact the administrator.</p>
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">Enter Your Grades</div>
            <div class="card-body">
                <form method="POST" id="gpa-form">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Grade</th>
                                    <th>Grade Point</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr class="course-row" data-credits="<?php echo $course['credits']; ?>">
                                        <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($course['course_name']); ?>
                                            <?php if ($course['is_elective']): ?>
                                                <span class="badge bg-info">Elective</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $course['credits']; ?></td>
                                        <td>
                                            <select name="grade[<?php echo $course['id']; ?>]" 
                                                    class="form-select grade-select grade-input" 
                                                    onchange="calculateGPA()">
                                                <option value="">Select</option>
                                                <?php foreach ($grades as $g): ?>
                                                    <option value="<?php echo $g; ?>" 
                                                            <?php echo ($course['saved_grade'] ?? '') === $g ? 'selected' : ''; ?>>
                                                        <?php echo $g; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="hidden" name="course_id[]" value="<?php echo $course['id']; ?>">
                                        </td>
                                        <td class="grade-point-display">-</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5>Calculated GPA</h5>
                                    <div class="gpa-display" id="calculated-gpa">0.00</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="w-100">
                                <button type="submit" class="btn btn-success w-100 mb-2">Save GPA</button>
                                <a href="dashboard.php" class="btn btn-secondary w-100">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function calculateGPA() {
    let totalPoints = 0;
    let totalCredits = 0;
    
    const rows = document.querySelectorAll('.course-row');
    rows.forEach(row => {
        const gradeSelect = row.querySelector('.grade-select');
        const grade = gradeSelect.value;
        const credits = parseInt(row.dataset.credits);
        const gradePointDisplay = row.querySelector('.grade-point-display');
        
        if (grade) {
            const gradePoint = getGradePoint(grade);
            gradePointDisplay.textContent = gradePoint.toFixed(2);
            totalPoints += gradePoint * credits;
            totalCredits += credits;
        } else {
            gradePointDisplay.textContent = '-';
        }
    });
    
    const gpa = totalCredits > 0 ? (totalPoints / totalCredits).toFixed(2) : '0.00';
    document.getElementById('calculated-gpa').textContent = gpa;
}

function getGradePoint(grade) {
    const points = {
        'A+': 4.0, 'A': 4.0, 'A-': 3.7,
        'B+': 3.3, 'B': 3.0, 'B-': 2.7,
        'C+': 2.3, 'C': 2.0, 'C-': 1.7,
        'D+': 1.3, 'D': 1.0, 'E': 0.0, 'F': 0.0
    };
    return points[grade] || 0;
}

// Calculate on page load if grades are pre-filled
document.addEventListener('DOMContentLoaded', calculateGPA);
</script>

<?php require_once '../includes/footer.php'; ?>
