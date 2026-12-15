<?php
/**
 * SEAIT NSTP - Admin Management: Blocks (§3.5)
 * Table of blocks (block name such as BSIT-01, course, instructor, schedule, room, student count).
 * Quick Action Menu:
 * - Add Block (Course dropdown + Block number -> auto-names BSIT-01, rejects duplicates)
 * - Edit Block (change instructor, schedule, room, status)
 * - Delete Block (confirm, warn if students enrolled & make them unassigned)
 * - Reports (block roster, attendance summary, activity/quiz averages; print & export)
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$courses = $pdo->query("SELECT * FROM courses ORDER BY code ASC")->fetchAll();
$instructors = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'instructor' AND status = 'active' ORDER BY full_name ASC")->fetchAll();

$blocks = $pdo->query("
    SELECT b.*,
           c.code AS course_code, c.name AS course_name,
           u.full_name AS instructor_name, u.username AS instructor_username,
           (SELECT COUNT(*) FROM users s WHERE s.block_id = b.id AND s.role = 'student') AS student_count,
           (SELECT ROUND(AVG(CASE WHEN a.status IN ('Present','Late','Excused') THEN 100 ELSE 0 END), 1)
            FROM attendance a WHERE a.block_id = b.id) AS attendance_avg,
           (SELECT ROUND(AVG(asub.score), 1)
            FROM activity_submissions asub JOIN activities act ON asub.activity_id = act.id
            WHERE act.block_id = b.id AND asub.score IS NOT NULL) AS activity_avg,
           (SELECT ROUND(AVG(CASE WHEN qa.total_points > 0 THEN (qa.score / qa.total_points) * 100 ELSE 0 END), 1)
            FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id
            WHERE q.block_id = b.id) AS quiz_avg
    FROM blocks b
    LEFT JOIN courses c ON b.course_id = c.id
    LEFT JOIN users u ON b.instructor_id = u.id
    ORDER BY b.block_name ASC
")->fetchAll();

$pageTitle = 'Block Management';
$activeTab = 'management';
$activeSubTab = 'blocks';
$toolbarSearchPlaceholder = 'Search block name, course, or instructor...';
$toolbarLeftHtml = '';
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" onclick="openBlockReportsModal()">
        <i class="fa-solid fa-chart-pie"></i> Reports
    </button>
    <a href="' . BASE_URL . '/admin/block_add.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Add Block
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
                <h2 class="card-title-text"><i class="fa-solid fa-cubes" style="color:var(--primary);margin-right:8px;"></i>NSTP Academic Blocks</h2>
                <span class="card-subtitle-text">Auto-named course blocks, assigned instructors, schedules, and student counts</span>
            </div>
            <span class="badge badge-active" id="blocksVisibleCount"><?= count($blocks) ?> Active Block(s)</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table" id="blocksTable">
                <thead>
                    <tr>
                        <th>Block Name</th>
                        <th>
                            <button type="button" class="th-filter-btn" data-filter-key="course" title="Filter by course">
                                <span>Course</span>
                                <i class="fa-solid fa-chevron-down th-filter-caret"></i>
                            </button>
                        </th>
                        <th class="col-component">
                            <button type="button" class="th-filter-btn" data-filter-key="component" title="Filter by component">
                                <span>Component</span>
                                <i class="fa-solid fa-chevron-down th-filter-caret"></i>
                            </button>
                        </th>
                        <th>
                            <button type="button" class="th-filter-btn" data-filter-key="instructor" title="Filter by instructor">
                                <span>Instructor</span>
                                <i class="fa-solid fa-chevron-down th-filter-caret"></i>
                            </button>
                        </th>
                        <th>Schedule</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th class="no-export" style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($blocks)): ?>
                        <tr class="empty-row">
                            <td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i class="fa-solid fa-cubes"></i></div>
                                    <h3>No Blocks Created Yet</h3>
                                    <p style="color:var(--text-muted);font-size:.84rem;">Click Add Block to create your first course block (e.g. BSIT-01).</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($blocks as $b): ?>
                            <?php
                                $bPayload = [
                                    'id' => (int)$b['id'],
                                    'block_name' => $b['block_name'],
                                    'course_id' => (int)$b['course_id'],
                                    'block_number' => $b['block_number'],
                                    'component' => $b['component'],
                                    'instructor_id' => $b['instructor_id'] ? (int)$b['instructor_id'] : '',
                                    'schedule' => $b['schedule'],
                                    'room' => $b['room'],
                                    'status' => $b['status'],
                                    'student_count' => (int)$b['student_count']
                                ];
                            ?>
                            <tr data-course="<?= htmlspecialchars($b['course_code']) ?>" data-component="<?= htmlspecialchars($b['component']) ?>" data-instructor-id="<?= (int)($b['instructor_id'] ?? 0) ?>" data-status="<?= htmlspecialchars($b['status']) ?>">
                                <td>
                                    <span style="font-weight:800;font-size:.95rem;color:var(--text-main);"><?= htmlspecialchars($b['block_name']) ?></span>
                                </td>
                                <td>
                                    <div style="font-weight:600;"><?= htmlspecialchars($b['course_code']) ?></div>
                                    <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['course_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge <?= $b['component'] === 'ROTC' ? 'badge-rotc' : ($b['component'] === 'LTS' ? 'badge-lts' : 'badge-cwts') ?>">
                                        <?= htmlspecialchars($b['component']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($b['instructor_name'])): ?>
                                        <div style="font-weight:600;"><?= htmlspecialchars($b['instructor_name']) ?></div>
                                        <div style="font-size:.74rem;color:var(--primary);">@<?= htmlspecialchars($b['instructor_username']) ?></div>
                                    <?php else: ?>
                                        <span class="badge badge-pending">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><i class="fa-regular fa-clock" style="color:var(--text-muted);margin-right:5px;"></i><?= htmlspecialchars($b['schedule']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/admin/students.php?block=<?= urlencode($b['block_name']) ?>" class="badge badge-purple" style="text-decoration:none;">
                                        <i class="fa-solid fa-users"></i> <?= (int)$b['student_count'] ?> Student(s)
                                    </a>
                                </td>
                                <td>
                                    <span class="badge <?= $b['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= htmlspecialchars(ucfirst($b['status'])) ?>
                                    </span>
                                </td>
                                <td class="no-export" style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:6px;">
                                        <button type="button" class="btn-icon" style="color:#F59E0B;" onclick='openEditBlockModal(<?= htmlspecialchars(json_encode($bPayload), ENT_QUOTES) ?>)' title="Edit Block">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button type="button" class="btn-icon" style="color:#EF4444;" onclick='confirmDeleteBlock(<?= (int)$b["id"] ?>, <?= htmlspecialchars(json_encode($b["block_name"]), ENT_QUOTES) ?>, <?= (int)$b["student_count"] ?>)' title="Delete Block">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                        <button type="button" class="btn-row-action" title="More Actions">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="row-action-popup">
                                            <button type="button" class="row-popup-item" onclick='openEditBlockModal(<?= htmlspecialchars(json_encode($bPayload), ENT_QUOTES) ?>)'>
                                                <i class="fa-solid fa-pen-to-square" style="color:#F59E0B;"></i>
                                                <span>Edit Instructor &amp; Schedule</span>
                                            </button>
                                            <button type="button" class="row-popup-item" onclick="openBlockReportsModal()">
                                                <i class="fa-solid fa-chart-pie" style="color:#10B981;"></i>
                                                <span>Block Summary Report</span>
                                            </button>
                                            <div class="actions-menu-divider"></div>
                                            <button type="button" class="row-popup-item destructive" onclick='confirmDeleteBlock(<?= (int)$b["id"] ?>, <?= htmlspecialchars(json_encode($b["block_name"]), ENT_QUOTES) ?>, <?= (int)$b["student_count"] ?>)'>
                                                <i class="fa-solid fa-trash-can"></i>
                                                <span>Delete Block</span>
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

<!-- 1. Edit Block Modal -->
<div class="modal-backdrop" id="editBlockModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--accent-amber);margin-right:8px;"></i>Edit Block (<span id="editBlockNameTitle"></span>)</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editBlockModal">&times;</button>
        </div>
        <form onsubmit="submitEditBlock(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editBlockId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Block</label>
                    <select id="editBlockQuickSelector" class="form-control" onchange="onQuickSelectEditBlock(this.value)">
                        <?php foreach ($blocks as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?> (<?= htmlspecialchars($b['schedule']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Assigned Instructor</label>
                    <select name="instructor_id" id="editBlockInstructor" class="form-control">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($instructors as $inst): ?>
                            <option value="<?= (int)$inst['id'] ?>"><?= htmlspecialchars($inst['full_name']) ?> (@<?= htmlspecialchars($inst['username']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Schedule</label>
                    <input type="text" name="schedule" id="editBlockSchedule" class="form-control" required>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Component</label>
                        <select name="component" id="editBlockComponent" class="form-control">
                            <option value="CWTS">CWTS</option>
                            <option value="LTS">LTS</option>
                            <option value="ROTC">ROTC</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editBlockStatus" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="editBlockModal">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. Delete Block Modal -->
<div class="modal-backdrop" id="deleteBlockModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-trash-can" style="color:var(--primary);margin-right:8px;"></i>Delete Block</h3>
            <button type="button" class="modal-close-btn" data-close-modal="deleteBlockModal">&times;</button>
        </div>
        <form onsubmit="submitDeleteBlock(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="delete">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Block to Delete</label>
                    <select name="id" id="deleteBlockSelect" class="form-control" onchange="updateDeleteBlockWarning()" required>
                        <?php foreach ($blocks as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" data-students="<?= (int)$b['student_count'] ?>" data-name="<?= htmlspecialchars($b['block_name']) ?>">
                                <?= htmlspecialchars($b['block_name']) ?> (<?= (int)$b['student_count'] ?> enrolled student(s))
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="deleteBlockWarningText" style="padding:12px 16px;border-radius:12px;background:rgba(245,158,11,.15);border:1px solid rgba(245,158,11,.35);color:#FCD34D;font-size:.84rem;line-height:1.5;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="deleteBlockModal">Cancel</button>
                <button type="submit" class="btn-danger">Confirm Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Block Reports Modal -->
<div class="modal-backdrop" id="blockReportsModal">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-chart-pie" style="color:var(--accent-emerald);margin-right:8px;"></i>Block Roster, Attendance &amp; Assessment Summary Report</h3>
            <button type="button" class="modal-close-btn" data-close-modal="blockReportsModal">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-bottom:10px;border-bottom:1px solid var(--border-color);">
                <div>
                    <div style="font-weight:800;font-size:1rem;">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC. (TUPI)</div>
                    <div style="font-size:.8rem;color:var(--text-muted);">Consolidated NSTP Block Summary Report (Roster, Attendance, Activities &amp; Quizzes)</div>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="exportTableToCSV('#blockSummaryReportTable', 'seait_blocks_report.csv')">
                        <i class="fa-solid fa-file-csv"></i> Export CSV
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Print / Save PDF
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table" id="blockSummaryReportTable">
                    <thead>
                        <tr>
                            <th>Block</th>
                            <th>Course / Component</th>
                            <th>Instructor</th>
                            <th>Schedule</th>
                            <th>Roster</th>
                            <th>Attendance Avg</th>
                            <th>Activity Avg</th>
                            <th>Quiz Avg</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blocks as $b): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($b['block_name']) ?></strong></td>
                                <td><?= htmlspecialchars($b['course_code']) ?> (<?= htmlspecialchars($b['component']) ?>)</td>
                                <td><?= htmlspecialchars($b['instructor_name'] ?: 'Unassigned') ?></td>
                                <td><?= htmlspecialchars($b['schedule']) ?></td>
                                <td><?= (int)$b['student_count'] ?></td>
                                <td><?= $b['attendance_avg'] !== null ? $b['attendance_avg'] . '%' : 'N/A' ?></td>
                                <td><?= $b['activity_avg'] !== null ? $b['activity_avg'] : 'N/A' ?></td>
                                <td><?= $b['quiz_avg'] !== null ? $b['quiz_avg'] . '%' : 'N/A' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="blockReportsModal">Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const BLOCKS_DATA = <?= json_encode(array_map(fn($b) => [
    'id' => (int)$b['id'],
    'block_name' => $b['block_name'],
    'course_id' => (int)$b['course_id'],
    'block_number' => $b['block_number'],
    'component' => $b['component'],
    'instructor_id' => $b['instructor_id'] ? (int)$b['instructor_id'] : '',
    'schedule' => $b['schedule'],
    'room' => $b['room'],
    'status' => $b['status'],
    'student_count' => (int)$b['student_count']
], $blocks)) ?>;

/* ---------- Column header filters (Course / Component / Instructor) ---------- */
const BLOCK_FILTER_CONFIG = <?= json_encode([
    'course' => [
        'title' => 'Filter by course',
        'options' => array_merge(
            [['value' => '', 'label' => 'All Courses']],
            array_map(fn($c) => ['value' => $c['code'], 'label' => 'Course: ' . $c['code']], $courses)
        ),
    ],
    'component' => [
        'title' => 'Filter by component',
        'options' => [
            ['value' => '', 'label' => 'All Components'],
            ['value' => 'CWTS', 'label' => 'Component: CWTS'],
            ['value' => 'LTS', 'label' => 'Component: LTS'],
            ['value' => 'ROTC', 'label' => 'Component: ROTC'],
        ],
    ],
    'instructor' => [
        'title' => 'Filter by instructor',
        'options' => array_merge(
            [['value' => '', 'label' => 'All Instructors']],
            array_map(fn($i) => ['value' => (string)(int)$i['id'], 'label' => $i['full_name']], $instructors),
            [['value' => 'none', 'label' => 'Unassigned']]
        ),
    ],
]) ?>;

