<?php
/**
 * QuizFlow - Student Quiz Code Verification & Pre-Exam Briefing
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('student', '../login.php');

$user = current_user();
$studentId = $user['id'];
$pdo = get_db_connection();

$code = strtoupper(trim($_GET['code'] ?? ''));
$errorMessage = '';
$quiz = null;
$previousAttempt = null;
$activeSession = null;

if (!empty($code)) {
    // Look up quiz by unique access code
    $stmt = $pdo->prepare("
        SELECT q.*, u.name as faculty_name, u.email as faculty_email,
               (SELECT COUNT(*) FROM `questions` WHERE `quiz_id` = q.id) as question_count
        FROM `quizzes` q
        JOIN `users` u ON q.faculty_id = u.id
        WHERE q.quiz_code = ?
    ");
    $stmt->execute([$code]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        $errorMessage = "Invalid Quiz Code: No assessment found with access code '$code'. Please check with your faculty member.";
    } elseif (!$quiz['is_active']) {
        $errorMessage = "This assessment ($code) has been temporarily disabled or concluded by the faculty.";
    } elseif ($quiz['question_count'] == 0) {
        $errorMessage = "This assessment does not contain any questions yet. Please inform your instructor.";
    } else {
        // Check if student has already attempted this quiz
        $attStmt = $pdo->prepare("
            SELECT * FROM `quiz_attempts` 
            WHERE `quiz_id` = ? AND `student_id` = ? 
            ORDER BY `submitted_at` DESC LIMIT 1
        ");
        $attStmt->execute([$quiz['id'], $studentId]);
        $previousAttempt = $attStmt->fetch();

        // Check if student has an active, unexpired exam session
        $sessStmt = $pdo->prepare("
            SELECT TIMESTAMPDIFF(SECOND, NOW(), `expires_at`) AS remaining_seconds
            FROM `exam_sessions`
            WHERE `quiz_id` = ? AND `student_id` = ? AND `expires_at` > NOW()
            LIMIT 1
        ");
        $sessStmt->execute([$quiz['id'], $studentId]);
        $sessRow = $sessStmt->fetch();
        if ($sessRow && (int)$sessRow['remaining_seconds'] > 0) {
            $activeSession = $sessRow;
        }
    }
}

define('PAGE_TITLE', 'Verify Quiz Code');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Student Desk / Examination Entry</span>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div style="max-width:680px; margin:20px auto;">

            <?php if (!empty($errorMessage)): ?>
                <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:14px 18px; border-radius:8px; font-size:13.5px; margin-bottom:20px; display:flex; align-items:center; gap:12px;">
                    <i class="fa-solid fa-circle-exclamation" style="font-size:18px;"></i>
                    <div style="flex:1;"><?php echo htmlspecialchars($errorMessage); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($quiz && empty($errorMessage)): ?>
                <!-- Pre-Exam Briefing Card -->
                <div class="card-panel">
                    <div class="card-header" style="background:#ffffff; border-bottom:1px solid #e2e8f0;">
                        <div>
                            <span class="badge badge-info" style="margin-bottom:6px;"><i class="fa-solid fa-file-signature"></i> Verified Assessment</span>
                            <h2 class="card-title" style="font-size:17px;"><?php echo htmlspecialchars($quiz['title']); ?></h2>
                        </div>
                        <span class="quiz-code-pill" style="font-size:13px; padding:4px 10px;">
                            <i class="fa-solid fa-key"></i> <?php echo htmlspecialchars($quiz['quiz_code']); ?>
                        </span>
                    </div>

                    <div class="card-body">
                        <!-- Details Grid -->
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin-bottom:20px; font-size:13px;">
                            <div>
                                <span style="color:#64748b; font-size:11.5px; text-transform:uppercase; font-weight:600; display:block;">Course / Subject</span>
                                <strong style="color:#0f172a;"><?php echo htmlspecialchars($quiz['subject']); ?></strong>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:11.5px; text-transform:uppercase; font-weight:600; display:block;">Faculty In-Charge</span>
                                <strong style="color:#0f172a;"><?php echo htmlspecialchars($quiz['faculty_name']); ?></strong>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:11.5px; text-transform:uppercase; font-weight:600; display:block;">Time Allowed</span>
                                <strong style="color:#0f172a;"><i class="fa-regular fa-clock" style="color:#1d4ed8;"></i> <?php echo $quiz['duration_minutes']; ?> Minutes</strong>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:11.5px; text-transform:uppercase; font-weight:600; display:block;">Questions / Total Marks</span>
                                <strong style="color:#0f172a;"><?php echo $quiz['question_count']; ?> Questions &middot; <?php echo $quiz['total_marks']; ?> Marks</strong>
                            </div>
                        </div>

                        <?php if ($previousAttempt): ?>
                            <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:14px; margin-bottom:20px; font-size:13px;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <div>
                                        <strong style="color:#1e40af;"><i class="fa-solid fa-circle-check"></i> Previously Attempted</strong>
                                        <p style="margin:4px 0 0; color:#334155;">
                                            You completed this test on <?php echo format_academic_date($previousAttempt['submitted_at']); ?> with a score of <strong><?php echo $previousAttempt['score']; ?>/<?php echo $previousAttempt['total_marks']; ?> (<?php echo $previousAttempt['percentage']; ?>%)</strong>.
                                        </p>
                                    </div>
                                    <a href="result.php?attempt_id=<?php echo $previousAttempt['id']; ?>" class="btn btn-secondary btn-sm">
                                        View Past Score Sheet
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Academic Guidelines -->
                        <div style="margin-bottom:24px;">
                            <h4 style="font-size:13px; font-weight:700; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:10px;">
                                <i class="fa-solid fa-circle-info" style="color:#2563eb;"></i> Candidate Examination Guidelines:
                            </h4>
                            <ul style="padding-left:20px; color:#475569; font-size:13px; line-height:1.7;">
                                <li>The timer starts immediately upon clicking <strong>"Begin Examination Now"</strong>.</li>
                                <li>All questions are single-choice multiple choice questions (MCQs).</li>
                                <li>You can navigate between questions and mark questions for review at any time.</li>
                                <li>When time reaches <strong>00:00</strong>, your responses will be submitted automatically.</li>
                                <li>Do not refresh or close the browser tab during active testing.</li>
                            </ul>
                        </div>

                        <!-- Action Buttons -->
                        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f1f5f9; padding-top:16px;">
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fa-solid fa-arrow-left"></i> Cancel
                            </a>
                            <a href="take_quiz.php?quiz_id=<?php echo (int)$quiz['id']; ?>" class="btn btn-primary btn-lg" style="font-weight:600;">
                                <?php if ($activeSession): ?>
                                    <i class="fa-solid fa-play"></i> Resume Examination (<?php echo format_seconds_to_time($activeSession['remaining_seconds']); ?> left) &rarr;
                                <?php else: ?>
                                    <i class="fa-solid fa-pencil"></i> Begin Examination Now &rarr;
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Enter Code Prompt -->
                <div class="card-panel">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fa-solid fa-key" style="color:#1d4ed8;"></i> Enter Faculty Quiz Code</h2>
                    </div>
                    <div class="card-body">
                        <p style="font-size:13px; color:#475569; margin-bottom:20px;">
                            Please enter the course quiz access code issued by your professor or department head to open the exam environment.
                        </p>

                        <form method="GET" action="join_quiz.php">
                            <div class="form-group">
                                <label class="form-label" for="code">Unique Access Code</label>
                                <input type="text" class="form-control" id="code" name="code" required 
                                       placeholder="e.g. CS-4091 or WEB-2045" 
                                       style="font-family:'JetBrains Mono', monospace; font-size:16px; font-weight:700; text-transform:uppercase; letter-spacing:1px; max-width:260px;" 
                                       value="<?php echo htmlspecialchars($code); ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary" style="padding:10px 22px; font-weight:600;">
                                <i class="fa-solid fa-magnifying-glass"></i> Validate Assessment Code
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
