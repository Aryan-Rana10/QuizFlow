<?php
/**
 * QuizFlow - General Academic & UI Helpers
 */

/**
 * Flash messaging system
 */
function set_flash($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

function get_flash($type) {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

function render_flash_messages() {
    $types = [
        'success' => ['bg' => '#ecfdf5', 'border' => '#a7f3d0', 'color' => '#065f46', 'icon' => 'fa-check-circle'],
        'error'   => ['bg' => '#fef2f2', 'border' => '#fecaca', 'color' => '#991b1b', 'icon' => 'fa-exclamation-circle'],
        'info'    => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'color' => '#1e40af', 'icon' => 'fa-info-circle'],
        'warning' => ['bg' => '#fffbeb', 'border' => '#fde68a', 'color' => '#92400e', 'icon' => 'fa-triangle-exclamation']
    ];

    foreach ($types as $type => $style) {
        $msg = get_flash($type);
        if ($msg) {
            echo '<div class="alert-banner" style="background:' . $style['bg'] . '; border:1px solid ' . $style['border'] . '; border-left:4px solid ' . $style['color'] . '; color:' . $style['color'] . '; padding:12px 16px; border-radius:6px; margin-bottom:20px; font-size:13.5px; display:flex; align-items:center; gap:10px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">';
            echo '<i class="fa-solid ' . $style['icon'] . '" style="font-size:16px;"></i>';
            echo '<div style="flex:1;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</div>';
            echo '<button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:' . $style['color'] . '; cursor:pointer; font-size:14px;">&times;</button>';
            echo '</div>';
        }
    }
}

/**
 * Calculate Academic Grade
 */
function calculate_academic_grade($percentage) {
    if ($percentage >= 90) return ['grade' => 'A+', 'label' => 'Distinction', 'class' => 'badge-success'];
    if ($percentage >= 80) return ['grade' => 'A',  'label' => 'Excellent',   'class' => 'badge-success'];
    if ($percentage >= 70) return ['grade' => 'B+', 'label' => 'Very Good',   'class' => 'badge-info'];
    if ($percentage >= 60) return ['grade' => 'B',  'label' => 'Good',        'class' => 'badge-info'];
    if ($percentage >= 50) return ['grade' => 'C',  'label' => 'Satisfactory','class' => 'badge-warning'];
    return ['grade' => 'F',  'label' => 'Needs Improvement', 'class' => 'badge-danger'];
}

/**
 * Human readable duration
 */
function format_seconds_to_time($seconds) {
    $seconds = max(0, (int)$seconds);
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    if ($m > 0) {
        return sprintf("%d min %02d sec", $m, $s);
    }
    return sprintf("%d sec", $s);
}

/**
 * Return formatted date
 */
function format_academic_date($dateTimeStr) {
    if (!$dateTimeStr) return 'N/A';
    return date('M d, Y · h:i A', strtotime($dateTimeStr));
}

/**
 * Neutralize spreadsheet formula injection when exporting CSV
 */
function sanitize_csv_cell($value) {
    $str = (string)($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}
