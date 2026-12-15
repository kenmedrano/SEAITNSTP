<?php
/**
 * SEAIT NSTP - Student App: Student Activity Report (§5.4)
 * Consolidated, printable report for this student
 * (attendance summary, activities and scores, quiz scores, overall standing)
 * with a "Download / Print PDF" button.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';

$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

ComplianceHelper::syncAutoRequirements($pdo, $blockId, $uid);
$complianceSummary = ComplianceHelper::getStudentSummary($pdo, $uid, $blockId);

// Instructor name
$instructorName = 'Unassigned';
if (!empty($user['block_instructor_id'])) {
    $iStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $iStmt->execute([(int)$user['block_instructor_id']]);
    $instructorName = $iStmt->fetchColumn() ?: 'Unassigned';
}

// Attendance
$attStmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? ORDER BY session_date ASC");
$attStmt->execute([$uid]);
$attendanceRows = $attStmt->fetchAll();

$totalSessions = count($attendanceRows);
$attendedSessions = 0;
foreach ($attendanceRows as $ar) {
    if (in_array($ar['status'], ['Present', 'Late', 'Excused'], true)) {
        $attendedSessions++;
    }
}
$attPct = $totalSessions > 0 ? round(($attendedSessions / $totalSessions) * 100, 1) : 100.0;

// Activities & Scores
$actRows = [];
if ($blockId > 0) {
    $aStmt = $pdo->prepare("
        SELECT a.title, a.due_date, a.max_score,
               s.score, s.status AS sub_status, s.submitted_at, s.feedback
        FROM activities a
        LEFT JOIN activity_submissions s ON s.activity_id = a.id AND s.student_id = ?
        WHERE a.block_id = ?
        ORDER BY a.due_date ASC
    ");
    $aStmt->execute([$uid, $blockId]);
    $actRows = $aStmt->fetchAll();
}

$actPctSum = 0;
$actGradedCount = 0;
foreach ($actRows as $ar) {
    if ($ar['score'] !== null && (int)$ar['max_score'] > 0) {
        $actPctSum += ((float)$ar['score'] / (int)$ar['max_score']) * 100;
        $actGradedCount++;
    }
}
$actAvgPct = $actGradedCount > 0 ? round($actPctSum / $actGradedCount, 1) : 100.0;

// Quizzes & Scores
$quizRows = [];
if ($blockId > 0) {
    $qStmt = $pdo->prepare("
        SELECT q.title, q.due_date,
               qa.score, qa.total_points, qa.taken_at
        FROM quizzes q
        LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.student_id = ?
        WHERE q.block_id = ?
        ORDER BY q.due_date ASC
    ");
    $qStmt->execute([$uid, $blockId]);
    $quizRows = $qStmt->fetchAll();
}

$quizPctSum = 0;
$quizTakenCount = 0;
foreach ($quizRows as $qr) {
    if ($qr['score'] !== null && (int)$qr['total_points'] > 0) {
        $quizPctSum += ((int)$qr['score'] / (int)$qr['total_points']) * 100;
        $quizTakenCount++;
    }
}
$quizAvgPct = $quizTakenCount > 0 ? round($quizPctSum / $quizTakenCount, 1) : 100.0;

// Overall Standing (40% Attendance, 35% Activities, 25% Quizzes)
$overallStanding = round(($attPct * 0.40) + ($actAvgPct * 0.35) + ($quizAvgPct * 0.25), 1);
$standingLabel = $overallStanding >= 75 ? 'PASSED / IN GOOD STANDING' : 'NEEDS COMPLIANCE';

$reportCertPayload = [
    'type' => 'hour_completion',
    'student_id' => $uid,
    'student_name' => $user['full_name'],
    'student_id_number' => $user['student_id_number'] ?: $user['username'],
    'block_name' => $user['block_name'] ?: 'NSTP Block',
    'component' => $user['component'] ?: 'CWTS',
    'service_hours' => (float)$complianceSummary['service_hours'],
    'required_hours' => (float)$complianceSummary['required_hours'],
    'attendance_pct' => $attPct,
    'compliance_status' => $complianceSummary['compliance_status'],
    'instructor_name' => $instructorName,
    'issue_date' => date('F d, Y')
];

$pageTitle = 'Student Activity Report';
$activeTab = 'report';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick=\'openCertificatePreviewModal(' . htmlspecialchars(json_encode($reportCertPayload), ENT_QUOTES) . ')\'>
        <i class="fa-solid fa-award"></i> View Hour Certificate
    </button>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-file-pdf"></i> Download / Print PDF
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container report-sheet-card">
        <!-- Institutional Report Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;padding-bottom:20px;border-bottom:2px solid var(--border-color);">
            <div style="display:flex;align-items:center;gap:16px;">
                <div class="brand-logo-wrap" style="width:64px;height:64px;min-width:64px;">
                    <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="SEAIT Seal" class="brand-logo-img">
                </div>
                <div>
                    <div style="font-size:.76rem;font-weight:700;color:var(--primary);letter-spacing:1px;text-transform:uppercase;">Republic of the Philippines &bull; RA 9163</div>
                    <h2 style="font-size:1.25rem;font-weight:900;color:var(--text-main);">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.</h2>
                    <div style="font-size:.84rem;color:var(--text-muted);">National Highway, Brgy. Crossing Rubber, Tupi, South Cotabato &bull; NSTP Office</div>
                </div>
            </div>

            <div style="text-align:right;">
                <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                    <span class="badge <?= $overallStanding >= 75 ? 'badge-passed' : 'badge-failed' ?>" style="font-size:.84rem;padding:6px 12px;">
                        <?= htmlspecialchars($standingLabel) ?> (<?= $overallStanding ?>%)
                    </span>
                    <?= ComplianceHelper::badgeHtml($complianceSummary['compliance_status']) ?>
                </div>
                <div style="font-size:.76rem;color:var(--text-subtle);margin-top:6px;">
                    Service Hours: <strong><?= $complianceSummary['service_hours'] ?> / <?= $complianceSummary['required_hours'] ?> hrs</strong> &bull;
                    Requirements: <strong><?= $complianceSummary['req_completed'] ?> / <?= $complianceSummary['req_total'] ?></strong> &bull;
                    Generated: <?= date('F d, Y h:i A') ?>
                </div>
            </div>
        </div>

        <!-- Student Metadata Grid -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:20px 0;">
            <div style="padding:12px 16px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Student Name</div>
                <div style="font-weight:800;font-size:.95rem;"><?= htmlspecialchars($user['full_name']) ?></div>
            </div>
            <div style="padding:12px 16px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Student ID Number</div>
                <div style="font-weight:800;font-size:.95rem;color:var(--accent-cyan);"><?= htmlspecialchars($user['student_id_number'] ?: 'N/A') ?></div>
            </div>
            <div style="padding:12px 16px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Course &amp; Block</div>
                <div style="font-weight:800;font-size:.95rem;"><?= htmlspecialchars(($user['course_code'] ?: 'BSIT') . ' • ' . ($user['block_name'] ?: 'N/A')) ?> (<?= htmlspecialchars($user['component'] ?: 'CWTS') ?>)</div>
            </div>
            <div style="padding:12px 16px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">NSTP Instructor</div>
                <div style="font-weight:800;font-size:.95rem;"><?= htmlspecialchars($instructorName) ?></div>
            </div>
        </div>

        <!-- 1. Attendance Summary -->
        <h3 style="font-size:1rem;font-weight:800;margin:20px 0 10px;">1. Attendance Summary (<?= $attPct ?>% — <?= $attendedSessions ?>/<?= $totalSessions ?> Sessions)</h3>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Session Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceRows)): ?>
                        <tr><td colspan="3" style="color:var(--text-muted);">No attendance sessions recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($attendanceRows as $ar): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($ar['session_date'])) ?></td>
                                <td><span class="badge badge-active"><?= htmlspecialchars($ar['status']) ?></span></td>
                                <td><?= htmlspecialchars($ar['remarks'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- 2. Activities & Scores -->
        <h3 style="font-size:1rem;font-weight:800;margin:24px 0 10px;">2. Activities &amp; Scores (Average: <?= $actAvgPct ?>%)</h3>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Activity Title</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Score</th>
                        <th>Feedback</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($actRows)): ?>
                        <tr><td colspan="5" style="color:var(--text-muted);">No activities assigned yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($actRows as $ar): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ar['title']) ?></strong></td>
                                <td><?= date('M d, Y', strtotime($ar['due_date'])) ?></td>
                                <td><?= htmlspecialchars(ucfirst($ar['sub_status'] ?: 'Pending')) ?></td>
                                <td><?= $ar['score'] !== null ? ((float)$ar['score'] . ' / ' . (int)$ar['max_score']) : '—' ?></td>
                                <td><?= htmlspecialchars($ar['feedback'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- 3. Quiz Scores -->
        <h3 style="font-size:1rem;font-weight:800;margin:24px 0 10px;">3. Quiz Assessments (Average: <?= $quizAvgPct ?>%)</h3>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Quiz Title</th>
                        <th>Date Taken</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quizRows)): ?>
                        <tr><td colspan="3" style="color:var(--text-muted);">No quizzes assigned yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($quizRows as $qr): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($qr['title']) ?></strong></td>
                                <td><?= !empty($qr['taken_at']) ? date('M d, Y h:i A', strtotime($qr['taken_at'])) : 'Not Taken Yet' ?></td>
                                <td><?= $qr['score'] !== null ? ((int)$qr['score'] . ' / ' . (int)$qr['total_points']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
