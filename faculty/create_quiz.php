<?php
/**
 * QuizFlow - Create Quiz & Generate Unique Quiz Code
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('teacher', '../login.php');

$user = current_user();
$facultyId = $user['id'];
$pdo = get_db_connection();
$errorMessage = '';

// Generate a suggested clean code based on department or generic prefix
$suggestedCode = generate_unique_quiz_code('CS');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Invalid or expired security token. Please submit the form again.';
    } else {
        $title           = trim($_POST['title'] ?? '');
        $subject         = trim($_POST['subject'] ?? '');
        $department      = trim($_POST['department'] ?? $user['department']);
        $quizCode        = strtoupper(trim($_POST['quiz_code'] ?? ''));
        $durationMinutes = (int)($_POST['duration_minutes'] ?? 15);
        $passingScore    = (int)($_POST['passing_score'] ?? 50);
        $description     = trim($_POST['description'] ?? '');

        if (empty($title) || empty($subject) || empty($quizCode)) {
            $errorMessage = 'Quiz Title, Course Subject, and Quiz Code are mandatory.';
        } elseif (!preg_match('/^[A-Z0-9-]{3,20}$/', $quizCode)) {
            $errorMessage = 'Quiz Code must be 3-20 characters using only letters, numbers, and hyphens.';
        } elseif ($durationMinutes < 1 || $durationMinutes > 180) {
            $errorMessage = 'Assessment duration must be between 1 and 180 minutes.';
        } elseif ($passingScore < 1 || $passingScore > 100) {
            $errorMessage = 'Passing score must be between 1% and 100%.';
        } else {
            // Check uniqueness of Quiz Code
            $check = $pdo->prepare("SELECT id FROM `quizzes` WHERE `quiz_code` = ?");
            $check->execute([$quizCode]);
            if ($check->fetch()) {
                $errorMessage = "The Quiz Code '$quizCode' is already assigned to another test. Please regenerate or choose a different code.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO `quizzes` (`faculty_id`, `title`, `subject`, `department`, `quiz_code`, `description`, `duration_minutes`, `passing_score`, `total_marks`, `is_active`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1)
                ");
                $stmt->execute([$facultyId, $title, $subject, $department, $quizCode, $description, $durationMinutes, $passingScore]);
                $newQuizId = $pdo->lastInsertId();

                set_flash('success', "Quiz created successfully with Access Code '$quizCode'! Add questions before sharing the code with students.");
                header("Location: manage_questions.php?quiz_id=" . $newQuizId);
                exit;
            }
        }
    }
}

define('PAGE_TITLE', 'Create Quiz & Code');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Faculty Desk / New Assessment</span>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Generate Assessment & Access Code</h1>
                <p>Define the test parameters and generate a secure code for your students to join.</p>
            </div>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:6px; font-size:13.5px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?php echo htmlspecialchars($errorMessage); ?></div>
            </div>
        <?php endif; ?>

        <div style="max-width:780px;">
            <div class="card-panel">
                <div class="card-header">
                    <h2 class="card-title">Assessment Configuration</h2>
                    <span class="badge badge-info"><i class="fa-solid fa-shield"></i> Faculty Protected</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="create_quiz.php">
                        <?php echo csrf_field(); ?>
                        
                        <!-- Quiz Title & Subject -->
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label class="form-label" for="title">Quiz Title</label>
                                <input type="text" class="form-control" id="title" name="title" required 
                                       placeholder="e.g. Mid-Term Theory Test" 
                                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="subject">Course / Subject Code</label>
                                <input type="text" class="form-control" id="subject" name="subject" required 
                                       placeholder="e.g. CS301 - Data Structures" 
                                       value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Quiz Code Generation Box (Highlighted Academic Feature) -->
                        <div class="form-group" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:16px; margin:8px 0 20px;">
                            <label class="form-label" style="display:flex; justify-content:space-between; align-items:center;">
                                <span><i class="fa-solid fa-key" style="color:#1d4ed8;"></i> Student Access Code (Quiz Code)</span>
                                <span style="font-weight:normal; font-size:12px; color:#64748b;">Must be unique across the college</span>
                            </label>
                            
                            <div style="display:flex; gap:10px; align-items:center;">
                                <input type="text" class="form-control" id="quiz_code" name="quiz_code" required 
                                       style="font-family:'JetBrains Mono', monospace; font-size:16px; font-weight:700; letter-spacing:1px; max-width:240px; text-transform:uppercase;" 
                                       value="<?php echo htmlspecialchars($_POST['quiz_code'] ?? $suggestedCode); ?>">
                                
                                <button type="button" class="btn btn-secondary" onclick="regenerateCode()">
                                    <i class="fa-solid fa-arrows-rotate"></i> Regenerate Code
                                </button>
                                
                                <button type="button" class="btn btn-secondary" onclick="copyInputCode()">
                                    <i class="fa-regular fa-copy"></i> Copy
                                </button>
                            </div>
                            <div class="form-text" style="margin-top:8px;">
                                Students will enter this code on their portal to unlock and start this exam.
                            </div>
                        </div>

                        <!-- Department, Duration, Passing Score -->
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label class="form-label" for="department">Academic Department</label>
                                <input type="text" class="form-control" id="department" name="department" required 
                                       value="<?php echo htmlspecialchars($_POST['department'] ?? $user['department']); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="duration_minutes">Time Limit (Minutes)</label>
                                <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" min="1" max="180" required 
                                       value="<?php echo htmlspecialchars($_POST['duration_minutes'] ?? 15); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="passing_score">Passing Score (%)</label>
                                <input type="number" class="form-control" id="passing_score" name="passing_score" min="1" max="100" required 
                                       value="<?php echo htmlspecialchars($_POST['passing_score'] ?? 50); ?>">
                            </div>
                        </div>

                        <!-- Description & Instructions -->
                        <div class="form-group">
                            <label class="form-label" for="description">Assessment Instructions / Syllabus Topics</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Instructions displayed to students before starting the timer..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>

                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-arrow-right"></i> Save & Add Questions &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
function regenerateCode() {
    const prefixes = ['CS', 'ENG', 'IT', 'MATH', 'DSA', 'AI', 'WEB'];
    const p = prefixes[Math.floor(Math.random() * prefixes.length)];
    const num = Math.floor(1000 + Math.random() * 9000);
    const code = p + '-' + num;
    document.getElementById('quiz_code').value = code;
    showToast('Generated fresh code: ' + code);
}

function copyInputCode() {
    const val = document.getElementById('quiz_code').value;
    copyQuizCode(val);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
