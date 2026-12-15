<?php
/**
 * SEAIT NSTP – Instructor Student Monitoring & Compliance Tracking (§4.5)
 * Block overview with counts per status (Complete / In Progress / Incomplete),
 * progress bar per student, At-Risk list with 1-click "Send Reminder",
 * requirement management, and full individual student compliance profile modal.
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
$filterStatus = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

ComplianceHelper::syncAutoRequirements($pdo, $selectedBlockId);
$settings = ComplianceHelper::getSettings($pdo);

// Fetch students in selected block
$allStudents = [];
if ($selectedBlockId > 0) {
    $sStmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.student_id_number, u.block_id, u.component, b.block_name
        FROM users u
        LEFT JOIN blocks b ON u.block_id = b.id
        WHERE u.role = 'student' AND u.block_id = ? AND u.status = 'active'
        ORDER BY u.full_name ASC
    ");
    $sStmt->execute([$selectedBlockId]);
    $allStudents = $sStmt->fetchAll();
}

$statusCounts = ['Complete' => 0, 'In Progress' => 0, 'Incomplete' => 0];
$atRiskStudents = [];
$filteredStudents = [];

foreach ($allStudents as $stu) {
    $sum = ComplianceHelper::getStudentSummary($pdo, (int)$stu['id'], $selectedBlockId, $settings);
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

// Fetch requirements for this block
$reqStmt = $pdo->prepare("SELECT * FROM requirements WHERE block_id IS NULL OR block_id = ? ORDER BY due_date ASC, id ASC");
$reqStmt->execute([$selectedBlockId]);
$blockRequirements = $reqStmt->fetchAll();

$pageTitle = 'Student Monitoring & Compliance';
$activeTab = 'monitoring';
$activeSubTab = 'monitoring';
$toolbarShowSearch = false;
$toolbarClass = 'toolbar-inline-row';
$toolbarLeftHtml = '
    <form method="GET" action="" class="monitoring-toolbar-form" style="display:flex;gap:8px;align-items:center;width:100%;">
        <select name="block_id" class="toolbar-filter-select" onchange="this.form.submit()">
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($selectedBlockId === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . '</option>', $myBlocks)) . '
        </select>
        <select name="status" class="toolbar-filter-select" onchange="this.form.submit()">
            <option value="">All Compliance Statuses</option>
            <option value="Complete" ' . ($filterStatus === 'Complete' ? 'selected' : '') . '>Complete</option>
            <option value="In Progress" ' . ($filterStatus === 'In Progress' ? 'selected' : '') . '>In Progress</option>
            <option value="Incomplete" ' . ($filterStatus === 'Incomplete' ? 'selected' : '') . '>Incomplete</option>
        </select>
    </form>
';
$toolbarRightHtml = '';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <!-- Block Compliance Summary Cards -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Complete</span>
                <span class="stat-number" style="color:#10B981;"><?= $statusCounts['Complete'] ?></span>
                <span style="font-size:.74rem;color:var(--text-muted);">&ge;<?= (float)$settings['required_service_hours'] ?>h &amp; All Reqs Met</span>
            </div>
            <div class="stat-icon-wrap tile-emerald"><i class="fa-solid fa-circle-check"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">In Progress</span>
                <span class="stat-number" style="color:#F59E0B;"><?= $statusCounts['In Progress'] ?></span>
                <span style="font-size:.74rem;color:var(--text-muted);">Active Participation</span>
            </div>
            <div class="stat-icon-wrap tile-amber"><i class="fa-solid fa-spinner"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">Incomplete</span>
                <span class="stat-number" style="color:#EF4444;"><?= $statusCounts['Incomplete'] ?></span>
                <span style="font-size:.74rem;color:var(--text-muted);">Needs Compliance</span>
            </div>
            <div class="stat-icon-wrap tile-rose"><i class="fa-solid fa-circle-exclamation"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-title">At-Risk Students</span>
                <span class="stat-number" style="color:#EF4444;"><?= count($atRiskStudents) ?></span>
                <span style="font-size:.74rem;color:var(--text-muted);">&ge;<?= (int)$settings['absence_alert_threshold'] ?> Absences or Overdue</span>
            </div>
            <div class="stat-icon-wrap tile-rose"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>
    </div>

    <!-- At-Risk Students Alert List -->
    <?php if (!empty($atRiskStudents)): ?>
        <div class="card-container" style="border:1px solid rgba(239,68,68,.45);">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text" style="color:#FCA5A5;"><i class="fa-solid fa-triangle-exclamation" style="color:#EF4444;margin-right:8px;"></i>At-Risk Students Alert (<?= count($atRiskStudents) ?>)</h2>
                    <span class="card-subtitle-text">Students with absences &ge; <?= (int)$settings['absence_alert_threshold'] ?> or overdue requirements</span>
                </div>
            </div>
            <div style="padding:14px 16px;" class="mobile-list-grid">
                <?php foreach (array_slice($atRiskStudents, 0, 10) as $riskStu): ?>
                    <?php $rs = $riskStu['summary']; ?>
                    <div class="mobile-list-card" style="cursor:default;border-left:4px solid #EF4444;flex-wrap:wrap;">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong><?= htmlspecialchars($riskStu['full_name']) ?></strong>
                                <span style="font-size:.78rem;color:var(--accent-cyan);"><?= htmlspecialchars($riskStu['student_id_number']) ?></span>
                                <span class="badge badge-absent"><i class="fa-solid fa-bell"></i> <?= htmlspecialchars(implode(' • ', $rs['risk_reasons'])) ?></span>
                            </div>
                            <div style="font-size:.76rem;color:var(--text-muted);margin-top:4px;">
                                Hours: <?= $rs['service_hours'] ?>/<?= $rs['required_hours'] ?>h &bull; Requirements: <?= $rs['req_completed'] ?>/<?= $rs['req_total'] ?> &bull; Absences: <?= $rs['absences'] ?>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" class="btn btn-danger btn-sm" onclick="sendRiskReminder(<?= (int)$riskStu['id'] ?>)">
                                <i class="fa-solid fa-paper-plane"></i> Send Reminder
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openStudentComplianceModal(<?= (int)$riskStu['id'] ?>)">
                                <i class="fa-solid fa-eye"></i> Profile
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Block Student Compliance & Progress List -->
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-chart-line" style="color:var(--primary);margin-right:8px;"></i>Student Progress &amp; Compliance Directory</h2>
                <span class="card-subtitle-text">Tap any student to inspect attendance, community participation, service hours, and verify requirements</span>
            </div>
            <span class="badge badge-cyan">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalFiltered ?> Students)</span>
        </div>

        <div style="padding:16px;" class="mobile-list-grid">
            <?php if (empty($pagedStudents)): ?>
                <div class="empty-state">
                    <p style="color:var(--text-muted);">No students match the selected compliance filter.</p>
                </div>
            <?php else: ?>
                <?php foreach ($pagedStudents as $stu): ?>
                    <?php $sum = $stu['summary']; ?>
                    <div class="mobile-list-card filterable-card" onclick="openStudentComplianceModal(<?= (int)$stu['id'] ?>)" style="flex-direction:column;align-items:stretch;gap:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                            <div class="table-user-cell">
                                <div class="table-user-avatar"><?= htmlspecialchars(strtoupper(substr($stu['full_name'], 0, 1))) ?></div>
                                <div>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <strong style="font-size:.95rem;color:var(--text-main);"><?= htmlspecialchars($stu['full_name']) ?></strong>
                                        <?php if ($sum['is_at_risk']): ?>
                                            <span class="badge badge-absent" style="font-size:.62rem;">AT RISK</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:.78rem;color:var(--accent-cyan);font-weight:700;margin-top:2px;">
                                        ID: <?= htmlspecialchars($stu['student_id_number']) ?>
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <?= ComplianceHelper::badgeHtml($sum['compliance_status']) ?>
                            </div>
                        </div>

                        <!-- 3 Squares: Attendance, Service Hours, Requirements -->
                        <?php $attPresentSessions = (int)($sum['present_count'] + $sum['late_count'] + $sum['excused_count']); ?>
                        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:4px;text-align:center;">
                            <!-- Square 1: Attendance -->
                            <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;justify-content:center;">
                                <div style="font-size:1.05rem;font-weight:800;color:var(--accent-emerald);line-height:1.2;">
                                    <?= $attPresentSessions ?> <span style="font-size:.72rem;font-weight:500;">/ <?= (int)$sum['total_sessions'] ?></span>
                                </div>
                                <div style="font-size:.72rem;font-weight:700;color:var(--text-main);margin-top:2px;">Attendance</div>
                                <div style="font-size:.66rem;color:var(--text-muted);"><?= (int)$sum['absences'] === 0 ? 'No Absences' : (int)$sum['absences'] . ' Absent' ?></div>
                            </div>

                            <!-- Square 2: Service Hours -->
                            <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;justify-content:center;">
                                <div style="font-size:1.05rem;font-weight:800;color:var(--accent-cyan);line-height:1.2;">
                                    <?= (float)$sum['service_hours'] ?> <span style="font-size:.72rem;font-weight:500;">/ <?= (float)$sum['required_hours'] ?>h</span>
                                </div>
                                <div style="font-size:.72rem;font-weight:700;color:var(--text-main);margin-top:2px;">Service Hours</div>
                                <div style="font-size:.66rem;color:var(--text-muted);"><?= (float)$sum['service_hours'] >= (float)$sum['required_hours'] ? 'Goal Completed' : number_format(max(0, (float)$sum['required_hours'] - (float)$sum['service_hours']), 1) . 'h Remaining' ?></div>
                            </div>

                            <!-- Square 3: Requirements -->
                            <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;justify-content:center;">
                                <div style="font-size:1.05rem;font-weight:800;color:var(--accent-purple);line-height:1.2;">
                                    <?= (int)$sum['req_completed'] ?> <span style="font-size:.72rem;font-weight:500;">/ <?= (int)$sum['req_total'] ?></span>
                                </div>
                                <div style="font-size:.72rem;font-weight:700;color:var(--text-main);margin-top:2px;">Requirements</div>
                                <div style="font-size:.66rem;color:var(--text-muted);"><?= (int)$sum['req_completed'] >= (int)$sum['req_total'] && (int)$sum['req_total'] > 0 ? 'All Completed' : ((int)$sum['req_overdue'] > 0 ? (int)$sum['req_overdue'] . ' Overdue' : ((int)$sum['req_completed'] > 0 ? (int)$sum['req_completed'] . ' Submitted' : 'Pending')) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div style="padding:12px 18px;border-top:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <span style="font-size:.8rem;color:var(--text-muted);">Showing page <?= $page ?> of <?= $totalPages ?></span>
                <div style="display:flex;gap:6px;">
                    <?php if ($page > 1): ?>
                        <a href="?block_id=<?= $selectedBlockId ?>&status=<?= urlencode($filterStatus) ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">&laquo; Prev</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?block_id=<?= $selectedBlockId ?>&status=<?= urlencode($filterStatus) ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Individual Student Compliance Profile Modal -->
<div class="modal-backdrop" id="studentComplianceModal">
    <div class="modal-card" style="max-width:780px;">
        <div class="modal-header">
            <h3 class="modal-title" id="stuCompModalTitle"><i class="fa-solid fa-user-check" style="color:var(--primary);margin-right:8px;"></i>Student Compliance Profile</h3>
            <button type="button" class="modal-close-btn" data-close-modal="studentComplianceModal">&times;</button>
        </div>
        <div class="modal-body" id="stuCompModalBody">
            <div style="text-align:center;padding:24px;color:var(--text-muted);">Loading student compliance profile...</div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="studentComplianceModal">Close</button>
        </div>
    </div>
</div>

<!-- Manage Block Requirements Modal -->
<div class="modal-backdrop" id="manageReqsModal">
    <div class="modal-card" style="max-width:620px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>Manage Block Requirements</h3>
            <button type="button" class="modal-close-btn" data-close-modal="manageReqsModal">&times;</button>
        </div>
        <div class="modal-body">
            <form onsubmit="submitAddRequirement(event)" style="padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);display:flex;flex-direction:column;gap:10px;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
                <input type="hidden" name="action" value="create_requirement">
                <input type="hidden" name="block_id" value="<?= $selectedBlockId ?>">
                <div style="font-weight:700;font-size:.86rem;">Add New Requirement for Current Block</div>
                <div class="form-grid-2">
                    <input type="text" name="title" class="form-control" placeholder="Requirement Title *" required>
                    <select name="requirement_type" class="form-control">
                        <option value="document">Document / Clearance</option>
                        <option value="activity">Graded Assignment</option>
                        <option value="quiz">Timed Quiz</option>
                        <option value="community_activity">Community Activity</option>
                        <option value="other">Other Requirement</option>
                    </select>
                </div>
                <div class="form-grid-2">
                    <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Requirement</button>
                </div>
            </form>

            <div style="display:flex;flex-direction:column;gap:8px;margin-top:10px;">
                <?php foreach ($blockRequirements as $r): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);font-size:.82rem;">
                        <div>
                            <strong><?= htmlspecialchars($r['title']) ?></strong>
                            <span class="badge badge-purple" style="margin-left:6px;"><?= strtoupper(htmlspecialchars($r['requirement_type'])) ?></span>
                            <?php if (!empty($r['due_date'])): ?>
                                <div style="font-size:.73rem;color:var(--text-muted);">Due: <?= date('M d, Y', strtotime($r['due_date'])) ?></div>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteRequirement(<?= (int)$r['id'] ?>)">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="manageReqsModal">Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let activeProfileStudentId = 0;

async function openStudentComplianceModal(studentId) {
    activeProfileStudentId = studentId;
    const body = document.getElementById('stuCompModalBody');
    body.innerHTML = '<div style="text-align:center;padding:24px;color:var(--text-muted);">Loading student compliance profile...</div>';
    openModal('studentComplianceModal');

    try {
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php?action=student_profile&student_id=${studentId}`);
        const data = await res.json();
        if (!data.success) {
            body.innerHTML = `<p style="color:#EF4444;">${escapeHtml(data.message)}</p>`;
            return;
        }
        renderStudentProfileModal(data);
    } catch (e) {
        body.innerHTML = '<p style="color:#EF4444;">Error loading profile.</p>';
    }
}

function renderStudentProfileModal(data) {
    const s = data.student;
    const sum = data.summary;
    document.getElementById('stuCompModalTitle').innerHTML = `<i class="fa-solid fa-user-graduate" style="color:var(--primary);margin-right:8px;"></i>${escapeHtml(s.full_name)} (${escapeHtml(s.student_id_number)})`;

    const reqRows = (data.requirements || []).map(r => {
        const isDone = r.stu_status === 'completed';
        return `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;background:var(--bg-surface);border:1px solid var(--border-color);font-size:.82rem;">
                <div>
                    <strong>${escapeHtml(r.title)}</strong>
                    <span class="badge badge-cwts" style="margin-left:6px;font-size:.62rem;">${escapeHtml(r.requirement_type)}</span>
                </div>
                <button type="button" class="btn ${isDone ? 'btn-primary' : 'btn-secondary'} btn-sm" onclick="toggleStudentReq(${r.id}, ${s.id}, '${isDone ? 'pending' : 'completed'}')">
                    <i class="fa-solid ${isDone ? 'fa-square-check' : 'fa-square'}"></i> ${isDone ? 'Completed' : 'Mark Complete'}
                </button>
            </div>
        `;
    }).join('');

    const hoursRows = (data.service_hours_log || []).map(h => `
        <div style="display:flex;justify-content:space-between;font-size:.8rem;padding:6px 10px;border-bottom:1px solid var(--border-light);">
            <span><strong>+${h.hours} hrs</strong> (${escapeHtml(h.source)}) — ${escapeHtml(h.reason || h.activity_title || 'NSTP Service')}</span>
            <span style="color:var(--text-subtle);">${escapeHtml(h.created_at.substring(0, 10))}</span>
        </div>
    `).join('') || '<div style="font-size:.8rem;color:var(--text-muted);">No service hours logged yet.</div>';

    const attRows = (data.attendance_history || []).slice(0, 8).map(a => `
        <div style="display:flex;justify-content:space-between;font-size:.78rem;padding:6px 10px;border-bottom:1px solid var(--border-light);">
            <span><strong>${escapeHtml(a.session_date)}</strong> — ${escapeHtml(a.activity_title)} (In: ${escapeHtml(a.time_in)} / Out: ${escapeHtml(a.time_out)})</span>
            <span class="badge ${a.status === 'Present' ? 'badge-present' : (a.status === 'Late' ? 'badge-late' : 'badge-absent')}">${escapeHtml(a.status)}</span>
        </div>
    `).join('') || '<div style="font-size:.8rem;color:var(--text-muted);">No attendance history yet.</div>';

    document.getElementById('stuCompModalBody').innerHTML = `
        <div style="display:flex;justify-content:flex-end;margin-bottom:4px;">
            <button type="button" class="btn btn-primary btn-sm" onclick='openCertificatePreviewModal(${JSON.stringify({
                type: "hour_completion",
                student_id: s.id,
                student_name: s.full_name,
                student_id_number: s.student_id_number || s.username,
                block_name: s.block_name || "NSTP Block",
                component: s.component || "CWTS",
                service_hours: Number(sum.service_hours || 0),
                required_hours: Number(sum.required_hours || 54),
                attendance_pct: sum.attendance_pct,
                compliance_status: sum.compliance_status,
                instructor_name: <?= json_encode($user["full_name"]) ?>
            })})'>
                <i class="fa-solid fa-award"></i> View Hour Completion Certificate
            </button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
            <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Compliance Status</div>
                <div style="font-weight:800;font-size:.95rem;margin-top:4px;">${escapeHtml(sum.compliance_status)}</div>
            </div>
            <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Service Hours</div>
                <div style="font-weight:800;font-size:.95rem;color:#10B981;">${sum.service_hours} / ${sum.required_hours} hrs</div>
            </div>
            <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Requirements</div>
                <div style="font-weight:800;font-size:.95rem;color:var(--accent-cyan);">${sum.req_completed} / ${sum.req_total}</div>
            </div>
            <div style="padding:10px 12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:.72rem;color:var(--text-muted);">Attendance</div>
                <div style="font-weight:800;font-size:.95rem;">${sum.attendance_pct}% (${sum.absences} Absent)</div>
            </div>
        </div>

        <div style="margin-top:14px;">
            <strong style="font-size:.86rem;">Requirements Checklist (Click to Verify / Unverify)</strong>
            <div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">${reqRows}</div>
        </div>

        <div style="margin-top:14px;padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
            <strong style="font-size:.86rem;">Service Hours Log &amp; Manual Adjustment</strong>
            <div style="margin:8px 0;max-height:130px;overflow-y:auto;">${hoursRows}</div>
            <form onsubmit="submitAddServiceHours(event, ${s.id})" class="inline-input-btn-row" style="margin-top:8px;">
                <input type="number" step="0.5" id="adjHoursInput" class="form-control" placeholder="Hours (e.g. 4)" style="max-width:120px;" required>
                <input type="text" id="adjReasonInput" class="form-control" placeholder="Reason for manual adjustment *" required>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add Hours</button>
            </form>
        </div>

        <div style="margin-top:14px;">
            <strong style="font-size:.86rem;">Recent Attendance History (Time-In / Time-Out)</strong>
            <div style="margin-top:6px;max-height:160px;overflow-y:auto;">${attRows}</div>
        </div>
    `;
}

async function toggleStudentReq(reqId, studentId, status) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'verify_requirement');
    fd.append('requirement_id', reqId);
    fd.append('student_id', studentId);
    fd.append('status', status);
    await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    openStudentComplianceModal(studentId);
}

async function submitAddServiceHours(e, studentId) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'add_service_hours');
    fd.append('student_id', studentId);
    fd.append('hours', document.getElementById('adjHoursInput').value);
    fd.append('reason', document.getElementById('adjReasonInput').value);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        openStudentComplianceModal(studentId);
    } else {
        showToast(data.message || 'Error adding hours', 'error');
    }
}

async function sendRiskReminder(studentId) {
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'send_risk_reminder');
    fd.append('student_id', studentId);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
    } else {
        showToast(data.message || 'Error sending reminder', 'error');
    }
}

async function submitAddRequirement(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 350);
    }
}

async function deleteRequirement(id) {
    if (!confirm('Delete this requirement?')) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'delete_requirement');
    fd.append('id', id);
    await fetch(`${window.SEAIT_BASE_URL}/api/monitoring.php`, { method: 'POST', body: fd });
    location.reload();
}
</script>
