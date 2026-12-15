<?php
/**
 * SEAIT NSTP - Instructor App Dashboard (§4.1)
 * Displays the list of blocks handled by this instructor as tappable cards
 * (block name, schedule, room, student count, small attendance badge).
 * Tapping a block shows that block's students.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';
require_once __DIR__ . '/../../includes/reminder_service.php';

$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

ReminderService::dispatchUpcomingReminders($pdo);
ComplianceHelper::syncAutoRequirements($pdo);

$blockIds = Auth::instructorBlockIds($uid);
$blocks = [];
$totalActivitiesScoped = 0;
$overallAttScoped = 100.0;
$completedReqsScoped = 0;
$pendingSubsScoped = 0;
$upcomingCommList = [];
$todayCommActivity = null;

if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $stmt = $pdo->prepare("
        SELECT b.*, c.code AS course_code, c.name AS course_name,
               (SELECT COUNT(*) FROM users s WHERE s.block_id = b.id AND s.role = 'student') AS student_count,
               (SELECT ROUND(AVG(CASE WHEN a.status IN ('Present','Late','Excused') THEN 100 ELSE 0 END), 1)
                FROM attendance a WHERE a.block_id = b.id) AS attendance_rate
        FROM blocks b
        LEFT JOIN courses c ON b.course_id = c.id
        WHERE b.id IN ($in)
        ORDER BY b.block_name ASC
    ");
    $stmt->execute($blockIds);
    $blocks = $stmt->fetchAll();

    $inRaw = implode(',', array_map('intval', $blockIds));
    $totalActivitiesScoped = (int)$pdo->query("SELECT COUNT(*) FROM community_activities WHERE is_archived = 0 AND (block_id IS NULL OR block_id IN ($inRaw))")->fetchColumn()
        + (int)$pdo->query("SELECT COUNT(*) FROM activities WHERE block_id IN ($inRaw)")->fetchColumn();
    $overallAttScoped = (float)($pdo->query("SELECT COALESCE(ROUND(AVG(CASE WHEN status IN ('Present','Late','Excused') THEN 100 ELSE 0 END), 1), 100) FROM attendance WHERE block_id IN ($inRaw)")->fetchColumn());
    $completedReqsScoped = (int)$pdo->query("SELECT COUNT(*) FROM student_requirements sr JOIN users u ON sr.student_id = u.id WHERE sr.status = 'completed' AND u.block_id IN ($inRaw)")->fetchColumn();
    $pendingSubsScoped = (int)$pdo->query("SELECT COUNT(*) FROM activity_submissions sub JOIN activities act ON sub.activity_id = act.id WHERE sub.status = 'submitted' AND act.block_id IN ($inRaw)")->fetchColumn();

    $upcomingCommList = $pdo->query("
        SELECT ca.*, b.block_name
        FROM community_activities ca
        LEFT JOIN blocks b ON ca.block_id = b.id
        WHERE ca.is_archived = 0
          AND ca.status IN ('scheduled', 'ongoing')
          AND (ca.block_id IS NULL OR ca.block_id IN ($inRaw))
        ORDER BY ca.activity_date ASC, ca.time_start ASC
        LIMIT 4
    ")->fetchAll();

    foreach ($upcomingCommList as $uca) {
        if ($uca['activity_date'] === date('Y-m-d')) {
            $todayCommActivity = $uca;
            break;
        }
    }
}

$totalStudents = array_sum(array_map(fn($b) => (int)$b['student_count'], $blocks));

$pageTitle = 'Instructor Dashboard';
$activeTab = 'dashboard';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/app/instructor/blocks.php" class="btn btn-secondary">
        <i class="fa-solid fa-cubes"></i> My Handled Blocks
    </a>
    <a href="' . BASE_URL . '/app/instructor/register_student.php" class="btn btn-primary">
        <i class="fa-solid fa-qrcode"></i> Scan Student ID
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';

$instAvatarUrl = $user['avatar_url'] ?? '';
$instInitial = strtoupper(substr(trim($user['full_name'] ?? 'I'), 0, 1));
?>

<main class="app-content">
    <!-- Mobile-Only Welcome User + Section Boundary + 8 Shortcut Clickable Cards -->
    <div class="inst-mobile-only-section">
        <!-- 1. Welcome User Banner (Directly under Header in Mobile View) -->
        <div class="inst-mobile-welcome-card">
            <div class="inst-mobile-welcome-avatar">
                <?php if (!empty($instAvatarUrl) && file_exists(__DIR__ . '/../../' . $instAvatarUrl)): ?>
                    <img src="<?= BASE_URL ?>/<?= htmlspecialchars($instAvatarUrl) ?>" alt="Avatar">
                <?php else: ?>
                    <?= htmlspecialchars($instInitial) ?>
                <?php endif; ?>
            </div>
            <div class="inst-mobile-welcome-info">
                <span class="inst-mobile-welcome-greeting">Welcome,</span>
                <h2 class="inst-mobile-welcome-name"><?= htmlspecialchars($user['full_name'] ?? 'Instructor') ?></h2>
                <span class="inst-mobile-welcome-meta">
                    <i class="fa-solid fa-chalkboard-user"></i> NSTP Instructor &bull; <?= count($blocks) ?> Block(s)
                </span>
            </div>
        </div>

        <!-- 2. Section Boundary: Quick Shortcuts -->
        <div class="inst-mobile-section-boundary">
            <span class="inst-mobile-boundary-line"></span>
            <span class="inst-mobile-boundary-label"><i class="fa-solid fa-bolt"></i> Quick Shortcuts</span>
            <span class="inst-mobile-boundary-line"></span>
        </div>

        <!-- 3. 8 Clickable Shortcut Cards -->
        <div class="inst-mobile-shortcuts-grid">
            <a href="<?= BASE_URL ?>/app/instructor/notifications.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-amber">
                    <i class="fa-solid fa-bell"></i>
                    <?php if (!empty($unreadNotifsCount) && $unreadNotifsCount > 0): ?>
                        <span class="inst-shortcut-badge"><?= (int)$unreadNotifsCount ?></span>
                    <?php endif; ?>
                </div>
                <span class="inst-shortcut-title">Notification</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/messages.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-cyan">
                    <i class="fa-solid fa-comments"></i>
                    <?php if (!empty($unreadMessagesCount) && $unreadMessagesCount > 0): ?>
                        <span class="inst-shortcut-badge"><?= (int)$unreadMessagesCount ?></span>
                    <?php endif; ?>
                </div>
                <span class="inst-shortcut-title">Messages</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/register_student.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-emerald">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <span class="inst-shortcut-title">Register Student</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/blocks.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-purple">
                    <i class="fa-solid fa-cubes"></i>
                </div>
                <span class="inst-shortcut-title">Blocks</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/attendance.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-rose">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <span class="inst-shortcut-title">QR Attendance</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/resources.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-cyan">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <span class="inst-shortcut-title">Learning</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/community.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-emerald">
                    <i class="fa-solid fa-people-carry-box"></i>
                </div>
                <span class="inst-shortcut-title">Community</span>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/monitoring.php" class="inst-shortcut-card">
                <div class="inst-shortcut-icon tile-amber">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <span class="inst-shortcut-title">Monitoring</span>
            </a>
        </div>

        <!-- 4. Section Boundary before Summary Cards -->
        <div class="inst-mobile-section-boundary">
            <span class="inst-mobile-boundary-line"></span>
            <span class="inst-mobile-boundary-label"><i class="fa-solid fa-chart-pie"></i> Summary Overview</span>
            <span class="inst-mobile-boundary-line"></span>
        </div>
    </div>

    <!-- Quick Summary Banner & Action Shortcuts -->
    <div class="stats-grid">
        <div class="stat-card" style="cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/app/instructor/blocks.php'">
            <div class="stat-content">
                <span class="stat-title">Blocks Handled</span>
                <span class="stat-number"><?= count($blocks) ?></span>
                <span style="font-size:.76rem;color:var(--accent-cyan);font-weight:600;">View My Handled Blocks &rarr;</span>
            </div>
            <div class="stat-icon-wrap tile-cyan">
                <i class="fa-solid fa-cubes"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Students</span>
                <span class="stat-number"><?= $totalStudents ?></span>
                <span style="font-size:.76rem;color:var(--accent-emerald);font-weight:600;">Across Your Blocks</span>
            </div>
            <div class="stat-icon-wrap tile-emerald">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Activities</span>
                <span class="stat-number"><?= $totalActivitiesScoped ?></span>
                <span style="font-size:.76rem;color:var(--accent-amber);font-weight:600;"><?= $pendingSubsScoped ?> Pending Submissions</span>
            </div>
            <div class="stat-icon-wrap tile-amber">
                <i class="fa-solid fa-people-carry-box"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Attendance Rate</span>
                <span class="stat-number"><?= $overallAttScoped ?>%</span>
                <span style="font-size:.76rem;color:var(--accent-purple);font-weight:600;"><?= $completedReqsScoped ?> Reqs Completed</span>
            </div>
            <div class="stat-icon-wrap tile-purple">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>
    </div>

    <!-- Webview / Desktop View Only: Handled Blocks Overview (§4.1) -->
    <div class="inst-desktop-only-section">
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-cubes" style="color:var(--primary);margin-right:8px;"></i>My Handled Blocks</h2>
                    <span class="card-subtitle-text">Active NSTP course blocks assigned to you for instruction, attendance, and grading</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span class="badge badge-purple"><?= count($blocks) ?> Block(s)</span>
                    <a href="<?= BASE_URL ?>/app/instructor/blocks.php" class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Full Block Management
                    </a>
                </div>
            </div>

            <div style="padding:18px;">
                <?php if (empty($blocks)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="fa-solid fa-cubes"></i></div>
                        <h3>No Blocks Assigned Yet</h3>
                        <p style="color:var(--text-muted);font-size:.86rem;">Contact the NSTP Coordinator to assign your NSTP-CWTS, ROTC, or LTS blocks.</p>
                    </div>
                <?php else: ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(320px, 1fr));gap:14px;">
                        <?php foreach ($blocks as $b): ?>
                            <?php
                                $attRate = $b['attendance_rate'] !== null ? $b['attendance_rate'] . '% Att.' : 'No Sessions Yet';
                                $compBadgeClass = 'badge-cwts';
                                if ($b['component'] === 'ROTC') $compBadgeClass = 'badge-rotc';
                                elseif ($b['component'] === 'LTS') $compBadgeClass = 'badge-lts';
                            ?>
                            <div class="stat-card" style="flex-direction:column;align-items:stretch;padding:16px;gap:12px;cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/app/instructor/students.php?block_id=<?= (int)$b['id'] ?>'">
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div class="stat-icon-wrap tile-rose" style="width:40px;height:40px;min-width:40px;border-radius:10px;font-size:16px;">
                                            <i class="fa-solid fa-users-rectangle"></i>
                                        </div>
                                        <div>
                                            <div style="font-weight:700;font-size:1.02rem;color:var(--text-main);display:flex;align-items:center;gap:6px;">
                                                <?= htmlspecialchars($b['block_name']) ?>
                                                <span class="badge <?= $compBadgeClass ?>"><?= htmlspecialchars($b['component']) ?></span>
                                            </div>
                                            <div style="font-size:.78rem;color:var(--text-muted);margin-top:2px;">
                                                <?= htmlspecialchars($b['course_name'] ?: $b['course_code']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="badge badge-active" style="font-size:.72rem;"><?= htmlspecialchars($attRate) ?></span>
                                </div>

                                <div style="display:flex;align-items:center;justify-content:space-between;font-size:.78rem;color:var(--text-muted);padding-top:8px;border-top:1px solid var(--border-light);">
                                    <span><i class="fa-regular fa-clock" style="color:var(--primary);margin-right:4px;"></i><?= htmlspecialchars($b['schedule']) ?></span>
                                    <span style="font-weight:600;color:var(--text-main);"><i class="fa-solid fa-user-graduate" style="color:var(--accent-cyan);margin-right:4px;"></i><?= (int)$b['student_count'] ?> Students</span>
                                </div>

                                <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:6px;margin-top:2px;" onclick="event.stopPropagation();">
                                    <a href="<?= BASE_URL ?>/app/instructor/students.php?block_id=<?= (int)$b['id'] ?>" class="btn btn-secondary btn-xs" style="justify-content:center;font-size:.74rem;">
                                        <i class="fa-solid fa-users"></i> Students
                                    </a>
                                    <a href="<?= BASE_URL ?>/app/instructor/attendance.php?block_id=<?= (int)$b['id'] ?>" class="btn btn-secondary btn-xs" style="justify-content:center;font-size:.74rem;">
                                        <i class="fa-solid fa-calendar-check"></i> Attendance
                                    </a>
                                    <a href="<?= BASE_URL ?>/app/instructor/quizzes.php?block_id=<?= (int)$b['id'] ?>" class="btn btn-secondary btn-xs" style="justify-content:center;font-size:.74rem;">
                                        <i class="fa-solid fa-file-circle-question"></i> Quizzes
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Today's Activity QR Scanner Shortcut + Upcoming Activity Schedule View (§4.3 & §4.5) -->
    <div class="card-container" style="padding:16px 18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-calendar-day" style="color:var(--primary);margin-right:8px;"></i>Upcoming Community Activity Schedule</h2>
                <span class="card-subtitle-text">
                    <?php if ($todayCommActivity): ?>
                        Today's Active Session: <strong><?= htmlspecialchars($todayCommActivity['title']) ?></strong> (<?= htmlspecialchars($todayCommActivity['venue']) ?>)
                    <?php else: ?>
                        Scheduled community activities and field deployments for your blocks
                    <?php endif; ?>
                </span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($todayCommActivity): ?>
                    <a href="<?= BASE_URL ?>/app/instructor/attendance.php?block_id=<?= (int)($todayCommActivity['block_id'] ?: ($blocks[0]['id'] ?? 1)) ?>&activity_type=<?= urlencode($todayCommActivity['activity_type']) ?>&activity_id=<?= (int)$todayCommActivity['id'] ?>&session_date=<?= urlencode($todayCommActivity['activity_date']) ?>" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-qrcode"></i> Today's Activity Scanner
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/app/instructor/attendance.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-qrcode"></i> Open QR Scanner
                    </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/app/instructor/community.php" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-calendar-plus"></i> Manage Schedule
                </a>
            </div>
        </div>

        <?php if (!empty($upcomingCommList)): ?>
            <div style="margin-top:12px;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;">
                <?php foreach ($upcomingCommList as $uca): ?>
                    <div style="padding:10px 14px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <div style="min-width:0;">
                            <div style="font-weight:700;font-size:.88rem;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($uca['title']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted);">
                                <?= date('M d, Y', strtotime($uca['activity_date'])) ?> &bull; <?= date('h:i A', strtotime($uca['time_start'])) ?> &bull; <?= htmlspecialchars($uca['venue']) ?>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/app/instructor/attendance.php?block_id=<?= (int)($uca['block_id'] ?: ($blocks[0]['id'] ?? 1)) ?>&activity_type=<?= urlencode($uca['activity_type']) ?>&activity_id=<?= (int)$uca['id'] ?>&session_date=<?= urlencode($uca['activity_date']) ?>" class="btn btn-secondary btn-sm" title="Scan QR">
                            <i class="fa-solid fa-qrcode"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
