/**
 * SEAIT NSTP — Master Client JavaScript
 * South East Asian Institute of Technology, Inc. (Tupi, South Cotabato)
 */

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSidebar();
    initActionsMenu();
    initRowPopups();
    initTableSearchAndFilters();
    initColumnFilterMenus();
    initModals();
    registerPwaServiceWorker();
});

/* ==========================================================================
   1. THEME TOGGLER (localStorage key: seait_theme, default: dark)
   ========================================================================== */
function initTheme() {
    let savedTheme = 'dark';
    try {
        savedTheme = localStorage.getItem('seait_theme') || localStorage.getItem('seait_act_theme') || 'dark';
    } catch (e) {}
    applyTheme(savedTheme === 'light' ? 'light' : 'dark');

    document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const current = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            try {
                localStorage.setItem('seait_theme', next);
                localStorage.setItem('seait_act_theme', next);
            } catch (err) {}
            showToast(`Switched to ${next === 'dark' ? 'Dark Crimson' : 'Institutional Light'} mode`, 'info');
        });
    });
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    if (document.body) document.body.setAttribute('data-theme', theme);
    document.querySelectorAll('.theme-toggle-btn i').forEach(icon => {
        icon.className = theme === 'light' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
    });
}

/* ==========================================================================
   2. SIDENAV COLLAPSE & MOBILE DRAWER
   ========================================================================== */
function initSidebar() {
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const mobileToggleBtn = document.getElementById('mobileMenuToggle');
    const layout = document.querySelector('.app-layout');
    const backdrop = document.getElementById('mobileBackdrop');

    if (collapseBtn && layout) {
        collapseBtn.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
            const isCollapsed = layout.classList.contains('sidebar-collapsed');
            try {
                localStorage.setItem('seait_sidebar_collapsed', isCollapsed ? '1' : '0');
            } catch (e) {}
        });

        try {
            if (localStorage.getItem('seait_sidebar_collapsed') === '1' && window.innerWidth > 1024) {
                layout.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    }

    if (mobileToggleBtn && layout) {
        mobileToggleBtn.addEventListener('click', () => {
            layout.classList.toggle('sidebar-mobile-open');
        });
    }

    if (backdrop && layout) {
        backdrop.addEventListener('click', () => {
            layout.classList.remove('sidebar-mobile-open');
        });
    }

    document.querySelectorAll('.nav-dropdown-toggle').forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            const parent = toggle.closest('.nav-dropdown');
            if (parent) parent.classList.toggle('open');
        });
    });

    const userBadge = document.getElementById('userProfileBadge');
    const profileDropdown = document.getElementById('profileDropdownMenu');
    if (userBadge && profileDropdown) {
        userBadge.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('show');
        });
        document.addEventListener('click', () => {
            profileDropdown.classList.remove('show');
        });
    }
}

/* ==========================================================================
   3. QUICK ACTION FLOATING MENU
   ========================================================================== */
function initActionsMenu() {
    const trigger = document.getElementById('actionsMenuTrigger');
    const menu = document.getElementById('floatingActionsMenu');

    if (trigger && menu) {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            trigger.classList.toggle('active');
            menu.classList.toggle('show');
            fitActionsMenuToViewport(menu);
        });

        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target) && e.target !== trigger) {
                menu.classList.remove('show');
                trigger.classList.remove('active');
            }
        });
    }
}

// Keeps the floating menu scrollable and fully on-screen on short/mobile viewports
function fitActionsMenuToViewport(menu) {
    menu.style.maxHeight = '';
    if (!menu.classList.contains('show')) return;

    const nav = document.querySelector('.mobile-bottom-nav');
    const navHeight = (nav && getComputedStyle(nav).display !== 'none') ? nav.offsetHeight : 0;
    const rect = menu.getBoundingClientRect();
    const available = window.innerHeight - rect.top - navHeight - 12;

    if (available > 0 && rect.height > available) {
        menu.style.maxHeight = Math.max(160, Math.round(available)) + 'px';
    }
}

function closeActionsMenu() {
    document.getElementById('floatingActionsMenu')?.classList.remove('show');
    document.getElementById('actionsMenuTrigger')?.classList.remove('active');
}

/* ==========================================================================
   4. 3-DOT ROW ACTION POPUP MENU
   ========================================================================== */
function initRowPopups() {
    document.addEventListener('click', (e) => {
        const allPopups = document.querySelectorAll('.row-action-popup');
        const trigger = e.target.closest('.btn-row-action');

        if (trigger) {
            e.stopPropagation();
            const popup = trigger.nextElementSibling;
            allPopups.forEach(p => {
                if (p !== popup) p.classList.remove('show');
            });

            if (popup && popup.classList.contains('row-action-popup')) {
                const opening = !popup.classList.contains('show');
                if (opening) {
                    popup.classList.add('show');
                    positionFixedPopup(trigger, popup);
                } else {
                    popup.classList.remove('show');
                }
            }
        } else {
            allPopups.forEach(p => p.classList.remove('show'));
        }
    });

    window.addEventListener('scroll', () => {
        document.querySelectorAll('.row-action-popup.show').forEach(p => p.classList.remove('show'));
    }, true);
}

