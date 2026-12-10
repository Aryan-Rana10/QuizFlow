<?php
/**
 * QuizFlow - Official Student Assessment Score Sheet & Review
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_login('../login.php');

$user = current_user();
$userId = $user['id'];
$pdo = get_db_connection();

$errorRedirect = dashboard_url_for_role($user['role'], '../');
$backUrl = ($user['role'] === 'admin')
    ? '../admin/results.php'
    : (($user['role'] === 'teacher') ? '../faculty/quiz_results.php' : 'dashboard.php');
$backLabel = ($user['role'] === 'admin')
    ? 'Exam Audits'
    : (($user['role'] === 'teacher') ? 'Submissions' : 'Student Desk');

$attemptId = (int)($_GET['attempt_id'] ?? 0);
if ($attemptId <= 0) {
    set_flash('error', 'Invalid assessment transcript requested.');
    header("Location: $errorRedirect");
    exit;
}

// Fetch Attempt (Students see own attempts; Faculty see attempts on their own quizzes; Admin sees all)
$sql = "
    SELECT a.*, q.title as quiz_title, q.subject, q.quiz_code, q.passing_score,
           u.name as student_name, u.email as student_email, u.roll_no_emp_id, u.department,
           f.name as faculty_name
    FROM `quiz_attempts` a
    JOIN `quizzes` q ON a.quiz_id = q.id
    JOIN `users` u ON a.student_id = u.id
    JOIN `users` f ON q.faculty_id = f.id
    WHERE a.id = ?
";
$params = [$attemptId];
if ($user['role'] === 'student') {
    $sql .= " AND a.student_id = ?";
    $params[] = $userId;
} elseif ($user['role'] === 'teacher') {
    $sql .= " AND q.faculty_id = ?";
    $params[] = $userId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempt = $stmt->fetch();

if (!$attempt) {
    set_flash('error', 'Score report not found or unauthorized access.');
    header("Location: $errorRedirect");
    exit;
}

// Fetch Question Breakdown with Student's chosen answers
$stmt = $pdo->prepare("
    SELECT q.*, aa.selected_option, aa.is_correct
    FROM `questions` q
    LEFT JOIN `attempt_answers` aa ON q.id = aa.question_id AND aa.attempt_id = ?
    WHERE q.quiz_id = ?
    ORDER BY q.id ASC
");
$stmt->execute([$attemptId, $attempt['quiz_id']]);
$questionsBreakdown = $stmt->fetchAll();

$grade = calculate_academic_grade($attempt['percentage']);

define('PAGE_TITLE', 'Score Card: ' . $attempt['quiz_code']);
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Assessment Verification & Grade Transcript</span>
        </div>
        <div class="topbar-right">
            <button onclick="window.print()" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-print"></i> Print Transcript
            </button>
            <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-house"></i> <?php echo htmlspecialchars($backLabel); ?>
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <!-- Official Report Card Header -->
        <div class="card-panel" style="background:#ffffff; border:1px solid #e2e8f0; margin-bottom:24px;">
            <div class="card-body" style="padding:28px;">
                
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; border-bottom:1px solid #e2e8f0; padding-bottom:20px; margin-bottom:22px;">
                    <div>
                        <span class="badge badge-info" style="margin-bottom:8px;">
                            <i class="fa-solid fa-certificate"></i> Official Examination Record
                        </span>
                        <h1 style="font-size:22px; color:#0f172a; margin-bottom:4px; font-weight:700;">
                            <?php echo htmlspecialchars($attempt['quiz_title']); ?>
                        </h1>
                        <p style="font-size:13px; color:#64748b; margin:0;">
                            Course: <strong><?php echo htmlspecialchars($attempt['subject']); ?></strong> &middot; 
                            Instructor: <strong><?php echo htmlspecialchars($attempt['faculty_name']); ?></strong> &middot; 
                            Code: <strong><?php echo htmlspecialchars($attempt['quiz_code']); ?></strong>
                        </p>
                    </div>

                    <div style="text-align:right;">
                        <?php if ($attempt['status'] === 'passed'): ?>
                            <span class="badge badge-success" style="font-size:14px; padding:6px 14px;">
                                <i class="fa-solid fa-circle-check"></i> RESULT: PASSED
                            </span>
                        <?php else: ?>
                            <span class="badge badge-danger" style="font-size:14px; padding:6px 14px;">
                                <i class="fa-solid fa-circle-xmark"></i> RESULT: NEEDS IMPROVEMENT
                            </span>
                        <?php endif; ?>
                        <div style="font-size:12px; color:#64748b; margin-top:6px;">
                            Completed: <?php echo format_academic_date($attempt['submitted_at']); ?>
                        </div>
                    </div>
                </div>

                <!-- Academic Score Highlights -->
                <div class="metrics-grid" style="margin-bottom:0;">
                    <div class="metric-card" style="background:#f8fafc;">
                        <div class="metric-icon-box metric-icon-blue">
                            <i class="fa-solid fa-bullseye"></i>
                        </div>
                        <div class="metric-data">
                            <h3><?php echo $attempt['score']; ?> / <?php echo $attempt['total_marks']; ?></h3>
                            <p>Marks Scored</p>
                        </div>
                    </div>

                    <div class="metric-card" style="background:#f8fafc;">
                        <div class="metric-icon-box metric-icon-purple">
                            <i class="fa-solid fa-percent"></i>
                        </div>
                        <div class="metric-data">
                            <h3><?php echo $attempt['percentage']; ?>%</h3>
                            <p>Percentage</p>
                        </div>
                    </div>

                    <div class="metric-card" style="background:#f8fafc;">
                        <div class="metric-icon-box metric-icon-green">
                            <i class="fa-solid fa-award"></i>
                        </div>
                        <div class="metric-data">
                            <h3><?php echo $grade['grade']; ?></h3>
                            <p><?php echo $grade['label']; ?></p>
                        </div>
                    </div>

                    <div class="metric-card" style="background:#f8fafc;">
                        <div class="metric-icon-box metric-icon-slate">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                        <div class="metric-data">
                            <h3><?php echo format_seconds_to_time($attempt['time_taken_seconds']); ?></h3>
                            <p>Time Consumed</p>
                        </div>
                    </div>
                </div>

                <!-- Candidate Info Footer -->
                <div style="margin-top:20px; padding:12px 16px; background:#f1f5f9; border-radius:6px; display:flex; justify-content:space-between; align-items:center; font-size:12.5px; color:#475569;">
                    <div>Candidate: <strong><?php echo htmlspecialchars($attempt['student_name']); ?></strong> (<?php echo htmlspecialchars($attempt['student_email']); ?>)</div>
                    <div>Roll No: <code><?php echo htmlspecialchars($attempt['roll_no_emp_id']); ?></code> &middot; Dept: <?php echo htmlspecialchars($attempt['department']); ?></div>
                </div>

            </div>
        </div>

        <!-- Question Review Breakdown -->
        <div class="card-panel">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Comprehensive Question & Answer Audit</h2>
                    <p style="font-size:12px; color:#64748b; margin-top:2px;">Compare your chosen options against verified course answer keys.</p>
                </div>
                <div>
                    <span class="badge badge-success"><?php echo $attempt['correct_answers']; ?> Correct</span>
                    <span class="badge badge-danger"><?php echo $attempt['total_questions'] - $attempt['correct_answers']; ?> Incorrect</span>
                </div>
            </div>

            <div class="card-body">
                <?php foreach ($questionsBreakdown as $idx => $q): 
                    $selected = $q['selected_option'] ?? null;
                    $isCorrect = (bool)($q['is_correct'] ?? false);
                ?>
                    <div style="border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:16px; background:<?php echo $isCorrect ? '#ffffff' : '#fffbfb'; ?>;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <div style="display:flex; gap:8px; align-items:center;">
                                <span style="font-size:12px; font-weight:700; color:#1e293b;">Question <?php echo $idx + 1; ?></span>
                                <?php if ($isCorrect): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-check"></i> +<?php echo $q['points']; ?> Mark</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-xmark"></i> 0 Marks</span>
                                <?php endif; ?>
                            </div>
                            <span style="font-size:11.5px; color:#64748b;">Max: <?php echo $q['points']; ?> Pt</span>
                        </div>

                        <div style="font-weight:600; font-size:13.5px; color:#0f172a; margin-bottom:14px; line-height:1.4;">
                            <?php echo nl2br(htmlspecialchars($q['question_text'])); ?>
                        </div>

                        <!-- 4 Options Visual -->
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:12.5px; margin-bottom:12px;">
                            <?php 
                            $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                            foreach ($opts as $key => $val):
                                $bg = '#ffffff';
                                $border = '#e2e8f0';
                                $labelExtra = '';

                                if ($key === $q['correct_option']) {
                                    $bg = '#ecfdf5';
                                    $border = '#059669';
                                    $labelExtra = ' <strong style="color:#059669; font-size:11px;">(Correct Answer)</strong>';
                                }
                                if ($key === $selected && !$isCorrect) {
                                    $bg = '#fef2f2';
                                    $border = '#dc2626';
                                    $labelExtra = ' <strong style="color:#dc2626; font-size:11px;">(Your Response)</strong>';
                                }
                                if ($key === $selected && $isCorrect) {
                                    $labelExtra = ' <strong style="color:#059669; font-size:11px;">(Your Response &middot; Correct)</strong>';
                                }
                            ?>
                                <div style="padding:8px 12px; border-radius:6px; border:1px solid <?php echo $border; ?>; background:<?php echo $bg; ?>;">
                                    <strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($val); ?>
                                    <?php echo $labelExtra; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($q['explanation'])): ?>
                            <div style="font-size:12px; color:#334155; background:#f8fafc; border-left:3px solid #1d4ed8; padding:8px 12px; border-radius:4px; margin-top:8px;">
                                <strong>Instructor Rationale:</strong> <?php echo htmlspecialchars($q['explanation']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
