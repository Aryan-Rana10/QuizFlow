<?php
/**
 * QuizFlow - Institutional Login Portal
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

// If already logged in, redirect to role dashboard
if (is_logged_in()) {
    $currentUser = current_user();
    header('Location: ' . dashboard_url_for_role($currentUser['role'] ?? 'student'));
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid or expired security token. Please refresh and try again.';
    } else {
        $loginInput = trim($_POST['login_input'] ?? '');
        $password   = trim($_POST['password'] ?? '');

        if (empty($loginInput) || empty($password)) {
            $errorMessage = 'Please provide both your institutional username/email and password.';
        } else {
            $authResult = attempt_login($loginInput, $password);
            if ($authResult['success']) {
                $user = $authResult['user'];
                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                header('Location: ' . dashboard_url_for_role($user['role']));
                exit;
            } else {
                $errorMessage = $authResult['message'];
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
    <title>Sign In | QuizFlow College Portal</title>
    <link rel="stylesheet" href="assets/css/college-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-box">
        <div class="auth-header">
            <div class="auth-logo">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h2 class="auth-title">QuizFlow Portal</h2>
            <p class="auth-subtitle">College Examination & Assessment System</p>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?php echo htmlspecialchars($errorMessage); ?></div>
            </div>
        <?php endif; ?>

        <?php render_flash_messages(); ?>

        <form method="POST" action="login.php" autocomplete="off">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label class="form-label" for="loginInput">Username or Institutional Email</label>
                <input type="text" class="form-control" id="loginInput" name="login_input" required
                       placeholder="Enter your username or email"
                       value="<?php echo htmlspecialchars($_POST['login_input'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <label class="form-label" for="passwordInput" style="margin:0;">Password</label>
                </div>
                <input type="password" class="form-control" id="passwordInput" name="password" required
                       placeholder="Enter account password">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:10px; font-size:13.5px; font-weight:600; margin-top:6px;">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to Portal
            </button>
        </form>

        <div style="text-align:center; margin-top:22px; padding-top:16px; border-top:1px solid #f1f5f9; font-size:13px; color:#64748b;">
            New student or faculty member?
            <a href="signup.php" style="font-weight:600; color:#1d4ed8;">Create an Account</a>
        </div>
        <div style="text-align:center; margin-top:10px;">
            <a href="index.php" style="font-size:12px; color:#94a3b8;"><i class="fa-solid fa-house"></i> Return to Portal Home</a>
        </div>
    </div>
</div>

<div id="toastNotification"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
