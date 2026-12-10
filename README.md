# QuizFlow — University Examination & Assessment Portal
**Production-Ready PHP & MySQL Web Application**

QuizFlow is an institutional examination management system built with PHP (PDO), MySQL/MariaDB, and a clean academic UI. It supports three role-isolated portals (**Administrator**, **Faculty/Teacher**, and **Student**) with CSRF protection, bcrypt password authentication, faculty approval gating, server-enforced exam timers, and CSV audit exports.

---

## System Features Overview

### 1. Administration Portal (`/admin`)
- **Executive Dashboard:** Live metrics for enrolled students, faculty members, hosted quizzes, submissions, campus pass rate, and pending faculty approvals.
- **User Directory & Approvals:** Search and filter by role or `pending` status, approve self-registered faculty accounts, provision accounts directly, toggle active/inactive status, or remove users.
- **Master Quiz & Access Code Oversight:** View all faculty assessments, codes, and averages across departments with activation/deletion controls.
- **Campus-Wide Examination Audits:** Filter submission logs by quiz, inspect full question-by-question transcripts, and export formula-safe CSV reports.
- **Campus Notice Board:** Broadcast announcements targeted to All users, Faculty only, or Students only.

### 2. Faculty / Teacher Portal (`/faculty`)
- **Unique Quiz Code Generation:** Automatically generates course access codes (e.g., `CS-4091`, `WEB-2045`, `IT-8830`) with 1-click copy.
- **Assessment Builder & Settings Editor:** Configure quiz title, subject code, department, time limit (1–180 minutes), passing percentage, and active status.
- **MCQ Question Bank:** Add, edit, and safely delete multiple-choice questions (4 options, correct answer, point weights, explanations).
- **Submissions & Grade Sheets:** View attempt records, open individual answer audits, and export CSV grade sheets.

### 3. Student Portal (`/student`)
- **Direct Quiz Access by Code:** Enter a faculty code to inspect pre-exam instructions and start or resume a timed exam.
- **Server-Enforced Timed Examination Engine:**
  - Server-persisted exam session (`exam_sessions`) prevents timer reset on page refresh and blocks duplicate submissions.
  - Sticky header countdown timer with urgent styling in the final 2 minutes and automatic submission at `00:00`.
  - Interactive Question Palette showing Answered, Flagged for Review, and Unanswered states.
- **Score Sheet & Transcript History:** Immediate grade calculation (`A+` to `F`), question-by-question answer audit with print support (`@media print`), and full assessment history.

---

## Live Deployment Guide (cPanel / Hostinger / InfinityFree / Cloud)

### Step 1: Create the MySQL Database
1. Log in to your hosting control panel (**cPanel**, **hPanel**, **InfinityFree**, or cloud database dashboard).
2. Create a new MySQL database and database user, and grant the user full privileges on that database.
3. Note your host-provided `DB_HOST`, `DB_PORT` (usually `3306`), `DB_NAME`, `DB_USER`, and `DB_PASS`.

### Step 2: Import `database.sql`
1. Open **phpMyAdmin** from your hosting panel.
2. **Select your newly created database** in the left sidebar first.
3. Click the **Import** tab, upload `database.sql`, and click **Import** / **Go**.
   *(Note: `database.sql` omits `CREATE DATABASE` / `USE` statements so it imports cleanly on shared hosts.)*

### Step 3: Upload Files & Configure `.env`
1. Upload the project files to your web root (`public_html/`, `htdocs/`, or subfolder).
2. Copy `.env.example` to `.env` in the project root and enter your database credentials:
   ```ini
   APP_ENV=production
   APP_DEBUG=false

   DB_HOST=your_mysql_host
   DB_PORT=3306
   DB_NAME=your_database_name
   DB_USER=your_database_user
   DB_PASS=your_database_password

   SESSION_SECURE=true
   ```
   *(Set `SESSION_SECURE=false` only if your site is served over plain HTTP without SSL.)*
3. Ensure `.htaccess` is uploaded so `.env`, `database.sql`, `README.md`, `config/`, and `includes/` are blocked from direct HTTP access on Apache/LiteSpeed servers. (If deploying on Nginx, block those paths in your Nginx server block.)

