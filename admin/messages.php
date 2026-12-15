<?php
/**
 * SEAIT NSTP - Admin Messages (§3.3)
 * Inbox + conversation thread view with reply, compose new (choose any instructor/student).
 */

require_once __DIR__ . '/../config/auth.php';
$user = Auth::requireRole('admin');
$pdo = Database::getConnection();
$uid = (int)$user['id'];

$pageTitle = 'Messages';
$activeTab = 'messages';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <button type="button" class="btn btn-primary" onclick="openModal(\'composeMessageModal\')">
        <i class="fa-solid fa-paper-plane"></i> Compose Message
    </button>
';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidenav.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/toolbar.php';
?>

<main class="app-content">
    <div style="display:grid;grid-template-columns:360px 1fr;gap:20px;min-height:560px;" class="messages-split-grid" id="adminMsgLayout">
        <!-- Left: Thread Inbox -->
        <div class="card-container msg-inbox-pane" style="display:flex;flex-direction:column;">
            <div class="card-header-block" style="padding:16px 20px;">
                <div>
                    <h2 class="card-title-text"><i class="fa-solid fa-inbox" style="color:var(--primary);margin-right:8px;"></i>Inbox &amp; Threads</h2>
                    <span class="card-subtitle-text">Instructors &amp; Students</span>
                </div>
                <button type="button" class="btn-icon" onclick="loadMessageThreads()" title="Refresh">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
            <div id="threadsInboxList" style="flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px;max-height:560px;"></div>
        </div>

        <!-- Right: Active Thread View -->
        <div class="card-container msg-chat-pane" style="display:flex;flex-direction:column;">
            <div id="emptyThreadPlaceholder" class="empty-state" style="margin:auto;">
                <div class="empty-state-icon"><i class="fa-solid fa-comments"></i></div>
                <h3 style="font-size:1.1rem;font-weight:700;">Select a Conversation</h3>
                <p style="color:var(--text-muted);font-size:.86rem;max-width:380px;">Choose a message thread from the inbox on the left or compose a new message to any instructor or student.</p>
                <button type="button" class="btn btn-primary" onclick="openModal('composeMessageModal')">
                    <i class="fa-solid fa-paper-plane"></i> Compose New Message
                </button>
            </div>

            <div id="activeThreadPane" style="display:none;flex-direction:column;height:100%;">
                <div class="card-header-block" style="background:var(--bg-surface);">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <button type="button" class="btn btn-secondary btn-sm mobile-back-inbox-btn" onclick="document.getElementById('adminMsgLayout')?.classList.remove('mobile-chat-active')" style="display:none;">
                            <i class="fa-solid fa-arrow-left"></i>
                        </button>
                        <div>
                            <h3 id="activeThreadSubject" class="card-title-text"></h3>
                            <span id="activeThreadMeta" class="card-subtitle-text"></span>
                        </div>
                    </div>
                    <span id="activeThreadBadge" class="badge badge-cwts"></span>
                </div>

                <div id="activeThreadMessages" style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:14px;max-height:420px;"></div>

                <div style="padding:16px 20px;border-top:1px solid var(--border-color);background:var(--bg-surface);">
                    <form onsubmit="submitThreadReply(event)" style="display:flex;gap:10px;align-items:flex-end;">
                        <input type="hidden" id="replyThreadIdInput" value="0">
                        <textarea id="replyBodyTextarea" rows="2" class="form-control" placeholder="Write a reply..." required style="flex:1;"></textarea>
                        <button type="submit" class="btn btn-primary" style="height:44px;">
                            <i class="fa-solid fa-paper-plane"></i> Reply
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Compose New Message Modal -->
<div class="modal-backdrop" id="composeMessageModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-paper-plane" style="color:var(--primary);margin-right:8px;"></i>Compose New Message</h3>
            <button type="button" class="modal-close-btn" data-close-modal="composeMessageModal">&times;</button>
        </div>
        <form onsubmit="submitNewMessage(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Recipient (Instructor or Student)</label>
                    <select id="composeRecipientSelect" name="receiver_id" class="form-control" required>
                        <option value="">Select recipient...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" id="composeSubjectInput" class="form-control" placeholder="Enter message subject" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message</label>
                    <textarea name="body" id="composeBodyInput" rows="4" class="form-control" placeholder="Type your message..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="composeMessageModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Send</button>
            </div>
        </form>
    </div>
</div>

