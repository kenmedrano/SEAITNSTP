<?php
/**
 * SEAIT NSTP - Admin Management: Add Instructor (dedicated page / tab)
 * Full-page replacement for the old "Add Instructor" modal.
 * - Full name, auto-generated (but editable) username, visible password
 * - Optional email & phone
 * - Live account preview so the admin can read the credentials before saving
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();

$existingUsernames = $pdo->query("SELECT username FROM users ORDER BY username ASC")->fetchAll(PDO::FETCH_COLUMN);
$instructorTotal = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn();

$pageTitle = 'Add Instructor';
$activeTab = 'management';
$activeSubTab = 'instructor_add';
$toolbarShowSearch = false;
$toolbarLeftHtml = '
    <a href="' . BASE_URL . '/admin/instructors.php" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Instructors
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
                <h2 class="card-title-text"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>Add New Instructor</h2>
                <span class="card-subtitle-text">Create a faculty account — username is generated from the full name and can still be edited</span>
            </div>
            <span class="badge badge-cyan"><?= $instructorTotal ?> Instructor(s) on record</span>
        </div>

        <form onsubmit="submitAddInstructorPage(event)" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
            <input type="hidden" name="action" value="add">

            <div class="form-page-grid">
                <!-- ---------- Form fields ---------- -->
                <div style="display:flex;flex-direction:column;gap:16px;min-width:0;">
                    <div class="form-group">
                        <label class="form-label" for="addInstFullName">Full Name *</label>
                        <input type="text" name="full_name" id="addInstFullName" class="form-control" placeholder="e.g. Prof. Juan D. Dela Cruz" oninput="onAddInstNameInput()" required>
                        <small style="display:block;margin-top:5px;font-size:.74rem;color:var(--text-muted);">Titles (Prof., Dr., Engr.) and suffixes (Jr., III) are ignored when the username is generated.</small>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label" for="addInstUsername">Username *</label>
                            <input type="text" name="username" id="addInstUsername" class="form-control" placeholder="e.g. juan.delacruz" oninput="onAddInstUsernameInput()" required>
                            <small style="display:block;margin-top:5px;font-size:.74rem;color:var(--text-muted);">Auto-generated from the full name (e.g. gina.reyes) — you can still edit it.</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="addInstPassword">Password *</label>
                            <input type="text" name="password" id="addInstPassword" class="form-control" value="instructor123" minlength="6" autocomplete="off" autocapitalize="off" spellcheck="false" oninput="refreshAddInstPreview()" required>
                            <small style="display:block;margin-top:5px;font-size:.74rem;color:var(--text-muted);">Shown in plain text so you can read and share it. Saved hashed — it cannot be viewed again later.</small>
                        </div>
                    </div>


                    <div style="padding:12px 16px;border-radius:12px;background:var(--primary-light);border:1px solid var(--border-color);font-size:.82rem;color:var(--text-muted);line-height:1.55;">
                        <i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:6px;"></i>
                        Blocks are assigned after the account exists — open <a href="<?= BASE_URL ?>/admin/blocks.php" style="color:var(--primary);font-weight:700;">Blocks</a> to attach this instructor to a block and set its schedule.
                    </div>
                </div>

                <!-- ---------- Live account preview ---------- -->
                <aside class="form-page-aside">
                    <div class="preview-card">
                        <div class="preview-card-title"><i class="fa-solid fa-id-card"></i> Account Preview</div>

                        <div class="preview-identity">
                            <div class="preview-avatar" id="addInstPreviewAvatar">I</div>
                            <div style="min-width:0;">
                                <div class="preview-name" id="addInstPreviewName">New Instructor</div>
                                <div class="preview-username" id="addInstPreviewUsername">@username</div>
                            </div>
                        </div>

                        <div class="preview-divider"></div>

                        <div class="preview-row">
                            <span class="preview-row-label">Role</span>
                            <span class="badge badge-cwts">Instructor</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Username</span>
                            <span class="preview-value" id="addInstPreviewUsernameValue">—</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Password</span>
                            <span class="preview-value preview-mono" id="addInstPreviewPassword">instructor123</span>
                        </div>
                        <div class="preview-row">
                            <span class="preview-row-label">Status</span>
                            <span class="badge badge-active">Active</span>
                        </div>

                        <div class="preview-note">
                            <i class="fa-solid fa-lock"></i>
                            The password is stored hashed as soon as you save, so copy it now if you need to hand it to the instructor.
                        </div>
                    </div>
                </aside>
            </div>

            <div class="form-page-actions">
                <a href="<?= BASE_URL ?>/admin/instructors.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Instructor</button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const EXISTING_USERNAMES = <?= json_encode(array_values($existingUsernames)) ?>;

const INST_NAME_TITLES = ['prof', 'professor', 'dr', 'mr', 'mrs', 'ms', 'miss', 'engr', 'sir', 'maam', 'atty'];
const INST_NAME_SUFFIXES = ['jr', 'sr', 'ii', 'iii', 'iv', 'v'];
const takenUsernames = new Set(EXISTING_USERNAMES.map(u => String(u).toLowerCase()));
let addInstUsernameEdited = false;

function generateInstructorUsername(fullName) {
    const tokens = String(fullName || '')
        .toLowerCase()
        .replace(/[^a-z\s]/g, ' ')
        .split(/\s+/)
        .filter(t => t && !INST_NAME_TITLES.includes(t));

    while (tokens.length > 1 && INST_NAME_SUFFIXES.includes(tokens[tokens.length - 1])) {
        tokens.pop();
    }

    // A single-letter middle initial marks where the first name ends, so compound
    // surnames like "Dela Cruz" stay together (juan.delacruz).
    const middleInitialIndex = tokens.findIndex((t, i) => i > 0 && i < tokens.length - 1 && t.length === 1);
    const parts = tokens.filter(t => t.length > 1);
    if (parts.length === 0) return '';
    if (parts.length === 1) return parts[0];

    const surname = middleInitialIndex > 0
        ? tokens.slice(middleInitialIndex + 1).join('')
        : parts[parts.length - 1];
    return `${parts[0]}.${surname}`;
}

function makeInstructorUsernameUnique(base) {
    if (!base) return '';
    if (!takenUsernames.has(base)) return base;
    let n = 2;
    while (takenUsernames.has(`${base}${n}`)) n++;
    return `${base}${n}`;
}

function onAddInstNameInput() {
    const fullName = document.getElementById('addInstFullName')?.value || '';
    const usernameInput = document.getElementById('addInstUsername');
    if (!addInstUsernameEdited && usernameInput) {
        usernameInput.value = makeInstructorUsernameUnique(generateInstructorUsername(fullName));
    }
    refreshAddInstPreview();
}

function onAddInstUsernameInput() {
    const input = document.getElementById('addInstUsername');
    addInstUsernameEdited = !!(input && input.value.trim() !== '');
    refreshAddInstPreview();
}

function refreshAddInstPreview() {
    const fullName = (document.getElementById('addInstFullName')?.value || '').trim();
    const username = (document.getElementById('addInstUsername')?.value || '').trim();
    const password = document.getElementById('addInstPassword')?.value || '';

    const nameEl = document.getElementById('addInstPreviewName');
    if (nameEl) nameEl.textContent = fullName || 'New Instructor';

    const avatarEl = document.getElementById('addInstPreviewAvatar');
    if (avatarEl) avatarEl.textContent = fullName ? fullName.charAt(0).toUpperCase() : 'I';

    const handle = username ? `@${username}` : '@username';
    const usernameEl = document.getElementById('addInstPreviewUsername');
    if (usernameEl) usernameEl.textContent = handle;

    const usernameValueEl = document.getElementById('addInstPreviewUsernameValue');
    if (usernameValueEl) usernameValueEl.textContent = username || '—';

    const passwordEl = document.getElementById('addInstPreviewPassword');
    if (passwordEl) passwordEl.textContent = password || '—';
}

async function submitAddInstructorPage(e) {
    e.preventDefault();
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');

    const fullName = (document.getElementById('addInstFullName')?.value || '').trim();
    const username = (document.getElementById('addInstUsername')?.value || '').trim();
    const password = document.getElementById('addInstPassword')?.value || '';

    if (!fullName || !username || !password) {
        showToast('Full name, username, and password are required.', 'error');
        return;
    }
    if (password.length < 6) {
        showToast('Password must be at least 6 characters.', 'error');
        return;
    }

    if (submitBtn) submitBtn.disabled = true;
    try {
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/instructors.php`, { method: 'POST', body: new FormData(form) });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => { window.location.href = `${window.SEAIT_BASE_URL}/admin/instructors.php`; }, 900);
            return;
        }
        showToast(data.message || 'Failed to add instructor', 'error');
    } catch (err) {
        showToast('Network error. Please try again.', 'error');
    }
    if (submitBtn) submitBtn.disabled = false;
}

document.addEventListener('DOMContentLoaded', () => {
    refreshAddInstPreview();
    document.getElementById('addInstFullName')?.focus();
});
</script>
