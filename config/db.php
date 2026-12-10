<?php
/**
 * QuizFlow - University Examination & Assessment Portal
 * Database Connection & Environment Configuration
 */

/**
 * Lightweight .env loader (zero external dependencies for shared & cloud hosting)
 */
(function () {
    $envPath = dirname(__DIR__) . '/.env';
    if (!is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#') {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));

        if ($val !== '' && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
})();

function qf_env($key, $default = null) {
    $val = getenv($key);
    if ($val !== false) {
        return $val;
    }
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key])) {
        return $_SERVER[$key];
    }
    return $default;
}

function qf_env_bool($key, $default = false) {
    $val = qf_env($key, null);
    if ($val === null || $val === '') {
        return $default;
    }
    return in_array(strtolower((string)$val), ['1', 'true', 'yes', 'on'], true);
}

if (!defined('APP_ENV'))   define('APP_ENV', (string)qf_env('APP_ENV', 'production'));
if (!defined('APP_DEBUG')) define('APP_DEBUG', qf_env_bool('APP_DEBUG', false));

if (!defined('DB_HOST')) define('DB_HOST', (string)qf_env('DB_HOST', 'localhost'));
if (!defined('DB_USER')) define('DB_USER', (string)qf_env('DB_USER', 'root'));
if (!defined('DB_PASS')) define('DB_PASS', (string)qf_env('DB_PASS', ''));
if (!defined('DB_NAME')) define('DB_NAME', (string)qf_env('DB_NAME', 'quizflow_db'));
if (!defined('DB_PORT')) define('DB_PORT', (int)qf_env('DB_PORT', 3306));
if (!defined('DB_SSL'))  define('DB_SSL', qf_env_bool('DB_SSL', false));
if (!defined('DB_SSL_CA')) define('DB_SSL_CA', (string)qf_env('DB_SSL_CA', ''));
if (!defined('SESSION_DRIVER')) define('SESSION_DRIVER', strtolower((string)qf_env('SESSION_DRIVER', 'auto')));

function qf_is_serverless() {
    return (string)qf_env('VERCEL', '') !== '' || (string)qf_env('NOW_REGION', '') !== '';
}

ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

function get_db_connection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (DB_SSL || DB_SSL_CA !== '') {
            if (DB_SSL_CA !== '') {
                $caPath = DB_SSL_CA;
                if (strpos($caPath, 'BEGIN CERTIFICATE') !== false) {
                    $tmpCa = sys_get_temp_dir() . '/quizflow_db_ca.pem';
                    if (!is_readable($tmpCa) || file_get_contents($tmpCa) !== $caPath) {
                        @file_put_contents($tmpCa, $caPath);
                    }
                    $caPath = $tmpCa;
                }
                if (is_readable($caPath) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                }
            } elseif (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('QuizFlow DB connection failed: ' . $e->getMessage());

            if (APP_ENV === 'local' && (string)$e->getCode() === '1049') {
                try {
                    $rawDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                    $tempPdo = new PDO($rawDsn, DB_USER, DB_PASS, $options);
                    $safeDb = str_replace('`', '', DB_NAME);
                    $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . $safeDb . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                    return $pdo;
                } catch (Exception $fallbackError) {
                    error_log('QuizFlow DB auto-create failed: ' . $fallbackError->getMessage());
                }
            }

            render_db_error_page(APP_DEBUG ? $e->getMessage() : '');
            exit;
        }
    }

    return $pdo;
}

function render_db_error_page($errorMsg = '') {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Unavailable - QuizFlow Portal</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 40px 20px; }
            .diag-card { max-width: 600px; margin: 40px auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 4px 14px rgba(15,23,42,0.06); padding: 32px; }
            .badge-notice { display: inline-block; background: #eff6ff; color: #1d4ed8; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px; margin-bottom: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
            h2 { margin: 0 0 12px; font-size: 20px; color: #0f172a; font-weight: 700; }
            p { font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 16px; }
            .steps { background: #f1f5f9; border-radius: 8px; padding: 16px 20px; margin: 18px 0; font-size: 13.5px; }
            .steps ol { margin: 8px 0 0; padding-left: 20px; }
            .steps li { margin-bottom: 8px; color: #334155; }
            .code-box { background: #0f172a; color: #38bdf8; padding: 12px 16px; border-radius: 6px; font-family: monospace; font-size: 12.5px; overflow-x: auto; margin-top: 10px; }
            .btn-retry { display: inline-block; background: #1d4ed8; color: #ffffff; padding: 10px 18px; border-radius: 6px; font-size: 13.5px; font-weight: 500; text-decoration: none; margin-top: 14px; }
            .btn-retry:hover { background: #1e40af; }
        </style>
    </head>
    <body>
        <div class="diag-card">
            <span class="badge-notice">Service Notice</span>
            <h2>Database Connection Unavailable</h2>
            <p>QuizFlow could not establish a connection to the configured MySQL database.</p>

            <div class="steps">
                <strong>Deployment Checklist:</strong>
                <ol>
                    <li>Verify your <code>.env</code> file (or server environment variables) contains the correct <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, and <code>DB_PASS</code>.</li>
                    <li>Confirm the MySQL service is running and that <code>database.sql</code> has been imported into the target database.</li>
                </ol>
            </div>

            <?php if (!empty($errorMsg)): ?>
                <p style="font-size:12px; color:#64748b; margin-bottom:4px;">Technical detail (APP_DEBUG=true):</p>
                <div class="code-box"><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <a href="javascript:location.reload()" class="btn-retry">Retry Connection &rarr;</a>
        </div>
    </body>
    </html>
    <?php
}
