<?php
/**
 * SEAIT NSTP - Student App: Assignments & Reflections (§4.1 / §5.2)
 * Displays the student's block assignments and submission modal inside the Learning 3-tab hub.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

$activities = [];
if ($blockId > 0) {
    $actStmt = $pdo->prepare("
        SELECT act.*,
               sub.id AS submission_id,
               sub.content AS submitted_content,
               sub.file_path AS submitted_file,
               sub.score AS submitted_score,
               sub.feedback AS submitted_feedback,
               sub.status AS submission_status,
               sub.submitted_at
        FROM activities act
        LEFT JOIN activity_submissions sub ON sub.activity_id = act.id AND sub.student_id = ?
        WHERE act.block_id = ?
        ORDER BY act.due_date ASC
    ");
    $actStmt->execute([$uid, $blockId]);
    $activities = $actStmt->fetchAll();
}

$pageTitle = 'NSTP Assignments';
$activeTab = 'learning';
$activeSubTab = 'activities';
$toolbarShowSearch = false;

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Unified Learning Shortcut Bar linking Resources, Assignments & Quizzes (§4.1) -->
    <div class="action-btn-grid-3">
        <a href="<?= BASE_URL ?>/app/student/resources.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-book-open"></i> Resources
        </a>
        <a href="<?= BASE_URL ?>/app/student/activities.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/student/quizzes.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Block Assignments &amp; Reflections</h2>
                <span class="card-subtitle-text">Submit your reflection answers or file attachments and view instructor grades</span>
            </div>
            <span class="badge badge-cyan"><?= count($activities) ?> Task(s)</span>
        </div>

        <div style="padding:18px;" class="mobile-list-grid">
            <?php if (empty($activities)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                    <h3>No Assignments Assigned Yet</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Your block instructor has not posted any graded assignments yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activities as $act): ?>
                    <?php
                        $hasSubmitted = !empty($act['submission_id']);
                        $isGraded = $act['submission_status'] === 'graded' && $act['submitted_score'] !== null;
                        $actPayload = [
                            'id' => (int)$act['id'],
                            'title' => $act['title'],
                            'description' => $act['description'],
                            'max_score' => (int)$act['max_score'],
                            'due_date' => date('M d, Y h:i A', strtotime($act['due_date'])),
                            'content' => $act['submitted_content'] ?? ''
                        ];
                    ?>
                    <div class="mobile-list-card filterable-card" style="cursor:default;flex-direction:column;align-items:stretch;gap:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                            <div>
                                <strong style="font-size:.98rem;color:var(--text-main);"><?= htmlspecialchars($act['title']) ?></strong>
                                <div style="font-size:.76rem;color:var(--text-muted);margin-top:2px;">
                                    Due: <?= date('M d, Y h:i A', strtotime($act['due_date'])) ?> &bull; Max: <?= (int)$act['max_score'] ?> pts
                                </div>
                            </div>
                            <?php if ($isGraded): ?>
                                <span class="badge badge-present">Score: <?= htmlspecialchars((string)$act['submitted_score']) ?> / <?= (int)$act['max_score'] ?></span>
                            <?php elseif ($hasSubmitted): ?>
                                <span class="badge badge-cyan">Submitted (Pending Grade)</span>
                            <?php else: ?>
                                <span class="badge badge-pending">Pending Submission</span>
                            <?php endif; ?>
                        </div>

                        <p style="font-size:.84rem;color:var(--text-muted);line-height:1.45;"><?= nl2br(htmlspecialchars($act['description'])) ?></p>

                        <?php if (!empty($act['submitted_feedback'])): ?>
                            <div style="padding:10px 12px;border-radius:10px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);font-size:.8rem;color:#6EE7B7;">
                                <strong>Instructor Feedback:</strong> <?= htmlspecialchars($act['submitted_feedback']) ?>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex;justify-content:flex-end;">
                            <button type="button" class="btn btn-primary btn-sm" onclick='openSubmitActivityModal(<?= htmlspecialchars(json_encode($actPayload), ENT_QUOTES) ?>)'>
                                <i class="fa-solid fa-paper-plane"></i> <?= $hasSubmitted ? 'Update Submission' : 'Submit Answer / File' ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Submit Activity Modal -->
<div class="modal-backdrop" id="submitActivityModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title" id="submitActModalTitle">Submit Assignment</h3>
            <button type="button" class="modal-close-btn" data-close-modal="submitActivityModal">&times;</button>
        </div>
        <form onsubmit="submitStudentActivity(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="submit_activity">
            <input type="hidden" name="activity_id" id="submitActId">
            <div class="modal-body">
                <div id="submitActDescBox" style="padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);font-size:.84rem;color:var(--text-muted);"></div>

                <div class="form-group">
                    <label class="form-label">Your Reflection / Written Answer *</label>
                    <textarea name="content" id="submitActContent" class="form-control" rows="4" placeholder="Write your reflection or activity response here..." required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Optional File Attachment (PDF, Image, Word &le; 5MB)</label>
                    <input type="file" name="attachment" class="form-control" style="padding:8px 12px;" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="submitActivityModal">Cancel</button>
                <button type="submit" class="btn-primary">Submit Assignment</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function openSubmitActivityModal(act) {
    document.getElementById('submitActId').value = act.id;
    document.getElementById('submitActModalTitle').textContent = act.title;
    document.getElementById('submitActDescBox').textContent = `${act.description} (Due: ${act.due_date} • Max: ${act.max_score} pts)`;
    document.getElementById('submitActContent').value = act.content || '';
    openModal('submitActivityModal');
}

async function submitStudentActivity(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/activities.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('submitActivityModal');
        setTimeout(() => location.reload(), 600);
    } else {
        showToast(data.message || 'Error submitting assignment', 'error');
    }
}
</script>
