<?php
/**
 * QuizFlow - Authentication & Role Guard System
 */

require_once __DIR__ . '/db.php';

/**
 * Database-backed PHP session handler for serverless/stateless hosting (e.g., Vercel)
 */
class DbSessionHandler implements SessionHandlerInterface {
    #[\ReturnTypeWillChange]
    public function open($path, $name) {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close() {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id) {
        try {
            $pdo = get_db_connection();
            $maxLife = max(60, (int)ini_get('session.gc_maxlifetime'));
            $cutoff = time() - $maxLife;
            $stmt = $pdo->prepare("SELECT `data` FROM `php_sessions` WHERE `id` = ? AND `last_accessed` >= ? LIMIT 1");
            $stmt->execute([$id, $cutoff]);
            $row = $stmt->fetch();
            return $row ? (string)$row['data'] : '';
        } catch (Throwable $e) {
            error_log('Session read error: ' . $e->getMessage());
            return '';
        }
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("
                INSERT INTO `php_sessions` (`id`, `data`, `last_accessed`)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `last_accessed` = VALUES(`last_accessed`)
            ");
            return $stmt->execute([$id, $data, time()]);
        } catch (Throwable $e) {
            error_log('Session write error: ' . $e->getMessage());
            return false;
        }
    }

    #[\ReturnTypeWillChange]
    public function destroy($id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("DELETE FROM `php_sessions` WHERE `id` = ?");
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            error_log('Session destroy error: ' . $e->getMessage());
            return false;
        }
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime) {
        try {
            $pdo = get_db_connection();
            $cutoff = time() - (int)$max_lifetime;
            $stmt = $pdo->prepare("DELETE FROM `php_sessions` WHERE `last_accessed` < ?");
            $stmt->execute([$cutoff]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('Session gc error: ' . $e->getMessage());
            return false;
        }
    }
}

/**
 * Start hardened PHP session
 */
function init_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $useDbSessions = (SESSION_DRIVER === 'database') || (SESSION_DRIVER === 'auto' && qf_is_serverless());
        if ($useDbSessions) {
            session_set_save_handler(new DbSessionHandler(), true);
        }

        $httpsDetected = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
            ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        );
        $secureCookie = qf_env_bool('SESSION_SECURE', $httpsDetected);

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $secureCookie,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            session_set_cookie_params(0, '/; samesite=Lax', '', $secureCookie, true);
        }

        session_start();
    }
}

init_secure_session();

/**
 * Return the dashboard path for a user role
 */
function dashboard_url_for_role($role, $basePath = '') {
    if ($role === 'admin') {
        return $basePath . 'admin/dashboard.php';
    }
    if ($role === 'teacher') {
        return $basePath . 'faculty/dashboard.php';
    }
    return $basePath . 'student/dashboard.php';
}

/**
 * Get currently authenticated active user record (verified against DB once per request)
 */
function current_user($refresh = false) {
    static $cachedUser = null;
    static $checked = false;

    if (!$refresh && $checked) {
        return $cachedUser;
    }

    $checked = true;
    if (empty($_SESSION['user_id'])) {
        $cachedUser = null;
        return null;
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            SELECT `id`, `name`, `email`, `username`, `role`, `department`, `roll_no_emp_id`, `status`
            FROM `users`
            WHERE `id` = ?
            LIMIT 1
        ");
        $stmt->execute([(int)$_SESSION['user_id']]);
        $dbUser = $stmt->fetch();

        if (!$dbUser || $dbUser['status'] !== 'active') {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $cachedUser = null;
            return null;
        }

        $dbUser['id'] = (int)$dbUser['id'];
        $_SESSION['user_id']             = $dbUser['id'];
        $_SESSION['user_name']           = $dbUser['name'];
        $_SESSION['user_email']          = $dbUser['email'];
        $_SESSION['user_username']       = $dbUser['username'];
        $_SESSION['user_role']           = $dbUser['role'];
        $_SESSION['user_department']     = $dbUser['department'];
        $_SESSION['user_roll_no_emp_id'] = $dbUser['roll_no_emp_id'];

        $cachedUser = $dbUser;
        return $cachedUser;
    } catch (Exception $e) {
        error_log('Session verification failed: ' . $e->getMessage());
        $cachedUser = null;
        return null;
    }
}

/**
 * Check if a user is currently authenticated and active
 */
function is_logged_in() {
    return current_user() !== null;
}

/**
 * Enforce authentication. Redirects to login if unauthenticated.
 */
function require_login($redirectTo = '../login.php') {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please sign in to access the portal.';
        header("Location: $redirectTo");
        exit;
    }
}

/**
 * Enforce specific role or array of roles.
 */
function require_role($allowedRoles, $redirectUnauthorized = '../index.php') {
    require_login();
    $user = current_user();
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $currentRole = $user['role'] ?? '';

    if (!in_array($currentRole, $allowed, true)) {
        $_SESSION['flash_error'] = 'Unauthorized access. You do not have permissions for this section.';
        header("Location: $redirectUnauthorized");
        exit;
    }
}

/**
 * Authenticate credentials strictly via password_verify
 */
function attempt_login($loginInput, $password) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE (`username` = :u OR `email` = :e) LIMIT 1");
    $stmt->execute(['u' => $loginInput, 'e' => $loginInput]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid username/email or password. Please verify and try again.'];
    }

    if ($user['status'] === 'pending') {
        return ['success' => false, 'message' => 'Your faculty account is pending administrative approval. Please try again once approved.'];
    }

    if ($user['status'] !== 'active') {
        return ['success' => false, 'message' => 'This account has been deactivated. Please contact the system administrator.'];
    }

    if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $up = $pdo->prepare("UPDATE `users` SET `password` = ? WHERE `id` = ?");
        $up->execute([$newHash, $user['id']]);
    }

    session_regenerate_id(true);

    $_SESSION['user_id']             = (int)$user['id'];
    $_SESSION['user_name']           = $user['name'];
    $_SESSION['user_email']          = $user['email'];
    $_SESSION['user_username']       = $user['username'];
    $_SESSION['user_role']           = $user['role'];
    $_SESSION['user_department']     = $user['department'];
    $_SESSION['user_roll_no_emp_id'] = $user['roll_no_emp_id'];

    // Reset CSRF token per authenticated session
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    current_user(true);

    return ['success' => true, 'user' => $user];
}

/**
 * Generate a unique, professional Quiz Code (e.g. CS-4891 or QUIZ-7204)
 */
function generate_unique_quiz_code($prefix = 'QUIZ') {
    $pdo = get_db_connection();
    $prefix = strtoupper(trim(preg_replace('/[^A-Za-z0-9]/', '', $prefix)));
    if (empty($prefix)) $prefix = 'QUIZ';
    if (strlen($prefix) > 5) $prefix = substr($prefix, 0, 4);

    $isUnique = false;
    $code = '';

    while (!$isUnique) {
        $randDigits = str_pad((string)mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $code = $prefix . '-' . $randDigits;

        $chk = $pdo->prepare("SELECT COUNT(*) FROM `quizzes` WHERE `quiz_code` = ?");
        $chk->execute([$code]);
        if ($chk->fetchColumn() == 0) {
            $isUnique = true;
        }
    }

    return $code;
}

/**
 * CSRF Protection Helpers
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(get_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf($redirectUrl) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_error'] = 'Invalid or expired security token. Please submit the form again.';
        header("Location: $redirectUrl");
        exit;
    }
}

/**
 * Sanitize output helper
 */
function h($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}
