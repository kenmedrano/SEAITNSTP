<?php
/**
 * SEAIT NSTP – Admin Learning Resources & Category Management (§4.1)
 * View all uploaded resources across blocks, filter/search, download, delete,
 * and manage resource categories (add, rename, delete if unused).
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$categories = $pdo->query("
    SELECT rc.*,
           (SELECT COUNT(*) FROM learning_resources lr WHERE lr.category_id = rc.id) AS resource_count
    FROM resource_categories rc
    ORDER BY rc.name ASC
")->fetchAll();

$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();

$filterCategory = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$filterType = trim($_GET['resource_type'] ?? '');
$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;

$sql = "
    SELECT lr.*, rc.name AS category_name, b.block_name, u.full_name AS uploader_name
    FROM learning_resources lr
    JOIN resource_categories rc ON lr.category_id = rc.id
    LEFT JOIN blocks b ON lr.block_id = b.id
    LEFT JOIN users u ON lr.uploaded_by = u.id
    WHERE 1=1
";
$params = [];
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

$pageTitle = 'Learning Resources Repository';
$activeTab = 'learning';
$activeSubTab = 'resources';
$toolbarSearchPlaceholder = 'Search resources by title, uploader, or file...';
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <select name="category_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Categories</option>
            ' . implode('', array_map(fn($c) => '<option value="' . (int)$c['id'] . '" ' . ($filterCategory === (int)$c['id'] ? 'selected' : '') . '>' . htmlspecialchars($c['name']) . '</option>', $categories)) . '
        </select>
        <select name="resource_type" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Types</option>
            ' . implode('', array_map(fn($k, $v) => '<option value="' . htmlspecialchars($k) . '" ' . ($filterType === $k ? 'selected' : '') . '>' . htmlspecialchars($v) . '</option>', array_keys($typeLabels), array_values($typeLabels))) . '
        </select>
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Blocks</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($filterBlock === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $blocks)) . '
        </select>
    </form>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick="openModal(\'manageCategoriesModal\')">
        <i class="fa-solid fa-tags"></i> Manage Categories
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-book-open" style="color:var(--primary);margin-right:8px;"></i>All NSTP Learning Resources</h2>
                <span class="card-subtitle-text">Centralized repository of learning modules, instructional materials, and guidelines across all blocks</span>
            </div>
            <span class="badge badge-cyan"><?= count($resources) ?> Total Resource(s)</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Resource Title</th>
                        <th>Category &amp; Type</th>
                        <th>Target Block</th>
                        <th>Uploaded By</th>
                        <th>File / Downloads</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($resources)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--text-muted);">No learning resources found matching your filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($resources as $r): ?>
                            <?php
                                $sizeKb = max(1, round(((int)$r['file_size']) / 1024));
                                $sizeLabel = $sizeKb >= 1024 ? round($sizeKb / 1024, 2) . ' MB' : $sizeKb . ' KB';
                            ?>
                            <tr>
                                <td data-label="Title">
                                    <div style="font-weight:700;color:var(--text-main);"><?= htmlspecialchars($r['title']) ?></div>
                                    <?php if (!empty($r['description'])): ?>
                                        <div style="font-size:.76rem;color:var(--text-muted);max-width:340px;overflow-wrap:anywhere;">
                                            <?= htmlspecialchars(mb_strimwidth($r['description'], 0, 95, '...')) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Category">
                                    <span class="badge badge-purple"><?= htmlspecialchars($r['category_name']) ?></span>
                                    <div style="font-size:.74rem;color:var(--text-muted);margin-top:3px;"><?= htmlspecialchars($typeLabels[$r['resource_type']] ?? 'Module') ?></div>
                                </td>
                                <td data-label="Block">
                                    <span class="badge badge-cwts"><?= htmlspecialchars($r['block_name'] ?: 'All Blocks') ?></span>
                                </td>
                                <td data-label="Uploader">
                                    <div style="font-weight:600;"><?= htmlspecialchars($r['uploader_name'] ?: 'Instructor') ?></div>
                                    <div style="font-size:.73rem;color:var(--text-subtle);"><?= date('M d, Y', strtotime($r['created_at'])) ?></div>
                                </td>
                                <td data-label="File">
                                    <div style="font-size:.8rem;font-weight:600;"><?= htmlspecialchars($r['file_name']) ?></div>
                                    <div style="font-size:.73rem;color:var(--accent-emerald);"><?= $sizeLabel ?> &bull; <?= (int)$r['download_count'] ?> downloads</div>
                                </td>
                                <td data-label="Status">
                                    <span class="badge <?= $r['status'] === 'published' ? 'badge-present' : 'badge-late' ?>">
                                        <?= strtoupper(htmlspecialchars($r['status'])) ?>
                                    </span>
                                </td>
                                <td data-label="Actions" style="text-align:right;">
                                    <div style="display:inline-flex;gap:6px;">
                                        <a href="<?= BASE_URL ?>/api/resources.php?action=download&id=<?= (int)$r['id'] ?>" class="btn btn-secondary btn-sm" title="Download">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="adminDeleteResource(<?= (int)$r['id'] ?>)" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Manage Categories Modal -->
<div class="modal-backdrop" id="manageCategoriesModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-tags" style="color:var(--primary);margin-right:8px;"></i>Manage Resource Categories</h3>
            <button type="button" class="modal-close-btn" data-close-modal="manageCategoriesModal">&times;</button>
        </div>
        <div class="modal-body">
            <form onsubmit="submitAddCategory(event)" class="inline-input-btn-row">
                <input type="text" id="newCatNameInput" class="form-control" placeholder="New category name..." required>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add</button>
            </form>

            <div style="display:flex;flex-direction:column;gap:8px;margin-top:8px;">
                <?php foreach ($categories as $cat): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                        <div style="flex:1;min-width:0;">
                            <input type="text" id="catName_<?= (int)$cat['id'] ?>" class="form-control" value="<?= htmlspecialchars($cat['name']) ?>" style="height:36px;font-size:.86rem;">
                        </div>
                        <span class="badge badge-cyan"><?= (int)$cat['resource_count'] ?> file(s)</span>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="renameCategory(<?= (int)$cat['id'] ?>)">
                            <i class="fa-solid fa-floppy-disk"></i> Save
                        </button>
                        <?php if ((int)$cat['resource_count'] === 0): ?>
                            <button type="button" class="btn btn-danger btn-sm" onclick="deleteCategory(<?= (int)$cat['id'] ?>)">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="manageCategoriesModal">Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
async function adminDeleteResource(id) {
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

async function submitAddCategory(e) {
    e.preventDefault();
    const name = document.getElementById('newCatNameInput').value.trim();
    if (!name) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'add_category');
    fd.append('name', name);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Could not add category', 'error');
    }
}

async function renameCategory(id) {
    const name = document.getElementById('catName_' + id).value.trim();
    if (!name) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'rename_category');
    fd.append('id', id);
    fd.append('name', name);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
    } else {
        showToast(data.message || 'Rename failed', 'error');
    }
}

async function deleteCategory(id) {
    if (!confirm('Delete this unused category?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_category');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/resources.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Cannot delete category', 'error');
    }
}
</script>
