<?php
/**
 * QuizFlow - Faculty Submissions & Grading Analytics
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('teacher', '../login.php');

$user = current_user();
$facultyId = $user['id'];
$pdo = get_db_connection();

$selectedQuizId = (int)($_GET['quiz_id'] ?? 0);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sql = "
        SELECT u.roll_no_emp_id as 'Roll Number',
               u.name as 'Student Name',
               u.email as 'Student Email',
               q.title as 'Quiz Title',
               q.quiz_code as 'Quiz Code',
               a.score as 'Score Obtained',
               a.total_marks as 'Total Marks',
               a.percentage as 'Percentage',
               UPPER(a.status) as 'Result Status',
               a.time_taken_seconds as 'Time Taken (Seconds)',
               a.submitted_at as 'Submission Date'
        FROM `quiz_attempts` a
        JOIN `quizzes` q ON a.quiz_id = q.id
        JOIN `users` u ON a.student_id = u.id
        WHERE q.faculty_id = ?
    ";
    $params = [$facultyId];
    if ($selectedQuizId > 0) {
        $sql .= " AND q.id = ?";
        $params[] = $selectedQuizId;
    }
    $sql .= " ORDER BY a.submitted_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=quiz_submissions_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    $headers = [
        'Roll Number', 'Student Name', 'Student Email', 'Quiz Title', 'Quiz Code',
        'Score Obtained', 'Total Marks', 'Percentage', 'Result Status',
        'Time Taken (Seconds)', 'Submission Date'
    ];
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, array_map('sanitize_csv_cell', $row));
    }
    fclose($output);
    exit;
}

// Fetch list of quizzes for dropdown
$stmt = $pdo->prepare("SELECT id, title, quiz_code FROM `quizzes` WHERE `faculty_id` = ? ORDER BY `title` ASC");
$stmt->execute([$facultyId]);
$facultyQuizzes = $stmt->fetchAll();

// Query submissions
$sql = "
    SELECT a.*, q.title as quiz_title, q.quiz_code, q.passing_score,
           u.name as student_name, u.email as student_email, u.roll_no_emp_id, u.department as student_dept
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON a.student_id = u.id
    WHERE q.faculty_id = ?
";
$params = [$facultyId];
if ($selectedQuizId > 0) {
    $sql .= " AND q.id = ?";
    $params[] = $selectedQuizId;
}
$sql .= " ORDER BY a.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

define('PAGE_TITLE', 'Student Submissions');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Faculty Desk / Student Submissions</span>
        </div>
        <div class="topbar-right">
            <a href="quiz_results.php?quiz_id=<?php echo $selectedQuizId; ?>&export=csv" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-excel" style="color:#059669;"></i> Export Grade Sheet (CSV)
            </a>
            <a href="dashboard.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Faculty Desk
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Examination Submissions & Grade Reports</h1>
                <p>Review student assessment performance, score breakdown, and time metrics.</p>
            </div>
            
            <!-- Filter Dropdown -->
            <form method="GET" action="quiz_results.php" style="display:flex; gap:10px; align-items:center;">
                <label style="font-size:12.5px; font-weight:600; color:#475569;">Filter Quiz:</label>
                <select name="quiz_id" class="form-control" style="width:260px; font-size:12.5px; padding:6px 10px;" onchange="this.form.submit()">
                    <option value="0">All Faculty Assessments</option>
                    <?php foreach ($facultyQuizzes as $fq): ?>
                        <option value="<?php echo $fq['id']; ?>" <?php echo $selectedQuizId == $fq['id'] ? 'selected' : ''; ?>>
                            [<?php echo htmlspecialchars($fq['quiz_code']); ?>] <?php echo htmlspecialchars($fq['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="card-panel">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Completed Student Tests (<?php echo count($submissions); ?>)</h2>
                </div>
                <div>
                    <input type="text" id="subSearchInput" class="form-control" style="width:220px; font-size:12.5px; padding:5px 10px;" 
                           placeholder="Search student or roll no..." onkeyup="filterTable('subSearchInput', 'submissionsTable')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-academic" id="submissionsTable">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Roll Number</th>
                            <th>Quiz Title</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Academic Grade</th>
                            <th>Result Status</th>
                            <th>Time Spent</th>
                            <th>Submitted On</th>
                            <th style="text-align:right;">Audit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="10" style="text-align:center; padding:36px; color:#94a3b8;">
                                    <i class="fa-regular fa-clipboard" style="font-size:28px; margin-bottom:8px; display:block;"></i>
                                    No student submissions recorded for this selection yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): 
                                $grade = calculate_academic_grade($sub['percentage']);
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($sub['student_name']); ?></div>
                                        <div style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($sub['student_email']); ?></div>
                                    </td>
                                    <td>
                                        <code style="font-weight:600; background:#f1f5f9; padding:2px 6px; border-radius:4px;">
                                            <?php echo htmlspecialchars($sub['roll_no_emp_id']); ?>
                                        </code>
                                    </td>
                                    <td>
                                        <div style="font-weight:500;"><?php echo htmlspecialchars($sub['quiz_title']); ?></div>
                                        <span class="quiz-code-pill" style="font-size:11px; padding:2px 6px;" onclick="copyQuizCode('<?php echo htmlspecialchars($sub['quiz_code']); ?>')">
                                            <?php echo htmlspecialchars($sub['quiz_code']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $sub['score']; ?></strong> / <?php echo $sub['total_marks']; ?>
                                    </td>
                                    <td style="font-weight:700;">
                                        <?php echo $sub['percentage']; ?>%
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $grade['class']; ?>">
                                            <?php echo $grade['grade']; ?> (<?php echo $grade['label']; ?>)
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($sub['status'] === 'passed'): ?>
                                            <span class="badge badge-success"><i class="fa-solid fa-check"></i> Passed</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><i class="fa-solid fa-xmark"></i> Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:#475569; font-size:12.5px;">
                                        <?php echo format_seconds_to_time($sub['time_taken_seconds']); ?>
                                    </td>
                                    <td style="color:#64748b; font-size:12px; white-space:nowrap;">
                                        <?php echo format_academic_date($sub['submitted_at']); ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="../student/result.php?attempt_id=<?php echo (int)$sub['id']; ?>" class="btn btn-secondary btn-sm">
                                            <i class="fa-solid fa-file-invoice"></i> Audit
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
