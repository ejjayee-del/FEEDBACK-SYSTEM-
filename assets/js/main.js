/**
 * main.js – FeedbackHub frontend logic
 * Handles: threaded comments, reactions, badge rendering, notifications
 */

// ── Utility ──────────────────────────────────────────────────────────────────
function apiPost(endpoint, params) {
  params.auth_context = typeof AUTH_CONTEXT !== 'undefined' ? AUTH_CONTEXT : 'user';
  return fetch(BASE + endpoint, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Auth-Context': params.auth_context
    },
    body: new URLSearchParams(params).toString()
  }).then(r => r.json());
}

function apiGet(endpoint, params) {
  params.auth_context = typeof AUTH_CONTEXT !== 'undefined' ? AUTH_CONTEXT : 'user';
  return fetch(BASE + endpoint + '?' + new URLSearchParams(params).toString()).then(r => r.json());
}

// ── Badge rendering ───────────────────────────────────────────────────────────
function renderBadge(badge) {
  if (!badge) return '';
  return `<span class="rank-badge" style="background:${badge.bg};color:${badge.color};">${badge.name}</span>`;
}

// ── Thread builder ────────────────────────────────────────────────────────────
function buildTree(comments) {
  const map = {}, roots = [];
  comments.forEach(c => { c.children = []; map[c.comment_id] = c; });
  comments.forEach(c => {
    if (c.parent_comment_id && map[c.parent_comment_id]) {
      map[c.parent_comment_id].children.push(c);
    } else if (!c.parent_comment_id) {
      roots.push(c);
    }
  });
  return roots;
}

function renderComment(c, postId, depth = 0) {
  const indent = depth > 0 ? 'margin-left:32px;border-left:2px solid #e4e6ea;padding-left:12px;' : '';
  const initial = c.is_admin ? 'A' : c.author.charAt(0).toUpperCase();
  const avatarClass = c.is_admin ? 'user-avatar admin-badge' : 'user-avatar';
  const displayName = c.is_admin
    ? `<strong>${escHtml(c.author)}</strong> <span class="badge badge-admin">Admin</span>`
    : `<a href="${BASE}/profile/view.php?username=${encodeURIComponent(c.username)}"
          style="font-weight:600;color:#1877f2;text-decoration:none;"
          title="View ${escHtml(c.author)}'s profile">${escHtml(c.author)}</a>`;

  const badge = renderBadge(c.badge);
  const canEdit   = c.is_owner && !c.is_admin;
  const canDelete = c.is_owner || (typeof AUTH_CONTEXT !== 'undefined' && AUTH_CONTEXT === 'admin');

  const html = `
    <div class="comment-item" id="cmt-${c.comment_id}" style="${indent}">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:6px;">
        <div style="display:flex;align-items:center;gap:8px;">
          <div class="${avatarClass}" style="width:32px;height:32px;font-size:13px;">${initial}</div>
          <div>
            ${displayName} ${badge}
            <div style="font-size:11px;color:#aaa;margin-top:1px;">${c.created_at}</div>
          </div>
        </div>
        <div style="display:flex;gap:6px;">
          ${canEdit   ? `<button class="post-btn" style="font-size:12px;" onclick="editComment(${c.comment_id}, ${postId})">✏️ Edit</button>` : ''}
          ${canDelete ? `<button class="post-btn" style="font-size:12px;color:#c5221f;" onclick="deleteComment(${c.comment_id}, ${postId})">🗑</button>` : ''}
        </div>
      </div>
      <div class="comment-text" id="ctext-${c.comment_id}" style="margin:8px 0 6px 40px;font-size:14px;">${escHtml(c.text).replace(/\n/g,'<br>')}</div>
      <div style="margin-left:40px;">
        <button class="post-btn" style="font-size:12px;" onclick="toggleReplyForm(${c.comment_id}, ${postId})">↩ Reply</button>
      </div>
      <div id="reply-form-${c.comment_id}" style="display:none;margin:8px 0 0 40px;">
        <textarea id="reply-text-${c.comment_id}" rows="2" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:8px;font-size:13px;" placeholder="Write a reply..."></textarea>
        <div style="display:flex;align-items:center;gap:10px;margin-top:4px;">
          <label style="font-size:12px;color:#65676b;">
            <input type="checkbox" id="reply-anon-${c.comment_id}" checked> 🔒 Anonymous
          </label>
          <button class="btn btn-primary btn-sm" style="font-size:12px;" onclick="submitReply(${c.comment_id}, ${postId})">Reply</button>
          <button class="btn btn-secondary btn-sm" style="font-size:12px;" onclick="toggleReplyForm(${c.comment_id}, ${postId})">Cancel</button>
        </div>
      </div>
      <div id="children-${c.comment_id}"></div>
    </div>`;

  return html;
}

