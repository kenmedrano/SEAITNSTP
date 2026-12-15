<?php
/**
 * SEAIT NSTP - Instructor App: Register Student via QR Scan (§4.3)
 * Workflow:
 * 1. Tap "Scan Student ID" -> Full-screen camera scanner (html5-qrcode, rear camera, Cancel button),
 *    plus image file scan & manual entry fallback + HTTPS/LAN instructions.
 * 2. Parses QR content with trim + regex \b\d{4}-\d{4,5}\b (e.g. 2023-04337, Kent Ryan E. Medrano).
 *    Shows confirm card with detected ID number, rejects invalid/duplicate IDs ("Already registered").
 * 3. Registration form with ID number locked/read-only, Full name, Username,
 *    Password (pre-filled with default `password123`, editable, with show/hide toggle),
 *    and Block (dropdown limited to the instructor's blocks).
 * 4. Save -> creates student account (role=student, hashed password, must_change_password=1)
 *    and shows success state with "Share credentials" button (Web Share API + Clipboard + SMS + QR Card).
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('instructor');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$blockIds = Auth::instructorBlockIds($uid);
$myBlocks = [];
if (!empty($blockIds)) {
    $in = implode(',', array_fill(0, count($blockIds), '?'));
    $stmt = $pdo->prepare("
        SELECT b.*, c.code AS course_code, c.name AS course_name
        FROM blocks b
        LEFT JOIN courses c ON b.course_id = c.id
        WHERE b.id IN ($in)
        ORDER BY b.block_name ASC
    ");
    $stmt->execute($blockIds);
    $myBlocks = $stmt->fetchAll();
}

$pageTitle = 'Register Student';
$activeTab = 'management';
$activeSubTab = 'register_student';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <a href="' . BASE_URL . '/app/instructor/students.php" class="btn btn-secondary">
        <i class="fa-solid fa-users"></i> Student List
    </a>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="responsive-split-grid">
        <!-- Step 1: Scan Student ID Card -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-camera" style="color:var(--primary);margin-right:8px;"></i>Step 1: Scan SEAIT Student ID</h2>
                    <span class="card-subtitle-text">Point camera at the QR code on the official SEAIT Student ID card</span>
                </div>
                <span class="badge badge-cwts">Format: YYYY-NNNNN</span>
            </div>

            <div style="padding:18px;display:flex;flex-direction:column;gap:14px;">
                <div class="action-btn-grid-2">
                    <button type="button" class="btn btn-primary btn-lg" onclick="startFullscreenQrScanner()">
                        <i class="fa-solid fa-video"></i> Live Camera Scan
                    </button>
                    <label class="btn btn-secondary btn-lg" style="cursor:pointer;margin:0;">
                        <i class="fa-solid fa-camera"></i> Open Phone Camera
                        <input type="file" accept="image/*" capture="environment" style="display:none;" onchange="scanQrFromImageFile(this)">
                    </label>
                </div>

                

                <!-- Manual Entry Fallback -->
                <div style="padding-top:12px;border-top:1px solid var(--border-light);">
                    <label class="form-label">Manual Entry Fallback (if camera is unavailable)</label>
                    <div class="inline-input-btn-row">
                        <input type="text" id="manualStudentIdInput" class="form-control" placeholder="Enter ID" pattern="\d{4}-\d{4,5}">
                        <button type="button" class="btn btn-secondary" onclick="verifyDetectedStudentId(document.getElementById('manualStudentIdInput').value, false)">
                            <i class="fa-solid fa-check"></i> Verify ID
                        </button>
                    </div>
                </div>

                <!-- HTTPS / LAN Phone Camera Instructions -->
                <div style="padding:12px 14px;border-radius:12px;background:rgba(6,182,212,.1);border:1px solid rgba(6,182,212,.28);font-size:.76rem;color:var(--text-muted);line-height:1.5;">
                    <strong style="color:var(--accent-cyan);"><i class="fa-solid fa-mobile-screen-button"></i> Phone Camera &amp; HTTPS/LAN Note:</strong><br>
                    Mobile browsers require <code>https://</code> or <code>localhost</code> for live camera access. On XAMPP LAN, enable Apache SSL (<code>https://&lt;your-pc-ip&gt;/seait_nstp/</code>) or enable Chrome flag <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code>, or use the Manual Entry / Upload QR Image fallback.
                </div>
            </div>
        </div>

        <!-- Step 2 & 3: Confirm Detected ID + Registration Form / Success Share Card -->
        <div class="card-container">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-user-check" style="color:var(--accent-emerald);margin-right:8px;"></i>Step 2: Confirm ID &amp; Register Student</h2>
                    <span class="card-subtitle-text">Detected ID is locked once verified</span>
                </div>
            </div>

            <div style="padding:24px;">
                <!-- Empty Waiting State -->
                <div id="awaitingScanState" class="empty-state" style="padding:28px 16px;">
                    <div class="empty-state-icon"><i class="fa-solid fa-id-card-clip"></i></div>
                    <h3 style="font-size:1.05rem;">Waiting for Student ID Scan</h3>
                    <p style="font-size:.84rem;color:var(--text-muted);">Tap <strong>Scan Student ID</strong> or enter an ID number to verify and unlock the student registration form.</p>
                </div>

                <!-- Error / Duplicate Alert -->
                <div id="scanErrorAlert" style="display:none;padding:14px 16px;border-radius:14px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.4);color:#FCA5A5;font-size:.86rem;margin-bottom:16px;align-items:center;gap:10px;">
                    <i class="fa-solid fa-circle-exclamation" style="font-size:1.1rem;"></i>
                    <span id="scanErrorAlertText"></span>
                </div>

                <!-- Detected ID Confirm Banner + Registration Form -->
                <div id="registrationFormContainer" style="display:none;flex-direction:column;gap:18px;">
                    <!-- Confirm Card -->
                    <div style="padding:14px 18px;border-radius:16px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.38);display:flex;align-items:center;justify-content:space-between;gap:12px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div style="width:42px;height:42px;border-radius:12px;background:rgba(16,185,129,.22);color:#10B981;display:flex;align-items:center;justify-content:center;font-size:18px;">
                                <i class="fa-solid fa-check-circle"></i>
                            </div>
                            <div>
                                <div style="font-size:.75rem;color:#6EE7B7;font-weight:600;text-transform:uppercase;">Detected &amp; Verified SEAIT ID</div>
                                <div id="confirmedIdBadgeText" style="font-size:1.25rem;font-weight:900;color:#ffffff;letter-spacing:.5px;">2023-04337</div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="resetScanWorkflow()">
                            <i class="fa-solid fa-rotate-left"></i> Rescan
                        </button>
                    </div>

                    <form id="registerStudentForm" onsubmit="submitStudentRegistration(event)" style="display:flex;flex-direction:column;gap:14px;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::getCsrfToken()) ?>">
                        <input type="hidden" name="action" value="register_student">

                        <div class="form-group">
                            <label class="form-label"><i class="fa-solid fa-lock" style="color:var(--primary);margin-right:5px;"></i>Student ID Number (Locked / Read-Only)</label>
                            <input type="text" name="student_id_number" id="regStudentIdField" class="form-control" readonly required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" id="regFullNameField" class="form-control" placeholder="Enter Fullname" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" id="regUsernameField" class="form-control" placeholder="Enter Username" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Temporary Password * <span style="font-weight:400;color:var(--text-muted);">(Default: password123)</span></label>
                            <div style="position:relative;">
                                <input type="password" name="password" id="regPasswordField" class="form-control" value="password123" minlength="6" required style="padding-right:46px;">
                                <button type="button" onclick="toggleRegPassword()" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);width:34px;height:34px;padding:0;background:transparent;border:none;color:var(--text-muted);">
                                    <i class="fa-solid fa-eye" id="regPasswordEye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Assign to Your Block *</label>
                            <select name="block_id" id="regBlockField" class="form-control" required>
                                <?php foreach ($myBlocks as $b): ?>
                                    <option value="<?= (int)$b['id'] ?>">
                                        <?= htmlspecialchars($b['block_name']) ?> — <?= htmlspecialchars($b['course_name'] ?: $b['course_code']) ?> (<?= htmlspecialchars($b['component']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">
                            <i class="fa-solid fa-user-check"></i> Complete Student Registration
                        </button>
                    </form>
                </div>

                <!-- Step 4: Registration Success + Share Credentials Card -->
                <div id="registrationSuccessCard" style="display:none;flex-direction:column;gap:16px;">
                    <div style="padding:18px;border-radius:18px;background:rgba(16,185,129,.14);border:1px solid rgba(16,185,129,.4);text-align:center;">
                        <div style="width:52px;height:52px;border-radius:50%;background:#10B981;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:24px;margin-bottom:8px;">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h3 style="font-size:1.15rem;font-weight:800;color:var(--text-main);">Student Registered Successfully!</h3>
                        <p style="font-size:.82rem;color:var(--text-muted);">Share the login credentials below with the student. First login forces a password change.</p>
                    </div>

                    <div id="printableCredCard" style="padding:18px;border-radius:16px;background:var(--bg-surface);border:1px solid var(--border-color);display:flex;flex-direction:column;gap:8px;font-size:.86rem;">
                        <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Full Name:</span><strong id="credFullName"></strong></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Student ID:</span><strong id="credStudentId" style="color:var(--accent-cyan);"></strong></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Assigned Block:</span><strong id="credBlockName"></strong></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Username:</span><strong id="credUsername" style="color:var(--primary);"></strong></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Temporary Password:</span><strong id="credPassword" style="color:var(--accent-amber);"></strong></div>
                    </div>

                    <div class="action-btn-grid-2">
                        <button type="button" class="btn btn-primary" onclick="shareRegisteredCredentials()">
                            <i class="fa-solid fa-share-nodes"></i> Share Credentials
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="copyRegisteredCredentials()">
                            <i class="fa-solid fa-copy"></i> Copy Text
                        </button>
                        <a id="smsShareLink" href="#" class="btn btn-secondary">
                            <i class="fa-solid fa-comment-sms"></i> Send via SMS
                        </a>
                        <button type="button" class="btn btn-secondary" onclick="window.print()">
                            <i class="fa-solid fa-print"></i> Print Card
                        </button>
                    </div>

                    <button type="button" class="btn btn-secondary" onclick="resetScanWorkflow()" style="width:100%;">
                        <i class="fa-solid fa-qrcode"></i> Scan &amp; Register Another Student
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Full-Screen QR Scanner View (§1.12 & §4.3) -->
<div class="qr-scanner-fullscreen" id="qrScannerOverlay">
    <div class="qr-scanner-header">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <div class="brand-logo-wrap" style="width:36px;height:36px;min-width:36px;">
                <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="Logo" class="brand-logo-img">
            </div>
            <div style="min-width:0;">
                <div style="font-weight:800;font-size:.92rem;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Scan SEAIT Student ID</div>
                <div style="font-size:.72rem;color:#fca5a5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Align QR code inside the red frame</div>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm qr-scanner-close-btn" onclick="stopFullscreenQrScanner()">
            <i class="fa-solid fa-xmark"></i> Cancel
        </button>
    </div>

    <div class="qr-scan-frame-wrap">
        <div class="qr-scan-laser"></div>
        <div id="html5QrReader" style="width:100%;height:100%;"></div>
    </div>

    <div class="qr-scanner-controls">
        <div id="qrCameraStatusMsg" class="qr-camera-status-bar">Initializing phone rear camera...</div>
        <div class="qr-scanner-btn-grid">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.SeaitQrScanner?.switchCamera('qrCameraStatusMsg')">
                <i class="fa-solid fa-camera-rotate"></i> Flip Camera
            </button>
            <label class="btn btn-primary btn-sm" style="cursor:pointer;margin:0;">
                <i class="fa-solid fa-camera"></i> Phone Camera
                <input type="file" accept="image/*" capture="environment" style="display:none;" onchange="scanQrFromImageFile(this)">
            </label>
            <label class="btn btn-secondary btn-sm" style="cursor:pointer;margin:0;">
                <i class="fa-solid fa-image"></i> Gallery Photo
                <input type="file" accept="image/*" style="display:none;" onchange="scanQrFromImageFile(this)">
            </label>
            <button type="button" class="btn btn-secondary btn-sm" onclick="stopFullscreenQrScanner(); verifyDetectedStudentId('2023-04337', true);">
                <i class="fa-solid fa-bolt"></i> Sample ID
            </button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let lastRegisteredStudent = null;

function toggleRegPassword() {
    const inp = document.getElementById('regPasswordField');
    const icon = document.getElementById('regPasswordEye');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

async function startFullscreenQrScanner() {
    const overlay = document.getElementById('qrScannerOverlay');
    overlay.classList.add('show');
    if (window.SeaitQrScanner) {
        await window.SeaitQrScanner.startLiveCamera('html5QrReader', 'qrCameraStatusMsg', (decodedText) => {
            stopFullscreenQrScanner();
            verifyDetectedStudentId(decodedText, false);
        });
    }
}

async function stopFullscreenQrScanner() {
    const overlay = document.getElementById('qrScannerOverlay');
    overlay.classList.remove('show');
    if (window.SeaitQrScanner) {
        await window.SeaitQrScanner.stopLiveCamera();
    }
}

async function scanQrFromImageFile(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    showToast('Scanning QR code from photo...', 'info');
    try {
        await stopFullscreenQrScanner();
        const decodedText = await window.SeaitQrScanner.decodeQrFromImageFile(file);
        verifyDetectedStudentId(decodedText, false);
    } catch (err) {
        showToast('Could not detect QR in photo. Ensure the QR code is clear and centered.', 'error');
    } finally {
        input.value = '';
    }
}

async function verifyDetectedStudentId(rawScan, prefillSample) {
    const trimmed = (rawScan || '').trim();
    const match = trimmed.match(/\b(\d{4}-\d{4,5})\b/);
    const candidate = match ? match[1] : trimmed;

    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'verify_qr');
    fd.append('qr_content', candidate);

    const res = await fetch(`${window.SEAIT_BASE_URL}/api/register_student.php`, { method: 'POST', body: fd });
    const data = await res.json();

    const errBox = document.getElementById('scanErrorAlert');
    const errText = document.getElementById('scanErrorAlertText');

    if (!data.success) {
        errBox.style.display = 'flex';
        errText.textContent = data.message || 'Invalid or duplicate Student ID.';
        showToast(data.message || 'Invalid Student ID', 'error');
        return;
    }

    errBox.style.display = 'none';
    document.getElementById('awaitingScanState').style.display = 'none';
    document.getElementById('registrationSuccessCard').style.display = 'none';
    document.getElementById('registrationFormContainer').style.display = 'flex';

    document.getElementById('confirmedIdBadgeText').textContent = data.student_id_number;
    document.getElementById('regStudentIdField').value = data.student_id_number;
    document.getElementById('regFullNameField').value = prefillSample && data.suggested_name ? data.suggested_name : (data.suggested_name || '');
    document.getElementById('regUsernameField').value = data.suggested_username || '';
    document.getElementById('regPasswordField').value = 'password123';
    showToast(`Detected Student ID: ${data.student_id_number}`, 'success');
}

function resetScanWorkflow() {
    document.getElementById('scanErrorAlert').style.display = 'none';
    document.getElementById('registrationFormContainer').style.display = 'none';
    document.getElementById('registrationSuccessCard').style.display = 'none';
    document.getElementById('awaitingScanState').style.display = 'flex';
}

async function submitStudentRegistration(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/register_student.php`, { method: 'POST', body: fd });
    const data = await res.json();

    if (!data.success) {
        showToast(data.message || 'Registration failed', 'error');
        return;
    }

    lastRegisteredStudent = data.student;
    document.getElementById('registrationFormContainer').style.display = 'none';
    document.getElementById('registrationSuccessCard').style.display = 'flex';

    document.getElementById('credFullName').textContent = data.student.full_name;
    document.getElementById('credStudentId').textContent = data.student.student_id_number;
    document.getElementById('credBlockName').textContent = data.student.block_name;
    document.getElementById('credUsername').textContent = data.student.username;
    document.getElementById('credPassword').textContent = data.student.temp_password;

    const shareBody = formatCredentialsText(data.student);
    document.getElementById('smsShareLink').href = `sms:?body=${encodeURIComponent(shareBody)}`;

    showToast(data.message, 'success');
}

function formatCredentialsText(s) {
    return `SEAIT NSTP Portal Credentials\nName: ${s.full_name}\nStudent ID: ${s.student_id_number}\nBlock: ${s.block_name}\nUsername: ${s.username}\nTemporary Password: ${s.temp_password}\nLogin at: ${window.location.origin}${window.SEAIT_BASE_URL}/login.php`;
}

async function shareRegisteredCredentials() {
    if (!lastRegisteredStudent) return;
    const text = formatCredentialsText(lastRegisteredStudent);
    if (navigator.share) {
        try {
            await navigator.share({
                title: `SEAIT NSTP Credentials — ${lastRegisteredStudent.full_name}`,
                text: text
            });
            showToast('Credentials shared!', 'success');
            return;
        } catch (err) {}
    }
    copyRegisteredCredentials();
}

function copyRegisteredCredentials() {
    if (!lastRegisteredStudent) return;
    const text = formatCredentialsText(lastRegisteredStudent);
    navigator.clipboard.writeText(text).then(() => {
        showToast('Credentials copied to clipboard!', 'success');
    });
}
</script>
