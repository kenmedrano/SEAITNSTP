<?php
/**
 * SEAIT NSTP - Student App Messages
 * Threaded messaging for Student-to-Instructor communication only.
 * Mobile Messages Vibe with modern chat bubbles, responsive back navigation, and clean layout.
 */

require_once __DIR__ . '/../../config/auth.php';
$user = Auth::requireRole('student');
$uid = (int)$user['id'];

$pageTitle = 'Messages';
$activeTab = 'messages';
$toolbarShowSearch = false;
$toolbarRightHtml = '
    <button type="button" class="btn btn-primary" onclick="openModal(\'composeMessageModal\')">
        <i class="fa-solid fa-paper-plane"></i> Message Instructor
    </button>
';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidenav.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/toolbar.php';
?>

<main class="app-content" style="padding-bottom:calc(80px + env(safe-area-inset-bottom, 0px));">
    <div class="mobile-messenger-container" id="stuMsgLayout">
        <!-- Inbox / Conversations Pane -->
        <div class="card-container msg-inbox-pane">
            <div class="chat-header-bar">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div class="chat-avatar-circle" style="background:var(--primary-gradient);color:#fff;">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <div>
                        <h2 style="font-size:1.05rem;font-weight:800;color:var(--text-main);margin:0;">Instructor Messages</h2>
                        <span style="font-size:.74rem;color:var(--text-muted);">Direct Student &harr; Instructor</span>
                    </div>
                </div>
                <div style="display:flex;gap:6px;">
                    <button type="button" class="btn-icon" onclick="loadMessageThreads()" title="Refresh"><i class="fa-solid fa-arrows-rotate"></i></button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="openModal('composeMessageModal')" title="New Message">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                </div>
            </div>

            <div style="padding:10px 14px 4px;">
                <div class="toolbar-search" style="width:100%;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="messagesSearchInput" placeholder="Search conversations..." oninput="renderThreadsInbox(this.value)">
                </div>
            </div>

            <div id="threadsInboxList" class="chat-inbox-scroll"></div>
        </div>

        <!-- Chat Conversation Pane -->
        <div class="card-container msg-chat-pane">
            <!-- Empty Placeholder -->
            <div id="emptyThreadPlaceholder" class="empty-state" style="margin:auto;padding:32px 18px;">
                <div class="empty-state-icon" style="width:68px;height:68px;font-size:1.8rem;border-radius:50%;"><i class="fa-solid fa-chalkboard-user"></i></div>
                <h3 style="margin-top:14px;font-size:1.1rem;font-weight:700;">Message Your Instructor</h3>
                <p style="color:var(--text-muted);font-size:.84rem;max-width:320px;margin:6px auto 16px;">Select a thread or send a direct inquiry to your assigned NSTP Instructor.</p>
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('composeMessageModal')">
                    <i class="fa-solid fa-paper-plane"></i> Message Instructor
                </button>
            </div>

            <!-- Active Thread Box -->
            <div id="activeThreadPane" style="display:none;flex-direction:column;height:100%;">
                <!-- Chat Top App Bar -->
                <div class="chat-thread-topbar">
                    <button type="button" class="chat-back-btn" onclick="closeMobileChatPane()" aria-label="Back to conversations">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div class="chat-avatar-circle" id="activeContactAvatar" style="background:var(--primary-gradient);color:#fff;">
                        <span id="activeContactInitial">I</span>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div id="activeThreadSubject" class="chat-contact-name"></div>
                        <div id="activeThreadMeta" class="chat-contact-meta"></div>
                    </div>
                    <button type="button" class="btn-icon" onclick="openThreadConversation(currentThreadId)" title="Reload Messages">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                </div>

                <!-- Chat Message Stream -->
                <div id="activeThreadMessages" class="chat-messages-stream"></div>

                <!-- Modern Mobile Pill Reply Bar -->
                <div class="chat-input-wrapper">
                    <form onsubmit="submitThreadReply(event)" class="chat-pill-form">
                        <input type="hidden" id="replyThreadIdInput" value="0">
                        <textarea id="replyBodyTextarea" rows="1" class="chat-pill-textarea" placeholder="Type a message to instructor..." required oninput="autoGrowTextarea(this)"></textarea>
                        <button type="submit" class="chat-send-btn" title="Send Message">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Compose Modal -->
<div class="modal-backdrop" id="composeMessageModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fa-solid fa-paper-plane" style="color:var(--primary);margin-right:8px;"></i>Message NSTP Instructor</h3>
            <button type="button" class="modal-close-btn" data-close-modal="composeMessageModal">&times;</button>
        </div>
        <form onsubmit="submitNewMessage(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select NSTP Instructor *</label>
                    <select id="composeRecipientSelect" name="receiver_id" class="form-control" required>
                        <option value="">Select instructor...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject *</label>
                    <input type="text" name="subject" class="form-control" placeholder="e.g. Excuse Letter / Activity Submission Inquiry" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="body" rows="4" class="form-control" placeholder="Write your message to your instructor..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal="composeMessageModal">Cancel</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Modern Mobile Messages Layout & Vibe */
