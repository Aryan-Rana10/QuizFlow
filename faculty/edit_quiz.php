<?php
/**
 * QuizFlow - Edit Quiz Settings (Faculty)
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

// Fetch Quiz
$stmt = $pdo->prepare("SELECT * FROM `quizzes` WHERE `id` = ? AND `faculty_id` = ?");
$stmt->execute([$quizId, $facultyId]);
$quiz = $stmt->fetch();

if (!$quiz) {
    set_flash('error', 'Quiz not found or unauthorized.');
    header('Location: dashboard.php');
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid or expired security token. Please submit the form again.';
    } else {
        $title           = trim($_POST['title'] ?? '');
        $subject         = trim($_POST['subject'] ?? '');
        $department      = trim($_POST['department'] ?? $quiz['department']);
        $durationMinutes = (int)($_POST['duration_minutes'] ?? 15);
        $passingScore    = (int)($_POST['passing_score'] ?? 50);
        $description     = trim($_POST['description'] ?? '');
        $isActive        = isset($_POST['is_active']) ? 1 : 0;

        if (empty($title) || empty($subject) || empty($department)) {
            $errorMessage = 'Title, Course, and Department are required.';
        } elseif ($durationMinutes < 1 || $durationMinutes > 180) {
            $errorMessage = 'Assessment duration must be between 1 and 180 minutes.';
        } elseif ($passingScore < 1 || $passingScore > 100) {
            $errorMessage = 'Passing score must be between 1% and 100%.';
        } else {
            $up = $pdo->prepare("
                UPDATE `quizzes`
                SET `title` = ?, `subject` = ?, `department` = ?, `duration_minutes` = ?, `passing_score` = ?, `description` = ?, `is_active` = ?
                WHERE `id` = ? AND `faculty_id` = ?
            ");
            $up->execute([$title, $subject, $department, $durationMinutes, $passingScore, $description, $isActive, $quizId, $facultyId]);

            set_flash('success', 'Quiz settings updated successfully.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

define('PAGE_TITLE', 'Edit Quiz Settings');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Faculty Desk / Edit Assessment</span>
        </div>
        <div class="topbar-right">
            <a href="manage_questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-list-check"></i> Manage Questions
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
                <h1>Edit Assessment Settings</h1>
                <p>Modify parameters for access code: <strong><?php echo htmlspecialchars($quiz['quiz_code']); ?></strong></p>
            </div>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:6px; font-size:13.5px; margin-bottom:20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <div style="max-width:720px;">
            <div class="card-panel">
                <div class="card-body">
                    <form method="POST" action="edit_quiz.php?quiz_id=<?php echo $quizId; ?>">
                        <?php echo csrf_field(); ?>
                        <div class="form-group">
                            <label class="form-label">Quiz Title</label>
                            <input type="text" class="form-control" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? $quiz['title']); ?>">
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label class="form-label">Course / Subject Code</label>
                                <input type="text" class="form-control" name="subject" required value="<?php echo htmlspecialchars($_POST['subject'] ?? $quiz['subject']); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Academic Department</label>
                                <input type="text" class="form-control" name="department" required value="<?php echo htmlspecialchars($_POST['department'] ?? $quiz['department']); ?>">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label class="form-label">Duration (Minutes)</label>
                                <input type="number" class="form-control" name="duration_minutes" min="1" max="180" required value="<?php echo $quiz['duration_minutes']; ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Passing Score (%)</label>
                                <input type="number" class="form-control" name="passing_score" min="1" max="100" required value="<?php echo $quiz['passing_score']; ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Instructions / Description</label>
                            <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($quiz['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group" style="margin-top:12px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" name="is_active" value="1" <?php echo $quiz['is_active'] ? 'checked' : ''; ?>>
                                <span style="font-weight:600; font-size:13px;">Enable Quiz (Allow students to join with code)</span>
                            </label>
                        </div>

                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-check"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
