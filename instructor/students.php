<?php
/**
 * SEAIT NSTP - Instructor App: Student List (§4.4)
 * - List/search/filter of the instructor's students (by block) as tappable list cards.
 * - Tapping a student's name opens their profile + account info
 *   (full name, ID number, block, username, password status/default, course, attendance and activity summary).
 * - Share action via Web Share API (navigator.share) with fallbacks: copy to clipboard, SMS link, and printable/QR credential card.
 * - Edit student, reset password to `password123`, and remove from block.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$selectedBlockId = isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0;
$blockIds = Auth::instructorBlockIds($uid);

$myBlocks = [];
$students = [];

if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM blocks WHERE id IN ($in) ORDER BY block_name ASC");
    $bStmt->execute($blockIds);
    $myBlocks = $bStmt->fetchAll();

    if ($selectedBlockId > 0 && in_array($selectedBlockId, $blockIds, true)) {
        $sStmt = $pdo->prepare("
            SELECT u.*, b.block_name, b.schedule AS block_schedule, c.code AS course_code, c.name AS course_name,
                   (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id AND a.status IN ('Present','Late')) AS present_count,
                   (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id) AS total_sessions
            FROM users u
            JOIN blocks b ON u.block_id = b.id
            LEFT JOIN courses c ON u.course_id = c.id
            WHERE u.role = 'student' AND u.block_id = ?
            ORDER BY u.full_name ASC
        ");
        $sStmt->execute([$selectedBlockId]);
        $students = $sStmt->fetchAll();
    } else {
        $selectedBlockId = 0;
        $sStmt = $pdo->prepare("
            SELECT u.*, b.block_name, b.schedule AS block_schedule, c.code AS course_code, c.name AS course_name,
                   (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id AND a.status IN ('Present','Late')) AS present_count,
                   (SELECT COUNT(*) FROM attendance a WHERE a.student_id = u.id) AS total_sessions
            FROM users u
            JOIN blocks b ON u.block_id = b.id
            LEFT JOIN courses c ON u.course_id = c.id
            WHERE u.role = 'student' AND u.block_id IN ($in)
            ORDER BY b.block_name ASC, u.full_name ASC
        ");
        $sStmt->execute($blockIds);
        $students = $sStmt->fetchAll();
    }
}

$selectedBlockName = '';
foreach ($myBlocks as $mb) {
    if ((int)$mb['id'] === $selectedBlockId) {
        $selectedBlockName = $mb['block_name'];
    }
}

$pageTitle = 'Student List';
$activeTab = 'management';
$activeSubTab = 'students';
$toolbarShowSearch = false;
$toolbarClass = 'students-toolbar';
$toolbarLeftHtml = '
    <div class="student-search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="tableSearchInput" placeholder="Search student name or ID..." autocomplete="off">
        <button type="button" class="search-clear-btn" id="searchClearBtn" onclick="clearStudentSearch()" aria-label="Clear Search">&times;</button>
    </div>
';
$toolbarRightHtml = '
    <div class="student-block-select-box">
        <i class="fa-solid fa-cubes select-icon"></i>
        <select id="blockFilter" onchange="filterStudentsByBlock(this.value)">
            <option value="0" ' . ($selectedBlockId === 0 ? 'selected' : '') . '>All My Blocks (' . count($myBlocks) . ')</option>
            ' . implode('', array_map(fn($b) => '<option value="' . (int)$b['id'] . '" ' . ($selectedBlockId === (int)$b['id'] ? 'selected' : '') . '>' . htmlspecialchars($b['block_name']) . ' (' . htmlspecialchars($b['component']) . ')</option>', $myBlocks)) . '
        </select>
        <i class="fa-solid fa-chevron-down select-chevron"></i>
    </div>
    <a href="' . BASE_URL . '/app/instructor/register_student.php" class="btn btn-primary btn-register-student">
        <i class="fa-solid fa-qrcode"></i> <span class="btn-label-text">Register<span class="btn-label-text-long"> Student</span></span>
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="card-container">
        <div class="card-header-block student-list-header">
            <div class="student-list-header-info">
                <h2 class="card-title-text"><i class="fa-solid fa-users"></i><span><?= $selectedBlockName ? htmlspecialchars($selectedBlockName) . ' Students' : 'My Enrolled Students' ?></span></h2>
                <span class="card-subtitle-text"><?= $selectedBlockName ? 'Enrolled students in ' . htmlspecialchars($selectedBlockName) : 'All students across your handled NSTP blocks' ?></span>
            </div>
            <span class="badge badge-purple student-list-count-badge" id="studentCountBadge"><?= count($students) ?> Student(s)</span>
        </div>

        <div style="padding:16px;" class="mobile-list-grid">
            <?php if (empty($students)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fa-solid fa-user-graduate"></i></div>
                    <h3>No Students in Your Blocks Yet</h3>
                    <p style="color:var(--text-muted);font-size:.86rem;">Tap Register Student to scan a SEAIT Student ID QR code and enroll students.</p>
                    <a href="<?= BASE_URL ?>/app/instructor/register_student.php" class="btn btn-primary">Scan Student ID</a>
                </div>
            <?php else: ?>
                <?php foreach ($students as $st): ?>
                    <div
                        class="mobile-list-card"
                        data-block="<?= htmlspecialchars($st['block_name']) ?>"
                        data-course="<?= htmlspecialchars($st['course_code'] ?? '') ?>"
                        data-status="<?= htmlspecialchars($st['status']) ?>"
                        onclick="openStudentProfileSheet(<?= (int)$st['id'] ?>)"
                    >
                        <div class="table-user-cell">
                            <div class="table-user-avatar" style="width:44px;height:44px;min-width:44px;font-size:1rem;">
                                <?= htmlspecialchars(strtoupper(substr($st['full_name'], 0, 1))) ?>
                            </div>
                            <div>
                                <div style="font-weight:700;font-size:.95rem;color:var(--text-main);"><?= htmlspecialchars($st['full_name']) ?></div>
                                <div style="font-size:.78rem;color:var(--text-muted);display:flex;gap:8px;flex-wrap:wrap;margin-top:2px;">
                                    <span style="color:var(--accent-cyan);font-weight:600;"><?= htmlspecialchars($st['student_id_number']) ?></span>
                                    <span>&bull; @<?= htmlspecialchars($st['username']) ?></span>
                                    <span>&bull; <?= htmlspecialchars($st['course_code'] ?: 'BSIT') ?></span>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                            <span class="badge badge-purple"><?= htmlspecialchars($st['block_name']) ?></span>
                            <i class="fa-solid fa-chevron-right" style="color:var(--text-subtle);font-size:.8rem;margin-left:4px;"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Student Profile + Account Info + Share Credentials Modal (§4.4) -->
<div class="modal-backdrop" id="instructorStudentModal">
    <div class="modal-card modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-id-badge" style="color:var(--primary);margin-right:8px;"></i>Student Profile &amp; Account Credentials</h3>
            <button type="button" class="modal-close-btn" data-close-modal="instructorStudentModal">&times;</button>
        </div>
        <div class="modal-body" id="instStudentModalContent"></div>
        <div class="modal-footer modal-footer-grid-4">
            <button type="button" class="btn btn-warning btn-sm" onclick="resetCurrentStudentPassword()" title="Reset to password123">
                <i class="fa-solid fa-key"></i> Reset Pass
            </button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="openEditCurrentStudentModal()" title="Edit Student Record">
                <i class="fa-solid fa-pen"></i> Edit
            </button>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeCurrentStudentFromBlock()" title="Remove Student from this Block">
                <i class="fa-solid fa-user-minus"></i> Remove
            </button>
            <button type="button" class="btn btn-secondary btn-sm" data-close-modal="instructorStudentModal" title="Close Profile">
                <i class="fa-solid fa-xmark"></i> Close
            </button>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal-backdrop" id="editStudentModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-user-pen" style="color:var(--accent-amber);margin-right:8px;"></i>Edit Student Record</h3>
            <button type="button" class="modal-close-btn" data-close-modal="editStudentModal">&times;</button>
        </div>
        <form onsubmit="submitEditStudent(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="edit_student">
            <input type="hidden" name="id" id="editStuId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Student ID Number (Read-Only)</label>
                    <input type="text" id="editStuIdNum" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" id="editStuName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" id="editStuUsername" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Block *</label>
                    <select name="block_id" id="editStuBlock" class="form-control" required>
                        <?php foreach ($myBlocks as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['block_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editStuEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" id="editStuPhone" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="editStudentModal">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let activeStudentRecord = null;
let activeStudentTempPwd = 'password123';

function filterStudentsByBlock(bid) {
    if (bid && bid !== '0') {
        window.location.href = '?block_id=' + bid;
    } else {
        window.location.href = 'students.php';
    }
}

function clearStudentSearch() {
    const input = document.getElementById('tableSearchInput');
    const clearBtn = document.getElementById('searchClearBtn');
    if (input) {
        input.value = '';
        input.focus();
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (clearBtn) clearBtn.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
    // Keep count badge updated when filtering by search & manage clear button
    const searchInput = document.getElementById('tableSearchInput');
    const badge = document.getElementById('studentCountBadge');
    const clearBtn = document.getElementById('searchClearBtn');

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            if (clearBtn) {
                clearBtn.style.display = searchInput.value.trim() ? 'flex' : 'none';
            }
            if (badge) {
                setTimeout(() => {
                    const visible = document.querySelectorAll('.mobile-list-card:not([style*="display: none"]):not([style*="display:none"])').length;
                    badge.textContent = visible + ' Student(s)';
                }, 60);
            }
        });
    }
});

async function openStudentProfileSheet(studentId) {
    try {
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php?action=get_details&id=${studentId}`);
        const data = await res.json();
        if (!data.success) {
            showToast(data.message || 'Unable to load student', 'error');
            return;
        }

        const s = data.student;
        activeStudentRecord = s;
        const att = data.attendance || {};
        const act = data.activities || {};
        const qz = data.quizzes || {};
        const isDefaultPwd = Number(s.must_change_password) === 1;

        document.getElementById('instStudentModalContent').innerHTML = `
            <div style="display:flex;flex-direction:column;gap:14px;max-width:540px;margin:0 auto;">
                <!-- Profile Header Card -->
                <div style="display:flex;align-items:center;gap:14px;padding:14px;border-radius:16px;background:var(--bg-surface);border:1px solid var(--border-color);">
                    <div class="user-avatar" style="width:52px;height:52px;min-width:52px;font-size:1.3rem;background:var(--primary-gradient);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;">
                        ${escapeHtml((s.full_name || 'S').charAt(0).toUpperCase())}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:1.05rem;font-weight:800;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(s.full_name)}</div>
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:2px;">
                            <span class="badge badge-cyan" style="font-size:.72rem;">ID: ${escapeHtml(s.student_id_number)}</span>
                            <span class="badge badge-purple" style="font-size:.72rem;">${escapeHtml(s.block_name || 'NSTP')}</span>
                            <span style="font-size:.75rem;color:var(--text-muted);">${escapeHtml(s.course_code || 'BSIT')}</span>
                        </div>
                    </div>
                </div>

                <!-- Account Credentials Card -->
                <div style="padding:14px;border-radius:16px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;gap:10px;font-size:.85rem;">
                    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:var(--text-subtle);letter-spacing:.5px;">Account Credentials</div>
                    
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;border-bottom:1px solid var(--border-light);">
                        <span style="color:var(--text-muted);">Username</span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <strong style="color:var(--primary);font-size:.9rem;">@${escapeHtml(s.username)}</strong>
                            <button type="button" class="btn-icon" style="width:26px;height:26px;" onclick="copySingleText('@${escapeHtml(s.username)}', 'Username')" title="Copy Username"><i class="fa-solid fa-copy" style="font-size:11px;"></i></button>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;border-bottom:1px solid var(--border-light);">
                        <span style="color:var(--text-muted);">Default Password</span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <code style="background:var(--bg-card);padding:2px 8px;border-radius:6px;font-size:.85rem;border:1px solid var(--border-color);">password123</code>
                            <button type="button" class="btn-icon" style="width:26px;height:26px;" onclick="copySingleText('password123', 'Password')" title="Copy Password"><i class="fa-solid fa-copy" style="font-size:11px;"></i></button>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;border-bottom:1px solid var(--border-light);">
                        <span style="color:var(--text-muted);">Password Status</span>
                        <span class="badge ${isDefaultPwd ? 'badge-pending' : 'badge-active'}">${isDefaultPwd ? 'Default (Needs Change)' : 'Changed by Student'}</span>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="color:var(--text-muted);">Schedule</span>
                        <span style="color:var(--text-main);font-weight:600;">${escapeHtml(s.block_schedule || 'TBA')}</span>
                    </div>
                </div>

                <!-- Centered QR Verification Pass -->
                <div style="padding:14px;border-radius:16px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:8px;">
                    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:var(--text-subtle);letter-spacing:.5px;">Student QR Verification Pass</div>
                    <div id="studentCredQrBox" style="width:144px;height:144px;padding:8px;background:#ffffff;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,0.15);display:flex;align-items:center;justify-content:center;"></div>
                    <div style="font-size:.74rem;color:var(--text-muted);">Scan with instructor mobile camera or QR reader</div>
                </div>

                <!-- 3 Performance Squares -->
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;">
                    <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                        <div style="font-size:1.1rem;font-weight:800;color:var(--accent-emerald);">${Number(att.present_count || 0)}/${Number(att.total_sessions || 0)}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px;">Attendance</div>
                    </div>
                    <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                        <div style="font-size:1.1rem;font-weight:800;color:var(--accent-cyan);">${Number(act.submitted_count || 0)}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px;">Activities</div>
                    </div>
                    <div style="padding:10px 6px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                        <div style="font-size:1.1rem;font-weight:800;color:var(--accent-purple);">${Number(qz.attempts_count || 0)}</div>
                        <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px;">Quizzes</div>
                    </div>
                </div>

                <!-- Action Buttons Row -->
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:2px;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="copyCurrentStudentCredentials()" style="display:flex;align-items:center;justify-content:center;gap:6px;">
                        <i class="fa-solid fa-copy"></i> Copy All
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="shareCurrentStudentCredentials()" style="display:flex;align-items:center;justify-content:center;gap:6px;">
                        <i class="fa-solid fa-share-nodes"></i> Share
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()" style="display:flex;align-items:center;justify-content:center;gap:6px;">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
        `;

        openModal('instructorStudentModal');

        setTimeout(() => {
            const qrContainer = document.getElementById('studentCredQrBox');
            if (qrContainer && typeof QRCode !== 'undefined') {
                qrContainer.innerHTML = '';
                new QRCode(qrContainer, {
                    text: s.student_id_number || s.username,
                    width: 128,
                    height: 128,
                    colorDark: '#141414',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                const qrCanvas = qrContainer.querySelector('canvas');
                if (qrCanvas) {
                    qrCanvas.style.display = 'block';
                    qrContainer.querySelectorAll('img').forEach(img => img.remove());
                }
            }
        }, 80);
    } catch (err) {
        showToast('Error opening student profile: ' + err.message, 'error');
    }
}

function copySingleText(text, label) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            showToast(`${label} copied to clipboard!`, 'success');
        });
    } else {
        showToast(`${label}: ${text}`, 'info');
    }
}

function getShareMessageForStudent(s) {
    return `SEAIT NSTP Account Credentials\nName: ${s.full_name}\nStudent ID: ${s.student_id_number}\nBlock: ${s.block_name || 'NSTP'}\nUsername: ${s.username}\nTemporary Password: password123\nPortal URL: ${window.location.origin}${window.SEAIT_BASE_URL}/login.php`;
}

async function shareCurrentStudentCredentials() {
    if (!activeStudentRecord) return;
    const text = getShareMessageForStudent(activeStudentRecord);
    if (navigator.share) {
        try {
            await navigator.share({
                title: `SEAIT NSTP Account — ${activeStudentRecord.full_name}`,
                text: text
            });
            showToast('Shared via Web Share API!', 'success');
            return;
        } catch (e) {}
    }
    copyCurrentStudentCredentials();
}

function copyCurrentStudentCredentials() {
    if (!activeStudentRecord) return;
    const text = getShareMessageForStudent(activeStudentRecord);
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Account credentials copied to clipboard!', 'success');
        });
    } else {
        showToast('Credentials ready to copy', 'info');
    }
}

function openEditCurrentStudentModal() {
    if (!activeStudentRecord) return;
    closeModal('instructorStudentModal');
    document.getElementById('editStuId').value = activeStudentRecord.id;
    document.getElementById('editStuIdNum').value = activeStudentRecord.student_id_number || '';
    document.getElementById('editStuName').value = activeStudentRecord.full_name || '';
    document.getElementById('editStuUsername').value = activeStudentRecord.username || '';
    document.getElementById('editStuBlock').value = activeStudentRecord.block_id || '';
    document.getElementById('editStuEmail').value = activeStudentRecord.email || '';
    document.getElementById('editStuPhone').value = activeStudentRecord.phone || '';
    openModal('editStudentModal');
}

async function submitEditStudent(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('editStudentModal');
        setTimeout(() => location.reload(), 450);
    } else {
        showToast(data.message || 'Error updating student', 'error');
    }
}

async function resetCurrentStudentPassword() {
    if (!activeStudentRecord) return;
    if (!confirm(`Reset password for ${activeStudentRecord.full_name} to default 'password123'?`)) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'reset_password');
    fd.append('id', activeStudentRecord.id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        openStudentProfileSheet(activeStudentRecord.id);
    } else {
        showToast(data.message || 'Reset failed', 'error');
    }
}

async function removeCurrentStudentFromBlock() {
    if (!activeStudentRecord) return;
    if (!confirm(`Remove ${activeStudentRecord.full_name} from block ${activeStudentRecord.block_name}?`)) return;
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'remove_from_block');
    fd.append('id', activeStudentRecord.id);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/students.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        closeModal('instructorStudentModal');
        setTimeout(() => location.reload(), 450);
    }
}
</script>
