<?php
/**
 * SEAIT NSTP – Notifications & Announcement Discussion API (§4.3)
 * Supports creating announcements/schedules/reminders with pin & comment controls,
 * toggling pin/allow_comments, marking read, and adding/deleting comments.
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$user = Auth::requireApiRole(['admin', 'instructor', 'student']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$role = $user['role'];
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    if (!in_array($role, ['admin', 'instructor'], true)) {
        echo json_encode(['success' => false, 'message' => 'Only administrators and instructors can post notifications.']);
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $type = in_array($_POST['type'] ?? '', ['announcement', 'schedule', 'reminder'], true) ? $_POST['type'] : 'announcement';
    $targetRole = $_POST['target_role'] ?? 'all';
    $targetBlockId = !empty($_POST['target_block_id']) ? (int)$_POST['target_block_id'] : null;
    $isPinned = isset($_POST['is_pinned']) && (int)$_POST['is_pinned'] === 1 ? 1 : 0;
    $allowComments = isset($_POST['allow_comments']) ? ((int)$_POST['allow_comments'] === 1 ? 1 : 0) : 1;

    if ($title === '' || $message === '') {
        echo json_encode(['success' => false, 'message' => 'Title and message are required.']);
        exit;
    }

    if ($role === 'instructor') {
        $targetRole = 'specific_block';
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!$targetBlockId || !in_array($targetBlockId, $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'Please select one of your assigned blocks.']);
            exit;
        }
    } elseif ($targetRole !== 'specific_block') {
        $targetBlockId = null;
    }

    $stmt = $pdo->prepare("
        INSERT INTO notifications (title, message, type, target_role, target_block_id, sender_name, sender_role, is_pinned, allow_comments)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $message, $type, $targetRole, $targetBlockId, $user['full_name'], $role, $isPinned, $allowComments]);
    $notifId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT IGNORE INTO notification_reads (user_id, notification_id) VALUES (?, ?)")
        ->execute([$uid, $notifId]);

    Database::logAudit($uid, 'Create Notification', "Posted {$type} '{$title}' ({$targetRole})");
    echo json_encode(['success' => true, 'message' => 'Notification published successfully.']);
    exit;
}

if ($action === 'toggle_pin') {
    if (!in_array($role, ['admin', 'instructor'], true)) {
        echo json_encode(['success' => false, 'message' => 'Permission denied.']);
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT id, title, is_pinned, sender_name FROM notifications WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $n = $chk->fetch();
    if (!$n) {
        echo json_encode(['success' => false, 'message' => 'Notification not found.']);
        exit;
    }
    if ($role === 'instructor' && $n['sender_name'] !== $user['full_name']) {
        echo json_encode(['success' => false, 'message' => 'You can only pin/unpin announcements you posted.']);
        exit;
    }
    $newPin = ((int)$n['is_pinned'] === 1) ? 0 : 1;
    $pdo->prepare("UPDATE notifications SET is_pinned = ? WHERE id = ?")->execute([$newPin, $id]);
    echo json_encode(['success' => true, 'is_pinned' => $newPin, 'message' => $newPin ? 'Announcement pinned to top.' : 'Announcement unpinned.']);
    exit;
}

if ($action === 'toggle_comments') {
    if (!in_array($role, ['admin', 'instructor'], true)) {
        echo json_encode(['success' => false, 'message' => 'Permission denied.']);
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT id, allow_comments, sender_name FROM notifications WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $n = $chk->fetch();
    if (!$n) {
        echo json_encode(['success' => false, 'message' => 'Notification not found.']);
        exit;
    }
    if ($role === 'instructor' && $n['sender_name'] !== $user['full_name']) {
        echo json_encode(['success' => false, 'message' => 'You can only change comment settings on your own announcements.']);
        exit;
    }
    $newAllow = ((int)$n['allow_comments'] === 1) ? 0 : 1;
    $pdo->prepare("UPDATE notifications SET allow_comments = ? WHERE id = ?")->execute([$newAllow, $id]);
    echo json_encode(['success' => true, 'allow_comments' => $newAllow, 'message' => $newAllow ? 'Comments enabled.' : 'Comments disabled.']);
    exit;
}

if ($action === 'add_comment') {
    $notifId = (int)($_POST['notification_id'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($notifId <= 0 || $comment === '') {
        echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']);
        exit;
    }

    $chk = $pdo->prepare("SELECT id, allow_comments, target_role, target_block_id FROM notifications WHERE id = ? LIMIT 1");
    $chk->execute([$notifId]);
    $n = $chk->fetch();
    if (!$n) {
        echo json_encode(['success' => false, 'message' => 'Announcement not found.']);
        exit;
    }
    if ((int)$n['allow_comments'] !== 1) {
        echo json_encode(['success' => false, 'message' => 'Comments are turned off for this announcement.']);
        exit;
    }
    if ($role === 'student' && $n['target_role'] === 'specific_block' && (int)$n['target_block_id'] !== (int)($user['block_id'] ?? 0)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized block comment.']);
        exit;
    }

    $ins = $pdo->prepare("INSERT INTO notification_comments (notification_id, user_id, comment) VALUES (?, ?, ?)");
    $ins->execute([$notifId, $uid, $comment]);
    echo json_encode(['success' => true, 'message' => 'Comment posted.']);
    exit;
}

if ($action === 'delete_comment') {
    $commentId = (int)($_POST['comment_id'] ?? 0);
    $chk = $pdo->prepare("
        SELECT nc.*, n.sender_name
        FROM notification_comments nc
        JOIN notifications n ON nc.notification_id = n.id
        WHERE nc.id = ?
        LIMIT 1
    ");
    $chk->execute([$commentId]);
    $c = $chk->fetch();
    if (!$c) {
        echo json_encode(['success' => false, 'message' => 'Comment not found.']);
        exit;
    }

    $canDelete = ($role === 'admin')
        || ((int)$c['user_id'] === $uid)
        || ($role === 'instructor' && $c['sender_name'] === $user['full_name']);
    if (!$canDelete) {
        echo json_encode(['success' => false, 'message' => 'You cannot delete this comment.']);
        exit;
    }

    $pdo->prepare("DELETE FROM notification_comments WHERE id = ?")->execute([$commentId]);
    echo json_encode(['success' => true, 'message' => 'Comment deleted.']);
    exit;
}

if ($action === 'mark_read') {
    $notifId = (int)($_POST['id'] ?? 0);
    if ($notifId > 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO notification_reads (user_id, notification_id) VALUES (?, ?)");
        $stmt->execute([$uid, $notifId]);
    }
    echo json_encode(['success' => true, 'message' => 'Notification marked as read.']);
    exit;
}

if ($action === 'mark_all_read') {
    $allIds = $pdo->query("SELECT id FROM notifications")->fetchAll(PDO::FETCH_COLUMN);
    $ins = $pdo->prepare("INSERT IGNORE INTO notification_reads (user_id, notification_id) VALUES (?, ?)");
    foreach ($allIds as $nid) {
        $ins->execute([$uid, (int)$nid]);
    }
    echo json_encode(['success' => true, 'message' => 'All notifications marked as read.']);
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM notifications WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $n = $chk->fetch();
    if (!$n) {
        echo json_encode(['success' => false, 'message' => 'Announcement not found.']);
        exit;
    }
    if ($role === 'instructor' && $n['sender_name'] !== $user['full_name']) {
        echo json_encode(['success' => false, 'message' => 'You can only delete announcements you posted.']);
        exit;
    }
    if ($role === 'student') {
        echo json_encode(['success' => false, 'message' => 'Students cannot delete announcements.']);
        exit;
    }
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM notification_comments WHERE notification_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM notification_reads WHERE notification_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM notifications WHERE id = ?")->execute([$id]);
    $pdo->commit();

    Database::logAudit($uid, 'Delete Notification', "Deleted notification #{$id} ('{$n['title']}')");
    echo json_encode(['success' => true, 'message' => 'Announcement deleted.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
