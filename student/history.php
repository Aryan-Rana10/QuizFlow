<?php
/**
 * QuizFlow - Student Examination History
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('student', '../login.php');

$user = current_user();
$studentId = $user['id'];
$pdo = get_db_connection();

$stmt = $pdo->prepare("
    SELECT a.*, q.title as quiz_title, q.subject, q.quiz_code, u.name as faculty_name
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON q.faculty_id = u.id
    WHERE a.student_id = ?
    ORDER BY a.submitted_at DESC
");
$stmt->execute([$studentId]);
$history = $stmt->fetchAll();

define('PAGE_TITLE', 'My Assessment History');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Student Desk / Assessment Records</span>
        </div>
        <div class="topbar-right">
            <a href="join_quiz.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-key"></i> Enter Quiz Code
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Academic Assessment History</h1>
                <p>Permanent record of all institutional tests attempted by <?php echo htmlspecialchars($user['name']); ?> (Roll: <?php echo htmlspecialchars($user['roll_no_emp_id']); ?>).</p>
            </div>
            <div>
                <input type="text" id="histSearchInput" class="form-control" style="width:220px; font-size:12.5px; padding:5px 10px;" 
                       placeholder="Filter by title or code..." onkeyup="filterTable('histSearchInput', 'historyTable')">
            </div>
        </div>

        <div class="card-panel">
            <div class="table-responsive">
                <table class="table-academic" id="historyTable">
                    <thead>
                        <tr>
                            <th>Quiz Code</th>
                            <th>Assessment Title / Course</th>
                            <th>Faculty In-Charge</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Status</th>
                            <th>Time Spent</th>
                            <th>Submitted Date</th>
                            <th style="text-align:right;">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="10" style="text-align:center; padding:36px; color:#94a3b8;">
                                    <i class="fa-solid fa-inbox" style="font-size:28px; margin-bottom:8px; display:block;"></i>
                                    No completed assessments on file. Enter a quiz code to take your first test.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): 
                                $grade = calculate_academic_grade($h['percentage']);
                            ?>
                                <tr>
                                    <td>
                                        <span class="quiz-code-pill" onclick="copyQuizCode('<?php echo htmlspecialchars($h['quiz_code']); ?>')">
                                            <?php echo htmlspecialchars($h['quiz_code']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($h['quiz_title']); ?></div>
                                        <div style="font-size:11.5px; color:#64748b;"><?php echo htmlspecialchars($h['subject']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($h['faculty_name']); ?></td>
                                    <td><strong><?php echo $h['score']; ?></strong> / <?php echo $h['total_marks']; ?></td>
                                    <td style="font-weight:700;"><?php echo $h['percentage']; ?>%</td>
                                    <td>
                                        <span class="badge <?php echo $grade['class']; ?>"><?php echo $grade['grade']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($h['status'] === 'passed'): ?>
                                            <span class="badge badge-success">Passed</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:#64748b; font-size:12.5px;">
                                        <?php echo format_seconds_to_time($h['time_taken_seconds']); ?>
                                    </td>
                                    <td style="color:#64748b; font-size:12px; white-space:nowrap;">
                                        <?php echo format_academic_date($h['submitted_at']); ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="result.php?attempt_id=<?php echo $h['id']; ?>" class="btn btn-secondary btn-sm">
                                            <i class="fa-solid fa-file-invoice"></i> Score Card
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
