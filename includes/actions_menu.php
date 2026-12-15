<?php
/**
 * SEAIT NSTP - Context-Aware Floating Quick Action Menu (§1.10)
 */

$user = Auth::user();
$role = $user['role'] ?? 'student';
$menuPage = $activeSubTab ?: $activeTab;
?>
<div class="floating-actions-menu" id="floatingActionsMenu">
    <div class="actions-menu-header">QUICK ACTIONS</div>

    <?php if ($role === 'admin'): ?>
        <?php if ($menuPage === 'instructor_add'): ?>
            <a href="<?= BASE_URL ?>/admin/instructors.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-chalkboard-user"></i></span>
                <span>Instructor Directory</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/block_add.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-square-plus"></i></span>
                <span>Add Block</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/students.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-user-graduate"></i></span>
                <span>Student Directory</span>
            </a>

        <?php elseif ($menuPage === 'block_add'): ?>
            <a href="<?= BASE_URL ?>/admin/blocks.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-cubes"></i></span>
                <span>Block Directory</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/instructor_add.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-user-plus"></i></span>
                <span>Add Instructor</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/students.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-user-graduate"></i></span>
                <span>Student Directory</span>
            </a>

        <?php elseif ($menuPage === 'instructors'): ?>
            <a href="<?= BASE_URL ?>/admin/instructor_add.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-user-plus"></i></span>
                <span>Add Instructor</span>
            </a>
            <button type="button" class="actions-menu-item" onclick="openSelectEditInstructorModal()">
                <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-pen-to-square"></i></span>
                <span>Edit Instructor / Blocks</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="openInstructorReportsModal()">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-chart-column"></i></span>
                <span>Reports (Print / CSV)</span>
            </button>
            <div class="actions-menu-divider"></div>
            <button type="button" class="actions-menu-item destructive" onclick="openDeleteInstructorSelectModal()">
                <span class="actions-menu-icon icon-rose"><i class="fa-solid fa-user-xmark"></i></span>
                <span>Delete Instructor</span>
            </button>

        <?php elseif ($menuPage === 'blocks'): ?>
            <a href="<?= BASE_URL ?>/admin/block_add.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-plus"></i></span>
                <span>Add Block</span>
            </a>
            <button type="button" class="actions-menu-item" onclick="openSelectEditBlockModal()">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-calendar-check"></i></span>
                <span>Edit Instructor &amp; Schedule</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="openBlockReportsModal()">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-file-Waveform"></i><i class="fa-solid fa-chart-pie"></i></span>
                <span>Reports (Roster / Summary)</span>
            </button>
            <div class="actions-menu-divider"></div>
            <button type="button" class="actions-menu-item destructive" onclick="openDeleteBlockSelectModal()">
                <span class="actions-menu-icon icon-rose"><i class="fa-solid fa-trash-can"></i></span>
                <span>Delete Block</span>
            </button>

        <?php elseif ($menuPage === 'students'): ?>
            <button type="button" class="actions-menu-item" onclick="openSelectEditStudentModal()">
                <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-pen-to-square"></i></span>
                <span>Edit Student</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="openStudentReportsModal()">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-file-contract"></i></span>
                <span>Student Reports (Block/Course)</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="exportTableToCSV('#studentsTable', 'seait_nstp_students.csv')">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-file-csv"></i></span>
                <span>Export CSV</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="window.print()">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-print"></i></span>
                <span>Print Student Directory</span>
            </button>
            <div class="actions-menu-divider"></div>
            <button type="button" class="actions-menu-item destructive" onclick="openDeleteStudentSelectModal()">
                <span class="actions-menu-icon icon-rose"><i class="fa-solid fa-trash-can"></i></span>
                <span>Delete Student</span>
            </button>

        <?php elseif ($menuPage === 'notifications'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('composeNotifModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-bullhorn"></i></span>
                <span>Compose Notification</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="markAllNotificationsRead()">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-check-double"></i></span>
                <span>Mark All as Read</span>
            </button>

        <?php elseif ($menuPage === 'messages'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('composeMessageModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-paper-plane"></i></span>
                <span>Compose New Message</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="loadMessageThreads()">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-arrows-rotate"></i></span>
                <span>Refresh Conversations</span>
            </button>

        <?php elseif ($menuPage === 'resources' || $activeTab === 'learning'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('manageCategoriesModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-tags"></i></span>
                <span>Manage Categories</span>
            </button>

        <?php elseif ($menuPage === 'community' || $activeTab === 'community'): ?>
            <button type="button" class="actions-menu-item" onclick="window.print()">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-print"></i></span>
                <span>Print Activity List</span>
            </button>

        <?php elseif ($menuPage === 'attendance'): ?>
            <button type="button" class="actions-menu-item" onclick="window.print()">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-print"></i></span>
                <span>Print Attendance View</span>
            </button>

        <?php elseif ($menuPage === 'monitoring'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('requirementsModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-list-check"></i></span>
                <span>Manage Requirements</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="openModal('settingsModal')">
                <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-sliders"></i></span>
                <span>Compliance Thresholds</span>
            </button>

        <?php else: ?>
            <a href="<?= BASE_URL ?>/admin/instructors.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-chalkboard-user"></i></span>
                <span>Manage Instructors</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/blocks.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-cubes"></i></span>
                <span>Manage Blocks</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/students.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-user-graduate"></i></span>
                <span>Student Directory</span>
            </a>
            <div class="actions-menu-divider"></div>
            <a href="<?= BASE_URL ?>/admin/notifications.php" class="actions-menu-item">
                <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-bullhorn"></i></span>
                <span>Post Notification</span>
            </a>
        <?php endif; ?>

        <div class="actions-menu-divider"></div>

        <!-- Button to Hide / Show Learning, Community, QR Attendance & Compliance inside Admin Quick Action Menu -->
        <button type="button" class="actions-menu-item" id="toggleAdminModulesBtn" onclick="toggleAdminQuickModules(event)" style="justify-content:space-between;width:100%;">
            <span style="display:flex;align-items:center;gap:10px;">
                <span class="actions-menu-icon icon-rose" id="toggleAdminModulesIconWrap"><i class="fa-solid fa-eye-slash" id="toggleAdminModulesIcon"></i></span>
                <span id="toggleAdminModulesLabel" style="font-weight:700;">Hide Modules</span>
            </span>
            <i class="fa-solid fa-chevron-up" id="toggleAdminModulesChevron" style="font-size:.75rem;color:var(--text-muted);"></i>
        </button>

        <div id="adminQuickModulesList" style="display:flex;flex-direction:column;gap:2px;margin-top:2px;padding-top:4px;border-top:1px dashed var(--border-color);">
            <a href="<?= BASE_URL ?>/admin/resources.php" class="actions-menu-item <?= ($activeTab === 'learning') ? 'active' : '' ?>">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-book-open"></i></span>
                <span>Learning</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/community.php" class="actions-menu-item <?= ($activeTab === 'community') ? 'active' : '' ?>">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-people-carry-box"></i></span>
                <span>Community</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/attendance.php" class="actions-menu-item <?= (($activeSubTab ?? '') === 'attendance') ? 'active' : '' ?>">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-qrcode"></i></span>
                <span>QR Attendance</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/monitoring.php" class="actions-menu-item <?= (($activeSubTab ?? '') === 'monitoring') ? 'active' : '' ?>">
                <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-clipboard-check"></i></span>
                <span>Compliance</span>
            </a>
        </div>

        <script>
        function applyAdminQuickModulesState(hidden) {
            const list = document.getElementById('adminQuickModulesList');
            const label = document.getElementById('toggleAdminModulesLabel');
            const icon = document.getElementById('toggleAdminModulesIcon');
            const chev = document.getElementById('toggleAdminModulesChevron');
            if (!list) return;
            if (hidden) {
                list.style.display = 'none';
                if (label) label.textContent = 'Show Modules';
                if (icon) icon.className = 'fa-solid fa-eye';
                if (chev) chev.className = 'fa-solid fa-chevron-down';
            } else {
                list.style.display = 'flex';
                if (label) label.textContent = 'Hide Modules';
                if (icon) icon.className = 'fa-solid fa-eye-slash';
                if (chev) chev.className = 'fa-solid fa-chevron-up';
            }
        }
        function toggleAdminQuickModules(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const list = document.getElementById('adminQuickModulesList');
            if (!list) return;
            const willHide = list.style.display !== 'none';
            applyAdminQuickModulesState(willHide);
            try {
                localStorage.setItem('seait_admin_quick_modules_hidden', willHide ? '1' : '0');
            } catch (err) {}
        }
        document.addEventListener('DOMContentLoaded', () => {
            try {
                const saved = localStorage.getItem('seait_admin_quick_modules_hidden');
                if (saved === '1') {
                    applyAdminQuickModulesState(true);
                }
            } catch (err) {}
        });
        </script>

    <?php elseif ($role === 'instructor'): ?>
        <?php if ($menuPage === 'notifications'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('postBlockNotifModal')">
                <span class="actions-menu-icon icon-rose"><i class="fa-solid fa-bullhorn"></i></span>
                <span>Notify Block</span>
            </button>
            <button type="button" class="actions-menu-item" onclick="markAllNotifsRead()">
                <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-check-double"></i></span>
                <span>Mark All Read</span>
            </button>
            <div class="actions-menu-divider"></div>
        <?php elseif ($menuPage === 'community' || $activeTab === 'community'): ?>
            <button type="button" class="actions-menu-item" onclick="openModal('createCommActModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-calendar-plus"></i></span>
                <span>Schedule Activity</span>
            </button>
            <a href="<?= BASE_URL ?>/api/community.php?action=export_csv" class="actions-menu-item">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-file-csv"></i></span>
                <span>Export CSV</span>
            </a>
            <div class="actions-menu-divider"></div>
        <?php elseif ($menuPage === 'monitoring' || $activeTab === 'monitoring'): ?>
            <?php
                $monBlockId = isset($selectedBlockId) ? (int)$selectedBlockId : (isset($_GET['block_id']) ? (int)$_GET['block_id'] : 0);
                $monStatus = isset($filterStatus) ? urlencode($filterStatus) : (isset($_GET['status']) ? urlencode($_GET['status']) : '');
            ?>
            <button type="button" class="actions-menu-item" onclick="closeActionsMenu(); openModal('manageReqsModal')">
                <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-list-check"></i></span>
                <span>Requirements</span>
            </button>
            <a href="<?= BASE_URL ?>/api/monitoring.php?action=export_csv<?= $monBlockId > 0 ? '&block_id=' . $monBlockId : '' ?><?= $monStatus !== '' ? '&status=' . $monStatus : '' ?>" class="actions-menu-item" onclick="closeActionsMenu()">
                <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-file-csv"></i></span>
                <span>Export CSV</span>
            </a>
            <div class="actions-menu-divider"></div>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/app/instructor/register_student.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-qrcode"></i></span>
            <span>Scan Student ID (Register)</span>
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/blocks.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-cubes"></i></span>
            <span>Blocks &amp; Student List</span>
        </a>
        <div class="actions-menu-divider"></div>
        <a href="<?= BASE_URL ?>/app/instructor/attendance.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-calendar-check"></i></span>
            <span>Mark Block Attendance</span>
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/resources.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-book-open"></i></span>
            <span>Learning (Resources &amp; Quizzes)</span>
        </a>
        <div class="actions-menu-divider"></div>
        <a href="<?= BASE_URL ?>/app/instructor/community.php" class="actions-menu-item <?= ($activeTab === 'community') ? 'active' : '' ?>">
            <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-people-carry-box"></i></span>
            <span>Community</span>
        </a>
        <a href="<?= BASE_URL ?>/app/instructor/monitoring.php" class="actions-menu-item <?= ($activeTab === 'monitoring') ? 'active' : '' ?>">
            <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-chart-line"></i></span>
            <span>Monitoring</span>
        </a>

    <?php else: ?>
        <a href="<?= BASE_URL ?>/app/student/qr_code.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-qrcode"></i></span>
            <span>My Student QR Code</span>
        </a>
        <a href="<?= BASE_URL ?>/app/student/messages.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-blue"><i class="fa-solid fa-comments"></i></span>
            <span>Message Instructor</span>
        </a>
        <a href="<?= BASE_URL ?>/app/student/resources.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-purple"><i class="fa-solid fa-book-open"></i></span>
            <span>Learning</span>
        </a>
        <div class="actions-menu-divider"></div>
        <a href="<?= BASE_URL ?>/app/student/community.php" class="actions-menu-item <?= ($activeTab === 'community') ? 'active' : '' ?>">
            <span class="actions-menu-icon icon-emerald"><i class="fa-solid fa-people-carry-box"></i></span>
            <span>Community</span>
        </a>
        <a href="<?= BASE_URL ?>/app/student/progress.php" class="actions-menu-item <?= ($activeTab === 'monitoring') ? 'active' : '' ?>">
            <span class="actions-menu-icon icon-cyan"><i class="fa-solid fa-chart-line"></i></span>
            <span>Monitoring</span>
        </a>
        <a href="<?= BASE_URL ?>/app/student/report.php" class="actions-menu-item">
            <span class="actions-menu-icon icon-amber"><i class="fa-solid fa-file-pdf"></i></span>
            <span>Print Activity Report</span>
        </a>
    <?php endif; ?>
</div>
