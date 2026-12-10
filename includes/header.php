<?php
/**
 * QuizFlow Layout - Header
 */
if (!defined('PAGE_TITLE')) {
    define('PAGE_TITLE', 'Portal Dashboard');
}

$user = current_user();
$base = isset($basePath) ? $basePath : '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(PAGE_TITLE); ?> | QuizFlow University Portal</title>
    
    <!-- Academic Design System -->
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/college-theme.css">
    
    <!-- Font Awesome Icons for Academic UI -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="app-container">
