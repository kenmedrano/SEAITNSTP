<?php
/**
 * SEAIT NSTP - Threaded Messages API (Admin & Instructor)
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$user = Auth::requireApiRole(['admin', 'instructor', 'student']);
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$role = $user['role'];
$action = $_REQUEST['action'] ?? 'get_threads';

if ($action === 'get_threads') {
    if ($role === 'admin') {
        $stmt = $pdo->prepare("
            SELECT m.*,
                   s.full_name AS sender_name, s.role AS sender_role,
                   r.full_name AS receiver_name, r.role AS receiver_role,
                   COALESCE(bs.block_name, br.block_name, 'NSTP Portal') AS block_name,
                   (SELECT body FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id ORDER BY sub.created_at DESC LIMIT 1) AS latest_snippet,
                   (SELECT MAX(created_at) FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id) AS last_activity_at,
                   (SELECT COUNT(*) FROM messages sub WHERE (sub.id = m.id OR sub.parent_id = m.id) AND sub.receiver_id = ? AND sub.is_read = 0) AS unread_for_me
            FROM messages m
            JOIN users s ON m.sender_id = s.id
            JOIN users r ON m.receiver_id = r.id
            LEFT JOIN blocks bs ON s.block_id = bs.id
            LEFT JOIN blocks br ON r.block_id = br.id
            WHERE m.parent_id IS NULL
            ORDER BY last_activity_at DESC
        ");
        $stmt->execute([$uid]);
    } elseif ($role === 'student') {
        $stmt = $pdo->prepare("
            SELECT m.*,
                   s.full_name AS sender_name, s.role AS sender_role,
                   r.full_name AS receiver_name, r.role AS receiver_role,
                   COALESCE(bs.block_name, br.block_name, 'NSTP Portal') AS block_name,
                   (SELECT body FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id ORDER BY sub.created_at DESC LIMIT 1) AS latest_snippet,
                   (SELECT MAX(created_at) FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id) AS last_activity_at,
                   (SELECT COUNT(*) FROM messages sub WHERE (sub.id = m.id OR sub.parent_id = m.id) AND sub.receiver_id = ? AND sub.is_read = 0) AS unread_for_me
            FROM messages m
            JOIN users s ON m.sender_id = s.id
            JOIN users r ON m.receiver_id = r.id
            LEFT JOIN blocks bs ON s.block_id = bs.id
            LEFT JOIN blocks br ON r.block_id = br.id
            WHERE m.parent_id IS NULL
              AND (s.role = 'instructor' OR r.role = 'instructor')
              AND (m.sender_id = ? OR m.receiver_id = ? OR EXISTS (
                  SELECT 1 FROM messages sub WHERE sub.parent_id = m.id AND (sub.sender_id = ? OR sub.receiver_id = ?)
              ))
            ORDER BY last_activity_at DESC
        ");
        $stmt->execute([$uid, $uid, $uid, $uid, $uid]);
    } else {
        $stmt = $pdo->prepare("
            SELECT m.*,
                   s.full_name AS sender_name, s.role AS sender_role,
                   r.full_name AS receiver_name, r.role AS receiver_role,
                   COALESCE(bs.block_name, br.block_name, 'NSTP Portal') AS block_name,
                   (SELECT body FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id ORDER BY sub.created_at DESC LIMIT 1) AS latest_snippet,
                   (SELECT MAX(created_at) FROM messages sub WHERE sub.id = m.id OR sub.parent_id = m.id) AS last_activity_at,
                   (SELECT COUNT(*) FROM messages sub WHERE (sub.id = m.id OR sub.parent_id = m.id) AND sub.receiver_id = ? AND sub.is_read = 0) AS unread_for_me
            FROM messages m
            JOIN users s ON m.sender_id = s.id
            JOIN users r ON m.receiver_id = r.id
            LEFT JOIN blocks bs ON s.block_id = bs.id
            LEFT JOIN blocks br ON r.block_id = br.id
            WHERE m.parent_id IS NULL
              AND (m.sender_id = ? OR m.receiver_id = ? OR EXISTS (
                  SELECT 1 FROM messages sub WHERE sub.parent_id = m.id AND (sub.sender_id = ? OR sub.receiver_id = ?)
              ))
            ORDER BY last_activity_at DESC
        ");
        $stmt->execute([$uid, $uid, $uid, $uid, $uid]);
    }
    echo json_encode(['success' => true, 'threads' => $stmt->fetchAll()]);
    exit;
}

if ($action === 'get_thread') {
    $threadId = (int)($_GET['thread_id'] ?? 0);
    $rootStmt = $pdo->prepare("
        SELECT m.*, s.full_name AS sender_name, s.role AS sender_role,
               r.full_name AS receiver_name, r.role AS receiver_role
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        WHERE m.id = ? AND m.parent_id IS NULL
    ");
    $rootStmt->execute([$threadId]);
    $root = $rootStmt->fetch();
    if (!$root) {
        echo json_encode(['success' => false, 'message' => 'Conversation not found.']);
        exit;
    }

    if ($role !== 'admin' && (int)$root['sender_id'] !== $uid && (int)$root['receiver_id'] !== $uid) {
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }

    // Mark messages addressed to current user as read
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE (id = ? OR parent_id = ?) AND receiver_id = ?")
        ->execute([$threadId, $threadId, $uid]);

    $msgStmt = $pdo->prepare("
        SELECT m.*, u.full_name AS sender_name, u.role AS sender_role
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.id = ? OR m.parent_id = ?
        ORDER BY m.created_at ASC, m.id ASC
    ");
    $msgStmt->execute([$threadId, $threadId]);

    echo json_encode([
        'success' => true,
        'root' => $root,
        'messages' => $msgStmt->fetchAll()
    ]);
    exit;
}

if ($action === 'get_contacts') {
    if ($role === 'admin') {
        $stmt = $pdo->query("
            SELECT u.id, u.full_name, u.role, u.student_id_number, b.block_name
            FROM users u
            LEFT JOIN blocks b ON u.block_id = b.id
            WHERE u.id != {$uid} AND u.status = 'active'
            ORDER BY FIELD(u.role, 'instructor', 'student'), u.full_name ASC
        ");
        echo json_encode(['success' => true, 'contacts' => $stmt->fetchAll()]);
        exit;
    } elseif ($role === 'instructor') {
        $blockIds = Auth::instructorBlockIds($uid);
        if (!empty($blockIds)) {
            $in = implode(',', array_fill(0, count($blockIds), '?'));
            $stmt = $pdo->prepare("
                SELECT u.id, u.full_name, u.role, u.student_id_number, b.block_name
                FROM users u
                LEFT JOIN blocks b ON u.block_id = b.id
                WHERE u.status = 'active' AND (u.role = 'admin' OR (u.role = 'student' AND u.block_id IN ($in)))
                ORDER BY FIELD(u.role, 'admin', 'student'), u.full_name ASC
            ");
            $stmt->execute($blockIds);
        } else {
            $stmt = $pdo->query("SELECT id, full_name, role, student_id_number, NULL AS block_name FROM users WHERE role = 'admin' AND status = 'active'");
        }
        echo json_encode(['success' => true, 'contacts' => $stmt->fetchAll()]);
        exit;
    } elseif ($role === 'student') {
        $studentBlockId = (int)($user['block_id'] ?? 0);
        // Student to Instructor communication only: prioritize assigned block instructor first, then other active NSTP instructors
        $stmt = $pdo->prepare("
            SELECT u.id, u.full_name, u.role,
                   GROUP_CONCAT(DISTINCT b.block_name ORDER BY b.block_name SEPARATOR ', ') AS block_name,
                   MAX(CASE WHEN b.id = ? THEN 1 ELSE 0 END) AS is_my_instructor
            FROM users u
            LEFT JOIN blocks b ON b.instructor_id = u.id
            WHERE u.role = 'instructor' AND u.status = 'active'
            GROUP BY u.id, u.full_name, u.role
            ORDER BY is_my_instructor DESC, u.full_name ASC
        ");
        $stmt->execute([$studentBlockId]);
        echo json_encode(['success' => true, 'contacts' => $stmt->fetchAll()]);
        exit;
    }
    echo json_encode(['success' => true, 'contacts' => []]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();

if ($action === 'compose') {
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');

    if ($receiverId <= 0 || $subject === '' || $body === '') {
        echo json_encode(['success' => false, 'message' => 'Recipient, subject, and message are required.']);
        exit;
    }

    if ($role === 'student') {
        // Enforce student-to-instructor communication only
        $chkStmt = $pdo->prepare("SELECT role FROM users WHERE id = ? AND status = 'active' LIMIT 1");
        $chkStmt->execute([$receiverId]);
        $targetRole = $chkStmt->fetchColumn();
        if ($targetRole !== 'instructor') {
            echo json_encode(['success' => false, 'message' => 'Students can only send messages to NSTP Instructors.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, subject, body, is_read, parent_id)
        VALUES (?, ?, ?, ?, 0, NULL)
    ");
    $stmt->execute([$uid, $receiverId, $subject, $body]);
    $newThreadId = (int)$pdo->lastInsertId();

    echo json_encode(['success' => true, 'thread_id' => $newThreadId, 'message' => 'Message sent successfully.']);
    exit;
}

if ($action === 'reply') {
    $threadId = (int)($_POST['thread_id'] ?? 0);
    $body = trim($_POST['body'] ?? '');

    if ($threadId <= 0 || $body === '') {
        echo json_encode(['success' => false, 'message' => 'Message body is required.']);
        exit;
    }

    $rootStmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND parent_id IS NULL");
    $rootStmt->execute([$threadId]);
    $root = $rootStmt->fetch();
    if (!$root) {
        echo json_encode(['success' => false, 'message' => 'Thread not found.']);
        exit;
    }

    $receiverId = ((int)$root['sender_id'] === $uid) ? (int)$root['receiver_id'] : (int)$root['sender_id'];
    $subject = 'Re: ' . preg_replace('/^Re:\s*/i', '', $root['subject']);

    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, subject, body, is_read, parent_id)
        VALUES (?, ?, ?, ?, 0, ?)
    ");
    $stmt->execute([$uid, $receiverId, $subject, $body, $threadId]);

    echo json_encode(['success' => true, 'message' => 'Reply sent.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
