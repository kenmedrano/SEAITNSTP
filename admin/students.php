<?php
/**
 * SEAIT NSTP - Admin Management: Students (§3.6)
 * Complete list of all students with search and categorize/filter control by Course/Component or by Block
 * (grouped view toggle: "All / By course / By block").
 * Row click shows the student's profile and account info.
 * Quick Action Menu: Reports (per block or per course; print/export CSV/PDF).
 * Admin does not register students; the instructor does.
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$preselectedBlock = trim($_GET['block'] ?? '');

$students = $pdo->query("
    SELECT u.id, u.full_name, u.username, u.student_id_number, u.email, u.phone,
           u.status, u.must_change_password, u.year_level, u.component, u.block_id, u.course_id, u.created_at,
           b.block_name, b.schedule AS block_schedule,
           c.code AS course_code, c.name AS course_name,
           inst.full_name AS instructor_name,
           (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id AND a.status IN ('Present','Late')) AS attended_sessions,
           (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id) AS total_sessions
    FROM users u
    LEFT JOIN blocks b ON u.block_id = b.id
    LEFT JOIN courses c ON u.course_id = c.id
    LEFT JOIN users inst ON b.instructor_id = inst.id
    WHERE u.role = 'student'
    ORDER BY b.block_name ASC, u.full_name ASC
")->fetchAll();

$courses = $pdo->query("SELECT id, code, name FROM courses ORDER BY code ASC")->fetchAll();
$blocks = $pdo->query("SELECT id, block_name, component FROM blocks ORDER BY block_name ASC")->fetchAll();

// When arriving from the Blocks page (?block=BSIT-01) only that block's students are shown.
$blockScope = '';
if ($preselectedBlock !== '' && in_array($preselectedBlock, array_column($blocks, 'block_name'), true)) {
    $blockScope = $preselectedBlock;
}
$scopedStudentCount = 0;
if ($blockScope !== '') {
    foreach ($students as $st) {
        if ((string)($st['block_name'] ?? '') === $blockScope) {
            $scopedStudentCount++;
        }
    }
}

$pageTitle = 'Students Directory';
$activeTab = 'management';
$activeSubTab = 'students';
$toolbarSearchPlaceholder = 'Search student name, ID (e.g. 2023-01001), or username...';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-user-graduate" style="color:var(--primary);margin-right:8px;"></i>Master List of Enrolled NSTP Students</h2>
                <span class="card-subtitle-text">Click any student row to inspect their profile, attendance, and account credentials (Instructors register students via QR scan)</span>
            </div>
            <span class="badge badge-purple" id="studentsVisibleCount"><?= $blockScope !== '' ? $scopedStudentCount . ' Student(s) in ' . htmlspecialchars($blockScope) : count($students) . ' Student(s)' ?></span>
        </div>

        <?php if ($blockScope !== ''): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;border-radius:12px;background:var(--primary-light);border:1px solid var(--border-color);">
                <div style="font-size:.85rem;color:var(--text-main);">
                    <i class="fa-solid fa-filter" style="color:var(--primary);margin-right:6px;"></i>
                    Showing <strong><?= $scopedStudentCount ?></strong> student(s) from block <strong><?= htmlspecialchars($blockScope) ?></strong> only.
                </div>
                <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-secondary btn-sm" style="text-decoration:none;">
                    <i class="fa-solid fa-list"></i> Show All Students
                </a>
            </div>
        <?php endif; ?>

        <div class="table-responsive" id="allStudentsTableWrap">
            <table class="custom-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Username</th>
                        <th>
                            <button type="button" class="th-filter-btn" data-filter-key="courseComponent" title="Filter by course or component">
                                <span>Course &amp; Component</span>
                                <i class="fa-solid fa-chevron-down th-filter-caret"></i>
                            </button>
                        </th>
                        <th>Block</th>
                        <th>Instructor</th>
                        <th>Attendance</th>
                        <th>Status</th>
                        <th class="no-export" style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $st): ?>
                        <?php
                            $attPct = (int)$st['total_sessions'] > 0
                                ? round(((int)$st['attended_sessions'] / (int)$st['total_sessions']) * 100) . '%'
                                : 'No sessions';
                            $inBlockScope = $blockScope === '' || (string)($st['block_name'] ?? '') === $blockScope;
                            $stPayload = [
                                'id' => (int)$st['id'],
                                'full_name' => $st['full_name'],
                                'username' => $st['username'],
                                'student_id_number' => $st['student_id_number'] ?? '',
                                'block_id' => $st['block_id'] ? (int)$st['block_id'] : '',
                                'year_level' => $st['year_level'] ?: '1st Year',
                                'status' => $st['status'] ?: 'active',
                                'email' => $st['email'] ?? '',
                                'phone' => $st['phone'] ?? ''
                            ];
                        ?>
                        <tr
                            style="cursor:pointer;<?= $inBlockScope ? '' : 'display:none;' ?>"
                            onclick="inspectStudentProfile(<?= (int)$st['id'] ?>)"
                            data-course="<?= htmlspecialchars($st['course_code'] ?? '') ?>"
                            data-component="<?= htmlspecialchars($st['component'] ?? '') ?>"
                            data-block="<?= htmlspecialchars($st['block_name'] ?? 'Unassigned') ?>"
                            data-status="<?= htmlspecialchars($st['status']) ?>"
                            data-scope="<?= $inBlockScope ? 'in' : 'out' ?>"
                        >
                            <td>
                                <div class="table-user-cell">
                                    <div class="table-user-avatar"><?= htmlspecialchars(strtoupper(substr($st['full_name'], 0, 1))) ?></div>
                                    <div>
                                        <div style="font-weight:700;"><?= htmlspecialchars($st['full_name']) ?></div>
                                        <div style="font-size:.74rem;color:var(--text-muted);"><?= htmlspecialchars($st['year_level'] ?: '1st Year') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-cyan"><?= htmlspecialchars($st['student_id_number'] ?: 'N/A') ?></span></td>
                            <td><span style="color:var(--primary);font-weight:600;">@<?= htmlspecialchars($st['username']) ?></span></td>
                            <td>
                                <span style="font-weight:600;"><?= htmlspecialchars($st['course_code'] ?: 'N/A') ?></span>
                                <span class="badge <?= $st['component'] === 'ROTC' ? 'badge-rotc' : ($st['component'] === 'LTS' ? 'badge-lts' : 'badge-cwts') ?>" style="margin-left:6px;">
                                    <?= htmlspecialchars($st['component'] ?: 'CWTS') ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($st['block_name'])): ?>
                                    <span class="badge badge-purple"><?= htmlspecialchars($st['block_name']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($st['instructor_name'] ?: 'Unassigned') ?></td>
                            <td><span class="badge badge-active"><?= htmlspecialchars($attPct) ?></span></td>
                            <td>
                                <span class="badge <?= $st['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= htmlspecialchars(ucfirst($st['status'])) ?>
                                </span>
                            </td>
                            <td class="no-export" style="text-align:right;white-space:nowrap;" onclick="event.stopPropagation();">
                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                    <button type="button" class="btn-icon" onclick="inspectStudentProfile(<?= (int)$st['id'] ?>)" title="View Profile &amp; QR">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn-icon" style="color:#F59E0B;" onclick='openEditStudentModal(<?= htmlspecialchars(json_encode($stPayload), ENT_QUOTES) ?>)' title="Edit Student">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button type="button" class="btn-icon" style="color:#EF4444;" onclick='confirmDeleteStudent(<?= (int)$st["id"] ?>, <?= htmlspecialchars(json_encode($st["full_name"]), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($st["student_id_number"] ?? ""), ENT_QUOTES) ?>)' title="Delete Student">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>

<!-- Student Profile & Account Info Modal -->
<div class="modal-backdrop" id="studentProfileModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-id-card" style="color:var(--primary);margin-right:8px;"></i>Student Profile &amp; Account Info</h3>
            <button type="button" class="modal-close-btn" data-close-modal="studentProfileModal">&times;</button>
        </div>
        <div class="modal-body" id="studentProfileModalBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="studentProfileModal">Close</button>
        </div>
    </div>
</div>

<!-- Student Reports Modal (Per Block or Per Course) -->
<div class="modal-backdrop" id="studentReportsModal">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-file-contract" style="color:var(--accent-emerald);margin-right:8px;"></i>Student Enrollment Reports (Per Block / Per Course)</h3>
            <button type="button" class="modal-close-btn" data-close-modal="studentReportsModal">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <select id="reportFilterBlock" class="toolbar-filter-select" onchange="filterStudentReportModalTable()">
                        <option value="">All Blocks</option>
                        <?php foreach ($blocks as $b): ?>
                            <option value="<?= htmlspecialchars($b['block_name']) ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="reportFilterCourse" class="toolbar-filter-select" onchange="filterStudentReportModalTable()">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= htmlspecialchars($c['code']) ?>"><?= htmlspecialchars($c['code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="exportTableToCSV('#studentModalReportTable', 'seait_students_report.csv')">
                        <i class="fa-solid fa-file-csv"></i> Export CSV
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Print / PDF
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table" id="studentModalReportTable">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Course</th>
                            <th>Component</th>
                            <th>Block</th>
                            <th>Instructor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $st): ?>
                            <tr data-rblock="<?= htmlspecialchars($st['block_name'] ?? '') ?>" data-rcourse="<?= htmlspecialchars($st['course_code'] ?? '') ?>">
                                <td><?= htmlspecialchars($st['student_id_number'] ?: 'N/A') ?></td>
                                <td><strong><?= htmlspecialchars($st['full_name']) ?></strong></td>
                                <td>@<?= htmlspecialchars($st['username']) ?></td>
                                <td><?= htmlspecialchars($st['course_code'] ?: 'N/A') ?></td>
                                <td><?= htmlspecialchars($st['component'] ?: 'CWTS') ?></td>
                                <td><?= htmlspecialchars($st['block_name'] ?: 'Unassigned') ?></td>
                                <td><?= htmlspecialchars($st['instructor_name'] ?: 'Unassigned') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-close-modal="studentReportsModal">Close</button>
        </div>
    </div>
</div>

<!-- Edit Student Modal (Admin) -->
<div class="modal-backdrop" id="editStudentModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-user-pen" style="color:var(--accent-amber);margin-right:8px;"></i>Edit Student (<span id="editStudentNameTitle"></span>)</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editStudentModal">&times;</button>
        </div>
        <form onsubmit="submitEditStudent(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit_student">
            <input type="hidden" name="id" id="editStudentId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" id="editStudentFullName" class="form-control" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Student ID Number *</label>
                        <input type="text" name="student_id_number" id="editStudentSid" class="form-control" placeholder="e.g. 2023-01001" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" id="editStudentUsername" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label">Assigned Block</label>
                        <select name="block_id" id="editStudentBlockId" class="form-control">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($blocks as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?> (<?= htmlspecialchars($b['component']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year Level</label>
                        <select name="year_level" id="editStudentYearLevel" class="form-control">
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editStudentStatus" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" id="editStudentEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="phone" id="editStudentPhone" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Set New Password <span style="font-weight:400;color:var(--text-muted);">(leave blank to keep current)</span></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Optional new password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="editStudentModal">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Student Modal (Admin) -->
<div class="modal-backdrop" id="deleteStudentModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-trash-can" style="color:var(--primary);margin-right:8px;"></i>Delete Student</h3>
            <button type="button" class="modal-close-btn" data-close-modal="deleteStudentModal">&times;</button>
        </div>
        <form onsubmit="submitDeleteStudent(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="delete_student">
            <input type="hidden" name="id" id="deleteStudentId">
            <div class="modal-body">
                <div id="deleteStudentConfirmBox" style="padding:14px 16px;border-radius:12px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);color:#FCA5A5;font-size:.86rem;line-height:1.5;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="deleteStudentModal">Cancel</button>
                <button type="submit" class="btn-danger">Confirm Delete</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const ALL_STUDENTS = <?= json_encode($students) ?>;

const STUDENT_BLOCK_SCOPE = <?= json_encode($blockScope) ?>;
const studentFilterState = { courseComponent: '' };
let studentFilterMode = 'course';

window.SEAIT_COLUMN_FILTERS = <?= json_encode([
    'courseComponent' => [
        'title' => 'Filter by course or component',
        'options' => array_merge(
            [['value' => '', 'label' => 'All Courses & Components', 'mode' => 'course']],
            array_map(fn($c) => ['value' => $c['code'], 'label' => 'Course: ' . $c['code'], 'mode' => 'course'], $courses),
            array_map(fn($comp) => ['value' => $comp, 'label' => 'Component: ' . $comp, 'mode' => 'component'], ['CWTS', 'LTS', 'ROTC'])
        ),
    ],
]) ?>;

window.seaitGetColumnFilter = () => studentFilterState.courseComponent;
window.seaitSetColumnFilter = (key, option) => {
    studentFilterState.courseComponent = String(option.value || '');
    studentFilterMode = option.mode === 'component' ? 'component' : 'course';
    applyStudentFilters();
};

function applyStudentFilters() {
    const q = (document.getElementById('tableSearchInput')?.value || '').toLowerCase().trim();
    let visible = 0;

    document.querySelectorAll('#studentsTable tbody tr').forEach(row => {
        const inScope = row.getAttribute('data-scope') !== 'out';
        let matchFilter = true;

        if (studentFilterState.courseComponent !== '') {
            const wanted = studentFilterState.courseComponent;
            const rowValue = studentFilterMode === 'component'
                ? (row.getAttribute('data-component') || '')
                : (row.getAttribute('data-course') || '');
            matchFilter = rowValue === wanted;
        }

        const show = inScope && matchFilter && (!q || row.innerText.toLowerCase().includes(q));
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    const counter = document.getElementById('studentsVisibleCount');
    if (counter) {
        counter.textContent = `${visible} Student(s)${STUDENT_BLOCK_SCOPE ? ' in ' + STUDENT_BLOCK_SCOPE : ''}`;
    }
}

// The shared search box routes through this page filter instead of the generic table filter.
window.seaitCustomTableFilter = applyStudentFilters;

async function inspectStudentProfile(studentId) {
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php?action=get_details&id=${studentId}`);
    const data = await res.json();
    if (!data.success) {
        showToast(data.message || 'Unable to load student profile', 'error');
        return;
    }

    const s = data.student;
    const att = data.attendance || {};
    const act = data.activities || {};
    const qz = data.quizzes || {};
    const pwdStatus = Number(s.must_change_password) === 1 ? 'Default (password123 — Pending Change)' : 'Custom Password Set';

    document.getElementById('studentProfileModalBody').innerHTML = `
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px;border-radius:16px;background:var(--bg-card);border:1px solid var(--border-color);flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:16px;">
                <div class="user-avatar" style="width:56px;height:56px;font-size:1.3rem;">${escapeHtml((s.full_name || 'S').charAt(0).toUpperCase())}</div>
                <div>
                    <h4 style="font-size:1.1rem;font-weight:800;color:var(--text-main);">${escapeHtml(s.full_name)}</h4>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
                        <span class="badge badge-cyan">ID: ${escapeHtml(s.student_id_number || 'N/A')}</span>
                        <span class="badge badge-purple">${escapeHtml(s.block_name || 'Unassigned')}</span>
                        <span class="badge badge-cwts">${escapeHtml(s.component || 'CWTS')}</span>
                    </div>
                </div>
            </div>
            <div class="qr-code-2x2-frame" style="padding:12px;background:#58893c;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;">
                <div id="adminStudentQrBox" style="width:100%;height:100%;padding:10px;background:#fff;border-radius:4px;display:flex;align-items:center;justify-content:center;image-rendering:pixelated;box-sizing:border-box;"></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:.84rem;">
            <div style="padding:10px 14px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="color:var(--text-muted);font-size:.74rem;">Username</div>
                <div style="font-weight:700;color:var(--primary);">@${escapeHtml(s.username)}</div>
            </div>
            <div style="padding:10px 14px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="color:var(--text-muted);font-size:.74rem;">Password Status</div>
                <div style="font-weight:600;">${escapeHtml(pwdStatus)}</div>
            </div>
            <div style="padding:10px 14px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="color:var(--text-muted);font-size:.74rem;">Course</div>
                <div style="font-weight:600;">${escapeHtml(s.course_code || '')} — ${escapeHtml(s.course_name || 'N/A')}</div>
            </div>
            <div style="padding:10px 14px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="color:var(--text-muted);font-size:.74rem;">Assigned Instructor</div>
                <div style="font-weight:600;">${escapeHtml(s.instructor_name || 'Unassigned')}</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;text-align:center;">
            <div style="padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:1.25rem;font-weight:800;color:var(--accent-emerald);">${Number(att.present_count || 0)} / ${Number(att.total_sessions || 0)}</div>
                <div style="font-size:.74rem;color:var(--text-muted);">Sessions Present</div>
            </div>
            <div style="padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:1.25rem;font-weight:800;color:var(--accent-cyan);">${Number(act.submitted_count || 0)}</div>
                <div style="font-size:.74rem;color:var(--text-muted);">Activities Submitted</div>
            </div>
            <div style="padding:12px;border-radius:12px;background:var(--bg-card);border:1px solid var(--border-color);">
                <div style="font-size:1.25rem;font-weight:800;color:var(--accent-purple);">${Number(qz.attempts_count || 0)}</div>
                <div style="font-size:.74rem;color:var(--text-muted);">Quizzes Taken</div>
            </div>
        </div>
    `;
    openModal('studentProfileModal');
    setTimeout(() => {
        const qrEl = document.getElementById('adminStudentQrBox');
        if (qrEl && typeof QRCode !== 'undefined') {
            qrEl.innerHTML = '';
            new QRCode(qrEl, {
                text: s.student_id_number || s.username,
                width: 148,
                height: 148,
                colorDark: '#141414',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.L
            });
            const qrCanvas = qrEl.querySelector('canvas');
            if (qrCanvas) {
                qrCanvas.style.display = 'block';
                qrEl.querySelectorAll('img').forEach(img => img.remove());
            }
        }
    }, 60);
}

function openStudentReportsModal() {
    openModal('studentReportsModal');
}

function openEditStudentModal(s) {
    if (!s) return;
    closeModal('studentProfileModal');
    document.getElementById('editStudentId').value = s.id;
    document.getElementById('editStudentNameTitle').textContent = s.full_name || 'Student';
    document.getElementById('editStudentFullName').value = s.full_name || '';
    document.getElementById('editStudentSid').value = s.student_id_number || '';
    document.getElementById('editStudentUsername').value = s.username || '';
    document.getElementById('editStudentBlockId').value = s.block_id || '';
    document.getElementById('editStudentYearLevel').value = s.year_level || '1st Year';
    document.getElementById('editStudentStatus').value = s.status || 'active';
    document.getElementById('editStudentEmail').value = s.email || '';
    document.getElementById('editStudentPhone').value = s.phone || '';
    openModal('editStudentModal');
}

function openSelectEditStudentModal() {
    if (ALL_STUDENTS.length > 0) {
        openEditStudentModal(ALL_STUDENTS[0]);
    }
}

function confirmDeleteStudent(id, name, sid) {
    closeModal('studentProfileModal');
    document.getElementById('deleteStudentId').value = id;
    document.getElementById('deleteStudentConfirmBox').innerHTML = `Are you sure you want to permanently delete student <strong>${escapeHtml(name)}</strong> (${escapeHtml(sid || 'N/A')})? This action cannot be undone.`;
    openModal('deleteStudentModal');
}

function openDeleteStudentSelectModal() {
    if (ALL_STUDENTS.length > 0) {
        const s = ALL_STUDENTS[0];
        confirmDeleteStudent(s.id, s.full_name, s.student_id_number);
    }
}

async function submitEditStudent(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('editStudentModal');
        setTimeout(() => location.reload(), 500);
    } else {
        showToast(data.message || 'Error updating student', 'error');
    }
}

async function submitDeleteStudent(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('deleteStudentModal');
        setTimeout(() => location.reload(), 500);
    } else {
        showToast(data.message || 'Error deleting student', 'error');
    }
}

function filterStudentReportModalTable() {
    const blk = document.getElementById('reportFilterBlock').value;
    const crs = document.getElementById('reportFilterCourse').value;
    document.querySelectorAll('#studentModalReportTable tbody tr').forEach(tr => {
        const mb = !blk || tr.getAttribute('data-rblock') === blk;
        const mc = !crs || tr.getAttribute('data-rcourse') === crs;
        tr.style.display = (mb && mc) ? '' : 'none';
    });
}
</script>
