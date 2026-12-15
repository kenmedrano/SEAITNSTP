<?php
/**
 * SEAIT NSTP - Student App: My QR Code & QR Information
 * Displays the student's official SEAIT ID-format QR code (21x21 Version-1 matrix inside
 * the signature SEAIT green border frame matching the physical ID card) and complete QR profile details.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

// Fetch complete student + course + block + instructor details
$stmt = $pdo->prepare("
    SELECT u.*,
           c.code AS course_code, c.name AS course_name,
           b.block_name, b.component, b.schedule AS block_schedule, b.room AS block_room,
           inst.full_name AS instructor_name,
           COALESCE(sp.year_level, u.year_level, '1st Year') AS year_level
    FROM users u
    LEFT JOIN courses c ON u.course_id = c.id
    LEFT JOIN blocks b ON u.block_id = b.id
    LEFT JOIN users inst ON b.instructor_id = inst.id
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$uid]);
$studentInfo = $stmt->fetch() ?: $user;

$qrPayloadValue = trim((string)($studentInfo['student_id_number'] ?: $studentInfo['username']));

$pageTitle = 'My Student QR Code';
$activeTab = 'qr_code';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <button type="button" class="btn btn-secondary" id="toolbarToggleQrInfoBtn" onclick="toggleStudentQrInfo()">
        <i class="fa-solid fa-eye"></i> Show QR Info
    </button>
    <button type="button" class="btn btn-secondary" onclick="downloadStudentQrImage()">
        <i class="fa-solid fa-download"></i> Save QR
    </button>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print ID
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content">
    <div class="responsive-split-grid qr-info-hidden" id="qrPageSplitGrid">
        <!-- Left Column: Official SEAIT Green-Framed 21x21 QR Code Card (Same Format as Physical ID Photo) -->
        <div class="card-container" id="qrMainPassCard" style="text-align:center;">
            <div class="card-header-block">
                <div style="text-align:left;">
                    <h2 class="card-title-text"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>Student QR Code (2&times;2)</h2>
                    <span class="card-subtitle-text">Present this QR code to your NSTP Instructor for instant attendance &amp; verification</span>
                </div>
                <span class="badge badge-active">Active ID</span>
            </div>

            <div style="padding:24px 18px;display:flex;flex-direction:column;align-items:center;gap:16px;">
                <!-- SEAIT Green-Bordered 2x2 QR Frame matching the physical ID card photo -->
                <div class="seait-id-qr-green-frame">
                    <div class="seait-id-qr-white-pad">
                        <div id="studentOfficialQrCanvas"></div>
                    </div>
                </div>

                <!-- 3 Inline Information Lines (Always Remain Shown) -->
                <div id="qrCardInlineInfo" style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <div style="font-size:1.22rem;font-weight:900;color:var(--text-main);letter-spacing:.8px;">
                        <?= htmlspecialchars($qrPayloadValue) ?>
                    </div>
                    <div style="font-size:.86rem;font-weight:700;color:var(--accent-emerald);">
                        <?= htmlspecialchars($studentInfo['full_name']) ?>
                    </div>
                    <div style="font-size:.76rem;color:var(--text-muted);">
                        <?= htmlspecialchars(($studentInfo['course_code'] ?: 'BSIT') . ' • ' . ($studentInfo['block_name'] ?: 'NSTP Block')) ?>
                    </div>
                </div>

                <div class="action-btn-grid-2" style="width:100%;max-width:320px;">
                    <button type="button" class="btn btn-primary btn-sm" id="toggleQrInfoBtn" onclick="toggleStudentQrInfo()">
                        <i class="fa-solid fa-eye"></i> Show Info
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="downloadStudentQrImage()">
                        <i class="fa-solid fa-download"></i> Save PNG
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Column: Complete QR Information & Embedded Metadata (Hidden by default until Show Info is clicked) -->
        <div class="card-container" id="qrInfoDetailsCard">
            <div class="card-header-block">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-circle-info" style="color:var(--accent-cyan);margin-right:8px;"></i>QR Code Information</h2>
                    <span class="card-subtitle-text">Data linked to your SEAIT NSTP QR Code</span>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleStudentQrInfo()">
                    <i class="fa-solid fa-eye-slash"></i> Hide Info
                </button>
            </div>

            <div style="padding:18px;display:flex;flex-direction:column;gap:10px;">
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-barcode"></i> QR Encoded Value</span>
                    <strong class="qr-info-val" style="color:var(--accent-emerald);font-family:monospace;font-size:.95rem;"><?= htmlspecialchars($qrPayloadValue) ?></strong>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-table-cells"></i> QR Format &amp; Size</span>
                    <span class="qr-info-val">2&times;2 (2in &times; 2in) &bull; SEAIT Standard ID (Version 1 &bull; 21&times;21 Matrix)</span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-user-graduate"></i> Student Name</span>
                    <strong class="qr-info-val"><?= htmlspecialchars($studentInfo['full_name']) ?></strong>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-id-card"></i> Student ID Number</span>
                    <strong class="qr-info-val" style="color:var(--accent-cyan);"><?= htmlspecialchars($studentInfo['student_id_number'] ?: 'N/A') ?></strong>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-at"></i> Portal Username</span>
                    <span class="qr-info-val">@<?= htmlspecialchars($studentInfo['username']) ?></span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-graduation-cap"></i> Course / Program</span>
                    <span class="qr-info-val"><?= htmlspecialchars(($studentInfo['course_code'] ?: 'BSIT') . ' — ' . ($studentInfo['course_name'] ?: 'Information Technology')) ?></span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-layer-group"></i> Year Level</span>
                    <span class="qr-info-val"><?= htmlspecialchars($studentInfo['year_level'] ?: '1st Year') ?></span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-cubes"></i> Assigned NSTP Block</span>
                    <span class="qr-info-val"><span class="badge badge-purple"><?= htmlspecialchars($studentInfo['block_name'] ?: 'Unassigned') ?></span></span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-regular fa-clock"></i> Schedule</span>
                    <span class="qr-info-val"><?= htmlspecialchars($studentInfo['block_schedule'] ?: 'TBA') ?></span>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-chalkboard-user"></i> NSTP Instructor</span>
                    <strong class="qr-info-val"><?= htmlspecialchars($studentInfo['instructor_name'] ?: 'TBA') ?></strong>
                </div>
                <div class="qr-info-row">
                    <span class="qr-info-label"><i class="fa-solid fa-shield-check"></i> Verification Status</span>
                    <span class="qr-info-val"><span class="badge badge-active"><?= htmlspecialchars(ucfirst($studentInfo['status'] ?: 'active')) ?></span></span>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Exact 2x2 (2in x 2in = 192px x 192px) SEAIT ID Card Green-Bordered 21x21 QR Styling */
