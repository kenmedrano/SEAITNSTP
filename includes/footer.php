<?php
/**
 * SEAIT NSTP - Shared Footer, Profile Modal & First-Login Password Change Modal
 */

$user = Auth::user();
$role = $user['role'] ?? 'student';
$csrfToken = Auth::getCsrfToken();
$mustChangePassword = (int)($user['must_change_password'] ?? 0) === 1;
$totalUnreadBadge = (int)(($unreadNotifsCount ?? 0) + ($unreadMessagesCount ?? 0));
?>
    </div><!-- /.main-content-wrapper -->

    <!-- Mobile App Bottom Navigation Bar (<= 768px) -->
    <nav class="mobile-bottom-nav no-print" aria-label="Mobile Bottom Navigation">
        <?php if ($role === 'instructor'): ?>
            <a href="<?= BASE_URL ?>/app/instructor/dashboard.php" class="mobile-bottom-tab <?= ($activeTab === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>
            <a href="<?= BASE_URL ?>/app/instructor/attendance.php" class="mobile-bottom-tab <?= ($activeSubTab === 'attendance') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Attendance</span>
            </a>
            <a href="<?= BASE_URL ?>/app/instructor/register_student.php" class="mobile-bottom-tab mobile-bottom-tab-fab <?= ($activeSubTab === 'register_student') ? 'active' : '' ?>">
                <div class="fab-circle"><i class="fa-solid fa-qrcode"></i></div>
                <span>Scan ID</span>
            </a>
            <a href="<?= BASE_URL ?>/app/instructor/blocks.php" class="mobile-bottom-tab <?= in_array($activeSubTab, ['blocks', 'students'], true) || in_array($activeTab, ['blocks', 'students'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-cubes"></i>
                <span>Blocks</span>
            </a>
            <button type="button" class="mobile-bottom-tab" onclick="document.querySelector('.app-layout')?.classList.toggle('sidebar-mobile-open')">
                <i class="fa-solid fa-bars"></i>
                <span>Menu</span>
                <?php if ($totalUnreadBadge > 0): ?>
                    <span class="mobile-tab-dot"><?= $totalUnreadBadge ?></span>
                <?php endif; ?>
            </button>
        <?php elseif ($role === 'student'): ?>
            <a href="<?= BASE_URL ?>/app/student/dashboard.php" class="mobile-bottom-tab <?= ($activeTab === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>
            <a href="<?= BASE_URL ?>/app/student/messages.php" class="mobile-bottom-tab <?= ($activeTab === 'messages') ? 'active' : '' ?>">
                <i class="fa-solid fa-comments"></i>
                <span>Messages</span>
                <?php if (($unreadMessagesCount ?? 0) > 0): ?>
                    <span class="mobile-tab-dot"><?= (int)$unreadMessagesCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/app/student/qr_code.php" class="mobile-bottom-tab mobile-bottom-tab-fab <?= ($activeTab === 'qr_code') ? 'active' : '' ?>">
                <div class="fab-circle"><i class="fa-solid fa-qrcode"></i></div>
                <span>My QR</span>
            </a>
            <a href="<?= BASE_URL ?>/app/student/quizzes.php" class="mobile-bottom-tab <?= ($activeTab === 'quizzes') ? 'active' : '' ?>">
                <i class="fa-solid fa-list-check"></i>
                <span>Quizzes</span>
            </a>
            <button type="button" class="mobile-bottom-tab" onclick="document.querySelector('.app-layout')?.classList.toggle('sidebar-mobile-open')">
                <i class="fa-solid fa-bars"></i>
                <span>Menu</span>
                <?php if (($unreadNotifsCount ?? 0) > 0): ?>
                    <span class="mobile-tab-dot"><?= (int)$unreadNotifsCount ?></span>
                <?php endif; ?>
            </button>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="mobile-bottom-tab <?= ($activeTab === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Home</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/blocks.php" class="mobile-bottom-tab <?= ($activeSubTab === 'blocks') ? 'active' : '' ?>">
                <i class="fa-solid fa-cubes"></i>
                <span>Blocks</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/students.php" class="mobile-bottom-tab <?= ($activeSubTab === 'students') ? 'active' : '' ?>">
                <i class="fa-solid fa-user-graduate"></i>
                <span>Students</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/messages.php" class="mobile-bottom-tab <?= ($activeTab === 'messages') ? 'active' : '' ?>">
                <i class="fa-solid fa-comments"></i>
                <span>Messages</span>
                <?php if (($unreadMessagesCount ?? 0) > 0): ?>
                    <span class="mobile-tab-dot"><?= (int)$unreadMessagesCount ?></span>
                <?php endif; ?>
            </a>
            <button type="button" class="mobile-bottom-tab" onclick="document.querySelector('.app-layout')?.classList.toggle('sidebar-mobile-open')">
                <i class="fa-solid fa-bars"></i>
                <span>Menu</span>
            </button>
        <?php endif; ?>
    </nav>
