<?php
/**
 * SEAIT NSTP – Instructor QR Attendance Tracking & Live Session Monitor (§4.4)
 * Instructor Flow:
 * 1. Select Block -> Activity Type -> Scheduled Activity -> Date
 * 2. Choose Mode: Check-In or Check-Out
 * 3. Tap "Scan Student QR ID" (2x2 scanner frame + photo/manual fallbacks + sound/vibration + OK confirmation popup)
 * 4. View 5-second live monitor counters and manually correct entries with audit remarks.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/compliance_helper.php';

$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$myBlocks = [];
if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $stmt->execute($blockIds);
    $myBlocks = $stmt->fetchAll();
}

$selectedBlockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : (int)($myBlocks[0]['id'] ?? 0);
if (!in_array($selectedBlockId, $blockIds, true) && !empty($blockIds)) {
    $selectedBlockId = $blockIds[0];
}

$activityType = trim($_GET['activity_type'] ?? 'class_session');
$selectedActivityId = isset($_GET['activity_id']) && $_GET['activity_id'] !== '' ? (int)$_GET['activity_id'] : 0;
$sessionDate = $_GET['session_date'] ?? date('Y-m-d');

// Load scheduled community activities for this instructor / block
$scheduledActivities = [];
if (!empty($blockIds)) {
    $caStmt = $pdo->prepare("
        SELECT * FROM community_activities
        WHERE is_archived = 0
          AND (block_id IS NULL OR block_id = ?)
        ORDER BY activity_date DESC, time_start DESC
    ");
    $caStmt->execute([$selectedBlockId]);
    $scheduledActivities = $caStmt->fetchAll();
}

// If an activity_id is chosen, sync activity_type and session_date to that activity
$activeCommActivity = null;
foreach ($scheduledActivities as $ca) {
    if ((int)$ca['id'] === $selectedActivityId) {
        $activeCommActivity = $ca;
        $activityType = $ca['activity_type'];
        $sessionDate = $ca['activity_date'];
        break;
    }
}
if ($activityType !== 'class_session' && !$activeCommActivity) {
    foreach ($scheduledActivities as $ca) {
        if ($ca['activity_type'] === $activityType) {
            $activeCommActivity = $ca;
            $selectedActivityId = (int)$ca['id'];
            $sessionDate = $ca['activity_date'];
            break;
        }
    }
}
if ($activityType === 'class_session') {
    $selectedActivityId = 0;
}

// Roster with attendance for the selected (block_id, session_date, activity_id)
$roster = [];
if ($selectedBlockId > 0) {
    $rStmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.student_id_number, u.username,
               a.id AS att_id, a.status AS att_status, a.time_in, a.time_out,
               a.scan_method, a.remarks AS att_remarks
        FROM users u
        LEFT JOIN attendance a
               ON a.student_id = u.id
              AND a.block_id = ?
              AND a.session_date = ?
              AND (a.activity_id <=> ?)
        WHERE u.role = 'student' AND u.block_id = ? AND u.status = 'active'
        ORDER BY u.full_name ASC
    ");
    $rStmt->execute([
        $selectedBlockId,
        $sessionDate,
        $selectedActivityId > 0 ? $selectedActivityId : null,
        $selectedBlockId
    ]);
    $roster = $rStmt->fetchAll();
}

$activityTypeOptions = [
    'class_session' => 'Class Session',
    'outreach_program' => 'Outreach Program',
    'literacy_activity' => 'Literacy Activity',
    'drill' => 'Drill',
    'seminar' => 'Seminar',
    'community_engagement' => 'Community Engagement',
    'other' => 'Other Activity'
];

$sessionBannerTitle = $activeCommActivity
    ? ($activeCommActivity['title'] . ' (' . ComplianceHelper::activityTypeLabel($activeCommActivity['activity_type']) . ')')
    : ('Regular Class Session — ' . date('F d, Y', strtotime($sessionDate)));

$pageTitle = 'QR Attendance & Live Monitor';
$activeTab = 'management';
$activeSubTab = 'attendance';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <form method="GET" action="" id="attFilterForm" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;width:100%;">
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($selectedBlockId === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $myBlocks)) . '
        </select>
        <select name="activity_type" class="toolbar-filter-select" onchange="document.getElementById(\'attActSelect\').value=\'\';this.form.submit()">
            ' . implode('', array_map(fn($k, $v) => '<option value="' . htmlspecialchars($k) . '" ' . ($activityType === $k ? 'selected' : '') . '>' . htmlspecialchars($v) . '</option>', array_keys($activityTypeOptions), array_values($activityTypeOptions))) . '
        </select>
        <select name="activity_id" id="attActSelect" class="toolbar-filter-select" style="' . ($activityType === 'class_session' ? 'display:none;' : '') . '" onchange="this.form.submit()">
            <option value="">-- Select Scheduled Activity --</option>
            ' . implode('', array_map(fn($ca) => '<option value="' . (int)$ca['id'] . '" ' . ($selectedActivityId === (int)$ca['id'] ? 'selected' : '') . '>' . htmlspecialchars($ca['title'] . ' (' . date('M d', strtotime($ca['activity_date'])) . ')') . '</option>', array_filter($scheduledActivities, fn($ca) => $activityType === 'class_session' || $ca['activity_type'] === $activityType))) . '
        </select>
        <input type="date" name="session_date" value="' . htmlspecialchars($sessionDate) . '" class="toolbar-filter-select" style="padding-right:10px;" onchange="this.form.submit()">
    </form>
';
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/api/attendance.php?action=export_csv&block_id=' . $selectedBlockId . '&activity_type=' . urlencode($activityType) . '&activity_id=' . $selectedActivityId . '&date_from=' . urlencode($sessionDate) . '&date_to=' . urlencode($sessionDate) . '" class="btn btn-secondary">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </a>
    <button type="button" class="btn btn-primary" onclick="startAttendanceQrScanner(\'check_in\')">
        <i class="fa-solid fa-qrcode"></i> Scan Student QR ID
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Live Attendance Counters Strip (Auto-Polls Every 5 Seconds) -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));">
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Expected</span>
                <span class="stat-number" id="liveCntExpected" style="font-size:1.5rem;"><?= count($roster) ?></span>
            </div>
            <div class="stat-icon-wrap tile-cyan" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-users"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Present</span>
                <span class="stat-number" id="liveCntPresent" style="font-size:1.5rem;color:#10B981;">0</span>
            </div>
            <div class="stat-icon-wrap tile-emerald" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-check"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Late</span>
                <span class="stat-number" id="liveCntLate" style="font-size:1.5rem;color:#F59E0B;">0</span>
            </div>
            <div class="stat-icon-wrap tile-amber" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-clock"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Absent</span>
                <span class="stat-number" id="liveCntAbsent" style="font-size:1.5rem;color:#EF4444;">0</span>
            </div>
            <div class="stat-icon-wrap tile-rose" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-xmark"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Checked Out</span>
                <span class="stat-number" id="liveCntOut" style="font-size:1.5rem;color:var(--accent-purple);">0</span>
            </div>
            <div class="stat-icon-wrap tile-purple" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-right-from-bracket"></i></div>
        </div>
    </div>

    <!-- Quick Mode Launch Bar: Check-In vs Check-Out -->
    <div class="card-container" style="padding:14px 18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-size:.76rem;color:var(--accent-cyan);font-weight:700;text-transform:uppercase;">Active Session / Activity</div>
            <div style="font-weight:800;font-size:.98rem;color:var(--text-main);"><?= htmlspecialchars($sessionBannerTitle) ?></div>
            <?php if ($activeCommActivity): ?>
                <div style="font-size:.78rem;color:var(--text-muted);">
                    <i class="fa-regular fa-clock"></i> <?= date('h:i A', strtotime($activeCommActivity['time_start'])) ?> – <?= date('h:i A', strtotime($activeCommActivity['time_end'])) ?>
                    (Grace: <?= (int)$activeCommActivity['grace_minutes'] ?> mins &bull; <?= (float)$activeCommActivity['service_hours'] ?> Service Hrs)
                </div>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary" onclick="startAttendanceQrScanner('check_in')">
                <i class="fa-solid fa-qrcode"></i> Scan Check-In
            </button>
            <button type="button" class="btn btn-secondary" onclick="startAttendanceQrScanner('check_out')">
                <i class="fa-solid fa-right-from-bracket"></i> Scan Check-Out
            </button>
            <button type="button" class="btn btn-secondary" onclick="markAllPresent()">
                <i class="fa-solid fa-check-double"></i> All Present
            </button>
        </div>
    </div>

    <!-- Live Latest Scans Feed -->
    <div class="card-container">
        <div class="card-header-block" style="padding:12px 18px;">
            <div>
                <h2 class="card-title-text" style="font-size:.95rem;"><i class="fa-solid fa-tower-broadcast" style="color:#10B981;margin-right:8px;"></i>Live QR Scans Feed</h2>
                <span class="card-subtitle-text">Auto-refreshes every 5 seconds (<span id="livePollTimestamp">Live</span>)</span>
            </div>
        </div>
        <div id="liveLatestScansBox" style="padding:12px 16px;display:flex;flex-direction:column;gap:8px;max-height:220px;overflow-y:auto;">
            <div style="font-size:.82rem;color:var(--text-muted);">Loading live scans...</div>
        </div>
    </div>

    <!-- Full Block Session Roster & Manual Correction -->
    <div class="card-container">
        <form onsubmit="submitBlockAttendance(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="save_session">
            <input type="hidden" name="block_id" value="<?= $selectedBlockId ?>">
            <input type="hidden" name="session_date" value="<?= htmlspecialchars($sessionDate) ?>">
            <input type="hidden" name="activity_id" value="<?= $selectedActivityId ?>">

            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-clipboard-user" style="color:var(--primary);margin-right:8px;"></i>Block Attendance Roster (<?= count($roster) ?> Students)</h2>
                    <span class="card-subtitle-text">View Time-In / Time-Out or click "Correct" to manually adjust a student's record with an audit remark</span>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save Roster
                </button>
            </div>

            <div style="padding:16px;" class="mobile-list-grid">
                <?php if (empty($roster)): ?>
                    <div class="empty-state">
                        <p style="color:var(--text-muted);">No students enrolled in this block yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($roster as $stu): ?>
                        <?php
                            $sid = (int)$stu['id'];
                            $currentSt = $stu['att_status'] ?: 'Absent';
                            $tIn = !empty($stu['time_in']) ? date('h:i A', strtotime($stu['time_in'])) : '—';
                            $tOut = !empty($stu['time_out']) ? date('h:i A', strtotime($stu['time_out'])) : '—';
                            $correctPayload = [
                                'student_id' => $sid,
                                'full_name' => $stu['full_name'],
                                'student_id_number' => $stu['student_id_number'],
                                'status' => $stu['att_status'] ?: 'Present',
                                'time_in' => !empty($stu['time_in']) ? date('H:i', strtotime($stu['time_in'])) : '',
                                'time_out' => !empty($stu['time_out']) ? date('H:i', strtotime($stu['time_out'])) : '',
                                'remarks' => $stu['att_remarks'] ?? ''
                            ];
                        ?>
                        <div class="mobile-list-card filterable-card" style="cursor:default;flex-wrap:wrap;">
                            <div class="table-user-cell">
                                <div class="table-user-avatar"><?= htmlspecialchars(strtoupper(substr($stu['full_name'], 0, 1))) ?></div>
                                <div>
                                    <div style="font-weight:700;font-size:.92rem;"><?= htmlspecialchars($stu['full_name']) ?></div>
                                    <div style="font-size:.75rem;color:var(--accent-cyan);">
                                        <?= htmlspecialchars($stu['student_id_number']) ?>
                                        &bull; In: <strong><?= $tIn ?></strong> | Out: <strong><?= $tOut ?></strong>
                                    </div>
                                </div>
                            </div>

                            <div class="att-row-controls">
                                <select name="statuses[<?= $sid ?>]" class="form-control att-status-select" style="width:130px;height:40px;">
                                    <?php foreach (['Present', 'Late', 'Excused', 'Absent'] as $opt): ?>
                                        <option value="<?= $opt ?>" <?= $currentSt === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="remarks[<?= $sid ?>]" class="form-control" style="width:160px;height:40px;" placeholder="Remarks" value="<?= htmlspecialchars($stu['att_remarks'] ?? '') ?>">
                                <button type="button" class="btn btn-secondary btn-sm" onclick='openManualCorrectModal(<?= htmlspecialchars(json_encode($correctPayload), ENT_QUOTES) ?>)' title="Manual Correction with Audit Log">
                                    <i class="fa-solid fa-pen-to-square"></i> Correct
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </form>
    </div>
</main>

<!-- Full-Screen 2x2 QR Attendance Scanner Overlay -->
<div class="qr-scanner-fullscreen" id="attQrOverlay">
    <div class="qr-scanner-header">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <div class="brand-logo-wrap" style="width:36px;height:36px;min-width:36px;">
                <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="Logo" class="brand-logo-img">
            </div>
            <div style="min-width:0;">
                <div id="attScannerHeaderTitle" style="font-weight:800;font-size:.92rem;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">QR Attendance Check-In</div>
                <div style="font-size:.72rem;color:#fca5a5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($sessionBannerTitle) ?></div>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm qr-scanner-close-btn" onclick="stopAttendanceQrScanner()">
            <i class="fa-solid fa-xmark"></i> Close
        </button>
    </div>

    <!-- Mode Switcher Inside Scanner -->
    <div style="display:flex;gap:8px;justify-content:center;padding:8px 16px;background:rgba(15,23,42,.85);">
        <button type="button" id="scannerModeInBtn" class="btn btn-primary btn-sm" onclick="setScannerMode('check_in')">
            <i class="fa-solid fa-right-to-bracket"></i> Mode: Check-In
        </button>
        <button type="button" id="scannerModeOutBtn" class="btn btn-secondary btn-sm" onclick="setScannerMode('check_out')">
            <i class="fa-solid fa-right-from-bracket"></i> Mode: Check-Out
        </button>
    </div>

    <div class="qr-scan-frame-wrap">
        <div class="qr-scan-laser"></div>
        <div id="attQrReader" style="width:100%;height:100%;"></div>
    </div>

    <div class="qr-scanner-controls">
        <div id="attCameraStatusMsg" class="qr-camera-status-bar">Initializing phone rear camera...</div>
        <div class="qr-scanner-btn-grid qr-scanner-btn-grid-3">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.SeaitQrScanner?.switchCamera('attCameraStatusMsg')">
                <i class="fa-solid fa-camera-rotate"></i> Flip Camera
            </button>
            <label class="btn btn-primary btn-sm" style="cursor:pointer;margin:0;">
                <i class="fa-solid fa-camera"></i> Phone Camera
                <input type="file" accept="image/*" capture="environment" style="display:none;" onchange="scanAttendanceQrPhoto(this)">
            </label>
            <label class="btn btn-secondary btn-sm" style="cursor:pointer;margin:0;">
                <i class="fa-solid fa-image"></i> Gallery Photo
                <input type="file" accept="image/*" style="display:none;" onchange="scanAttendanceQrPhoto(this)">
            </label>
        </div>
        <div class="inline-input-btn-row" style="margin-top:2px;">
            <input type="text" id="quickCheckinIdInput" class="form-control" placeholder="Or enter Student ID e.g. 2023-01001">
            <button type="button" class="btn btn-primary" onclick="processAttendanceQr(document.getElementById('quickCheckinIdInput').value, 'manual')">
                <i class="fa-solid fa-check"></i> Submit ID
            </button>
        </div>
    </div>
</div>

<!-- Attendance QR Scan Confirmation Pop-Up Modal (Requires pressing "OK" before next scan) -->
<div class="modal-backdrop" id="attScanConfirmModal" data-static-backdrop="1" style="z-index:2600;align-items:center;padding:16px;">
    <div class="modal-card" style="max-width:380px;border-radius:20px;text-align:center;">
        <div class="modal-body" style="padding:24px 20px 16px;display:flex;flex-direction:column;align-items:center;gap:12px;">
            <div id="attConfirmIconWrap" style="width:60px;height:60px;border-radius:50%;background:rgba(16,185,129,.2);border:2px solid #10B981;color:#10B981;display:flex;align-items:center;justify-content:center;font-size:28px;">
                <i id="attConfirmIcon" class="fa-solid fa-check"></i>
            </div>
            <h3 id="attConfirmTitle" style="font-size:1.15rem;font-weight:800;color:var(--text-main);margin:0;">Attendance Confirmed!</h3>
            <p id="attConfirmMessage" style="font-size:.86rem;color:var(--text-muted);line-height:1.45;margin:0;"></p>
            <div id="attConfirmStudentBox" style="width:100%;padding:12px 14px;border-radius:14px;background:var(--bg-surface);border:1px solid var(--border-color);display:none;flex-direction:column;gap:6px;font-size:.82rem;text-align:left;">
                <div style="display:flex;justify-content:space-between;gap:8px;"><span style="color:var(--text-muted);">Student Name:</span><strong id="attConfirmStuName" style="color:var(--text-main);text-align:right;"></strong></div>
                <div style="display:flex;justify-content:space-between;gap:8px;"><span style="color:var(--text-muted);">Student ID:</span><strong id="attConfirmStuId" style="color:var(--accent-cyan);"></strong></div>
                <div style="display:flex;justify-content:space-between;gap:8px;"><span style="color:var(--text-muted);">Recorded Time:</span><strong id="attConfirmTime" style="color:var(--text-main);"></strong></div>
                <div style="display:flex;justify-content:space-between;gap:8px;"><span style="color:var(--text-muted);">Status:</span><span id="attConfirmStatusBadge" class="badge badge-present">PRESENT</span></div>
            </div>
            <div style="font-size:.75rem;color:var(--text-subtle);">Press <strong>OK</strong> to proceed to the next scan.</div>
        </div>
        <div class="modal-footer" style="padding:12px 20px 18px;border-top:none;display:flex;">
            <button type="button" id="attConfirmOkBtn" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;font-weight:800;" onclick="acknowledgeAttendanceScan()">
                OK
            </button>
        </div>
    </div>
</div>

<!-- Manual Entry Correction Modal (Audit-Logged) -->
<div class="modal-backdrop" id="manualCorrectModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary);margin-right:8px;"></i>Manual Attendance Correction</h3>
            <button type="button" class="modal-close-btn" data-close-modal="manualCorrectModal">&times;</button>
        </div>
        <form onsubmit="submitManualCorrection(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="manual_correct">
            <input type="hidden" name="student_id" id="corrStudentId">
            <input type="hidden" name="block_id" value="<?= $selectedBlockId ?>">
            <input type="hidden" name="session_date" value="<?= htmlspecialchars($sessionDate) ?>">
            <input type="hidden" name="activity_id" value="<?= $selectedActivityId ?>">
            <div class="modal-body">
                <div style="font-size:.86rem;color:var(--text-muted);">
                    Student: <strong id="corrStudentName" style="color:var(--text-main);"></strong>
                </div>

                <div class="form-group">
                    <label class="form-label">Status *</label>
                    <select name="status" id="corrStatus" class="form-control" required>
                        <option value="Present">Present</option>
                        <option value="Late">Late</option>
                        <option value="Excused">Excused</option>
                        <option value="Absent">Absent</option>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Time-In (optional)</label>
                        <input type="time" name="time_in" id="corrTimeIn" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Time-Out (optional)</label>
                        <input type="time" name="time_out" id="corrTimeOut" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Reason / Audit Remark *</label>
                    <input type="text" name="remarks" id="corrRemarks" class="form-control" placeholder="e.g. Medical excuse slip presented / ID card damaged" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="manualCorrectModal">Cancel</button>
                <button type="submit" class="btn-primary">Save &amp; Log Audit</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let isAwaitingAttendanceOk = false;
let currentScanMode = 'check_in';

function playScanFeedback(isSuccess) {
    try {
        if (navigator.vibrate) {
            navigator.vibrate(isSuccess ? [120] : [180, 80, 180]);
        }
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (AudioCtx) {
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = isSuccess ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(isSuccess ? 880 : 260, ctx.currentTime);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (isSuccess ? 0.14 : 0.28));
        }
    } catch (e) {}
}

function setScannerMode(mode) {
    currentScanMode = (mode === 'check_out') ? 'check_out' : 'check_in';
    const inBtn = document.getElementById('scannerModeInBtn');
    const outBtn = document.getElementById('scannerModeOutBtn');
    const titleEl = document.getElementById('attScannerHeaderTitle');
    if (currentScanMode === 'check_out') {
        inBtn.className = 'btn btn-secondary btn-sm';
        outBtn.className = 'btn btn-primary btn-sm';
        titleEl.textContent = 'QR Attendance Check-Out';
    } else {
        inBtn.className = 'btn btn-primary btn-sm';
        outBtn.className = 'btn btn-secondary btn-sm';
        titleEl.textContent = 'QR Attendance Check-In';
    }
}

function markAllPresent() {
    document.querySelectorAll('.att-status-select').forEach(sel => sel.value = 'Present');
    showToast('All students set to Present. Tap Save Roster to commit.', 'info');
}

async function submitBlockAttendance(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/attendance.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        pollLiveMonitor();
    } else {
        showToast(data.message || 'Error saving attendance', 'error');
    }
}

function openManualCorrectModal(stu) {
    document.getElementById('corrStudentId').value = stu.student_id;
    document.getElementById('corrStudentName').textContent = `${stu.full_name} (${stu.student_id_number})`;
    document.getElementById('corrStatus').value = stu.status;
    document.getElementById('corrTimeIn').value = stu.time_in || '';
    document.getElementById('corrTimeOut').value = stu.time_out || '';
    document.getElementById('corrRemarks').value = stu.remarks || '';
    openModal('manualCorrectModal');
}

async function submitManualCorrection(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/attendance.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('manualCorrectModal');
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Correction failed', 'error');
    }
}

async function startAttendanceQrScanner(mode = 'check_in') {
    setScannerMode(mode);
    isAwaitingAttendanceOk = false;
    document.getElementById('attQrOverlay').classList.add('show');
    if (window.SeaitQrScanner) {
        await window.SeaitQrScanner.startLiveCamera('attQrReader', 'attCameraStatusMsg', (decoded) => {
            if (isAwaitingAttendanceOk) return;
            processAttendanceQr(decoded, 'qr');
        });
    }
}

async function stopAttendanceQrScanner() {
    isAwaitingAttendanceOk = false;
    document.getElementById('attScanConfirmModal')?.classList.remove('show');
    document.getElementById('attQrOverlay').classList.remove('show');
    if (window.SeaitQrScanner) {
        await window.SeaitQrScanner.stopLiveCamera();
    }
    location.reload();
}

async function scanAttendanceQrPhoto(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    showToast('Decoding QR code from photo...', 'info');
    try {
        const decoded = await window.SeaitQrScanner.decodeQrFromImageFile(file);
        await processAttendanceQr(decoded, 'qr');
    } catch (e) {
        playScanFeedback(false);
        showAttendanceConfirmPopup(false, 'Could not detect a valid QR code in the photo.', null);
    } finally {
        input.value = '';
    }
}

function showAttendanceConfirmPopup(isSuccess, message, dataObj) {
    isAwaitingAttendanceOk = true;
    if (window.SeaitQrScanner && typeof window.SeaitQrScanner.pauseScanning === 'function') {
        window.SeaitQrScanner.pauseScanning();
    }

    const modal = document.getElementById('attScanConfirmModal');
    const iconWrap = document.getElementById('attConfirmIconWrap');
    const icon = document.getElementById('attConfirmIcon');
    const title = document.getElementById('attConfirmTitle');
    const msgEl = document.getElementById('attConfirmMessage');
    const stuBox = document.getElementById('attConfirmStudentBox');
    const statusBadge = document.getElementById('attConfirmStatusBadge');

    if (isSuccess && dataObj && dataObj.student) {
        iconWrap.style.background = 'rgba(16,185,129,.2)';
        iconWrap.style.borderColor = '#10B981';
        iconWrap.style.color = '#10B981';
        icon.className = 'fa-solid fa-check';
        title.textContent = (dataObj.mode || 'Attendance') + ' Confirmed!';
        msgEl.textContent = message;
        document.getElementById('attConfirmStuName').textContent = dataObj.student.full_name || '';
        document.getElementById('attConfirmStuId').textContent = dataObj.student.student_id_number || '';
        document.getElementById('attConfirmTime').textContent = dataObj.time_recorded || '';
        statusBadge.textContent = (dataObj.status || 'PRESENT').toUpperCase();
        statusBadge.className = 'badge ' + (dataObj.status === 'Late' ? 'badge-late' : 'badge-present');
        stuBox.style.display = 'flex';
    } else {
        iconWrap.style.background = 'rgba(239,68,68,.2)';
        iconWrap.style.borderColor = '#EF4444';
        iconWrap.style.color = '#EF4444';
        icon.className = 'fa-solid fa-triangle-exclamation';
        title.textContent = 'Scan Rejected';
        msgEl.textContent = message || 'Unable to verify attendance for this QR code.';
        stuBox.style.display = 'none';
    }

    modal.classList.add('show');
    setTimeout(() => {
        document.getElementById('attConfirmOkBtn')?.focus();
    }, 60);
}

function acknowledgeAttendanceScan() {
    document.getElementById('attScanConfirmModal')?.classList.remove('show');
    isAwaitingAttendanceOk = false;
    if (window.SeaitQrScanner && typeof window.SeaitQrScanner.resumeScanning === 'function') {
        window.SeaitQrScanner.resumeScanning();
    }
}

async function processAttendanceQr(qrText, method = 'qr') {
    if (!qrText || !String(qrText).trim()) return;
    isAwaitingAttendanceOk = true;
    if (window.SeaitQrScanner && typeof window.SeaitQrScanner.pauseScanning === 'function') {
        window.SeaitQrScanner.pauseScanning();
    }

    try {
        const fd = new FormData();
        fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
        fd.append('action', 'qr_scan');
        fd.append('block_id', <?= $selectedBlockId ?>);
        fd.append('session_date', <?= json_encode($sessionDate) ?>);
        fd.append('activity_id', <?= $selectedActivityId ?>);
        fd.append('scan_mode', currentScanMode);
        fd.append('scan_method', method);
        fd.append('qr_content', qrText);
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/attendance.php`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            playScanFeedback(true);
            document.getElementById('quickCheckinIdInput').value = '';
            pollLiveMonitor();
            showAttendanceConfirmPopup(true, data.message, data);
        } else {
            playScanFeedback(false);
            showAttendanceConfirmPopup(false, data.message || 'Scan rejected', null);
        }
    } catch (err) {
        playScanFeedback(false);
        showAttendanceConfirmPopup(false, 'Network error while recording attendance.', null);
    }
}

async function pollLiveMonitor() {
    try {
        const url = `${window.SEAIT_BASE_URL}/api/attendance.php?action=live_monitor&block_id=<?= $selectedBlockId ?>&session_date=<?= urlencode($sessionDate) ?>&activity_type=<?= urlencode($activityType) ?>&activity_id=<?= $selectedActivityId ?>`;
        const res = await fetch(url);
        const data = await res.json();
        if (!data.success) return;

        document.getElementById('liveCntExpected').textContent = data.counters.expected;
        document.getElementById('liveCntPresent').textContent = data.counters.present;
        document.getElementById('liveCntLate').textContent = data.counters.late;
        document.getElementById('liveCntAbsent').textContent = data.counters.absent;
        document.getElementById('liveCntOut').textContent = data.counters.checked_out;
        document.getElementById('livePollTimestamp').textContent = 'Updated ' + data.polled_at;

        const box = document.getElementById('liveLatestScansBox');
        if (!data.latest_scans || data.latest_scans.length === 0) {
            box.innerHTML = '<div style="font-size:.82rem;color:var(--text-muted);">No attendance scans recorded for this session yet.</div>';
        } else {
            box.innerHTML = data.latest_scans.map(s => `
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.8rem;">
                    <div>
                        <strong>${escapeHtml(s.student_name)}</strong>
                        <span style="color:var(--accent-cyan);margin-left:6px;">${escapeHtml(s.student_id_number)}</span>
                        <span class="badge badge-cwts" style="margin-left:6px;">${escapeHtml(s.scan_method)}</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span>In: <strong>${escapeHtml(s.time_in)}</strong> | Out: <strong>${escapeHtml(s.time_out)}</strong></span>
                        <span class="badge ${s.status === 'Present' ? 'badge-present' : (s.status === 'Late' ? 'badge-late' : 'badge-absent')}">${escapeHtml(s.status)}</span>
                    </div>
                </div>
            `).join('');
        }
    } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    pollLiveMonitor();
    setInterval(pollLiveMonitor, 5000);
});
</script>
