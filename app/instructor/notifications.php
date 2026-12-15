<?php
/**
 * SEAIT NSTP – Instructor Announcement Board & Notifications (§4.3)
 * Filter by All / Announcement / Schedule / Reminder; pin announcements for own blocks,
 * toggle student comments, and reply to student questions.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/reminder_service.php';

$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockIds = Auth::instructorBlockIds($uid);

ReminderService::dispatchUpcomingReminders($pdo);

$filterType = trim($_GET['type'] ?? '');
$myBlocks = [];
if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();

    $params = array_merge([$uid], $blockIds, [$user['full_name']]);
    $sql = "
        SELECT n.*, b.block_name,
               (CASE WHEN nr.read_at IS NOT NULL THEN 1 ELSE 0 END) AS is_read
        FROM notifications n
        LEFT JOIN blocks b ON n.target_block_id = b.id
        LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
        WHERE (n.target_role IN ('all', 'instructor')
           OR (n.target_role = 'specific_block' AND n.target_block_id IN ($in))
           OR n.sender_name = ?)
    ";
    if (in_array($filterType, ['announcement', 'schedule', 'reminder'], true)) {
        $sql .= " AND n.type = ?";
        $params[] = $filterType;
    }
    $sql .= " ORDER BY n.is_pinned DESC, n.created_at DESC";
    $nStmt = $pdo->prepare($sql);
    $nStmt->execute($params);
    $notifications = $nStmt->fetchAll();
} else {
    $params = [$uid];
    $sql = "
        SELECT n.*, NULL AS block_name,
               (CASE WHEN nr.read_at IS NOT NULL THEN 1 ELSE 0 END) AS is_read
        FROM notifications n
        LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
        WHERE n.target_role IN ('all', 'instructor')
    ";
    if (in_array($filterType, ['announcement', 'schedule', 'reminder'], true)) {
        $sql .= " AND n.type = ?";
        $params[] = $filterType;
    }
    $sql .= " ORDER BY n.is_pinned DESC, n.created_at DESC";
    $nStmt = $pdo->prepare($sql);
    $nStmt->execute($params);
    $notifications = $nStmt->fetchAll();
}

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
    <div style="display:flex;align-items:center;gap:6px;">
        <select class="toolbar-filter-select" onchange="location.href=this.value" style="min-width:160px;">
            <option value="?" ' . ($filterType === '' ? 'selected' : '') . '>All Types</option>
            <option value="?type=announcement" ' . ($filterType === 'announcement' ? 'selected' : '') . '>Announcements</option>
            <option value="?type=schedule" ' . ($filterType === 'schedule' ? 'selected' : '') . '>Schedules</option>
            <option value="?type=reminder" ' . ($filterType === 'reminder' ? 'selected' : '') . '>Reminders</option>
        </select>
    </div>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary btn-sm" onclick="markAllNotifsRead()" title="Mark All as Read">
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
            <p style="color:var(--text-muted);font-size:.86rem;">Announcements from the NSTP Office and your block reminders will appear here.</p>
        </div>
    <?php else: ?>
        <div class="mobile-list-grid">
            <?php foreach ($notifications as $n): ?>
                <?php
                    $nid = (int)$n['id'];
                    $isRead = (int)$n['is_read'] === 1;
                    $isPinned = (int)($n['is_pinned'] ?? 0) === 1;
                    $allowComments = (int)($n['allow_comments'] ?? 1) === 1;
                    $isMine = ($n['sender_name'] === $user['full_name']);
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
                                <?php if (!empty($n['block_name'])): ?>
                                    <span class="badge badge-purple"><?= htmlspecialchars($n['block_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size:.86rem;color:var(--text-muted);line-height:1.5;overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($n['message'])) ?></p>
                            <div style="font-size:.74rem;color:var(--text-subtle);">
                                Posted by <strong><?= htmlspecialchars($n['sender_name']) ?></strong> (<?= strtoupper(htmlspecialchars($n['sender_role'] ?? 'ADMIN')) ?>) &bull; <?= date('M d, Y h:i A', strtotime($n['created_at'])) ?>
                            </div>
                        </div>

                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?php if ($isMine): ?>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleInstPin(<?= $nid ?>)">
                                    <i class="fa-solid fa-thumbtack"></i> <?= $isPinned ? 'Unpin' : 'Pin' ?>
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleInstComments(<?= $nid ?>)">
                                    <i class="fa-solid fa-comments"></i> <?= $allowComments ? 'Close Comments' : 'Open Comments' ?>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="deleteInstNotif(<?= $nid ?>)">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </button>
                            <?php endif; ?>
                            <?php if (!$isRead): ?>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="markNotifRead(<?= $nid ?>)">
                                    <i class="fa-solid fa-check"></i> Mark Read
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Comments Thread (Hide / Show) -->
                    <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border-light);">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <button type="button" class="btn btn-secondary btn-xs" onclick="toggleCommentsSection(<?= $nid ?>)" style="display:inline-flex;align-items:center;gap:6px;font-size:.76rem;border-radius:20px;padding:4px 10px;">
                                <i class="fa-regular fa-comments"></i>
                                <span><?= count($comments) > 0 ? count($comments) . ' Comments' : 'Comments' ?></span>
                                <i class="fa-solid fa-chevron-down" id="commChev_<?= $nid ?>" style="font-size:10px;transition:transform .2s ease;"></i>
                            </button>
                        </div>
                        <div id="commentsBody_<?= $nid ?>" style="display:none;margin-top:10px;flex-direction:column;gap:8px;">
                            <?php foreach ($comments as $c): ?>
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.8rem;">
                                    <div style="min-width:0;flex:1;">
                                        <strong><?= htmlspecialchars($c['full_name']) ?></strong>
                                        <span class="badge badge-cwts" style="font-size:.6rem;"><?= strtoupper(htmlspecialchars($c['role'])) ?></span>
                                        <span style="font-size:.7rem;color:var(--text-subtle);margin-left:4px;"><?= date('M d, h:i A', strtotime($c['created_at'])) ?></span>
                                        <div style="margin-top:3px;color:var(--text-main);overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                                    </div>
                                    <?php if ($isMine || (int)$c['user_id'] === $uid): ?>
                                        <button type="button" class="btn-icon" style="width:26px;height:26px;color:#EF4444;" onclick="deleteInstComment(<?= (int)$c['id'] ?>)">
                                            <i class="fa-solid fa-trash" style="font-size:11px;"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($allowComments): ?>
                                <form onsubmit="submitInstComment(event, <?= $nid ?>)" class="inline-input-btn-row">
                                    <input type="text" id="instComment_<?= $nid ?>" class="form-control" placeholder="Write a comment or answer..." required>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-paper-plane"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Post Notification to Block Modal -->
<div class="modal-backdrop" id="postBlockNotifModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-bullhorn" style="color:var(--primary);margin-right:8px;"></i>Post Block Announcement / Reminder</h3>
            <button type="button" class="modal-close-btn" data-close-modal="postBlockNotifModal">&times;</button>
        </div>
        <form onsubmit="submitInstructorNotif(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="target_role" value="specific_block">
            <div class="modal-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Select Block *</label>
                        <select name="target_block_id" class="form-control" required>
                            <?php foreach ($myBlocks as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control">
                            <option value="announcement">Announcement</option>
                            <option value="schedule">Schedule</option>
                            <option value="reminder">Reminder</option>
                        </select>
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Pin to Top</label>
                        <select name="is_pinned" class="form-control">
                            <option value="0">Normal</option>
                            <option value="1">Pin to Top</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Comments</label>
                        <select name="allow_comments" class="form-control">
                            <option value="1">Allow Student Comments</option>
                            <option value="0">Disable Comments</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Bring NSTP Field Shirt & QR ID Tomorrow" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="message" rows="4" class="form-control" placeholder="Details for your students..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="postBlockNotifModal">Cancel</button>
                <button type="submit" class="btn-primary">Publish</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function toggleCommentsSection(nid) {
    const box = document.getElementById('commentsBody_' + nid);
    const chev = document.getElementById('commChev_' + nid);
    if (!box) return;
    const isHidden = box.style.display === 'none';
    box.style.display = isHidden ? 'flex' : 'none';
    if (chev) chev.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
}

async function submitInstructorNotif(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('postBlockNotifModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error posting notification', 'error');
    }
}

async function toggleInstPin(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_pin');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function toggleInstComments(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_comments');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function submitInstComment(e, notifId) {
    e.preventDefault();
    const val = document.getElementById('instComment_' + notifId).value.trim();
    if (!val) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'add_comment');
    fd.append('notification_id', notifId);
    fd.append('comment', val);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function deleteInstComment(commentId) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_comment');
    fd.append('comment_id', commentId);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function markNotifRead(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_read');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function markAllNotifsRead() {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_all_read');
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function deleteInstNotif(id) {
    if (!confirm('Delete this announcement permanently?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 300);
    } else {
        showToast(data.message || 'Delete failed', 'error');
    }
}
</script>
