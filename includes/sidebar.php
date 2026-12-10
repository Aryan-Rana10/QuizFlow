<?php
/**
 * QuizFlow Layout - Sidebar Navigation
 */
$user = current_user();
$base = isset($basePath) ? $basePath : '../';
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $user['role'] ?? 'student';
?>

<aside class="app-sidebar">
    <div class="sidebar-brand">
        <div class="brand-crest">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>
        <div class="brand-text">
            <h1>QuizFlow</h1>
            <p>University Portal</p>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <div class="nav-section-title">Administration</div>
            <a href="<?php echo $base; ?>admin/dashboard.php" class="sidebar-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Executive Dashboard</span>
            </a>
            <a href="<?php echo $base; ?>admin/users.php" class="sidebar-link <?php echo ($currentPage == 'users.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-users"></i>
                <span>User Directory</span>
            </a>
            <a href="<?php echo $base; ?>admin/quizzes.php" class="sidebar-link <?php echo ($currentPage == 'quizzes.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book-bookmark"></i>
                <span>Master Quizzes & Codes</span>
            </a>
            <a href="<?php echo $base; ?>admin/results.php" class="sidebar-link <?php echo ($currentPage == 'results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i>
                <span>Examination Audits</span>
            </a>
            <a href="<?php echo $base; ?>admin/announcements.php" class="sidebar-link <?php echo ($currentPage == 'announcements.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Announcements</span>
            </a>

        <?php elseif ($role === 'teacher'): ?>
            <div class="nav-section-title">Faculty Desk</div>
            <a href="<?php echo $base; ?>faculty/dashboard.php" class="sidebar-link <?php echo ($currentPage == 'dashboard.php' || $currentPage == 'manage_questions.php' || $currentPage == 'edit_quiz.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chalkboard-user"></i>
                <span>Faculty Dashboard</span>
            </a>
            <a href="<?php echo $base; ?>faculty/create_quiz.php" class="sidebar-link <?php echo ($currentPage == 'create_quiz.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-plus-circle"></i>
                <span>Generate New Quiz</span>
            </a>
            <a href="<?php echo $base; ?>faculty/quiz_results.php" class="sidebar-link <?php echo ($currentPage == 'quiz_results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-square-poll-vertical"></i>
                <span>Student Submissions</span>
            </a>

        <?php else: // Student ?>
            <div class="nav-section-title">Student Desk</div>
            <a href="<?php echo $base; ?>student/dashboard.php" class="sidebar-link <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-house-chimney"></i>
                <span>My Portal</span>
            </a>
            <a href="<?php echo $base; ?>student/join_quiz.php" class="sidebar-link <?php echo ($currentPage == 'join_quiz.php' || $currentPage == 'take_quiz.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-key"></i>
                <span>Enter Quiz Code</span>
            </a>
            <a href="<?php echo $base; ?>student/history.php" class="sidebar-link <?php echo ($currentPage == 'history.php' || $currentPage == 'result.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>Assessment History</span>
            </a>
        <?php endif; ?>

        <div class="nav-section-title">Account</div>
        <a href="<?php echo $base; ?>logout.php" class="sidebar-link" onclick="return confirm('Confirm sign out from institutional session?');">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Sign Out</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar-badge">
                <?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="user-meta-name"><?php echo htmlspecialchars($user['name'] ?? 'Guest'); ?></div>
                <div class="user-meta-role"><?php echo htmlspecialchars($user['role'] ?? 'User'); ?></div>
            </div>
        </div>
        <a href="<?php echo $base; ?>logout.php" title="Sign Out" style="color:#94a3b8; font-size:14px;">
            <i class="fa-solid fa-power-off"></i>
        </a>
    </div>
</aside>