function renderTree(nodes, postId, depth = 0) {
  let html = '';
  nodes.forEach(c => {
    html += renderComment(c, postId, depth);
  });
  return html;
}

function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

// ── Load comments ─────────────────────────────────────────────────────────────
function loadComments(postId) {
  apiGet('/api/comments.php', { action: 'get_comments', post_id: postId }).then(data => {
    if (!data.success) return;
    const list  = document.getElementById('comments-list-' + postId);
    if (!list) return;
    const tree  = buildTree(data.comments);
    list.innerHTML = tree.length === 0
      ? '<p style="color:#65676b;font-size:13px;padding:8px 0;">Be the first to comment!</p>'
      : renderTreeWithChildren(tree, postId);
    updateCommentCount(postId, data.comments.length);
  });
}

function renderTreeWithChildren(nodes, postId, depth = 0) {
  let html = '';
  nodes.forEach(c => {
    html += renderComment(c, postId, depth);
    if (c.children && c.children.length > 0) {
      // Inject children into the placeholder — we'll do this after setting innerHTML
      html = html.replace(`<div id="children-${c.comment_id}"></div>`,
        `<div id="children-${c.comment_id}">${renderTreeWithChildren(c.children, postId, depth+1)}</div>`);
    }
  });
  return html;
}

function updateCommentCount(postId, count) {
  const el = document.getElementById('ccount-' + postId);
  if (el) el.textContent = count;
}

// ── Toggle comments panel ─────────────────────────────────────────────────────
document.addEventListener('click', e => {
  if (e.target.matches('.toggle-comments-btn')) {
    const postId = e.target.dataset.postId;
    const section = document.getElementById('comments-' + postId);
    const visible  = section.style.display !== 'none';
    section.style.display = visible ? 'none' : 'block';
    if (!visible) loadComments(postId);
  }
});

// ── Submit top-level comment ──────────────────────────────────────────────────
function submitComment(postId) {
  const text = document.getElementById('ctext-' + postId)?.value?.trim();
  const anon = document.getElementById('anon-' + postId)?.checked ? '1' : '0';
  if (!text) { alert('Please write something before posting.'); return; }

  apiPost('/api/comments.php', {
    action: 'add_comment', post_id: postId, comment_text: text, is_anonymous: anon
  }).then(d => {
    if (d.success) {
      document.getElementById('ctext-' + postId).value = '';
      loadComments(postId);
    } else { alert(d.message); }
  });
}

// ── Reply form toggle ─────────────────────────────────────────────────────────
function toggleReplyForm(cid, postId) {
  const form = document.getElementById('reply-form-' + cid);
  form.style.display = form.style.display === 'none' ? 'block' : 'none';
  if (form.style.display === 'block') document.getElementById('reply-text-' + cid)?.focus();
}

// ── Submit reply ──────────────────────────────────────────────────────────────
function submitReply(parentCid, postId) {
  const text = document.getElementById('reply-text-' + parentCid)?.value?.trim();
  const anon = document.getElementById('reply-anon-' + parentCid)?.checked ? '1' : '0';
  if (!text) { alert('Please write a reply.'); return; }

  apiPost('/api/comments.php', {
    action: 'reply_comment',
    post_id: postId,
    parent_comment_id: parentCid,
    comment_text: text,
    is_anonymous: anon
  }).then(d => {
    if (d.success) {
      document.getElementById('reply-text-' + parentCid).value = '';
      toggleReplyForm(parentCid, postId);
      loadComments(postId);
    } else { alert(d.message); }
  });
}

