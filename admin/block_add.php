<?php
/**
 * SEAIT NSTP - Admin Management: Add Block (dedicated page / tab)
 * Full-page replacement for the old "Add Block" modal.
 * - Course + block number auto-name the block (BSIT-01) and reject duplicates
 * - Day dropdown + start/end time compose the schedule
 * - Blocks a schedule that repeats or overlaps another block of the same instructor
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$courses = $pdo->query("SELECT * FROM courses ORDER BY code ASC")->fetchAll();
$instructors = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'instructor' AND status = 'active' ORDER BY full_name ASC")->fetchAll();
$blocks = $pdo->query("
    SELECT id, block_name, course_id, block_number, component, instructor_id, schedule
    FROM blocks
    ORDER BY block_name ASC
")->fetchAll();

$pageTitle = 'Add Block';
$activeTab = 'management';
$activeSubTab = 'block_add';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <a href="' . BASE_URL . '/admin/blocks.php" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Blocks
    </a>
';
$toolbarRightHtml = '';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block">
            <div>
                <h2 class="card-title-text"><i class="fa-solid fa-plus-circle" style="color:var(--primary);margin-right:8px;"></i>Add New Block</h2>
                <span class="card-subtitle-text">Course blocks are auto-named (e.g. BSIT-01) from the course and block number</span>
            </div>
            <span class="badge badge-active"><?= count($blocks) ?> Block(s) on record</span>
        </div>

        <form onsubmit="submitAddBlockPage(event)" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="schedule" id="addBlockSchedInput" value="TBA">

            <div class="form-page-grid">
                <!-- ---------- Form fields ---------- -->
                <div style="display:flex;flex-direction:column;gap:16px;min-width:0;">
                    <div style="display:grid;grid-template-columns:minmax(0,1fr) 150px;gap:12px;">
                        <div class="form-group">
                            <label class="form-label" for="addBlockCourseSelect">Course *</label>
                            <select name="course_id" id="addBlockCourseSelect" class="form-control" onchange="onAddBlockCourseChange()" required>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" data-code="<?= htmlspecialchars($c['code']) ?>" data-name="<?= htmlspecialchars($c['name']) ?>" data-comp="<?= htmlspecialchars($c['component_default']) ?>">
                                        <?= htmlspecialchars($c['code']) ?> — <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="addBlockNumInput">Block Number *</label>
                            <input type="text" name="block_number" id="addBlockNumInput" class="form-control" value="01" placeholder="e.g. 01" oninput="updateAddBlockPreview()" required>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="addBlockCompSelect">NSTP Component</label>
                            <select name="component" id="addBlockCompSelect" class="form-control" onchange="updateAddBlockPreview()">
                                <option value="CWTS">CWTS</option>
                                <option value="LTS">LTS</option>
                                <option value="ROTC">ROTC</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="addBlockInstSelect">Assign Instructor <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
                            <select name="instructor_id" id="addBlockInstSelect" class="form-control" onchange="updateAddBlockPreview()">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($instructors as $inst): ?>
                                    <option value="<?= (int)$inst['id'] ?>"><?= htmlspecialchars($inst['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Schedule <span style="font-weight:400;color:var(--text-muted);">(pick the day and set the time)</span></label>
                        <div style="display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:12px;">
                            <div>
                                <select id="addBlockDaySelect" class="form-control" title="Block schedule day" onchange="updateAddBlockSchedule()">
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday" selected>Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                                <small style="display:block;margin-top:5px;font-size:.72rem;color:var(--text-muted);">Day</small>
                            </div>
                            <div>
                                <input type="time" id="addBlockStartInput" class="form-control" value="08:00" title="Start time" onchange="updateAddBlockSchedule()">
                                <small style="display:block;margin-top:5px;font-size:.72rem;color:var(--text-muted);">Start time</small>
                            </div>
                            <div>
                                <input type="time" id="addBlockEndInput" class="form-control" value="11:00" title="End time" onchange="updateAddBlockSchedule()">
                                <small style="display:block;margin-top:5px;font-size:.72rem;color:var(--text-muted);">End time</small>
                            </div>
                        </div>
                    </div>

                    <div id="addBlockValidationAlert" style="display:none;padding:11px 15px;border-radius:12px;background:rgba(239,68,68,0.14);border:1px solid rgba(239,68,68,0.35);color:#EF4444;font-size:.82rem;font-weight:600;line-height:1.5;"></div>
                </div>

                <!-- ---------- Live block preview ---------- -->
                <aside class="form-page-aside">
                    <div class="preview-card">
                        <div class="preview-card-title"><i class="fa-solid fa-cubes"></i> Block Preview</div>

                        <div style="text-align:center;padding:6px 0 4px;">
                            <div class="preview-block-name" id="addBlockNamePreview">BSIT-01</div>
                            <div style="font-size:.76rem;color:var(--text-muted);margin-top:4px;">Auto-generated block name</div>
                        </div>

                        <div class="preview-divider"></div>

                        <div class="preview-row">
                            <span class="preview-row-label">Course</span>
                            <span class="preview-value" id="addBlockPreviewCourse">—</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Component</span>
                            <span id="addBlockPreviewComponent"><span class="badge badge-cwts">CWTS</span></span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Instructor</span>
                            <span class="preview-value" id="addBlockPreviewInstructor">Unassigned</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Schedule</span>
                            <span class="preview-value" id="addBlockSchedulePreview">TBA</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Students</span>
                            <span class="preview-value">0 enrolled</span>
                        </div>

                        <div class="preview-note">
                            <i class="fa-solid fa-users"></i>
                            Students enroll into this block later — the roster stays empty until then.
                        </div>
                    </div>
                </aside>
            </div>

            <div class="form-page-actions">
                <a href="<?= BASE_URL ?>/admin/blocks.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Block</button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const BLOCKS_DATA = <?= json_encode(array_map(fn($b) => [
    'id' => (int)$b['id'],
    'block_name' => $b['block_name'],
    'course_id' => (int)$b['course_id'],
    'block_number' => $b['block_number'],
    'component' => $b['component'],
    'instructor_id' => $b['instructor_id'] ? (int)$b['instructor_id'] : '',
    'schedule' => $b['schedule']
], $blocks)) ?>;

const WEEKDAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

function padTwo(value) {
    return String(value).padStart(2, '0');
}

function formatTime12(value) {
    if (!value) return '';
    const [hStr, mStr] = value.split(':');
    let hours = parseInt(hStr, 10);
    if (isNaN(hours)) return '';
    const suffix = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    return `${padTwo(hours)}:${mStr} ${suffix}`;
}

/* Reads "Saturday · 08:00 AM - 11:00 AM" (and older date-based schedule strings)
   into a comparable { day, start, end } slot, where start/end are minutes. */
