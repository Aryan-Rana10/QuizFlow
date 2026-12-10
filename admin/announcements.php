<?php
/**
 * QuizFlow - Campus Announcement Manager (Admin)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('admin', '../login.php');

$user = current_user();
$pdo = get_db_connection();
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('announcements.php');

    // Delete Announcement
    if (isset($_POST['delete_announcement'])) {
        $delId = (int)($_POST['announcement_id'] ?? 0);
        if ($delId > 0) {
            $stmt = $pdo->prepare("DELETE FROM `announcements` WHERE `id` = ?");
            $stmt->execute([$delId]);
            set_flash('info', 'Announcement deleted.');
        }
        header('Location: announcements.php');
        exit;
    }

    // Create Announcement
    $title      = trim($_POST['title'] ?? '');
    $content    = trim($_POST['content'] ?? '');
    $targetRole = trim($_POST['target_role'] ?? 'all');

    if (!in_array($targetRole, ['all', 'teacher', 'student'], true)) {
        $errorMessage = 'Invalid target audience specified.';
    } elseif (empty($title) || empty($content)) {
        $errorMessage = 'Title and notice content are required.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO `announcements` (`author_id`, `title`, `content`, `target_role`)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user['id'], $title, $content, $targetRole]);
        set_flash('success', 'Campus announcement published successfully.');
        header('Location: announcements.php');
        exit;
    }
}

// Query announcements
$stmt = $pdo->query("
    SELECT a.*, u.name as author_name
    FROM `announcements` a
    JOIN `users` u ON a.author_id = u.id
    ORDER BY a.created_at DESC
");
$announcements = $stmt->fetchAll();

define('PAGE_TITLE', 'Campus Announcements');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Administration / Campus Notice Board</span>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Campus Notices & Announcements</h1>
                <p>Broadcast institutional guidelines, test schedules, and examination regulations.</p>
            </div>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:6px; font-size:13.5px; margin-bottom:20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <div class="grid-aside-380">

            <!-- Announcements List -->
            <div class="card-panel">
                <div class="card-header">
                    <h2 class="card-title">Published Notices (<?php echo count($announcements); ?>)</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($announcements)): ?>
                        <div style="text-align:center; padding:32px; color:#94a3b8;">
                            No announcements published yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($announcements as $a): ?>
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:14px;">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
                                    <div>
                                        <span class="badge <?php echo $a['target_role'] === 'student' ? 'badge-info' : ($a['target_role'] === 'teacher' ? 'badge-success' : 'badge-slate'); ?>" style="margin-bottom:6px;">
                                            Target: <?php echo strtoupper(htmlspecialchars($a['target_role'])); ?>
                                        </span>
                                        <h3 style="font-size:15px; font-weight:700; color:#0f172a; margin:4px 0;"><?php echo htmlspecialchars($a['title']); ?></h3>
                                    </div>
                                    <form method="POST" action="announcements.php" style="display:inline;" onsubmit="return confirm('Remove this notice?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="delete_announcement" value="1">
                                        <input type="hidden" name="announcement_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" title="Remove Notice">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                                <p style="font-size:13px; color:#334155; line-height:1.6; margin-bottom:10px;">
                                    <?php echo nl2br(htmlspecialchars($a['content'])); ?>
                                </p>
                                <div style="font-size:11.5px; color:#94a3b8;">
                                    Posted by <?php echo htmlspecialchars($a['author_name']); ?> &middot; <?php echo format_academic_date($a['created_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Publish Form -->
            <div class="card-panel">
                <div class="card-header">
                    <h2 class="card-title"><i class="fa-solid fa-bullhorn" style="color:#1d4ed8;"></i> Publish New Notice</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="announcements.php">
                        <?php echo csrf_field(); ?>

                        <div class="form-group">
                            <label class="form-label">Notice Headline</label>
                            <input type="text" class="form-control" name="title" required placeholder="e.g. Mid-Term Exam Window Opening" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Target Audience</label>
                            <select class="form-control" name="target_role" required>
                                <option value="all" <?php echo (($_POST['target_role'] ?? '') === 'all') ? 'selected' : ''; ?>>Entire Campus (All Users)</option>
                                <option value="student" <?php echo (($_POST['target_role'] ?? '') === 'student') ? 'selected' : ''; ?>>Students Only</option>
                                <option value="teacher" <?php echo (($_POST['target_role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Faculty Members Only</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Notice Content / Instructions</label>
                            <textarea class="form-control" name="content" rows="5" required placeholder="Write the announcement details here..."><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width:100%; font-weight:600; padding:10px;">
                            <i class="fa-solid fa-paper-plane"></i> Publish Campus Notice
                        </button>
                    </form>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
