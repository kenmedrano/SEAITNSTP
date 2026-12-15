<?php
/**
 * SEAIT NSTP - Shared Left Sidenav (§1.6)
 */

$user = Auth::user();
$role = $user['role'] ?? 'student';
$pdo = Database::getConnection();
$uid = (int)($user['id'] ?? 0);

$unreadNotifsCount = 0;
$unreadMessagesCount = 0;

try {
    if ($role === 'student') {
        $blockId = (int)($user['block_id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM notifications n
            WHERE (n.target_role IN ('all', 'student') OR (n.target_role = 'specific_block' AND n.target_block_id = ?))
              AND NOT EXISTS (SELECT 1 FROM notification_reads nr WHERE nr.user_id = ? AND nr.notification_id = n.id)
        ");
        $stmt->execute([$blockId, $uid]);
        $unreadNotifsCount = (int)$stmt->fetchColumn();
    } elseif ($role === 'instructor') {
        $blockIds = Auth::instructorBlockIds($uid);
        if (!empty($blockIds)) {
            $inQuery = implode(',', array_fill(0, count($blockIds), '?'));
            $params = array_merge($blockIds, [$uid]);
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM notifications n
                WHERE (n.target_role IN ('all', 'instructor') OR (n.target_role = 'specific_block' AND n.target_block_id IN ($inQuery)))
                  AND NOT EXISTS (SELECT 1 FROM notification_reads nr WHERE nr.user_id = ? AND nr.notification_id = n.id)
            ");
            $stmt->execute($params);
        } else {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM notifications n
                WHERE n.target_role IN ('all', 'instructor')
                  AND NOT EXISTS (SELECT 1 FROM notification_reads nr WHERE nr.user_id = ? AND nr.notification_id = n.id)
            ");
            $stmt->execute([$uid]);
        }
        $unreadNotifsCount = (int)$stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM notifications n
            WHERE NOT EXISTS (SELECT 1 FROM notification_reads nr WHERE nr.user_id = ? AND nr.notification_id = n.id)
        ");
        $stmt->execute([$uid]);
        $unreadNotifsCount = (int)$stmt->fetchColumn();
    }

    if ($role === 'admin' || $role === 'instructor' || $role === 'student') {
        $msgStmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $msgStmt->execute([$uid]);
        $unreadMessagesCount = (int)$msgStmt->fetchColumn();
    }
} catch (Exception $e) {
    $unreadNotifsCount = 0;
    $unreadMessagesCount = 0;
}

$portalLabel = 'STUDENT PORTAL';
$roleAccessLabel = 'Student';
if ($role === 'admin') {
    $portalLabel = 'ADMIN PORTAL';
    $roleAccessLabel = 'NSTP Office – Administrator';
} elseif ($role === 'instructor') {
    $portalLabel = 'INSTRUCTOR PORTAL';
    $roleAccessLabel = 'NSTP Instructor';
}

$isManagementOpen = ($activeTab === 'management');
$isLearningOpen = ($activeTab === 'learning' || in_array($activeSubTab ?? '', ['resources', 'activities', 'quizzes'], true));
$isCommunityOpen = ($activeTab === 'community');
$isMonitoringOpen = ($activeTab === 'monitoring');
$dashUrl = Auth::dashboardUrlForRole($role);
?>
<aside class="app-sidebar">
    <!-- Header -->
    <div class="sidebar-header">
        <a href="<?= htmlspecialchars($dashUrl) ?>" class="sidebar-brand">
            <div class="brand-logo-wrap">
                <img src="<?= BASE_URL ?>/assets/images/seait_logo.png" alt="SEAIT Seal" class="brand-logo-img">
            </div>
            <div class="brand-info">
                <span class="brand-name">SEAIT NSTP</span>
                <span class="brand-sub"><?= htmlspecialchars($portalLabel) ?></span>
            </div>
        </a>
        <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="Collapse Sidebar">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
    </div>

    <!-- Role Badge Card -->
    <div class="sidebar-role-badge">
        <span class="role-badge-label">Role Access:</span>
        <span class="role-badge-role"><?= htmlspecialchars($roleAccessLabel) ?></span>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-section-title">MAIN NAVIGATION</div>

        <?php if ($role === 'admin'): ?>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-chart-pie"></i></span>
                    <span class="nav-link-text">Dashboard</span>
                </div>
            </a>

            <a href="<?= BASE_URL ?>/admin/notifications.php" class="nav-link <?= $activeTab === 'notifications' ? 'active' : '' ?>" title="Notifications">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-bell"></i></span>
                    <span class="nav-link-text">Notifications</span>
                </div>
                <?php if ($unreadNotifsCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadNotifsCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/admin/messages.php" class="nav-link <?= $activeTab === 'messages' ? 'active' : '' ?>" title="Messages">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-comments"></i></span>
                    <span class="nav-link-text">Messages</span>
                </div>
                <?php if ($unreadMessagesCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadMessagesCount ?></span>
                <?php endif; ?>
            </a>

            <div class="nav-dropdown <?= $isManagementOpen ? 'open' : '' ?>">
                <div class="nav-link nav-dropdown-toggle <?= $activeTab === 'management' ? 'active' : '' ?>" title="Management">
                    <div class="nav-link-content">
                        <span class="nav-link-icon-box"><i class="fa-solid fa-layer-group"></i></span>
                        <span class="nav-link-text">Management</span>
                    </div>
                    <i class="fa-solid fa-chevron-down chevron-icon"></i>
                </div>
                <div class="nav-submenu">
                    <a href="<?= BASE_URL ?>/admin/instructors.php" class="nav-sublink <?= $activeSubTab === 'instructors' ? 'active' : '' ?>" title="Instructor">
                        <span><i class="fa-solid fa-chalkboard-user" style="margin-right:8px;"></i><span class="sublink-label">Instructor</span></span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/blocks.php" class="nav-sublink <?= $activeSubTab === 'blocks' ? 'active' : '' ?>" title="Blocks">
                        <span><i class="fa-solid fa-cubes" style="margin-right:8px;"></i><span class="sublink-label">Blocks</span></span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/students.php" class="nav-sublink <?= $activeSubTab === 'students' ? 'active' : '' ?>" title="Students">
                        <span><i class="fa-solid fa-user-graduate" style="margin-right:8px;"></i><span class="sublink-label">Students</span></span>
                    </a>
                </div>
            </div>

        <?php elseif ($role === 'instructor'): ?>
            <a href="<?= BASE_URL ?>/app/instructor/dashboard.php" class="nav-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-chart-pie"></i></span>
                    <span class="nav-link-text">Dashboard</span>
                </div>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/notifications.php" class="nav-link <?= $activeTab === 'notifications' ? 'active' : '' ?>" title="Notifications">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-bell"></i></span>
                    <span class="nav-link-text">Notifications</span>
                </div>
                <?php if ($unreadNotifsCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadNotifsCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/app/instructor/messages.php" class="nav-link <?= $activeTab === 'messages' ? 'active' : '' ?>" title="Messages">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-comments"></i></span>
                    <span class="nav-link-text">Messages</span>
                </div>
                <?php if ($unreadMessagesCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadMessagesCount ?></span>
                <?php endif; ?>
            </a>

            <div class="nav-dropdown <?= $isManagementOpen ? 'open' : '' ?>">
                <div class="nav-link nav-dropdown-toggle <?= $activeTab === 'management' ? 'active' : '' ?>" title="Management">
                    <div class="nav-link-content">
                        <span class="nav-link-icon-box"><i class="fa-solid fa-layer-group"></i></span>
                        <span class="nav-link-text">Management</span>
                    </div>
                    <i class="fa-solid fa-chevron-down chevron-icon"></i>
                </div>
                <div class="nav-submenu">
                    <a href="<?= BASE_URL ?>/app/instructor/register_student.php" class="nav-sublink <?= $activeSubTab === 'register_student' ? 'active' : '' ?>" title="Register Student">
                        <span><i class="fa-solid fa-qrcode" style="margin-right:8px;"></i><span class="sublink-label">Register Student</span></span>
                    </a>
                    <a href="<?= BASE_URL ?>/app/instructor/blocks.php" class="nav-sublink <?= in_array($activeSubTab ?? '', ['blocks', 'students'], true) ? 'active' : '' ?>" title="Blocks">
                        <span><i class="fa-solid fa-cubes" style="margin-right:8px;"></i><span class="sublink-label">Blocks</span></span>
                    </a>
                    <a href="<?= BASE_URL ?>/app/instructor/attendance.php" class="nav-sublink <?= $activeSubTab === 'attendance' ? 'active' : '' ?>" title="QR Attendance">
                        <span><i class="fa-solid fa-calendar-check" style="margin-right:8px;"></i><span class="sublink-label">QR Attendance</span></span>
                    </a>
                </div>
            </div>

            <a href="<?= BASE_URL ?>/app/instructor/resources.php" class="nav-link <?= ($activeTab === 'learning' || in_array($activeSubTab ?? '', ['resources', 'activities', 'quizzes'], true)) ? 'active' : '' ?>" title="Learning">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-book-open"></i></span>
                    <span class="nav-link-text">Learning</span>
                </div>
            </a>

        <?php else: ?>
            <a href="<?= BASE_URL ?>/app/student/dashboard.php" class="nav-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-chart-pie"></i></span>
                    <span class="nav-link-text">Dashboard</span>
                </div>
            </a>

            <a href="<?= BASE_URL ?>/app/student/qr_code.php" class="nav-link <?= $activeTab === 'qr_code' ? 'active' : '' ?>" title="My QR Code">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-qrcode"></i></span>
                    <span class="nav-link-text">My QR Code</span>
                </div>
            </a>

            <a href="<?= BASE_URL ?>/app/student/notifications.php" class="nav-link <?= $activeTab === 'notifications' ? 'active' : '' ?>" title="Notifications">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-bell"></i></span>
                    <span class="nav-link-text">Notifications</span>
                </div>
                <?php if ($unreadNotifsCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadNotifsCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/app/student/messages.php" class="nav-link <?= $activeTab === 'messages' ? 'active' : '' ?>" title="Messages">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-comments"></i></span>
                    <span class="nav-link-text">Messages</span>
                </div>
                <?php if ($unreadMessagesCount > 0): ?>
                    <span class="nav-unread-badge"><?= $unreadMessagesCount ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>/app/student/resources.php" class="nav-link <?= ($activeTab === 'learning' || $activeTab === 'quizzes' || in_array($activeSubTab ?? '', ['resources', 'activities', 'quizzes'], true)) ? 'active' : '' ?>" title="Learning">
                <div class="nav-link-content">
                    <span class="nav-link-icon-box"><i class="fa-solid fa-book-open"></i></span>
                    <span class="nav-link-text">Learning</span>
                </div>
            </a>
        <?php endif; ?>
    </nav>

    <!-- Footer Logout Button -->
    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Logout">
            <i class="fa-solid fa-power-off"></i>
            <span class="logout-text">Logout</span>
        </a>
    </div>
</aside>
