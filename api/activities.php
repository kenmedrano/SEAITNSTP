<?php
/**
 * SEAIT NSTP - Activities & Submissions API (Instructor & Student)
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

if (in_array($role, ['instructor', 'admin'], true)) {
    $allowedBlocks = ($role === 'instructor')
        ? Auth::instructorBlockIds($uid)
        : array_map('intval', $pdo->query("SELECT id FROM blocks")->fetchAll(PDO::FETCH_COLUMN));

    if ($action === 'create_activity') {
        $targetBlocks = [];
        if (!empty($_POST['block_ids']) && is_array($_POST['block_ids'])) {
            foreach ($_POST['block_ids'] as $bid) {
                if ($bid === 'all') {
                    $targetBlocks = $allowedBlocks;
                    break;
                }
                $bInt = (int)$bid;
                if (in_array($bInt, $allowedBlocks, true)) {
                    $targetBlocks[] = $bInt;
                }
            }
        } elseif (!empty($_POST['block_id'])) {
            if ($_POST['block_id'] === 'all') {
                $targetBlocks = $allowedBlocks;
            } else {
                $bInt = (int)$_POST['block_id'];
                if (in_array($bInt, $allowedBlocks, true)) {
                    $targetBlocks[] = $bInt;
                }
            }
        }
        $targetBlocks = array_values(array_unique($targetBlocks));

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $dueDate = trim($_POST['due_date'] ?? '');
        $maxScore = max(1, (int)($_POST['max_score'] ?? 100));

        if (empty($targetBlocks) || $title === '' || $description === '' || $dueDate === '') {
            echo json_encode(['success' => false, 'message' => 'Please complete all activity fields and select at least one assigned block.']);
            exit;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO activities (block_id, title, description, max_score, due_date, created_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        foreach ($targetBlocks as $blockId) {
            $stmt->execute([$blockId, $title, $description, $maxScore, $dueDate, $uid]);
        }
        $pdo->commit();

        $bCount = count($targetBlocks);
        Database::logAudit($uid, 'Create Activity', "Created activity '{$title}' for {$bCount} block(s)");
        echo json_encode(['success' => true, 'message' => "Assignment '{$title}' published to {$bCount} block(s) successfully."]);
        exit;
    }

    if ($action === 'grade_submission') {
        $subId = (int)($_POST['submission_id'] ?? 0);
        $score = (float)($_POST['score'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');

        $stmt = $pdo->prepare("
            UPDATE activity_submissions
            SET score = ?, feedback = ?, status = 'graded'
            WHERE id = ?
        ");
        $stmt->execute([$score, $feedback ?: null, $subId]);
        echo json_encode(['success' => true, 'message' => 'Submission graded successfully.']);
        exit;
    }

    if ($action === 'delete_activity') {
        $actId = (int)($_POST['id'] ?? ($_POST['activity_id'] ?? 0));
        $chk = $pdo->prepare("SELECT * FROM activities WHERE id = ? LIMIT 1");
        $chk->execute([$actId]);
        $act = $chk->fetch();
        if (!$act) {
            echo json_encode(['success' => false, 'message' => 'Assignment not found.']);
            exit;
        }
        if ($role === 'instructor' && (int)$act['created_by'] !== $uid && !in_array((int)$act['block_id'], $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized deletion.']);
            exit;
        }

        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM activity_submissions WHERE activity_id = ?")->execute([$actId]);
        $pdo->prepare("DELETE FROM requirements WHERE requirement_type = 'activity' AND linked_id = ?")->execute([$actId]);
        $pdo->prepare("DELETE FROM activities WHERE id = ?")->execute([$actId]);
        $pdo->commit();

        Database::logAudit($uid, 'Delete Activity', "Deleted assignment #{$actId} ('{$act['title']}')");
        echo json_encode(['success' => true, 'message' => 'Assignment deleted successfully.']);
        exit;
    }
}

if ($role === 'student' && $action === 'submit_activity') {
    $activityId = (int)($_POST['activity_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');

    if ($activityId <= 0 || $content === '') {
        echo json_encode(['success' => false, 'message' => 'Please enter your activity submission response.']);
        exit;
    }

    // Verify activity belongs to student's block
    $chk = $pdo->prepare("SELECT id FROM activities WHERE id = ? AND block_id = ?");
    $chk->execute([$activityId, (int)$user['block_id']]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Activity not found for your block.']);
        exit;
    }

    $filePath = null;
    if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['attachment']['tmp_name'];
        $size = (int)$_FILES['attachment']['size'];
        if ($size <= 5 * 1024 * 1024) {
            $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'txt'], true)) {
                $fname = 'sub_' . $uid . '_' . $activityId . '_' . time() . '.' . $ext;
                $destDir = __DIR__ . '/../uploads/submissions';
                if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                if (move_uploaded_file($tmpPath, $destDir . '/' . $fname)) {
                    $filePath = 'uploads/submissions/' . $fname;
                }
            }
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO activity_submissions (activity_id, student_id, content, file_path, status, submitted_at)
        VALUES (?, ?, ?, ?, 'submitted', NOW())
        ON DUPLICATE KEY UPDATE content = VALUES(content), file_path = COALESCE(VALUES(file_path), file_path), submitted_at = NOW()
    ");
    $stmt->execute([$activityId, $uid, $content, $filePath]);

    echo json_encode(['success' => true, 'message' => 'Activity submitted successfully!']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
