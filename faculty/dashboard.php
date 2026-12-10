<?php
/**
 * QuizFlow - Faculty / Teacher Dashboard
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('teacher', '../login.php');

$user = current_user();
$facultyId = $user['id'];
$pdo = get_db_connection();

// POST Actions (CSRF Protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('dashboard.php');

    if (isset($_POST['toggle_status'])) {
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        if ($quizId > 0) {
            $stmt = $pdo->prepare("UPDATE `quizzes` SET `is_active` = NOT `is_active` WHERE `id` = ? AND `faculty_id` = ?");
            $stmt->execute([$quizId, $facultyId]);
            set_flash('success', 'Quiz visibility status updated.');
        }
        header('Location: dashboard.php');
        exit;
    }

    if (isset($_POST['delete_quiz'])) {
        $delId = (int)($_POST['quiz_id'] ?? 0);
        if ($delId > 0) {
            $del = $pdo->prepare("DELETE FROM `quizzes` WHERE `id` = ? AND `faculty_id` = ?");
            $del->execute([$delId, $facultyId]);
            set_flash('info', 'Assessment removed from active registry.');
        }
        header('Location: dashboard.php');
        exit;
    }
}

// Fetch Metrics for this faculty
$stmt = $pdo->prepare("SELECT COUNT(*) FROM `quizzes` WHERE `faculty_id` = ?");
$stmt->execute([$facultyId]);
$totalQuizzes = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM `quizzes` WHERE `faculty_id` = ? AND `is_active` = 1");
$stmt->execute([$facultyId]);
$activeQuizzes = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(a.id) as total_attempts, AVG(a.percentage) as avg_score
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    WHERE q.faculty_id = ?
");
$stmt->execute([$facultyId]);
$stats = $stmt->fetch();
$totalAttempts = (int)($stats['total_attempts'] ?? 0);
$avgScore = round((float)($stats['avg_score'] ?? 0), 1);

// Fetch Quizzes created by this faculty (ONLY_FULL_GROUP_BY safe)
$stmt = $pdo->prepare("
    SELECT q.id, q.faculty_id, q.title, q.subject, q.department, q.quiz_code, q.duration_minutes,
           q.passing_score, q.total_marks, q.is_active, q.created_at,
           COUNT(DISTINCT qs.id) as question_count,
           COUNT(DISTINCT a.id) as attempt_count
    FROM `quizzes` q
    LEFT JOIN `questions` qs ON q.id = qs.quiz_id
    LEFT JOIN `quiz_attempts` a ON q.id = a.quiz_id
    WHERE q.faculty_id = ?
    GROUP BY q.id, q.faculty_id, q.title, q.subject, q.department, q.quiz_code, q.duration_minutes,
             q.passing_score, q.total_marks, q.is_active, q.created_at
    ORDER BY q.created_at DESC
");
$stmt->execute([$facultyId]);
$quizzes = $stmt->fetchAll();

// Fetch Recent Student Submissions
$stmt = $pdo->prepare("
    SELECT a.*, q.title as quiz_title, q.quiz_code, u.name as student_name, u.roll_no_emp_id
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON a.student_id = u.id
    WHERE q.faculty_id = ?
    ORDER BY a.submitted_at DESC
    LIMIT 6
");
$stmt->execute([$facultyId]);
$recentSubmissions = $stmt->fetchAll();

define('PAGE_TITLE', 'Faculty Desk');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <!-- Topbar -->
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Faculty Administration Portal</span>
        </div>
        <div class="topbar-right">
            <div class="campus-status-pill">
                <span class="status-dot"></span>
                <span><?php echo htmlspecialchars($user['department']); ?></span>
            </div>
            <a href="create_quiz.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus"></i> Generate Quiz & Code
            </a>
        </div>
    </header>

    <!-- Content -->
    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Faculty Overview</h1>
                <p>Welcome, <?php echo htmlspecialchars($user['name']); ?> &middot; ID: <?php echo htmlspecialchars($user['roll_no_emp_id'] ?? ''); ?></p>
            </div>
            <div class="page-actions">
                <a href="create_quiz.php" class="btn btn-primary">
                    <i class="fa-solid fa-code"></i> Create Quiz & Generate Code
                </a>
            </div>
        </div>

        <!-- Academic Metrics Grid -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon-box metric-icon-blue">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalQuizzes; ?></h3>
                    <p>Total Quizzes</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $activeQuizzes; ?></h3>
                    <p>Active Assessments</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-purple">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $totalAttempts; ?></h3>
                    <p>Student Submissions</p>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-icon-box metric-icon-amber">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <div class="metric-data">
                    <h3><?php echo $avgScore; ?>%</h3>
                    <p>Average Performance</p>
                </div>
            </div>
        </div>

        <!-- Quizzes Table with Copyable Quiz Code -->
        <div class="card-panel">
            <div class="card-header">
                <div>
                    <h2 class="card-title">My Created Quizzes & Student Access Codes</h2>
                    <p style="font-size:12px; color:#64748b; margin-top:2px;">
                        Provide the unique Quiz Code to students so they can access the exam from their portal.
                    </p>
                </div>
                <div>
                    <input type="text" id="quizSearchInput" class="form-control" style="width:220px; font-size:12.5px; padding:5px 10px;"
                           placeholder="Filter by subject or code..." onkeyup="filterTable('quizSearchInput', 'facultyQuizTable')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-academic" id="facultyQuizTable">
                    <thead>
                        <tr>
                            <th>Quiz Code (Access)</th>
                            <th>Quiz Title / Course</th>
                            <th>Questions</th>
                            <th>Duration</th>
                            <th>Submissions</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($quizzes)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:36px; color:#94a3b8;">
                                    <i class="fa-regular fa-folder-open" style="font-size:28px; margin-bottom:8px; display:block;"></i>
                                    No quizzes created yet. Click <strong>"Generate Quiz & Code"</strong> to set up your first examination.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($quizzes as $q): ?>
                                <tr>
                                    <td>
                                        <button type="button" class="quiz-code-pill" onclick="copyQuizCode('<?php echo htmlspecialchars($q['quiz_code']); ?>')" title="Click to copy code for students">
                                            <i class="fa-solid fa-key"></i>
                                            <span><?php echo htmlspecialchars($q['quiz_code']); ?></span>
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <div style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($q['title']); ?></div>
                                        <div style="font-size:11.5px; color:#64748b;"><?php echo htmlspecialchars($q['subject']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-slate">
                                            <?php echo (int)$q['question_count']; ?> Questions
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-size:12.5px; color:#334155;">
                                            <i class="fa-regular fa-clock" style="color:#94a3b8;"></i> <?php echo (int)$q['duration_minutes']; ?> mins
                                        </span>
                                    </td>
                                    <td>
                                        <a href="quiz_results.php?quiz_id=<?php echo (int)$q['id']; ?>" style="font-weight:600; color:#1d4ed8;">
                                            <i class="fa-solid fa-users-viewfinder"></i> <?php echo (int)$q['attempt_count']; ?> submissions
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($q['is_active']): ?>
                                            <span class="badge badge-success"><i class="fa-solid fa-circle" style="font-size:6px;"></i> Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-slate">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <a href="manage_questions.php?quiz_id=<?php echo (int)$q['id']; ?>" class="btn btn-secondary btn-sm" title="Add / Edit Questions">
                                            <i class="fa-solid fa-list-check"></i> Questions
                                        </a>
                                        <a href="edit_quiz.php?quiz_id=<?php echo (int)$q['id']; ?>" class="btn btn-secondary btn-sm" title="Edit Quiz Settings">
                                            <i class="fa-solid fa-pen-to-square"></i> Settings
                                        </a>
                                        <a href="quiz_results.php?quiz_id=<?php echo (int)$q['id']; ?>" class="btn btn-secondary btn-sm" title="View Grades & Answers">
                                            <i class="fa-solid fa-square-poll-vertical"></i> Results
                                        </a>
                                        <form method="POST" action="dashboard.php" style="display:inline;">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="toggle_status" value="1">
                                            <input type="hidden" name="quiz_id" value="<?php echo (int)$q['id']; ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Active">
                                                <i class="fa-solid fa-toggle-on"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="dashboard.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this quiz and its question bank?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="delete_quiz" value="1">
                                            <input type="hidden" name="quiz_id" value="<?php echo (int)$q['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete Quiz">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Submissions List -->
        <?php if (!empty($recentSubmissions)): ?>
        <div class="card-panel">
            <div class="card-header">
                <h2 class="card-title">Recent Submissions for Your Quizzes</h2>
                <a href="quiz_results.php" class="btn btn-secondary btn-sm">View All Submissions &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table-academic">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Quiz Title</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Result</th>
                            <th>Submitted On</th>
                            <th style="text-align:right;">Audit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSubmissions as $sub): ?>
                            <tr>
                                <td style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($sub['student_name']); ?></td>
                                <td><code><?php echo htmlspecialchars($sub['roll_no_emp_id']); ?></code></td>
                                <td><?php echo htmlspecialchars($sub['quiz_title']); ?></td>
                                <td><?php echo (int)$sub['score']; ?> / <?php echo (int)$sub['total_marks']; ?></td>
                                <td style="font-weight:600;"><?php echo $sub['percentage']; ?>%</td>
                                <td>
                                    <?php if ($sub['status'] === 'passed'): ?>
                                        <span class="badge badge-success">Passed</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td style="color:#64748b; font-size:12px;"><?php echo format_academic_date($sub['submitted_at']); ?></td>
                                <td style="text-align:right;">
                                    <a href="../student/result.php?attempt_id=<?php echo (int)$sub['id']; ?>" class="btn btn-secondary btn-sm">
                                        <i class="fa-solid fa-file-invoice"></i> Review
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
