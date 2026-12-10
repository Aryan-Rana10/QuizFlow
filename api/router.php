<?php
/**
 * QuizFlow - Serverless Entrypoint Router for Vercel (vercel-php)
 * Strictly routes only allowlisted application pages; all config, includes,
 * SQL, and hidden files are blocked from direct HTTP access.
 */

$rootDir = dirname(__DIR__);
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$relPath = ltrim((string)$rawPath, '/');

if ($relPath === '') {
    $relPath = 'index.php';
}

// Redirect bare portal prefixes so relative asset/navigation links resolve cleanly
$trimmed = rtrim($relPath, '/');
if (in_array($trimmed, ['admin', 'faculty', 'student'], true)) {
    header('Location: /' . $trimmed . '/dashboard.php', true, 302);
    exit;
}

$allowedRoutes = [
    'index.php',
    'login.php',
    'logout.php',
    'signup.php',
    'admin/dashboard.php',
    'admin/users.php',
    'admin/quizzes.php',
    'admin/results.php',
    'admin/announcements.php',
    'faculty/dashboard.php',
    'faculty/create_quiz.php',
    'faculty/edit_quiz.php',
    'faculty/manage_questions.php',
    'faculty/quiz_results.php',
    'student/dashboard.php',
    'student/join_quiz.php',
    'student/take_quiz.php',
    'student/result.php',
    'student/history.php',
];

if (!in_array($relPath, $allowedRoutes, true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    exit;
}

$targetFile = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
if (!is_file($targetFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    exit;
}

$_SERVER['PHP_SELF'] = '/' . $relPath;
$_SERVER['SCRIPT_NAME'] = '/' . $relPath;
chdir(dirname($targetFile));
require $targetFile;
