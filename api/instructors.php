<?php
/**
 * SEAIT NSTP - Admin Instructors Management API
 * Supports Add Instructor (with multi-block assignment), Edit (with block reassignment & schedule adjustment), and Delete
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$admin = Auth::requireApiRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();
$pdo = Database::getConnection();
$action = $_POST['action'] ?? '';

function normalizeInstScheduleKey(string $sched): string {
    return strtolower(preg_replace('/\s+/', ' ', trim($sched)));
}

function validateNoDuplicateSchedulesForBlocks(PDO $pdo, array $blockIds, array $overrideSchedules = []): ?string {
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $blockIds), fn($v) => $v > 0)));
    if (count($cleanIds) <= 1) {
        return null;
    }
    $in = implode(',', array_fill(0, count($cleanIds), '?'));
    $stmt = $pdo->prepare("SELECT id, block_name, schedule FROM blocks WHERE id IN ($in)");
    $stmt->execute($cleanIds);
    $seen = [];
    foreach ($stmt->fetchAll() as $b) {
        $bid = (int)$b['id'];
        $schedText = isset($overrideSchedules[$bid]) && trim((string)$overrideSchedules[$bid]) !== ''
            ? trim((string)$overrideSchedules[$bid])
            : trim((string)$b['schedule']);
        $norm = normalizeInstScheduleKey($schedText);
        if ($norm === '' || $norm === 'tba') {
            continue;
        }
        if (isset($seen[$norm])) {
            return "Schedule Conflict: Blocks {$seen[$norm]} and {$b['block_name']} have the same schedule ('{$schedText}'). An instructor cannot handle multiple blocks with duplicate schedules.";
        }
        $seen[$norm] = $b['block_name'];
    }
    return null;
}

try {
    if ($action === 'add') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $blockIds = isset($_POST['block_ids']) && is_array($_POST['block_ids']) ? array_map('intval', $_POST['block_ids']) : [];

        if ($fullName === '' || $username === '' || $password === '') {
            echo json_encode(['success' => false, 'message' => 'Full name, username, and password are required.']);
            exit;
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
            exit;
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $chk->execute([$username]);
        if ((int)$chk->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists.']);
            exit;
        }

        $schedErr = validateNoDuplicateSchedulesForBlocks($pdo, $blockIds);
        if ($schedErr !== null) {
            echo json_encode(['success' => false, 'message' => $schedErr]);
            exit;
        }

        $pdo->beginTransaction();
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (role, full_name, username, password_hash, email, phone, status, must_change_password)
            VALUES ('instructor', ?, ?, ?, ?, ?, 'active', 0)
        ");
        $stmt->execute([$fullName, $username, $passwordHash, $email ?: null, $phone ?: null]);
        $instructorId = (int)$pdo->lastInsertId();

        if (!empty($blockIds)) {
            $updBlock = $pdo->prepare("UPDATE blocks SET instructor_id = ? WHERE id = ?");
            $insMap = $pdo->prepare("INSERT IGNORE INTO instructor_blocks (instructor_id, block_id) VALUES (?, ?)");
            foreach ($blockIds as $bid) {
                if ($bid > 0) {
                    $pdo->prepare("DELETE FROM instructor_blocks WHERE block_id = ?")->execute([$bid]);
                    $updBlock->execute([$instructorId, $bid]);
                    $insMap->execute([$instructorId, $bid]);
                }
            }
        }

        $pdo->commit();
        Database::logAudit((int)$admin['id'], 'Add Instructor', "Added instructor {$fullName} (@{$username}) with " . count($blockIds) . " block(s)");
        echo json_encode(['success' => true, 'message' => "Instructor {$fullName} added successfully."]);
        exit;
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $blockIds = isset($_POST['block_ids']) && is_array($_POST['block_ids']) ? array_map('intval', $_POST['block_ids']) : [];
        $schedules = isset($_POST['block_schedules']) && is_array($_POST['block_schedules']) ? $_POST['block_schedules'] : [];
        $rooms = isset($_POST['block_rooms']) && is_array($_POST['block_rooms']) ? $_POST['block_rooms'] : [];

        if ($id <= 0 || $fullName === '' || $username === '') {
            echo json_encode(['success' => false, 'message' => 'Instructor ID, full name, and username are required.']);
            exit;
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
        $chk->execute([$username, $id]);
        if ((int)$chk->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Username is already taken by another user.']);
            exit;
        }

        $schedErr = validateNoDuplicateSchedulesForBlocks($pdo, $blockIds, $schedules);
        if ($schedErr !== null) {
            echo json_encode(['success' => false, 'message' => $schedErr]);
            exit;
        }

        $pdo->beginTransaction();

        if ($password !== '') {
            if (strlen($password) < 6) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, status = ?, password_hash = ? WHERE id = ? AND role = 'instructor'");
            $stmt->execute([$fullName, $username, $email ?: null, $phone ?: null, $status, $hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, status = ? WHERE id = ? AND role = 'instructor'");
            $stmt->execute([$fullName, $username, $email ?: null, $phone ?: null, $status, $id]);
        }

        // Unassign previous blocks handled by this instructor
        $pdo->prepare("UPDATE blocks SET instructor_id = NULL WHERE instructor_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM instructor_blocks WHERE instructor_id = ?")->execute([$id]);

        // Reassign selected blocks and update their schedules if provided
        if (!empty($blockIds)) {
            $updBlock = $pdo->prepare("UPDATE blocks SET instructor_id = ? WHERE id = ?");
            $insMap = $pdo->prepare("INSERT IGNORE INTO instructor_blocks (instructor_id, block_id) VALUES (?, ?)");
            foreach ($blockIds as $bid) {
                if ($bid > 0) {
                    $pdo->prepare("DELETE FROM instructor_blocks WHERE block_id = ?")->execute([$bid]);
                    $updBlock->execute([$id, $bid]);
                    $insMap->execute([$id, $bid]);
                }
            }
        }

        foreach ($schedules as $bid => $schedText) {
            $bidInt = (int)$bid;
            $schedClean = trim((string)$schedText);
            $roomClean = isset($rooms[$bid]) ? trim((string)$rooms[$bid]) : null;
            if ($bidInt > 0 && $schedClean !== '') {
                if ($roomClean !== null && $roomClean !== '') {
                    $pdo->prepare("UPDATE blocks SET schedule = ?, room = ? WHERE id = ?")->execute([$schedClean, $roomClean, $bidInt]);
                } else {
                    $pdo->prepare("UPDATE blocks SET schedule = ? WHERE id = ?")->execute([$schedClean, $bidInt]);
                }
            }
        }

        $pdo->commit();
        Database::logAudit((int)$admin['id'], 'Edit Instructor', "Updated instructor {$fullName} (@{$username}), blocks: " . implode(',', $blockIds));
        echo json_encode(['success' => true, 'message' => "Instructor {$fullName} updated successfully."]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid instructor ID.']);
            exit;
        }

        $instStmt = $pdo->prepare("SELECT full_name, username FROM users WHERE id = ? AND role = 'instructor'");
        $instStmt->execute([$id]);
        $inst = $instStmt->fetch();
        if (!$inst) {
            echo json_encode(['success' => false, 'message' => 'Instructor not found.']);
            exit;
        }

        // Ensure attendance.student_id index & fk_att_student are intact so DELETE FROM users succeeds
        try {
            $attIdx = $pdo->query("SHOW INDEX FROM `attendance` WHERE Column_name = 'student_id' AND Seq_in_index = 1")->fetchAll();
            if (empty($attIdx)) {
                $pdo->exec("ALTER TABLE `attendance` ADD INDEX `idx_att_student` (`student_id`)");
                $pdo->exec("ALTER TABLE `attendance` DROP FOREIGN KEY `fk_att_student`");
                $pdo->exec("ALTER TABLE `attendance` ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
            }
        } catch (Exception $ignore) {
            // Best-effort schema guard
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE blocks SET instructor_id = NULL WHERE instructor_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM instructor_blocks WHERE instructor_id = ?")->execute([$id]);
        $pdo->prepare("UPDATE student_profiles SET registered_by = NULL WHERE registered_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE attendance SET marked_by = NULL WHERE marked_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE activities SET created_by = NULL WHERE created_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE quizzes SET created_by = NULL WHERE created_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE requirements SET created_by = NULL WHERE created_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE student_requirements SET verified_by = NULL WHERE verified_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE service_hours SET recorded_by = NULL WHERE recorded_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE resource_categories SET created_by = NULL WHERE created_by = ?")->execute([$id]);
        $pdo->prepare("UPDATE audit_logs SET user_id = NULL WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM learning_resources WHERE uploaded_by = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM activity_documents WHERE uploaded_by = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM community_activities WHERE created_by = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM notification_reads WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM notification_comments WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$id, $id]);
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'instructor'")->execute([$id]);
        $pdo->commit();

        Database::logAudit((int)$admin['id'], 'Delete Instructor', "Deleted instructor {$inst['full_name']} (@{$inst['username']}) and unassigned blocks");
        echo json_encode(['success' => true, 'message' => "Instructor {$inst['full_name']} deleted and their blocks are now unassigned."]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
