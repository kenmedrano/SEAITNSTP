<?php
/**
 * SEAIT NSTP - Learning Management Resources & Categories API (§4.1)
 * Handles resource uploads (strict extension + finfo MIME validation, <= 10 MB,
 * random filename), edits, publish/unpublish, deletion, category CRUD (Admin),
 * and permission-checked file downloads with download counter increment.
 */

require_once __DIR__ . '/../config/auth.php';

$pdo = Database::getConnection();

// Handle GET download action (permission-checked file streaming + counter increment)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'download') {
    $user = Auth::requireRole(['admin', 'instructor', 'student']);
    $uid = (int)$user['id'];
    $role = $user['role'];
    $id = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT lr.*, b.instructor_id AS block_instructor_id
        FROM learning_resources lr
        LEFT JOIN blocks b ON lr.block_id = b.id
        WHERE lr.id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $res = $stmt->fetch();

    if (!$res) {
        http_response_code(404);
        die('Learning resource not found.');
    }

    // Role & block permission check
    if ($role === 'student') {
        $stuBlockId = (int)($user['block_id'] ?? 0);
        if ($res['status'] !== 'published') {
            http_response_code(403);
            die('This learning resource is not published.');
        }
        if ($res['block_id'] !== null && (int)$res['block_id'] !== $stuBlockId) {
            http_response_code(403);
            die('Access denied: This resource belongs to another NSTP block.');
        }
    } elseif ($role === 'instructor') {
        $myBlocks = Auth::instructorBlockIds($uid);
        $canAccess = ((int)$res['uploaded_by'] === $uid)
            || ($res['block_id'] === null)
            || in_array((int)$res['block_id'], $myBlocks, true);
        if (!$canAccess) {
            http_response_code(403);
            die('Access denied to this block resource.');
        }
    }

    // Increment download_count
    $pdo->prepare("UPDATE learning_resources SET download_count = download_count + 1 WHERE id = ?")->execute([$id]);
    Database::logAudit($uid, 'Download Resource', "Downloaded learning resource #{$id} ({$res['title']})");

    $absPath = realpath(__DIR__ . '/../' . ltrim($res['file_path'], '/\\'));
    $projectRoot = realpath(__DIR__ . '/..');
    if (!$absPath || !$projectRoot || strpos($absPath, $projectRoot) !== 0 || !is_file($absPath)) {
        http_response_code(404);
        die('Resource file is missing on server.');
    }

    $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $res['file_name'] ?: basename($absPath));
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $absPath) : 'application/octet-stream';
    if ($finfo) {
        finfo_close($finfo);
    }

    header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($absPath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($absPath);
    exit;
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

/**
 * Validate uploaded resource file by extension, size (<= 10 MB), and real MIME type.
 */
function handleResourceFileUpload(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed or no file selected.'];
    }
    $maxBytes = 10 * 1024 * 1024; // 10 MB
    if ($file['size'] > $maxBytes || $file['size'] <= 0) {
        return ['success' => false, 'message' => 'File size must be between 1 byte and 10 MB.'];
    }

    $origName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedMimeMap = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'mp4'  => ['video/mp4']
    ];

    if (!isset($allowedMimeMap[$ext])) {
        return ['success' => false, 'message' => 'Unsupported file extension. Allowed: PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, JPG, PNG, MP4.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!in_array($realMime, $allowedMimeMap[$ext], true)) {
        return ['success' => false, 'message' => "Security check failed: File MIME type ({$realMime}) does not match .{$ext}."];
    }

    $targetDir = __DIR__ . '/../uploads/resources';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $randomFileName = 'res_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $destPath = $targetDir . '/' . $randomFileName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false, 'message' => 'Could not save uploaded file on server.'];
    }

    return [
        'success'   => true,
        'file_path' => 'uploads/resources/' . $randomFileName,
        'file_name' => $origName,
        'file_size' => (int)$file['size'],
        'file_ext'  => $ext
    ];
}

