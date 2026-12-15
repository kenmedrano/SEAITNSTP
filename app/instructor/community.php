<?php
/**
 * SEAIT NSTP – Instructor Community Activities & Records (§4.2)
 * Schedule outreach programs, literacy activities, drills, seminars, and community
 * engagements; upload attendance sheets, accomplishment reports, photos, and certificates;
 * and view/print the SEAIT Letterhead Activity Summary.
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
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();
}

$filterType = trim($_GET['activity_type'] ?? '');
$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$filterStatus = trim($_GET['status'] ?? '');

$sql = "
    SELECT ca.*, b.block_name, b.component, u.full_name AS creator_name,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Present') AS present_count,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Late') AS late_count,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Absent') AS absent_count,
           (SELECT COALESCE(SUM(sh.hours), 0) FROM service_hours sh WHERE sh.community_activity_id = ca.id) AS total_credited_hours
    FROM community_activities ca
    LEFT JOIN blocks b ON ca.block_id = b.id
    LEFT JOIN users u ON ca.created_by = u.id
    WHERE ca.is_archived = 0
      AND (ca.created_by = ? OR ca.block_id IS NULL" . (!empty($blockIds) ? " OR ca.block_id IN (" . implode(',', array_map('intval', $blockIds)) . ")" : "") . ")
";
$params = [$uid];
if ($filterType !== '') {
    $sql .= " AND ca.activity_type = ?";
    $params[] = $filterType;
}
if ($filterBlock > 0) {
    $sql .= " AND ca.block_id = ?";
    $params[] = $filterBlock;
}
if ($filterStatus !== '') {
    $sql .= " AND ca.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY ca.activity_date DESC, ca.time_start DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$activities = $stmt->fetchAll();

// Fetch documents grouped by activity_id
$docsByActivity = [];
if (!empty($activities)) {
    $actIds = array_map(fn($a) => (int)$a['id'], $activities);
    $inAct = implode(',', array_fill(0, count($actIds), '?'));
    $dStmt = $pdo->prepare("SELECT * FROM activity_documents WHERE activity_id IN ($inAct) ORDER BY created_at DESC");
    $dStmt->execute($actIds);
    foreach ($dStmt->fetchAll() as $d) {
        $docsByActivity[(int)$d['activity_id']][] = $d;
    }
}

$activityTypes = [
    'outreach_program' => 'Outreach Program',
    'literacy_activity' => 'Literacy Activity',
    'drill' => 'Drill',
    'seminar' => 'Seminar',
    'community_engagement' => 'Community Engagement',
    'other' => 'Other'
];

$docTypeLabels = [
    'attendance_sheet' => 'Attendance Sheet',
    'accomplishment_report' => 'Accomplishment Report',
    'photo' => 'Activity Photo',
    'certificate' => 'Certificate',
    'other' => 'Other Document'
];

$pageTitle = 'Community Activities & Records';
$activeTab = 'community';
$activeSubTab = 'community';
$toolbarShowSearch = true;
$toolbarClass = 'toolbar-inline-row';
$toolbarSearchPlaceholder = 'Search activity title, venue, block...';
$toolbarLeftHtml = '';
$toolbarRightHtml = '';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <?php if (empty($activities)): ?>
        <div class="card-container empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-people-carry-box"></i></div>
            <h3>No Scheduled Community Activities Yet</h3>
            <p style="color:var(--text-muted);font-size:.86rem;">Create an outreach program, literacy activity, drill, or seminar to track QR attendance and archive field documents.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('createCommActModal')">
                <i class="fa-solid fa-calendar-plus"></i> Schedule First Activity
            </button>
        </div>
    <?php else: ?>
        <div class="mobile-list-grid">
            <?php foreach ($activities as $act): ?>
                <?php
                    $aid = (int)$act['id'];
                    $docs = $docsByActivity[$aid] ?? [];
                    $attendedCount = (int)$act['present_count'] + (int)$act['late_count'];
                    $statusBadge = 'badge-cyan';
                    if ($act['status'] === 'completed') $statusBadge = 'badge-present';
                    elseif ($act['status'] === 'ongoing') $statusBadge = 'badge-late';
                    elseif ($act['status'] === 'cancelled') $statusBadge = 'badge-absent';

                    $summaryPayload = [
                        'id' => $aid,
                        'title' => $act['title'],
                        'type_label' => $activityTypes[$act['activity_type']] ?? 'Activity',
                        'activity_type' => $act['activity_type'],
                        'block_id' => $act['block_id'] ? (int)$act['block_id'] : 'all',
                        'block_name' => $act['block_name'] ?: 'All Handled Blocks',
                        'venue' => $act['venue'],
                        'activity_date' => $act['activity_date'],
                        'date_formatted' => date('F d, Y', strtotime($act['activity_date'])),
                        'time_start' => substr($act['time_start'], 0, 5),
                        'time_end' => substr($act['time_end'], 0, 5),
                        'time_formatted' => date('h:i A', strtotime($act['time_start'])) . ' - ' . date('h:i A', strtotime($act['time_end'])),
                        'grace_minutes' => (int)$act['grace_minutes'],
                        'service_hours' => (float)$act['service_hours'],
                        'status' => $act['status'],
                        'description' => $act['description'] ?? '',
                        'attended' => $attendedCount,
                        'present' => (int)$act['present_count'],
                        'late' => (int)$act['late_count'],
                        'absent' => (int)$act['absent_count'],
                        'total_credited_hours' => round((float)$act['total_credited_hours'], 1),
                        'docs' => $docs
                    ];
                ?>
                <div class="card-container filterable-card" style="padding:18px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                        <div style="flex:1;min-width:220px;">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                                <span class="badge <?= $statusBadge ?>"><?= strtoupper(htmlspecialchars($act['status'])) ?></span>
                                <span class="badge badge-purple"><?= htmlspecialchars($activityTypes[$act['activity_type']] ?? 'Outreach') ?></span>
                                <span class="badge badge-cwts"><?= htmlspecialchars($act['block_name'] ?: 'All Blocks') ?></span>
                                <span class="badge badge-active"><i class="fa-regular fa-clock"></i> <?= (float)$act['service_hours'] ?> hrs</span>
                            </div>
                            <h3 style="font-size:1.05rem;font-weight:800;color:var(--text-main);overflow-wrap:anywhere;"><?= htmlspecialchars($act['title']) ?></h3>
                            <?php if (!empty($act['description'])): ?>
                                <p style="font-size:.84rem;color:var(--text-muted);margin:6px 0;line-height:1.45;overflow-wrap:anywhere;">
                                    <?= nl2br(htmlspecialchars($act['description'])) ?>
                                </p>
                            <?php endif; ?>
                            <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:.8rem;color:var(--text-muted);margin-top:8px;">
                                <span><i class="fa-regular fa-calendar" style="color:var(--primary);margin-right:5px;"></i><?= date('M d, Y', strtotime($act['activity_date'])) ?> (<?= date('h:i A', strtotime($act['time_start'])) ?> – <?= date('h:i A', strtotime($act['time_end'])) ?>)</span>
                                <span><i class="fa-solid fa-location-dot" style="color:var(--accent-emerald);margin-right:5px;"></i><?= htmlspecialchars($act['venue']) ?></span>
                            </div>
                        </div>

                        <div class="block-card-actions" style="display:flex;align-items:center;gap:8px;">
                            <a href="<?= BASE_URL ?>/app/instructor/attendance.php?block_id=<?= (int)($act['block_id'] ?: ($myBlocks[0]['id'] ?? 1)) ?>&activity_type=<?= urlencode($act['activity_type']) ?>&activity_id=<?= $aid ?>&session_date=<?= urlencode($act['activity_date']) ?>" class="btn btn-primary btn-sm" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fa-solid fa-qrcode"></i> Scan QR ID
                            </a>

                            <!-- 3 Dots Action Menu -->
                            <div style="position:relative;" onclick="event.stopPropagation();">
                                <button type="button" class="btn-icon" onclick="toggleCommMenu(event, <?= $aid ?>)" title="More Options" aria-label="More Options">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div id="commMenu_<?= $aid ?>" class="comm-actions-dropdown" style="display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:180px;z-index:100;background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;padding:6px;box-shadow:0 8px 24px rgba(0,0,0,0.45);">
                                    <button type="button" class="actions-menu-item" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick="openUploadDocsModal(<?= $aid ?>, <?= htmlspecialchars(json_encode($act['title']), ENT_QUOTES) ?>)">
                                        <span class="actions-menu-icon icon-blue" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-file-arrow-up"></i></span>
                                        <span>Upload Docs</span>
                                    </button>
                                    <button type="button" class="actions-menu-item" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode([
                                        "type" => "community_activity",
                                        "activity_id" => $aid,
                                        "activity_title" => $act["title"],
                                        "activity_type" => $act["activity_type"],
                                        "activity_type_label" => $activityTypes[$act["activity_type"]] ?? "Activity",
                                        "activity_date" => date("F d, Y", strtotime($act["activity_date"])),
                                        "venue" => $act["venue"],
                                        "service_hours" => (float)$act["service_hours"],
                                        "student_name" => $act["block_name"] ? ($act["block_name"] . " NSTP Trainees") : "NSTP Block Trainees",
                                        "block_name" => $act["block_name"] ?: "All Handled Blocks",
                                        "instructor_name" => $user["full_name"]
                                    ]), ENT_QUOTES) ?>)'>
                                        <span class="actions-menu-icon icon-emerald" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-certificate"></i></span>
                                        <span>Certificate</span>
                                    </button>
                                    <button type="button" class="actions-menu-item" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick='openActivitySummaryModal(<?= htmlspecialchars(json_encode($summaryPayload), ENT_QUOTES) ?>)'>
                                        <span class="actions-menu-icon icon-purple" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-print"></i></span>
                                        <span>Summary</span>
                                    </button>
                                    <button type="button" class="actions-menu-item" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick='openEditCommActModal(<?= htmlspecialchars(json_encode($summaryPayload), ENT_QUOTES) ?>)'>
                                        <span class="actions-menu-icon icon-amber" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-pen"></i></span>
                                        <span>Edit</span>
                                    </button>
                                    <?php if ($act['status'] !== 'completed'): ?>
                                        <button type="button" class="actions-menu-item" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:var(--text-main);background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick="changeCommActStatus(<?= $aid ?>, 'completed')">
                                            <span class="actions-menu-icon icon-cyan" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-check-double"></i></span>
                                            <span>Complete</span>
                                        </button>
                                    <?php endif; ?>
                                    <div class="actions-menu-divider" style="margin:4px 0;"></div>
                                    <button type="button" class="actions-menu-item destructive" style="width:100%;text-align:left;padding:8px 12px;font-size:.82rem;display:flex;align-items:center;gap:10px;color:#EF4444;background:transparent;border:none;border-radius:8px;cursor:pointer;" onclick="deleteCommAct(<?= $aid ?>)">
                                        <span class="actions-menu-icon icon-rose" style="width:26px;height:26px;font-size:12px;"><i class="fa-solid fa-trash"></i></span>
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance & Document Counters Strip -->
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-top:14px;padding-top:12px;border-top:1px solid var(--border-light);">
                        <div style="padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.78rem;">
                            <span style="color:var(--text-muted);">Attended / Late:</span>
                            <div style="font-weight:800;font-size:.95rem;color:#10B981;"><?= $attendedCount ?> <span style="font-size:.75rem;color:#F59E0B;">(<?= (int)$act['late_count'] ?> Late)</span></div>
                        </div>
                        <div style="padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.78rem;">
                            <span style="color:var(--text-muted);">Absent:</span>
                            <div style="font-weight:800;font-size:.95rem;color:#EF4444;"><?= (int)$act['absent_count'] ?></div>
                        </div>
                        <div style="padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.78rem;">
                            <span style="color:var(--text-muted);">Total Service Hours:</span>
                            <div style="font-weight:800;font-size:.95rem;color:var(--accent-cyan);"><?= (float)$act['service_hours'] ?> hrs/student</div>
                        </div>
                        <div style="padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.78rem;">
                            <span style="color:var(--text-muted);">Archived Documents:</span>
                            <div style="font-weight:800;font-size:.95rem;color:var(--text-main);"><?= count($docs) ?> file(s)</div>
                        </div>
                    </div>

                    <!-- Archived Documents List & Image Previews -->
                    <?php if (!empty($docs)): ?>
                        <div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:8px;">
                            <?php foreach ($docs as $d): ?>
                                <?php
                                    $ext = strtolower(pathinfo($d['file_name'], PATHINFO_EXTENSION));
                                    $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                                ?>
                                <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.76rem;max-width:100%;">
                                    <?php if ($isImg): ?>
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($d['file_path']) ?>" alt="Preview" style="width:28px;height:28px;object-fit:cover;border-radius:6px;">
                                    <?php else: ?>
                                        <i class="fa-solid fa-file-pdf" style="color:var(--primary);"></i>
                                    <?php endif; ?>
                                    <span style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:180px;"><?= htmlspecialchars($d['title']) ?></span>
                                    <span class="badge badge-cyan" style="font-size:.62rem;"><?= htmlspecialchars($docTypeLabels[$d['doc_type']] ?? 'Doc') ?></span>
                                    <button type="button" class="btn-icon" style="width:26px;height:26px;color:var(--accent-cyan);" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode([
                                        "type" => "uploaded_file",
                                        "title" => $d["title"],
                                        "file_name" => $d["file_name"],
                                        "file_ext" => $ext,
                                        "file_url" => BASE_URL . "/" . ltrim($d["file_path"], "/"),
                                        "download_url" => BASE_URL . "/api/community.php?action=download_doc&id=" . (int)$d["id"]
                                    ]), ENT_QUOTES) ?>)' title="View Before Downloading">
                                        <i class="fa-solid fa-eye" style="font-size:11px;"></i>
                                    </button>
                                    <a href="<?= BASE_URL ?>/api/community.php?action=download_doc&id=<?= (int)$d['id'] ?>" class="btn-icon" style="width:26px;height:26px;" title="Download">
                                        <i class="fa-solid fa-download" style="font-size:11px;"></i>
                                    </a>
                                    <button type="button" class="btn-icon" style="width:26px;height:26px;color:#EF4444;" onclick="deleteActivityDoc(<?= (int)$d['id'] ?>)" title="Delete">
                                        <i class="fa-solid fa-trash" style="font-size:11px;"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Create Scheduled Community Activity Modal -->
<div class="modal-backdrop" id="createCommActModal">
    <div class="modal-card" style="max-width:600px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-calendar-plus" style="color:var(--primary);margin-right:8px;"></i>Schedule Community Activity</h3>
            <button type="button" class="modal-close-btn" data-close-modal="createCommActModal">&times;</button>
        </div>
        <form onsubmit="submitCreateCommAct(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="create_activity">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Activity Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Brgy. Crossing Rubber Coastal & Watershed Clean-Up" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Activity Type *</label>
                    <select name="activity_type" class="form-control" required>
                        <?php foreach ($activityTypes as $k => $v): ?>
                            <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                        <label class="form-label" style="margin:0;">Assign to Handled Block(s) * <span style="font-weight:400;color:var(--text-muted);font-size:.76rem;">(Select one or many blocks)</span></label>
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:.8rem;font-weight:700;color:var(--primary);cursor:pointer;">
                            <input type="checkbox" id="commSelectAllBlocks" onchange="toggleAllCommBlocks(this.checked)" style="accent-color:var(--primary);width:15px;height:15px;">
                            <span>Select All Handled Blocks</span>
                        </label>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(135px,1fr));gap:8px;padding:10px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);max-height:140px;overflow-y:auto;">
                        <?php foreach ($myBlocks as $idx => $b): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:8px;background:var(--bg-surface);border:1px solid var(--border-light);font-size:.82rem;font-weight:600;cursor:pointer;">
                                <input type="checkbox" name="block_ids[]" class="comm-block-cb" value="<?= (int)$b['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> style="accent-color:var(--primary);width:15px;height:15px;">
                                <span><?= htmlspecialchars($b['block_name']) ?> (<?= htmlspecialchars($b['component']) ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Venue / Barangay *</label>
                        <input type="text" name="venue" class="form-control" placeholder="e.g. Brgy. Poblacion Covered Court, Tupi" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Activity Date *</label>
                        <input type="date" name="activity_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Start Time *</label>
                        <input type="time" name="time_start" id="createTimeStart" class="form-control" value="08:00" onchange="autoCalcHours('createTimeStart','createTimeEnd','createServiceHours')" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time *</label>
                        <input type="time" name="time_end" id="createTimeEnd" class="form-control" value="12:00" onchange="autoCalcHours('createTimeStart','createTimeEnd','createServiceHours')" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Late Grace Period (Minutes)</label>
                        <input type="number" name="grace_minutes" class="form-control" value="15" min="0" max="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Credited Service Hours</label>
                        <input type="number" step="0.5" name="service_hours" id="createServiceHours" class="form-control" value="4.0" min="0.5" max="24">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Description &amp; Field Instructions</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Assembly instructions, required attire, safety reminders..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="createCommActModal">Cancel</button>
                <button type="submit" class="btn-primary">Save &amp; Schedule</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Community Activity Modal -->
<div class="modal-backdrop" id="editCommActModal">
    <div class="modal-card" style="max-width:600px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--primary);margin-right:8px;"></i>Edit Community Activity</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editCommActModal">&times;</button>
        </div>
        <form onsubmit="submitEditCommAct(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit_activity">
            <input type="hidden" name="id" id="editCommId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Activity Title *</label>
                    <input type="text" name="title" id="editCommTitle" class="form-control" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Activity Type *</label>
                        <select name="activity_type" id="editCommType" class="form-control" required>
                            <?php foreach ($activityTypes as $k => $v): ?>
                                <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Block</label>
                        <select name="block_id" id="editCommBlock" class="form-control">
                            <option value="all">All Handled Blocks</option>
                            <?php foreach ($myBlocks as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Venue *</label>
                        <input type="text" name="venue" id="editCommVenue" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Activity Date *</label>
                        <input type="date" name="activity_date" id="editCommDate" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Start Time *</label>
                        <input type="time" name="time_start" id="editCommStart" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time *</label>
                        <input type="time" name="time_end" id="editCommEnd" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Grace Minutes</label>
                        <input type="number" name="grace_minutes" id="editCommGrace" class="form-control" min="0" max="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Service Hours</label>
                        <input type="number" step="0.5" name="service_hours" id="editCommHours" class="form-control" min="0.5" max="24">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="editCommStatus" class="form-control">
                        <option value="scheduled">Scheduled</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="editCommDesc" rows="3" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="editCommActModal">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Upload Activity Documents / Photos Modal -->
<div class="modal-backdrop" id="uploadDocsModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-file-arrow-up" style="color:var(--primary);margin-right:8px;"></i>Upload Activity Documents &amp; Photos</h3>
            <button type="button" class="modal-close-btn" data-close-modal="uploadDocsModal">&times;</button>
        </div>
        <form onsubmit="submitUploadDocs(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="upload_documents">
            <input type="hidden" name="activity_id" id="uploadDocsActId">
            <div class="modal-body">
                <div style="font-size:.84rem;color:var(--text-muted);">
                    Archiving records for: <strong id="uploadDocsActTitle" style="color:var(--text-main);"></strong>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Document Type *</label>
                        <select name="doc_type" class="form-control" required>
                            <?php foreach ($docTypeLabels as $k => $v): ?>
                                <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Student Visibility</label>
                        <select name="visible_to_students" class="form-control">
                            <option value="1">Visible to Students</option>
                            <option value="0">Instructor &amp; Admin Only</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Document / Photo Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Post-Activity Accomplishment Report / Field Photos" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Select File(s) (Images, PDF, DOC, DOCX &le; 10 MB; multiple allowed) *</label>
                    <input type="file" name="doc_files[]" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" multiple required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="uploadDocsModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-upload"></i> Upload &amp; Archive</button>
            </div>
        </form>
    </div>
</div>

<!-- Printable Activity Summary Modal (with SEAIT Letterhead) -->
<div class="modal-backdrop" id="activitySummaryModal">
    <div class="modal-card" style="max-width:740px;">
        <div class="modal-header no-print">
            <h3 class="modal-title"><i class="fa-solid fa-file-contract" style="color:var(--primary);margin-right:8px;"></i>NSTP Activity Summary Report</h3>
            <button type="button" class="modal-close-btn" data-close-modal="activitySummaryModal">&times;</button>
        </div>
        <div class="modal-body" id="printableActivitySummaryBody"></div>
        <div class="modal-footer no-print">
            <button type="button" class="btn-secondary" data-close-modal="activitySummaryModal">Close</button>
            <button type="button" class="btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Summary</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
function autoCalcHours(startId, endId, outId) {
    const s = document.getElementById(startId)?.value;
    const e = document.getElementById(endId)?.value;
    if (!s || !e) return;
    const [sh, sm] = s.split(':').map(Number);
    const [eh, em] = e.split(':').map(Number);
    const diff = ((eh * 60 + em) - (sh * 60 + sm)) / 60;
    if (diff > 0) {
        document.getElementById(outId).value = Math.round(diff * 2) / 2;
    }
}

function openUploadDocsModal(actId, title) {
    document.getElementById('uploadDocsActId').value = actId;
    document.getElementById('uploadDocsActTitle').textContent = title;
    openModal('uploadDocsModal');
}

function openEditCommActModal(a) {
    document.getElementById('editCommId').value = a.id;
    document.getElementById('editCommTitle').value = a.title;
    document.getElementById('editCommType').value = a.activity_type;
    document.getElementById('editCommBlock').value = a.block_id;
    document.getElementById('editCommVenue').value = a.venue;
    document.getElementById('editCommDate').value = a.activity_date;
    document.getElementById('editCommStart').value = a.time_start;
    document.getElementById('editCommEnd').value = a.time_end;
    document.getElementById('editCommGrace').value = a.grace_minutes;
    document.getElementById('editCommHours').value = a.service_hours;
    document.getElementById('editCommStatus').value = a.status;
    document.getElementById('editCommDesc').value = a.description || '';
    openModal('editCommActModal');
}

function openActivitySummaryModal(a) {
    const docsHtml = (a.docs && a.docs.length)
        ? a.docs.map(d => `<li><strong>${escapeHtml(d.title)}</strong> (${escapeHtml(d.doc_type.replace('_', ' '))}) — <code>${escapeHtml(d.file_name)}</code></li>`).join('')
        : '<li style="color:var(--text-muted);">No documents archived yet.</li>';

    document.getElementById('printableActivitySummaryBody').innerHTML = `
        <div class="report-sheet-card" style="padding:8px;">
            <div style="display:flex;align-items:center;gap:14px;padding-bottom:14px;border-bottom:2px solid var(--border-color);">
                <img src="${window.SEAIT_BASE_URL}/assets/images/seait_logo.png" alt="SEAIT" style="width:54px;height:54px;object-fit:contain;">
                <div>
                    <div style="font-size:.72rem;font-weight:700;color:var(--primary);text-transform:uppercase;">Republic of the Philippines • RA 9163</div>
                    <div style="font-size:1.05rem;font-weight:900;color:var(--text-main);">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.</div>
                    <div style="font-size:.78rem;color:var(--text-muted);">National Highway, Crossing Rubber, Tupi, South Cotabato • NSTP Activity Summary Report</div>
                </div>
            </div>

            <div style="margin-top:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Activity Title</div>
                    <div style="font-weight:800;font-size:.92rem;">${escapeHtml(a.title)}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Activity Type & Block</div>
                    <div style="font-weight:800;font-size:.92rem;">${escapeHtml(a.type_label)} • ${escapeHtml(a.block_name)}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Schedule & Venue</div>
                    <div style="font-weight:800;font-size:.86rem;">${escapeHtml(a.date_formatted)} (${escapeHtml(a.time_formatted)})<br>${escapeHtml(a.venue)}</div>
                </div>
            </div>

            <div style="margin-top:12px;display:grid;grid-template-columns:repeat(4,1fr);gap:8px;text-align:center;">
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Attended</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#10B981;">${a.attended}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Late</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#F59E0B;">${a.late}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Absent</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#EF4444;">${a.absent}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Service Hours</div>
                    <div style="font-size:1.15rem;font-weight:900;color:var(--accent-cyan);">${a.service_hours}h</div>
                </div>
            </div>

            <div style="margin-top:14px;">
                <strong style="font-size:.86rem;">Archived Activity Documents (${a.docs ? a.docs.length : 0}):</strong>
                <ul style="margin:6px 0 0 18px;font-size:.82rem;line-height:1.6;">${docsHtml}</ul>
            </div>
        </div>
    `;
    openModal('activitySummaryModal');
}

function toggleAllCommBlocks(checked) {
    document.querySelectorAll('.comm-block-cb').forEach(cb => {
        cb.checked = checked;
    });
}

async function submitCreateCommAct(e) {
    e.preventDefault();
    const checkedBlocks = document.querySelectorAll('.comm-block-cb:checked');
    if (checkedBlocks.length === 0) {
        showToast('Please select at least one handled block.', 'error');
        return;
    }
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('createCommActModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error scheduling activity', 'error');
    }
}

async function deleteCommAct(id) {
    if (!confirm('Delete this community activity and its archived documents permanently?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_activity');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Failed to delete activity', 'error');
    }
}

async function submitEditCommAct(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('editCommActModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error updating activity', 'error');
    }
}

async function changeCommActStatus(id, status) {
    if (!confirm(`Mark this community activity as ${status.toUpperCase()}?`)) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'change_status');
    fd.append('id', id);
    fd.append('status', status);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Error changing status', 'error');
    }
}

async function submitUploadDocs(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('uploadDocsModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Document upload failed', 'error');
    }
}

async function deleteActivityDoc(id) {
    if (!confirm('Remove this archived document?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_document');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    } else {
        showToast(data.message || 'Delete failed', 'error');
    }
}
function toggleCommMenu(e, actId) {
    e.stopPropagation();
    const menu = document.getElementById('commMenu_' + actId);
    const isOpen = menu && menu.style.display === 'block';
    document.querySelectorAll('.comm-actions-dropdown').forEach(d => d.style.display = 'none');
    if (menu && !isOpen) {
        menu.style.display = 'block';
    }
}
document.addEventListener('click', () => {
    document.querySelectorAll('.comm-actions-dropdown').forEach(d => d.style.display = 'none');
});
</script>
