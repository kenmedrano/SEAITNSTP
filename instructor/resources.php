<?php
/**
 * SEAIT NSTP – Instructor Learning Resources Management (§4.1)
 * Upload, edit, publish/unpublish, and delete learning modules, instructional materials,
 * and activity guidelines for the instructor's blocks.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$myBlocks = [];
if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();
}

$categories = $pdo->query("SELECT * FROM resource_categories ORDER BY name ASC")->fetchAll();

$filterCategory = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$filterType = trim($_GET['resource_type'] ?? '');
$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;

$sql = "
    SELECT lr.*, rc.name AS category_name, b.block_name, u.full_name AS uploader_name
    FROM learning_resources lr
    JOIN resource_categories rc ON lr.category_id = rc.id
    LEFT JOIN blocks b ON lr.block_id = b.id
    LEFT JOIN users u ON lr.uploaded_by = u.id
    WHERE (lr.uploaded_by = ? OR lr.block_id IS NULL" . (!empty($blockIds) ? " OR lr.block_id IN (" . implode(',', array_map('intval', $blockIds)) . ")" : "") . ")
";
$params = [$uid];

if ($filterCategory > 0) {
    $sql .= " AND lr.category_id = ?";
    $params[] = $filterCategory;
}
if ($filterType !== '') {
    $sql .= " AND lr.resource_type = ?";
    $params[] = $filterType;
}
if ($filterBlock > 0) {
    $sql .= " AND lr.block_id = ?";
    $params[] = $filterBlock;
}
$sql .= " ORDER BY lr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

$typeLabels = [
    'module' => 'Module',
    'instructional_material' => 'Instructional Material',
    'assignment_guide' => 'Assignment Guide',
    'activity_guideline' => 'Activity Guideline',
    'other' => 'Other'
];

$pageTitle = 'Learning Resources';
$activeTab = 'learning';
$activeSubTab = 'resources';
$toolbarShowSearch = false;
$toolbarClass = 'toolbar-inline-row learning-toolbar';
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;align-items:center;width:100%;margin:0;">
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()" style="width:100%;min-width:0;">
            <option value="0" ' . ($filterBlock === 0 ? 'selected' : '') . '>All My Blocks (' . count($myBlocks) . ')</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($filterBlock === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $myBlocks)) . '
        </select>
    </form>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-primary" onclick="openModal(\'uploadResourceModal\')" style="white-space:nowrap;">
        <i class="fa-solid fa-cloud-arrow-up"></i> <span class="btn-label-text">Upload<span class="btn-label-text-long"> Resource</span></span>
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Learning Hub Shortcut Bar -->
    <div class="action-btn-grid-3">
        <a href="<?= BASE_URL ?>/app/instructor/resources.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-book-open"></i> Resources
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/activities.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/quizzes.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-book-open-reader" style="color:var(--primary);margin-right:8px;"></i>NSTP Learning Materials &amp; Modules</h2>
                <span class="card-subtitle-text">Upload PDF, Word, PowerPoint, Excel, Image, or MP4 resources (up to 10 MB) for your handled blocks</span>
            </div>
            <span class="badge badge-cyan"><?= count($resources) ?> Material(s)</span>
        </div>

        <div style="padding:16px;" class="mobile-list-grid">
            <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-folder-open"></i></div>
                    <h3>No Learning Resources Found</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Tap "Upload Resource" to share modules, guidelines, or forms with your blocks.</p>
                </div>
            <?php else: ?>
                <?php foreach ($resources as $r): ?>
                    <?php
                        $isOwner = ((int)$r['uploaded_by'] === $uid) || (!empty($r['block_id']) && in_array((int)$r['block_id'], $blockIds, true));
                        $sizeKb = max(1, round(((int)$r['file_size']) / 1024));
                        $sizeLabel = $sizeKb >= 1024 ? round($sizeKb / 1024, 2) . ' MB' : $sizeKb . ' KB';
                        $editPayload = [
                            'id' => (int)$r['id'],
                            'title' => $r['title'],
                            'description' => $r['description'] ?? '',
                            'category_id' => (int)$r['category_id'],
                            'resource_type' => $r['resource_type'],
                            'block_id' => $r['block_id'] ? (int)$r['block_id'] : 'all',
                            'status' => $r['status']
                        ];
                    ?>
                    <div class="mobile-list-card filterable-card" style="cursor:default;flex-direction:column;align-items:stretch;gap:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                            <div style="display:flex;gap:12px;align-items:flex-start;flex:1;min-width:200px;">
                                <div class="stat-icon-wrap tile-cyan" style="width:42px;height:42px;min-width:42px;border-radius:12px;font-size:17px;">
                                    <i class="fa-solid fa-file-lines"></i>
                                </div>
                                <div style="min-width:0;flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <strong style="font-size:.95rem;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($r['title']) ?></strong>
                                        <span class="badge badge-purple"><?= htmlspecialchars($r['category_name']) ?></span>
                                        <span class="badge badge-cyan"><?= htmlspecialchars($typeLabels[$r['resource_type']] ?? 'Material') ?></span>
                                        <span class="badge <?= $r['status'] === 'published' ? 'badge-present' : 'badge-late' ?>">
                                            <?= strtoupper(htmlspecialchars($r['status'])) ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($r['description'])): ?>
                                        <p style="font-size:.82rem;color:var(--text-muted);margin:4px 0 0;line-height:1.45;overflow-wrap:anywhere;">
                                            <?= nl2br(htmlspecialchars($r['description'])) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="block-card-actions">
                                <a href="<?= BASE_URL ?>/api/resources.php?action=download&id=<?= (int)$r['id'] ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">
                                    <i class="fa-solid fa-download"></i> Download
                                </a>
                                <?php if ($isOwner): ?>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleResourcePublish(<?= (int)$r['id'] ?>)">
                                        <i class="fa-solid <?= $r['status'] === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                        <?= $r['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick='openEditResourceModal(<?= htmlspecialchars(json_encode($editPayload), ENT_QUOTES) ?>)'>
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="deleteResource(<?= (int)$r['id'] ?>)">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-top:8px;border-top:1px solid var(--border-light);font-size:.75rem;color:var(--text-subtle);">
                            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                                <span><i class="fa-solid fa-cubes" style="margin-right:4px;color:var(--primary);"></i><?= htmlspecialchars($r['block_name'] ?: 'All Handled Blocks') ?></span>
                                <span><i class="fa-solid fa-paperclip" style="margin-right:4px;"></i><?= htmlspecialchars($r['file_name']) ?> (<?= $sizeLabel ?>)</span>
                                <span><i class="fa-solid fa-download" style="margin-right:4px;color:var(--accent-emerald);"></i><?= (int)$r['download_count'] ?> downloads</span>
                            </div>
                            <span>Uploaded by <?= htmlspecialchars($r['uploader_name'] ?: 'Instructor') ?> &bull; <?= date('M d, Y', strtotime($r['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Upload Learning Resource Modal -->
<div class="modal-backdrop" id="uploadResourceModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-cloud-arrow-up" style="color:var(--primary);margin-right:8px;"></i>Upload Learning Resource</h3>
            <button type="button" class="modal-close-btn" data-close-modal="uploadResourceModal">&times;</button>
        </div>
        <form onsubmit="submitUploadResource(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="upload">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Resource Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. NSTP Common Module 2: DRRM & First Aid" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-control" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Resource Type *</label>
                        <select name="resource_type" class="form-control" required>
                            <?php foreach ($typeLabels as $k => $v): ?>
                                <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Target Block</label>
                        <select name="block_id" class="form-control">
                            <option value="all">All My Handled Blocks</option>
                            <?php foreach ($myBlocks as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?> (<?= htmlspecialchars($b['component']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Visibility Status</label>
                        <select name="status" class="form-control">
                            <option value="published">Published (Visible to Students)</option>
                            <option value="draft">Draft (Hidden)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Description / Instructions</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Brief summary or reading instructions for students..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Resource File (PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, JPG, PNG, MP4 &le; 10 MB) *</label>
                    <input type="file" name="resource_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.mp4" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="uploadResourceModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-upload"></i> Upload Resource</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Learning Resource Modal -->
<div class="modal-backdrop" id="editResourceModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary);margin-right:8px;"></i>Edit Learning Resource</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editResourceModal">&times;</button>
        </div>
        <form onsubmit="submitEditResource(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editResId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Resource Title *</label>
                    <input type="text" name="title" id="editResTitle" class="form-control" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category_id" id="editResCat" class="form-control" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Resource Type *</label>
                        <select name="resource_type" id="editResType" class="form-control" required>
                            <?php foreach ($typeLabels as $k => $v): ?>
                                <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Target Block</label>
                        <select name="block_id" id="editResBlock" class="form-control">
                            <option value="all">All My Handled Blocks</option>
                            <?php foreach ($myBlocks as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editResStatus" class="form-control">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="editResDesc" rows="3" class="form-control"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Replace File <span style="font-weight:400;color:var(--text-muted);">(optional, leave empty to keep current)</span></label>
                    <input type="file" name="resource_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.mp4">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="editResourceModal">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function openEditResourceModal(r) {
    document.getElementById('editResId').value = r.id;
    document.getElementById('editResTitle').value = r.title;
    document.getElementById('editResDesc').value = r.description || '';
    document.getElementById('editResCat').value = r.category_id;
    document.getElementById('editResType').value = r.resource_type;
    document.getElementById('editResBlock').value = r.block_id;
    document.getElementById('editResStatus').value = r.status;
    openModal('editResourceModal');
}

async function submitUploadResource(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('uploadResourceModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Upload failed', 'error');
    }
}

async function submitEditResource(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('editResourceModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Update failed', 'error');
    }
}

async function toggleResourcePublish(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_status');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Error updating status', 'error');
    }
}

async function deleteResource(id) {
    if (!confirm('Delete this learning resource permanently?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Delete failed', 'error');
    }
}
</script>