.seait-id-qr-green-frame {
    width: 2in;
    height: 2in;
    min-width: 2in;
    min-height: 2in;
    max-width: 2in;
    max-height: 2in;
    aspect-ratio: 1 / 1;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(145deg, #629644 0%, #4e7d34 100%);
    padding: 12px;
    border-radius: 10px;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.25);
    transition: transform .2s ease;
}
.seait-id-qr-white-pad {
    width: 100%;
    height: 100%;
    box-sizing: border-box;
    background: #ffffff;
    padding: 10px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.22);
}
#studentOfficialQrCanvas {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
/* Prevent qrcode.min.js from showing both <canvas> and <img> simultaneously */
#studentOfficialQrCanvas img {
    display: none !important;
}
#studentOfficialQrCanvas canvas {
    width: 100% !important;
    height: 100% !important;
    display: block !important;
    image-rendering: pixelated;
    image-rendering: crisp-edges;
}
#qrPageSplitGrid.qr-info-hidden {
    grid-template-columns: minmax(0, 460px) !important;
    justify-content: center;
}
#qrPageSplitGrid.qr-info-hidden #qrInfoDetailsCard {
    display: none !important;
}
#qrCardInlineInfo {
    display: flex !important;
}
.qr-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    background: var(--bg-surface);
    border: 1px solid var(--border-color);
    font-size: .82rem;
    flex-wrap: wrap;
}
.qr-info-label {
    color: var(--text-muted);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.qr-info-label i {
    width: 16px;
    text-align: center;
    color: var(--primary);
}
.qr-info-val {
    color: var(--text-main);
    text-align: right;
    word-break: break-word;
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
const STUDENT_QR_PAYLOAD = <?= json_encode($qrPayloadValue) ?>;
const STUDENT_FULL_NAME = <?= json_encode($studentInfo['full_name']) ?>;
let isQrInfoHidden = true;

document.addEventListener('DOMContentLoaded', () => {
    renderOfficialSeaitQr('studentOfficialQrCanvas', 148);
});

function toggleStudentQrInfo() {
    isQrInfoHidden = !isQrInfoHidden;
    const grid = document.getElementById('qrPageSplitGrid');
    const cardBtn = document.getElementById('toggleQrInfoBtn');
    const toolbarBtn = document.getElementById('toolbarToggleQrInfoBtn');

    if (isQrInfoHidden) {
        grid?.classList.add('qr-info-hidden');
        if (cardBtn) {
            cardBtn.className = 'btn btn-primary btn-sm';
            cardBtn.innerHTML = '<i class="fa-solid fa-eye"></i> Show Info';
        }
        if (toolbarBtn) toolbarBtn.innerHTML = '<i class="fa-solid fa-eye"></i> Show QR Info';
    } else {
        grid?.classList.remove('qr-info-hidden');
        if (cardBtn) {
            cardBtn.className = 'btn btn-secondary btn-sm';
            cardBtn.innerHTML = '<i class="fa-solid fa-eye-slash"></i> Hide Info';
        }
        if (toolbarBtn) toolbarBtn.innerHTML = '<i class="fa-solid fa-eye-slash"></i> Hide QR Info';
        const infoCard = document.getElementById('qrInfoDetailsCard');
        if (infoCard && window.innerWidth <= 768) {
            setTimeout(() => infoCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 80);
        }
    }
}

function renderOfficialSeaitQr(containerId, sizePx) {
    const el = document.getElementById(containerId);
    if (!el || typeof QRCode === 'undefined') return;
    el.innerHTML = '';
    // Using CorrectLevel.L with the 10-char SEAIT ID produces the exact 21x21 Version-1 QR pattern as the physical SEAIT ID card
    new QRCode(el, {
        text: STUDENT_QR_PAYLOAD,
        width: sizePx,
        height: sizePx,
        colorDark: '#141414',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.L
    });
    // Ensure only the single <canvas> is kept inside the 2x2 frame (no duplicate <img>)
    const canvas = el.querySelector('canvas');
    if (canvas) {
        canvas.style.display = 'block';
        el.querySelectorAll('img').forEach(img => img.remove());
    }
}

function downloadStudentQrImage() {
    const container = document.getElementById('studentOfficialQrCanvas');
    if (!container) return;
    const srcCanvas = container.querySelector('canvas');
    const srcImg = container.querySelector('img');

    const outCanvas = document.createElement('canvas');
    const totalSize = 360;
    outCanvas.width = totalSize;
    outCanvas.height = totalSize;
    const ctx = outCanvas.getContext('2d');
    ctx.imageSmoothingEnabled = false;

    // Green border frame (#58893c)
    ctx.fillStyle = '#58893c';
    ctx.fillRect(0, 0, totalSize, totalSize);

    // White quiet zone pad
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(24, 24, totalSize - 48, totalSize - 48);

    const drawAndSave = (imgSource) => {
        ctx.drawImage(imgSource, 48, 48, totalSize - 96, totalSize - 96);
        const link = document.createElement('a');
        link.download = `SEAIT_QR_${STUDENT_QR_PAYLOAD}.png`;
        link.href = outCanvas.toDataURL('image/png');
        document.body.appendChild(link);
        link.click();
        link.remove();
        showToast(`Saved QR code (${STUDENT_QR_PAYLOAD})`, 'success');
    };

    if (srcCanvas) {
        drawAndSave(srcCanvas);
    } else if (srcImg && srcImg.complete) {
        drawAndSave(srcImg);
    }
}
</script>