function positionFixedPopup(trigger, popup) {
    popup.style.position = 'fixed';
    popup.style.left = '0px';
    popup.style.top = '0px';

    const rect = trigger.getBoundingClientRect();
    const pRect = popup.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    let left = rect.right - pRect.width;
    if (left < 10) left = rect.left;
    if (left + pRect.width > vw - 10) left = vw - pRect.width - 10;

    let top = rect.bottom + 6;
    if (top + pRect.height > vh - 10) {
        top = Math.max(10, rect.top - pRect.height - 6);
    }

    popup.style.left = `${Math.round(left)}px`;
    popup.style.top = `${Math.round(top)}px`;
}

/* ==========================================================================
   5. UNIVERSAL LIVE TABLE & CARD SEARCH / FILTER
   ========================================================================== */
function initTableSearchAndFilters() {
    const searchInput = document.getElementById('tableSearchInput');
    const courseFilter = document.getElementById('courseFilter');
    const blockFilter = document.getElementById('blockFilter');
    const statusFilter = document.getElementById('statusFilter');

    function filterAll() {
        // Pages with their own column-header filters take over the search/filter pass.
        if (typeof window.seaitCustomTableFilter === 'function') {
            window.seaitCustomTableFilter();
            return;
        }

        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const cVal = (courseFilter ? courseFilter.value : '').toLowerCase().trim();
        const bVal = (blockFilter ? blockFilter.value : '').toLowerCase().trim();
        const sVal = (statusFilter ? statusFilter.value : '').toLowerCase().trim();

        document.querySelectorAll('.custom-table tbody tr:not(.empty-row)').forEach(row => {
            const text = row.innerText.toLowerCase();
            const rCourse = (row.getAttribute('data-course') || '').toLowerCase();
            const rComp = (row.getAttribute('data-component') || '').toLowerCase();
            const rBlock = (row.getAttribute('data-block') || '').toLowerCase();
            const rStatus = (row.getAttribute('data-status') || '').toLowerCase();

            const matchQ = !q || text.includes(q);
            const matchC = !cVal || cVal === '0' || rCourse === cVal || rComp === cVal || text.includes(cVal);
            const matchB = !bVal || bVal === '0' || rBlock === bVal || text.includes(bVal);
            const matchS = !sVal || sVal === '0' || rStatus === sVal;

            row.style.display = (matchQ && matchC && matchB && matchS) ? '' : 'none';
        });

        document.querySelectorAll('.mobile-list-card, .filterable-card').forEach(card => {
            const text = card.innerText.toLowerCase();
            const cCourse = (card.getAttribute('data-course') || '').toLowerCase();
            const cComp = (card.getAttribute('data-component') || '').toLowerCase();
            const cBlock = (card.getAttribute('data-block') || '').toLowerCase();
            const cStatus = (card.getAttribute('data-status') || '').toLowerCase();

            const matchQ = !q || text.includes(q);
            const matchC = !cVal || cVal === '0' || cCourse === cVal || cComp === cVal || text.includes(cVal);
            const matchB = !bVal || bVal === '0' || cBlock === bVal || text.includes(bVal);
            const matchS = !sVal || sVal === '0' || cStatus === sVal;

            card.style.display = (matchQ && matchC && matchB && matchS) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', filterAll);
    courseFilter?.addEventListener('change', filterAll);
    blockFilter?.addEventListener('change', filterAll);
    statusFilter?.addEventListener('change', filterAll);
}

/* ==========================================================================
   5b. COLUMN-HEADER FILTER DROPDOWNS
   A page renders <th><button class="th-filter-btn" data-filter-key="...">
   and declares window.SEAIT_COLUMN_FILTERS = { key: { title, options[] } },
   optionally window.seaitGetColumnFilter(key) / window.seaitSetColumnFilter(key, option).
   ========================================================================== */
function initColumnFilterMenus() {
    const buttons = document.querySelectorAll('.th-filter-btn[data-filter-key]');
    if (!buttons.length) return;

    const menu = document.createElement('div');
    menu.className = 'th-filter-popover';
    menu.setAttribute('role', 'menu');
    document.body.appendChild(menu);

    let openBtn = null;

    function closeMenu() {
        menu.classList.remove('show');
        if (openBtn) {
            openBtn.classList.remove('open');
            openBtn.setAttribute('aria-expanded', 'false');
        }
        openBtn = null;
    }

    function positionMenu(btn) {
        const rect = btn.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        let left = rect.left;
        if (left + menuRect.width > vw - 10) left = vw - menuRect.width - 10;
        if (left < 10) left = 10;

        let top = rect.bottom + 6;
        if (top + menuRect.height > vh - 10) {
            top = Math.max(10, rect.top - menuRect.height - 6);
        }

        menu.style.left = `${Math.round(left)}px`;
        menu.style.top = `${Math.round(top)}px`;
    }

    function openMenu(btn) {
        const key = btn.getAttribute('data-filter-key');
        const config = (window.SEAIT_COLUMN_FILTERS || {})[key];
        if (!config) return;

        if (openBtn === btn) {
            closeMenu();
            return;
        }
        closeMenu();

        const current = typeof window.seaitGetColumnFilter === 'function'
            ? String(window.seaitGetColumnFilter(key) ?? '')
            : '';

        menu.innerHTML = '';
        if (config.title) {
            const title = document.createElement('div');
            title.className = 'th-filter-popover-title';
            title.textContent = config.title;
            menu.appendChild(title);
        }

        (config.options || []).forEach(option => {
            const isSelected = String(option.value) === current;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'th-filter-option' + (isSelected ? ' is-selected' : '');
            item.setAttribute('role', 'menuitem');
            item.textContent = option.label;
            if (isSelected) {
                const check = document.createElement('i');
                check.className = 'fa-solid fa-check';
                item.appendChild(check);
            }
            item.addEventListener('click', () => {
                if (typeof window.seaitSetColumnFilter === 'function') {
                    window.seaitSetColumnFilter(key, option);
                }
                btn.classList.toggle('has-filter', String(option.value) !== '');
                closeMenu();
            });
            menu.appendChild(item);
        });

        menu.classList.add('show');
        btn.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        openBtn = btn;
        positionMenu(btn);
    }

    buttons.forEach(btn => {
        btn.setAttribute('aria-expanded', 'false');
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            openMenu(btn);
        });
    });

    document.addEventListener('click', (e) => {
        if (openBtn && !menu.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeMenu();
    });
    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', closeMenu, true);
}

/* ==========================================================================
   6. MODALS & TOASTS
   ========================================================================== */
function initModals() {
    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            closeModal(btn.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(m => {
        m.addEventListener('click', (e) => {
            if (e.target === m && !m.hasAttribute('data-static-backdrop')) {
                m.classList.remove('show');
            }
        });
    });
}

function openModal(id) {
    closeActionsMenu();
    const m = document.getElementById(id);
    if (m) m.classList.add('show');
}

function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('show');
}

function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-item ${type === 'error' ? 'toast-error' : 'toast-success'}`;
    let icon = '<i class="fa-solid fa-circle-check" style="color:#10B981;"></i>';
    if (type === 'error') icon = '<i class="fa-solid fa-circle-exclamation" style="color:#EF4444;"></i>';
    if (type === 'info') icon = '<i class="fa-solid fa-circle-info" style="color:#06B6D4;"></i>';

    toast.innerHTML = `${icon} <span>${escapeHtml(message)}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';
        toast.style.transition = 'all .25s ease';
        setTimeout(() => toast.remove(), 250);
    }, 3400);
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/* ==========================================================================
   7. PROFILE EDIT & AVATAR UPLOAD
   ========================================================================== */
