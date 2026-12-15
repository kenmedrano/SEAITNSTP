<?php
/**
 * SEAIT NSTP – Student Progress, Service Hours & Requirements Checklist (§4.5)
 * Displays the student's own service-hours progress ring (completed / required),
 * 3-state compliance badge (Complete / In Progress / Incomplete),
 * requirements checklist, service hours log, and attendance summary.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';

$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];
$blockId = (int)($user['block_id'] ?? 0);

ComplianceHelper::syncAutoRequirements($pdo, $blockId, $uid);
$summary = ComplianceHelper::getStudentSummary($pdo, $uid, $blockId);

// Requirements checklist
$reqStmt = $pdo->prepare("
    SELECT r.*, COALESCE(sr.status, 'pending') AS stu_status, sr.completed_at
    FROM requirements r
    LEFT JOIN student_requirements sr ON sr.requirement_id = r.id AND sr.student_id = ?
    WHERE r.block_id IS NULL OR r.block_id = ?
    ORDER BY r.due_date ASC, r.id ASC
");
$reqStmt->execute([$uid, $blockId]);
$requirements = $reqStmt->fetchAll();

// Service hours log
$shStmt = $pdo->prepare("
    SELECT sh.*, ca.title AS activity_title, ca.activity_type, ca.venue, ca.activity_date, u.full_name AS recorder_name
    FROM service_hours sh
    LEFT JOIN community_activities ca ON sh.community_activity_id = ca.id
    LEFT JOIN users u ON sh.recorded_by = u.id
    WHERE sh.student_id = ?
    ORDER BY sh.created_at DESC
");
$shStmt->execute([$uid]);
$hoursLog = $shStmt->fetchAll();

$instructorName = 'Assigned NSTP Instructor';
if (!empty($user['block_instructor_id'])) {
    $iStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $iStmt->execute([(int)$user['block_instructor_id']]);
    $instructorName = $iStmt->fetchColumn() ?: 'Assigned NSTP Instructor';
}

$hourCertPayload = [
    'type' => 'hour_completion',
    'student_id' => $uid,
    'student_name' => $user['full_name'],
    'student_id_number' => $user['student_id_number'] ?: $user['username'],
    'block_name' => $user['block_name'] ?: 'NSTP Block',
    'component' => $user['component'] ?: 'CWTS',
    'service_hours' => (float)$summary['service_hours'],
    'required_hours' => (float)$summary['required_hours'],
    'attendance_pct' => $summary['attendance_pct'],
    'compliance_status' => $summary['compliance_status'],
    'instructor_name' => $instructorName,
    'issue_date' => date('F d, Y')
];

// Attendance records (moved from Student Dashboard into Monitoring)
$attStmt = $pdo->prepare("
    SELECT a.*, ca.title AS comm_activity_title, ca.activity_type AS comm_activity_type
    FROM attendance a
    LEFT JOIN community_activities ca ON a.activity_id = ca.id
    WHERE a.student_id = ?
    ORDER BY a.session_date DESC
");
$attStmt->execute([$uid]);
$attendanceList = $attStmt->fetchAll();

$totalSessions = count($attendanceList);
$presentCount = 0;
$lateCount = 0;
$excusedCount = 0;
$absentCount = 0;

foreach ($attendanceList as $a) {
    if ($a['status'] === 'Present') $presentCount++;
    elseif ($a['status'] === 'Late') $lateCount++;
    elseif ($a['status'] === 'Excused') $excusedCount++;
    elseif ($a['status'] === 'Absent') $absentCount++;
}

$creditedSessions = $presentCount + $lateCount + $excusedCount;
$attendancePercentage = $totalSessions > 0 ? round(($creditedSessions / $totalSessions) * 100) : 100;
$attCircumference = 2 * M_PI * 52;
$attStrokeDashoffset = $attCircumference - ($attendancePercentage / 100) * $attCircumference;

$circumference = 2 * M_PI * 52;
$strokeDashoffset = $circumference - ($summary['hours_pct'] / 100) * $circumference;

$pageTitle = 'My NSTP Progress & Compliance';
$activeTab = 'monitoring';
$activeSubTab = 'progress';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick=\'openCertificatePreviewModal(' . htmlspecialchars(json_encode($hourCertPayload), ENT_QUOTES) . ')\'>
        <i class="fa-solid fa-award"></i> Hour Certificate
    </button>
    <a href="' . BASE_URL . '/app/student/report.php" class="btn btn-primary">
        <i class="fa-solid fa-file-pdf"></i> Official Report
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="responsive-split-grid">
        <!-- Service Hours Progress Ring + Compliance Status -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-hourglass-half" style="color:var(--accent-emerald);margin-right:8px;"></i>NSTP Service Hours Progress</h2>
                    <span class="card-subtitle-text">Required NSTP Community Service Hours: <?= $summary['required_hours'] ?> hrs</span>
                </div>
                <?= ComplianceHelper::badgeHtml($summary['compliance_status']) ?>
            </div>

            <div style="padding:20px;display:flex;flex-direction:column;gap:18px;">
                <div style="display:flex;align-items:center;justify-content:space-around;flex-wrap:wrap;gap:18px;padding:16px;border-radius:18px;background:var(--bg-surface);border:1px solid var(--border-color);">
                    <div style="position:relative;width:132px;height:132px;display:flex;align-items:center;justify-content:center;">
                        <svg width="132" height="132" style="transform:rotate(-90deg);">
                            <circle cx="66" cy="66" r="52" stroke="rgba(255,255,255,0.08)" stroke-width="10" fill="transparent"></circle>
                            <circle
                                cx="66" cy="66" r="52"
                                stroke="#06B6D4"
                                stroke-width="10"
                                stroke-dasharray="<?= round($circumference, 2) ?>"
                                stroke-dashoffset="<?= round($strokeDashoffset, 2) ?>"
                                stroke-linecap="round"
                                fill="transparent"
                            ></circle>
                        </svg>
                        <div style="position:absolute;text-align:center;">
                            <div style="font-size:1.35rem;font-weight:900;color:var(--text-main);line-height:1;"><?= $summary['service_hours'] ?>h</div>
                            <div style="font-size:.66rem;color:var(--text-muted);font-weight:600;margin-top:3px;">OF <?= $summary['required_hours'] ?> HRS</div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;flex:1;min-width:170px;">
                        <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-light);">
                            <span style="font-size:.72rem;color:var(--text-muted);">Hours Completed</span>
                            <div style="font-size:1.05rem;font-weight:800;color:#10B981;margin-top:2px;"><?= $summary['service_hours'] ?> hrs (<?= $summary['hours_pct'] ?>%)</div>
                        </div>
                        <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-light);">
                            <span style="font-size:.72rem;color:var(--text-muted);">Requirements</span>
                            <div style="font-size:1.05rem;font-weight:800;color:var(--accent-cyan);margin-top:2px;"><?= $summary['req_completed'] ?> / <?= $summary['req_total'] ?></div>
                        </div>
                        <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-light);">
                            <span style="font-size:.72rem;color:var(--text-muted);">Attendance Rate</span>
                            <div style="font-size:1.05rem;font-weight:800;margin-top:2px;"><?= $summary['attendance_pct'] ?>%</div>
                        </div>
                        <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-light);">
                            <span style="font-size:.72rem;color:var(--text-muted);">Absences</span>
                            <div style="font-size:1.05rem;font-weight:800;color:<?= $summary['absences'] >= 3 ? '#EF4444' : 'var(--text-main)' ?>;margin-top:2px;"><?= $summary['absences'] ?></div>
                        </div>
                    </div>
                </div>

                <!-- View Hour Completion Certificate Action -->
                <div style="display:flex;justify-content:flex-end;">
                    <button type="button" class="btn btn-primary btn-sm" style="width:100%;justify-content:center;" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode($hourCertPayload), ENT_QUOTES) ?>)'>
                        <i class="fa-solid fa-award"></i> View &amp; Download Hour Completion Certificate
                    </button>
                </div>

                <!-- Service Hours Log -->
                <div>
                    <h3 style="font-size:.9rem;font-weight:800;margin-bottom:8px;">Credited Service Hours Log</h3>
                    <div class="mobile-list-grid">
                        <?php if (empty($hoursLog)): ?>
                            <div style="font-size:.82rem;color:var(--text-muted);padding:12px;">No service hours credited yet. Attend scheduled community activities to earn hours.</div>
                        <?php else: ?>
                            <?php foreach ($hoursLog as $h): ?>
                                <?php
                                    $logCertPayload = [
                                        'type' => !empty($h['community_activity_id']) ? 'community_activity' : 'hour_completion',
                                        'activity_id' => (int)($h['community_activity_id'] ?? $h['id']),
                                        'activity_title' => $h['activity_title'] ?: ($h['reason'] ?: 'NSTP Community Service'),
                                        'activity_type' => $h['activity_type'] ?: 'outreach_program',
                                        'activity_type_label' => !empty($h['activity_type']) ? ComplianceHelper::activityTypeLabel($h['activity_type']) : 'NSTP Service Credit',
                                        'activity_date' => !empty($h['activity_date']) ? date('F d, Y', strtotime($h['activity_date'])) : date('F d, Y', strtotime($h['created_at'])),
                                        'venue' => $h['venue'] ?: 'Tupi, South Cotabato',
                                        'service_hours' => (float)$h['hours'],
                                        'required_hours' => (float)$summary['required_hours'],
                                        'student_id' => $uid,
                                        'student_name' => $user['full_name'],
                                        'student_id_number' => $user['student_id_number'] ?: $user['username'],
                                        'block_name' => $user['block_name'] ?: 'NSTP Block',
                                        'component' => $user['component'] ?: 'CWTS',
                                        'instructor_name' => $h['recorder_name'] ?: $instructorName
                                    ];
                                ?>
                                <div class="mobile-list-card" style="cursor:default;flex-wrap:wrap;">
                                    <div>
                                        <div style="font-weight:700;font-size:.88rem;"><?= htmlspecialchars($h['reason'] ?: ($h['activity_title'] ?: 'NSTP Service Credit')) ?></div>
                                        <div style="font-size:.74rem;color:var(--text-muted);">
                                            Source: <?= strtoupper(htmlspecialchars($h['source'])) ?> &bull; <?= date('M d, Y', strtotime($h['created_at'])) ?>
                                        </div>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <span class="badge badge-present">+<?= (float)$h['hours'] ?> hrs</span>
                                        <button type="button" class="btn btn-secondary btn-sm" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode($logCertPayload), ENT_QUOTES) ?>)' title="View Certificate">
                                            <i class="fa-solid fa-certificate"></i> View Cert
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Requirements Checklist -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>Block Requirements Checklist</h2>
                    <span class="card-subtitle-text">Linked assignments, quizzes, and community activities auto-complete when submitted</span>
                </div>
                <span class="badge badge-purple"><?= $summary['req_completed'] ?>/<?= $summary['req_total'] ?> Done</span>
            </div>

            <div style="padding:16px;" class="mobile-list-grid">
                <?php if (empty($requirements)): ?>
                    <div class="empty-state">
                        <p style="color:var(--text-muted);">No specific block requirements posted yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($requirements as $r): ?>
                        <?php $isDone = ($r['stu_status'] === 'completed'); ?>
                        <div class="mobile-list-card" style="cursor:default;border-left:4px solid <?= $isDone ? '#10B981' : '#F59E0B' ?>;">
                            <div>
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <strong style="font-size:.92rem;color:var(--text-main);"><?= htmlspecialchars($r['title']) ?></strong>
                                    <span class="badge badge-cwts" style="font-size:.62rem;"><?= strtoupper(htmlspecialchars($r['requirement_type'])) ?></span>
                                </div>
                                <?php if (!empty($r['description'])): ?>
                                    <div style="font-size:.78rem;color:var(--text-muted);margin-top:3px;"><?= htmlspecialchars($r['description']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($r['due_date'])): ?>
                                    <div style="font-size:.73rem;color:var(--text-subtle);margin-top:4px;">
                                        Due: <?= date('M d, Y', strtotime($r['due_date'])) ?>
                                        <?php if ($isDone && !empty($r['completed_at'])): ?>
                                            &bull; Completed <?= date('M d, Y', strtotime($r['completed_at'])) ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= $isDone ? 'badge-present' : 'badge-late' ?>">
                                <i class="fa-solid <?= $isDone ? 'fa-check' : 'fa-clock' ?>"></i> <?= $isDone ? 'Completed' : 'Pending' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- View Attendance + Attendance % Ring (Moved from Dashboard into Monitoring) -->
    <div class="card-container" id="studentViewAttendanceSection">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-calendar-check" style="color:var(--accent-emerald);margin-right:8px;"></i>View Attendance</h2>
                <span class="card-subtitle-text">Your session attendance log and standing</span>
            </div>
            <span class="badge badge-active"><?= $totalSessions ?> Session(s)</span>
        </div>

        <div style="padding:20px;display:flex;flex-direction:column;gap:18px;">
            <!-- Attendance % Ring + Pill Counts -->
            <div style="display:flex;align-items:center;justify-content:space-around;flex-wrap:wrap;gap:18px;padding:16px;border-radius:18px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div style="position:relative;width:128px;height:128px;display:flex;align-items:center;justify-content:center;">
                    <svg width="128" height="128" style="transform:rotate(-90deg);">
                        <circle cx="64" cy="64" r="52" stroke="rgba(255,255,255,0.08)" stroke-width="10" fill="transparent"></circle>
                        <circle
                            cx="64" cy="64" r="52"
                            stroke="#10B981"
                            stroke-width="10"
                            stroke-dasharray="<?= round($attCircumference, 2) ?>"
                            stroke-dashoffset="<?= round($attStrokeDashoffset, 2) ?>"
                            stroke-linecap="round"
                            fill="transparent"
                        ></circle>
                    </svg>
                    <div style="position:absolute;text-align:center;">
                        <div style="font-size:1.55rem;font-weight:900;color:var(--text-main);line-height:1;"><?= $attendancePercentage ?>%</div>
                        <div style="font-size:.68rem;color:var(--text-muted);font-weight:600;margin-top:2px;">ATTENDANCE</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;flex:1;min-width:160px;">
                    <div style="padding:8px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-light);">
                        <span class="badge badge-present">Present</span>
                        <div style="font-size:1.1rem;font-weight:800;margin-top:4px;"><?= $presentCount ?></div>
                    </div>
                    <div style="padding:8px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-light);">
                        <span class="badge badge-late">Late</span>
                        <div style="font-size:1.1rem;font-weight:800;margin-top:4px;"><?= $lateCount ?></div>
                    </div>
                    <div style="padding:8px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-light);">
                        <span class="badge badge-excused">Excused</span>
                        <div style="font-size:1.1rem;font-weight:800;margin-top:4px;"><?= $excusedCount ?></div>
                    </div>
                    <div style="padding:8px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-light);">
                        <span class="badge badge-absent">Absent</span>
                        <div style="font-size:1.1rem;font-weight:800;margin-top:4px;"><?= $absentCount ?></div>
                    </div>
                </div>
            </div>

            <!-- Session List -->
            <div class="mobile-list-grid">
                <?php if (empty($attendanceList)): ?>
                    <div class="empty-state" style="padding:24px;">
                        <p style="font-size:.86rem;color:var(--text-muted);">No attendance sessions recorded for you yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($attendanceList as $att): ?>
                        <?php
                            $bClass = 'badge-present';
                            if ($att['status'] === 'Late') $bClass = 'badge-late';
                            elseif ($att['status'] === 'Excused') $bClass = 'badge-excused';
                            elseif ($att['status'] === 'Absent') $bClass = 'badge-absent';
                        ?>
                        <div class="mobile-list-card filterable-card" style="cursor:default;">
                            <div>
                                <div style="font-weight:700;font-size:.92rem;">
                                    <?= date('M d, Y', strtotime($att['session_date'])) ?>
                                    — <?= htmlspecialchars($att['comm_activity_title'] ?: 'Regular Class Session') ?>
                                </div>
                                <div style="font-size:.76rem;color:var(--text-muted);">
                                    In: <strong><?= !empty($att['time_in']) ? date('h:i A', strtotime($att['time_in'])) : '—' ?></strong>
                                    &bull; Out: <strong><?= !empty($att['time_out']) ? date('h:i A', strtotime($att['time_out'])) : '—' ?></strong>
                                    <?php if (!empty($att['remarks'])): ?>
                                        &bull; <?= htmlspecialchars($att['remarks']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="badge <?= $bClass ?>"><?= htmlspecialchars($att['status']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