function parseScheduleSlot(schedule) {
    const text = String(schedule || '');
    let day = '';
    const dayMatch = text.match(/\b(sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tues|tue|wed|thurs|thur|thu|fri|sat)\b/i);
    if (dayMatch) {
        const key = dayMatch[1].toLowerCase().slice(0, 3);
        day = WEEKDAY_NAMES.find(d => d.toLowerCase().slice(0, 3) === key) || '';
    }

    const times = [];
    const timeRe = /(\d{1,2}):(\d{2})\s*([ap])m/gi;
    let m;
    while ((m = timeRe.exec(text)) !== null) {
        let hours = parseInt(m[1], 10) % 12;
        if (m[3].toLowerCase() === 'p') hours += 12;
        times.push((hours * 60) + parseInt(m[2], 10));
    }

    return { day, start: times.length > 0 ? times[0] : null, end: times.length > 1 ? times[1] : null };
}

function schedulesOverlap(a, b) {
    if (!a.day || !b.day || a.day !== b.day) return false;
    if (a.start === null || b.start === null) return false;
    const aEnd = a.end === null ? a.start + 1 : a.end;
    const bEnd = b.end === null ? b.start + 1 : b.end;
    return a.start < bEnd && b.start < aEnd;
}

function composeAddBlockSchedule() {
    const dayVal = document.getElementById('addBlockDaySelect')?.value || '';
    const startVal = document.getElementById('addBlockStartInput')?.value || '';
    const endVal = document.getElementById('addBlockEndInput')?.value || '';

    let text = dayVal;
    if (startVal && endVal) {
        text += `${text ? ' \u00b7 ' : ''}${formatTime12(startVal)} - ${formatTime12(endVal)}`;
    } else if (startVal) {
        text += `${text ? ' \u00b7 ' : ''}${formatTime12(startVal)}`;
    }
    return text || 'TBA';
}

function updateAddBlockSchedule() {
    const schedule = composeAddBlockSchedule();
    const hidden = document.getElementById('addBlockSchedInput');
    if (hidden) hidden.value = schedule;
    const preview = document.getElementById('addBlockSchedulePreview');
    if (preview) preview.textContent = schedule;
    updateAddBlockPreview();
    return schedule;
}

function getNextAvailableBlockNumberForCourse(courseId) {
    const courseBlocks = BLOCKS_DATA.filter(b => Number(b.course_id) === Number(courseId));
    const usedNums = new Set();
    courseBlocks.forEach(b => {
        const n = parseInt(String(b.block_number), 10);
        if (!isNaN(n) && n > 0) usedNums.add(n);
    });
    let candidate = 1;
    while (usedNums.has(candidate)) {
        candidate++;
    }
    return String(candidate).padStart(2, '0');
}

function onAddBlockCourseChange() {
    const sel = document.getElementById('addBlockCourseSelect');
    const opt = sel.options[sel.selectedIndex];
    const courseId = sel.value;
    const comp = opt ? opt.getAttribute('data-comp') : 'CWTS';
    if (comp) {
        const compSel = document.getElementById('addBlockCompSelect');
        if (compSel) compSel.value = comp;
    }
    const numInput = document.getElementById('addBlockNumInput');
    if (numInput) numInput.value = getNextAvailableBlockNumberForCourse(courseId);
    updateAddBlockPreview();
}

