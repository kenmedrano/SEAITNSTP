<?php
/**
 * SEAIT NSTP – Student Monitoring, Requirements, Service Hours & Compliance API (§4.5)
 * Supports:
 * - Full individual student compliance profile JSON (attendance, participation, hours, scores, requirements)
 * - Requirement CRUD and manual verification
 * - Manual service-hour adjustments with required reason
 * - 1-click "Send Reminder" for at-risk students
 * - Admin system settings update (required_service_hours, absence_alert_threshold)
 * - Formula-safe UTF-8 BOM CSV export of monitoring & compliance data
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$pdo = Database::getConnection();

// 1. GET: Full Individual Student Compliance Profile JSON
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'student_profile') {
    header('Content-Type: application/json');
    $user = Auth::requireApiRole(['admin', 'instructor', 'student']);
    $uid = (int)$user['id'];
    $role = $user['role'];
    $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : $uid;

    if ($role === 'student' && $studentId !== $uid) {
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }

    $sStmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.student_id_number, u.username, u.block_id, u.component, u.year_level, u.email, u.phone,
               b.block_name, c.code AS course_code
        FROM users u
        LEFT JOIN blocks b ON u.block_id = b.id
        LEFT JOIN courses c ON u.course_id = c.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $sStmt->execute([$studentId]);
    $stu = $sStmt->fetch();
    if (!$stu) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit;
    }

    $stuBlockId = (int)($stu['block_id'] ?? 0);
    if ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!in_array($stuBlockId, $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'Student is not in your assigned blocks.']);
            exit;
        }
    }

    ComplianceHelper::syncAutoRequirements($pdo, $stuBlockId, $studentId);
    $summary = ComplianceHelper::getStudentSummary($pdo, $studentId, $stuBlockId);

    // Attendance history
    $attStmt = $pdo->prepare("
        SELECT a.*, ca.title AS activity_title, ca.activity_type
        FROM attendance a
        LEFT JOIN community_activities ca ON a.activity_id = ca.id
        WHERE a.student_id = ?
        ORDER BY a.session_date DESC
        LIMIT 30
    ");
    $attStmt->execute([$studentId]);
    $attHistory = [];
    foreach ($attStmt->fetchAll() as $a) {
        $attHistory[] = [
            'session_date' => date('M d, Y', strtotime($a['session_date'])),
            'activity_title' => $a['activity_title'] ?: 'Regular Class Session',
            'time_in' => $a['time_in'] ? date('h:i A', strtotime($a['time_in'])) : '—',
            'time_out' => $a['time_out'] ? date('h:i A', strtotime($a['time_out'])) : '—',
            'status' => $a['status'],
            'scan_method' => strtoupper($a['scan_method'] ?? 'manual')
        ];
    }

    // Service hours log
    $shStmt = $pdo->prepare("
        SELECT sh.*, ca.title AS activity_title
        FROM service_hours sh
        LEFT JOIN community_activities ca ON sh.community_activity_id = ca.id
        WHERE sh.student_id = ?
        ORDER BY sh.created_at DESC
    ");
    $shStmt->execute([$studentId]);
    $hoursLog = $shStmt->fetchAll();

    // Submitted activities & quiz scores
    $actStmt = $pdo->prepare("
        SELECT act.title, act.max_score, sub.score, sub.status AS sub_status, sub.submitted_at
        FROM activities act
        LEFT JOIN activity_submissions sub ON sub.activity_id = act.id AND sub.student_id = ?
        WHERE act.block_id = ?
        ORDER BY act.due_date ASC
    ");
    $actStmt->execute([$studentId, $stuBlockId]);
    $actScores = $actStmt->fetchAll();

    $quizStmt = $pdo->prepare("
        SELECT q.title, qa.score, qa.total_points, qa.taken_at
        FROM quizzes q
        LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.student_id = ?
        WHERE q.block_id = ?
        ORDER BY q.due_date ASC
    ");
    $quizStmt->execute([$studentId, $stuBlockId]);
    $quizScores = $quizStmt->fetchAll();

    // Requirements checklist
    $reqStmt = $pdo->prepare("
        SELECT r.*, COALESCE(sr.status, 'pending') AS stu_status, sr.completed_at
        FROM requirements r
        LEFT JOIN student_requirements sr ON sr.requirement_id = r.id AND sr.student_id = ?
        WHERE r.block_id IS NULL OR r.block_id = ?
        ORDER BY r.due_date ASC, r.id ASC
    ");
    $reqStmt->execute([$studentId, $stuBlockId]);
    $reqs = $reqStmt->fetchAll();

    echo json_encode([
        'success' => true,
        'student' => $stu,
        'summary' => $summary,
        'attendance_history' => $attHistory,
        'service_hours_log' => $hoursLog,
        'activities_scores' => $actScores,
        'quiz_scores' => $quizScores,
        'requirements' => $reqs
    ]);
    exit;
}

// 2. GET: Export Monitoring & Compliance CSV
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
    $user = Auth::requireRole(['admin', 'instructor']);
    $uid = (int)$user['id'];
    $role = $user['role'];
    $filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
    $filterComponent = trim($_GET['component'] ?? '');
    $filterStatus = trim($_GET['status'] ?? '');

    ComplianceHelper::syncAutoRequirements($pdo);
    $settings = ComplianceHelper::getSettings($pdo);

    $sql = "
        SELECT u.id, u.student_id_number, u.full_name, u.block_id, u.component,
               b.block_name, c.code AS course_code
        FROM users u
        LEFT JOIN blocks b ON u.block_id = b.id
        LEFT JOIN courses c ON u.course_id = c.id
        WHERE u.role = 'student' AND u.status = 'active'
    ";
    $params = [];
    if ($role === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds($uid);
        if (!empty($allowedBlocks)) {
            $sql .= " AND u.block_id IN (" . implode(',', array_map('intval', $allowedBlocks)) . ")";
        } else {
            $sql .= " AND 1=0";
        }
    }
    if ($filterBlock > 0) {
        $sql .= " AND u.block_id = ?";
        $params[] = $filterBlock;
    }
    if ($filterComponent !== '') {
        $sql .= " AND u.component = ?";
        $params[] = $filterComponent;
    }
    $sql .= " ORDER BY b.block_name ASC, u.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $stu) {
        $sum = ComplianceHelper::getStudentSummary($pdo, (int)$stu['id'], (int)$stu['block_id'], $settings);
        if ($filterStatus !== '' && $sum['compliance_status'] !== $filterStatus) {
            continue;
        }
        $rows[] = [
            $stu['student_id_number'],
            $stu['full_name'],
            $stu['course_code'] ?: 'BSIT',
            $stu['block_name'] ?: 'Unassigned',
            $stu['component'] ?: 'CWTS',
            $sum['compliance_status'],
            $sum['service_hours'] . ' / ' . $sum['required_hours'],
            $sum['req_completed'] . ' / ' . $sum['req_total'],
            $sum['attendance_pct'] . '%',
            $sum['absences'],
            $sum['is_at_risk'] ? ('AT RISK: ' . implode(', ', $sum['risk_reasons'])) : 'Good Standing'
        ];
    }

    ComplianceHelper::outputCsv('seait_nstp_compliance_monitoring.csv', [
        'Student ID', 'Full Name', 'Course', 'Block', 'Component', 'Compliance Status',
        'Service Hours', 'Requirements Completed', 'Attendance %', 'Absences', 'Risk Flag'
    ], $rows);
}

// ----------------------------------------------------------------------------
// POST ACTIONS (Admin & Instructor)
// ----------------------------------------------------------------------------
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

// 3. CREATE / EDIT / DELETE REQUIREMENT
if ($action === 'create_requirement') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $reqType = $_POST['requirement_type'] ?? 'other';
    $linkedId = !empty($_POST['linked_id']) ? (int)$_POST['linked_id'] : null;
    $dueDate = !empty($_POST['due_date']) ? trim($_POST['due_date']) : null;
    $rawBlock = $_POST['block_id'] ?? '';
    $blockId = ($rawBlock === '' || $rawBlock === 'all' || (int)$rawBlock === 0) ? null : (int)$rawBlock;

    if ($title === '') {
        echo json_encode(['success' => false, 'message' => 'Requirement title is required.']);
        exit;
    }
    if ($role === 'instructor' && $blockId !== null && !in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized block selection.']);
        exit;
    }

    $validTypes = ['activity', 'quiz', 'document', 'community_activity', 'other'];
    if (!in_array($reqType, $validTypes, true)) {
        $reqType = 'other';
    }

    $stmt = $pdo->prepare("
        INSERT INTO requirements (block_id, title, description, requirement_type, linked_id, due_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$blockId, $title, $description ?: null, $reqType, $linkedId, $dueDate, $uid]);
    ComplianceHelper::syncAutoRequirements($pdo, $blockId);

    Database::logAudit($uid, 'Create Requirement', "Created NSTP requirement '{$title}'");
    echo json_encode(['success' => true, 'message' => 'Requirement added to block checklist.']);
    exit;
}

if ($action === 'delete_requirement') {
    $reqId = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM requirements WHERE id = ? LIMIT 1");
    $chk->execute([$reqId]);
    $req = $chk->fetch();
    if (!$req) {
        echo json_encode(['success' => false, 'message' => 'Requirement not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$req['created_by'] !== $uid && !in_array((int)$req['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized deletion.']);
        exit;
    }
    $pdo->prepare("DELETE FROM requirements WHERE id = ?")->execute([$reqId]);
    Database::logAudit($uid, 'Delete Requirement', "Deleted requirement #{$reqId} ('{$req['title']}')");
    echo json_encode(['success' => true, 'message' => 'Requirement deleted.']);
    exit;
}

// 4. VERIFY / TOGGLE STUDENT REQUIREMENT MANUALLY
if ($action === 'verify_requirement') {
    $reqId = (int)($_POST['requirement_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $newStatus = ($_POST['status'] ?? 'completed') === 'pending' ? 'pending' : 'completed';

    if ($reqId <= 0 || $studentId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid requirement or student.']);
        exit;
    }

    $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare("
        INSERT INTO student_requirements (requirement_id, student_id, status, completed_at, verified_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), completed_at = VALUES(completed_at), verified_by = VALUES(verified_by)
    ");
    $stmt->execute([$reqId, $studentId, $newStatus, $completedAt, $uid]);

    Database::logAudit($uid, 'Verify Student Requirement', "Set requirement #{$reqId} for student #{$studentId} to {$newStatus}");
    echo json_encode(['success' => true, 'message' => 'Student requirement updated.']);
    exit;
}

// 5. ADD MANUAL SERVICE HOURS ADJUSTMENT
if ($action === 'add_service_hours') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $hours = round((float)($_POST['hours'] ?? 0), 2);
    $reason = trim($_POST['reason'] ?? '');

    if ($studentId <= 0 || $hours == 0 || $reason === '') {
        echo json_encode(['success' => false, 'message' => 'Student, hours, and a valid reason are required.']);
        exit;
    }

    $ins = $pdo->prepare("
        INSERT INTO service_hours (student_id, source, hours, reason, recorded_by)
        VALUES (?, 'manual', ?, ?, ?)
    ");
    $ins->execute([$studentId, $hours, $reason, $uid]);

    Database::logAudit($uid, 'Adjust Service Hours', "Recorded {$hours} manual service hrs for student #{$studentId}: {$reason}");
    echo json_encode(['success' => true, 'message' => "Recorded {$hours} service hour(s) successfully."]);
    exit;
}

// 6. SEND 1-CLICK COMPLIANCE REMINDER TO AT-RISK STUDENT
if ($action === 'send_risk_reminder') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $sStmt = $pdo->prepare("SELECT id, full_name, student_id_number, block_id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
    $sStmt->execute([$studentId]);
    $stu = $sStmt->fetch();
    if (!$stu) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit;
    }

    $sum = ComplianceHelper::getStudentSummary($pdo, $studentId, (int)$stu['block_id']);
    $reasonsText = !empty($sum['risk_reasons']) ? implode(', ', $sum['risk_reasons']) : 'incomplete NSTP requirements or service hours';

    $subject = 'NSTP Compliance & Attendance Alert';
    $body = "Dear {$stu['full_name']} ({$stu['student_id_number']}), our monitoring records show that your NSTP compliance status requires immediate attention ({$reasonsText}). Current Service Hours: {$sum['service_hours']}/{$sum['required_hours']} hrs; Completed Requirements: {$sum['req_completed']}/{$sum['req_total']}. Please coordinate with your NSTP Instructor immediately.";

    // Send direct message to student
    $mStmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, body) VALUES (?, ?, ?, ?)");
    $mStmt->execute([$uid, $studentId, $subject, $body]);

    // Also post a reminder notification to the student's block
    $nStmt = $pdo->prepare("
        INSERT INTO notifications (title, message, type, target_role, target_block_id, sender_name, sender_role, is_pinned, allow_comments)
        VALUES (?, ?, 'reminder', 'specific_block', ?, ?, ?, 0, 1)
    ");
    $nStmt->execute([
        "Compliance Reminder for {$stu['full_name']} ({$stu['student_id_number']})",
        $body,
        (int)$stu['block_id'],
        $user['full_name'],
        $role
    ]);

    Database::logAudit($uid, 'Send At-Risk Reminder', "Sent compliance reminder to {$stu['full_name']} ({$stu['student_id_number']})");
    echo json_encode(['success' => true, 'message' => "Compliance reminder sent to {$stu['full_name']}."]);
    exit;
}

// 7. ADMIN UPDATE SYSTEM COMPLIANCE SETTINGS
if ($action === 'update_settings') {
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Only administrators can update system compliance thresholds.']);
        exit;
    }
    $reqHours = max(1, round((float)($_POST['required_service_hours'] ?? 54), 1));
    $absThreshold = max(1, (int)($_POST['absence_alert_threshold'] ?? 3));

    $upd = $pdo->prepare("
        INSERT INTO system_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    $upd->execute(['required_service_hours', (string)$reqHours]);
    $upd->execute(['absence_alert_threshold', (string)$absThreshold]);

    Database::logAudit($uid, 'Update Compliance Settings', "Set required_service_hours={$reqHours}, absence_alert_threshold={$absThreshold}");
    echo json_encode(['success' => true, 'message' => 'System compliance settings updated.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown monitoring action.']);
