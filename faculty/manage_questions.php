<?php
/**
 * QuizFlow - Manage Quiz Questions & Question Bank
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('teacher', '../login.php');

$user = current_user();
$facultyId = $user['id'];
$pdo = get_db_connection();

$quizId = (int)($_GET['quiz_id'] ?? 0);
if ($quizId <= 0) {
    set_flash('error', 'Invalid quiz specified.');
    header('Location: dashboard.php');
    exit;
}

// Fetch quiz verifying faculty ownership
$stmt = $pdo->prepare("SELECT * FROM `quizzes` WHERE `id` = ? AND `faculty_id` = ?");
$stmt->execute([$quizId, $facultyId]);
$quiz = $stmt->fetch();

if (!$quiz) {
    set_flash('error', 'Quiz not found or unauthorized.');
    header('Location: dashboard.php');
    exit;
}

$errorMessage = '';
$editQuestion = null;

if (isset($_GET['edit_q'])) {
    $editId = (int)$_GET['edit_q'];
    $eStmt = $pdo->prepare("SELECT * FROM `questions` WHERE `id` = ? AND `quiz_id` = ?");
    $eStmt->execute([$editId, $quizId]);
    $editQuestion = $eStmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf("manage_questions.php?quiz_id=$quizId");

    // Handle question deletion
    if (isset($_POST['delete_question'])) {
        $qId = (int)($_POST['question_id'] ?? 0);
        if ($qId > 0) {
            // Protect historical transcripts if students have already answered this question
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `attempt_answers` WHERE `question_id` = ?");
            $chk->execute([$qId]);
            if ((int)$chk->fetchColumn() > 0) {
                set_flash('warning', 'Cannot delete a question that already has student attempt records.');
            } else {
                $del = $pdo->prepare("DELETE FROM `questions` WHERE `id` = ? AND `quiz_id` = ?");
                $del->execute([$qId, $quizId]);

                $up = $pdo->prepare("UPDATE `quizzes` SET `total_marks` = (SELECT COALESCE(SUM(points), 0) FROM `questions` WHERE `quiz_id` = ?) WHERE `id` = ?");
                $up->execute([$quizId, $quizId]);
                set_flash('info', 'Question removed from assessment.');
            }
        }
        header("Location: manage_questions.php?quiz_id=$quizId");
        exit;
    }

    // Handle adding or updating a question
    if (isset($_POST['add_question']) || isset($_POST['update_question'])) {
        $qText       = trim($_POST['question_text'] ?? '');
        $optA        = trim($_POST['option_a'] ?? '');
        $optB        = trim($_POST['option_b'] ?? '');
        $optC        = trim($_POST['option_c'] ?? '');
        $optD        = trim($_POST['option_d'] ?? '');
        $correctOpt  = strtoupper(trim($_POST['correct_option'] ?? 'A'));
        $points      = max(1, min(100, (int)($_POST['points'] ?? 1)));
        $explanation = trim($_POST['explanation'] ?? '');

        if (empty($qText) || empty($optA) || empty($optB) || empty($optC) || empty($optD)) {
            $errorMessage = 'Please provide the question prompt and all 4 options (A, B, C, D).';
        } elseif (!in_array($correctOpt, ['A', 'B', 'C', 'D'], true)) {
            $errorMessage = 'Correct option must be A, B, C, or D.';
        } else {
            if (isset($_POST['update_question'])) {
                $editId = (int)($_POST['question_id'] ?? 0);
                $upd = $pdo->prepare("
                    UPDATE `questions`
                    SET `question_text` = ?, `option_a` = ?, `option_b` = ?, `option_c` = ?, `option_d` = ?,
                        `correct_option` = ?, `points` = ?, `explanation` = ?
                    WHERE `id` = ? AND `quiz_id` = ?
                ");
                $upd->execute([$qText, $optA, $optB, $optC, $optD, $correctOpt, $points, $explanation, $editId, $quizId]);
                $msg = 'Question updated in assessment bank.';
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO `questions` (`quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$quizId, $qText, $optA, $optB, $optC, $optD, $correctOpt, $points, $explanation]);
                $msg = 'Question added to assessment bank.';
            }

            $up = $pdo->prepare("UPDATE `quizzes` SET `total_marks` = (SELECT COALESCE(SUM(points), 0) FROM `questions` WHERE `quiz_id` = ?) WHERE `id` = ?");
            $up->execute([$quizId, $quizId]);

            set_flash('success', $msg);
            header("Location: manage_questions.php?quiz_id=$quizId");
            exit;
        }
    }
}

// Fetch all questions for this quiz
$stmt = $pdo->prepare("SELECT * FROM `questions` WHERE `quiz_id` = ? ORDER BY `id` ASC");
$stmt->execute([$quizId]);
$questions = $stmt->fetchAll();

// Reload quiz total_marks for banner accuracy
$stmt = $pdo->prepare("SELECT `total_marks` FROM `quizzes` WHERE `id` = ?");
$stmt->execute([$quizId]);
$quiz['total_marks'] = (int)$stmt->fetchColumn();

$formValues = [
    'question_text'  => $_POST['question_text'] ?? ($editQuestion['question_text'] ?? ''),
    'option_a'       => $_POST['option_a'] ?? ($editQuestion['option_a'] ?? ''),
    'option_b'       => $_POST['option_b'] ?? ($editQuestion['option_b'] ?? ''),
    'option_c'       => $_POST['option_c'] ?? ($editQuestion['option_c'] ?? ''),
    'option_d'       => $_POST['option_d'] ?? ($editQuestion['option_d'] ?? ''),
    'correct_option' => strtoupper($_POST['correct_option'] ?? ($editQuestion['correct_option'] ?? 'A')),
    'points'         => (int)($_POST['points'] ?? ($editQuestion['points'] ?? 1)),
    'explanation'    => $_POST['explanation'] ?? ($editQuestion['explanation'] ?? ''),
];

define('PAGE_TITLE', 'Questions: ' . $quiz['quiz_code']);
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Faculty Desk / Question Editor</span>
        </div>
        <div class="topbar-right">
            <a href="edit_quiz.php?quiz_id=<?php echo (int)$quiz['id']; ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-sliders"></i> Quiz Settings
            </a>
            <a href="quiz_results.php?quiz_id=<?php echo (int)$quiz['id']; ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-square-poll-vertical"></i> View Submissions
            </a>
            <a href="dashboard.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-check"></i> Done & Return
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <!-- Quiz Identity Banner -->
        <div class="card-panel" style="background:#ffffff; border-left:4px solid #1d4ed8; margin-bottom:24px;">
            <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                <div>
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px;">
                        <span class="quiz-code-pill" onclick="copyQuizCode('<?php echo htmlspecialchars($quiz['quiz_code']); ?>')" title="Copy Access Code">
                            <i class="fa-solid fa-key"></i> <?php echo htmlspecialchars($quiz['quiz_code']); ?> <i class="fa-regular fa-copy"></i>
                        </span>
                        <h1 style="font-size:18px; margin:0;"><?php echo htmlspecialchars($quiz['title']); ?></h1>
                    </div>
                    <p style="font-size:12.5px; color:#64748b; margin:0;">
                        Course: <strong><?php echo htmlspecialchars($quiz['subject']); ?></strong> &middot;
                        Duration: <strong><?php echo (int)$quiz['duration_minutes']; ?> mins</strong> &middot;
                        Pass Mark: <strong><?php echo (int)$quiz['passing_score']; ?>%</strong>
                    </p>
                </div>
                <div style="display:flex; gap:12px;">
                    <div class="campus-status-pill">
                        <strong><?php echo count($questions); ?></strong> Questions Added
                    </div>
                    <div class="campus-status-pill">
                        <strong><?php echo (int)$quiz['total_marks']; ?></strong> Total Marks
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:6px; font-size:13.5px; margin-bottom:20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <div class="grid-aside-440">

            <!-- Left: List of Existing Questions -->
            <div>
                <div class="card-panel">
                    <div class="card-header">
                        <h2 class="card-title">Question Bank (<?php echo count($questions); ?>)</h2>
                    </div>
                    <div class="card-body" style="padding:16px;">
                        <?php if (empty($questions)): ?>
                            <div style="text-align:center; padding:32px 16px; color:#94a3b8;">
                                <i class="fa-solid fa-circle-question" style="font-size:32px; margin-bottom:10px; display:block;"></i>
                                No questions added yet. Use the form on the right to add your first multiple-choice question.
                            </div>
                        <?php else: ?>
                            <?php foreach ($questions as $idx => $q): ?>
                                <div style="background:#f8fafc; border:1px solid <?php echo ($editQuestion && (int)$editQuestion['id'] === (int)$q['id']) ? '#2563eb' : '#e2e8f0'; ?>; border-radius:8px; padding:18px; margin-bottom:16px;">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">
                                        <div style="display:flex; gap:8px; align-items:center;">
                                            <span style="background:#1e293b; color:#fff; font-size:11px; font-weight:700; width:22px; height:22px; border-radius:50%; display:grid; place-items:center;">
                                                <?php echo $idx + 1; ?>
                                            </span>
                                            <span class="badge badge-info"><?php echo (int)$q['points']; ?> Point<?php echo $q['points'] > 1 ? 's' : ''; ?></span>
                                        </div>
                                        <div style="display:flex; gap:6px;">
                                            <a href="manage_questions.php?quiz_id=<?php echo $quizId; ?>&edit_q=<?php echo (int)$q['id']; ?>" class="btn btn-secondary btn-sm" title="Edit Question">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form method="POST" action="manage_questions.php?quiz_id=<?php echo $quizId; ?>" style="display:inline;" onsubmit="return confirm('Remove this question?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="delete_question" value="1">
                                                <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete Question">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div style="font-weight:600; font-size:14px; color:#0f172a; margin-bottom:12px; line-height:1.4;">
                                        <?php echo nl2br(htmlspecialchars($q['question_text'])); ?>
                                    </div>

                                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:12.5px; margin-bottom:10px;">
                                        <div style="padding:6px 10px; border-radius:4px; border:1px solid <?php echo $q['correct_option'] === 'A' ? '#a7f3d0; background:#ecfdf5;' : '#e2e8f0; background:#ffffff;'; ?>">
                                            <strong>A.</strong> <?php echo htmlspecialchars($q['option_a']); ?>
                                            <?php if ($q['correct_option'] === 'A') echo ' <i class="fa-solid fa-check" style="color:#059669;"></i>'; ?>
                                        </div>
                                        <div style="padding:6px 10px; border-radius:4px; border:1px solid <?php echo $q['correct_option'] === 'B' ? '#a7f3d0; background:#ecfdf5;' : '#e2e8f0; background:#ffffff;'; ?>">
                                            <strong>B.</strong> <?php echo htmlspecialchars($q['option_b']); ?>
                                            <?php if ($q['correct_option'] === 'B') echo ' <i class="fa-solid fa-check" style="color:#059669;"></i>'; ?>
                                        </div>
                                        <div style="padding:6px 10px; border-radius:4px; border:1px solid <?php echo $q['correct_option'] === 'C' ? '#a7f3d0; background:#ecfdf5;' : '#e2e8f0; background:#ffffff;'; ?>">
                                            <strong>C.</strong> <?php echo htmlspecialchars($q['option_c']); ?>
                                            <?php if ($q['correct_option'] === 'C') echo ' <i class="fa-solid fa-check" style="color:#059669;"></i>'; ?>
                                        </div>
                                        <div style="padding:6px 10px; border-radius:4px; border:1px solid <?php echo $q['correct_option'] === 'D' ? '#a7f3d0; background:#ecfdf5;' : '#e2e8f0; background:#ffffff;'; ?>">
                                            <strong>D.</strong> <?php echo htmlspecialchars($q['option_d']); ?>
                                            <?php if ($q['correct_option'] === 'D') echo ' <i class="fa-solid fa-check" style="color:#059669;"></i>'; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($q['explanation'])): ?>
                                        <div style="font-size:12px; color:#475569; background:#f1f5f9; padding:8px 12px; border-radius:4px;">
                                            <strong>Academic Key / Rationale:</strong> <?php echo htmlspecialchars($q['explanation']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Add or Edit MCQ Form -->
            <div>
                <div class="card-panel">
                    <div class="card-header">
                        <h2 class="card-title">
                            <?php if ($editQuestion): ?>
                                <i class="fa-solid fa-pen-to-square" style="color:#1d4ed8;"></i> Edit Question
                            <?php else: ?>
                                <i class="fa-solid fa-plus-circle" style="color:#1d4ed8;"></i> Add New Question
                            <?php endif; ?>
                        </h2>
                        <?php if ($editQuestion): ?>
                            <a href="manage_questions.php?quiz_id=<?php echo $quizId; ?>" class="btn btn-secondary btn-sm">Cancel Edit</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="manage_questions.php?quiz_id=<?php echo $quizId; ?><?php echo $editQuestion ? '&edit_q=' . (int)$editQuestion['id'] : ''; ?>">
                            <?php echo csrf_field(); ?>
                            <?php if ($editQuestion): ?>
                                <input type="hidden" name="update_question" value="1">
                                <input type="hidden" name="question_id" value="<?php echo (int)$editQuestion['id']; ?>">
                            <?php else: ?>
                                <input type="hidden" name="add_question" value="1">
                            <?php endif; ?>

                            <div class="form-group">
                                <label class="form-label" for="question_text">Question Prompt</label>
                                <textarea class="form-control" id="question_text" name="question_text" rows="3" required placeholder="Type the question statement..."><?php echo htmlspecialchars($formValues['question_text']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Option A</label>
                                <input type="text" class="form-control" name="option_a" required placeholder="Choice A" value="<?php echo htmlspecialchars($formValues['option_a']); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Option B</label>
                                <input type="text" class="form-control" name="option_b" required placeholder="Choice B" value="<?php echo htmlspecialchars($formValues['option_b']); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Option C</label>
                                <input type="text" class="form-control" name="option_c" required placeholder="Choice C" value="<?php echo htmlspecialchars($formValues['option_c']); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Option D</label>
                                <input type="text" class="form-control" name="option_d" required placeholder="Choice D" value="<?php echo htmlspecialchars($formValues['option_d']); ?>">
                            </div>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                <div class="form-group">
                                    <label class="form-label">Correct Option</label>
                                    <select class="form-control" name="correct_option" required style="font-weight:600;">
                                        <option value="A" <?php echo $formValues['correct_option'] === 'A' ? 'selected' : ''; ?>>Option A</option>
                                        <option value="B" <?php echo $formValues['correct_option'] === 'B' ? 'selected' : ''; ?>>Option B</option>
                                        <option value="C" <?php echo $formValues['correct_option'] === 'C' ? 'selected' : ''; ?>>Option C</option>
                                        <option value="D" <?php echo $formValues['correct_option'] === 'D' ? 'selected' : ''; ?>>Option D</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Points / Marks</label>
                                    <input type="number" class="form-control" name="points" value="<?php echo (int)$formValues['points']; ?>" min="1" max="100" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Explanation (Optional)</label>
                                <textarea class="form-control" name="explanation" rows="2" placeholder="Brief answer explanation shown in post-exam review..."><?php echo htmlspecialchars($formValues['explanation']); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary" style="width:100%; padding:10px; font-weight:600;">
                                <?php if ($editQuestion): ?>
                                    <i class="fa-solid fa-check"></i> Save Question Changes
                                <?php else: ?>
                                    <i class="fa-solid fa-plus"></i> Append Question
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
