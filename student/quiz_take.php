<?php
/**
 * SEAIT NSTP - Student App: Take Timed Quiz (§5.3)
 * Live countdown timer, auto-submit at 0, instant score modal, one attempt unless retake allowed.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

$quizId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? AND block_id = ? LIMIT 1");
$stmt->execute([$quizId, $blockId]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header('Location: ' . BASE_URL . '/app/student/quizzes.php');
    exit;
}

$attStmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?");
$attStmt->execute([$quizId, $uid]);
$prevAttempts = (int)$attStmt->fetchColumn();

if ($prevAttempts > 0 && (int)$quiz['allow_retake'] === 0) {
    header('Location: ' . BASE_URL . '/app/student/quizzes.php');
    exit;
}

$qStmt = $pdo->prepare("SELECT id, question_type, question_text, options_json, points FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order ASC, id ASC");
$qStmt->execute([$quizId]);
$questions = $qStmt->fetchAll();

$pageTitle = $quiz['title'];
$activeTab = 'quizzes';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <a href="' . BASE_URL . '/app/student/quizzes.php" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Quizzes
    </a>
';
$toolbarRightHtml = '
    <div class="badge badge-failed" style="font-size:.95rem;padding:8px 16px;">
        <i class="fa-solid fa-stopwatch"></i> Time Left: <strong id="quizTimerDisplay">--:--</strong>
    </div>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <form id="takeQuizForm" onsubmit="submitQuizForm(event, false)">
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($questions as $idx => $q): ?>
                <?php
                    $qid = (int)$q['id'];
                    $opts = !empty($q['options_json']) ? json_decode($q['options_json'], true) : [];
                ?>
                <div class="card-container" style="padding:20px 24px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="badge badge-purple">Question <?= $idx + 1 ?> of <?= count($questions) ?></span>
                        <span class="badge badge-cyan"><?= (int)$q['points'] ?> pt(s)</span>
                    </div>
                    <h3 style="font-size:1rem;font-weight:700;color:var(--text-main);margin-bottom:14px;line-height:1.5;">
                        <?= htmlspecialchars($q['question_text']) ?>
                    </h3>

                    <?php if ($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'): ?>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($opts as $opt): ?>
                                <label style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);cursor:pointer;">
                                    <input type="radio" name="q_<?= $qid ?>" data-qid="<?= $qid ?>" value="<?= htmlspecialchars($opt) ?>" style="accent-color:var(--primary);width:18px;height:18px;">
                                    <span style="font-size:.9rem;font-weight:500;"><?= htmlspecialchars($opt) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <input type="text" class="form-control quiz-text-answer" data-qid="<?= $qid ?>" placeholder="Type your answer here...">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit" id="submitQuizBtn" class="btn btn-primary btn-lg" style="width:100%;">
                <i class="fa-solid fa-paper-plane"></i> Submit Quiz Answers
            </button>
        </div>
    </form>
</main>

<!-- Instant Score Result Modal -->
<div class="modal-backdrop" id="quizResultModal" data-static-backdrop="1">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-award" style="color:var(--accent-emerald);margin-right:8px;"></i>Quiz Completed!</h3>
        </div>
        <div class="modal-body" style="text-align:center;padding:30px 24px;">
            <div style="font-size:.82rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Instant Score Result</div>
            <div id="quizScoreBigText" style="font-size:2.8rem;font-weight:900;color:var(--accent-emerald);margin:8px 0;">0 / 0</div>
            <div id="quizPercentageBadge" class="badge badge-active" style="font-size:.9rem;margin:0 auto;">100%</div>
        </div>
        <div class="modal-footer">
            <a href="<?= BASE_URL ?>/app/student/quizzes.php" class="btn btn-primary" style="width:100%;">Return to Quizzes</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let remainingSeconds = <?= max(1, (int)$quiz['time_limit']) * 60 ?>;
let timerInterval = null;
let quizSubmitted = false;

document.addEventListener('DOMContentLoaded', () => {
    updateTimerDisplay();
    timerInterval = setInterval(() => {
        remainingSeconds--;
        updateTimerDisplay();
        if (remainingSeconds <= 0) {
            clearInterval(timerInterval);
            showToast('Time is up! Auto-submitting your quiz...', 'info');
            submitQuizForm(null, true);
        }
    }, 1000);
});

function updateTimerDisplay() {
    const mins = Math.floor(Math.max(0, remainingSeconds) / 60);
    const secs = Math.max(0, remainingSeconds) % 60;
    document.getElementById('quizTimerDisplay').textContent =
        `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

async function submitQuizForm(e, isAuto) {
    if (e) e.preventDefault();
    if (quizSubmitted) return;
    quizSubmitted = true;
    clearInterval(timerInterval);

    const answers = {};
    document.querySelectorAll('input[type="radio"]:checked').forEach(r => {
        answers[r.getAttribute('data-qid')] = r.value;
    });
    document.querySelectorAll('.quiz-text-answer').forEach(inp => {
        answers[inp.getAttribute('data-qid')] = inp.value.trim();
    });

    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'submit_attempt');
    fd.append('quiz_id', <?= $quizId ?>);
    fd.append('answers_json', JSON.stringify(answers));

    const res = await fetch(`${window.SEAIT_BASE_URL}/api/quizzes.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        document.getElementById('quizScoreBigText').textContent = `${data.score} / ${data.total_points}`;
        document.getElementById('quizPercentageBadge').textContent = `${data.percentage}% Score`;
        openModal('quizResultModal');
    } else {
        showToast(data.message || 'Error submitting quiz', 'error');
        quizSubmitted = false;
    }
}
</script>