</div><!-- /.app-layout -->

<!-- Global Edit Profile & Photo Modal -->
<div class="modal-backdrop" id="profileEditModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-user-gear" style="color:var(--primary);margin-right:8px;"></i>Edit Profile &amp; Photo</h3>
            <button type="button" class="modal-close-btn" data-close-modal="profileEditModal">&times;</button>
        </div>
        <form id="profileEditForm" onsubmit="handleProfileUpdate(event)" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="update_profile">
            <div class="modal-body">
                <div class="profile-photo-upload-box">
                    <div style="width:64px;height:64px;min-width:64px;border-radius:50%;overflow:hidden;background:var(--primary-gradient);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:22px;">
                        <?php if (!empty($user['avatar_url']) && file_exists(__DIR__ . '/../' . $user['avatar_url'])): ?>
                            <img id="profileAvatarPreview" src="<?= BASE_URL ?>/<?= htmlspecialchars($user['avatar_url']) ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <img id="profileAvatarPreview" src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="Avatar" style="width:100%;height:100%;object-fit:contain;">
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:180px;">
                        <label class="form-label">Profile Photo (JPG, PNG, WEBP &le; 2MB)</label>
                        <input type="file" name="avatar_image" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding:8px 12px;" onchange="previewAvatarImage(this)">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password <span style="font-weight:400;color:var(--text-muted);">(leave blank to keep current)</span></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min 6 chars)">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="profileEditModal">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<?php $hasGlobalApk = file_exists(__DIR__ . '/../downloads/SEAIT-NSTP.apk'); ?>