// 1. UPLOAD RESOURCE
if ($action === 'upload') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $resourceType = $_POST['resource_type'] ?? 'module';
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $rawBlockId = $_POST['block_id'] ?? '';
    $blockId = ($rawBlockId === '' || $rawBlockId === 'all' || (int)$rawBlockId === 0) ? null : (int)$rawBlockId;

    $validTypes = ['module', 'instructional_material', 'assignment_guide', 'activity_guideline', 'other'];
    if (!in_array($resourceType, $validTypes, true)) {
        $resourceType = 'module';
    }

    if ($title === '' || $categoryId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Resource title and category are required.']);
        exit;
    }

    if ($role === 'instructor' && $blockId !== null && !in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'You can only upload resources to your assigned blocks.']);
        exit;
    }

    if (empty($_FILES['resource_file'])) {
        echo json_encode(['success' => false, 'message' => 'Please select a file to upload (max 10 MB).']);
        exit;
    }

    $upload = handleResourceFileUpload($_FILES['resource_file']);
    if (!$upload['success']) {
        echo json_encode($upload);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO learning_resources
            (block_id, uploaded_by, category_id, title, description, resource_type, file_path, file_name, file_size, file_ext, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $blockId,
        $uid,
        $categoryId,
        $title,
        $description ?: null,
        $resourceType,
        $upload['file_path'],
        $upload['file_name'],
        $upload['file_size'],
        $upload['file_ext'],
        $status
    ]);

    Database::logAudit($uid, 'Upload Learning Resource', "Uploaded '{$title}' ({$upload['file_name']})");
    echo json_encode(['success' => true, 'message' => 'Learning resource uploaded successfully.']);
    exit;
}