// ── Edit comment ──────────────────────────────────────────────────────────────
function editComment(cid, postId) {
  const textEl = document.getElementById('ctext-' + cid);
  const current = textEl.textContent.trim();
  const newText = prompt('Edit your comment:', current);
  if (newText === null || newText.trim() === '') return;

  apiPost('/api/comments.php', {
    action: 'update_comment', comment_id: cid, comment_text: newText.trim()
  }).then(d => {
    if (d.success) loadComments(postId);
    else alert(d.message);
  });
}

// ── Delete comment ────────────────────────────────────────────────────────────
function deleteComment(cid, postId) {
  if (!confirm('Delete this comment?')) return;
  apiPost('/api/comments.php', { action: 'delete_comment', comment_id: cid }).then(d => {
    if (d.success) loadComments(postId);
    else alert(d.message);
  });
}

// ── Reactions ─────────────────────────────────────────────────────────────────
document.addEventListener('click', e => {
  if (e.target.matches('.react-btn')) {
    const postId   = e.target.dataset.postId;
    const reaction = e.target.dataset.reaction;
    apiPost('/api/reactions.php', { action: 'react', post_id: postId, reaction_type: reaction }).then(d => {
      if (d.success) {
        document.getElementById('likes-' + postId).textContent    = d.likes;
        document.getElementById('dislikes-' + postId).textContent = d.dislikes;
        // Toggle active classes
        const btns = document.querySelectorAll(`.react-btn[data-post-id="${postId}"]`);
        btns.forEach(b => { b.classList.remove('active-like','active-dislike'); });
        if (d.toggled === 'on' || d.toggled === 'switched') {
          e.target.classList.add(reaction === 'like' ? 'active-like' : 'active-dislike');
        }
      }
    });
  }
});

// ── Notifications ─────────────────────────────────────────────────────────────
const bellBtn      = document.getElementById('notifBellBtn');
const notifDropdown = document.getElementById('notifDropdown');

if (bellBtn && notifDropdown) {
  bellBtn.addEventListener('click', e => {
    e.stopPropagation();
    const isOpen = notifDropdown.style.display !== 'none';
    notifDropdown.style.display = isOpen ? 'none' : 'block';
    if (!isOpen) fetchNotifications();
  });

  document.addEventListener('click', e => {
    if (!notifDropdown.contains(e.target) && e.target !== bellBtn) {
      notifDropdown.style.display = 'none';
    }
  });
}

function fetchNotifications() {
  apiGet('/api/notifications.php', { action: 'get_notifications' }).then(d => {
    if (!d.success || !notifDropdown) return;
    const dot = document.querySelector('.notif-dot');
    if (dot) dot.remove();

    if (d.notifications.length === 0) {
      notifDropdown.innerHTML = '<div style="padding:16px;color:#65676b;font-size:13px;">No notifications yet</div>';
      return;
    }

    notifDropdown.innerHTML = d.notifications.map(n => `
      <div class="notif-item ${n.is_read ? '' : 'notif-unread'}" style="padding:10px 14px;border-bottom:1px solid #f0f2f5;font-size:13px;cursor:pointer;"
           onclick="window.location.href='${BASE}/user/dashboard.php#post-${n.post_id}'">
        <div style="font-weight:${n.is_read ? '400':'600'};">
          ${n.type === 'reply' ? '↩ Reply' : '💬 New comment'}
          on <em>${escHtml(n.post_title)}</em>
        </div>
        <div style="color:#65676b;font-size:11px;margin-top:2px;">by ${escHtml(n.actor)} · ${n.created_at}</div>
      </div>
    `).join('');
  });
}

// Poll unread count every 60s
function pollNotifCount() {
  if (!bellBtn) return;
  apiGet('/api/notifications.php', { action: 'get_unread_count' }).then(d => {
    if (d.success && d.count > 0) {
      let dot = document.querySelector('.notif-dot');
      if (!dot) {
        dot = document.createElement('span');
        dot.className = 'notif-dot';
        bellBtn.appendChild(dot);
      }
      dot.textContent = d.count;
    }
  });
}
setInterval(pollNotifCount, 60000);
