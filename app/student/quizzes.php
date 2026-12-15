<?php
/**
 * SEAIT NSTP - Student App: Quizzes List (§5.3)
 * List of available quizzes (title, due date, time limit, status, score);
 * one attempt unless the instructor allows a retake.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

$quizzes = [];
if ($blockId > 0) {
    $stmt = $pdo->prepare("
        SELECT q.*,
               (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
               (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ?) AS my_attempts,
               (SELECT qa.score FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? ORDER BY qa.taken_at DESC LIMIT 1) AS last_score,
               (SELECT qa.total_points FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? ORDER BY qa.taken_at DESC LIMIT 1) AS last_total
        FROM quizzes q
        WHERE q.block_id = ?
        ORDER BY q.due_date ASC
    ");
    $stmt->execute([$uid, $uid, $uid, $blockId]);
    $quizzes = $stmt->fetchAll();
}

$pageTitle = 'NSTP Quizzes';
$activeTab = 'learning';
$activeSubTab = 'quizzes';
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
        <a href="<?= BASE_URL ?>/app/student/activities.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clipboard-list"></i> Assignments
        </a>
        <a href="<?= BASE_URL ?>/app/student/quizzes.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-list-check"></i> Quizzes
        </a>
    </div>

    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>Available Block Quizzes</h2>
                <span class="card-subtitle-text">Timed assessments with instant scoring and auto-submit when the timer reaches 0</span>
            </div>
            <span class="badge badge-purple"><?= htmlspecialchars($user['block_name'] ?: 'NSTP') ?></span>
        </div>

        <div style="padding:18px;" class="mobile-list-grid">
            <?php if (empty($quizzes)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-list-check"></i></div>
                    <h3>No Quizzes Available</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Your instructor has not published quizzes for your block yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($quizzes as $q): ?>
                    <?php
                        $attempts = (int)$q['my_attempts'];
                        $canTake = ($attempts === 0) || ((int)$q['allow_retake'] === 1);
                    ?>
                    <div class="mobile-list-card filterable-card" style="cursor:default;flex-wrap:wrap;">
                        <div style="display:flex;flex-direction:column;gap:6px;flex:1;min-width:240px;">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong style="font-size:1.02rem;color:var(--text-main);"><?= htmlspecialchars($q['title']) ?></strong>
                                <span class="badge badge-cyan"><i class="fa-regular fa-clock"></i> <?= (int)$q['time_limit'] ?> mins</span>
                                <span class="badge badge-purple"><?= (int)$q['question_count'] ?> Questions</span>
                            </div>
                            <?php if (!empty($q['description'])): ?>
                                <p style="font-size:.83rem;color:var(--text-muted);"><?= htmlspecialchars($q['description']) ?></p>
                            <?php endif; ?>
                            <div style="font-size:.76rem;color:var(--text-subtle);">
                                Due: <?= date('M d, Y h:i A', strtotime($q['due_date'])) ?> &bull;
                                <?= (int)$q['allow_retake'] === 1 ? 'Retake Allowed' : 'Single Attempt Only' ?>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <?php if ($attempts > 0): ?>
                                <span class="badge badge-active">
                                    Score: <?= (int)$q['last_score'] ?> / <?= (int)$q['last_total'] ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($canTake): ?>
                                <a href="<?= BASE_URL ?>/app/student/quiz_take.php?id=<?= (int)$q['id'] ?>" class="btn btn-primary btn-sm">
                                    <i class="fa-solid fa-play"></i> <?= $attempts > 0 ? 'Retake Quiz' : 'Start Quiz' ?>
                                </a>
                            <?php else: ?>
                                <span class="badge badge-inactive"><i class="fa-solid fa-lock"></i> Completed</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
