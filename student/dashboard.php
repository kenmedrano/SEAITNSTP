<?php
/**
 * SEAIT NSTP - Student App Dashboard (§5.1)
 * Two sections:
 * 1. View Attendance (list of sessions with Present/Absent/Late/Excused badges and an attendance % ring)
 * 2. Activities (upcoming, submitted, and graded activities with due dates; tap to open and submit)
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';
require_once __DIR__ . '/../../includes/reminder_service.php';

$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

ReminderService::dispatchUpcomingReminders($pdo);
ComplianceHelper::syncAutoRequirements($pdo, $blockId, $uid);
$complianceSummary = ComplianceHelper::getStudentSummary($pdo, $uid, $blockId);

// Fetch student's own attendance sessions with community activity details
$attStmt = $pdo->prepare("
    SELECT a.*, u.full_name AS marked_by_name,
           ca.title AS comm_activity_title, ca.activity_type AS comm_activity_type
    FROM attendance a
    LEFT JOIN users u ON a.marked_by = u.id
    LEFT JOIN community_activities ca ON a.activity_id = ca.id
    WHERE a.student_id = ?
    ORDER BY a.session_date DESC
");
$attStmt->execute([$uid]);
$attendanceList = $attStmt->fetchAll();

// Upcoming scheduled community activities for this student's block
$nextCommActivities = [];
if ($blockId > 0) {
    $ncStmt = $pdo->prepare("
        SELECT * FROM community_activities
        WHERE is_archived = 0
          AND status IN ('scheduled', 'ongoing')
          AND (block_id IS NULL OR block_id = ?)
          AND activity_date >= CURDATE()
        ORDER BY activity_date ASC, time_start ASC
        LIMIT 3
    ");
    $ncStmt->execute([$blockId]);
    $nextCommActivities = $ncStmt->fetchAll();
}

$totalSessions = count($attendanceList);
$presentCount = 0;
$lateCount = 0;
$excusedCount = 0;
$absentCount = 0;
foreach ($attendanceList as $a) {
    if ($a['status'] === 'Present') $presentCount++;
    elseif ($a['status'] === 'Late') $lateCount++;
    elseif ($a['status'] === 'Excused') $excusedCount++;
    else $absentCount++;
}

$creditedSessions = $presentCount + $lateCount + $excusedCount;
$attendancePercentage = $totalSessions > 0 ? round(($creditedSessions / $totalSessions) * 100) : 100;

// Fetch block activities with this student's submission status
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

$pageTitle = 'Student Dashboard';
$activeTab = 'dashboard';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/app/student/qr_code.php" class="btn btn-secondary">
        <i class="fa-solid fa-qrcode"></i> My QR Code
    </a>
    <a href="' . BASE_URL . '/app/student/report.php" class="btn btn-primary">
        <i class="fa-solid fa-file-contract"></i> Activity Report
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';

// SVG ring calculations
$circumference = 2 * M_PI * 52;
$strokeDashoffset = $circumference - ($attendancePercentage / 100) * $circumference;
?>

<main class="app-content">
    <!-- Student Identity Banner -->
    <div class="card-container student-identity-banner">
        <div style="display:flex;align-items:center;gap:14px;">
            <div class="brand-logo-wrap" style="width:52px;height:52px;min-width:52px;">
                <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="Logo" class="brand-logo-img">
            </div>
            <div>
                <h2 style="font-size:1.15rem;font-weight:800;color:var(--text-main);"><?= htmlspecialchars($user['full_name']) ?></h2>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
                    <span class="badge badge-cyan">ID: <?= htmlspecialchars($user['student_id_number'] ?: 'N/A') ?></span>
                    <span class="badge badge-purple"><?= htmlspecialchars($user['block_name'] ?: 'Unassigned Block') ?></span>
                    <span class="badge badge-cwts"><?= htmlspecialchars($user['component'] ?: 'CWTS') ?></span>
                </div>
            </div>
        </div>
        <div class="student-identity-meta">
            <div><strong>Schedule:</strong> <?= htmlspecialchars($user['block_schedule'] ?: 'TBA') ?></div>
            <div style="margin-top:4px;"><?= ComplianceHelper::badgeHtml($complianceSummary['compliance_status']) ?></div>
            <div class="student-identity-action">
                <a href="<?= BASE_URL ?>/app/student/qr_code.php" class="btn btn-primary btn-sm" style="text-decoration:none;width:100%;justify-content:center;">
                    <i class="fa-solid fa-qrcode"></i> Show My QR Pass
                </a>
            </div>
        </div>
    </div>

    <!-- Role-Specific Summary Cards (§4.5: Attendance %, Hours Completed, Requirements Completed, Pending Submissions, Next Activity) -->
    <?php
        $pendingSubCount = 0;
        foreach ($activities as $aItem) {
            if (empty($aItem['submission_id'])) $pendingSubCount++;
        }
        $nextActTitle = !empty($nextCommActivities) ? $nextCommActivities[0]['title'] : 'No Upcoming Activity';
        $nextActDate = !empty($nextCommActivities) ? date('M d, Y', strtotime($nextCommActivities[0]['activity_date'])) : 'Check Schedule';
    ?>
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));">
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Attendance %</span>
                <span class="stat-number" style="font-size:1.45rem;"><?= $attendancePercentage ?>%</span>
                <span style="font-size:.73rem;color:var(--accent-emerald);"><?= $creditedSessions ?>/<?= $totalSessions ?> Credited</span>
            </div>
            <div class="stat-icon-wrap tile-emerald" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-calendar-check"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Hours Completed</span>
                <span class="stat-number" style="font-size:1.45rem;"><?= $complianceSummary['service_hours'] ?>h</span>
                <span style="font-size:.73rem;color:var(--accent-cyan);">of <?= $complianceSummary['required_hours'] ?> hrs required</span>
            </div>
            <div class="stat-icon-wrap tile-cyan" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Requirements</span>
                <span class="stat-number" style="font-size:1.45rem;"><?= $complianceSummary['req_completed'] ?>/<?= $complianceSummary['req_total'] ?></span>
                <span style="font-size:.73rem;color:var(--accent-purple);"><?= $pendingSubCount ?> Pending Work</span>
            </div>
            <div class="stat-icon-wrap tile-purple" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-list-check"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Next Activity</span>
                <span style="font-weight:800;font-size:.86rem;color:var(--text-main);line-height:1.25;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($nextActTitle) ?></span>
                <span style="font-size:.72rem;color:var(--accent-amber);"><?= htmlspecialchars($nextActDate) ?></span>
            </div>
            <div class="stat-icon-wrap tile-amber" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-calendar-day"></i></div>
        </div>
    </div>

    <!-- Activity Schedule View Card (§4.3) -->
    <?php if (!empty($nextCommActivities)): ?>
        <div class="card-container" style="padding:14px 18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                <div>
                    <h2 class="card-title-text" style="font-size:.96rem;"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>Upcoming Community Activities Schedule</h2>
                    <span class="card-subtitle-text">Present your 2&times;2 Student QR ID to your instructor on site</span>
                </div>
                <a href="<?= BASE_URL ?>/app/student/community.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;">
                <?php foreach ($nextCommActivities as $nca): ?>
                    <div style="padding:10px 14px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                        <div style="display:flex;justify-content:space-between;gap:8px;">
                            <strong style="font-size:.86rem;color:var(--text-main);"><?= htmlspecialchars($nca['title']) ?></strong>
                            <span class="badge badge-cyan"><?= (float)$nca['service_hours'] ?>h</span>
                        </div>
                        <div style="font-size:.75rem;color:var(--text-muted);margin-top:4px;">
                            <i class="fa-regular fa-clock" style="color:var(--primary);"></i> <?= date('M d, Y', strtotime($nca['activity_date'])) ?> (<?= date('h:i A', strtotime($nca['time_start'])) ?>)
                            &bull; <?= htmlspecialchars($nca['venue']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECTION: Activities (Upcoming, Submitted & Graded; tap to open and submit) (§5.1) -->
    <div class="card-container" id="studentActivitiesSection">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Activities</h2>
                <span class="card-subtitle-text">Tap any activity to open instructions and submit your work</span>
            </div>
            <span class="badge badge-purple"><?= count($activities) ?> Activity(s)</span>
        </div>

        <div style="padding:18px;" class="mobile-list-grid">
            <?php if (empty($activities)): ?>
                <div class="empty-state" style="padding:28px;">
                    <div class="empty-state-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                    <h3>No Activities Assigned</h3>
                    <p style="font-size:.85rem;color:var(--text-muted);">Your instructor has not posted activities for your block yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activities as $act): ?>
                    <?php
                        $hasSub = !empty($act['submission_id']);
                        $isGraded = $act['submission_status'] === 'graded' && $act['submitted_score'] !== null;
                        $actPayload = [
                            'id' => (int)$act['id'],
                            'title' => $act['title'],
                            'description' => $act['description'],
                            'due_date' => date('M d, Y h:i A', strtotime($act['due_date'])),
                            'max_score' => (int)$act['max_score'],
                            'submitted_content' => $act['submitted_content'] ?? '',
                            'submitted_score' => $act['submitted_score'],
                            'submitted_feedback' => $act['submitted_feedback'] ?? '',
                            'status' => $isGraded ? 'Graded' : ($hasSub ? 'Submitted' : 'Upcoming')
                        ];
                    ?>
                    <div class="mobile-list-card filterable-card" onclick='openActivitySubmitModal(<?= htmlspecialchars(json_encode($actPayload), ENT_QUOTES) ?>)' style="flex-direction:column;align-items:stretch;gap:8px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <strong style="font-size:.96rem;color:var(--text-main);"><?= htmlspecialchars($act['title']) ?></strong>
                            <?php if ($isGraded): ?>
                                <span class="badge badge-active">Graded: <?= (float)$act['submitted_score'] ?> / <?= (int)$act['max_score'] ?></span>
                            <?php elseif ($hasSub): ?>
                                <span class="badge badge-cyan">Submitted</span>
                            <?php else: ?>
                                <span class="badge badge-pending">Upcoming</span>
                            <?php endif; ?>
                        </div>
                        <p style="font-size:.82rem;color:var(--text-muted);line-height:1.45;">
                            <?= htmlspecialchars(mb_strimwidth($act['description'], 0, 120, '...')) ?>
                        </p>
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.75rem;color:var(--text-subtle);padding-top:6px;border-top:1px solid var(--border-light);">
                            <span><i class="fa-regular fa-calendar" style="margin-right:4px;color:var(--primary);"></i>Due: <?= date('M d, Y h:i A', strtotime($act['due_date'])) ?></span>
                            <span style="color:var(--primary);font-weight:600;">Tap to Open &rarr;</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Activity Details & Submission Modal -->
<div class="modal-backdrop" id="studentActivityModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title" id="stuActModalTitle">Activity Submission</h3>
            <button type="button" class="modal-close-btn" data-close-modal="studentActivityModal">&times;</button>
        </div>
        <form onsubmit="submitStudentActivityWork(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="submit_activity">
            <input type="hidden" name="activity_id" id="stuActIdInput">
            <div class="modal-body">
                <div style="padding:12px 16px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);font-size:.84rem;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                        <span id="stuActDueText" style="color:var(--text-muted);"></span>
                        <span id="stuActStatusBadge" class="badge badge-cyan"></span>
                    </div>
                    <p id="stuActDescText" style="color:var(--text-main);line-height:1.5;"></p>
                </div>

                <div id="stuActGradeBox" style="display:none;padding:12px 16px;border-radius:12px;background:rgba(16,185,129,.14);border:1px solid rgba(16,185,129,.4);font-size:.85rem;"></div>

                <div class="form-group">
                    <label class="form-label">Your Reflection / Activity Output *</label>
                    <textarea name="content" id="stuActContentInput" rows="5" class="form-control" placeholder="Write your activity report or response here..." required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Optional File Attachment (PDF, Image, Word &le; 5MB)</label>
                    <input type="file" name="attachment" class="form-control" style="padding:8px 12px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="studentActivityModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit Activity</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function openActivitySubmitModal(act) {
    document.getElementById('stuActIdInput').value = act.id;
    document.getElementById('stuActModalTitle').textContent = act.title;
    document.getElementById('stuActDueText').textContent = `Due: ${act.due_date} • Max Score: ${act.max_score}`;
    document.getElementById('stuActStatusBadge').textContent = act.status;
    document.getElementById('stuActDescText').textContent = act.description;
    document.getElementById('stuActContentInput').value = act.submitted_content || '';

    const gradeBox = document.getElementById('stuActGradeBox');
    if (act.submitted_score !== null && act.submitted_score !== undefined) {
        gradeBox.style.display = 'block';
        gradeBox.innerHTML = `<strong>Score: ${act.submitted_score} / ${act.max_score}</strong><br><span style="color:var(--text-muted);">Instructor Feedback: ${escapeHtml(act.submitted_feedback || 'Good job!')}</span>`;
    } else {
        gradeBox.style.display = 'none';
    }
    openModal('studentActivityModal');
}

async function submitStudentActivityWork(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/activities.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('studentActivityModal');
        setTimeout(() => location.reload(), 500);
    } else {
        showToast(data.message || 'Submission failed', 'error');
    }
}
</script>