.mobile-messenger-container {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 16px;
    height: calc(100vh - 165px);
    min-height: 520px;
    max-height: 780px;
}
.msg-inbox-pane, .msg-chat-pane {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    height: 100%;
    margin-bottom: 0 !important;
}
.chat-header-bar {
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid var(--border-light);
}
.chat-avatar-circle {
    width: 40px;
    height: 40px;
    min-width: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    font-weight: 700;
}
.chat-inbox-scroll {
    flex: 1;
    overflow-y: auto;
    padding: 10px 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    -webkit-overflow-scrolling: touch;
}
.chat-thread-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 16px;
    cursor: pointer;
    background: var(--bg-surface);
    border: 1px solid var(--border-color);
    transition: all .18s ease;
}
.chat-thread-item:hover, .chat-thread-item.active {
    background: var(--primary-light);
    border-color: var(--primary);
    transform: translateY(-1px);
}
.chat-thread-topbar {
    padding: 12px 16px;
    background: var(--bg-surface);
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    gap: 12px;
}
.chat-back-btn {
    display: none;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    color: var(--text-main);
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.chat-contact-name {
    font-size: 0.94rem;
    font-weight: 800;
    color: var(--text-main);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.chat-contact-meta {
    font-size: 0.74rem;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.chat-messages-stream {
    flex: 1;
    overflow-y: auto;
    padding: 16px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    -webkit-overflow-scrolling: touch;
    background: radial-gradient(circle at top right, rgba(239,68,68,0.04), transparent 40%);
}
.chat-bubble-wrap {
    display: flex;
    flex-direction: column;
    max-width: 82%;
}
.chat-bubble-wrap.mine {
    align-self: flex-end;
    align-items: flex-end;
}
.chat-bubble-wrap.theirs {
    align-self: flex-start;
    align-items: flex-start;
}
.chat-bubble {
    padding: 10px 15px;
    font-size: 0.88rem;
    line-height: 1.45;
    word-break: break-word;
    overflow-wrap: anywhere;
}
.chat-bubble-wrap.mine .chat-bubble {
    background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
    color: #ffffff;
    border-radius: 18px 18px 4px 18px;
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.28);
}
.chat-bubble-wrap.theirs .chat-bubble {
    background: var(--bg-surface);
    color: var(--text-main);
    border: 1px solid var(--border-color);
    border-radius: 18px 18px 18px 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
[data-theme="light"] .chat-bubble-wrap.theirs .chat-bubble {
    background: #f1f5f9;
    border-color: #e2e8f0;
}
.chat-meta-time {
    font-size: 0.68rem;
    color: var(--text-subtle);
    margin-top: 3px;
    display: flex;
    align-items: center;
    gap: 4px;
}
.chat-input-wrapper {
    padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
    border-top: 1px solid var(--border-color);
    background: var(--bg-surface);
}
.chat-pill-form {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--bg-card);
    border: 1px solid rgba(239, 68, 68, 0.35);
    border-radius: 28px;
    padding: 4px 6px 4px 16px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
}
.chat-pill-textarea {
    flex: 1;
    border: none !important;
    background: transparent !important;
    color: var(--text-main) !important;
    font-size: 0.88rem;
    outline: none !important;
    resize: none;
    max-height: 80px;
    padding: 7px 0;
    line-height: 1.35;
    box-shadow: none !important;
}
.chat-send-btn {
    width: 36px;
    height: 36px;
    min-width: 36px;
    border-radius: 50%;
    background: var(--primary-gradient);
    color: #ffffff;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.88rem;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(239, 68, 68, 0.35);
    transition: transform .15s ease;
}
.chat-send-btn:active {
    transform: scale(0.92);
}

@media (max-width: 860px) {
    .mobile-messenger-container {
        grid-template-columns: 1fr !important;
        height: calc(100vh - 145px) !important;
        min-height: 480px;
    }
    .mobile-messenger-container.mobile-chat-active .msg-inbox-pane {
        display: none !important;
    }
    .mobile-messenger-container:not(.mobile-chat-active) .msg-chat-pane {
        display: none !important;
    }
    .chat-back-btn {
        display: inline-flex !important;
    }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
const CURRENT_USER_ID = <?= $uid ?>;
let cachedThreads = [];
let currentThreadId = 0;

document.addEventListener('DOMContentLoaded', () => {
    loadMessageThreads();
    loadMessageContacts();
});

function autoGrowTextarea(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 80) + 'px';
}

async function loadMessageContacts() {
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_contacts`);
    const data = await res.json();
    if (data.success) {
        const sel = document.getElementById('composeRecipientSelect');
        sel.innerHTML = '<option value="">Select instructor...</option>' + data.contacts.map(c => {
            const blockNote = c.block_name ? ` (${c.block_name})` : '';
            return `<option value="${c.id}">${escapeHtml(c.full_name)} — NSTP Instructor${escapeHtml(blockNote)}</option>`;
        }).join('');
    }
}

async function loadMessageThreads() {
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_threads`);
    const data = await res.json();
    if (data.success) {
        cachedThreads = data.threads || [];
        renderThreadsInbox(document.getElementById('messagesSearchInput')?.value || '');
        if (currentThreadId > 0) openThreadConversation(currentThreadId);
    }
}

function renderThreadsInbox(query = '') {
    const q = query.toLowerCase().trim();
    const list = document.getElementById('threadsInboxList');
    const items = cachedThreads.filter(t => !q || (t.subject && t.subject.toLowerCase().includes(q)) || (t.sender_name && t.sender_name.toLowerCase().includes(q)) || (t.receiver_name && t.receiver_name.toLowerCase().includes(q)));
    if (items.length === 0) {
        list.innerHTML = '<div class="empty-state" style="padding:24px 12px;"><p style="color:var(--text-muted);font-size:.84rem;">No messages with your instructor yet.</p></div>';
        return;
    }
    list.innerHTML = items.map(t => {
        const active = Number(t.id) === Number(currentThreadId);
        const unread = Number(t.unread_for_me || 0);
        const otherParty = Number(t.sender_id) === CURRENT_USER_ID ? t.receiver_name : t.sender_name;
        const initial = (otherParty || 'I').charAt(0).toUpperCase();
        return `
            <div class="chat-thread-item ${active ? 'active' : ''}" onclick="openThreadConversation(${t.id})">
                <div class="chat-avatar-circle" style="background:${active ? 'var(--primary)' : 'var(--bg-card)'};border:1px solid var(--border-color);color:${active ? '#fff' : 'var(--primary)'};">
                    ${escapeHtml(initial)}
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                        <strong style="font-size:.88rem;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(otherParty)}</strong>
                        ${unread > 0 ? `<span class="badge badge-failed" style="font-size:.65rem;padding:2px 6px;">${unread} new</span>` : ''}
                    </div>
                    <div style="font-size:.78rem;color:var(--primary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">${escapeHtml(t.subject)}</div>
                    <div style="font-size:.75rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">${escapeHtml(t.latest_snippet || t.body)}</div>
                </div>
            </div>
        `;
    }).join('');
}

async function openThreadConversation(threadId) {
    currentThreadId = threadId;
    document.getElementById('stuMsgLayout')?.classList.add('mobile-chat-active');
    renderThreadsInbox(document.getElementById('messagesSearchInput')?.value || '');
    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php?action=get_thread&thread_id=${threadId}`);
    const data = await res.json();
    if (!data.success) return;

    document.getElementById('emptyThreadPlaceholder').style.display = 'none';
    document.getElementById('activeThreadPane').style.display = 'flex';
    document.getElementById('replyThreadIdInput').value = threadId;
    
    const otherParty = Number(data.root.sender_id) === CURRENT_USER_ID ? data.root.receiver_name : data.root.sender_name;
    document.getElementById('activeContactInitial').textContent = (otherParty || 'I').charAt(0).toUpperCase();
    document.getElementById('activeThreadSubject').textContent = otherParty;
    document.getElementById('activeThreadMeta').textContent = `${data.root.subject} • ${data.root.created_at}`;

    const box = document.getElementById('activeThreadMessages');
    box.innerHTML = data.messages.map(m => {
        const mine = Number(m.sender_id) === CURRENT_USER_ID;
        return `
            <div class="chat-bubble-wrap ${mine ? 'mine' : 'theirs'}">
                <div class="chat-bubble">
                    ${escapeHtml(m.body)}
                </div>
                <div class="chat-meta-time">
                    ${escapeHtml(m.sender_name)} &bull; ${escapeHtml(m.created_at)}
                    ${mine ? '<i class="fa-solid fa-check-double" style="color:var(--primary);margin-left:2px;"></i>' : ''}
                </div>
            </div>
        `;
    }).join('');
    box.scrollTop = box.scrollHeight;
}

function closeMobileChatPane() {
    document.getElementById('stuMsgLayout')?.classList.remove('mobile-chat-active');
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
        showToast(data.message || 'Error sending message', 'error');
    }
}

async function submitThreadReply(e) {
    e.preventDefault();
    const textarea = document.getElementById('replyBodyTextarea');
    const body = textarea.value.trim();
    if (!body) return;

    const fd = new FormData();
    fd.append('csrf_token', window.SEAIT_CSRF_TOKEN);
    fd.append('action', 'reply');
    fd.append('thread_id', document.getElementById('replyThreadIdInput').value);
    fd.append('body', body);

    const res = await fetch(`${window.SEAIT_BASE_URL}/api/messages.php`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        textarea.value = '';
        textarea.style.height = 'auto';
        openThreadConversation(currentThreadId);
        loadMessageThreads();
    }
}
</script>
