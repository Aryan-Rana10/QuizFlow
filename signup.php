<?php
/**
 * QuizFlow - Institutional Registration Portal
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

if (is_logged_in()) {
    $currentUser = current_user();
    header('Location: ' . dashboard_url_for_role($currentUser['role'] ?? 'student'));
    exit;
}

$allowedDepartments = [
    'Computer Science & Engineering',
    'Information Technology',
    'Electronics & Communication',
    'Mechanical Engineering',
    'Civil Engineering',
    'Management Studies'
];

$errorMessage = '';
$selectedRole = 'student';
$selectedDepartment = $allowedDepartments[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name               = trim($_POST['name'] ?? '');
    $email              = trim($_POST['email'] ?? '');
    $username           = trim($_POST['username'] ?? '');
    $password           = trim($_POST['password'] ?? '');
    $selectedRole       = trim($_POST['role'] ?? 'student');
    $selectedDepartment = trim($_POST['department'] ?? $allowedDepartments[0]);
    $rollEmpId          = trim($_POST['roll_no_emp_id'] ?? '');

    if (!in_array($selectedRole, ['student', 'teacher'], true)) {
        $selectedRole = 'student';
    }
    if (!in_array($selectedDepartment, $allowedDepartments, true)) {
        $selectedDepartment = $allowedDepartments[0];
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid or expired security token. Please submit the form again.';
    } elseif (empty($name) || empty($email) || empty($username) || empty($password) || empty($rollEmpId)) {
        $errorMessage = 'All fields are mandatory for institutional registration.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please provide a valid institutional email address.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errorMessage = 'Username must be 3-50 characters and contain only letters, numbers, underscores, dots, or hyphens.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password must be at least 6 characters long.';
    } else {
        $pdo = get_db_connection();

        // Check if username or email already exists
        $checkStmt = $pdo->prepare("SELECT id FROM `users` WHERE `username` = ? OR `email` = ?");
        $checkStmt->execute([$username, $email]);
        if ($checkStmt->fetch()) {
            $errorMessage = 'An account with this username or email already exists in the registry.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            // Faculty registrations require administrator approval before sign-in
            $initialStatus = ($selectedRole === 'teacher') ? 'pending' : 'active';

            $insertStmt = $pdo->prepare("
                INSERT INTO `users` (`name`, `email`, `username`, `password`, `role`, `department`, `roll_no_emp_id`, `status`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            try {
                $insertStmt->execute([$name, $email, $username, $hashedPassword, $selectedRole, $selectedDepartment, $rollEmpId, $initialStatus]);

                if ($selectedRole === 'teacher') {
                    set_flash('info', 'Faculty registration submitted! An administrator must approve your account before you can sign in.');
                } else {
                    set_flash('success', 'Account created successfully! Please sign in using your credentials.');
                }
                header('Location: login.php');
                exit;
            } catch (Exception $e) {
                error_log('Signup failed: ' . $e->getMessage());
                $errorMessage = 'Registration could not be completed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Institutional Registration | QuizFlow Portal</title>
    <link rel="stylesheet" href="assets/css/college-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="auth-wrapper" style="padding:20px 16px;">
    <div class="auth-box" style="max-width:520px; padding:30px 32px;">
        <div class="auth-header" style="margin-bottom:20px;">
            <div class="auth-logo" style="width:42px; height:42px; font-size:18px;">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h2 class="auth-title">Create Account</h2>
            <p class="auth-subtitle">Register for the University Examination System</p>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?php echo htmlspecialchars($errorMessage); ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="signup.php">
            <?php echo csrf_field(); ?>

            <!-- Account Role Selection -->
            <div class="form-group">
                <label class="form-label">Select Institutional Role</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <label style="border:1px solid #cbd5e1; border-radius:6px; padding:10px; display:flex; align-items:center; gap:8px; cursor:pointer; background:#ffffff;" id="roleLabelStudent">
                        <input type="radio" name="role" value="student" <?php echo $selectedRole === 'student' ? 'checked' : ''; ?> onchange="updateRoleFields('student')">
                        <span style="font-weight:600; font-size:13px;"><i class="fa-solid fa-user-graduate" style="color:#1d4ed8;"></i> Student</span>
                    </label>
                    <label style="border:1px solid #cbd5e1; border-radius:6px; padding:10px; display:flex; align-items:center; gap:8px; cursor:pointer; background:#ffffff;" id="roleLabelTeacher">
                        <input type="radio" name="role" value="teacher" <?php echo $selectedRole === 'teacher' ? 'checked' : ''; ?> onchange="updateRoleFields('teacher')">
                        <span style="font-weight:600; font-size:13px;"><i class="fa-solid fa-chalkboard-user" style="color:#059669;"></i> Faculty / Teacher</span>
                    </label>
                </div>
                <div id="facultyApprovalNote" class="form-text" style="display:<?php echo $selectedRole === 'teacher' ? 'block' : 'none'; ?>; color:#92400e;">
                    <i class="fa-solid fa-clock"></i> Faculty accounts require administrator approval before first sign-in.
                </div>
            </div>

            <!-- Full Name -->
            <div class="form-group">
                <label class="form-label" for="regName">Full Legal Name</label>
                <input type="text" class="form-control" id="regName" name="name" required placeholder="e.g. Arun Kumar or Prof. Rajesh" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <!-- Institutional Email -->
                <div class="form-group">
                    <label class="form-label" for="regEmail">Institutional Email</label>
                    <input type="email" class="form-control" id="regEmail" name="email" required placeholder="user@college.edu" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <!-- Username -->
                <div class="form-group">
                    <label class="form-label" for="regUsername">System Username</label>
                    <input type="text" class="form-control" id="regUsername" name="username" required placeholder="e.g. student_arun" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="regPassword">Account Password</label>
                    <input type="password" class="form-control" id="regPassword" name="password" required minlength="6" placeholder="Min 6 characters">
                </div>

                <!-- Roll Number / Employee ID -->
                <div class="form-group">
                    <label class="form-label" id="idLabel" for="regRollEmp">Student Roll Number</label>
                    <input type="text" class="form-control" id="regRollEmp" name="roll_no_emp_id" required placeholder="e.g. CS-2024-041" value="<?php echo htmlspecialchars($_POST['roll_no_emp_id'] ?? ''); ?>">
                </div>
            </div>

            <!-- Department -->
            <div class="form-group">
                <label class="form-label" for="regDept">Academic Department</label>
                <select class="form-control" id="regDept" name="department" required>
                    <?php foreach ($allowedDepartments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $selectedDepartment === $dept ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:10px; font-weight:600; margin-top:6px;">
                <i class="fa-solid fa-check"></i> Complete Registration
            </button>
        </form>

        <div style="text-align:center; margin-top:20px; padding-top:14px; border-top:1px solid #f1f5f9; font-size:13px; color:#64748b;">
            Already registered?
            <a href="login.php" style="font-weight:600; color:#1d4ed8;">Sign In to Portal</a>
        </div>
    </div>
</div>

<script>
function updateRoleFields(role) {
    const idLabel = document.getElementById('idLabel');
    const input = document.getElementById('regRollEmp');
    const note = document.getElementById('facultyApprovalNote');
    if (role === 'teacher') {
        idLabel.textContent = 'Faculty / Employee ID';
        input.placeholder = 'e.g. FAC-CS-102';
        if (note) note.style.display = 'block';
    } else {
        idLabel.textContent = 'Student Roll Number';
        input.placeholder = 'e.g. CS-2024-041';
        if (note) note.style.display = 'none';
    }
}
updateRoleFields(<?php echo json_encode($selectedRole); ?>);
</script>
</body>
</html>