<style>
@media (max-width: 900px) {
    .messages-split-grid { grid-template-columns: 1fr !important; min-height: auto !important; }
    .messages-split-grid.mobile-chat-active .msg-inbox-pane { display: none !important; }
    .messages-split-grid:not(.mobile-chat-active) .msg-chat-pane { display: none !important; }
    .mobile-back-inbox-btn { display: inline-flex !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const CURRENT_USER_ID = <?= $uid ?>;
let cachedThreads = [];
let currentThreadId = 0;

document.addEventListener('DOMContentLoaded', () => {
    loadMessageThreads();
    loadMessageContacts();
    document.getElementById('tableSearchInput')?.addEventListener('input', (e) => {
        renderThreadsInbox(e.target.value);
    });
});

async function loadMessageContacts() {
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_contacts`);
    const data = await res.json();
    if (data.success) {
        const sel = document.getElementById('composeRecipientSelect');
        sel.innerHTML = '<option value="">Select recipient...</option>' + data.contacts.map(c => {
            const meta = c.role === 'instructor' ? 'Instructor' : `Student • ${c.block_name || 'Unassigned'} (${c.student_id_number || ''})`;
            return `<option value="${c.id}">${escapeHtml(c.full_name)} — ${escapeHtml(meta)}</option>`;
        }).join('');
    }
}

async function loadMessageThreads() {
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_threads`);
    const data = await res.json();
    if (data.success) {
        cachedThreads = data.threads || [];
        renderThreadsInbox(document.getElementById('tableSearchInput')?.value || '');
        if (currentThreadId > 0) openThreadConversation(currentThreadId);
    }
}

function renderThreadsInbox(query = '') {
    const q = query.toLowerCase().trim();
    const list = document.getElementById('threadsInboxList');
    const items = cachedThreads.filter(t =>
        !q ||
        (t.subject && t.subject.toLowerCase().includes(q)) ||
        (t.sender_name && t.sender_name.toLowerCase().includes(q)) ||
        (t.receiver_name && t.receiver_name.toLowerCase().includes(q)) ||
        (t.latest_snippet && t.latest_snippet.toLowerCase().includes(q))
    );

    if (items.length === 0) {
        list.innerHTML = '<div class="empty-state"><p style="color:var(--text-muted);font-size:.84rem;">No conversations found.</p></div>';
        return;
    }

    list.innerHTML = items.map(t => {
        const active = Number(t.id) === Number(currentThreadId);
        const unread = Number(t.unread_for_me || 0);
        return `
            <div onclick="openThreadConversation(${t.id})" style="padding:12px 14px;border-radius:14px;cursor:pointer;background:${active ? 'var(--primary-light)' : 'var(--bg-surface)'};border:1px solid ${active ? 'var(--primary)' : 'var(--border-color)'};display:flex;flex-direction:column;gap:4px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <span style="font-weight:700;font-size:.86rem;color:var(--text-main);">${escapeHtml(t.sender_name)} &rarr; ${escapeHtml(t.receiver_name)}</span>
                    ${unread > 0 ? `<span class="badge badge-failed">${unread} new</span>` : ''}
                </div>
                <div style="font-size:.82rem;font-weight:600;color:var(--primary);">${escapeHtml(t.subject)}</div>
                <div style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(t.latest_snippet || t.body)}</div>
            </div>
        `;
    }).join('');
}

async function openThreadConversation(threadId) {
    currentThreadId = threadId;
    document.getElementById('adminMsgLayout')?.classList.add('mobile-chat-active');
    renderThreadsInbox(document.getElementById('tableSearchInput')?.value || '');
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_thread&thread_id=${threadId}`);
    const data = await res.json();
    if (!data.success) return;

    document.getElementById('emptyThreadPlaceholder').style.display = 'none';
    const pane = document.getElementById('activeThreadPane');
    pane.style.display = 'flex';
    document.getElementById('replyThreadIdInput').value = threadId;
    document.getElementById('activeThreadSubject').textContent = data.root.subject;
    document.getElementById('activeThreadMeta').textContent = `${data.root.sender_name} (${data.root.sender_role}) • ${data.root.receiver_name} (${data.root.receiver_role})`;
    document.getElementById('activeThreadBadge').textContent = `Thread #${threadId}`;

    const box = document.getElementById('activeThreadMessages');
    box.innerHTML = data.messages.map(m => {
        const mine = Number(m.sender_id) === CURRENT_USER_ID;
        return `
            <div style="align-self:${mine ? 'flex-end' : 'flex-start'};max-width:78%;display:flex;flex-direction:column;gap:4px;">
                <div style="padding:12px 16px;border-radius:16px;background:${mine ? 'var(--primary)' : 'var(--bg-surface)'};color:${mine ? '#fff' : 'var(--text-main)'};border:1px solid ${mine ? 'var(--primary)' : 'var(--border-color)'};font-size:.88rem;line-height:1.5;">
                    ${escapeHtml(m.body)}
                </div>
                <span style="font-size:.7rem;color:var(--text-subtle);text-align:${mine ? 'right' : 'left'};">
                    ${escapeHtml(m.sender_name)} • ${escapeHtml(m.created_at)}
                </span>
            </div>
        `;
    }).join('');
    box.scrollTop = box.scrollHeight;
}

async function submitNewMessage(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'compose');
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        e.target.reset();
        closeModal('composeMessageModal');
        currentThreadId = data.thread_id;
        loadMessageThreads();
    } else {
        showToast(data.message || 'Failed to send message', 'error');
    }
}

async function submitThreadReply(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'reply');
    fd.append('thread_id', document.getElementById('replyThreadIdInput').value);
    fd.append('body', document.getElementById('replyBodyTextarea').value);
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        document.getElementById('replyBodyTextarea').value = '';
        openThreadConversation(currentThreadId);
        loadMessageThreads();
    } else {
        showToast(data.message || 'Error sending reply', 'error');
    }
}
</script>
