<?php
/**
 * SEAIT NSTP – Admin Centralized Community Activity Repository (§4.2)
 * Searchable repository of every NSTP community activity and its archived documents.
 * Filter by type, block, date range, and status; view/print SEAIT letterhead summary;
 * archive or delete records.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();

$filterType = trim($_GET['activity_type'] ?? '');
$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$filterStatus = trim($_GET['status'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$showArchived = isset($_GET['archived']) && $_GET['archived'] === '1' ? 1 : 0;

$sql = "
    SELECT ca.*, b.block_name, b.component, u.full_name AS instructor_name,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Present') AS present_count,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Late') AS late_count,
           (SELECT COUNT(*) FROM attendance a WHERE a.activity_id = ca.id AND a.status = 'Absent') AS absent_count
    FROM community_activities ca
    LEFT JOIN blocks b ON ca.block_id = b.id
    LEFT JOIN users u ON ca.created_by = u.id
    WHERE ca.is_archived = ?
";
$params = [$showArchived];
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
if ($dateFrom !== '') {
    $sql .= " AND ca.activity_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $sql .= " AND ca.activity_date <= ?";
    $params[] = $dateTo;
}
$sql .= " ORDER BY ca.activity_date DESC, ca.time_start DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$activities = $stmt->fetchAll();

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

$pageTitle = 'Community Activity Repository';
$activeTab = 'community';
$activeSubTab = 'community';
$toolbarSearchPlaceholder = 'Search by title, venue, or instructor...';
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <select name="activity_type" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Types</option>
            ' . implode('', array_map(fn($k, $v) => '<option value="' . htmlspecialchars($k) . '" ' . ($filterType === $k ? 'selected' : '') . '>' . htmlspecialchars($v) . '</option>', array_keys($activityTypes), array_values($activityTypes))) . '
        </select>
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Blocks</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($filterBlock === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $blocks)) . '
        </select>
        <select name="status" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="scheduled" ' . ($filterStatus === 'scheduled' ? 'selected' : '') . '>Scheduled</option>
            <option value="ongoing" ' . ($filterStatus === 'ongoing' ? 'selected' : '') . '>Ongoing</option>
            <option value="completed" ' . ($filterStatus === 'completed' ? 'selected' : '') . '>Completed</option>
            <option value="cancelled" ' . ($filterStatus === 'cancelled' ? 'selected' : '') . '>Cancelled</option>
        </select>
        <input type="date" name="date_from" value="' . htmlspecialchars($dateFrom) . '" class="toolbar-filter-select" style="padding-right:10px;" title="From Date" onchange="this.form.submit()">
        <input type="date" name="date_to" value="' . htmlspecialchars($dateTo) . '" class="toolbar-filter-select" style="padding-right:10px;" title="To Date" onchange="this.form.submit()">
        <select name="archived" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0" ' . ($showArchived === 0 ? 'selected' : '') . '>Active Records</option>
            <option value="1" ' . ($showArchived === 1 ? 'selected' : '') . '>Archived</option>
        </select>
    </form>
';
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/api/community.php?action=export_csv" class="btn btn-secondary">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Repository
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-people-roof" style="color:var(--primary);margin-right:8px;"></i>NSTP Community Activities &amp; Document Archive</h2>
                <span class="card-subtitle-text">Centralized repository of outreach programs, literacy camps, drills, seminars, and post-activity documentation</span>
            </div>
            <span class="badge badge-cyan"><?= count($activities) ?> Activity Record(s)</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Activity Title &amp; Venue</th>
                        <th>Type &amp; Block</th>
                        <th>Schedule &amp; Hours</th>
                        <th>Instructor</th>
                        <th>Attendance</th>
                        <th>Documents</th>
                        <th>Status</th>
                        <th class="no-print" style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--text-muted);">No community activities found matching your filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($activities as $act): ?>
                            <?php
                                $aid = (int)$act['id'];
                                $docs = $docsByActivity[$aid] ?? [];
                                $attended = (int)$act['present_count'] + (int)$act['late_count'];
                                $statusBadge = 'badge-cyan';
                                if ($act['status'] === 'completed') $statusBadge = 'badge-present';
                                elseif ($act['status'] === 'ongoing') $statusBadge = 'badge-late';
                                elseif ($act['status'] === 'cancelled') $statusBadge = 'badge-absent';

                                $summaryPayload = [
                                    'id' => $aid,
                                    'title' => $act['title'],
                                    'type_label' => $activityTypes[$act['activity_type']] ?? 'Activity',
                                    'block_name' => $act['block_name'] ?: 'All Blocks',
                                    'venue' => $act['venue'],
                                    'date_formatted' => date('F d, Y', strtotime($act['activity_date'])),
                                    'time_formatted' => date('h:i A', strtotime($act['time_start'])) . ' - ' . date('h:i A', strtotime($act['time_end'])),
                                    'service_hours' => (float)$act['service_hours'],
                                    'instructor_name' => $act['instructor_name'] ?: 'NSTP Office',
                                    'attended' => $attended,
                                    'late' => (int)$act['late_count'],
                                    'absent' => (int)$act['absent_count'],
                                    'docs' => $docs
                                ];
                            ?>
                            <tr>
                                <td data-label="Activity">
                                    <div style="font-weight:700;color:var(--text-main);"><?= htmlspecialchars($act['title']) ?></div>
                                    <div style="font-size:.76rem;color:var(--accent-emerald);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($act['venue']) ?></div>
                                </td>
                                <td data-label="Type & Block">
                                    <span class="badge badge-purple"><?= htmlspecialchars($activityTypes[$act['activity_type']] ?? 'Activity') ?></span>
                                    <div style="margin-top:4px;"><span class="badge badge-cwts"><?= htmlspecialchars($act['block_name'] ?: 'All Blocks') ?></span></div>
                                </td>
                                <td data-label="Schedule">
                                    <div style="font-weight:600;"><?= date('M d, Y', strtotime($act['activity_date'])) ?></div>
                                    <div style="font-size:.75rem;color:var(--text-muted);"><?= date('h:i A', strtotime($act['time_start'])) ?> – <?= date('h:i A', strtotime($act['time_end'])) ?> (<?= (float)$act['service_hours'] ?>h)</div>
                                </td>
                                <td data-label="Instructor">
                                    <div style="font-weight:600;"><?= htmlspecialchars($act['instructor_name'] ?: 'NSTP Office') ?></div>
                                </td>
                                <td data-label="Attendance">
                                    <span class="badge badge-present"><?= $attended ?> Attended</span>
                                    <span class="badge badge-absent"><?= (int)$act['absent_count'] ?> Absent</span>
                                </td>
                                <td data-label="Documents">
                                    <?php if (empty($docs)): ?>
                                        <span style="font-size:.76rem;color:var(--text-subtle);">None</span>
                                    <?php else: ?>
                                        <div style="display:flex;flex-direction:column;gap:4px;">
                                            <?php foreach ($docs as $d): ?>
                                                <?php $admDocExt = strtolower(pathinfo($d['file_name'], PATHINFO_EXTENSION)); ?>
                                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                                    <button type="button" class="btn-icon" style="width:22px;height:22px;color:var(--accent-cyan);" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode([
                                                        "type" => "uploaded_file",
                                                        "title" => $d["title"],
                                                        "file_name" => $d["file_name"],
                                                        "file_ext" => $admDocExt,
                                                        "file_url" => BASE_URL . "/" . ltrim($d["file_path"], "/"),
                                                        "download_url" => BASE_URL . "/api/community.php?action=download_doc&id=" . (int)$d["id"]
                                                    ]), ENT_QUOTES) ?>)' title="View Before Downloading">
                                                        <i class="fa-solid fa-eye" style="font-size:10px;"></i>
                                                    </button>
                                                    <a href="<?= BASE_URL ?>/api/community.php?action=download_doc&id=<?= (int)$d['id'] ?>" style="font-size:.76rem;color:var(--accent-cyan);text-decoration:none;">
                                                        <i class="fa-solid fa-download"></i> <?= htmlspecialchars(mb_strimwidth($d['title'], 0, 24, '...')) ?>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status">
                                    <span class="badge <?= $statusBadge ?>"><?= strtoupper(htmlspecialchars($act['status'])) ?></span>
                                </td>
                                <td data-label="Actions" class="no-print" style="text-align:right;">
                                    <div style="display:inline-flex;gap:6px;">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode([
                                            "type" => "community_activity",
                                            "activity_id" => $aid,
                                            "activity_title" => $act["title"],
                                            "activity_type" => $act["activity_type"],
                                            "activity_type_label" => $activityTypes[$act["activity_type"]] ?? "Activity",
                                            "activity_date" => date("F d, Y", strtotime($act["activity_date"])),
                                            "venue" => $act["venue"],
                                            "service_hours" => (float)$act["service_hours"],
                                            "student_name" => $act["block_name"] ? ($act["block_name"] . " NSTP Trainees") : "NSTP Block Trainees",
                                            "block_name" => $act["block_name"] ?: "All Blocks",
                                            "instructor_name" => $act["instructor_name"] ?: "NSTP Office"
                                        ]), ENT_QUOTES) ?>)' title="View & Download Activity Certificate">
                                            <i class="fa-solid fa-certificate"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" onclick='openAdminActSummary(<?= htmlspecialchars(json_encode($summaryPayload), ENT_QUOTES) ?>)' title="View & Print Summary">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleArchiveAct(<?= $aid ?>)" title="<?= $showArchived ? 'Restore' : 'Archive' ?>">
                                            <i class="fa-solid fa-box-archive"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteCommAct(<?= $aid ?>)" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Printable Activity Summary Modal -->
<div class="modal-backdrop" id="adminActSummaryModal">
    <div class="modal-card" style="max-width:740px;">
        <div class="modal-header no-print">
            <h3 class="modal-title"><i class="fa-solid fa-file-contract" style="color:var(--primary);margin-right:8px;"></i>Official Activity Summary</h3>
            <button type="button" class="modal-close-btn" data-close-modal="adminActSummaryModal">&times;</button>
        </div>
        <div class="modal-body" id="adminActSummaryBody"></div>
        <div class="modal-footer no-print">
            <button type="button" class="btn-secondary" data-close-modal="adminActSummaryModal">Close</button>
            <button type="button" class="btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Summary</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function openAdminActSummary(a) {
    const docsHtml = (a.docs && a.docs.length)
        ? a.docs.map(d => `<li><a href="${window.SEAIT_BASE_URL}/api/community.php?action=download_doc&id=${d.id}" style="color:var(--accent-cyan);">${escapeHtml(d.title)}</a> (${escapeHtml(d.doc_type.replace('_', ' '))})</li>`).join('')
        : '<li style="color:var(--text-muted);">No documents archived.</li>';

    document.getElementById('adminActSummaryBody').innerHTML = `
        <div class="report-sheet-card" style="padding:8px;">
            <div style="display:flex;align-items:center;gap:14px;padding-bottom:14px;border-bottom:2px solid var(--border-color);">
                <img src="${window.SEAIT_BASE_URL}/assets/images/seait_logo.png" alt="SEAIT" style="width:54px;height:54px;object-fit:contain;">
                <div>
                    <div style="font-size:.72rem;font-weight:700;color:var(--primary);text-transform:uppercase;">Republic of the Philippines • RA 9163</div>
                    <div style="font-size:1.05rem;font-weight:900;color:var(--text-main);">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.</div>
                    <div style="font-size:.78rem;color:var(--text-muted);">National Highway, Crossing Rubber, Tupi, South Cotabato • NSTP Office</div>
                </div>
            </div>
            <div style="margin-top:14px;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Activity Title & Type</div>
                    <div style="font-weight:800;font-size:.92rem;">${escapeHtml(a.title)} (${escapeHtml(a.type_label)})</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Block & Instructor</div>
                    <div style="font-weight:800;font-size:.92rem;">${escapeHtml(a.block_name)} • ${escapeHtml(a.instructor_name)}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Date & Time</div>
                    <div style="font-weight:800;font-size:.88rem;">${escapeHtml(a.date_formatted)} (${escapeHtml(a.time_formatted)})</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Venue & Service Hours</div>
                    <div style="font-weight:800;font-size:.88rem;">${escapeHtml(a.venue)} • ${a.service_hours} hrs</div>
                </div>
            </div>
            <div style="margin-top:12px;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;">
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Attended</div>
                    <div style="font-size:1.1rem;font-weight:900;color:#10B981;">${a.attended}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Late</div>
                    <div style="font-size:1.1rem;font-weight:900;color:#F59E0B;">${a.late}</div>
                </div>
                <div style="padding:10px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);">
                    <div style="font-size:.7rem;color:var(--text-muted);">Absent</div>
                    <div style="font-size:1.1rem;font-weight:900;color:#EF4444;">${a.absent}</div>
                </div>
            </div>
            <div style="margin-top:14px;">
                <strong style="font-size:.86rem;">Archived Activity Documents:</strong>
                <ul style="margin:6px 0 0 18px;font-size:.82rem;line-height:1.6;">${docsHtml}</ul>
            </div>
        </div>
    `;
    openModal('adminActSummaryModal');
}

async function toggleArchiveAct(id) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'toggle_archive');
    fd.append('id', id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/community.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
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
    }
}
</script>
