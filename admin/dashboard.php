<?php
/**
 * SEAIT NSTP - Admin Dashboard (§3.1)
 * Displays 3 live stat cards (Total Instructors, Total Blocks, Total Students),
 * Students per Block chart, Recent Notifications, and Audit Logs.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';
require_once __DIR__ . '/../includes/reminder_service.php';

$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

ReminderService::dispatchUpcomingReminders($pdo);
ComplianceHelper::syncAutoRequirements($pdo);

$totalInstructors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn();
$totalBlocks = (int)$pdo->query("SELECT COUNT(*) FROM blocks")->fetchColumn();
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalCommActivities = (int)$pdo->query("SELECT COUNT(*) FROM community_activities WHERE is_archived = 0")->fetchColumn();
$totalGradedActivities = (int)$pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();
$totalActivitiesAll = $totalCommActivities + $totalGradedActivities;
$overallAttPct = (float)($pdo->query("SELECT COALESCE(ROUND(AVG(CASE WHEN status IN ('Present','Late','Excused') THEN 100 ELSE 0 END), 1), 100) FROM attendance")->fetchColumn());
$completedReqs = (int)$pdo->query("SELECT COUNT(*) FROM student_requirements WHERE status = 'completed'")->fetchColumn();
$pendingSubmissions = (int)$pdo->query("SELECT COUNT(*) FROM activity_submissions WHERE status = 'submitted'")->fetchColumn();

// Students per block for chart
$blocksData = $pdo->query("
    SELECT b.id, b.block_name, b.component, b.schedule, b.room,
           c.code AS course_code,
           u.full_name AS instructor_name,
           (SELECT COUNT(*) FROM users s WHERE s.block_id = b.id AND s.role = 'student') AS student_count
    FROM blocks b
    LEFT JOIN courses c ON b.course_id = c.id
    LEFT JOIN users u ON b.instructor_id = u.id
    ORDER BY b.block_name ASC
")->fetchAll();

// Recent notifications
$recentNotifs = $pdo->query("
    SELECT n.*, b.block_name
    FROM notifications n
    LEFT JOIN blocks b ON n.target_block_id = b.id
    ORDER BY n.created_at DESC
    LIMIT 5
")->fetchAll();

// Recent audit logs
$auditLogs = $pdo->query("
    SELECT a.*, u.full_name, u.username
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeTab = 'dashboard';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/admin/instructors.php" class="btn btn-secondary"><i class="fa-solid fa-chalkboard-user"></i> Instructors</a>
    <a href="' . BASE_URL . '/admin/blocks.php" class="btn btn-primary"><i class="fa-solid fa-cubes"></i> Manage Blocks</a>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <!-- 3 Live Stat Cards (§3.1: Cyan, Emerald, Purple) -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Instructors</span>
                <span class="stat-number"><?= number_format($totalInstructors) ?></span>
                <span style="font-size:.76rem;color:var(--accent-cyan);font-weight:600;">Active NSTP Faculty</span>
            </div>
            <div class="stat-icon-wrap tile-cyan">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Blocks</span>
                <span class="stat-number"><?= number_format($totalBlocks) ?></span>
                <span style="font-size:.76rem;color:var(--accent-emerald);font-weight:600;">CWTS &bull; LTS &bull; ROTC Sections</span>
            </div>
            <div class="stat-icon-wrap tile-emerald">
                <i class="fa-solid fa-cubes"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Students</span>
                <span class="stat-number"><?= number_format($totalStudents) ?></span>
                <span style="font-size:.76rem;color:var(--accent-purple);font-weight:600;">Registered NSTP Trainees</span>
            </div>
            <div class="stat-icon-wrap tile-purple">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Total Activities</span>
                <span class="stat-number"><?= number_format($totalActivitiesAll) ?></span>
                <span style="font-size:.76rem;color:var(--accent-amber);font-weight:600;"><?= $totalCommActivities ?> Community &bull; <?= $totalGradedActivities ?> Graded</span>
            </div>
            <div class="stat-icon-wrap tile-amber">
                <i class="fa-solid fa-people-carry-box"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Overall Attendance</span>
                <span class="stat-number"><?= $overallAttPct ?>%</span>
                <span style="font-size:.76rem;color:var(--accent-emerald);font-weight:600;">Campus-Wide Standing</span>
            </div>
            <div class="stat-icon-wrap tile-emerald">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Completed Reqs</span>
                <span class="stat-number"><?= number_format($completedReqs) ?></span>
                <span style="font-size:.76rem;color:var(--accent-cyan);font-weight:600;"><?= $pendingSubmissions ?> Pending Grading</span>
            </div>
            <div class="stat-icon-wrap tile-cyan">
                <i class="fa-solid fa-list-check"></i>
            </div>
        </div>
    </div>

    <!-- Chart + Recent Notifications Grid -->
    <div class="responsive-split-grid">
        <!-- Students Per Block Bar Chart -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-chart-column" style="color:var(--primary);margin-right:8px;"></i>Students per Block</h2>
                    <span class="card-subtitle-text">Live enrollment distribution across NSTP blocks</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/blocks.php" class="btn btn-secondary btn-sm">View All Blocks</a>
            </div>
            <div style="padding:22px;height:300px;position:relative;">
                <canvas id="studentsPerBlockChart"></canvas>
            </div>
        </div>

        <!-- Recent Notifications -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-bell" style="color:var(--accent-amber);margin-right:8px;"></i>Recent Notifications</h2>
                    <span class="card-subtitle-text">Latest portal announcements and schedules</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-secondary btn-sm">Manage All</a>
            </div>
            <div style="padding:18px 22px;display:flex;flex-direction:column;gap:12px;">
                <?php if (empty($recentNotifs)): ?>
                    <div class="empty-state">
                        <p style="color:var(--text-muted);font-size:.86rem;">No notifications posted yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentNotifs as $n): ?>
                        <div class="filterable-card" style="padding:12px 16px;border-radius:14px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;gap:4px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="font-weight:700;font-size:.9rem;color:var(--text-main);"><?= htmlspecialchars($n['title']) ?></span>
                                <span class="badge badge-cyan"><?= htmlspecialchars(strtoupper($n['type'])) ?></span>
                            </div>
                            <p style="font-size:.82rem;color:var(--text-muted);line-height:1.45;"><?= htmlspecialchars($n['message']) ?></p>
                            <div style="display:flex;justify-content:space-between;font-size:.73rem;color:var(--text-subtle);margin-top:4px;">
                                <span>By <?= htmlspecialchars($n['sender_name']) ?> &bull; Target: <?= htmlspecialchars($n['block_name'] ?: ucfirst($n['target_role'])) ?></span>
                                <span><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Administrative Audit Logs -->
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-shield-halved" style="color:var(--accent-emerald);margin-right:8px;"></i>Recent Administrative Audit Logs</h2>
                <span class="card-subtitle-text">Every instructor/block modification and login is recorded</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditLogs as $log): ?>
                        <tr>
                            <td style="color:var(--text-muted);font-size:.82rem;"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></td>
                            <td>
                                <span style="font-weight:600;"><?= htmlspecialchars($log['full_name'] ?: 'System') ?></span>
                                <?php if (!empty($log['username'])): ?>
                                    <span style="color:var(--primary);font-size:.76rem;margin-left:4px;">@<?= htmlspecialchars($log['username']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-cwts"><?= htmlspecialchars($log['action']) ?></span></td>
                            <td><?= htmlspecialchars($log['details']) ?></td>
                            <td style="font-size:.8rem;color:var(--text-subtle);"><?= htmlspecialchars($log['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('studentsPerBlockChart');
    if (ctx && typeof Chart !== 'undefined') {
        const labels = <?= json_encode(array_column($blocksData, 'block_name')) ?>;
        const counts = <?= json_encode(array_map('intval', array_column($blocksData, 'student_count'))) ?>;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Enrolled Students',
                    data: counts,
                    backgroundColor: 'rgba(239, 68, 68, 0.72)',
                    borderColor: '#EF4444',
                    borderWidth: 2,
                    borderRadius: 10,
                    maxBarThickness: 54
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: '#94A3B8' },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    x: {
                        ticks: { color: '#F8FAFC', font: { weight: '600' } },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
