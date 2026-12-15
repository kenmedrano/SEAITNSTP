<?php
/**
 * SEAIT NSTP - Admin Blocks Management API
 * Supports Add Block (auto-names {COURSE}-{BLOCK_NO}), Edit (change instructor/schedule/room), and Delete (unassigns students safely)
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

function normalizeScheduleKey(string $sched): string {
    return strtolower(preg_replace('/\s+/', ' ', trim($sched)));
}

/**
 * Reads a schedule string such as "Saturday · 08:00 AM - 11:00 AM" (or an older
 * date-based value) into a comparable day + minute-range slot.
 */
function scheduleSlot(string $sched): ?array {
    $text = trim($sched);
    if ($text === '') {
        return null;
    }

    $day = null;
    $weekdays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    if (preg_match('/\b(sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tues|tue|wed|thurs|thur|thu|fri|sat)\b/i', $text, $m)) {
        $needle = strtolower(substr($m[1], 0, 3));
        foreach ($weekdays as $weekday) {
            if (strpos($weekday, $needle) === 0) {
                $day = $weekday;
                break;
            }
        }
    }

    $times = [];
    if (preg_match_all('/(\d{1,2}):(\d{2})\s*([ap])m/i', $text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $hours = ((int)$match[1]) % 12;
            if (strtolower($match[3]) === 'p') {
                $hours += 12;
            }
            $times[] = ($hours * 60) + (int)$match[2];
        }
    }

    if ($day === null && empty($times)) {
        return null;
    }

    return [
        'day' => $day,
        'start' => $times[0] ?? null,
        'end' => $times[1] ?? null,
    ];
}

function schedulesOverlap(array $a, array $b): bool {
    if (empty($a['day']) || empty($b['day']) || $a['day'] !== $b['day']) {
        return false;
    }
    if ($a['start'] === null || $b['start'] === null) {
        return false;
    }
    $aEnd = $a['end'] === null ? $a['start'] + 1 : $a['end'];
    $bEnd = $b['end'] === null ? $b['start'] + 1 : $b['end'];
    return $a['start'] < $bEnd && $b['start'] < $aEnd;
}