function updateAddBlockPreview() {
    const sel = document.getElementById('addBlockCourseSelect');
    const opt = sel.options[sel.selectedIndex];
    const courseId = Number(sel.value);
    const code = opt ? opt.getAttribute('data-code') : 'BSIT';
    const numInput = document.getElementById('addBlockNumInput');
    const rawNum = (numInput?.value || '01').trim() || '01';
    const padded = /^\d+$/.test(rawNum) ? String(parseInt(rawNum, 10)).padStart(2, '0') : rawNum.toUpperCase();
    const blockName = `${code}-${padded}`;
    document.getElementById('addBlockNamePreview').textContent = blockName;

    // ---- Aside preview ----
    const coursePreview = document.getElementById('addBlockPreviewCourse');
    if (coursePreview) {
        const courseName = opt ? opt.getAttribute('data-name') : '';
        coursePreview.textContent = courseName ? `${code} — ${courseName}` : code;
    }

    const compSel = document.getElementById('addBlockCompSelect');
    const comp = compSel ? compSel.value : 'CWTS';
    const compPreview = document.getElementById('addBlockPreviewComponent');
    if (compPreview) {
        const badgeClass = comp === 'ROTC' ? 'badge-rotc' : (comp === 'LTS' ? 'badge-lts' : 'badge-cwts');
        compPreview.innerHTML = `<span class="badge ${badgeClass}">${escapeHtml(comp)}</span>`;
    }

    const instSel = document.getElementById('addBlockInstSelect');
    const instId = Number(instSel?.value || 0);
    const instPreview = document.getElementById('addBlockPreviewInstructor');
    if (instPreview) {
        const instName = instId > 0 ? (instSel.options[instSel.selectedIndex]?.textContent || '').trim() : '';
        instPreview.textContent = instName || 'Unassigned';
    }

    const alertBox = document.getElementById('addBlockValidationAlert');
    if (!alertBox) return true;

    // 1. Check duplicate block number per course
    const dupBlock = BLOCKS_DATA.find(b =>
        Number(b.course_id) === courseId &&
        (String(b.block_number).toUpperCase() === padded ||
         (/^\d+$/.test(rawNum) && /^\d+$/.test(String(b.block_number)) && parseInt(rawNum, 10) === parseInt(String(b.block_number), 10)) ||
         String(b.block_name).toUpperCase() === blockName.toUpperCase())
    );
    if (dupBlock) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> Duplicate Block Number: <strong>${escapeHtml(dupBlock.block_name)}</strong> already exists for ${escapeHtml(code)}. Try Block #<strong>${getNextAvailableBlockNumberForCourse(courseId)}</strong>.`;
        return false;
    }

    // 2. Reject a schedule that repeats (or overlaps) another block of the same instructor
    const schedText = document.getElementById('addBlockSchedInput')?.value || '';
    const sched = schedText.trim().replace(/\s+/g, ' ').toLowerCase();
    if (instId > 0 && sched !== '' && sched !== 'tba') {
        const newSlot = parseScheduleSlot(schedText);
        const dupSched = BLOCKS_DATA.find(b => {
            if (Number(b.instructor_id) !== instId) return false;
            const existing = String(b.schedule || '');
            if (existing.trim().replace(/\s+/g, ' ').toLowerCase() === sched) return true;
            return schedulesOverlap(newSlot, parseScheduleSlot(existing));
        });
        if (dupSched) {
            alertBox.style.display = 'block';
            alertBox.innerHTML = `<i class="fa-solid fa-clock"></i> Schedule Conflict: Assigned instructor already handles <strong>${escapeHtml(dupSched.block_name)}</strong> at <strong>${escapeHtml(dupSched.schedule)}</strong>. Pick another day or time.`;
            return false;
        }
    }

    alertBox.style.display = 'none';
    alertBox.innerHTML = '';
    return true;
}

async function submitAddBlockPage(e) {
    e.preventDefault();
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');

    updateAddBlockSchedule();

    const startVal = document.getElementById('addBlockStartInput')?.value || '';
    const endVal = document.getElementById('addBlockEndInput')?.value || '';
    if (startVal && endVal && endVal <= startVal) {
        showToast('End time must be later than the start time.', 'error');
        return;
    }
    if (!updateAddBlockPreview()) {
        showToast('Please resolve the duplicate block number or schedule conflict first.', 'error');
        return;
    }

    if (submitBtn) submitBtn.disabled = true;
    try {
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/blocks.php`, { method: 'POST', body: new FormData(form) });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => { window.location.href = `${window.SEAIT_BASE_URL}/admin/blocks.php`; }, 900);
            return;
        }
        showToast(data.message || 'Error creating block', 'error');
    } catch (err) {
        showToast('Network error. Please try again.', 'error');
    }
    if (submitBtn) submitBtn.disabled = false;
}

document.addEventListener('DOMContentLoaded', () => {
    onAddBlockCourseChange();
    updateAddBlockSchedule();
});
</script>
