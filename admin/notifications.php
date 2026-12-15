<?php
/**
 * SEAIT NSTP – Admin Announcement Board & Notifications (§4.3)
 * Filter by All / Announcement / Schedule / Reminder; pin announcements,
 * enable/disable student comments, and moderate threaded discussions.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/reminder_service.php';

$user = Auth::requireRole('admin');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

ReminderService::dispatchUpcomingReminders($pdo);

$filterType = trim($_GET['type'] ?? '');
$sql = "
    SELECT n.*, b.block_name,
           (CASE WHEN nr.read_at IS NOT NULL THEN 1 ELSE 0 END) AS is_read
    FROM notifications n
    LEFT JOIN blocks b ON n.target_block_id = b.id
    LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
    WHERE 1=1
";
$params = [$uid];
if (in_array($filterType, ['announcement', 'schedule', 'reminder'], true)) {
    $sql .= " AND n.type = ?";
    $params[] = $filterType;
}
$sql .= " ORDER BY n.is_pinned DESC, n.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Fetch comments grouped by notification_id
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

$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();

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
    <button type="button" class="btn btn-secondary" onclick="markAllNotificationsRead()">
        <i class="fa-solid fa-check-double"></i> Mark All Read
    </button>
    <button type="button" class="btn btn-primary" onclick="openModal(\'composeNotifModal\')">
        <i class="fa-solid fa-bullhorn"></i> Post Announcement
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <?php if (empty($notifications)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-bell-slash"></i></div>
            <h3>No Announcements Found</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Compose an official announcement, schedule, or reminder for instructors and students.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('composeNotifModal')">Compose Announcement</button>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($notifications as $n): ?>
                <?php
                    $nid = (int)$n['id'];
                    $isRead = (int)$n['is_read'] === 1;
                    $isPinned = (int)($n['is_pinned'] ?? 0) === 1;
                    $allowComments = (int)($n['allow_comments'] ?? 1) === 1;
                    $senderRoleLabel = strtoupper($n['sender_role'] ?? 'ADMIN');
                    $comments = $commentsByNotif[$nid] ?? [];
                    $targetLabel = 'All Users';
                    if ($n['target_role'] === 'instructor') $targetLabel = 'Instructors Only';
                    elseif ($n['target_role'] === 'student') $targetLabel = 'All Students';
                    elseif ($n['target_role'] === 'specific_block') $targetLabel = 'Block: ' . ($n['block_name'] ?: 'NSTP Block');
                ?>
                <div class="card-container filterable-card" style="border-left:4px solid <?= $isPinned ? '#F59E0B' : ($isRead ? 'var(--border-color)' : 'var(--primary)') ?>;">
                    <div style="padding:18px 22px;display:flex;flex-direction:column;gap:12px;">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;">
                            <div style="display:flex;gap:14px;align-items:flex-start;flex:1;min-width:240px;">
                                <div style="width:42px;height:42px;min-width:42px;border-radius:12px;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:18px;">
                                    <i class="fa-solid <?= $n['type'] === 'schedule' ? 'fa-calendar-days' : ($n['type'] === 'reminder' ? 'fa-clock' : 'fa-bullhorn') ?>"></i>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:6px;flex:1;min-width:0;">
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <?php if ($isPinned): ?>
                                            <span class="badge badge-late"><i class="fa-solid fa-thumbtack"></i> PINNED</span>
                                        <?php endif; ?>
                                        <?php if (!$isRead): ?>
                                            <span style="width:9px;height:9px;border-radius:50%;background:var(--primary);display:inline-block;" title="Unread"></span>
                                        <?php endif; ?>
                                        <h3 style="font-size:1.02rem;font-weight:700;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($n['title']) ?></h3>
                                        <span class="badge badge-cyan"><?= htmlspecialchars(strtoupper($n['type'])) ?></span>
                                        <span class="badge badge-purple"><?= htmlspecialchars($targetLabel) ?></span>
                                    </div>
                                    <p style="font-size:.88rem;color:var(--text-muted);line-height:1.55;overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($n['message'])) ?></p>
                                    <div style="font-size:.76rem;color:var(--text-subtle);display:flex;gap:14px;flex-wrap:wrap;margin-top:2px;">
                                        <span><i class="fa-solid fa-user-shield" style="margin-right:4px;color:var(--primary);"></i><strong><?= htmlspecialchars($n['sender_name']) ?></strong> (<?= htmlspecialchars($senderRoleLabel) ?>)</span>
                                        <span><i class="fa-regular fa-clock" style="margin-right:4px;"></i><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleNotifPin(<?= $nid ?>)">
                                    <i class="fa-solid fa-thumbtack"></i> <?= $isPinned ? 'Unpin' : 'Pin' ?>
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleNotifComments(<?= $nid ?>)">
                                    <i class="fa-solid fa-comments"></i> <?= $allowComments ? 'Disable Comments' : 'Enable Comments' ?>
                                </button>
                                <?php if (!$isRead): ?>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="markNotificationRead(<?= $nid ?>)">
                                        <i class="fa-solid fa-check"></i> Mark Read
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-danger btn-sm" onclick="deleteNotification(<?= $nid ?>)">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>

                        <!-- Optional Threaded Comments Section -->
                        <div style="padding-top:10px;border-top:1px solid var(--border-light);display:flex;flex-direction:column;gap:8px;">
                            <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);">
                                <i class="fa-regular fa-comments" style="margin-right:4px;"></i>Discussion (<?= count($comments) ?>)
                                <?php if (!$allowComments): ?>
                                    <span class="badge badge-absent" style="margin-left:6px;">Comments Closed</span>
                                <?php endif; ?>
                            </div>

                            <?php foreach ($comments as $c): ?>
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.82rem;">
                                    <div style="min-width:0;flex:1;">
                                        <strong><?= htmlspecialchars($c['full_name']) ?></strong>
                                        <span class="badge badge-cwts" style="font-size:.62rem;margin-left:4px;"><?= strtoupper(htmlspecialchars($c['role'])) ?></span>
                                        <span style="color:var(--text-subtle);font-size:.72rem;margin-left:6px;"><?= date('M d, h:i A', strtotime($c['created_at'])) ?></span>
                                        <div style="color:var(--text-main);margin-top:3px;overflow-wrap:anywhere;"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                                    </div>
                                    <button type="button" class="btn-icon" style="width:28px;height:28px;color:#EF4444;" onclick="deleteNotifComment(<?= (int)$c['id'] ?>)" title="Delete Comment">
                                        <i class="fa-solid fa-trash" style="font-size:11px;"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($allowComments): ?>
                                <form onsubmit="submitNotifComment(event, <?= $nid ?>)" class="inline-input-btn-row">
                                    <input type="text" id="commentInput_<?= $nid ?>" class="form-control" placeholder="Write an official reply or clarification..." style="height:38px;font-size:.84rem;" required>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-reply"></i> Reply</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Compose Notification Modal -->
<div class="modal-backdrop" id="composeNotifModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-bullhorn" style="color:var(--primary);margin-right:8px;"></i>Compose &amp; Send Notification</h3>
            <button type="button" class="modal-close-btn" data-close-modal="composeNotifModal">&times;</button>
        </div>
        <form onsubmit="submitComposeNotification(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Notification Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Saturday NSTP General Assembly & Field Briefing" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="type" class="form-control">
                            <option value="announcement">Announcement</option>
                            <option value="schedule">Schedule</option>
                            <option value="reminder">Reminder</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audience</label>
                        <select name="target_role" id="notifTargetRole" class="form-control" onchange="toggleTargetBlockField(this.value)">
                            <option value="all">All Users (Instructors &amp; Students)</option>
                            <option value="instructor">Instructors Only</option>
                            <option value="student">Students Only</option>
                            <option value="specific_block">Specific Block</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" id="notifTargetBlockWrap" style="display:none;">
                    <label class="form-label">Select Target Block</label>
                    <select name="target_block_id" class="form-control">
                        <?php foreach ($blocks as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?> (<?= htmlspecialchars($b['component']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Pin to Top</label>
                        <select name="is_pinned" class="form-control">
                            <option value="0">Standard Order</option>
                            <option value="1">Pin Announcement to Top</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Student Comments</label>
                        <select name="allow_comments" class="form-control">
                            <option value="1">Allow Comments &amp; Questions</option>
                            <option value="0">Disable Comments</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="message" rows="4" class="form-control" placeholder="Write official announcement details..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="composeNotifModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Publish</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function toggleTargetBlockField(val) {
    document.getElementById('notifTargetBlockWrap').style.display = (val === 'specific_block') ? 'flex' : 'none';
}

async function submitComposeNotification(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('composeNotifModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error sending notification', 'error');
    }
}

async function toggleNotifPin(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_pin');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 300);
    }
}

async function toggleNotifComments(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_comments');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 300);
    }
}

async function submitNotifComment(e, notifId) {
    e.preventDefault();
    const input = document.getElementById('commentInput_' + notifId);
    const text = input.value.trim();
    if (!text) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'add_comment');
    fd.append('notification_id', notifId);
    fd.append('comment', text);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        location.reload();
    } else {
        showToast(data.message || 'Error posting comment', 'error');
    }
}

async function deleteNotifComment(commentId) {
    if (!confirm('Delete this comment?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_comment');
    fd.append('comment_id', commentId);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        location.reload();
    }
}

async function markNotificationRead(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_read');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function markAllNotificationsRead() {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'mark_all_read');
    await fetch(`${window.SEAIT_BASE_URL}/api/notifications.php`, { method: 'POST', body: fd });
    location.reload();
}

async function deleteNotification(id) {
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
