<?php
/**
 * QuizFlow - University Examination & Assessment Gateway
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/helpers.php';

// Redirect authenticated users directly to their appropriate dashboard
if (is_logged_in()) {
    $currentUser = current_user();
    header('Location: ' . dashboard_url_for_role($currentUser['role'] ?? 'student'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuizFlow - University Assessment & Examination Portal</title>
    <link rel="stylesheet" href="assets/css/college-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .landing-hero {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border-bottom: 1px solid #e2e8f0;
            padding: 60px 24px;
            text-align: center;
        }
        .landing-nav {
            max-width: 1100px;
            margin: 0 auto 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .portal-cards-grid {
            max-width: 1040px;
            margin: -40px auto 60px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            padding: 0 20px;
        }
        .portal-entry-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 28px;
            box-shadow: 0 4px 6px -1px rgba(15,23,42,0.07);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .portal-entry-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(15,23,42,0.1);
        }
    </style>
</head>
<body>

    <header class="landing-hero">
        <div class="landing-nav">
            <div style="display:flex; align-items:center; gap:12px;">
                <div class="brand-crest" style="background:#1d4ed8;">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div style="text-align:left;">
                    <h2 style="font-size:18px; margin:0; color:#0f172a; font-weight:700;">QuizFlow</h2>
                    <p style="font-size:11px; margin:0; color:#64748b; text-transform:uppercase; letter-spacing:0.5px;">Institutional Examination Portal</p>
                </div>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="login.php" class="btn btn-secondary">Faculty & Admin Sign In</a>
                <a href="login.php" class="btn btn-primary">Student Sign In</a>
            </div>
        </div>

        <div style="max-width:760px; margin:0 auto; padding-bottom:30px;">
            <span class="badge badge-info" style="margin-bottom:14px; padding:5px 12px; font-size:12px;">
                <i class="fa-solid fa-building-columns"></i> Official University Testing Platform
            </span>
            <h1 style="font-size:32px; color:#0f172a; font-weight:800; margin-bottom:12px; line-height:1.2;">
                Centralized Assessment & Examination Management
            </h1>
            <p style="font-size:15px; color:#475569; line-height:1.6; margin-bottom:24px;">
                Secure role-based platform designed for academic departments. Faculty generate unique quiz access codes, students complete timed assessments, and administration monitors comprehensive performance analytics.
            </p>
            <div style="display:flex; justify-content:center; gap:12px;">
                <a href="login.php" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-right-to-bracket"></i> Access Examination Portal
                </a>
                <a href="signup.php" class="btn btn-secondary btn-lg">
                    <i class="fa-solid fa-user-plus"></i> Register Institutional Account
                </a>
            </div>
        </div>
    </header>

    <!-- Role Gateways -->
    <main class="portal-cards-grid">
        <!-- Student Desk -->
        <div class="portal-entry-card">
            <div>
                <div class="metric-icon-box metric-icon-blue" style="margin-bottom:16px;">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <h3 style="font-size:17px; margin-bottom:8px; color:#0f172a;">Student Portal</h3>
                <p style="font-size:13px; color:#64748b; line-height:1.5; margin-bottom:20px;">
                    Enter the access code provided by your course professor to attempt timed multiple-choice assessments, view instant verified results, and track semester performance.
                </p>
            </div>
            <a href="login.php" class="btn btn-secondary" style="width:100%;">
                Student Sign In &rarr;
            </a>
        </div>

        <!-- Faculty Desk -->
        <div class="portal-entry-card">
            <div>
                <div class="metric-icon-box metric-icon-green" style="margin-bottom:16px;">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <h3 style="font-size:17px; margin-bottom:8px; color:#0f172a;">Faculty & Teacher Desk</h3>
                <p style="font-size:13px; color:#64748b; line-height:1.5; margin-bottom:20px;">
                    Create course assessments with automatic unique 6-digit access codes (e.g., CS-4091). Configure time bounds, question banks, view student submissions, and export grade sheets.
                </p>
            </div>
            <a href="login.php" class="btn btn-secondary" style="width:100%;">
                Faculty Sign In &rarr;
            </a>
        </div>

        <!-- Admin Desk -->
        <div class="portal-entry-card">
            <div>
                <div class="metric-icon-box metric-icon-purple" style="margin-bottom:16px;">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3 style="font-size:17px; margin-bottom:8px; color:#0f172a;">Administration Desk</h3>
                <p style="font-size:13px; color:#64748b; line-height:1.5; margin-bottom:20px;">
                    Supervise university-wide examinations, faculty departments, student enrollments, quiz integrity, campus-wide announcements, and statistical audits.
                </p>
            </div>
            <a href="login.php" class="btn btn-secondary" style="width:100%;">
                Administrator Sign In &rarr;
            </a>
        </div>
    </main>

    <footer style="text-align:center; padding:24px; color:#94a3b8; font-size:12px; border-top:1px solid #e2e8f0;">
        QuizFlow Academic System &middot; Institutional Examination &amp; Assessment Portal &middot; College Examination Board
    </footer>

</body>
</html>
