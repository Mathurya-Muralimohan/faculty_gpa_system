<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';
requireAdmin();

$pageTitle = 'Manage Courses';
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $stmt = $pdo->prepare("
            INSERT INTO courses (department_id, year, semester, course_code, course_name, credits, is_elective, has_internship)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $_POST['department_id'],
            $_POST['year'],
            $_POST['semester'],
            $_POST['course_code'],
            $_POST['course_name'],
            $_POST['credits'],
            isset($_POST['is_elective']) ? 1 : 0,
            isset($_POST['has_internship']) ? 1 : 0
        ]);
        
        if ($result) {
            $success = 'Course added successfully';
        } else {
            $error = 'Failed to add course';
        }
    }
    
    if (isset($_POST['delete_course'])) {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$_POST['course_id']]);
        $success = 'Course deleted successfully';
    }
}

// Get all courses
$stmt = $pdo->query("
    SELECT c.*, d.name as dept_name, d.code as dept_code
    FROM courses c
    JOIN departments d ON c.department_id = d.id
    ORDER BY d.name, c.year, c.semester, c.course_code
");
$courses = $stmt->fetchAll();

// Get departments
$stmt = $pdo->query("SELECT * FROM departments");
$departments = $stmt->fetchAll();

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
    <h2 class="mb-4">Manage Courses</h2>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Add Course Form -->
    <div class="card mb-4">
        <div class="card-header">Add New Course</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select" required>
                        <option value="">Select...</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['code']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Semester</label>
                    <select name="semester" class="form-select" required>
                        <option value="1">1</option>
                        <option value="2">2</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Course Code</label>
                    <input type="text" name="course_code" class="form-control" required>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Credits</label>
                    <input type="number" name="credits" class="form-control" min="1" max="6" required>
                </div>
                
                <div class="col-md-9">
                    <label class="form-label">Course Name</label>
                    <input type="text" name="course_name" class="form-control" required>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label d-block">&nbsp;</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="is_elective" id="is_elective">
                        <label class="form-check-label" for="is_elective">Elective</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="has_internship" id="has_internship">
                        <label class="form-check-label" for="has_internship">Internship</label>
                    </div>
                </div>
                
                <div class="col-12">
                    <button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Courses List -->
    <div class="card">
        <div class="card-header">All Courses</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Year</th>
                            <th>Sem</th>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['dept_code']); ?></td>
                                <td><?php echo $course['year']; ?></td>
                                <td><?php echo $course['semester']; ?></td>
                                <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td><?php echo $course['credits']; ?></td>
                                <td>
                                    <?php if ($course['is_elective']): ?>
                                        <span class="badge bg-info">Elective</span>
                                    <?php endif; ?>
                                    <?php if ($course['has_internship']): ?>
                                        <span class="badge bg-warning">Internship</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this course?');">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" name="delete_course" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
