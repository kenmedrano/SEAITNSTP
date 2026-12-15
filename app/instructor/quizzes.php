<?php
/**
 * SEAIT NSTP - Instructor App: Quizzes Management (§4.5)
 * Create quizzes (multiple choice, true/false, identification) with a time limit,
 * toggle retake permission, and view student attempts & scores.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$selectedBlockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$myBlocks = [];
$quizzes = [];
$attemptsByQuiz = [];

if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();

    if ($selectedBlockId > 0 && in_array($selectedBlockId, $blockIds, true)) {
        $qStmt = $pdo->prepare("
            SELECT q.*, b.block_name,
                   (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
            FROM quizzes q
            JOIN blocks b ON q.block_id = b.id
            WHERE q.block_id = ?
            ORDER BY q.created_at DESC
        ");
        $qStmt->execute([$selectedBlockId]);
        $quizzes = $qStmt->fetchAll();

        $attStmt = $pdo->prepare("
            SELECT qa.*, u.full_name, u.student_id_number
            FROM quiz_attempts qa
            JOIN quizzes q ON qa.quiz_id = q.id
            JOIN users u ON qa.student_id = u.id
            WHERE q.block_id = ?
            ORDER BY qa.taken_at DESC
        ");
        $attStmt->execute([$selectedBlockId]);
        foreach ($attStmt->fetchAll() as $at) {
            $attemptsByQuiz[(int)$at['quiz_id']][] = $at;
        }
    } else {
        $selectedBlockId = 0;
        $qStmt = $pdo->prepare("
            SELECT q.*, b.block_name,
                   (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
            FROM quizzes q
            JOIN blocks b ON q.block_id = b.id
            WHERE q.block_id IN ($in)
            ORDER BY q.created_at DESC
        ");
        $qStmt->execute($blockIds);
        $quizzes = $qStmt->fetchAll();

        $attStmt = $pdo->prepare("
            SELECT qa.*, u.full_name, u.student_id_number
            FROM quiz_attempts qa
            JOIN quizzes q ON qa.quiz_id = q.id
            JOIN users u ON qa.student_id = u.id
            WHERE q.block_id IN ($in)
            ORDER BY qa.taken_at DESC
        ");
        $attStmt->execute($blockIds);
        foreach ($attStmt->fetchAll() as $at) {
            $attemptsByQuiz[(int)$at['quiz_id']][] = $at;
        }
    }
}

$pageTitle = 'Block Quizzes';
$activeTab = 'learning';
$activeSubTab = 'quizzes';
$toolbarShowSearch = false;
$toolbarClass = 'toolbar-inline-row learning-toolbar';
$toolbarLeftHtml = '
    <div style="display:flex;align-items:center;width:100%;margin:0;">
        <select id="quizBlockFilter" class="toolbar-filter-select" onchange="location.href = (this.value !== \'0\') ? \'?block_id=\' + this.value : \'quizzes.php\'" style="width:100%;min-width:0;">
            <option value="0" ' . ($selectedBlockId === 0 ? 'selected' : '') . '>All Handled Blocks (' . count($myBlocks) . ')</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($selectedBlockId === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $myBlocks)) . '
        </select>
    </div>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-primary" onclick="openModal(\'createQuizModal\')" style="white-space:nowrap;">
        <i class="fa-solid fa-plus"></i> <span class="btn-label-text">Create<span class="btn-label-text-long"> Quiz</span></span>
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
        <a href="<?= BASE_URL ?>/app/instructor/activities.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/quizzes.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <?php if (empty($quizzes)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-list-check"></i></div>
            <h3>No Quizzes Published Yet</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Create timed quizzes (Multiple Choice, True/False, Identification) for your NSTP blocks.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('createQuizModal')">Create First Quiz</button>
        </div>
    <?php else: ?>
        <?php foreach ($quizzes as $qz): ?>
            <?php
                $qid = (int)$qz['id'];
                $attempts = $attemptsByQuiz[$qid] ?? [];
            ?>
            <div class="card-container filterable-card">
                <div class="card-header-block">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span class="badge badge-purple"><?= htmlspecialchars($qz['block_name']) ?></span>
                            <h3 class="card-title-text"><?= htmlspecialchars($qz['title']) ?></h3>
                        </div>
                        <span class="card-subtitle-text">
                            Time Limit: <?= (int)$qz['time_limit'] ?> mins &bull;
                            <?= (int)$qz['question_count'] ?> Question(s) &bull;
                            Due: <?= date('M d, Y h:i A', strtotime($qz['due_date'])) ?>
                        </span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleQuizRetake(<?= $qid ?>, <?= (int)$qz['allow_retake'] ? 0 : 1 ?>)">
                            <i class="fa-solid fa-rotate"></i>
                            <?= (int)$qz['allow_retake'] ? 'Retake: Allowed' : 'Single Attempt Only' ?>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteQuiz(<?= $qid ?>)">
                            <i class="fa-solid fa-trash"></i> Delete
                        </button>
                    </div>
                </div>

                <div style="padding:18px 24px;display:flex;flex-direction:column;gap:12px;">
                    <?php if (!empty($qz['description'])): ?>
                        <p style="font-size:.86rem;color:var(--text-muted);"><?= htmlspecialchars($qz['description']) ?></p>
                    <?php endif; ?>

                    <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-subtle);">
                        Student Attempts &amp; Scores (<?= count($attempts) ?>)
                    </div>
                    <?php if (empty($attempts)): ?>
                        <p style="font-size:.84rem;color:var(--text-muted);">No students have taken this quiz yet.</p>
                    <?php else: ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px;">
                            <?php foreach ($attempts as $at): ?>
                                <div style="padding:10px 14px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                                    <div>
                                        <div style="font-weight:700;font-size:.88rem;"><?= htmlspecialchars($at['full_name']) ?></div>
                                        <div style="font-size:.74rem;color:var(--text-muted);"><?= htmlspecialchars($at['student_id_number']) ?> &bull; <?= date('M d, h:i A', strtotime($at['taken_at'])) ?></div>
                                    </div>
                                    <span class="badge badge-active"><?= (int)$at['score'] ?> / <?= (int)$at['total_points'] ?> pts</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<!-- Create Quiz Modal (Scrollable Body + Sticky Bottom Footer on Web & Mobile) -->
<div class="modal-backdrop" id="createQuizModal">
    <div class="modal-card modal-lg" style="max-height:90vh;max-height:90dvh;display:flex;flex-direction:column;overflow:hidden;">
        <div class="modal-header" style="flex-shrink:0;">
            <h3 class="modal-title"><i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>Create Timed Quiz</h3>
            <button type="button" class="modal-close-btn" data-close-modal="createQuizModal">&times;</button>
        </div>
        <form onsubmit="submitCreateQuiz(event)" style="display:flex;flex-direction:column;flex:1 1 auto;min-height:0;overflow:hidden;">
            <div class="modal-body" id="createQuizModalBody" style="flex:1 1 auto;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;">
                <div class="form-group">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                        <label class="form-label" style="margin:0;">Target Block(s) * <span style="font-weight:400;color:var(--text-muted);font-size:.76rem;">(Select one or multiple blocks)</span></label>
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:.8rem;font-weight:700;color:var(--primary);cursor:pointer;">
                            <input type="checkbox" id="quizSelectAllBlocks" onchange="toggleAllQuizBlocks(this.checked)" style="accent-color:var(--primary);width:15px;height:15px;">
                            <span>Select All Handled Blocks</span>
                        </label>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(135px,1fr));gap:8px;padding:10px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);max-height:135px;overflow-y:auto;">
                        <?php foreach ($myBlocks as $idx => $b): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:8px;background:var(--bg-surface);border:1px solid var(--border-light);font-size:.82rem;font-weight:600;cursor:pointer;">
                                <input type="checkbox" class="quiz-block-cb" value="<?= (int)$b['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> style="accent-color:var(--primary);width:15px;height:15px;">
                                <span><?= htmlspecialchars($b['block_name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Time Limit (mins)</label>
                        <input type="number" id="quizTimeLimitInput" class="form-control" value="15" min="1" max="180" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date *</label>
                        <input type="datetime-local" id="quizDueDateInput" class="form-control" value="<?= date('Y-m-d\T23:59', strtotime('+7 days')) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Quiz Title *</label>
                    <input type="text" id="quizTitleInput" class="form-control" placeholder="e.g. NSTP Module 2 Quiz: DRRM & First Aid" required>
                </div>

                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;cursor:pointer;">
                        <input type="checkbox" id="quizAllowRetakeInput" style="accent-color:var(--primary);width:16px;height:16px;">
                        <span>Allow students to retake this quiz</span>
                    </label>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addQuestionRow(true)">
                        <i class="fa-solid fa-plus"></i> Add Question
                    </button>
                </div>

                <div id="quizQuestionsBuilder" style="display:flex;flex-direction:column;gap:12px;"></div>

                <div style="padding-top:4px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addQuestionRow(true)" style="width:100%;justify-content:center;border-style:dashed;">
                        <i class="fa-solid fa-plus-circle"></i> Add Another Question
                    </button>
                </div>
            </div>
            <div class="modal-footer" style="flex-shrink:0;border-top:1px solid var(--border-color);background:var(--bg-surface);">
                <button type="button" class="btn-secondary" data-close-modal="createQuizModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Publish Quiz</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    addQuestionRow(false);
});

function renumberQuestionRows() {
    document.querySelectorAll('#quizQuestionsBuilder .quiz-q-builder-item').forEach((el, i) => {
        const lbl = el.querySelector('.q-num-label');
        if (lbl) lbl.textContent = `Question #${i + 1}`;
    });
}

function removeQuestionRow(btn) {
    const container = document.getElementById('quizQuestionsBuilder');
    if (container.children.length <= 1) return;
    btn.closest('.quiz-q-builder-item')?.remove();
    renumberQuestionRows();
}

function addQuestionRow(shouldScroll = false) {
    const container = document.getElementById('quizQuestionsBuilder');
    const idx = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'quiz-q-builder-item';
    div.style.cssText = 'padding:14px;border-radius:14px;background:var(--bg-card);border:1px solid var(--border-color);display:flex;flex-direction:column;gap:10px;';
    div.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <strong class="q-num-label" style="font-size:.86rem;">Question #${idx}</strong>
            <div style="display:flex;gap:8px;flex:1;justify-content:flex-end;align-items:center;min-width:210px;">
                <select class="form-control q-type-sel" style="height:36px;font-size:.8rem;flex:1;max-width:165px;" onchange="onQuestionTypeChange(this)">
                    <option value="multiple_choice">Multiple Choice</option>
                    <option value="true_false">True / False</option>
                    <option value="identification">Identification</option>
                </select>
                <input type="number" class="form-control q-pts-inp" value="2" min="1" max="20" style="height:36px;width:68px;font-size:.8rem;" title="Points">
                ${idx > 1 ? `<button type="button" class="btn-icon" style="width:34px;height:34px;color:#EF4444;" onclick="removeQuestionRow(this)" title="Remove Question"><i class="fa-solid fa-trash"></i></button>` : ''}
            </div>
        </div>
        <input type="text" class="form-control q-text-inp" placeholder="Enter question prompt..." required>
        <div class="q-options-wrap">
            <input type="text" class="form-control q-opts-inp" placeholder="Comma-separated options (e.g. RA 9163, RA 7077, RA 10121, RA 9003)" value="Option A, Option B, Option C, Option D">
        </div>
        <input type="text" class="form-control q-ans-inp" placeholder="Exact Correct Answer (e.g. Option A or True)" required>
    `;
    container.appendChild(div);
    if (shouldScroll) {
        setTimeout(() => {
            div.scrollIntoView({ behavior: 'smooth', block: 'end' });
        }, 50);
    }
}

function onQuestionTypeChange(sel) {
    const item = sel.closest('.quiz-q-builder-item');
    const wrap = item.querySelector('.q-options-wrap');
    const ans = item.querySelector('.q-ans-inp');
    if (sel.value === 'multiple_choice') {
        wrap.style.display = 'block';
        ans.placeholder = 'Exact Correct Answer from options above';
    } else if (sel.value === 'true_false') {
        wrap.style.display = 'none';
        ans.value = 'True';
        ans.placeholder = 'True or False';
    } else {
        wrap.style.display = 'none';
        ans.placeholder = 'Exact identification answer';
    }
}

function toggleAllQuizBlocks(checked) {
    document.querySelectorAll('.quiz-block-cb').forEach(cb => {
        cb.checked = checked;
    });
}

async function submitCreateQuiz(e) {
    e.preventDefault();
    const selectedBlocks = Array.from(document.querySelectorAll('.quiz-block-cb:checked')).map(cb => cb.value);
    if (selectedBlocks.length === 0) {
        showToast('Please select at least one block.', 'error');
        return;
    }

    const items = Array.from(document.querySelectorAll('.quiz-q-builder-item'));
    const questions = items.map(item => {
        const type = item.querySelector('.q-type-sel').value;
        const text = item.querySelector('.q-text-inp').value.trim();
        const optsRaw = item.querySelector('.q-opts-inp')?.value || '';
        const options = type === 'multiple_choice' ? optsRaw.split(',').map(s => s.trim()).filter(Boolean) : [];
        const correct_answer = item.querySelector('.q-ans-inp').value.trim();
        const points = Number(item.querySelector('.q-pts-inp').value || 2);
        return { type, text, options, correct_answer, points };
    });

    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'create_quiz');
    selectedBlocks.forEach(bid => fd.append('block_ids[]', bid));
    fd.append('title', document.getElementById('quizTitleInput').value);
    fd.append('time_limit', document.getElementById('quizTimeLimitInput').value);
    fd.append('due_date', document.getElementById('quizDueDateInput').value);
    fd.append('allow_retake', document.getElementById('quizAllowRetakeInput').checked ? '1' : '0');
    fd.append('questions_json', JSON.stringify(questions));

    const res = await fetch(`${window.SEAIT_BASE_URL}/api/quizzes.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('createQuizModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error creating quiz', 'error');
    }
}

async function toggleQuizRetake(quizId, allow) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_retake');
    fd.append('quiz_id', quizId);
    fd.append('allow_retake', allow);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/quizzes.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 400);
    }
}

async function deleteQuiz(quizId) {
    if (!confirm('Delete this quiz and all student attempts permanently?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_quiz');
    fd.append('quiz_id', quizId);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/quizzes.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Failed to delete quiz', 'error');
    }
}
</script>