// 2. EDIT RESOURCE
if ($action === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $resourceType = $_POST['resource_type'] ?? 'module';
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $rawBlockId = $_POST['block_id'] ?? '';
    $blockId = ($rawBlockId === '' || $rawBlockId === 'all' || (int)$rawBlockId === 0) ? null : (int)$rawBlockId;

    $chk = $pdo->prepare("SELECT * FROM learning_resources WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $existing = $chk->fetch();

    if (!$existing) {
        echo json_encode(['success' => false, 'message' => 'Resource not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$existing['uploaded_by'] !== $uid && !in_array((int)$existing['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'You can only edit resources for your assigned blocks.']);
        exit;
    }
    if ($role === 'instructor' && $blockId !== null && !in_array($blockId, $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid block selection.']);
        exit;
    }

    $validTypes = ['module', 'instructional_material', 'assignment_guide', 'activity_guideline', 'other'];
    if (!in_array($resourceType, $validTypes, true)) {
        $resourceType = 'module';
    }

    $filePath = $existing['file_path'];
    $fileName = $existing['file_name'];
    $fileSize = (int)$existing['file_size'];
    $fileExt  = $existing['file_ext'];

    if (!empty($_FILES['resource_file']['name'])) {
        $upload = handleResourceFileUpload($_FILES['resource_file']);
        if (!$upload['success']) {
            echo json_encode($upload);
            exit;
        }
        $filePath = $upload['file_path'];
        $fileName = $upload['file_name'];
        $fileSize = $upload['file_size'];
        $fileExt  = $upload['file_ext'];
    }

    $stmt = $pdo->prepare("
        UPDATE learning_resources
        SET block_id = ?, category_id = ?, title = ?, description = ?, resource_type = ?,
            file_path = ?, file_name = ?, file_size = ?, file_ext = ?, status = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $blockId,
        $categoryId,
        $title,
        $description ?: null,
        $resourceType,
        $filePath,
        $fileName,
        $fileSize,
        $fileExt,
        $status,
        $id
    ]);

    Database::logAudit($uid, 'Edit Learning Resource', "Updated resource #{$id} ('{$title}')");
    echo json_encode(['success' => true, 'message' => 'Learning resource updated successfully.']);
    exit;
}

// 3. TOGGLE PUBLISH / DRAFT
if ($action === 'toggle_status') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT id, title, uploaded_by, status FROM learning_resources WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $res = $chk->fetch();

    if (!$res) {
        echo json_encode(['success' => false, 'message' => 'Resource not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$res['uploaded_by'] !== $uid) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized resource modification.']);
        exit;
    }

    $newStatus = ($res['status'] === 'published') ? 'draft' : 'published';
    $pdo->prepare("UPDATE learning_resources SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
    Database::logAudit($uid, 'Toggle Resource Status', "Set resource #{$id} ('{$res['title']}') to {$newStatus}");
    echo json_encode(['success' => true, 'status' => $newStatus, 'message' => "Resource marked as " . ucfirst($newStatus) . "."]);
    exit;
}

// 4. DELETE RESOURCE
if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $chk = $pdo->prepare("SELECT * FROM learning_resources WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    $res = $chk->fetch();

    if (!$res) {
        echo json_encode(['success' => false, 'message' => 'Resource not found.']);
        exit;
    }
    if ($role === 'instructor' && (int)$res['uploaded_by'] !== $uid && !in_array((int)$res['block_id'], $allowedBlocks, true)) {
        echo json_encode(['success' => false, 'message' => 'You can only delete resources for your assigned blocks.']);
        exit;
    }

    $pdo->prepare("DELETE FROM learning_resources WHERE id = ?")->execute([$id]);
    // Remove non-sample uploaded file
    if (!empty($res['file_path']) && strpos($res['file_path'], 'sample_') === false) {
        $full = __DIR__ . '/../' . ltrim($res['file_path'], '/\\');
        if (is_file($full)) {
            @unlink($full);
        }
    }

    Database::logAudit($uid, 'Delete Learning Resource', "Deleted resource #{$id} ('{$res['title']}')");
    echo json_encode(['success' => true, 'message' => 'Learning resource deleted.']);
    exit;
}

// 5. ADMIN CATEGORY MANAGEMENT (add, rename, delete if unused)
if (in_array($action, ['add_category', 'rename_category', 'delete_category'], true)) {
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Only administrators can manage resource categories.']);
        exit;
    }

    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Category name is required.']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO resource_categories (name, created_by) VALUES (?, ?)");
            $stmt->execute([$name, $uid]);
            Database::logAudit($uid, 'Add Resource Category', "Created category '{$name}'");
            echo json_encode(['success' => true, 'message' => "Category '{$name}' added."]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Category name already exists.']);
        }
        exit;
    }

    if ($action === 'rename_category') {
        $catId = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($catId <= 0 || $name === '') {
            echo json_encode(['success' => false, 'message' => 'Category ID and new name are required.']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("UPDATE resource_categories SET name = ? WHERE id = ?");
            $stmt->execute([$name, $catId]);
            Database::logAudit($uid, 'Rename Resource Category', "Renamed category #{$catId} to '{$name}'");
            echo json_encode(['success' => true, 'message' => 'Category renamed successfully.']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Category name already in use.']);
        }
        exit;
    }

    if ($action === 'delete_category') {
        $catId = (int)($_POST['id'] ?? 0);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM learning_resources WHERE category_id = ?");
        $cntStmt->execute([$catId]);
        $usedCount = (int)$cntStmt->fetchColumn();
        if ($usedCount > 0) {
            echo json_encode(['success' => false, 'message' => "Cannot delete category: {$usedCount} resource(s) still use it."]);
            exit;
        }
        $pdo->prepare("DELETE FROM resource_categories WHERE id = ?")->execute([$catId]);
        Database::logAudit($uid, 'Delete Resource Category', "Deleted unused category #{$catId}");
        echo json_encode(['success' => true, 'message' => 'Category deleted.']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Unknown resource action.']);
