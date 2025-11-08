<?php
require_once '../includes/db_connect.php';
require_once '../includes/session.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $index_number = strtoupper(trim($_POST['index_number'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($name) || empty($index_number) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Auto-detect department from index number (e.g., 22FIS123 -> FIS)
        $prefix = substr($index_number, 2, 3);
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ?");
        $stmt->execute([$prefix]);
        $dept = $stmt->fetch();
        
        if (!$dept) {
            $error = 'Invalid index number format. Must contain FIS, CDS, or CSE';
        } else {
            // Check if index or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE index_number = ? OR email = ?");
            $stmt->execute([$index_number, $email]);
            
            if ($stmt->fetch()) {
                $error = 'Index number or email already registered';
            } else {
                // Register user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (name, index_number, department_id, email, password)
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$name, $index_number, $dept['id'], $email, $hashed_password])) {
                    $success = 'Registration successful! You can now login.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Student Registration';
require_once '../includes/header.php';
?>

<div class="login-container">
    <div class="card">
        <div class="card-header text-center">
            <h4 class="mb-0">Student Registration</h4>
        </div>
        <div class="card-body p-4">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <a href="login.php" class="btn btn-primary w-100">Go to Login</a>
            <?php else: ?>
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Index Number</label>
                        <input type="text" name="index_number" class="form-control" placeholder="e.g., 22FIS123" 
                               value="<?php echo htmlspecialchars($_POST['index_number'] ?? ''); ?>" required>
                        <small class="text-muted">Format: YearDeptNumber (e.g., 22FIS123, 23CDS045, 21CSE089)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Register</button>
                </form>
                
                <div class="text-center mt-3">
                    <small>Already have an account? <a href="login.php">Login here</a></small>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
