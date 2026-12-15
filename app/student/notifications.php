<?php
/**
 * SEAIT NSTP – Student Announcement Board & Notifications (§4.3)
 * Filter by All / Announcement / Schedule / Reminder; view pinned items,
 * sender name & role, and comment on announcements when enabled.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/reminder_service.php';

$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

ReminderService::dispatchUpcomingReminders($pdo);

$filterType = trim($_GET['type'] ?? '');
$sql = "
    SELECT n.*, b.block_name,
           (CASE WHEN nr.read_at IS NOT NULL THEN 1 ELSE 0 END) AS is_read
    FROM notifications n
    LEFT JOIN blocks b ON n.target_block_id = b.id
    LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
    WHERE (n.target_role IN ('all', 'student')
       OR (n.target_role = 'specific_block' AND n.target_block_id = ?))
";
$params = [$uid, $blockId];
if (in_array($filterType, ['announcement', 'schedule', 'reminder'], true)) {
    $sql .= " AND n.type = ?";
    $params[] = $filterType;
}
$sql .= " ORDER BY n.is_pinned DESC, n.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$commentsByNotif = [];
if (!empty($notifications)) {
    $nIds = array_map(fn($n) => (int)$n['id'], $notifications);
    $inN = implode(',', array_fill(0, count($nIds), '?'));
    $cStmt = $pdo->prepare("
        SELECT nc.*, u.full_name, u.role
        FROM notification_comments nc
        JOIN users u ON nc.user_id = u.id
        WHERE nc.notification_id IN ($inN)
        ORDER BY nc.created_at ASC
    ");
    $cStmt->execute($nIds);
    foreach ($cStmt->fetchAll() as $c) {
        $commentsByNotif[(int)$c['notification_id']][] = $c;
    }
}

$pageTitle = 'Announcements & Reminders';
$activeTab = 'notifications';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="?" class="btn ' . ($filterType === '' ? 'btn-primary' : 'btn-secondary') . ' btn-sm">All</a>
        <a href="?type=announcement" class="btn ' . ($filterType === 'announcement' ? 'btn-primary' : 'btn-secondary') . ' btn-sm">Announcement</a>
        <a href="?type=schedule" class="btn ' . ($filterType === 'schedule' ? 'btn-primary' : 'btn-secondary') . ' btn-sm">Schedule</a>
        <a href="?type=reminder" class="btn ' . ($filterType === 'reminder' ? 'btn-primary' : 'btn-secondary') . ' btn-sm">Reminder</a>
    </div>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick="markAllStudentNotifsRead()">
        <i class="fa-solid fa-check-double"></i> Mark All Read
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <?php if (empty($notifications)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-bell-slash"></i></div>
            <h3>No Announcements Found</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Announcements from the NSTP Office and your instructor will appear here.</p>
        </div>
    <?php else: ?>
        <div class="mobile-list-grid">
            <?php foreach ($notifications as $n): ?>
                <?php
                    $nid = (int)$n['id'];
                    $isRead = (int)$n['is_read'] === 1;
                    $isPinned = (int)($n['is_pinned'] ?? 0) === 1;
                    $allowComments = (int)($n['allow_comments'] ?? 1) === 1;
                    $comments = $commentsByNotif[$nid] ?? [];
                ?>
                <div class="card-container filterable-card" style="border-left:4px solid <?= $isPinned ? '#F59E0B' : ($isRead ? 'var(--border-color)' : 'var(--primary)') ?>;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                        <div style="display:flex;flex-direction:column;gap:6px;flex:1;min-width:200px;">
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                <?php if ($isPinned): ?>
                                    <span class="badge badge-late"><i class="fa-solid fa-thumbtack"></i> PINNED</span>
                                <?php endif; ?>
                                <?php if (!$isRead): ?>
                                    <span style="width:9px;height:9px;border-radius:50%;background:var(--primary);display:inline-block;"></span>
                                <?php endif; ?>
                                <strong style="font-size:.98rem;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($n['title']) ?></strong>
                                <span class="badge badge-cyan"><?= htmlspecialchars(strtoupper($n['type'])) ?></span>
                            </div>
                            <p style="font-size:.86rem;color:var(--text-muted);line-height:1.55;overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($n['message'])) ?></p>
                            <div style="font-size:.74rem;color:var(--text-subtle);">
                                From <strong><?= htmlspecialchars($n['sender_name']) ?></strong> (<?= strtoupper(htmlspecialchars($n['sender_role'] ?? 'ADMIN')) ?>) &bull; <?= date('M d, Y h:i A', strtotime($n['created_at'])) ?>
                            </div>
                        </div>

                        <?php if (!$isRead): ?>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="markStudentNotifRead(<?= $nid ?>)">
                                <i class="fa-solid fa-check"></i> Mark Read
                            </button>
                        <?php else: ?>
                            <span class="badge badge-active"><i class="fa-solid fa-check-double"></i> Read</span>
                        <?php endif; ?>
                    </div>

                    <!-- Comments / Questions Section -->
                    <?php if ($allowComments || !empty($comments)): ?>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border-light);display:flex;flex-direction:column;gap:8px;">
                            <div style="font-size:.76rem;font-weight:700;color:var(--text-muted);">
                                <i class="fa-regular fa-comments" style="margin-right:4px;"></i>Discussion (<?= count($comments) ?>)
                            </div>
                            <?php foreach ($comments as $c): ?>
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.8rem;">
                                    <div style="min-width:0;flex:1;">
                                        <strong><?= htmlspecialchars($c['full_name']) ?></strong>
                                        <span class="badge badge-cwts" style="font-size:.6rem;"><?= strtoupper(htmlspecialchars($c['role'])) ?></span>
                                        <span style="font-size:.7rem;color:var(--text-subtle);margin-left:4px;"><?= date('M d, h:i A', strtotime($c['created_at'])) ?></span>
                                        <div style="margin-top:3px;color:var(--text-main);overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                                    </div>
                                    <?php if ((int)$c['user_id'] === $uid): ?>
                                        <button type="button" class="btn-icon" style="width:26px;height:26px;color:#EF4444;" onclick="deleteStudentComment(<?= (int)$c['id'] ?>)">
                                            <i class="fa-solid fa-trash" style="font-size:11px;"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($allowComments): ?>
                                <form onsubmit="submitStudentComment(event, <?= $nid ?>)" class="inline-input-btn-row">
                                    <input type="text" id="stuComment_<?= $nid ?>" class="form-control" placeholder="Write a comment or question..." required>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-paper-plane"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
async function markStudentNotifRead(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_read');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function markAllStudentNotifsRead() {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_all_read');
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function submitStudentComment(e, notifId) {
    e.preventDefault();
    const val = document.getElementById('stuComment_' + notifId).value.trim();
    if (!val) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'add_comment');
    fd.append('notification_id', notifId);
    fd.append('comment', val);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        location.reload();
    } else {
        showToast(data.message || 'Could not post comment', 'error');
    }
}

async function deleteStudentComment(commentId) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_comment');
    fd.append('comment_id', commentId);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}
</script>