function findInstructorScheduleConflict(PDO $pdo, int $instructorId, string $schedule, int $excludeBlockId = 0): ?array {
    $norm = normalizeScheduleKey($schedule);
    if ($instructorId <= 0 || $norm === '' || $norm === 'tba') {
        return null;
    }

    $newSlot = scheduleSlot($schedule);
    $stmt = $pdo->prepare("
        SELECT DISTINCT b.id, b.block_name, b.schedule, u.full_name AS instructor_name
        FROM blocks b
        LEFT JOIN instructor_blocks ib ON ib.block_id = b.id
        LEFT JOIN users u ON u.id = ?
        WHERE (b.instructor_id = ? OR ib.instructor_id = ?)
          AND b.id != ?
    ");
    $stmt->execute([$instructorId, $instructorId, $instructorId, $excludeBlockId]);
    foreach ($stmt->fetchAll() as $row) {
        $existing = (string)$row['schedule'];
        if (normalizeScheduleKey($existing) === $norm) {
            return $row;
        }
        if ($newSlot !== null) {
            $existingSlot = scheduleSlot($existing);
            if ($existingSlot !== null && schedulesOverlap($newSlot, $existingSlot)) {
                return $row;
            }
        }
    }
    return null;
}

try {
    if ($action === 'add') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $rawBlockNum = trim($_POST['block_number'] ?? '');
        $instructorId = !empty($_POST['instructor_id']) ? (int)$_POST['instructor_id'] : null;
        $component = in_array($_POST['component'] ?? '', ['CWTS', 'LTS', 'ROTC'], true) ? $_POST['component'] : 'CWTS';
        $schedule = trim($_POST['schedule'] ?? 'TBA') ?: 'TBA';
        $room = trim($_POST['room'] ?? 'TBA') ?: 'TBA';

        if ($courseId <= 0 || $rawBlockNum === '') {
            echo json_encode(['success' => false, 'message' => 'Course and Block Number are required.']);
            exit;
        }

        // Format block number (e.g. 1 -> 01)
        $cleanRaw = ltrim($rawBlockNum, '# ');
        $blockNumber = ctype_digit($cleanRaw) ? str_pad((string)((int)$cleanRaw), 2, '0', STR_PAD_LEFT) : strtoupper($cleanRaw);

        $cStmt = $pdo->prepare("SELECT code, name, component_default FROM courses WHERE id = ?");
        $cStmt->execute([$courseId]);
        $course = $cStmt->fetch();
        if (!$course) {
            echo json_encode(['success' => false, 'message' => 'Selected course does not exist.']);
            exit;
        }

        $blockName = strtoupper($course['code']) . '-' . $blockNumber;

        // Check duplicate block number per course (normalizing 1 vs 01)
        $existingStmt = $pdo->prepare("SELECT block_name, block_number FROM blocks WHERE course_id = ? OR block_name = ?");
        $existingStmt->execute([$courseId, $blockName]);
        foreach ($existingStmt->fetchAll() as $ex) {
            $exNum = trim((string)$ex['block_number']);
            $sameNumeric = ctype_digit($cleanRaw) && ctype_digit($exNum) && ((int)$cleanRaw === (int)$exNum);
            $sameString = strcasecmp($exNum, $blockNumber) === 0 || strcasecmp((string)$ex['block_name'], $blockName) === 0;
            if ($sameNumeric || $sameString) {
                echo json_encode([
                    'success' => false,
                    'message' => "Duplicate Block Number: Block {$ex['block_name']} (Block #{$ex['block_number']}) already exists for {$course['code']}. Duplicate block numbers per course are not allowed."
                ]);
                exit;
            }
        }

        // Forbid duplicate schedule for the assigned instructor
        if ($instructorId) {
            $conflict = findInstructorScheduleConflict($pdo, $instructorId, $schedule, 0);
            if ($conflict) {
                echo json_encode([
                    'success' => false,
                    'message' => "Schedule Conflict: {$conflict['instructor_name']} already handles {$conflict['block_name']} during '{$conflict['schedule']}'. Pick another day or time."
                ]);
                exit;
            }
        }

        $pdo->beginTransaction();
        $ins = $pdo->prepare("
            INSERT INTO blocks (course_id, block_number, block_name, component, instructor_id, schedule, room, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $ins->execute([$courseId, $blockNumber, $blockName, $component, $instructorId, $schedule, $room]);
        $blockId = (int)$pdo->lastInsertId();

        if ($instructorId) {
            $pdo->prepare("INSERT IGNORE INTO instructor_blocks (instructor_id, block_id) VALUES (?, ?)")
                ->execute([$instructorId, $blockId]);
        }

        $pdo->commit();
        Database::logAudit((int)$admin['id'], 'Add Block', "Created block {$blockName} ({$schedule})");
        echo json_encode(['success' => true, 'message' => "Block {$blockName} created successfully."]);
        exit;
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $instructorId = !empty($_POST['instructor_id']) ? (int)$_POST['instructor_id'] : null;
        $schedule = trim($_POST['schedule'] ?? 'TBA') ?: 'TBA';
        $room = trim($_POST['room'] ?? 'TBA') ?: 'TBA';
        $component = in_array($_POST['component'] ?? '', ['CWTS', 'LTS', 'ROTC'], true) ? $_POST['component'] : 'CWTS';
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid block ID.']);
            exit;
        }

        $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id = ?");
        $bStmt->execute([$id]);
        $block = $bStmt->fetch();
        if (!$block) {
            echo json_encode(['success' => false, 'message' => 'Block not found.']);
            exit;
        }

        // Forbid duplicate schedule for the assigned instructor
        if ($instructorId) {
            $conflict = findInstructorScheduleConflict($pdo, $instructorId, $schedule, $id);
            if ($conflict) {
                echo json_encode([
                    'success' => false,
                    'message' => "Schedule Conflict: {$conflict['instructor_name']} already handles {$conflict['block_name']} during '{$conflict['schedule']}'. Pick another day or time."
                ]);
                exit;
            }
        }

        $pdo->beginTransaction();
        $upd = $pdo->prepare("
            UPDATE blocks
            SET instructor_id = ?, schedule = ?, room = ?, component = ?, status = ?
            WHERE id = ?
        ");
        $upd->execute([$instructorId, $schedule, $room, $component, $status, $id]);

        $pdo->prepare("DELETE FROM instructor_blocks WHERE block_id = ?")->execute([$id]);
        if ($instructorId) {
            $pdo->prepare("INSERT IGNORE INTO instructor_blocks (instructor_id, block_id) VALUES (?, ?)")
                ->execute([$instructorId, $id]);
        }

        $pdo->commit();
        Database::logAudit((int)$admin['id'], 'Edit Block', "Updated block {$block['block_name']} (Instructor ID: " . ($instructorId ?: 'None') . ", Schedule: {$schedule})");
        echo json_encode(['success' => true, 'message' => "Block {$block['block_name']} updated successfully."]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid block ID.']);
            exit;
        }

        $bStmt = $pdo->prepare("SELECT block_name FROM blocks WHERE id = ?");
        $bStmt->execute([$id]);
        $block = $bStmt->fetch();
        if (!$block) {
            echo json_encode(['success' => false, 'message' => 'Block not found.']);
            exit;
        }

        $pdo->beginTransaction();
        // Unassign enrolled students (never delete users) and clean up dependent references safely
        $pdo->prepare("UPDATE users SET block_id = NULL WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("UPDATE student_profiles SET block_id = NULL WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("UPDATE notifications SET target_block_id = NULL WHERE target_block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM instructor_blocks WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM attendance WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM learning_resources WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM community_activities WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM requirements WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM activities WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM quizzes WHERE block_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM blocks WHERE id = ?")->execute([$id]);
        $pdo->commit();

        Database::logAudit((int)$admin['id'], 'Delete Block', "Deleted block {$block['block_name']}; enrolled students set to unassigned");
        echo json_encode(['success' => true, 'message' => "Block {$block['block_name']} deleted. Enrolled students are now unassigned."]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