window.SEAIT_COLUMN_FILTERS = BLOCK_FILTER_CONFIG;
const blockFilterState = { course: '', component: '', instructor: '' };

window.seaitGetColumnFilter = (key) => blockFilterState[key] || '';
window.seaitSetColumnFilter = (key, option) => {
    blockFilterState[key] = String(option.value || '');
    applyBlockFilters();
};

function applyBlockFilters() {
    const q = (document.getElementById('tableSearchInput')?.value || '').toLowerCase().trim();
    const course = blockFilterState.course;
    const component = blockFilterState.component;
    const instructor = blockFilterState.instructor;
    let visible = 0;

    document.querySelectorAll('#blocksTable tbody tr:not(.empty-row)').forEach(row => {
        const rowInstructor = row.getAttribute('data-instructor-id') || '0';
        const matchQ = !q || row.innerText.toLowerCase().includes(q);
        const matchCourse = !course || (row.getAttribute('data-course') || '') === course;
        const matchComponent = !component || (row.getAttribute('data-component') || '') === component;
        const matchInstructor = !instructor || (instructor === 'none' ? rowInstructor === '0' : rowInstructor === instructor);
        const show = matchQ && matchCourse && matchComponent && matchInstructor;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    const counter = document.getElementById('blocksVisibleCount');
    if (counter) counter.textContent = `${visible} Active Block(s)`;
}

// The shared search box routes through this page filter instead of the generic table filter.
window.seaitCustomTableFilter = applyBlockFilters;

document.addEventListener('DOMContentLoaded', applyBlockFilters);

function openEditBlockModal(b) {
    if (!b) return;
    document.getElementById('editBlockId').value = b.id;
    document.getElementById('editBlockQuickSelector').value = b.id;
    document.getElementById('editBlockNameTitle').textContent = b.block_name;
    document.getElementById('editBlockInstructor').value = b.instructor_id || '';
    document.getElementById('editBlockSchedule').value = b.schedule || '';
    document.getElementById('editBlockComponent').value = b.component || 'CWTS';
    document.getElementById('editBlockStatus').value = b.status || 'active';
    openModal('editBlockModal');
}

function openSelectEditBlockModal() {
    if (BLOCKS_DATA.length > 0) openEditBlockModal(BLOCKS_DATA[0]);
}

function onQuickSelectEditBlock(id) {
    const found = BLOCKS_DATA.find(b => Number(b.id) === Number(id));
    if (found) openEditBlockModal(found);
}

function updateDeleteBlockWarning() {
    const sel = document.getElementById('deleteBlockSelect');
    if (!sel || sel.selectedIndex < 0) return;
    const opt = sel.options[sel.selectedIndex];
    const count = Number(opt.getAttribute('data-students') || 0);
    const name = opt.getAttribute('data-name') || 'this block';
    const box = document.getElementById('deleteBlockWarningText');
    if (count > 0) {
        box.innerHTML = `<i class="fa-solid fa-triangle-exclamation" style="margin-right:6px;"></i><strong>Enrollment Warning:</strong> Block <strong>${escapeHtml(name)}</strong> currently has <strong>${count} enrolled student(s)</strong>. Deleting this block will <strong>NOT</strong> delete student accounts—they will safely be marked as <strong>Unassigned</strong>.`;
    } else {
        box.innerHTML = `<i class="fa-solid fa-circle-info" style="margin-right:6px;"></i>Block <strong>${escapeHtml(name)}</strong> has 0 enrolled students and can be safely deleted.`;
    }
}

function openDeleteBlockSelectModal() {
    updateDeleteBlockWarning();
    openModal('deleteBlockModal');
}

function confirmDeleteBlock(id, name, count) {
    const sel = document.getElementById('deleteBlockSelect');
    if (sel) sel.value = id;
    updateDeleteBlockWarning();
    openModal('deleteBlockModal');
}

function openBlockReportsModal() {
    openModal('blockReportsModal');
}

async function submitEditBlock(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/blocks.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('editBlockModal');
        setTimeout(() => location.reload(), 500);
    } else {
        showToast(data.message || 'Error updating block', 'error');
    }
}

async function submitDeleteBlock(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/blocks.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('deleteBlockModal');
        setTimeout(() => location.reload(), 500);
    } else {
        showToast(data.message || 'Error deleting block', 'error');
    }
}
</script>
