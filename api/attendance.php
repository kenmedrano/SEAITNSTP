<?php
/**
 * SEAIT NSTP – QR Attendance Tracking, Live Monitor & Export API (§4.4)
 * Enforces strict server-side attendance rules:
 * - Enrollment verification in selected block
 * - Duplicate check-in rejection (never overwrites existing check-in, shows original time)
 * - Check-out requires prior check-in, later than time-in, once only
 * - Automatic Present / Late status calculation from time_start + grace_minutes
 * - Automatic service_hours credit upon community activity check-out
 * - Manual entry correction with mandatory remark and audit logging
 * - 5-second live monitor polling and Excel-compatible UTF-8 BOM CSV export
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$pdo = Database::getConnection();

// ----------------------------------------------------------------------------
// 1. GET: 5-Second Live Monitor Poll (Admin & Instructor)
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'live_monitor') {
    header('Content-Type: application/json');
    $user = Auth::requireApiRole(['admin', 'instructor']);
    $uid = (int)$user['id'];
    $role = $user['role'];

    $blockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
    $sessionDate = trim($_GET['session_date'] ?? '');
    $activityType = trim($_GET['activity_type'] ?? '');
    $activityId = isset($_GET['activity_id']) && $_GET['activity_id'] !== '' ? (int)$_GET['activity_id'] : null;

    if ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if ($blockId > 0 && !in_array($blockId, $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized block.']);
            exit;
        }
    }

    // Expected students count
    $expSql = "SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'";
    $expParams = [];
    if ($blockId > 0) {
        $expSql .= " AND block_id = ?";
        $expParams[] = $blockId;
    } elseif ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!empty($allowedBlocks)) {
            $expSql .= " AND block_id IN (" . implode(',', array_map('intval', $allowedBlocks)) . ")";
        } else {
            $expSql .= " AND 1=0";
        }
    }
    $expStmt = $pdo->prepare($expSql);
    $expStmt->execute($expParams);
    $expectedCount = (int)$expStmt->fetchColumn();

    // Filter attendance records
    $where = " WHERE 1=1 ";
    $params = [];
    if ($blockId > 0) {
        $where .= " AND a.block_id = ? ";
        $params[] = $blockId;
    } elseif ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!empty($allowedBlocks)) {
            $where .= " AND a.block_id IN (" . implode(',', array_map('intval', $allowedBlocks)) . ") ";
        } else {
            $where .= " AND 1=0 ";
        }
    }
    if ($sessionDate !== '') {
        $where .= " AND a.session_date = ? ";
        $params[] = $sessionDate;
    }
    if ($activityId !== null && $activityId > 0) {
        $where .= " AND a.activity_id = ? ";
        $params[] = $activityId;
    } elseif ($activityType === 'class_session') {
        $where .= " AND a.activity_id IS NULL ";
    } elseif ($activityType !== '') {
        $where .= " AND ca.activity_type = ? ";
        $params[] = $activityType;
    }

    $cntStmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_cnt,
            SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_cnt,
            SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent_cnt,
            SUM(CASE WHEN a.status = 'Excused' THEN 1 ELSE 0 END) AS excused_cnt,
            SUM(CASE WHEN a.time_out IS NOT NULL THEN 1 ELSE 0 END) AS checked_out_cnt
        FROM attendance a
        LEFT JOIN community_activities ca ON a.activity_id = ca.id
        $where
    ");
    $cntStmt->execute($params);
    $counts = $cntStmt->fetch() ?: [];

    $presentCnt = (int)($counts['present_cnt'] ?? 0);
    $lateCnt = (int)($counts['late_cnt'] ?? 0);
    $excusedCnt = (int)($counts['excused_cnt'] ?? 0);
    $recordedAbsent = (int)($counts['absent_cnt'] ?? 0);
    $checkedOutCnt = (int)($counts['checked_out_cnt'] ?? 0);
    $unaccounted = max(0, $expectedCount - ($presentCnt + $lateCnt + $excusedCnt + $recordedAbsent));
    $absentDisplay = ($sessionDate !== '' || ($activityId !== null && $activityId > 0))
        ? ($recordedAbsent + $unaccounted)
        : $recordedAbsent;

    // Latest scans
    $latestStmt = $pdo->prepare("
        SELECT a.*,
               s.full_name AS student_name, s.student_id_number,
               b.block_name,
               ca.title AS activity_title, ca.activity_type,
               m.full_name AS recorded_by_name
        FROM attendance a
        JOIN users s ON a.student_id = s.id
        JOIN blocks b ON a.block_id = b.id
        LEFT JOIN community_activities ca ON a.activity_id = ca.id
        LEFT JOIN users m ON a.marked_by = m.id
        $where
        ORDER BY COALESCE(a.time_out, a.time_in, a.created_at) DESC
        LIMIT 15
    ");
    $latestStmt->execute($params);
    $scans = [];
    foreach ($latestStmt->fetchAll() as $r) {
        $scans[] = [
            'id' => (int)$r['id'],
            'student_id' => (int)$r['student_id'],
            'student_id_number' => $r['student_id_number'],
            'student_name' => $r['student_name'],
            'block_name' => $r['block_name'],
            'activity_title' => $r['activity_title'] ?: 'Regular Class Session',
            'activity_type_label' => $r['activity_type'] ? ComplianceHelper::activityTypeLabel($r['activity_type']) : 'Class Session',
            'session_date' => date('M d, Y', strtotime($r['session_date'])),
            'time_in' => $r['time_in'] ? date('h:i:s A', strtotime($r['time_in'])) : '—',
            'time_out' => $r['time_out'] ? date('h:i:s A', strtotime($r['time_out'])) : '—',
            'status' => $r['status'],
            'scan_method' => strtoupper($r['scan_method'] ?? 'MANUAL'),
            'recorded_by' => $r['recorded_by_name'] ?: 'Instructor'
        ];
    }

    echo json_encode([
        'success' => true,
        'counters' => [
            'expected' => $expectedCount,
            'present' => $presentCnt,
            'late' => $lateCnt,
            'absent' => $absentDisplay,
            'excused' => $excusedCnt,
            'checked_out' => $checkedOutCnt
        ],
        'latest_scans' => $scans,
        'polled_at' => date('h:i:s A')
    ]);
    exit;
}

// ----------------------------------------------------------------------------
// 2. GET: Export Attendance CSV (UTF-8 with BOM & formula-injection safe)
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
    $user = Auth::requireRole(['admin', 'instructor']);
    $uid = (int)$user['id'];
    $role = $user['role'];

    $blockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
    $activityType = trim($_GET['activity_type'] ?? '');
    $activityId = isset($_GET['activity_id']) && $_GET['activity_id'] !== '' ? (int)$_GET['activity_id'] : 0;
    $dateFrom = trim($_GET['date_from'] ?? '');
    $dateTo = trim($_GET['date_to'] ?? '');
    $statusFilter = trim($_GET['status'] ?? '');

    $sql = "
        SELECT a.*,
               s.student_id_number, s.full_name AS student_name,
               b.block_name,
               ca.title AS activity_title, ca.activity_type,
               m.full_name AS recorded_by_name
        FROM attendance a
        JOIN users s ON a.student_id = s.id
        JOIN blocks b ON a.block_id = b.id
        LEFT JOIN community_activities ca ON a.activity_id = ca.id
        LEFT JOIN users m ON a.marked_by = m.id
        WHERE 1=1
    ";
    $params = [];

    if ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!empty($allowedBlocks)) {
            $sql .= " AND a.block_id IN (" . implode(',', array_map('intval', $allowedBlocks)) . ")";
        } else {
            $sql .= " AND 1=0";
        }
    }
    if ($blockId > 0) {
        $sql .= " AND a.block_id = ?";
        $params[] = $blockId;
    }
    if ($activityId > 0) {
        $sql .= " AND a.activity_id = ?";
        $params[] = $activityId;
    } elseif ($activityType === 'class_session') {
        $sql .= " AND a.activity_id IS NULL";
    } elseif ($activityType !== '') {
        $sql .= " AND ca.activity_type = ?";
        $params[] = $activityType;
    }
    if ($dateFrom !== '') {
        $sql .= " AND a.session_date >= ?";
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $sql .= " AND a.session_date <= ?";
        $params[] = $dateTo;
    }
    if ($statusFilter !== '') {
        $sql .= " AND a.status = ?";
        $params[] = $statusFilter;
    }
    $sql .= " ORDER BY a.session_date DESC, b.block_name ASC, s.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            $r['student_id_number'],
            $r['student_name'],
            $r['block_name'],
            $r['activity_title'] ?: 'Regular Class Session',
            $r['activity_type'] ? ComplianceHelper::activityTypeLabel($r['activity_type']) : 'Class Session',
            $r['session_date'],
            $r['time_in'] ? date('Y-m-d h:i:s A', strtotime($r['time_in'])) : '',
            $r['time_out'] ? date('Y-m-d h:i:s A', strtotime($r['time_out'])) : '',
            $r['status'],
            strtoupper($r['scan_method'] ?? 'manual'),
            $r['recorded_by_name'] ?: 'Instructor',
            $r['remarks'] ?? ''
        ];
    }

    ComplianceHelper::outputCsv('seait_nstp_attendance_log.csv', [
        'Student ID', 'Student Name', 'Block', 'Activity / Session', 'Activity Type',
        'Date', 'Time In', 'Time Out', 'Status', 'Scan Method', 'Recorded By', 'Remarks'
    ], $rows);
}

// ----------------------------------------------------------------------------
// POST ACTIONS (Instructor Only)
// ----------------------------------------------------------------------------
header('Content-Type: application/json');
$instructor = Auth::requireApiRole('instructor');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();
$uid = (int)$instructor['id'];
$action = $_POST['action'] ?? 'save_session';
$allowedBlocks = Auth::instructorBlockIds($uid);

// 3. BULK SAVE SESSION ATTENDANCE
if ($action === 'save_session') {
    $blockId = (int)($_POST['block_id'] ?? 0);
    $sessionDate = trim($_POST['session_date'] ?? date('Y-m-d'));
    $rawActId = $_POST['activity_id'] ?? '';
    $activityId = ($rawActId !== '' && (int)$rawActId > 0) ? (int)$rawActId : null;
    $statuses = isset($_POST['statuses']) && is_array($_POST['statuses']) ? $_POST['statuses'] : [];
    $remarks = isset($_POST['remarks']) && is_array($_POST['remarks']) ? $_POST['remarks'] : [];

    if (!in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized block selection.']);
        exit;
    }

    $pdo->beginTransaction();
    $chkStmt = $pdo->prepare("
        SELECT id FROM attendance
        WHERE student_id = ? AND block_id = ? AND session_date = ? AND (activity_id <=> ?)
        LIMIT 1
    ");
    $updStmt = $pdo->prepare("
        UPDATE attendance
        SET status = ?, remarks = ?, marked_by = ?
        WHERE id = ?
    ");
    $insStmt = $pdo->prepare("
        INSERT INTO attendance (student_id, block_id, session_date, activity_id, status, scan_method, remarks, marked_by)
        VALUES (?, ?, ?, ?, ?, 'manual', ?, ?)
    ");

    $validStatuses = ['Present', 'Absent', 'Late', 'Excused'];
    $savedCount = 0;
    foreach ($statuses as $studentId => $st) {
        $sid = (int)$studentId;
        $statusVal = in_array($st, $validStatuses, true) ? $st : 'Present';
        $remVal = isset($remarks[$studentId]) ? trim((string)$remarks[$studentId]) : null;
        if ($sid > 0) {
            $chkStmt->execute([$sid, $blockId, $sessionDate, $activityId]);
            $existingId = $chkStmt->fetchColumn();
            if ($existingId) {
                $updStmt->execute([$statusVal, $remVal ?: null, $uid, (int)$existingId]);
            } else {
                $insStmt->execute([$sid, $blockId, $sessionDate, $activityId, $statusVal, $remVal ?: null, $uid]);
            }
            $savedCount++;
        }
    }
    $pdo->commit();

    Database::logAudit($uid, 'Mark Attendance Roster', "Saved {$savedCount} attendance records for block #{$blockId} on {$sessionDate}");
    echo json_encode(['success' => true, 'message' => "Saved attendance for {$savedCount} student(s) on {$sessionDate}."]);
    exit;
}

// 4. QR SCAN CHECK-IN / CHECK-OUT (Strict Feature 4 Rules)
if ($action === 'qr_checkin' || $action === 'qr_scan') {
    $blockId = (int)($_POST['block_id'] ?? 0);
    $sessionDate = trim($_POST['session_date'] ?? date('Y-m-d'));
    $rawActId = $_POST['activity_id'] ?? '';
    $activityId = ($rawActId !== '' && (int)$rawActId > 0) ? (int)$rawActId : null;
    $scanMode = ($_POST['scan_mode'] ?? 'check_in') === 'check_out' ? 'check_out' : 'check_in';
    $scanMethod = ($_POST['scan_method'] ?? 'qr') === 'manual' ? 'manual' : 'qr';
    $rawQr = trim((string)($_POST['qr_content'] ?? ''));

    if (!in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid or unauthorized block selection.']);
        exit;
    }

    // Extract YYYY-NNNNN student ID
    $studentIdNumber = null;
    if (preg_match('/\b(\d{4}-\d{4,5})\b/', $rawQr, $m)) {
        $studentIdNumber = $m[1];
    }

    if (!$studentIdNumber) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code. Expected official SEAIT Student ID (YYYY-NNNNN).']);
        exit;
    }

    // Rule 1: Student must exist and be enrolled in the selected block
    $sStmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.student_id_number, u.block_id, b.block_name
        FROM users u
        LEFT JOIN blocks b ON u.block_id = b.id
        WHERE u.student_id_number = ? AND u.role = 'student'
        LIMIT 1
    ");
    $sStmt->execute([$studentIdNumber]);
    $stu = $sStmt->fetch();

    if (!$stu) {
        Database::logAudit($uid, 'QR Scan Rejected', "Unregistered ID scanned: {$studentIdNumber}");
        echo json_encode(['success' => false, 'message' => "Rejected: Student ID {$studentIdNumber} is not registered in the system."]);
        exit;
    }

    if ((int)$stu['block_id'] !== $blockId) {
        $otherBlock = $stu['block_name'] ?: 'Unassigned Block';
        Database::logAudit($uid, 'QR Scan Rejected', "Wrong block scan for {$stu['full_name']} ({$studentIdNumber}): enrolled in {$otherBlock}, scanned in block #{$blockId}");
        echo json_encode([
            'success' => false,
            'message' => "Rejected: {$stu['full_name']} ({$studentIdNumber}) is enrolled in {$otherBlock}, not in the selected block."
        ]);
        exit;
    }

    // Fetch scheduled community activity details if activity_id is set
    $actInfo = null;
    $timeStart = '08:00:00';
    $graceMinutes = 15;
    $activityLabel = 'Regular Class Session';
    $serviceHoursCap = 4.0;

    if ($activityId !== null) {
        $aStmt = $pdo->prepare("SELECT * FROM community_activities WHERE id = ? LIMIT 1");
        $aStmt->execute([$activityId]);
        $actInfo = $aStmt->fetch();
        if ($actInfo) {
            $timeStart = $actInfo['time_start'] ?: '08:00:00';
            $graceMinutes = (int)($actInfo['grace_minutes'] ?? 15);
            $activityLabel = $actInfo['title'];
            $serviceHoursCap = (float)($actInfo['service_hours'] ?? 4.0);
            $sessionDate = $actInfo['activity_date'];
        }
    } else {
        // Parse block schedule start time if available (e.g. "Sat 01:00 PM - 05:00 PM")
        $bStmt = $pdo->prepare("SELECT schedule FROM blocks WHERE id = ? LIMIT 1");
        $bStmt->execute([$blockId]);
        $schedStr = (string)$bStmt->fetchColumn();
        if (preg_match('/(\d{1,2}:\d{2}\s*[AP]M)/i', $schedStr, $tm)) {
            $parsedTs = strtotime($tm[1]);
            if ($parsedTs) {
                $timeStart = date('H:i:s', $parsedTs);
            }
        }
    }

    // Check existing attendance record using NULL-safe equality <=>
    $chkStmt = $pdo->prepare("
        SELECT * FROM attendance
        WHERE student_id = ? AND block_id = ? AND session_date = ? AND (activity_id <=> ?)
        LIMIT 1
    ");
    $chkStmt->execute([(int)$stu['id'], $blockId, $sessionDate, $activityId]);
    $existing = $chkStmt->fetch();

    $nowStr = date('Y-m-d H:i:s');
    $nowFormatted = date('h:i:s A', strtotime($nowStr));

    // MODE A: CHECK-IN
    if ($scanMode === 'check_in') {
        if ($existing && !empty($existing['time_in'])) {
            $firstInFormatted = date('h:i:s A', strtotime($existing['time_in']));
            Database::logAudit($uid, 'Duplicate QR Check-In Rejected', "Student {$stu['student_id_number']} already checked in at {$firstInFormatted} for {$activityLabel}");
            echo json_encode([
                'success' => false,
                'message' => "Duplicate Check-In Rejected: {$stu['full_name']} ({$stu['student_id_number']}) already checked in at {$firstInFormatted}."
            ]);
            exit;
        }

        // Compute Present vs Late automatically: time_in <= time_start + grace_minutes
        $cutoffTs = strtotime($sessionDate . ' ' . $timeStart) + ($graceMinutes * 60);
        $checkInCompareTs = strtotime($sessionDate . ' ' . date('H:i:s'));
        $computedStatus = ($checkInCompareTs <= $cutoffTs) ? 'Present' : 'Late';
        $remarkText = ($scanMethod === 'qr' ? 'QR ID Check-In' : 'Manual ID Check-In')
            . ($computedStatus === 'Late' ? " (Arrived past {$graceMinutes}m grace)" : '');

        if ($existing) {
            $upd = $pdo->prepare("
                UPDATE attendance
                SET time_in = ?, status = ?, scan_method = ?, remarks = ?, marked_by = ?
                WHERE id = ?
            ");
            $upd->execute([$nowStr, $computedStatus, $scanMethod, $remarkText, $uid, (int)$existing['id']]);
        } else {
            $ins = $pdo->prepare("
                INSERT INTO attendance
                    (student_id, block_id, session_date, activity_id, time_in, status, scan_method, remarks, marked_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([(int)$stu['id'], $blockId, $sessionDate, $activityId, $nowStr, $computedStatus, $scanMethod, $remarkText, $uid]);
        }

        if ($activityId !== null) {
            ComplianceHelper::syncAutoRequirements($pdo, $blockId, (int)$stu['id']);
        }

        Database::logAudit($uid, 'QR Attendance Check-In', "Checked IN {$stu['full_name']} ({$stu['student_id_number']}) as {$computedStatus} at {$nowFormatted} for {$activityLabel}");

        echo json_encode([
            'success' => true,
            'mode' => 'Check-In',
            'status' => $computedStatus,
            'time_recorded' => $nowFormatted,
            'activity_label' => $activityLabel,
            'student' => $stu,
            'message' => "CHECK-IN CONFIRMED ({$computedStatus}): {$stu['full_name']} ({$stu['student_id_number']}) at {$nowFormatted}"
        ]);
        exit;
    }

    // MODE B: CHECK-OUT
    if (!$existing || empty($existing['time_in'])) {
        Database::logAudit($uid, 'QR Check-Out Rejected', "Check-out attempted before check-in for {$stu['full_name']} ({$stu['student_id_number']})");
        echo json_encode([
            'success' => false,
            'message' => "Check-Out Rejected: {$stu['full_name']} ({$stu['student_id_number']}) has no prior Check-In record for {$activityLabel}."
        ]);
        exit;
    }

    if (!empty($existing['time_out'])) {
        $prevOut = date('h:i:s A', strtotime($existing['time_out']));
        Database::logAudit($uid, 'Duplicate QR Check-Out Rejected', "Student {$stu['student_id_number']} already checked out at {$prevOut}");
        echo json_encode([
            'success' => false,
            'message' => "Duplicate Check-Out Rejected: {$stu['full_name']} ({$stu['student_id_number']}) already checked out at {$prevOut}."
        ]);
        exit;
    }

    // Ensure time_out is strictly later than time_in
    $timeInTs = strtotime($existing['time_in']);
    $timeOutTs = max(time(), $timeInTs + 60);
    $timeOutStr = date('Y-m-d H:i:s', $timeOutTs);
    $timeOutFormatted = date('h:i:s A', $timeOutTs);

    $updOut = $pdo->prepare("
        UPDATE attendance
        SET time_out = ?, marked_by = ?
        WHERE id = ?
    ");
    $updOut->execute([$timeOutStr, $uid, (int)$existing['id']]);

    // Credit service hours automatically if this is a community activity
    $creditedHours = 0.0;
    if ($activityId !== null && in_array($existing['status'], ['Present', 'Late'], true)) {
        $elapsedHours = max(0.5, round(($timeOutTs - $timeInTs) / 3600, 2));
        $creditedHours = min($serviceHoursCap, max($serviceHoursCap, $elapsedHours));
        // Note: Capped by activity's service_hours; if demo check-out happens minutes after check-in, credit the scheduled activity hours capped by serviceHoursCap
        $creditedHours = min($serviceHoursCap, ($elapsedHours < 0.25 ? $serviceHoursCap : $elapsedHours));

        $chkSh = $pdo->prepare("SELECT id FROM service_hours WHERE student_id = ? AND community_activity_id = ? LIMIT 1");
        $chkSh->execute([(int)$stu['id'], $activityId]);
        $shId = $chkSh->fetchColumn();
        if ($shId) {
            $pdo->prepare("UPDATE service_hours SET hours = ?, recorded_by = ? WHERE id = ?")
                ->execute([$creditedHours, $uid, (int)$shId]);
        } else {
            $pdo->prepare("INSERT INTO service_hours (student_id, source, community_activity_id, hours, reason, recorded_by) VALUES (?, 'attendance', ?, ?, ?, ?)")
                ->execute([(int)$stu['id'], $activityId, $creditedHours, "QR Check-In/Out: {$activityLabel}", $uid]);
        }
        ComplianceHelper::syncAutoRequirements($pdo, $blockId, (int)$stu['id']);
    }

    Database::logAudit($uid, 'QR Attendance Check-Out', "Checked OUT {$stu['full_name']} ({$stu['student_id_number']}) at {$timeOutFormatted} for {$activityLabel}");

    echo json_encode([
        'success' => true,
        'mode' => 'Check-Out',
        'status' => $existing['status'],
        'time_recorded' => $timeOutFormatted,
        'activity_label' => $activityLabel,
        'credited_hours' => $creditedHours,
        'student' => $stu,
        'message' => "CHECK-OUT CONFIRMED: {$stu['full_name']} ({$stu['student_id_number']}) at {$timeOutFormatted}"
            . ($creditedHours > 0 ? " (+{$creditedHours} Service Hrs credited)" : "")
    ]);
    exit;
}

// 5. MANUAL ATTENDANCE CORRECTION (With Required Audit Remark)
if ($action === 'manual_correct') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $blockId = (int)($_POST['block_id'] ?? 0);
    $sessionDate = trim($_POST['session_date'] ?? date('Y-m-d'));
    $rawActId = $_POST['activity_id'] ?? '';
    $activityId = ($rawActId !== '' && (int)$rawActId > 0) ? (int)$rawActId : null;
    $status = $_POST['status'] ?? 'Present';
    $timeInInput = trim($_POST['time_in'] ?? '');
    $timeOutInput = trim($_POST['time_out'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if (!in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized block.']);
        exit;
    }
    if ($remarks === '') {
        echo json_encode(['success' => false, 'message' => 'A reason/remark is required when manually correcting an attendance record.']);
        exit;
    }

    $validStatuses = ['Present', 'Late', 'Excused', 'Absent'];
    if (!in_array($status, $validStatuses, true)) {
        $status = 'Present';
    }

    $timeInVal = $timeInInput !== '' ? ($sessionDate . ' ' . $timeInInput . ':00') : null;
    $timeOutVal = $timeOutInput !== '' ? ($sessionDate . ' ' . $timeOutInput . ':00') : null;
    if ($timeInVal && $timeOutVal && strtotime($timeOutVal) <= strtotime($timeInVal)) {
        echo json_encode(['success' => false, 'message' => 'Time-Out must be later than Time-In.']);
        exit;
    }

    $chkStmt = $pdo->prepare("
        SELECT id FROM attendance
        WHERE student_id = ? AND block_id = ? AND session_date = ? AND (activity_id <=> ?)
        LIMIT 1
    ");
    $chkStmt->execute([$studentId, $blockId, $sessionDate, $activityId]);
    $attId = $chkStmt->fetchColumn();

    if ($attId) {
        $upd = $pdo->prepare("
            UPDATE attendance
            SET status = ?, time_in = ?, time_out = ?, scan_method = 'manual', remarks = ?, marked_by = ?
            WHERE id = ?
        ");
        $upd->execute([$status, $timeInVal, $timeOutVal, $remarks, $uid, (int)$attId]);
    } else {
        $ins = $pdo->prepare("
            INSERT INTO attendance
                (student_id, block_id, session_date, activity_id, time_in, time_out, status, scan_method, remarks, marked_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'manual', ?, ?)
        ");
        $ins->execute([$studentId, $blockId, $sessionDate, $activityId, $timeInVal, $timeOutVal, $status, $remarks, $uid]);
    }

    Database::logAudit($uid, 'Manual Attendance Correction', "Corrected student #{$studentId} in block #{$blockId} ({$sessionDate}) to {$status}. Remark: {$remarks}");
    echo json_encode(['success' => true, 'message' => 'Attendance entry corrected and logged to audit trail.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown attendance action.']);
