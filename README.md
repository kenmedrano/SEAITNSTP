# SEAIT NSTP (ACT System) — Academic & Community Training System

A complete, ready-to-run **PHP 8 + MySQL (XAMPP)** full-stack system for **South East Asian Institute of Technology, Inc. (SEAIT), Tupi, South Cotabato**, implementing all **Five Proposed Features** across the **Admin Desktop Website** (`/admin/`) and the **Instructor & Student Mobile PWA** (`/app/instructor/` and `/app/student/`):

1. **Learning Management** (`resource_categories`, `learning_resources`)
2. **NSTP Activity Record Management** (`community_activities`, `activity_documents`)
3. **Communication and Engagement** (Pinned announcements, automated 24h/1h community activity reminders, optional threaded comments)
4. **QR Attendance Tracking** (Instructor selects Activity Type & Scheduled Activity and scans the Student's 2×2 QR ID for Check-In/Check-Out with duplicate rejection, automatic Present/Late calculation, 5-second live monitor, and UTF-8 BOM CSV export)
5. **Student Monitoring and Compliance Tracking** (`requirements`, `student_requirements`, `service_hours`, `system_settings`, 3-state compliance badge: `Complete`, `In Progress`, `Incomplete`, At-Risk alerts, and 1-click reminder)

---

## 1. Quick Setup & Database Migration (XAMPP on Windows)

1. **Start XAMPP Services**:
   - Open the **XAMPP Control Panel** and start **Apache** and **MySQL** (`127.0.0.1:3306`, user `root`, empty password).
2. **Project Folders**:
   - Primary workspace: `c:\xampp\htdocs\seait_nstp_act_app`
   - Mirror workspace: `C:\xampp\htdocs\seait_nstp`
3. **Fresh Install or Upgrade**:
   - **Automatic**: Visit `http://localhost/seait_nstp_act_app/login.php` (or `http://localhost/seait_nstp/login.php`). `config/db.php` automatically runs `database/install.sql` on a fresh database or `database/migration_v2.sql` if upgrading an existing v1 database.
   - **Manual CLI Migration (for already-installed database)**:
     ```powershell
     Get-Content "c:\xampp\htdocs\seait_nstp_act_app\database\migration_v2.sql" -Raw | & "C:\xampp\mysql\bin\mysql.exe" -u root seait_nstp
     ```
4. **Optional Windows Task Scheduler for Automatic Reminders**:
   - Schedule `C:\xampp\php\php.exe c:\xampp\htdocs\seait_nstp_act_app\cron\send_reminders.php` to run every 15 minutes (reminders also run lazily whenever any user loads their dashboard or announcement board).

---

## 2. One-Line Description of Each New / Upgraded Page

### Admin Website (`/admin/`)
- `admin/resources.php` — Centralized learning resource table across all blocks with search/filters, permission-checked download, delete, and category CRUD (`add`, `rename`, `delete if unused`).
- `admin/community.php` — Searchable repository of all scheduled community activities and archived documents with SEAIT letterhead summary printing, CSV export, and archive/delete controls.
- `admin/attendance.php` — Campus-wide view-only QR attendance monitor with 5-second live counters, multi-criteria filters, print layout, and Excel-compatible UTF-8 BOM CSV export.
- `admin/monitoring.php` — Campus-wide student compliance & service hours dashboard with `Complete` / `In Progress` / `Incomplete` badges, At-Risk trainee alerts, 1-click reminders, CSV export, and editable system thresholds (`required_service_hours` = 54, `absence_alert_threshold` = 3).
- `admin/notifications.php` — Upgraded announcement board with `All / Announcement / Schedule / Reminder` filter tabs, pinned posts, and optional student discussion threads.

### Instructor Mobile App (`/app/instructor/`)
- `app/instructor/resources.php` — Upload (PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, JPG, PNG, MP4 <= 10 MB with MIME verification), edit, publish/unpublish, and delete learning materials for handled blocks.
- `app/instructor/community.php` — Create, schedule, edit, complete, and cancel community activities (`outreach_program`, `literacy_activity`, `drill`, `seminar`, `community_engagement`), upload multi-file documents/photos, and print the SEAIT letterhead summary.
- `app/instructor/attendance.php` — Select Block, Activity Type, Scheduled Activity, and Mode (`Check-In` / `Check-Out`), then scan the Student's 2×2 QR ID with confirmation modal, audio/vibration feedback, 5-second live monitor, and audit-logged manual correction.
- `app/instructor/monitoring.php` — Block compliance overview, per-student service hours & requirement progress bars, At-Risk alert list with 1-click reminder, requirement manager, and individual student compliance profile modal.
- `app/instructor/notifications.php` — Block announcement board with pinning, comment toggle, and threaded replies.

### Student Mobile App (`/app/student/`)
- `app/student/resources.php` — Unified Learning Hub linking Resources, Assignments, and Timed Quizzes; lists published block resources grouped by category with download counter.
- `app/student/community.php` — Displays upcoming and past community activities for the student's block, personal Time-In/Time-Out attendance, credited service hours, and released documents.
- `app/student/progress.php` — Personal NSTP compliance tracker featuring a service-hours SVG progress ring (`completed / 54 hrs`), `Complete / In Progress / Incomplete` badge, requirements checklist, and service hours log.
- `app/student/qr_code.php` — Official 2×2 SEAIT Student QR ID pass (`YYYY-NNNNN`) with Show/Hide Info toggle presented to the instructor during attendance scanning.
- `app/student/report.php` — Printable A4 single-sheet Student Activity Report retaining the 40/35/25 overall standing formula alongside the 3-state compliance badge.

### Shared Helpers, APIs & Cron
- `includes/compliance_helper.php` — Centralizes auto-syncing of linked requirements, calculation of service hours and 3-state compliance status, and formula-injection-safe UTF-8 BOM CSV exports.
- `includes/reminder_service.php` & `cron/send_reminders.php` — Generates automatic 24-hour and 1-hour community activity reminders with a duplicate guard.
- `api/resources.php`, `api/community.php`, `api/attendance.php`, `api/monitoring.php`, `api/notifications.php` — Role- and block-scoped JSON & file streaming endpoints protected by PDO prepared statements, CSRF tokens, and `Database::logAudit()`.
