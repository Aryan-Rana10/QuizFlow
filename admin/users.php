<?php
/**
 * QuizFlow - Admin User Directory & Role Management
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('admin', '../login.php');

$user = current_user();
$pdo = get_db_connection();
$errorMessage = '';

$allowedDepartments = [
    'Computer Science & Engineering',
    'Information Technology',
    'Electronics & Communication',
    'Mechanical Engineering',
    'Civil Engineering',
    'Management Studies'
];

// POST Actions (CSRF Protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('users.php');

    // Approve Pending Account
    if (isset($_POST['approve_user'])) {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId > 0) {
            $stmt = $pdo->prepare("UPDATE `users` SET `status` = 'active' WHERE `id` = ? AND `status` = 'pending'");
            $stmt->execute([$targetId]);
            set_flash('success', 'Account approved and activated.');
        }
        header('Location: users.php');
        exit;
    }

    // Toggle User Status (active <-> inactive)
    if (isset($_POST['toggle_status'])) {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId > 0 && $targetId !== (int)$user['id']) {
            $stmt = $pdo->prepare("UPDATE `users` SET `status` = IF(`status` = 'active', 'inactive', 'active') WHERE `id` = ?");
            $stmt->execute([$targetId]);
            set_flash('success', 'User account status updated.');
        }
        header('Location: users.php');
        exit;
    }

    // Delete User
    if (isset($_POST['delete_user'])) {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId > 0 && $targetId !== (int)$user['id']) {
            $stmt = $pdo->prepare("DELETE FROM `users` WHERE `id` = ?");
            $stmt->execute([$targetId]);
            set_flash('info', 'User record deleted from database.');
        } else {
            set_flash('error', 'You cannot delete your own active administrator account.');
        }
        header('Location: users.php');
        exit;
    }

    // Create New User by Admin
    if (isset($_POST['create_user'])) {
        $name       = trim($_POST['name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $password   = trim($_POST['password'] ?? '');
        $role       = trim($_POST['role'] ?? 'student');
        $department = trim($_POST['department'] ?? $allowedDepartments[0]);
        $rollEmpId  = trim($_POST['roll_no_emp_id'] ?? '');

        if (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            $errorMessage = 'Invalid account role selected.';
        } elseif (!in_array($department, $allowedDepartments, true)) {
            $errorMessage = 'Invalid academic department selected.';
        } elseif (empty($name) || empty($email) || empty($username) || empty($password)) {
            $errorMessage = 'Name, Email, Username and Password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Please provide a valid institutional email address.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errorMessage = 'Username must be 3-50 characters (letters, numbers, _, ., -).';
        } elseif (strlen($password) < 6) {
            $errorMessage = 'Initial password must be at least 6 characters long.';
        } else {
            $check = $pdo->prepare("SELECT id FROM `users` WHERE `username` = ? OR `email` = ?");
            $check->execute([$username, $email]);
            if ($check->fetch()) {
                $errorMessage = 'A user with this username or email already exists.';
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare("
                        INSERT INTO `users` (`name`, `email`, `username`, `password`, `role`, `department`, `roll_no_emp_id`, `status`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
                    ");
                    $ins->execute([$name, $email, $username, $hash, $role, $department, $rollEmpId]);
                    set_flash('success', "New $role account created for $name.");
                    header('Location: users.php');
                    exit;
                } catch (Exception $e) {
                    error_log('Admin create user failed: ' . $e->getMessage());
                    $errorMessage = 'Unable to create account. Please verify inputs and try again.';
                }
            }
        }
    }
}

// Totals across all users (independent of filter)
$countsRow = $pdo->query("
    SELECT COUNT(*) as total_all,
           SUM(CASE WHEN `status` = 'pending' THEN 1 ELSE 0 END) as pending_count
    FROM `users`
")->fetch();
$totalUsersCount = (int)($countsRow['total_all'] ?? 0);
$pendingCount    = (int)($countsRow['pending_count'] ?? 0);

// Filter and query users
$roleFilter = $_GET['role'] ?? 'all';
$query = "SELECT * FROM `users`";
$params = [];
if (in_array($roleFilter, ['student', 'teacher', 'admin'], true)) {
    $query .= " WHERE `role` = ?";
    $params[] = $roleFilter;
} elseif ($roleFilter === 'pending') {
    $query .= " WHERE `status` = 'pending'";
} else {
    $roleFilter = 'all';
}
$query .= " ORDER BY FIELD(`status`, 'pending', 'active', 'inactive'), `created_at` DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$usersList = $stmt->fetchAll();

define('PAGE_TITLE', 'User Directory');
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="app-main">
    <header class="app-topbar">
        <div class="topbar-left">
            <span class="breadcrumb-label">Administration / User Directory</span>
        </div>
        <div class="topbar-right">
            <a href="dashboard.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> Admin Dashboard
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php render_flash_messages(); ?>

        <div class="page-header">
            <div class="page-title-group">
                <h1>Campus User Directory</h1>
                <p>Manage student accounts, faculty approvals, credentials, and role assignments.</p>
            </div>

            <div style="display:flex; gap:10px; align-items:center;">
                <!-- Role & Status Filter Tabs -->
                <div style="display:flex; border:1px solid #cbd5e1; border-radius:6px; overflow:hidden; flex-wrap:wrap;">
                    <a href="users.php?role=all" class="btn btn-sm <?php echo $roleFilter === 'all' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius:0;">All (<?php echo $totalUsersCount; ?>)</a>
                    <a href="users.php?role=pending" class="btn btn-sm <?php echo $roleFilter === 'pending' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius:0;">
                        Pending (<?php echo $pendingCount; ?>)
                    </a>
                    <a href="users.php?role=student" class="btn btn-sm <?php echo $roleFilter === 'student' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius:0;">Students</a>
                    <a href="users.php?role=teacher" class="btn btn-sm <?php echo $roleFilter === 'teacher' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius:0;">Faculty</a>
                    <a href="users.php?role=admin" class="btn btn-sm <?php echo $roleFilter === 'admin' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius:0;">Admins</a>
                </div>
            </div>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:6px; font-size:13.5px; margin-bottom:20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <div class="grid-aside-340">

            <!-- Users List Table -->
            <div class="card-panel">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Directory Records (<?php echo count($usersList); ?>)</h2>
                    </div>
                    <div>
                        <input type="text" id="userFilterInput" class="form-control" style="width:200px; font-size:12px; padding:5px 10px;"
                               placeholder="Search directory..." onkeyup="filterTable('userFilterInput', 'userTable')">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table-academic" id="userTable">
                        <thead>
                            <tr>
                                <th>Name & Email</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Roll / Emp ID</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usersList)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; padding:32px; color:#94a3b8;">No accounts match the selected filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usersList as $u): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($u['name']); ?></div>
                                            <div style="font-size:11.5px; color:#64748b;"><?php echo htmlspecialchars($u['email']); ?></div>
                                        </td>
                                        <td><code><?php echo htmlspecialchars($u['username']); ?></code></td>
                                        <td>
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="badge badge-info"><i class="fa-solid fa-shield"></i> Admin</span>
                                            <?php elseif ($u['role'] === 'teacher'): ?>
                                                <span class="badge badge-success"><i class="fa-solid fa-chalkboard-user"></i> Faculty</span>
                                            <?php else: ?>
                                                <span class="badge badge-slate"><i class="fa-solid fa-user-graduate"></i> Student</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($u['roll_no_emp_id'] ?? '—'); ?></td>
                                        <td style="font-size:12px;"><?php echo htmlspecialchars($u['department']); ?></td>
                                        <td>
                                            <?php if ($u['status'] === 'active'): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php elseif ($u['status'] === 'pending'): ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right; white-space:nowrap;">
                                            <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                                <?php if ($u['status'] === 'pending'): ?>
                                                    <form method="POST" action="users.php" style="display:inline;">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="approve_user" value="1">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                                        <button type="submit" class="btn btn-success btn-sm" title="Approve Faculty Account">
                                                            <i class="fa-solid fa-check"></i> Approve
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" action="users.php" style="display:inline;">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="toggle_status" value="1">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                                        <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Active/Inactive">
                                                            <i class="fa-solid fa-power-off"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" action="users.php" style="display:inline;" onsubmit="return confirm('Permanently remove this user and all associated records?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="delete_user" value="1">
                                                    <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Delete User">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="font-size:11px; color:#94a3b8; font-style:italic;">Current Session</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Provision New User Form -->
            <div class="card-panel">
                <div class="card-header">
                    <h2 class="card-title"><i class="fa-solid fa-user-plus" style="color:#1d4ed8;"></i> Provision New Account</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="users.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="create_user" value="1">

                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g. Dr. Jane Watson" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Institutional Email</label>
                            <input type="email" class="form-control" name="email" required placeholder="watson@college.edu" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">System Username</label>
                            <input type="text" class="form-control" name="username" required placeholder="e.g. dr_watson" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Initial Password</label>
                            <input type="password" class="form-control" name="password" required minlength="6" placeholder="Min 6 characters">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Account Role</label>
                            <select class="form-control" name="role" required>
                                <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Faculty / Teacher</option>
                                <option value="student" <?php echo (($_POST['role'] ?? '') === 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="admin" <?php echo (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Roll / Employee ID</label>
                            <input type="text" class="form-control" name="roll_no_emp_id" placeholder="e.g. FAC-CS-109" value="<?php echo htmlspecialchars($_POST['roll_no_emp_id'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Academic Department</label>
                            <select class="form-control" name="department" required>
                                <?php foreach ($allowedDepartments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo (($_POST['department'] ?? '') === $dept) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width:100%; font-weight:600; padding:10px;">
                            <i class="fa-solid fa-plus"></i> Create User Account
                        </button>
                    </form>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
