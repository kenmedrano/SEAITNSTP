<?php
/**
 * SEAIT NSTP - Profile & Password API
 */

require_once __DIR__ . '/../config/auth.php';
header('Content-Type: application/json');

$user = Auth::requireApiRole(['admin', 'instructor', 'student']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

Auth::requireCsrf();
$pdo = Database::getConnection();
$action = $_POST['action'] ?? 'update_profile';

if ($action === 'force_change_password') {
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    if (strlen($newPass) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
        exit;
    }
    if ($newPass !== $confirmPass) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }
    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?");
    $stmt->execute([$hash, $user['id']]);
    Database::logAudit((int)$user['id'], 'Password Changed', 'Completed mandatory first-login password update');
    echo json_encode(['success' => true, 'message' => 'Password updated successfully!']);
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$newPass = $_POST['new_password'] ?? '';

if ($fullName === '') {
    echo json_encode(['success' => false, 'message' => 'Full name is required.']);
    exit;
}

$avatarUrl = $user['avatar_url'];
if (!empty($_FILES['avatar_image']['name']) && $_FILES['avatar_image']['error'] === UPLOAD_ERR_OK) {
    $tmpPath = $_FILES['avatar_image']['tmp_name'];
    $size = (int)$_FILES['avatar_image']['size'];
    if ($size > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Avatar image must be 2MB or smaller.']);
        exit;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($allowed[$mime])) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, and WEBP images are allowed.']);
        exit;
    }
    $ext = $allowed[$mime];
    $fileName = 'avatar_' . (int)$user['id'] . '_' . time() . '.' . $ext;
    $destDir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    if (move_uploaded_file($tmpPath, $destDir . '/' . $fileName)) {
        $avatarUrl = 'uploads/avatars/' . $fileName;
    }
}

if ($newPass !== '') {
    if (strlen($newPass) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
        exit;
    }
    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, avatar_url = ?, password_hash = ?, must_change_password = 0 WHERE id = ?");
    $stmt->execute([$fullName, $email, $phone, $avatarUrl, $hash, $user['id']]);
} else {
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, avatar_url = ? WHERE id = ?");
    $stmt->execute([$fullName, $email, $phone, $avatarUrl, $user['id']]);
}

Database::logAudit((int)$user['id'], 'Profile Updated', "Updated profile details for {$user['username']}");
echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
