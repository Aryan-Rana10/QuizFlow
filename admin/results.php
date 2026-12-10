<?php
/**
 * QuizFlow - Institutional Examination Audits & Master CSV Export (Admin)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('admin', '../login.php');

$pdo = get_db_connection();
$selectedQuizId = (int)($_GET['quiz_id'] ?? 0);

// Full University Audit CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sql = "
        SELECT u.roll_no_emp_id as 'Roll Number',
               u.name as 'Student Name',
               u.email as 'Student Email',
               u.department as 'Student Department',
               q.title as 'Quiz Title',
               q.quiz_code as 'Quiz Code',
               f.name as 'Faculty In-Charge',
               a.score as 'Score',
               a.total_marks as 'Total Marks',
               a.percentage as 'Percentage',
               UPPER(a.status) as 'Result Status',
               a.time_taken_seconds as 'Time Taken (Sec)',
               a.submitted_at as 'Submission Date'
        FROM `quiz_attempts` a
        JOIN `quizzes` q ON a.quiz_id = q.id
        JOIN `users` u ON a.student_id = u.id
        JOIN `users` f ON q.faculty_id = f.id
    ";
    $params = [];
    if ($selectedQuizId > 0) {
        $sql .= " WHERE q.id = ?";
        $params[] = $selectedQuizId;
    }
    $sql .= " ORDER BY a.submitted_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=university_exam_audit_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    $headers = [
        'Roll Number', 'Student Name', 'Student Email', 'Student Department',
        'Quiz Title', 'Quiz Code', 'Faculty In-Charge', 'Score',
        'Total Marks', 'Percentage', 'Result Status', 'Time Taken (Sec)', 'Submission Date'
    ];
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, array_map('sanitize_csv_cell', $row));
    }
    fclose($output);
    exit;
}

// Fetch Quizzes for filter
$allQuizzes = $pdo->query("SELECT id, title, quiz_code FROM `quizzes` ORDER BY `title` ASC")->fetchAll();

// Query all attempts across whole university
$sql = "
    SELECT a.*, q.title as quiz_title, q.quiz_code, q.subject,
           u.name as student_name, u.email as student_email, u.roll_no_emp_id, u.department as student_dept,
           f.name as faculty_name
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON a.student_id = u.id
    JOIN `users` f ON q.faculty_id = f.id
";
$params = [];
if ($selectedQuizId > 0) {
    $sql .= " WHERE q.id = ?";
    $params[] = $selectedQuizId;
}
$sql .= " ORDER BY a.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempts = $stmt->fetchAll();

define('PAGE_TITLE', 'Examination Audits');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Administration / Examination Audit Records</span>
        </div>
        <div class="topbar-right">
            <a href="results.php?quiz_id=<?php echo $selectedQuizId; ?>&export=csv" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-excel" style="color:#059669;"></i> Export University Master CSV
            </a>
            <a href="dashboard.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Campus Examination Audits</h1>
                <p>Complete historical registry of all tests taken across all academic faculties.</p>
            </div>
            
            <form method="GET" action="results.php" style="display:flex; gap:10px; align-items:center;">
                <label style="font-size:12.5px; font-weight:600; color:#475569;">Filter Quiz:</label>
                <select name="quiz_id" class="form-control" style="width:260px; font-size:12.5px; padding:6px 10px;" onchange="this.form.submit()">
                    <option value="0">All Campus Assessments</option>
                    <?php foreach ($allQuizzes as $q): ?>
                        <option value="<?php echo $q['id']; ?>" <?php echo $selectedQuizId == $q['id'] ? 'selected' : ''; ?>>
                            [<?php echo htmlspecialchars($q['quiz_code']); ?>] <?php echo htmlspecialchars($q['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="card-panel">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Submission Logs (<?php echo count($attempts); ?>)</h2>
                </div>
                <div>
                    <input type="text" id="auditFilter" class="form-control" style="width:220px; font-size:12.5px; padding:5px 10px;" 
                           placeholder="Filter student or roll no..." onkeyup="filterTable('auditFilter', 'auditTable')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-academic" id="auditTable">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Roll Number</th>
                            <th>Department</th>
                            <th>Assessment & Code</th>
                            <th>Faculty In-Charge</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Status</th>
                            <th>Submitted On</th>
                            <th style="text-align:right;">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attempts)): ?>
                            <tr>
                                <td colspan="10" style="text-align:center; padding:36px; color:#94a3b8;">
                                    No completed attempts logged for this criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attempts as $att): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($att['student_name']); ?></div>
                                        <div style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($att['student_email']); ?></div>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($att['roll_no_emp_id']); ?></code></td>
                                    <td style="font-size:12px;"><?php echo htmlspecialchars($att['student_dept']); ?></td>
                                    <td>
                                        <div style="font-weight:500;"><?php echo htmlspecialchars($att['quiz_title']); ?></div>
                                        <span class="quiz-code-pill" style="font-size:11px; padding:2px 6px;" onclick="copyQuizCode('<?php echo htmlspecialchars($att['quiz_code']); ?>')">
                                            <?php echo htmlspecialchars($att['quiz_code']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($att['faculty_name']); ?></td>
                                    <td><strong><?php echo $att['score']; ?></strong>/<?php echo $att['total_marks']; ?></td>
                                    <td style="font-weight:700;"><?php echo $att['percentage']; ?>%</td>
                                    <td>
                                        <?php if ($att['status'] === 'passed'): ?>
                                            <span class="badge badge-success"><i class="fa-solid fa-check"></i> Passed</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><i class="fa-solid fa-xmark"></i> Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:#64748b; font-size:12px; white-space:nowrap;">
                                        <?php echo format_academic_date($att['submitted_at']); ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="../student/result.php?attempt_id=<?php echo $att['id']; ?>" class="btn btn-secondary btn-sm" target="_blank">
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
