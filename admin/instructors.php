<?php
/**
 * SEAIT NSTP - Admin Management: Instructors (§3.4)
 * Table of instructors with 3-dot row menu and Quick Action Menu:
 * - Add Instructor (Full name, Username, Password, Multi-select Add block(s))
 * - Edit Instructor (Edit name, username, reset password, reassign blocks & adjust schedules)
 * - Delete Instructor (Confirm & unassign blocks)
 * - Reports (Blocks handled, number of students, attendance rate; print & export CSV/PDF)
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$instructors = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(DISTINCT b.id) FROM blocks b WHERE b.instructor_id = u.id) AS blocks_count,
           (SELECT COUNT(s.id) FROM users s JOIN blocks b ON s.block_id = b.id WHERE b.instructor_id = u.id AND s.role = 'student') AS students_count,
           (SELECT ROUND(AVG(CASE WHEN a.status IN ('Present','Late','Excused') THEN 100 ELSE 0 END), 1)
            FROM attendance a JOIN blocks b ON a.block_id = b.id WHERE b.instructor_id = u.id) AS attendance_rate
    FROM users u
    WHERE u.role = 'instructor'
    ORDER BY u.full_name ASC
")->fetchAll();

$allBlocks = $pdo->query("
    SELECT b.*, c.code AS course_code, c.name AS course_name, u.full_name AS instructor_name,
           (SELECT COUNT(*) FROM users s WHERE s.block_id = b.id AND s.role = 'student') AS student_count
    FROM blocks b
    LEFT JOIN courses c ON b.course_id = c.id
    LEFT JOIN users u ON b.instructor_id = u.id
    ORDER BY b.block_name ASC
")->fetchAll();

// Map blocks by instructor
$blocksByInstructor = [];
foreach ($allBlocks as $blk) {
    $iid = (int)($blk['instructor_id'] ?? 0);
    if ($iid > 0) {
        $blocksByInstructor[$iid][] = $blk;
    }
}

$pageTitle = 'Instructor Management';
$activeTab = 'management';
$activeSubTab = 'instructors';
$toolbarSearchPlaceholder = 'Search instructor name, username, or block...';
$toolbarLeftHtml = '
    <select id="statusFilter" class="toolbar-filter-select">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
    </select>
';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick="openInstructorReportsModal()">
        <i class="fa-solid fa-chart-column"></i> Reports
    </button>
    <a href="' . BASE_URL . '/admin/instructor_add.php" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Add Instructor
    </a>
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
                <h2 class="card-title-text"><i class="fa-solid fa-chalkboard-user" style="color:var(--primary);margin-right:8px;"></i>NSTP Instructors Directory</h2>
                <span class="card-subtitle-text">Manage faculty accounts, multi-block assignments, and block schedules</span>
            </div>
            <span class="badge badge-cyan"><?= count($instructors) ?> Instructor(s)</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table" id="instructorsTable">
                <thead>
                    <tr>
                        <th>Instructor Name</th>
                        <th>Username</th>
                        <th>Blocks Handled</th>
                        <th>Students</th>
                        <th>Attendance Rate</th>
                        <th>Status</th>
                        <th class="no-export" style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($instructors)): ?>
                        <tr class="empty-row">
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
                                    <h3>No Instructors Found</h3>
                                    <p style="color:var(--text-muted);font-size:.84rem;">Use the Add Instructor button or Quick Action menu to register faculty.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($instructors as $inst): ?>
                            <?php
                                $iid = (int)$inst['id'];
                                $assignedBlocks = $blocksByInstructor[$iid] ?? [];
                                $assignedIds = array_map(fn($b) => (int)$b['id'], $assignedBlocks);
                                $attRate = $inst['attendance_rate'] !== null ? $inst['attendance_rate'] . '%' : 'N/A';
                                $instPayload = [
                                    'id' => $iid,
                                    'full_name' => $inst['full_name'],
                                    'username' => $inst['username'],
                                    'email' => $inst['email'] ?? '',
                                    'phone' => $inst['phone'] ?? '',
                                    'status' => $inst['status'],
                                    'block_ids' => $assignedIds
                                ];
                            ?>
                            <tr data-status="<?= htmlspecialchars($inst['status']) ?>">
                                <td>
                                    <div class="table-user-cell">
                                        <div class="table-user-avatar"><?= htmlspecialchars(strtoupper(substr($inst['full_name'], 0, 1))) ?></div>
                                        <div>
                                            <div style="font-weight:700;color:var(--text-main);"><?= htmlspecialchars($inst['full_name']) ?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($inst['email'] ?: 'NSTP Faculty') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span style="color:var(--primary);font-weight:600;">@<?= htmlspecialchars($inst['username']) ?></span></td>
                                <td>
                                    <?php if (empty($assignedBlocks)): ?>
                                        <span class="badge badge-inactive">0 Blocks Handled</span>
                                    <?php else: ?>
                                        <button type="button" class="badge badge-cwts" style="cursor:pointer;border:1px solid rgba(225,29,72,.35);padding:6px 12px;font-size:.8rem;display:inline-flex;align-items:center;gap:6px;" onclick="openInstructorBlocksModal(<?= $iid ?>)" title="Click to view all courses and blocks handled">
                                            <i class="fa-solid fa-cubes"></i>
                                            <span><?= count($assignedBlocks) ?> Block<?= count($assignedBlocks) === 1 ? '' : 's' ?> Handled</span>
                                            <i class="fa-solid fa-up-right-from-square" style="font-size:.68rem;opacity:.8;"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= (int)$inst['students_count'] ?></strong> student(s)</td>
                                <td>
                                    <span class="badge <?= $inst['attendance_rate'] !== null && $inst['attendance_rate'] >= 80 ? 'badge-active' : 'badge-pending' ?>">
                                        <?= htmlspecialchars((string)$attRate) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $inst['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= htmlspecialchars(ucfirst($inst['status'])) ?>
                                    </span>
                                </td>
                                <td class="no-export" style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:6px;">
                                        <button type="button" class="btn-icon" style="color:#F59E0B;" onclick='openEditInstructorModal(<?= htmlspecialchars(json_encode($instPayload), ENT_QUOTES) ?>)' title="Edit Instructor">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button type="button" class="btn-icon" style="color:#EF4444;" onclick='confirmDeleteInstructor(<?= $iid ?>, <?= htmlspecialchars(json_encode($inst["full_name"]), ENT_QUOTES) ?>)' title="Delete Instructor">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                        <button type="button" class="btn-row-action" title="More Actions">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="row-action-popup">
                                            <button type="button" class="row-popup-item" onclick='openEditInstructorModal(<?= htmlspecialchars(json_encode($instPayload), ENT_QUOTES) ?>)'>
                                                <i class="fa-solid fa-pen-to-square" style="color:#F59E0B;"></i>
                                                <span>Edit &amp; Adjust Schedule</span>
                                            </button>
                                            <button type="button" class="row-popup-item" onclick="openInstructorReportsModal()">
                                                <i class="fa-solid fa-file-contract" style="color:#10B981;"></i>
                                                <span>View Instructor Report</span>
                                            </button>
                                            <div class="actions-menu-divider"></div>
                                            <button type="button" class="row-popup-item destructive" onclick='confirmDeleteInstructor(<?= $iid ?>, <?= htmlspecialchars(json_encode($inst["full_name"]), ENT_QUOTES) ?>)'>
                                                <i class="fa-solid fa-trash-can"></i>
                                                <span>Delete Instructor</span>
                                            </button>
                                        </div>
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

<!-- 1. Edit Instructor & Reassign Blocks / Adjust Schedules Modal -->
<div class="modal-backdrop" id="editInstructorModal">
    <div class="modal-card modal-lg" style="max-width:960px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--accent-amber);margin-right:8px;"></i>Edit Instructor, Reassign Blocks &amp; Adjust Schedule</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editInstructorModal">&times;</button>
        </div>
        <form onsubmit="submitEditInstructor(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editInstId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Instructor (if opened from Quick Action menu)</label>
                    <select id="editInstQuickSelector" class="form-control" onchange="onQuickSelectEditInstructor(this.value)">
                        <?php foreach ($instructors as $inst): ?>
                            <option value="<?= (int)$inst['id'] ?>"><?= htmlspecialchars($inst['full_name']) ?> (@<?= htmlspecialchars($inst['username']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" id="editInstFullName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" id="editInstUsername" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editInstStatus" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reset Password <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
                        <input type="password" name="password" id="editInstPassword" class="form-control" placeholder="Leave blank to keep">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Reassign Blocks &amp; Adjust Block Schedules</label>
                    <div class="edit-blocks-two-sides">
                        <!-- Left Side: Not Handled Blocks -->
                        <div class="edit-blocks-pane edit-blocks-pane-left">
                            <div class="edit-blocks-pane-header">
                                <div class="edit-blocks-pane-title">
                                    <i class="fa-solid fa-layer-group" style="color:var(--text-muted);"></i>
                                    <span>Not Handled Blocks</span>
                                </div>
                                <span class="badge badge-inactive" id="unhandledBlocksCount">0</span>
                            </div>
                            <div class="edit-blocks-pane-list" id="unhandledBlocksList">
                                <?php foreach ($allBlocks as $idx => $blk): ?>
                                    <?php
                                        $bid = (int)$blk['id'];
                                        $ownerId = (int)($blk['instructor_id'] ?? 0);
                                        $ownerName = trim((string)($blk['instructor_name'] ?? ''));
                                        $comp = $blk['component'] ?? 'CWTS';
                                        $compBadge = $comp === 'ROTC' ? 'badge-rotc' : ($comp === 'LTS' ? 'badge-lts' : 'badge-cwts');
                                    ?>
                                    <div class="edit-block-card"
                                         data-order="<?= (int)$idx ?>"
                                         data-block-id="<?= $bid ?>"
                                         data-default-schedule="<?= htmlspecialchars($blk['schedule']) ?>"
                                         data-owner-id="<?= $ownerId ?>"
                                         data-owner-name="<?= htmlspecialchars($ownerName) ?>">
                                        <div class="edit-block-card-top">
                                            <label class="edit-block-check-label">
                                                <input type="checkbox" class="edit-inst-block-cb" name="block_ids[]" value="<?= $bid ?>" onchange="onToggleEditBlockCard(this)">
                                                <span class="edit-block-name"><?= htmlspecialchars($blk['block_name']) ?></span>
                                                <span class="badge <?= $compBadge ?>" style="font-size:.66rem;padding:2px 7px;"><?= htmlspecialchars($comp) ?></span>
                                            </label>
                                            <button type="button" class="edit-block-move-btn" onclick="moveEditBlockCard(this)" title="Assign / Unassign Block">
                                                <i class="fa-solid fa-arrow-right"></i> <span>Assign</span>
                                            </button>
                                        </div>
                                        <div class="edit-block-meta-line">
                                            <span class="edit-block-owner-note"></span>
                                            <span class="edit-block-sched-preview"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($blk['schedule']) ?></span>
                                        </div>
                                        <div class="edit-block-schedule-wrap" style="display:none;">
                                            <input type="text"
                                                   name="block_schedules[<?= $bid ?>]"
                                                   class="form-control edit-block-sched-input"
                                                   value="<?= htmlspecialchars($blk['schedule']) ?>"
                                                   placeholder="Schedule (e.g. Sat 08:00 AM - 12:00 PM)"
                                                   disabled>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="edit-blocks-empty" id="unhandledBlocksEmpty" style="display:none;">
                                All blocks are currently assigned to this instructor.
                            </div>
                        </div>

                        <!-- Right Side: Handled Blocks -->
                        <div class="edit-blocks-pane edit-blocks-pane-right">
                            <div class="edit-blocks-pane-header">
                                <div class="edit-blocks-pane-title">
                                    <i class="fa-solid fa-cubes" style="color:var(--primary);"></i>
                                    <span>Handled Blocks</span>
                                </div>
                                <span class="badge badge-cwts" id="handledBlocksCount">0</span>
                            </div>
                            <div class="edit-blocks-pane-list" id="handledBlocksList"></div>
                            <div class="edit-blocks-empty" id="handledBlocksEmpty">
                                No blocks handled yet. Select a block on the left to assign it here.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="editInstructorModal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveEditInstructorBtn">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. Delete Instructor Modal (Quick Action Menu & Row Action) -->
<div class="modal-backdrop" id="deleteInstructorModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-user-xmark" style="color:var(--primary);margin-right:8px;"></i>Delete Instructor</h3>
            <button type="button" class="modal-close-btn" data-close-modal="deleteInstructorModal">&times;</button>
        </div>
        <form onsubmit="submitDeleteInstructor(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="delete">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Choose Instructor to Delete</label>
                    <select name="id" id="deleteInstSelect" class="form-control" required <?= empty($instructors) ? 'disabled' : '' ?>>
                        <?php if (empty($instructors)): ?>
                            <option value="">No instructors available</option>
                        <?php else: ?>
                            <?php foreach ($instructors as $inst): ?>
                                <option value="<?= (int)$inst['id'] ?>"><?= htmlspecialchars($inst['full_name']) ?> (@<?= htmlspecialchars($inst['username']) ?>)</option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div style="padding:12px 16px;border-radius:12px;background:rgba(239,68,68,.14);border:1px solid rgba(239,68,68,.35);color:#FCA5A5;font-size:.84rem;">
                    <i class="fa-solid fa-triangle-exclamation" style="margin-right:6px;"></i>
                    <strong>Warning:</strong> Deleting an instructor will permanently remove their account. Any blocks they currently handle will automatically become <strong>unassigned</strong>.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="deleteInstructorModal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="confirmDeleteInstructorBtn" <?= empty($instructors) ? 'disabled' : '' ?>>Confirm Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Instructor Reports Modal (Print / Export CSV / PDF) -->
<div class="modal-backdrop" id="instructorReportsModal">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-chart-column" style="color:var(--accent-emerald);margin-right:8px;"></i>NSTP Instructor Summary Report</h3>
            <button type="button" class="modal-close-btn" data-close-modal="instructorReportsModal">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-bottom:10px;border-bottom:1px solid var(--border-color);">
                <div>
                    <div style="font-weight:800;font-size:1rem;">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC. (TUPI)</div>
                    <div style="font-size:.8rem;color:var(--text-muted);">Official NSTP Instructor Load, Enrollment &amp; Attendance Rate Report</div>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="exportTableToCSV('#instructorReportTable', 'seait_instructor_report.csv')">
                        <i class="fa-solid fa-file-csv"></i> Export CSV
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Print / Save PDF
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table" id="instructorReportTable">
                    <thead>
                        <tr>
                            <th>Instructor</th>
                            <th>Username</th>
                            <th>Blocks Handled</th>
                            <th>Total Students</th>
                            <th>Attendance Rate</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($instructors as $inst): ?>
                            <?php
                                $iid = (int)$inst['id'];
                                $bNames = array_map(fn($b) => $b['block_name'] . ' (' . $b['schedule'] . ')', $blocksByInstructor[$iid] ?? []);
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($inst['full_name']) ?></strong></td>
                                <td>@<?= htmlspecialchars($inst['username']) ?></td>
                                <td><?= htmlspecialchars(!empty($bNames) ? implode(', ', $bNames) : 'Unassigned') ?></td>
                                <td><?= (int)$inst['students_count'] ?></td>
                                <td><?= $inst['attendance_rate'] !== null ? $inst['attendance_rate'] . '%' : 'N/A' ?></td>
                                <td><?= htmlspecialchars(ucfirst($inst['status'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="instructorReportsModal">Close</button>
        </div>
    </div>
</div>

<!-- 4. View Instructor Handled Courses & Blocks Modal -->
<div class="modal-backdrop" id="viewInstructorBlocksModal">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-cubes" style="color:var(--primary);margin-right:8px;"></i>Courses &amp; Blocks Handled — <span id="viewInstBlocksName"></span></h3>
            <button type="button" class="modal-close-btn" data-close-modal="viewInstructorBlocksModal">&times;</button>
        </div>
        <div class="modal-body" id="viewInstBlocksBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="viewInstructorBlocksModal">Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const INSTRUCTORS_DATA = <?= json_encode(array_map(function($inst) use ($blocksByInstructor) {
    $iid = (int)$inst['id'];
    return [
        'id' => $iid,
        'full_name' => $inst['full_name'],
        'username' => $inst['username'],
        'email' => $inst['email'] ?? '',
        'phone' => $inst['phone'] ?? '',
        'status' => $inst['status'],
        'block_ids' => array_map(fn($b) => (int)$b['id'], $blocksByInstructor[$iid] ?? []),
        'blocks_detail' => array_map(fn($b) => [
            'id' => (int)$b['id'],
            'block_name' => $b['block_name'],
            'course_code' => $b['course_code'] ?? '',
            'course_name' => $b['course_name'] ?? '',
            'component' => $b['component'] ?? 'CWTS',
            'schedule' => $b['schedule'] ?? 'TBA',
            'room' => $b['room'] ?? 'TBA',
            'student_count' => (int)($b['student_count'] ?? 0)
        ], $blocksByInstructor[$iid] ?? [])
    ];
}, $instructors)) ?>;

function openInstructorBlocksModal(instId) {
    const inst = INSTRUCTORS_DATA.find(i => Number(i.id) === Number(instId));
    if (!inst) return;
    document.getElementById('viewInstBlocksName').textContent = inst.full_name;
    const list = inst.blocks_detail || [];
    if (list.length === 0) {
        document.getElementById('viewInstBlocksBody').innerHTML = `<div class="empty-state"><p style="color:var(--text-muted);">No blocks currently assigned to this instructor.</p></div>`;
    } else {
        const rowsHtml = list.map(b => `
            <tr>
                <td><strong style="font-size:.95rem;color:var(--text-main);">${escapeHtml(b.block_name)}</strong></td>
                <td>
                    <div style="font-weight:700;">${escapeHtml(b.course_code)}</div>
                    <div style="font-size:.75rem;color:var(--text-muted);">${escapeHtml(b.course_name)}</div>
                </td>
                <td><span class="badge ${b.component === 'ROTC' ? 'badge-rotc' : (b.component === 'LTS' ? 'badge-lts' : 'badge-cwts')}">${escapeHtml(b.component)}</span></td>
                <td><i class="fa-regular fa-clock" style="color:var(--primary);margin-right:5px;"></i>${escapeHtml(b.schedule)}</td>
                <td>
                    <a href="${window.SEAIT_BASE_URL}/admin/students.php?block=${encodeURIComponent(b.block_name)}" class="badge badge-purple" style="text-decoration:none;">
                        <i class="fa-solid fa-users"></i> ${Number(b.student_count)} Student(s)
                    </a>
                </td>
            </tr>
        `).join('');

        document.getElementById('viewInstBlocksBody').innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                <span style="font-size:.84rem;color:var(--text-muted);">Showing all courses and blocks handled by <strong>${escapeHtml(inst.full_name)}</strong> (@${escapeHtml(inst.username)})</span>
                <span class="badge badge-cyan">${list.length} Block(s) Handled</span>
            </div>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Block</th>
                            <th>Course</th>
                            <th>Component</th>
                            <th>Schedule</th>
                            <th>Students</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `;
    }
    openModal('viewInstructorBlocksModal');
}

function sortEditBlocksContainer(container) {
    if (!container) return;
    const cards = Array.from(container.querySelectorAll('.edit-block-card'));
    cards.sort((a, b) => Number(a.dataset.order || 0) - Number(b.dataset.order || 0));
    cards.forEach(c => container.appendChild(c));
}

function updateEditBlockCardState(card, isHandled, activeInstructorId) {
    if (!card) return;
    const cb = card.querySelector('.edit-inst-block-cb');
    const schedWrap = card.querySelector('.edit-block-schedule-wrap');
    const schedInput = card.querySelector('.edit-block-sched-input');
    const schedPreview = card.querySelector('.edit-block-sched-preview');
    const ownerNote = card.querySelector('.edit-block-owner-note');
    const moveBtn = card.querySelector('.edit-block-move-btn');

    if (cb) cb.checked = !!isHandled;
    card.classList.toggle('is-handled', !!isHandled);

    if (schedWrap) schedWrap.style.display = isHandled ? 'block' : 'none';
    if (schedPreview) schedPreview.style.display = isHandled ? 'none' : 'inline-flex';
    if (schedInput) schedInput.disabled = !isHandled;

    if (ownerNote) {
        const ownerId = Number(card.dataset.ownerId || 0);
        const ownerName = card.dataset.ownerName || '';
        if (isHandled) {
            ownerNote.textContent = 'Assigned to this instructor';
            ownerNote.className = 'edit-block-owner-note is-assigned';
        } else if (ownerId > 0 && ownerId !== Number(activeInstructorId)) {
            ownerNote.textContent = ownerName ? `Currently: ${ownerName}` : 'Assigned to another instructor';
            ownerNote.className = 'edit-block-owner-note is-other';
        } else {
            ownerNote.textContent = 'Unassigned';
            ownerNote.className = 'edit-block-owner-note';
        }
    }

    if (moveBtn) {
        if (isHandled) {
            moveBtn.innerHTML = '<i class="fa-solid fa-arrow-left"></i> <span>Remove</span>';
            moveBtn.classList.add('is-remove');
        } else {
            moveBtn.innerHTML = '<span>Assign</span> <i class="fa-solid fa-arrow-right"></i>';
            moveBtn.classList.remove('is-remove');
        }
    }
}

function refreshEditBlocksCountsAndEmpty() {
    const leftList = document.getElementById('unhandledBlocksList');
    const rightList = document.getElementById('handledBlocksList');
    const leftCount = leftList ? leftList.querySelectorAll('.edit-block-card').length : 0;
    const rightCount = rightList ? rightList.querySelectorAll('.edit-block-card').length : 0;

    const leftBadge = document.getElementById('unhandledBlocksCount');
    const rightBadge = document.getElementById('handledBlocksCount');
    const leftEmpty = document.getElementById('unhandledBlocksEmpty');
    const rightEmpty = document.getElementById('handledBlocksEmpty');

    if (leftBadge) leftBadge.textContent = leftCount;
    if (rightBadge) rightBadge.textContent = rightCount;
    if (leftEmpty) leftEmpty.style.display = leftCount === 0 ? 'block' : 'none';
    if (rightEmpty) rightEmpty.style.display = rightCount === 0 ? 'block' : 'none';
}

function onToggleEditBlockCard(cb) {
    const card = cb.closest('.edit-block-card');
    const leftList = document.getElementById('unhandledBlocksList');
    const rightList = document.getElementById('handledBlocksList');
    const activeInstId = Number(document.getElementById('editInstId')?.value || 0);
    if (!card || !leftList || !rightList) return;

    const isHandled = cb.checked;
    updateEditBlockCardState(card, isHandled, activeInstId);
    (isHandled ? rightList : leftList).appendChild(card);
    sortEditBlocksContainer(leftList);
    sortEditBlocksContainer(rightList);
    refreshEditBlocksCountsAndEmpty();
}

function moveEditBlockCard(btn) {
    const card = btn.closest('.edit-block-card');
    const cb = card?.querySelector('.edit-inst-block-cb');
    if (!cb) return;
    cb.checked = !cb.checked;
    onToggleEditBlockCard(cb);
}

function openEditInstructorModal(inst) {
    if (!inst) return;
    document.getElementById('editInstId').value = inst.id;
    document.getElementById('editInstQuickSelector').value = inst.id;
    document.getElementById('editInstFullName').value = inst.full_name || '';
    document.getElementById('editInstUsername').value = inst.username || '';
    document.getElementById('editInstStatus').value = inst.status || 'active';
    document.getElementById('editInstPassword').value = '';

    const assignedSet = new Set((inst.block_ids || []).map(Number));
    const leftList = document.getElementById('unhandledBlocksList');
    const rightList = document.getElementById('handledBlocksList');
    const allCards = Array.from(document.querySelectorAll('#editInstructorModal .edit-block-card'));

    allCards.forEach(card => {
        const bid = Number(card.dataset.blockId || 0);
        const schedInput = card.querySelector('.edit-block-sched-input');
        if (schedInput) schedInput.value = card.dataset.defaultSchedule || '';
        const isHandled = assignedSet.has(bid);
        updateEditBlockCardState(card, isHandled, inst.id);
        (isHandled ? rightList : leftList).appendChild(card);
    });

    sortEditBlocksContainer(leftList);
    sortEditBlocksContainer(rightList);
    refreshEditBlocksCountsAndEmpty();
    openModal('editInstructorModal');
}

function openSelectEditInstructorModal() {
    if (INSTRUCTORS_DATA.length > 0) {
        openEditInstructorModal(INSTRUCTORS_DATA[0]);
    } else {
        showToast('No instructors available to edit.', 'error');
    }
}

function onQuickSelectEditInstructor(id) {
    const found = INSTRUCTORS_DATA.find(i => Number(i.id) === Number(id));
    if (found) openEditInstructorModal(found);
}

function openDeleteInstructorSelectModal() {
    if (INSTRUCTORS_DATA.length === 0) {
        showToast('No instructors available to delete.', 'error');
        return;
    }
    openModal('deleteInstructorModal');
}

function confirmDeleteInstructor(id, name) {
    const sel = document.getElementById('deleteInstSelect');
    if (sel && id) sel.value = String(id);
    openModal('deleteInstructorModal');
}

function openInstructorReportsModal() {
    openModal('instructorReportsModal');
}

async function submitEditInstructor(e) {
    e.preventDefault();
    const btn = document.getElementById('saveEditInstructorBtn');
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData(e.target);
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/instructors.php`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            closeModal('editInstructorModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Failed to update instructor', 'error');
        }
    } catch (err) {
        showToast('Network or server error while updating instructor.', 'error');
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function submitDeleteInstructor(e) {
    e.preventDefault();
    const sel = document.getElementById('deleteInstSelect');
    if (!sel || !sel.value) {
        showToast('Please select an instructor to delete.', 'error');
        return;
    }
    const btn = document.getElementById('confirmDeleteInstructorBtn');
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData(e.target);
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/instructors.php`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            closeModal('deleteInstructorModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Failed to delete instructor', 'error');
        }
    } catch (err) {
        showToast('Network or server error while deleting instructor.', 'error');
    } finally {
        if (btn) btn.disabled = false;
    }
}
</script>
