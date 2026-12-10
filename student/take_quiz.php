<?php
/**
 * QuizFlow - Real-Time Timed Examination Engine
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('student', '../login.php');

$user = current_user();
$studentId = $user['id'];
$pdo = get_db_connection();

$quizId = (int)($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);
if ($quizId <= 0) {
    set_flash('error', 'Invalid examination reference.');
    header('Location: dashboard.php');
    exit;
}

// Fetch Quiz
$stmt = $pdo->prepare("
    SELECT q.*, u.name as faculty_name
    FROM `quizzes` q
    JOIN `users` u ON q.faculty_id = u.id
    WHERE q.id = ? AND q.is_active = 1
");
$stmt->execute([$quizId]);
$quiz = $stmt->fetch();

if (!$quiz) {
    set_flash('error', 'Assessment not found or is currently closed by the faculty.');
    header('Location: dashboard.php');
    exit;
}

// Fetch Questions
$stmt = $pdo->prepare("SELECT * FROM `questions` WHERE `quiz_id` = ? ORDER BY `id` ASC");
$stmt->execute([$quizId]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    set_flash('error', 'This assessment currently has no questions.');
    header('Location: dashboard.php');
    exit;
}

$durationSeconds = max(60, (int)$quiz['duration_minutes'] * 60);

// Handle Form Submission (Student submits exam or timer expires)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assessment'])) {
    require_valid_csrf('dashboard.php');

    $examToken        = trim($_POST['exam_token'] ?? '');
    $submittedAnswers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];

    $pdo->beginTransaction();

    try {
        // Verify active exam session & lock row to prevent duplicate submissions
        $sessStmt = $pdo->prepare("
            SELECT `id`, `started_at`,
                   TIMESTAMPDIFF(SECOND, `started_at`, NOW()) AS elapsed_seconds,
                   TIMESTAMPDIFF(SECOND, NOW(), `expires_at`) AS remaining_seconds
            FROM `exam_sessions`
            WHERE `quiz_id` = ? AND `student_id` = ? AND `exam_token` = ?
            LIMIT 1
            FOR UPDATE
        ");
        $sessStmt->execute([$quizId, $studentId, $examToken]);
        $session = $sessStmt->fetch();

        if (!$session) {
            $pdo->rollBack();
            set_flash('warning', 'This examination session has already been submitted or expired.');
            header('Location: dashboard.php');
            exit;
        }

        // Consume session atomically
        $delSess = $pdo->prepare("DELETE FROM `exam_sessions` WHERE `id` = ?");
        $delSess->execute([$session['id']]);
        if ($delSess->rowCount() !== 1) {
            $pdo->rollBack();
            set_flash('warning', 'Assessment submission already processed.');
            header('Location: dashboard.php');
            exit;
        }

        // Allow up to 120s grace for auto-submit network latency
        if ((int)$session['remaining_seconds'] < -120) {
            $pdo->commit();
            set_flash('error', 'Your examination window expired well before submission was received.');
            header('Location: join_quiz.php?code=' . urlencode($quiz['quiz_code']));
            exit;
        }

        $timeTaken = min($durationSeconds, max(1, (int)$session['elapsed_seconds']));

        $totalQuestions = count($questions);
        $totalMarks = 0;
        $score = 0;
        $correctCount = 0;
        $validatedAnswers = [];

        foreach ($questions as $q) {
            $totalMarks += (int)$q['points'];
            $qId = (int)$q['id'];
            $rawOpt = isset($submittedAnswers[$qId]) ? strtoupper(trim((string)$submittedAnswers[$qId])) : '';
            $selectedOpt = in_array($rawOpt, ['A', 'B', 'C', 'D'], true) ? $rawOpt : null;
            $isCorrect = ($selectedOpt !== null && $selectedOpt === $q['correct_option']) ? 1 : 0;

            if ($isCorrect) {
                $score += (int)$q['points'];
                $correctCount++;
            }
            $validatedAnswers[] = [$qId, $selectedOpt, $isCorrect];
        }

        $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : 0;
        $status = ($percentage >= $quiz['passing_score']) ? 'passed' : 'failed';

        // Insert into quiz_attempts using server-recorded started_at
        $insAttempt = $pdo->prepare("
            INSERT INTO `quiz_attempts`
            (`quiz_id`, `student_id`, `total_questions`, `correct_answers`, `score`, `total_marks`, `percentage`, `status`, `time_taken_seconds`, `started_at`, `submitted_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $insAttempt->execute([
            $quizId, $studentId, $totalQuestions, $correctCount,
            $score, $totalMarks, $percentage, $status, $timeTaken, $session['started_at']
        ]);
        $attemptId = $pdo->lastInsertId();

        // Insert individual attempt answers
        $insAns = $pdo->prepare("
            INSERT INTO `attempt_answers` (`attempt_id`, `question_id`, `selected_option`, `is_correct`)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($validatedAnswers as $ansRow) {
            $insAns->execute([$attemptId, $ansRow[0], $ansRow[1], $ansRow[2]]);
        }

        $pdo->commit();

        set_flash('success', 'Your assessment has been evaluated and recorded.');
        header("Location: result.php?attempt_id=" . $attemptId);
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Exam submission failed: ' . $e->getMessage());
        set_flash('error', 'An error occurred while saving your assessment. Please try again.');
        header('Location: dashboard.php');
        exit;
    }
}

// Initialize or resume server-side exam session on GET
$sessStmt = $pdo->prepare("
    SELECT `id`, `exam_token`, TIMESTAMPDIFF(SECOND, NOW(), `expires_at`) AS remaining_seconds
    FROM `exam_sessions`
    WHERE `quiz_id` = ? AND `student_id` = ?
    LIMIT 1
");
$sessStmt->execute([$quizId, $studentId]);
$existingSession = $sessStmt->fetch();

if ($existingSession && (int)$existingSession['remaining_seconds'] > 0) {
    $examToken        = $existingSession['exam_token'];
    $remainingSeconds = (int)$existingSession['remaining_seconds'];
} else {
    if ($existingSession) {
        $delOld = $pdo->prepare("DELETE FROM `exam_sessions` WHERE `id` = ?");
        $delOld->execute([$existingSession['id']]);
    }
    $examToken = bin2hex(random_bytes(24));
    $insSess = $pdo->prepare("
        INSERT INTO `exam_sessions` (`quiz_id`, `student_id`, `exam_token`, `started_at`, `expires_at`)
        VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND))
    ");
    $insSess->execute([$quizId, $studentId, $examToken, $durationSeconds]);
    $remainingSeconds = $durationSeconds;
}

define('PAGE_TITLE', 'Examination: ' . $quiz['quiz_code']);
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Full screen exam header */
.exam-topbar {
    background: #0f172a;
    color: #ffffff;
    padding: 12px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
.app-container {
    display: block;
}
</style>

<!-- Clean Examination Bar -->
<header class="exam-topbar">
    <div style="display:flex; align-items:center; gap:16px;">
        <div class="brand-crest" style="background:#1d4ed8; width:34px; height:34px; font-size:15px;">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>
        <div>
            <div style="font-weight:700; font-size:15px; color:#ffffff;"><?php echo htmlspecialchars($quiz['title']); ?></div>
            <div style="font-size:11.5px; color:#94a3b8;">
                Course: <?php echo htmlspecialchars($quiz['subject']); ?> &middot; Code: <strong><?php echo htmlspecialchars($quiz['quiz_code']); ?></strong>
            </div>
        </div>
    </div>

    <!-- Live Timer Display -->
    <div style="display:flex; align-items:center; gap:16px;">
        <div style="text-align:right;">
            <div style="font-size:10.5px; text-transform:uppercase; color:#94a3b8; font-weight:600; letter-spacing:0.5px;">Remaining Time</div>
            <div id="examTimerDisplay" class="timer-box" style="padding:4px 12px; font-size:18px;">
                --:--
            </div>
        </div>
        <button type="button" class="btn btn-success" onclick="confirmSubmitExam()" style="padding:9px 18px; font-weight:600;">
            <i class="fa-solid fa-paper-plane"></i> Submit Assessment
        </button>
    </div>
</header>

<div style="max-width:1160px; margin:24px auto; padding:0 20px;">

    <form id="examForm" method="POST" action="take_quiz.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="quiz_id" value="<?php echo (int)$quiz['id']; ?>">
        <input type="hidden" name="exam_token" value="<?php echo htmlspecialchars($examToken); ?>">
        <input type="hidden" name="submit_assessment" value="1">

        <div class="exam-layout">

            <!-- Left / Center: Question Panel -->
            <div>
                <?php foreach ($questions as $idx => $q): ?>
                    <div class="question-block" id="question-block-<?php echo $idx; ?>" style="display:<?php echo $idx === 0 ? 'block' : 'none'; ?>;">

                        <div class="exam-question-card">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <span style="font-size:14px; font-weight:700; color:#1d4ed8;">Question <?php echo $idx + 1; ?> of <?php echo count($questions); ?></span>
                                    <span class="badge badge-info"><?php echo (int)$q['points']; ?> Point<?php echo $q['points'] > 1 ? 's' : ''; ?></span>
                                </div>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleFlagQuestion(<?php echo $idx; ?>)">
                                    <i class="fa-regular fa-bookmark" id="flag-icon-<?php echo $idx; ?>"></i> Mark for Review
                                </button>
                            </div>

                            <!-- Question Statement -->
                            <div class="question-prompt">
                                <?php echo nl2br(htmlspecialchars($q['question_text'])); ?>
                            </div>

                            <!-- 4 Options -->
                            <div class="exam-options-list">
                                <?php
                                $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                                foreach ($opts as $optKey => $optText):
                                ?>
                                    <label class="exam-option-item">
                                        <input type="radio" name="answers[<?php echo (int)$q['id']; ?>]" value="<?php echo $optKey; ?>"
                                               onchange="handleOptionSelect(<?php echo $idx; ?>, this)">
                                        <span class="option-text-label"><strong><?php echo $optKey; ?>.</strong> <?php echo htmlspecialchars($optText); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <!-- Bottom Navigation Controls -->
                            <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f1f5f9; padding-top:16px; margin-top:20px;">
                                <button type="button" class="btn btn-secondary" onclick="showQuestion(<?php echo max(0, $idx - 1); ?>)" <?php echo $idx === 0 ? 'disabled' : ''; ?>>
                                    <i class="fa-solid fa-arrow-left"></i> Previous
                                </button>

                                <button type="button" class="btn btn-secondary btn-sm" onclick="clearQuestionAnswer(<?php echo $idx; ?>, <?php echo (int)$q['id']; ?>)">
                                    <i class="fa-solid fa-eraser"></i> Clear Choice
                                </button>

                                <?php if ($idx < count($questions) - 1): ?>
                                    <button type="button" class="btn btn-primary" onclick="showQuestion(<?php echo $idx + 1; ?>)">
                                        Next <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-success" onclick="confirmSubmitExam()">
                                        <i class="fa-solid fa-check"></i> Finish & Submit
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Right: Question Palette & Candidate Card -->
            <div>
                <div class="card-panel">
                    <div class="card-header">
                        <h2 class="card-title">Question Palette</h2>
                        <span style="font-size:12px; color:#64748b;"><?php echo count($questions); ?> Items</span>
                    </div>
                    <div class="card-body">
                        <!-- Legend -->
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; font-size:11.5px; color:#64748b; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #f1f5f9;">
                            <div><span style="display:inline-block; width:10px; height:10px; background:#1d4ed8; border-radius:2px; margin-right:4px;"></span> Answered</div>
                            <div><span style="display:inline-block; width:10px; height:10px; background:#f59e0b; border-radius:2px; margin-right:4px;"></span> Flagged</div>
                            <div><span style="display:inline-block; width:10px; height:10px; background:#ffffff; border:1px solid #cbd5e1; border-radius:2px; margin-right:4px;"></span> Unanswered</div>
                        </div>

                        <!-- Palette Buttons Grid -->
                        <div class="palette-grid">
                            <?php foreach ($questions as $idx => $q): ?>
                                <button type="button" id="palette-btn-<?php echo $idx; ?>"
                                        class="palette-btn <?php echo $idx === 0 ? 'active' : ''; ?>"
                                        onclick="showQuestion(<?php echo $idx; ?>)">
                                    <?php echo $idx + 1; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div style="margin-top:22px; border-top:1px solid #f1f5f9; padding-top:16px;">
                            <div style="font-size:12px; color:#64748b; margin-bottom:10px;">
                                <strong>Candidate:</strong> <?php echo htmlspecialchars($user['name']); ?><br>
                                <strong>ID/Roll:</strong> <code><?php echo htmlspecialchars($user['roll_no_emp_id'] ?? 'N/A'); ?></code>
                            </div>
                            <button type="button" class="btn btn-success" style="width:100%; font-weight:600;" onclick="confirmSubmitExam()">
                                <i class="fa-solid fa-check"></i> Submit Assessment
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const remainingExamSeconds = <?php echo (int)$remainingSeconds; ?>;
    initExamTimer(remainingExamSeconds, 'examTimerDisplay', 'examForm');
});

