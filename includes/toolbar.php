<?php
/**
 * SEAIT NSTP - Reusable Sub-Header Toolbar (§1.8)
 * Pages can define $toolbarSearchPlaceholder, $toolbarPrimaryBtnHtml, $toolbarLeftHtml, $toolbarRightHtml
 */

$searchPlaceholder = $toolbarSearchPlaceholder ?? 'Search records...';
$showSearch = $toolbarShowSearch ?? true;
$hasLeftContent = $showSearch || !empty($toolbarLeftHtml);
$toolbarExtraClass = !empty($toolbarClass) ? ' ' . htmlspecialchars($toolbarClass) : '';
?>
<div class="app-toolbar<?= !$hasLeftContent ? ' toolbar-compact' : '' ?><?= $toolbarExtraClass ?>">
    <?php if ($hasLeftContent): ?>
    <div class="toolbar-left">
        <?php if ($showSearch): ?>
            <div class="toolbar-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="tableSearchInput" placeholder="<?= htmlspecialchars($searchPlaceholder) ?>">
            </div>
        <?php endif; ?>
        <?php if (!empty($toolbarLeftHtml)): ?>
            <?= $toolbarLeftHtml ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="toolbar-right">
        <?php if (!empty($toolbarRightHtml)): ?>
            <?= $toolbarRightHtml ?>
        <?php endif; ?>
        <button type="button" class="btn-actions-trigger" id="actionsMenuTrigger" title="Quick Actions Menu" aria-label="Quick Actions Menu">
            <i class="fa-solid fa-plus"></i>
        </button>
        <?php require __DIR__ . '/actions_menu.php'; ?>
    </div>
</div>
