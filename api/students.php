<?php
/**
 * SEAIT NSTP - Student Profile, Credentials & Management API
 * Used by Admin (read profile/details) and Instructor (read profile, edit, reset password to password123, remove from block)
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$user = Auth::requireApiRole(['admin', 'instructor']);
$pdo = Database::getConnection();
$action = $_REQUEST['action'] ?? 'get_details';

if ($action === 'get_details') {
    $studentId = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.username, u.student_id_number, u.email, u.phone,
               u.status, u.must_change_password, u.year_level, u.component, u.created_at,
               u.block_id, u.course_id,
               b.block_name, b.schedule AS block_schedule, b.room AS block_room,
               c.code AS course_code, c.name AS course_name,
               inst.full_name AS instructor_name
        FROM users u
        LEFT JOIN blocks b ON u.block_id = b.id
        LEFT JOIN courses c ON u.course_id = c.id
        LEFT JOIN users inst ON b.instructor_id = inst.id
        WHERE u.id = ? AND u.role = 'student'
        LIMIT 1
    ");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();

    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit;
    }

    // Attendance summary
    $attStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_sessions,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_count,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) AS late_count,
            SUM(CASE WHEN status = 'Excused' THEN 1 ELSE 0 END) AS excused_count,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count
        FROM attendance
        WHERE student_id = ?
    ");
    $attStmt->execute([$studentId]);
    $att = $attStmt->fetch();

    // Activity summary
    $actStmt = $pdo->prepare("
        SELECT COUNT(*) AS submitted_count, AVG(score) AS avg_score
        FROM activity_submissions
        WHERE student_id = ?
    ");
    $actStmt->execute([$studentId]);
    $act = $actStmt->fetch();

    // Quiz summary
    $qzStmt = $pdo->prepare("
        SELECT COUNT(*) AS attempts_count, SUM(score) AS earned_points, SUM(total_points) AS max_points
        FROM quiz_attempts
        WHERE student_id = ?
    ");
    $qzStmt->execute([$studentId]);
    $qz = $qzStmt->fetch();

    echo json_encode([
        'success' => true,
        'student' => $student,
        'attendance' => $att,
        'activities' => $act,
        'quizzes' => $qz
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

Auth::requireCsrf();

if ($action === 'edit_student') {
    $studentId = (int)($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $studentIdNum = trim($_POST['student_id_number'] ?? '');
    $blockId = !empty($_POST['block_id']) ? (int)$_POST['block_id'] : null;
    $yearLevel = trim($_POST['year_level'] ?? '1st Year') ?: '1st Year';
    $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');

    if ($studentId <= 0 || $fullName === '' || $username === '') {
        echo json_encode(['success' => false, 'message' => 'Full name and username are required.']);
        exit;
    }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
    $chk->execute([$username, $studentId]);
    if ((int)$chk->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Username is already taken.']);
        exit;
    }

    if ($studentIdNum !== '') {
        $chkSid = $pdo->prepare("SELECT COUNT(*) FROM users WHERE student_id_number = ? AND id != ?");
        $chkSid->execute([$studentIdNum, $studentId]);
        if ((int)$chkSid->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Student ID Number is already assigned to another student.']);
            exit;
        }
    }

    $courseId = null;
    $component = 'CWTS';
    if ($blockId) {
        $bStmt = $pdo->prepare("SELECT course_id, component FROM blocks WHERE id = ?");
        $bStmt->execute([$blockId]);
        $bRow = $bStmt->fetch();
        if ($bRow) {
            $courseId = (int)$bRow['course_id'];
            $component = $bRow['component'];
        }
    }

    $pdo->beginTransaction();
    if ($courseId) {
        $upd = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, student_id_number = COALESCE(NULLIF(?, ''), student_id_number), block_id = ?, course_id = ?, component = ?, year_level = ?, status = ?, email = ?, phone = ? WHERE id = ? AND role = 'student'");
        $upd->execute([$fullName, $username, $studentIdNum, $blockId, $courseId, $component, $yearLevel, $status, $email ?: null, $phone ?: null, $studentId]);
        $pdo->prepare("UPDATE student_profiles SET student_id_number = COALESCE(NULLIF(?, ''), student_id_number), block_id = ?, course_id = ?, component = ?, year_level = ? WHERE user_id = ?")->execute([$studentIdNum, $blockId, $courseId, $component, $yearLevel, $studentId]);
    } else {
        $upd = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, student_id_number = COALESCE(NULLIF(?, ''), student_id_number), block_id = ?, year_level = ?, status = ?, email = ?, phone = ? WHERE id = ? AND role = 'student'");
        $upd->execute([$fullName, $username, $studentIdNum, $blockId, $yearLevel, $status, $email ?: null, $phone ?: null, $studentId]);
        $pdo->prepare("UPDATE student_profiles SET student_id_number = COALESCE(NULLIF(?, ''), student_id_number), block_id = ?, year_level = ? WHERE user_id = ?")->execute([$studentIdNum, $blockId, $yearLevel, $studentId]);
    }

    if ($newPass !== '') {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ? AND role = 'student'")->execute([$hash, $studentId]);
    }

    $pdo->commit();

    Database::logAudit((int)$user['id'], 'Edit Student', "Updated student {$fullName} (@{$username})");
    echo json_encode(['success' => true, 'message' => 'Student record updated successfully.']);
    exit;
}

if ($action === 'delete_student') {
    $studentId = (int)($_POST['id'] ?? 0);
    $stStmt = $pdo->prepare("SELECT id, full_name, username, student_id_number, block_id FROM users WHERE id = ? AND role = 'student'");
    $stStmt->execute([$studentId]);
    $stRow = $stStmt->fetch();
    if (!$stRow) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit;
    }

    if ($user['role'] === 'instructor') {
        $allowedBlocks = Auth::instructorBlockIds((int)$user['id']);
        if (!empty($stRow['block_id']) && !in_array((int)$stRow['block_id'], $allowedBlocks, true)) {
            echo json_encode(['success' => false, 'message' => 'You can only delete students in your assigned blocks.']);
            exit;
        }
    }

    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM attendance WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM activity_submissions WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM quiz_attempts WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM student_requirements WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM service_hours WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM notification_reads WHERE user_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM notification_comments WHERE user_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$studentId, $studentId]);
    $pdo->prepare("DELETE FROM student_profiles WHERE user_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$studentId]);
    $pdo->commit();

    Database::logAudit((int)$user['id'], 'Delete Student', "Deleted student {$stRow['full_name']} ({$stRow['student_id_number']} / @{$stRow['username']})");
    echo json_encode(['success' => true, 'message' => "Student {$stRow['full_name']} has been deleted."]);
    exit;
}

if ($action === 'reset_password') {
    $studentId = (int)($_POST['id'] ?? 0);
    $defaultPass = 'password123';
    $hash = password_hash($defaultPass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ? AND role = 'student'");
    $stmt->execute([$hash, $studentId]);

    Database::logAudit((int)$user['id'], 'Reset Student Password', "Reset password to default (password123) for student ID #{$studentId}");
    echo json_encode([
        'success' => true,
        'temp_password' => $defaultPass,
        'message' => 'Student password reset to default: password123'
    ]);
    exit;
}

if ($action === 'remove_from_block') {
    $studentId = (int)($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE users SET block_id = NULL WHERE id = ? AND role = 'student'")->execute([$studentId]);
    $pdo->prepare("UPDATE student_profiles SET block_id = NULL WHERE user_id = ?")->execute([$studentId]);

    Database::logAudit((int)$user['id'], 'Remove Student From Block', "Removed student #{$studentId} from block");
    echo json_encode(['success' => true, 'message' => 'Student removed from block (set to unassigned).']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