<!-- Global Install Mobile App Modal -->
<div class="modal-backdrop" id="pwaInstallGuideModal">
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-mobile-screen-button" style="color:#10B981;margin-right:8px;"></i>Install SEAIT NSTP Mobile App</h3>
            <button type="button" class="modal-close-btn" data-close-modal="pwaInstallGuideModal">&times;</button>
        </div>
        <div class="modal-body" style="gap:12px;">
            <div style="display:flex;align-items:center;gap:12px;padding:12px;border-radius:14px;background:rgba(220,38,38,.12);border:1px solid rgba(239,68,68,.28);">
                <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="SEAIT" style="width:44px;height:44px;border-radius:50%;object-fit:contain;">
                <div style="text-align:left;">
                    <div style="font-weight:800;font-size:.9rem;color:var(--text-main);">SEAIT ACT – NSTP App</div>
                    <div style="font-size:.73rem;color:var(--text-muted);">Install on your phone for 1-tap full-screen access</div>
                </div>
            </div>

            <?php if ($hasGlobalApk): ?>
                <a href="<?= BASE_URL ?>/downloads/SEAIT-NSTP.apk" download="SEAIT-NSTP.apk" class="btn btn-primary" style="width:100%;justify-content:center;background:linear-gradient(135deg,#10b981,#059669);border-color:#10b981;">
                    <i class="fa-brands fa-android"></i> Download Android APK (SEAIT-NSTP.apk)
                </a>
            <?php endif; ?>

            <div style="display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div class="stat-icon-wrap tile-emerald" style="width:36px;height:36px;min-width:36px;border-radius:10px;font-size:15px;"><i class="fa-brands fa-android"></i></div>
                <div>
                    <strong style="font-size:.8rem;color:var(--text-main);display:block;margin-bottom:2px;">Android (Chrome / Edge / Samsung)</strong>
                    <span style="font-size:.73rem;color:var(--text-muted);line-height:1.4;display:block;">
                        Tap the browser menu <strong>(&#8942;)</strong> at the top-right corner, then tap <strong>"Install app"</strong> or <strong>"Add to Home screen"</strong>.
                    </span>
                </div>
            </div>

            <div style="display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:12px;background:var(--bg-surface);border:1px solid var(--border-color);">
                <div class="stat-icon-wrap tile-cyan" style="width:36px;height:36px;min-width:36px;border-radius:10px;font-size:15px;"><i class="fa-brands fa-apple"></i></div>
                <div>
                    <strong style="font-size:.8rem;color:var(--text-main);display:block;margin-bottom:2px;">iPhone / iPad (Safari)</strong>
                    <span style="font-size:.73rem;color:var(--text-muted);line-height:1.4;display:block;">
                        Tap the <strong>Share</strong> button <i class="fa-solid fa-arrow-up-from-bracket"></i> at the bottom of Safari, then select <strong>"Add to Home Screen"</strong>.
                    </span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" style="grid-column:1/-1;" data-close-modal="pwaInstallGuideModal">Got It</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/certificate_modal.php'; ?>

<?php if ($mustChangePassword): ?>
<!-- First Login Mandatory Password Change Modal -->
<div class="modal-backdrop show" id="forceChangePasswordModal" data-static-backdrop="1">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-shield-halved" style="color:var(--primary);margin-right:8px;"></i>Security Notice: Change Default Password</h3>
        </div>
        <form onsubmit="handleForcedPasswordChange(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="force_change_password">
            <div class="modal-body">
                <div style="padding:12px 16px;border-radius:12px;background:rgba(245,158,11,.15);border:1px solid rgba(245,158,11,.35);color:#FCD34D;font-size:.84rem;">
                    <i class="fa-solid fa-key" style="margin-right:6px;"></i>
                    Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong>! Your account is currently using a temporary/default password. Please set a new personal password to secure your portal.
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" id="forcedNewPassword" class="form-control" placeholder="At least 6 characters" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="forcedConfirmPassword" class="form-control" placeholder="Re-enter new password" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn-primary" style="width:100%;">Update Password &amp; Continue</button>
            </div>
        </form>
    </div>
</div>
<script>
async function handleForcedPasswordChange(e) {
    e.preventDefault();
    const p1 = document.getElementById('forcedNewPassword').value;
    const p2 = document.getElementById('forcedConfirmPassword').value;
    if (p1 !== p2) {
        showToast('Passwords do not match.', 'error');
        return;
    }
    const fd = new FormData(e.target);
    try {
        const res = await fetch(`${window.SEAIT_BASE_URL}/api/profile.php`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            closeModal('forceChangePasswordModal');
        } else {
            showToast(data.message || 'Error updating password', 'error');
        }
    } catch (err) {
        showToast('Network error.', 'error');
    }
}
</script>
<?php endif; ?>

<!-- Vendor Libraries (Local Offline First) -->
<script src="<?= BASE_URL ?>/assets/vendor/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/html5-qrcode.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/qrcode.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/qr_helper.js?v=<?= file_exists(__DIR__ . '/../assets/js/qr_helper.js') ? filemtime(__DIR__ . '/../assets/js/qr_helper.js') : time() ?>"></script>

<!-- Master Application Script -->
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= file_exists(__DIR__ . '/../assets/js/main.js') ? filemtime(__DIR__ . '/../assets/js/main.js') : time() ?>"></script>
</body>
</html>
