<?php
/**
 * SEAIT NSTP – Admin Campus-Wide QR Attendance Monitor & CSV Export (§4.4)
 * View-only live monitoring of all blocks and scheduled community activities
 * with 5-second auto-refresh counters, filters (block, type, activity, date range, status),
 * print layout, and UTF-8 BOM CSV export.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();
$activities = $pdo->query("SELECT id, title, activity_type, activity_date FROM community_activities WHERE is_archived = 0 ORDER BY activity_date DESC")->fetchAll();

$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$filterType = trim($_GET['activity_type'] ?? '');
$filterActId = isset($_GET['activity_id']) && $_GET['activity_id'] !== '' ? (int)$_GET['activity_id'] : 0;
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$sql = "
    SELECT a.*,
           s.student_id_number, s.full_name AS student_name,
           b.block_name,
           ca.title AS activity_title, ca.activity_type,
           m.full_name AS recorded_by_name
    FROM attendance a
    JOIN users s ON a.student_id = s.id
    JOIN blocks b ON a.block_id = b.id
    LEFT JOIN community_activities ca ON a.activity_id = ca.id
    LEFT JOIN users m ON a.marked_by = m.id
    WHERE 1=1
";
$params = [];
if ($filterBlock > 0) {
    $sql .= " AND a.block_id = ?";
    $params[] = $filterBlock;
}
if ($filterActId > 0) {
    $sql .= " AND a.activity_id = ?";
    $params[] = $filterActId;
} elseif ($filterType === 'class_session') {
    $sql .= " AND a.activity_id IS NULL";
} elseif ($filterType !== '') {
    $sql .= " AND ca.activity_type = ?";
    $params[] = $filterType;
}
if ($dateFrom !== '') {
    $sql .= " AND a.session_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $sql .= " AND a.session_date <= ?";
    $params[] = $dateTo;
}
if ($filterStatus !== '') {
    $sql .= " AND a.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY a.session_date DESC, COALESCE(a.time_out, a.time_in, a.created_at) DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$activityTypeOptions = [
    'class_session' => 'Class Session',
    'outreach_program' => 'Outreach Program',
    'literacy_activity' => 'Literacy Activity',
    'drill' => 'Drill',
    'seminar' => 'Seminar',
    'community_engagement' => 'Community Engagement',
    'other' => 'Other'
];

$exportQuery = http_build_query([
    'action' => 'export_csv',
    'block_id' => $filterBlock,
    'activity_type' => $filterType,
    'activity_id' => $filterActId,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'status' => $filterStatus
]);

$pageTitle = 'QR Attendance Monitor';
$activeTab = 'monitoring';
$activeSubTab = 'attendance';
$toolbarSearchPlaceholder = 'Search student name, ID, or activity...';
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Blocks</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($filterBlock === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $blocks)) . '
        </select>
        <select name="activity_type" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Activity Types</option>
            ' . implode('', array_map(fn($k, $v) => '<option value="' . htmlspecialchars($k) . '" ' . ($filterType === $k ? 'selected' : '') . '>' . htmlspecialchars($v) . '</option>', array_keys($activityTypeOptions), array_values($activityTypeOptions))) . '
        </select>
        <select name="activity_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Scheduled Activities</option>
            ' . implode('', array_map(fn($ca) => '<option value="' . (int)$ca['id'] . '" ' . ($filterActId === (int)$ca['id'] ? 'selected' : '') . '>' . htmlspecialchars($ca['title']) . '</option>', $activities)) . '
        </select>
        <select name="status" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="Present" ' . ($filterStatus === 'Present' ? 'selected' : '') . '>Present</option>
            <option value="Late" ' . ($filterStatus === 'Late' ? 'selected' : '') . '>Late</option>
            <option value="Excused" ' . ($filterStatus === 'Excused' ? 'selected' : '') . '>Excused</option>
            <option value="Absent" ' . ($filterStatus === 'Absent' ? 'selected' : '') . '>Absent</option>
        </select>
        <input type="date" name="date_from" value="' . htmlspecialchars($dateFrom) . '" class="toolbar-filter-select" style="padding-right:10px;" onchange="this.form.submit()">
        <input type="date" name="date_to" value="' . htmlspecialchars($dateTo) . '" class="toolbar-filter-select" style="padding-right:10px;" onchange="this.form.submit()">
    </form>
';
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/api/attendance.php?' . htmlspecialchars($exportQuery) . '" class="btn btn-secondary">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Log
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Live 5-Second Auto-Polling Counters -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));">
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Expected Students</span>
                <span class="stat-number" id="admCntExpected" style="font-size:1.5rem;">0</span>
            </div>
            <div class="stat-icon-wrap tile-cyan" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-users"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Present</span>
                <span class="stat-number" id="admCntPresent" style="font-size:1.5rem;color:#10B981;">0</span>
            </div>
            <div class="stat-icon-wrap tile-emerald" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-check"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Late</span>
                <span class="stat-number" id="admCntLate" style="font-size:1.5rem;color:#F59E0B;">0</span>
            </div>
            <div class="stat-icon-wrap tile-amber" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-clock"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Absent</span>
                <span class="stat-number" id="admCntAbsent" style="font-size:1.5rem;color:#EF4444;">0</span>
            </div>
            <div class="stat-icon-wrap tile-rose" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-user-xmark"></i></div>
        </div>
        <div class="stat-card" style="padding:14px 16px;">
            <div class="stat-content">
                <span class="stat-title">Checked Out</span>
                <span class="stat-number" id="admCntOut" style="font-size:1.5rem;color:var(--accent-purple);">0</span>
            </div>
            <div class="stat-icon-wrap tile-purple" style="width:40px;height:40px;min-width:40px;font-size:16px;"><i class="fa-solid fa-right-from-bracket"></i></div>
        </div>
    </div>

    <div class="card-container report-sheet-card">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>Campus-Wide QR Attendance Log (View-Only)</h2>
                <span class="card-subtitle-text">Live monitoring of student ID QR check-in/check-out records (<span id="admPollStatus">Auto-polling every 5s</span>)</span>
            </div>
            <span class="badge badge-cyan"><?= count($records) ?> Record(s)</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Student ID &amp; Name</th>
                        <th>Block</th>
                        <th>Activity / Session</th>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Status</th>
                        <th>Method</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="9" style="text-align:center;padding:28px;color:var(--text-muted);">No attendance records found matching your filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($records as $r): ?>
                            <?php
                                $bClass = 'badge-present';
                                if ($r['status'] === 'Late') $bClass = 'badge-late';
                                elseif ($r['status'] === 'Excused') $bClass = 'badge-excused';
                                elseif ($r['status'] === 'Absent') $bClass = 'badge-absent';
                            ?>
                            <tr>
                                <td data-label="Student">
                                    <div style="font-weight:700;color:var(--text-main);"><?= htmlspecialchars($r['student_name']) ?></div>
                                    <div style="font-size:.75rem;color:var(--accent-cyan);"><?= htmlspecialchars($r['student_id_number']) ?></div>
                                </td>
                                <td data-label="Block"><span class="badge badge-purple"><?= htmlspecialchars($r['block_name']) ?></span></td>
                                <td data-label="Activity">
                                    <div style="font-weight:600;"><?= htmlspecialchars($r['activity_title'] ?: 'Regular Class Session') ?></div>
                                    <div style="font-size:.73rem;color:var(--text-muted);"><?= htmlspecialchars($r['activity_type'] ? ComplianceHelper::activityTypeLabel($r['activity_type']) : 'Class Session') ?></div>
                                </td>
                                <td data-label="Date"><?= date('M d, Y', strtotime($r['session_date'])) ?></td>
                                <td data-label="Time In"><?= !empty($r['time_in']) ? date('h:i:s A', strtotime($r['time_in'])) : '—' ?></td>
                                <td data-label="Time Out"><?= !empty($r['time_out']) ? date('h:i:s A', strtotime($r['time_out'])) : '—' ?></td>
                                <td data-label="Status"><span class="badge <?= $bClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                                <td data-label="Method"><span class="badge badge-cwts"><?= strtoupper(htmlspecialchars($r['scan_method'] ?? 'manual')) ?></span></td>
                                <td data-label="Recorded By" style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($r['recorded_by_name'] ?: 'Instructor') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
async function pollAdminAttendance() {
    try {
        const url = `${window.SEAIT_BASE_URL}/api/attendance.php?action=live_monitor&block_id=<?= $filterBlock ?>&activity_type=<?= urlencode($filterType) ?>&activity_id=<?= $filterActId ?>&session_date=<?= urlencode($dateFrom === $dateTo ? $dateFrom : '') ?>`;
        const res = await fetch(url);
        const data = await res.json();
        if (!data.success) return;
        document.getElementById('admCntExpected').textContent = data.counters.expected;
        document.getElementById('admCntPresent').textContent = data.counters.present;
        document.getElementById('admCntLate').textContent = data.counters.late;
        document.getElementById('admCntAbsent').textContent = data.counters.absent;
        document.getElementById('admCntOut').textContent = data.counters.checked_out;
        document.getElementById('admPollStatus').textContent = 'Live • Updated ' + data.polled_at;
    } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    pollAdminAttendance();
    setInterval(pollAdminAttendance, 5000);
});
</script>