### Step 4: Post-Deploy Security Checklist
1. Sign in as the seeded administrator (`admin` / `admin123`) and **immediately change or replace the seeded admin password** (and remove or update seeded test accounts before inviting real users).
2. Self-registered **Faculty** accounts enter `pending` status and must be approved under **User Directory → Pending** by an Administrator before they can sign in.

---

### Option B: Vercel (Free) + External Cloud MySQL (Aiven / TiDB Cloud)
Vercel does not include a built-in MySQL database, and its serverless containers are stateless. QuizFlow is pre-configured for Vercel via `vercel.json`, `api/router.php`, MySQL-backed `php_sessions`, and `DB_SSL`:

1. Create a free MySQL database on **Aiven**, **TiDB Cloud**, or another external MySQL provider and import `database.sql` into it.
2. Push this repository to GitHub and import it in the **Vercel Dashboard**.
3. In Vercel **Project Settings → Environment Variables**, add:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (from your cloud MySQL provider)
   - `DB_SSL=true` (and `DB_SSL_CA` if your provider requires a custom CA PEM)
   - `SESSION_DRIVER=database` (auto-enabled on Vercel even if omitted)
   - `SESSION_SECURE=true`
4. Deploy — `api/router.php` serves only allowlisted portal pages and keeps `config/`, `includes/`, and internal files unreachable.

---

## Local Development Setup (XAMPP)
1. Place the folder inside `htdocs/` (e.g., `htdocs/aidev`).
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `quizflow_db`, select it, and import `database.sql`.
4. Optionally copy `.env.example` to `.env` with `APP_ENV=local`, `DB_HOST=localhost`, `DB_NAME=quizflow_db`, `DB_USER=root`, `DB_PASS=`, `SESSION_SECURE=false` (default values in `config/db.php` also match local XAMPP).
5. Visit `http://localhost/aidev`.

---

## Project Architecture

```text
quizflow/
├── .env.example                   # Environment template (Apache .env or Vercel Env Vars)
├── .htaccess                      # Apache/LiteSpeed protection for .env, SQL, config, includes, docs
├── .vercelignore                  # Excludes docs, SQL, and local files from Vercel bundles
├── vercel.json                    # Vercel PHP 8 serverless routing & security headers
├── api/
│   └── router.php                 # Allowlisted serverless entrypoint for Vercel
├── config/
│   ├── .htaccess                  # Deny direct web access to config/
│   ├── db.php                     # .env loader, PDO MySQL connection & safe error screen
│   ├── auth.php                   # Secure sessions, DB-verified auth, role guards & CSRF helpers
│   └── helpers.php                # Flash banners, grading, formatting & CSV formula sanitizer
├── includes/
│   ├── .htaccess                  # Deny direct web access to includes/
│   ├── header.php                 # Layout header
│   ├── sidebar.php                # Role-aware navigation sidebar
│   └── footer.php                 # Layout footer & toast container
├── assets/
│   ├── css/college-theme.css      # Academic design system, responsive grids & print styles
│   └── js/app.js                  # Clipboard helper, table filter, exam timer & palette
├── admin/
│   ├── dashboard.php              # Executive metrics, pending approvals alert & audit stream
│   ├── users.php                  # User directory, faculty approvals, role & status management
│   ├── quizzes.php                # Master quiz oversight across all faculty
│   ├── results.php                # University exam audits & formula-safe CSV export
│   └── announcements.php          # Campus notice broadcaster
├── faculty/
│   ├── dashboard.php              # Faculty overview, access codes & recent submissions
│   ├── create_quiz.php            # Assessment builder & unique code generator
│   ├── edit_quiz.php              # Quiz settings & active status editor
│   ├── manage_questions.php       # Add, edit & safely delete MCQs
│   └── quiz_results.php           # Faculty submissions, answer audit links & CSV export
├── student/
│   ├── dashboard.php              # Student portal, code entry, active quizzes & metrics
│   ├── join_quiz.php              # Code verification, briefing & resume prompt
│   ├── take_quiz.php              # Server-timed exam engine with question palette
│   ├── result.php                 # Printable score transcript & question audit
│   └── history.php                # Student assessment history
├── index.php                      # Landing gateway
├── login.php                      # Institutional sign-in
├── signup.php                     # Student & faculty registration (faculty pending approval)
├── logout.php                     # Secure session termination
└── database.sql                   # Schema, server exam_sessions & initial seed data
```