function toggleFlagQuestion(qIndex) {
    const btn = document.getElementById(`palette-btn-${qIndex}`);
    const icon = document.getElementById(`flag-icon-${qIndex}`);
    if (btn) {
        btn.classList.toggle('flagged');
        if (btn.classList.contains('flagged')) {
            showToast(`Question ${qIndex + 1} marked for review.`);
            if (icon) icon.className = "fa-solid fa-bookmark";
        } else {
            if (icon) icon.className = "fa-regular fa-bookmark";
        }
    }
}

function clearQuestionAnswer(qIndex, questionId) {
    const radios = document.querySelectorAll(`input[name="answers[${questionId}]"]`);
    radios.forEach(r => r.checked = false);

    const block = document.getElementById(`question-block-${qIndex}`);
    if (block) {
        block.querySelectorAll('.exam-option-item').forEach(el => el.classList.remove('selected'));
    }

    const btn = document.getElementById(`palette-btn-${qIndex}`);
    if (btn) {
        btn.classList.remove('answered');
    }
    showToast(`Cleared response for question ${qIndex + 1}`);
}

function confirmSubmitExam() {
    const answeredCount = document.querySelectorAll('.palette-btn.answered').length;
    const totalCount = <?php echo count($questions); ?>;
    const unanswered = totalCount - answeredCount;

    let msg = `You have completed ${answeredCount} of ${totalCount} questions.`;
    if (unanswered > 0) {
        msg += `\nWarning: ${unanswered} question(s) remain unanswered!`;
    }
    msg += `\n\nAre you sure you want to finish and submit now?`;

    if (confirm(msg)) {
        document.getElementById('examForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
