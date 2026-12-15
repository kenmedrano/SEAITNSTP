<?php
/**
 * SEAIT NSTP – Admin Campus-Wide Student Monitoring & Compliance Tracking (§4.5)
 * Campus-wide summary by block and component, filterable student compliance list,
 * At-Risk students alert with 1-click reminder, CSV export, printable report,
 * and editable system settings (required_service_hours, absence_alert_threshold).
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/compliance_helper.php';

$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

ComplianceHelper::syncAutoRequirements($pdo);
$settings = ComplianceHelper::getSettings($pdo);

$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();

$filterBlock = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$filterComponent = trim($_GET['component'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$sql = "
    SELECT u.id, u.student_id_number, u.full_name, u.block_id, u.component,
           b.block_name, c.code AS course_code
    FROM users u
    LEFT JOIN blocks b ON u.block_id = b.id
    LEFT JOIN courses c ON u.course_id = c.id
    WHERE u.role = 'student' AND u.status = 'active'
";
$params = [];
if ($filterBlock > 0) {
    $sql .= " AND u.block_id = ?";
    $params[] = $filterBlock;
}
if ($filterComponent !== '') {
    $sql .= " AND u.component = ?";
    $params[] = $filterComponent;
}
$sql .= " ORDER BY b.block_name ASC, u.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allStudents = $stmt->fetchAll();

$statusCounts = ['Complete' => 0, 'In Progress' => 0, 'Incomplete' => 0];
$atRiskStudents = [];
$filteredStudents = [];

foreach ($allStudents as $stu) {
    $sum = ComplianceHelper::getStudentSummary($pdo, (int)$stu['id'], (int)$stu['block_id'], $settings);
    $stu['summary'] = $sum;
    $statusCounts[$sum['compliance_status']] = ($statusCounts[$sum['compliance_status']] ?? 0) + 1;
    if ($sum['is_at_risk']) {
        $atRiskStudents[] = $stu;
    }
    if ($filterStatus === '' || $sum['compliance_status'] === $filterStatus) {
        $filteredStudents[] = $stu;
    }
}

$totalFiltered = count($filteredStudents);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$pagedStudents = array_slice($filteredStudents, ($page - 1) * $perPage, $perPage);

$exportQuery = http_build_query([
    'action' => 'export_csv',
    'block_id' => $filterBlock,
    'component' => $filterComponent,
    'status' => $filterStatus
]);

$pageTitle = 'Monitoring & Compliance';
$activeTab = 'monitoring';
$activeSubTab = 'monitoring';
$toolbarSearchPlaceholder = 'Search student name, ID, or block...';
$toolbarLeftHtml = '
    <form method="GET" action="" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="0">All Blocks</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($filterBlock === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $blocks)) . '
        </select>
        <select name="component" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Components</option>
            <option value="CWTS" ' . ($filterComponent === 'CWTS' ? 'selected' : '') . '>CWTS</option>
            <option value="LTS" ' . ($filterComponent === 'LTS' ? 'selected' : '') . '>LTS</option>
            <option value="ROTC" ' . ($filterComponent === 'ROTC' ? 'selected' : '') . '>ROTC</option>
        </select>
        <select name="status" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Compliance Statuses</option>
            <option value="Complete" ' . ($filterStatus === 'Complete' ? 'selected' : '') . '>Complete</option>
            <option value="In Progress" ' . ($filterStatus === 'In Progress' ? 'selected' : '') . '>In Progress</option>
            <option value="Incomplete" ' . ($filterStatus === 'Incomplete' ? 'selected' : '') . '>Incomplete</option>
        </select>
    </form>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick="openModal(\'complianceSettingsModal\')">
        <i class="fa-solid fa-sliders"></i> Settings (' . (float)$settings['required_service_hours'] . 'h)
    </button>
    <a href="' . BASE_URL . '/api/monitoring.php?' . htmlspecialchars($exportQuery) . '" class="btn btn-secondary">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Report
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Campus-Wide Compliance Stat Cards -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Complete</span>
                <span class="stat-number" style="color:#10B981;"><?= number_format($statusCounts['Complete']) ?></span>
                <span style="font-size:.75rem;color:var(--text-muted);">&ge;<?= (float)$settings['required_service_hours'] ?> hrs &amp; All Reqs Met</span>
            </div>
            <div class="stat-icon-wrap tile-emerald"><i class="fa-solid fa-circle-check"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">In Progress</span>
                <span class="stat-number" style="color:#F59E0B;"><?= number_format($statusCounts['In Progress']) ?></span>
                <span style="font-size:.75rem;color:var(--text-muted);">Active Trainees</span>
            </div>
            <div class="stat-icon-wrap tile-amber"><i class="fa-solid fa-spinner"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Incomplete</span>
                <span class="stat-number" style="color:#EF4444;"><?= number_format($statusCounts['Incomplete']) ?></span>
                <span style="font-size:.75rem;color:var(--text-muted);">No Progress / At Threshold</span>
            </div>
            <div class="stat-icon-wrap tile-rose"><i class="fa-solid fa-circle-exclamation"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">At-Risk Trainees</span>
                <span class="stat-number" style="color:#EF4444;"><?= number_format(count($atRiskStudents)) ?></span>
                <span style="font-size:.75rem;color:var(--text-muted);">&ge;<?= (int)$settings['absence_alert_threshold'] ?> Absences or Overdue</span>
            </div>
            <div class="stat-icon-wrap tile-rose"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>
    </div>

    <!-- At-Risk Students Highlight Card -->
    <?php if (!empty($atRiskStudents)): ?>
        <div class="card-container no-print" style="border:1px solid rgba(239,68,68,.45);">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text" style="color:#FCA5A5;"><i class="fa-solid fa-triangle-exclamation" style="color:#EF4444;margin-right:8px;"></i>Campus-Wide At-Risk Trainees (<?= count($atRiskStudents) ?>)</h2>
                    <span class="card-subtitle-text">Students who reached the absence threshold (&ge;<?= (int)$settings['absence_alert_threshold'] ?>) or have overdue requirements</span>
                </div>
            </div>
            <div style="padding:14px 18px;display:flex;flex-direction:column;gap:8px;">
                <?php foreach (array_slice($atRiskStudents, 0, 8) as $rk): ?>
                    <?php $rs = $rk['summary']; ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:10px 14px;border-radius:12px;background:var(--bg-surface);border-left:4px solid #EF4444;">
                        <div>
                            <strong><?= htmlspecialchars($rk['full_name']) ?></strong>
                            <span style="color:var(--accent-cyan);font-size:.8rem;margin-left:6px;"><?= htmlspecialchars($rk['student_id_number']) ?></span>
                            <span class="badge badge-purple" style="margin-left:6px;"><?= htmlspecialchars($rk['block_name'] ?: 'N/A') ?></span>
                            <span class="badge badge-absent" style="margin-left:6px;"><?= htmlspecialchars(implode(' • ', $rs['risk_reasons'])) ?></span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="adminSendRiskReminder(<?= (int)$rk['id'] ?>)">
                            <i class="fa-solid fa-paper-plane"></i> Send Reminder
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Student Compliance Table -->
    <div class="card-container report-sheet-card">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>Student Compliance &amp; Service Hours Directory</h2>
                <span class="card-subtitle-text">Showing <?= count($pagedStudents) ?> of <?= number_format($totalFiltered) ?> student(s) (Page <?= $page ?> of <?= $totalPages ?>)</span>
            </div>
            <span class="badge badge-cyan">Required: <?= (float)$settings['required_service_hours'] ?> hrs</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Student ID &amp; Name</th>
                        <th>Block &amp; Component</th>
                        <th>Service Hours</th>
                        <th>Requirements</th>
                        <th>Attendance / Absences</th>
                        <th>Compliance Status</th>
                        <th class="no-print" style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pagedStudents)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--text-muted);">No students found matching your filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pagedStudents as $stu): ?>
                            <?php $sum = $stu['summary']; ?>
                            <tr>
                                <td data-label="Student">
                                    <div style="font-weight:700;color:var(--text-main);"><?= htmlspecialchars($stu['full_name']) ?></div>
                                    <div style="font-size:.75rem;color:var(--accent-cyan);"><?= htmlspecialchars($stu['student_id_number']) ?></div>
                                </td>
                                <td data-label="Block">
                                    <span class="badge badge-purple"><?= htmlspecialchars($stu['block_name'] ?: 'N/A') ?></span>
                                    <span class="badge badge-cwts"><?= htmlspecialchars($stu['component'] ?: 'CWTS') ?></span>
                                </td>
                                <td data-label="Service Hours">
                                    <div style="font-weight:700;"><?= $sum['service_hours'] ?> / <?= $sum['required_hours'] ?> hrs (<?= $sum['hours_pct'] ?>%)</div>
                                    <div style="height:6px;width:120px;border-radius:999px;background:var(--bg-surface);overflow:hidden;margin-top:4px;">
                                        <div style="height:100%;width:<?= $sum['hours_pct'] ?>%;background:#10B981;"></div>
                                    </div>
                                </td>
                                <td data-label="Requirements">
                                    <strong><?= $sum['req_completed'] ?> / <?= $sum['req_total'] ?></strong> completed
                                </td>
                                <td data-label="Attendance">
                                    <div><?= $sum['attendance_pct'] ?>% Attendance</div>
                                    <div style="font-size:.74rem;color:<?= $sum['absences'] >= (int)$settings['absence_alert_threshold'] ? '#EF4444' : 'var(--text-muted)' ?>;">
                                        <?= $sum['absences'] ?> Absence(s)
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <?= ComplianceHelper::badgeHtml($sum['compliance_status']) ?>
                                </td>
                                <td data-label="Actions" class="no-print" style="text-align:right;">
                                    <div style="display:inline-flex;align-items:center;gap:6px;">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick='openCertificatePreviewModal(<?= htmlspecialchars(json_encode([
                                            "type" => "hour_completion",
                                            "student_id" => (int)$stu["id"],
                                            "student_name" => $stu["full_name"],
                                            "student_id_number" => $stu["student_id_number"],
                                            "block_name" => $stu["block_name"] ?: "NSTP Block",
                                            "component" => $stu["component"] ?: "CWTS",
                                            "service_hours" => (float)$sum["service_hours"],
                                            "required_hours" => (float)$sum["required_hours"],
                                            "attendance_pct" => $sum["attendance_pct"],
                                            "compliance_status" => $sum["compliance_status"],
                                            "instructor_name" => "Assigned NSTP Instructor",
                                            "coordinator_name" => $user["full_name"]
                                        ]), ENT_QUOTES) ?>)' title="View & Download Hour Completion Certificate">
                                            <i class="fa-solid fa-award"></i> Certificate
                                        </button>
                                        <?php if ($sum['is_at_risk']): ?>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="adminSendRiskReminder(<?= (int)$stu['id'] ?>)">
                                                <i class="fa-solid fa-bell"></i> Remind
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="no-print" style="padding:14px 20px;border-top:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <span style="font-size:.82rem;color:var(--text-muted);">Page <?= $page ?> of <?= $totalPages ?> (<?= number_format($totalFiltered) ?> students)</span>
                <div style="display:flex;gap:6px;">
                    <?php if ($page > 1): ?>
                        <a href="?block_id=<?= $filterBlock ?>&component=<?= urlencode($filterComponent) ?>&status=<?= urlencode($filterStatus) ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">&laquo; Prev</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?block_id=<?= $filterBlock ?>&component=<?= urlencode($filterComponent) ?>&status=<?= urlencode($filterStatus) ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Edit Compliance Settings Modal (Admin) -->
<div class="modal-backdrop" id="complianceSettingsModal">
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-sliders" style="color:var(--primary);margin-right:8px;"></i>NSTP Compliance Thresholds</h3>
            <button type="button" class="modal-close-btn" data-close-modal="complianceSettingsModal">&times;</button>
        </div>
        <form onsubmit="submitComplianceSettings(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="update_settings">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Required Service Hours (Default: 54 hrs) *</label>
                    <input type="number" step="0.5" name="required_service_hours" class="form-control" value="<?= (float)$settings['required_service_hours'] ?>" min="1" max="200" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Absence Alert Threshold (At-Risk Trigger) *</label>
                    <input type="number" name="absence_alert_threshold" class="form-control" value="<?= (int)$settings['absence_alert_threshold'] ?>" min="1" max="20" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="complianceSettingsModal">Cancel</button>
                <button type="submit" class="btn-primary">Save Thresholds</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
async function submitComplianceSettings(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('complianceSettingsModal');
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Error saving settings', 'error');
    }
}

async function adminSendRiskReminder(studentId) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'send_risk_reminder');
    fd.append('student_id', studentId);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
    } else {
        showToast(data.message || 'Could not send reminder', 'error');
    }
}
</script>
