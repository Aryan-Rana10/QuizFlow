<?php
/**
 * QuizFlow - Superior Executive Administration Dashboard
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('admin', '../login.php');

$user = current_user();
$pdo = get_db_connection();

// Executive Metrics
$stmt = $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'student'");
$totalStudents = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'teacher'");
$totalFaculty = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'teacher' AND `status` = 'pending'");
$pendingFacultyCount = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM `quizzes`");
$totalQuizzes = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM `quiz_attempts`");
$totalAttempts = (int)$stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT 
        SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) as passed_count,
        AVG(percentage) as avg_score
    FROM `quiz_attempts`
");
$stats = $stmt->fetch();
$passedAttempts = (int)($stats['passed_count'] ?? 0);
$passRate = $totalAttempts > 0 ? round(($passedAttempts / $totalAttempts) * 100, 1) : 0;
$institutionAvgScore = round((float)($stats['avg_score'] ?? 0), 1);

// Department Summaries
$deptStmt = $pdo->query("
    SELECT department,
           COUNT(DISTINCT CASE WHEN role = 'teacher' THEN id END) as faculty_count,
           COUNT(DISTINCT CASE WHEN role = 'student' THEN id END) as student_count
    FROM `users`
    WHERE department IS NOT NULL AND department != ''
    GROUP BY department
    ORDER BY student_count DESC
");
$departments = $deptStmt->fetchAll();

// Recent Submissions Across University
$recentSubmissions = $pdo->query("
    SELECT a.*, q.title as quiz_title, q.quiz_code, 
           u.name as student_name, u.roll_no_emp_id,
           f.name as faculty_name
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON a.student_id = u.id
    JOIN `users` f ON q.faculty_id = f.id
    ORDER BY a.submitted_at DESC
    LIMIT 6
")->fetchAll();

// Recent User Signups
$recentUsers = $pdo->query("
    SELECT * FROM `users` 
    ORDER BY `created_at` DESC 
    LIMIT 5
")->fetchAll();

define('PAGE_TITLE', 'Executive Administration');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Institutional Administration & Oversight</span>
        </div>
        <div class="topbar-right">
            <div class="campus-status-pill">
                <span class="status-dot"></span>
                <span>Session Active &middot; Central Portal</span>
            </div>
            <a href="announcements.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-bullhorn"></i> Campus Notice
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <?php if ($pendingFacultyCount > 0): ?>
            <div style="background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #d97706; color:#92400e; padding:12px 16px; border-radius:6px; margin-bottom:20px; font-size:13.5px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <div>
                    <i class="fa-solid fa-user-clock"></i>
                    <strong><?php echo $pendingFacultyCount; ?></strong> faculty registration<?php echo $pendingFacultyCount > 1 ? 's' : ''; ?> awaiting administrator approval.
                </div>
                <a href="users.php?role=pending" class="btn btn-secondary btn-sm">Review Pending Accounts &rarr;</a>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Executive Academic Dashboard</h1>
                <p>Dean's Office &middot; Central Examination System &middot; <?php echo htmlspecialchars($user['name']); ?></p>
            </div>
            <div class="page-actions">
                <a href="users.php" class="btn btn-secondary">
                    <i class="fa-solid fa-users"></i> Manage Directory
                </a>
                <a href="quizzes.php" class="btn btn-primary">
                    <i class="fa-solid fa-book-bookmark"></i> Master Quiz Monitor
                </a>
            </div>
        </div>

        <!-- Superior Academic KPI Metrics Grid -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon-box metric-icon-blue">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalStudents; ?></h3>
                    <p>Enrolled Students</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-green">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalFaculty; ?></h3>
                    <p>Faculty Members</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-purple">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalQuizzes; ?></h3>
                    <p>Assessments Hosted</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-slate">
                    <i class="fa-solid fa-check-to-slot"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalAttempts; ?></h3>
                    <p>Total Submissions</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-amber">
                    <i class="fa-solid fa-percent"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $passRate; ?>%</h3>
                    <p>Campus Pass Rate</p>
                </div>
            </div>
        </div>

        <div class="grid-aside-340" style="margin-bottom:24px;">
            
            <!-- Left: Live Examination Submissions Across All Departments -->
            <div class="card-panel" style="margin-bottom:0;">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Live Examination Submissions (Campus-Wide)</h2>
                        <p style="font-size:12px; color:#64748b; margin-top:2px;">Real-time stream of student test submissions across all courses.</p>
                    </div>
                    <a href="results.php" class="btn btn-secondary btn-sm">Full Audits &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table-academic">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll No</th>
                                <th>Assessment & Code</th>
                                <th>Instructor</th>
                                <th>Score</th>
                                <th>Status</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentSubmissions)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; padding:32px; color:#94a3b8;">No assessment attempts on record yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentSubmissions as $sub): ?>
                                    <tr>
                                        <td style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($sub['student_name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($sub['roll_no_emp_id']); ?></code></td>
                                        <td>
                                            <div style="font-weight:500;"><?php echo htmlspecialchars($sub['quiz_title']); ?></div>
                                            <span class="quiz-code-pill" style="font-size:11px; padding:2px 6px;" onclick="copyQuizCode('<?php echo htmlspecialchars($sub['quiz_code']); ?>')">
                                                <?php echo htmlspecialchars($sub['quiz_code']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($sub['faculty_name']); ?></td>
                                        <td><strong><?php echo $sub['score']; ?></strong>/<?php echo $sub['total_marks']; ?> (<?php echo $sub['percentage']; ?>%)</td>
                                        <td>
                                            <?php if ($sub['status'] === 'passed'): ?>
                                                <span class="badge badge-success">Passed</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Failed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="color:#64748b; font-size:12px; white-space:nowrap;">
                                            <?php echo format_academic_date($sub['submitted_at']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right: Departmental Enrollments & Recent Registrations -->
            <div>
                <div class="card-panel" style="margin-bottom:20px;">
                    <div class="card-header">
                        <h2 class="card-title">Departments Overview</h2>
                    </div>
                    <div class="card-body" style="padding:14px;">
                        <?php foreach ($departments as $dept): ?>
                            <div style="border-bottom:1px solid #f1f5f9; padding:10px 0; display:flex; justify-content:space-between; align-items:center; font-size:12.5px;">
                                <div>
                                    <strong style="color:#0f172a;"><?php echo htmlspecialchars($dept['department']); ?></strong>
                                    <div style="font-size:11px; color:#64748b;">
                                        <?php echo $dept['faculty_count']; ?> Faculty &middot; <?php echo $dept['student_count']; ?> Students
                                    </div>
                                </div>
                                <span class="badge badge-slate"><?php echo $dept['student_count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card-panel" style="margin-bottom:0;">
                    <div class="card-header">
                        <h2 class="card-title">Recent Accounts</h2>
                        <a href="users.php" class="btn btn-secondary btn-sm">All &rarr;</a>
                    </div>
                    <div class="card-body" style="padding:12px 16px;">
                        <?php foreach ($recentUsers as $ru): ?>
                            <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #f8fafc; font-size:12px;">
                                <div>
                                    <strong style="color:#0f172a;"><?php echo htmlspecialchars($ru['name']); ?></strong>
                                    <div style="color:#64748b; font-size:11px;"><?php echo htmlspecialchars($ru['email']); ?></div>
                                </div>
                                <span class="badge <?php echo $ru['role'] === 'admin' ? 'badge-info' : ($ru['role'] === 'teacher' ? 'badge-success' : 'badge-slate'); ?>">
                                    <?php echo ucfirst($ru['role']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
