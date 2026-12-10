<?php
/**
 * QuizFlow - Logout Handler
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

init_secure_session();
session_regenerate_id(true);
set_flash('info', 'You have been securely signed out of the institutional session.');
header('Location: login.php');
exit;
