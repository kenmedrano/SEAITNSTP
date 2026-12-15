<?php
/**
 * SEAIT NSTP - Sticky Top Header (§1.7)
 */

$user = Auth::user();
$fullName = $user['full_name'] ?? 'User';
$username = $user['username'] ?? 'user';
$email = $user['email'] ?? '';
$avatarUrl = $user['avatar_url'] ?? '';
$avatarInitial = strtoupper(substr(trim($fullName), 0, 1));
$isMobilePortal = in_array($user['role'] ?? '', ['instructor', 'student'], true);
?>
<div class="main-content-wrapper">
    <header class="app-header">
        <div class="header-left">
            <?php if (!$isMobilePortal): ?>
            <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" title="Open Navigation Menu" aria-label="Open Navigation Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <?php endif; ?>
            <div class="header-title-block">
                <h1 class="header-title"><?= htmlspecialchars($pageTitle) ?></h1>
                <span class="header-subtitle">SEAIT NSTP – Tupi, South Cotabato</span>
            </div>
        </div>

        <div class="header-right">
            <!-- Theme Toggle -->
            <button type="button" class="theme-toggle-btn" title="Toggle Dark/Light Theme" aria-label="Toggle Theme">
                <i class="fa-solid fa-sun"></i>
            </button>

            <!-- User Capsule -->
            <div class="user-profile-badge" id="userProfileBadge">
                <div class="user-avatar">
                    <?php if (!empty($avatarUrl) && file_exists(__DIR__ . '/../' . $avatarUrl)): ?>
                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar">
                    <?php else: ?>
                        <?= htmlspecialchars($avatarInitial) ?>
                    <?php endif; ?>
                </div>
                <div class="user-meta">
                    <span class="user-name"><?= htmlspecialchars($fullName) ?></span>
                    <span class="user-role-tag">@<?= htmlspecialchars($username) ?></span>
                </div>

                <!-- Profile Dropdown -->
                <div class="profile-dropdown-menu" id="profileDropdownMenu">
                    <div style="padding: 8px 12px; border-bottom: 1px solid var(--border-light); margin-bottom: 4px;">
                        <div style="font-size: .84rem; font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($fullName) ?></div>
                        <div style="font-size: .72rem; color: var(--text-muted);"><?= htmlspecialchars($email !== '' ? $email : '@' . $username) ?></div>
                    </div>
                    <button type="button" class="profile-dropdown-item" onclick="openProfileModal()">
                        <i class="fa-solid fa-user-pen" style="color:#3B82F6;"></i>
                        <span>Edit Profile &amp; Photo</span>
                    </button>
                    <button type="button" class="profile-dropdown-item" onclick="triggerGlobalPwaInstall()">
                        <i class="fa-solid fa-mobile-screen-button" style="color:#10B981;"></i>
                        <span>Install Mobile App</span>
                    </button>
                    <div class="actions-menu-divider"></div>
                    <a href="<?= BASE_URL ?>/logout.php" class="profile-dropdown-item" style="color:#EF4444;">
                        <i class="fa-solid fa-power-off"></i>
                        <span>Sign Out</span>
                    </a>
                </div>
            </div>
        </div>
    </header>
