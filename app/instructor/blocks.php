<?php
/**
 * SEAIT NSTP - Instructor App: My Handled Blocks (§4.1)
 * Displays the list of blocks handled by this instructor as tappable cards
 * (block name, schedule, room, student count, attendance badge, and quick actions).
 * Tapping a block opens that block's student list.
 */

require_once __DIR__ . '/../../config/auth.php';

$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$blocks = [];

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
}

$pageTitle = 'My Handled Blocks';
$activeTab = 'management';
$activeSubTab = 'blocks';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/app/instructor/students.php" class="btn btn-secondary">
        <i class="fa-solid fa-users"></i> All Students
    </a>
    <a href="' . BASE_URL . '/app/instructor/register_student.php" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Register Student
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-cubes" style="color:var(--primary);margin-right:8px;"></i>My Handled Blocks</h2>
                <span class="card-subtitle-text">Tap any block card to view that block's students, mark attendance, or manage activities</span>
            </div>
            <span class="badge badge-cyan"><?= count($blocks) ?> Block(s)</span>
        </div>

        <div style="padding:18px;display:flex;flex-direction:column;gap:14px;">
            <?php if (empty($blocks)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-cubes"></i></div>
                    <h3>No Blocks Assigned</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Please contact the NSTP Administrator to assign your blocks.</p>
                </div>
            <?php else: ?>
                <?php foreach ($blocks as $b): ?>
                    <?php
                        $attRate = $b['attendance_rate'] !== null ? $b['attendance_rate'] . '% Att.' : 'No Sessions Yet';
                    ?>
                    <div class="mobile-list-card filterable-card" onclick="window.location.href='<?= BASE_URL ?>/app/instructor/students.php?block_id=<?= (int)$b['id'] ?>'" style="flex-direction:column;align-items:stretch;gap:14px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div class="stat-icon-wrap tile-rose" style="width:46px;height:46px;min-width:46px;border-radius:14px;font-size:18px;">
                                    <i class="fa-solid fa-users-rectangle"></i>
                                </div>
                                <div>
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <span style="font-size:1.08rem;font-weight:800;color:var(--text-main);"><?= htmlspecialchars($b['block_name']) ?></span>
                                        <span class="badge badge-cwts"><?= htmlspecialchars($b['component']) ?></span>
                                    </div>
                                    <div style="font-size:.8rem;color:var(--text-muted);">
                                        <?= htmlspecialchars($b['course_name'] ?: $b['course_code']) ?>
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <span class="badge badge-purple"><i class="fa-solid fa-user-graduate"></i> <?= (int)$b['student_count'] ?> Students</span>
                                <span class="badge badge-active"><i class="fa-solid fa-chart-line"></i> <?= htmlspecialchars($attRate) ?></span>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding-top:10px;border-top:1px solid var(--border-light);font-size:.82rem;color:var(--text-muted);">
                            <div style="display:flex;gap:16px;flex-wrap:wrap;">
                                <span><i class="fa-regular fa-clock" style="color:var(--primary);margin-right:5px;"></i><?= htmlspecialchars($b['schedule']) ?></span>
                            </div>

                            <!-- 3 Vertical Dots Action Menu -->
                            <div style="position:relative;" onclick="event.stopPropagation();">
                                <button type="button" class="btn-icon" onclick="toggleBlockMenu(event, <?= (int)$b['id'] ?>)" title="Block Actions" aria-label="Block Actions">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div id="blockMenu_<?= (int)$b['id'] ?>" class="block-actions-dropdown" style="display:none;position:absolute;right:0;bottom:calc(100% + 6px);min-width:180px;z-index:100;background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;padding:6px;box-shadow:0 8px 24px rgba(0,0,0,0.45);">
                                    <a href="<?= BASE_URL ?>/app/instructor/students.php?block_id=<?= (int)$b['id'] ?>" class="actions-menu-item" style="padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);text-decoration:none;border-radius:8px;">
                                        <span class="actions-menu-icon icon-purple" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-users"></i></span>
                                        <span>Students</span>
                                    </a>
                                    <a href="<?= BASE_URL ?>/app/instructor/attendance.php?block_id=<?= (int)$b['id'] ?>" class="actions-menu-item" style="padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);text-decoration:none;border-radius:8px;">
                                        <span class="actions-menu-icon icon-cyan" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-calendar-check"></i></span>
                                        <span>Attendance</span>
                                    </a>
                                    <a href="<?= BASE_URL ?>/app/instructor/activities.php?block_id=<?= (int)$b['id'] ?>" class="actions-menu-item" style="padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);text-decoration:none;border-radius:8px;">
                                        <span class="actions-menu-icon icon-blue" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-clipboard-list"></i></span>
                                        <span>Activities</span>
                                    </a>
                                    <a href="<?= BASE_URL ?>/app/instructor/quizzes.php?block_id=<?= (int)$b['id'] ?>" class="actions-menu-item" style="padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);text-decoration:none;border-radius:8px;">
                                        <span class="actions-menu-icon icon-amber" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-list-check"></i></span>
                                        <span>Quizzes</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function toggleBlockMenu(e, blockId) {
    e.stopPropagation();
    const menu = document.getElementById('blockMenu_' + blockId);
    const isOpen = menu && menu.style.display === 'block';
    document.querySelectorAll('.block-actions-dropdown').forEach(d => d.style.display = 'none');
    if (menu && !isOpen) {
        menu.style.display = 'block';
    }
}
document.addEventListener('click', () => {
    document.querySelectorAll('.block-actions-dropdown').forEach(d => d.style.display = 'none');
});
</script>
