<?php
/**
 * SEAIT NSTP – Student Learning Hub & Resources (§4.1)
 * Displays published learning resources for the student's block grouped by category,
 * with search, category/type filters, download counter, and shortcuts to
 * Assignments and Timed Quizzes.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

$categories = $pdo->query("SELECT * FROM resource_categories ORDER BY name ASC")->fetchAll();
$filterCategory = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$filterType = trim($_GET['resource_type'] ?? '');

$sql = "
    SELECT lr.*, rc.name AS category_name, b.block_name, u.full_name AS uploader_name
    FROM learning_resources lr
    JOIN resource_categories rc ON lr.category_id = rc.id
    LEFT JOIN blocks b ON lr.block_id = b.id
    LEFT JOIN users u ON lr.uploaded_by = u.id
    WHERE lr.status = 'published'
      AND (lr.block_id IS NULL OR lr.block_id = ?)
";
$params = [$blockId];
if ($filterCategory > 0) {
    $sql .= " AND lr.category_id = ?";
    $params[] = $filterCategory;
}
if ($filterType !== '') {
    $sql .= " AND lr.resource_type = ?";
    $params[] = $filterType;
}
$sql .= " ORDER BY rc.name ASC, lr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// Group by category name
$groupedResources = [];
foreach ($resources as $r) {
    $groupedResources[$r['category_name']][] = $r;
}

$typeLabels = [
    'module' => 'Module',
    'instructional_material' => 'Instructional Material',
    'assignment_guide' => 'Assignment Guide',
    'activity_guideline' => 'Activity Guideline',
    'other' => 'Other'
];

$pageTitle = 'Learning Hub & Resources';
$activeTab = 'learning';
$activeSubTab = 'resources';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;width:100%;">
        <select name="category_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Categories</option>
            ' . implode('', array_map(fn($c) => '<option value="' . (int)$c['id'] . '" ' . ($filterCategory === (int)$c['id'] ? 'selected' : '') . '>' . htmlspecialchars($c['name']) . '</option>', $categories)) . '
        </select>
        <select name="resource_type" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Resource Types</option>
            ' . implode('', array_map(fn($k, $v) => '<option value="' . htmlspecialchars($k) . '" ' . ($filterType === $k ? 'selected' : '') . '>' . htmlspecialchars($v) . '</option>', array_keys($typeLabels), array_values($typeLabels))) . '
        </select>
    </form>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Unified Learning Shortcut Bar linking Resources, Assignments & Quizzes (§4.1) -->
    <div class="action-btn-grid-3">
        <a href="<?= BASE_URL ?>/app/student/resources.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-book-open"></i> Resources
        </a>
        <a href="<?= BASE_URL ?>/app/student/activities.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/student/quizzes.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <?php if (empty($groupedResources)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-book-open"></i></div>
            <h3>No Published Resources Yet</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Your NSTP instructor has not published learning modules matching your filter yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($groupedResources as $catName => $items): ?>
            <div class="card-container">
                <div class="card-header-block">
                    <div>
                        <h2 class="card-title-text"><i class="fa-solid fa-folder-tree" style="color:var(--primary);margin-right:8px;"></i><?= htmlspecialchars($catName) ?></h2>
                        <span class="card-subtitle-text">Official NSTP handouts and materials for <?= htmlspecialchars($user['block_name'] ?: 'your block') ?></span>
                    </div>
                    <span class="badge badge-purple"><?= count($items) ?> File(s)</span>
                </div>

                <div style="padding:16px;" class="mobile-list-grid">
                    <?php foreach ($items as $r): ?>
                        <?php
                            $sizeKb = max(1, round(((int)$r['file_size']) / 1024));
                            $sizeLabel = $sizeKb >= 1024 ? round($sizeKb / 1024, 2) . ' MB' : $sizeKb . ' KB';
                        ?>
                        <div class="mobile-list-card filterable-card" style="cursor:default;flex-direction:column;align-items:stretch;gap:10px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                                <div style="display:flex;gap:12px;align-items:flex-start;flex:1;min-width:200px;">
                                    <div class="stat-icon-wrap tile-emerald" style="width:42px;height:42px;min-width:42px;border-radius:12px;font-size:17px;">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </div>
                                    <div style="min-width:0;flex:1;">
                                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                            <strong style="font-size:.95rem;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($r['title']) ?></strong>
                                            <span class="badge badge-cyan"><?= htmlspecialchars($typeLabels[$r['resource_type']] ?? 'Module') ?></span>
                                            <span class="badge badge-cwts">.<?= strtoupper(htmlspecialchars($r['file_ext'])) ?></span>
                                        </div>
                                        <?php if (!empty($r['description'])): ?>
                                            <p style="font-size:.82rem;color:var(--text-muted);margin:4px 0 0;line-height:1.45;overflow-wrap:anywhere;">
                                                <?= nl2br(htmlspecialchars($r['description'])) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <a href="<?= BASE_URL ?>/api/resources.php?action=download&id=<?= (int)$r['id'] ?>" class="btn btn-primary btn-sm" style="text-decoration:none;">
                                    <i class="fa-solid fa-download"></i> Download
                                </a>
                            </div>

                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-top:8px;border-top:1px solid var(--border-light);font-size:.75rem;color:var(--text-subtle);">
                                <span><i class="fa-solid fa-paperclip" style="margin-right:4px;"></i><?= htmlspecialchars($r['file_name']) ?> (<?= $sizeLabel ?>) &bull; <?= (int)$r['download_count'] ?> downloads</span>
                                <span>By <?= htmlspecialchars($r['uploader_name'] ?: 'NSTP Instructor') ?> &bull; <?= date('M d, Y', strtotime($r['created_at'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
