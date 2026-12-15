<?php
/**
 * SEAIT NSTP – Community Activities & Activity Documents API (§4.2)
 * Handles creating, editing, completing, cancelling, archiving, and deleting
 * scheduled community activities, plus multi-file document/photo uploads
 * (strict extension + MIME validation <= 10 MB), permission-checked downloads,
 * and CSV summary export.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$pdo = Database::getConnection();

// 1. GET: Download Activity Document
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'download_doc') {
    $user = Auth::requireRole(['admin', 'instructor', 'student']);
    $uid = (int)$user['id'];
    $role = $user['role'];
    $docId = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT ad.*, ca.block_id, ca.created_by AS act_creator
        FROM activity_documents ad
        JOIN community_activities ca ON ad.activity_id = ca.id
        WHERE ad.id = ?
        LIMIT 1
    ");
    $stmt->execute([$docId]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        die('Activity document not found.');
    }

    if ($role === 'student') {
        $stuBlock = (int)($user['block_id'] ?? 0);
        if ((int)$doc['visible_to_students'] !== 1) {
            http_response_code(403);
            die('This document is restricted to instructors and administrators.');
        }
        if ($doc['block_id'] !== null && (int)$doc['block_id'] !== $stuBlock) {
            http_response_code(403);
            die('Access denied to this block document.');
        }
    } elseif ($role === 'instructor') {
        $myBlocks = Auth::instructorBlockIds($uid);
        $allowed = ((int)$doc['uploaded_by'] === $uid)
            || ((int)$doc['act_creator'] === $uid)
            || ($doc['block_id'] === null)
            || in_array((int)$doc['block_id'], $myBlocks, true);
        if (!$allowed) {
            http_response_code(403);
            die('Access denied.');
        }
    }

    $absPath = realpath(__DIR__ . '/../' . ltrim($doc['file_path'], '/\\'));
    $projectRoot = realpath(__DIR__ . '/..');
    if (!$absPath || !$projectRoot || strpos($absPath, $projectRoot) !== 0 || !is_file($absPath)) {
        http_response_code(404);
        die('Document file is missing on server.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $absPath) : 'application/octet-stream';
    if ($finfo) {
        finfo_close($finfo);
    }

    $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['file_name'] ?: basename($absPath));
    header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($absPath));
    readfile($absPath);
    exit;
}

// 2. GET: Export Community Activities Summary CSV
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
    $user = Auth::requireRole(['admin', 'instructor']);
    $uid = (int)$user['id'];
    $role = $user['role'];

    $sql = "
        SELECT ca.*, b.block_name, u.full_name AS instructor_name,
               (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Present') AS present_count,
               (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Late') AS late_count,
               (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Absent') AS absent_count,
               (SELECT COUNT(*) FROM activity_documents ad WHERE ad.activity_id = ca.id) AS doc_count
        FROM community_activities ca
        LEFT JOIN blocks b ON ca.block_id = b.id
        LEFT JOIN users u ON ca.created_by = u.id
        WHERE 1=1
    ";
    $params = [];
    if ($role === 'instructor') {
        $blockIds = Auth::instructorBlockIds($uid);
        if (!empty($blockIds)) {
            $sql .= " AND (ca.created_by = ? OR ca.block_id IS NULL OR ca.block_id IN (" . implode(',', array_map('intval', $blockIds)) . "))";
            $params[] = $uid;
        } else {
            $sql .= " AND ca.created_by = ?";
            $params[] = $uid;
        }
    }
    $sql .= " ORDER BY ca.activity_date DESC, ca.time_start DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $attended = (int)$r['present_count'] + (int)$r['late_count'];
        $rows[] = [
            $r['id'],
            $r['title'],
            ComplianceHelper::activityTypeLabel($r['activity_type']),
            $r['block_name'] ?: 'All Blocks',
            $r['venue'],
            $r['activity_date'],
            date('h:i A', strtotime($r['time_start'])) . ' - ' . date('h:i A', strtotime($r['time_end'])),
            $r['service_hours'],
            strtoupper($r['status']),
            $attended,
            (int)$r['late_count'],
            (int)$r['absent_count'],
            (int)$r['doc_count'],
            $r['instructor_name'] ?: 'NSTP Office'
        ];
    }

    ComplianceHelper::outputCsv('seait_nstp_community_activities.csv', [
        'ID', 'Activity Title', 'Type', 'Block', 'Venue', 'Date', 'Time', 'Service Hours',
        'Status', 'Attended (Present+Late)', 'Late', 'Absent', 'Archived Documents', 'Created By'
    ], $rows);
}

header('Content-Type: application/json');
$user = Auth::requireApiRole(['admin', 'instructor']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();
$uid = (int)$user['id'];
$role = $user['role'];
$action = $_POST['action'] ?? '';
$allowedBlocks = ($role === 'instructor') ? Auth::instructorBlockIds($uid) : [];

function computeHoursFromRange(string $start, string $end): float {
    $s = strtotime("2026-01-01 {$start}");
    $e = strtotime("2026-01-01 {$end}");
    if (!$s || !$e || $e <= $s) {
        return 4.0;
    }
    return max(0.5, round(($e - $s) / 3600, 2));
}

// 3. CREATE COMMUNITY ACTIVITY
if ($action === 'create_activity') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $activityType = $_POST['activity_type'] ?? 'outreach_program';
    $activityDate = trim($_POST['activity_date'] ?? date('Y-m-d'));
    $timeStart = trim($_POST['time_start'] ?? '08:00');
    $timeEnd = trim($_POST['time_end'] ?? '12:00');
    $graceMinutes = max(0, (int)($_POST['grace_minutes'] ?? 15));
    $rawHours = $_POST['service_hours'] ?? '';
    $serviceHours = ($rawHours !== '' && (float)$rawHours > 0)
        ? round((float)$rawHours, 2)
        : computeHoursFromRange($timeStart, $timeEnd);
    $status = in_array($_POST['status'] ?? '', ['scheduled', 'ongoing', 'completed', 'cancelled'], true)
        ? $_POST['status']
        : 'scheduled';

    $validTypes = ['outreach_program', 'literacy_activity', 'drill', 'seminar', 'community_engagement', 'other'];
    if (!in_array($activityType, $validTypes, true)) {
        $activityType = 'outreach_program';
    }

    if ($title === '' || $venue === '' || $activityDate === '') {
        echo json_encode(['success' => false, 'message' => 'Title, venue, and activity date are required.']);
        exit;
    }

    $targetBlocks = [];
    if (!empty($_POST['block_ids']) && is_array($_POST['block_ids'])) {
        foreach ($_POST['block_ids'] as $bid) {
            if ($bid === 'all') {
                $targetBlocks = ($role === 'instructor') ? $allowedBlocks : [null];
                break;
            }
            $bInt = (int)$bid;
            if ($role === 'admin' || in_array($bInt, $allowedBlocks, true)) {
                $targetBlocks[] = $bInt;
            }
        }
        $targetBlocks = array_values(array_unique($targetBlocks));
    } else {
        $rawBlock = $_POST['block_id'] ?? '';
        $blockId = ($rawBlock === '' || $rawBlock === 'all' || (int)$rawBlock === 0) ? null : (int)$rawBlock;
        if ($role === 'instructor' && $blockId !== null && !in_array($blockId, $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'You can only schedule activities for your own blocks.']);
            exit;
        }
        $targetBlocks = [$blockId];
    }

    if (empty($targetBlocks)) {
        echo json_encode(['success' => false, 'message' => 'Please select at least one assigned block.']);
        exit;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO community_activities
            (block_id, created_by, activity_type, title, description, venue, activity_date, time_start, time_end, grace_minutes, service_hours, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $lastActId = 0;
    foreach ($targetBlocks as $bId) {
        $stmt->execute([
            $bId,
            $uid,
            $activityType,
            $title,
            $description ?: null,
            $venue,
            $activityDate,
            $timeStart,
            $timeEnd,
            $graceMinutes,
            $serviceHours,
            $status
        ]);
        $lastActId = (int)$pdo->lastInsertId();
    }
    $pdo->commit();

    $bCount = count($targetBlocks);
    Database::logAudit($uid, 'Create Community Activity', "Scheduled '{$title}' ({$activityType}) on {$activityDate} for {$bCount} block(s)");
    echo json_encode([
        'success' => true,
        'id' => $lastActId,
        'message' => $bCount > 1
            ? "Community activity scheduled for {$bCount} block(s) successfully."
            : 'Community activity scheduled successfully.'
    ]);
    exit;
}

// 4. EDIT COMMUNITY ACTIVITY
if ($action === 'edit_activity') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM community_activities WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $act = $chk->fetch();

    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Activity not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$act['created_by'] !== $uid && !in_array((int)$act['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized activity edit.']);
        exit;
    }

    $title = trim($_POST['title'] ?? $act['title']);
    $description = trim($_POST['description'] ?? '');
    $venue = trim($_POST['venue'] ?? $act['venue']);
    $activityType = $_POST['activity_type'] ?? $act['activity_type'];
    $activityDate = trim($_POST['activity_date'] ?? $act['activity_date']);
    $timeStart = trim($_POST['time_start'] ?? $act['time_start']);
    $timeEnd = trim($_POST['time_end'] ?? $act['time_end']);
    $graceMinutes = max(0, (int)($_POST['grace_minutes'] ?? $act['grace_minutes']));
    $rawHours = $_POST['service_hours'] ?? '';
    $serviceHours = ($rawHours !== '' && (float)$rawHours > 0)
        ? round((float)$rawHours, 2)
        : computeHoursFromRange($timeStart, $timeEnd);
    $status = in_array($_POST['status'] ?? '', ['scheduled', 'ongoing', 'completed', 'cancelled'], true)
        ? $_POST['status']
        : $act['status'];
    $rawBlock = $_POST['block_id'] ?? '';
    $blockId = ($rawBlock === '' || $rawBlock === 'all' || (int)$rawBlock === 0) ? null : (int)$rawBlock;

    $stmt = $pdo->prepare("
        UPDATE community_activities
        SET block_id = ?, activity_type = ?, title = ?, description = ?, venue = ?,
            activity_date = ?, time_start = ?, time_end = ?, grace_minutes = ?, service_hours = ?, status = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $blockId,
        $activityType,
        $title,
        $description ?: null,
        $venue,
        $activityDate,
        $timeStart,
        $timeEnd,
        $graceMinutes,
        $serviceHours,
        $status,
        $id
    ]);

    Database::logAudit($uid, 'Edit Community Activity', "Updated activity #{$id} ('{$title}')");
    echo json_encode(['success' => true, 'message' => 'Community activity updated.']);
    exit;
}

// 5. CHANGE STATUS (complete / cancel / ongoing) + END-OF-ACTIVITY ABSENT & HOURS SYNC
if ($action === 'change_status') {
    $id = (int)($_POST['id'] ?? 0);
    $newStatus = $_POST['status'] ?? 'completed';
    if (!in_array($newStatus, ['scheduled', 'ongoing', 'completed', 'cancelled'], true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status.']);
        exit;
    }

    $chk = $pdo->prepare("SELECT * FROM community_activities WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $act = $chk->fetch();
    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Activity not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$act['created_by'] !== $uid && !in_array((int)$act['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized status change.']);
        exit;
    }

    $pdo->prepare("UPDATE community_activities SET status = ? WHERE id = ?")->execute([$newStatus, $id]);

    // When completed, mark unchecked-in students in that block as Absent and ensure attended students have service_hours
    if ($newStatus === 'completed' && !empty($act['block_id'])) {
        $bId = (int)$act['block_id'];
        $sStmt = $pdo->prepare("SELECT id FROM users WHERE role = 'student' AND block_id = ? AND status = 'active'");
        $sStmt->execute([$bId]);
        $studentIds = $sStmt->fetchAll(PDO::FETCH_COLUMN);

        $chkAtt = $pdo->prepare("SELECT id, status, time_in, time_out FROM attendance WHERE student_id = ? AND block_id = ? AND session_date = ? AND activity_id = ? LIMIT 1");
        $insAbsent = $pdo->prepare("INSERT INTO attendance (student_id, block_id, session_date, activity_id, status, scan_method, remarks, marked_by) VALUES (?, ?, ?, ?, 'Absent', 'manual', 'Auto-marked Absent on activity close', ?)");
        $chkSh = $pdo->prepare("SELECT id FROM service_hours WHERE student_id = ? AND community_activity_id = ? LIMIT 1");
        $insSh = $pdo->prepare("INSERT INTO service_hours (student_id, source, community_activity_id, hours, reason, recorded_by) VALUES (?, 'attendance', ?, ?, ?, ?)");

        foreach ($studentIds as $sid) {
            $sid = (int)$sid;
            $chkAtt->execute([$sid, $bId, $act['activity_date'], $id]);
            $attRow = $chkAtt->fetch();
            if (!$attRow) {
                $insAbsent->execute([$sid, $bId, $act['activity_date'], $id, $uid]);
            } elseif (in_array($attRow['status'], ['Present', 'Late'], true)) {
                $chkSh->execute([$sid, $id]);
                if (!$chkSh->fetchColumn()) {
                    $hrs = (float)$act['service_hours'];
                    if (!empty($attRow['time_in']) && !empty($attRow['time_out'])) {
                        $diffH = max(0.5, round((strtotime($attRow['time_out']) - strtotime($attRow['time_in'])) / 3600, 2));
                        $hrs = min($hrs, $diffH);
                    }
                    $insSh->execute([$sid, $id, $hrs, "Completed {$act['title']}", $uid]);
                }
            }
        }
    }

    Database::logAudit($uid, 'Change Community Activity Status', "Set activity #{$id} ('{$act['title']}') to {$newStatus}");
    echo json_encode(['success' => true, 'message' => "Activity marked as " . ucfirst($newStatus) . "."]);
    exit;
}

// 6. ARCHIVE / DELETE ACTIVITY
if ($action === 'toggle_archive') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT id, title, is_archived, created_by, block_id FROM community_activities WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $act = $chk->fetch();
    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Activity not found.']);
        exit;
    }
    $newArch = ((int)$act['is_archived'] === 1) ? 0 : 1;
    $pdo->prepare("UPDATE community_activities SET is_archived = ? WHERE id = ?")->execute([$newArch, $id]);
    Database::logAudit($uid, 'Archive Community Activity', ($newArch ? 'Archived' : 'Unarchived') . " activity #{$id} ('{$act['title']}')");
    echo json_encode(['success' => true, 'message' => $newArch ? 'Activity archived.' : 'Activity restored from archive.']);
    exit;
}

if ($action === 'delete_activity') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM community_activities WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $act = $chk->fetch();
    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Activity not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$act['created_by'] !== $uid && !in_array((int)$act['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'You can only delete activities for your assigned blocks.']);
        exit;
    }
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM activity_documents WHERE activity_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE service_hours SET community_activity_id = NULL WHERE community_activity_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE attendance SET activity_id = NULL WHERE activity_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM requirements WHERE requirement_type = 'community_activity' AND linked_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM community_activities WHERE id = ?")->execute([$id]);
    $pdo->commit();

    Database::logAudit($uid, 'Delete Community Activity', "Deleted activity #{$id} ('{$act['title']}')");
    echo json_encode(['success' => true, 'message' => 'Community activity deleted successfully.']);
    exit;
}

// 7. UPLOAD ACTIVITY DOCUMENTS (Supports multiple files at once)
if ($action === 'upload_documents') {
    $activityId = (int)($_POST['activity_id'] ?? 0);
    $docType = $_POST['doc_type'] ?? 'photo';
    $title = trim($_POST['title'] ?? '');
    $visible = isset($_POST['visible_to_students']) && (int)$_POST['visible_to_students'] === 1 ? 1 : 0;

    $validDocTypes = ['attendance_sheet', 'accomplishment_report', 'photo', 'certificate', 'other'];
    if (!in_array($docType, $validDocTypes, true)) {
        $docType = 'other';
    }

    $chk = $pdo->prepare("SELECT * FROM community_activities WHERE id = ? LIMIT 1");
    $chk->execute([$activityId]);
    $act = $chk->fetch();
    if (!$act) {
        echo json_encode(['success' => false, 'message' => 'Community activity not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$act['created_by'] !== $uid && !in_array((int)$act['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized upload for this activity.']);
        exit;
    }

    if (empty($_FILES['doc_files'])) {
        echo json_encode(['success' => false, 'message' => 'Please choose at least one document or photo (max 10 MB).']);
        exit;
    }

    $allowedMimeMap = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp']
    ];

    $targetDir = __DIR__ . '/../uploads/documents';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $files = $_FILES['doc_files'];
    $fileCount = is_array($files['name']) ? count($files['name']) : 1;
    $uploadedCount = 0;
    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    $ins = $pdo->prepare("
        INSERT INTO activity_documents
            (activity_id, doc_type, title, file_path, file_name, uploaded_by, visible_to_students)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    for ($i = 0; $i < $fileCount; $i++) {
        $err  = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        $size = is_array($files['size']) ? (int)$files['size'][$i] : (int)$files['size'];
        $tmp  = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $name = basename((string)(is_array($files['name']) ? $files['name'][$i] : $files['name']));

        if ($err !== UPLOAD_ERR_OK || $size <= 0 || $size > 10 * 1024 * 1024) {
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!isset($allowedMimeMap[$ext])) {
            continue;
        }
        $realMime = $finfo ? finfo_file($finfo, $tmp) : '';
        if (!in_array($realMime, $allowedMimeMap[$ext], true)) {
            continue;
        }

        $randName = 'doc_' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (move_uploaded_file($tmp, $targetDir . '/' . $randName)) {
            $docTitle = $title !== '' ? ($fileCount > 1 ? "{$title} (#" . ($i + 1) . ")" : $title) : pathinfo($name, PATHINFO_FILENAME);
            $ins->execute([
                $activityId,
                $docType,
                $docTitle,
                'uploads/documents/' . $randName,
                $name,
                $uid,
                $visible
            ]);
            $uploadedCount++;
        }
    }
    if ($finfo) {
        finfo_close($finfo);
    }

    if ($uploadedCount === 0) {
        echo json_encode(['success' => false, 'message' => 'No valid files were uploaded. Allowed: PDF, DOC, DOCX, JPG, PNG (<= 10 MB).']);
        exit;
    }

    Database::logAudit($uid, 'Upload Activity Documents', "Uploaded {$uploadedCount} document(s) for activity #{$activityId}");
    echo json_encode(['success' => true, 'message' => "Uploaded {$uploadedCount} document(s) successfully."]);
    exit;
}

// 8. DELETE OR TOGGLE VISIBILITY OF ACTIVITY DOCUMENT
if ($action === 'delete_document') {
    $docId = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM activity_documents WHERE id = ? LIMIT 1");
    $chk->execute([$docId]);
    $doc = $chk->fetch();
    if (!$doc) {
        echo json_encode(['success' => false, 'message' => 'Document not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$doc['uploaded_by'] !== $uid) {
        echo json_encode(['success' => false, 'message' => 'You can only delete documents you uploaded.']);
        exit;
    }
    $pdo->prepare("DELETE FROM activity_documents WHERE id = ?")->execute([$docId]);
    Database::logAudit($uid, 'Delete Activity Document', "Deleted document #{$docId} ('{$doc['title']}')");
    echo json_encode(['success' => true, 'message' => 'Document deleted.']);
    exit;
}

if ($action === 'toggle_doc_visibility') {
    $docId = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT id, title, visible_to_students, uploaded_by FROM activity_documents WHERE id = ? LIMIT 1");
    $chk->execute([$docId]);
    $doc = $chk->fetch();
    if (!$doc) {
        echo json_encode(['success' => false, 'message' => 'Document not found.']);
        exit;
    }
    $newVis = ((int)$doc['visible_to_students'] === 1) ? 0 : 1;
    $pdo->prepare("UPDATE activity_documents SET visible_to_students = ? WHERE id = ?")->execute([$newVis, $docId]);
    echo json_encode(['success' => true, 'message' => $newVis ? 'Document is now visible to students.' : 'Document hidden from students.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown community action.']);