function openProfileModal() {
    openModal('profileEditModal');
}

function previewAvatarImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = document.getElementById('profileAvatarPreview');
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

async function handleProfileUpdate(e) {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const baseUrl = window.SEAIT_BASE_URL || '';

    try {
        const res = await fetch(`${baseUrl}/api/profile.php`, {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message, 'success');
            closeModal('profileEditModal');
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message || 'Could not update profile.', 'error');
        }
    } catch (err) {
        showToast('Network error while saving profile.', 'error');
    }
}

/* ==========================================================================
   8. CSV EXPORT HELPER
   ========================================================================== */
function exportTableToCSV(tableSelector, filename = 'seait_nstp_report.csv') {
    const table = document.querySelector(tableSelector);
    if (!table) {
        showToast('No table found to export.', 'error');
        return;
    }
    const rows = Array.from(table.querySelectorAll('tr')).filter(r => r.style.display !== 'none');
    const csvLines = rows.map(row => {
        const cells = Array.from(row.querySelectorAll('th, td'));
        return cells
            .filter(c => !c.classList.contains('no-export'))
            .map(c => `"${c.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""')}"`)
            .join(',');
    });
    const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    showToast(`Exported ${filename}`, 'success');
}

/* ==========================================================================
   9. SERVICE WORKER REGISTRATION & PWA INSTALL PROMPT
   ========================================================================== */
let deferredGlobalPwaPrompt = null;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredGlobalPwaPrompt = e;
});

function registerPwaServiceWorker() {
    if ('serviceWorker' in navigator) {
        const baseUrl = window.SEAIT_BASE_URL || '';
        navigator.serviceWorker.register(`${baseUrl}/sw.js`).catch(() => {
            navigator.serviceWorker.register(`${baseUrl}/app/sw.js`).catch(() => {});
        });
    }
}

async function triggerGlobalPwaInstall() {
    document.getElementById('profileDropdownMenu')?.classList.remove('show');
    if (deferredGlobalPwaPrompt) {
        deferredGlobalPwaPrompt.prompt();
        const choice = await deferredGlobalPwaPrompt.userChoice;
        if (choice && choice.outcome === 'accepted') {
            deferredGlobalPwaPrompt = null;
            showToast('Installing SEAIT NSTP App...', 'success');
            return;
        }
    }
    openModal('pwaInstallGuideModal');
}
