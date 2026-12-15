<?php
/**
 * SEAIT NSTP - Instructor App: Activities & Submissions (§4.5)
 * Create activities with a due date and view/grade student submissions.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$selectedBlockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$myBlocks = [];
$activities = [];
$submissionsByActivity = [];

if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();

    if ($selectedBlockId > 0 && in_array($selectedBlockId, $blockIds, true)) {
        $aStmt = $pdo->prepare("
            SELECT a.*, b.block_name,
                   (SELECT COUNT(*) FROM activity_submissions s WHERE s.activity_id = a.id) AS submission_count
            FROM activities a
            JOIN blocks b ON a.block_id = b.id
            WHERE a.block_id = ?
            ORDER BY a.due_date DESC
        ");
        $aStmt->execute([$selectedBlockId]);
        $activities = $aStmt->fetchAll();

        $subStmt = $pdo->prepare("
            SELECT s.*, u.full_name, u.student_id_number
            FROM activity_submissions s
            JOIN activities a ON s.activity_id = a.id
            JOIN users u ON s.student_id = u.id
            WHERE a.block_id = ?
            ORDER BY s.submitted_at DESC
        ");
        $subStmt->execute([$selectedBlockId]);
        foreach ($subStmt->fetchAll() as $sub) {
            $submissionsByActivity[(int)$sub['activity_id']][] = $sub;
        }
    } else {
        $selectedBlockId = 0;
        $aStmt = $pdo->prepare("
            SELECT a.*, b.block_name,
                   (SELECT COUNT(*) FROM activity_submissions s WHERE s.activity_id = a.id) AS submission_count
            FROM activities a
            JOIN blocks b ON a.block_id = b.id
            WHERE a.block_id IN ($in)
            ORDER BY a.due_date DESC
        ");
        $aStmt->execute($blockIds);
        $activities = $aStmt->fetchAll();

        $subStmt = $pdo->prepare("
            SELECT s.*, u.full_name, u.student_id_number
            FROM activity_submissions s
            JOIN activities a ON s.activity_id = a.id
            JOIN users u ON s.student_id = u.id
            WHERE a.block_id IN ($in)
            ORDER BY s.submitted_at DESC
        ");
        $subStmt->execute($blockIds);
        foreach ($subStmt->fetchAll() as $sub) {
            $submissionsByActivity[(int)$sub['activity_id']][] = $sub;
        }
    }
}

$pageTitle = 'Block Assignments';
$activeTab = 'learning';
$activeSubTab = 'activities';
$toolbarShowSearch = false;
$toolbarClass = 'toolbar-inline-row learning-toolbar';
$toolbarLeftHtml = '
    <div style="display:flex;align-items:center;width:100%;margin:0;">
        <select id="activityBlockFilter" class="toolbar-filter-select" onchange="location.href = (this.value !== \'0\') ? \'?block_id=\' + this.value : \'activities.php\'" style="width:100%;min-width:0;">
            <option value="0" ' . ($selectedBlockId === 0 ? 'selected' : '') . '>All Handled Blocks (' . count($myBlocks) . ')</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($selectedBlockId === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $myBlocks)) . '
        </select>
    </div>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-primary" onclick="openModal(\'createActivityModal\')" style="white-space:nowrap;">
        <i class="fa-solid fa-plus"></i> <span class="btn-label-text">Create<span class="btn-label-text-long"> Assignment</span></span>
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Learning Hub 3-Tab Bar (Resources, Assignments, Quizzes) -->
    <div class="action-btn-grid-3">
        <a href="<?= BASE_URL ?>/app/instructor/resources.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-book-open"></i> Resources
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/activities.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/quizzes.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <?php if (empty($activities)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-clipboard-list"></i></div>
            <h3>No Activities Created Yet</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Create community immersion tasks or reflection activities for your blocks.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('createActivityModal')">Create First Activity</button>
        </div>
    <?php else: ?>
        <?php foreach ($activities as $act): ?>
            <?php
                $aid = (int)$act['id'];
                $subs = $submissionsByActivity[$aid] ?? [];
            ?>
            <div class="card-container filterable-card">
                <div class="card-header-block">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span class="badge badge-purple"><?= htmlspecialchars($act['block_name']) ?></span>
                            <h3 class="card-title-text"><?= htmlspecialchars($act['title']) ?></h3>
                        </div>
                        <span class="card-subtitle-text">Due: <?= date('M d, Y h:i A', strtotime($act['due_date'])) ?> &bull; Max Score: <?= (int)$act['max_score'] ?> pts</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="badge badge-cyan"><?= count($subs) ?> Submission(s)</span>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteAssignment(<?= $aid ?>)">
                            <i class="fa-solid fa-trash"></i> Delete
                        </button>
                    </div>
                </div>

                <div style="padding:18px 24px;display:flex;flex-direction:column;gap:14px;">
                    <p style="font-size:.88rem;color:var(--text-muted);line-height:1.5;"><?= nl2br(htmlspecialchars($act['description'])) ?></p>

                    <?php if (!empty($subs)): ?>
                        <div style="border-top:1px solid var(--border-light);padding-top:12px;display:flex;flex-direction:column;gap:10px;">
                            <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-subtle);">Student Submissions</div>
                            <?php foreach ($subs as $sub): ?>
                                <div style="padding:12px 16px;border-radius:14px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                                    <div style="flex:1;min-width:240px;">
                                        <div style="font-weight:700;font-size:.9rem;">
                                            <?= htmlspecialchars($sub['full_name']) ?>
                                            <span style="color:var(--accent-cyan);font-size:.78rem;margin-left:6px;"><?= htmlspecialchars($sub['student_id_number']) ?></span>
                                        </div>
                                        <p style="font-size:.84rem;color:var(--text-muted);margin:6px 0;"><?= nl2br(htmlspecialchars($sub['content'])) ?></p>
                                        <?php if (!empty($sub['file_path'])): ?>
                                            <a href="<?= BASE_URL ?>/<?= htmlspecialchars($sub['file_path']) ?>" target="_blank" class="badge badge-cwts" style="text-decoration:none;">
                                                <i class="fa-solid fa-paperclip"></i> View Attachment
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <form onsubmit="submitGradeActivity(event)" class="activity-grade-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
                                        <input type="hidden" name="action" value="grade_submission">
                                        <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
                                        <input type="number" name="score" step="0.5" min="0" max="<?= (int)$act['max_score'] ?>" value="<?= htmlspecialchars((string)($sub['score'] ?? '')) ?>" placeholder="Score" class="form-control" style="width:90px;height:38px;" required>
                                        <input type="text" name="feedback" value="<?= htmlspecialchars($sub['feedback'] ?? '') ?>" placeholder="Feedback" class="form-control" style="width:160px;height:38px;">
                                        <button type="submit" class="btn btn-primary btn-sm">Save Score</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<!-- Create Activity Modal -->
<div class="modal-backdrop" id="createActivityModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Create Block Activity</h3>
            <button type="button" class="modal-close-btn" data-close-modal="createActivityModal">&times;</button>
        </div>
        <form onsubmit="submitCreateActivity(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="create_activity">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Block *</label>
                    <select name="block_id" class="form-control" required>
                        <?php foreach ($myBlocks as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Activity Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Community Clean-Up Drive & Reflection" required>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Due Date &amp; Time *</label>
                        <input type="datetime-local" name="due_date" class="form-control" value="<?= date('Y-m-d\T23:59', strtotime('+7 days')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Score</label>
                        <input type="number" name="max_score" class="form-control" value="100" min="10" max="500" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Instructions / Description *</label>
                    <textarea name="description" rows="4" class="form-control" placeholder="Describe what students need to perform and submit..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="createActivityModal">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
async function submitCreateActivity(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/activities.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('createActivityModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error creating activity', 'error');
    }
}

async function submitGradeActivity(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/activities.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
    } else {
        showToast(data.message || 'Failed to save score', 'error');
    }
}

async function deleteAssignment(id) {
    if (!confirm('Delete this assignment and all student submissions permanently?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_activity');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/activities.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Failed to delete assignment', 'error');
    }
}
</script>
