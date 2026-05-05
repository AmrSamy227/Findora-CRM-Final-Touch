// ============================================================
// JS/notifications.js — DB Integration (Legacy UI Logic)
// ============================================================

const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);
const BASE_URL = window.BASE_URL || '';

let currentFilter = "all";
let notificationsData = [];

// ── 1. HELPERS ──────────────────────────────
function iconFor(type) {
  const m = {
    project: "📁",
    unit: "🏠",
    deal: "💼",
    agent: "👤",
    event: "📅",
    system: "⚙️"
  };
  return m[type] || "🔔";
}

function timeAgo(ts) {
  if (!ts) return '';
  const d = new Date(ts.replace(' ', 'T')); // Handle SQL format
  const now = new Date();
  const diff = now - d;
  const mins = Math.floor(diff / 60000);
  const hrs = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);
  if (mins < 1) return "just now";
  if (mins < 60) return `${mins}m ago`;
  if (hrs < 24) return `${hrs}h ago`;
  if (days < 7) return `${days}d ago`;
  return d.toLocaleDateString();
}

// ── 2. DATA LOADING ─────────────────────────────────────────
async function loadNotifications() {
    try {
        const response = await fetch(`${BASE_URL}/api/notifications/list.php`);
        const result = await response.json();
        if (result.success && result.data && result.data.notifications) {
            notificationsData = result.data.notifications;
            render();
        }
    } catch (e) {
        console.error("Error loading notifications:", e);
    }
}

// ── 3. RENDERING ───────────────────────────────────────────
function render() {
  const all = [...notificationsData].sort(
    (a, b) => new Date(b.created_at) - new Date(a.created_at)
  );

  const unread = all.filter((n) => parseInt(n.is_read) === 0).length;
  $("#unreadCount").textContent = unread;

  // Global counter update if present
  if (typeof updateNotificationCounter === "function") {
    updateNotificationCounter();
  }

  const filtered =
    currentFilter === "all"
      ? all
      : all.filter((n) => String(n.type) === String(currentFilter));

  const container = $("#notificationsList");
  if (!filtered.length) {
    container.innerHTML = `
      <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <div class="fw-bold mb-1">No notifications</div>
        <div class="small muted">Try another filter.</div>
      </div>
    `;
    return;
  }

  container.innerHTML = filtered
    .map((n) => {
      const isRead = parseInt(n.is_read) === 1;
      // Note: n.body is the backend column name, n.text was the legacy one
      const textContent = n.body || "";
      const agentText = n.agent_name ? `<span class="meta-agent">• Agent: ${n.agent_name}</span>` : "";

      return `
        <div class="notif-card ${isRead ? "" : "unread"}" data-id="${n.id}">
          <div class="notif-icon">${iconFor(n.type)}</div>
          <div class="notif-body">
            <div class="notif-title">${n.title || "Notification"}</div>
            <div class="notif-text">${textContent} ${agentText}</div>
            <div class="notif-meta">
              <span class="type-pill">${String(n.type || "info").toUpperCase()}</span>
              <span>${timeAgo(n.created_at)}</span>
            </div>
          </div>
          <div class="notif-actions">
            <button class="action-btn mark-btn" title="Mark as read" onclick="event.stopPropagation(); markRead('${n.id}')">
              ${isRead ? "✓✓" : "✓"}
            </button>
            <button class="action-btn del-btn" title="Delete" onclick="event.stopPropagation(); delOne('${n.id}')">
              ✕
            </button>
          </div>
        </div>
      `;
    })
    .join("");

  // Add click listener to the card itself
  container.querySelectorAll(".notif-card").forEach((card) => {
    card.addEventListener("click", (e) => {
      if (e.target.closest(".notif-actions")) return;
      markRead(card.dataset.id);
    });
  });
}

// ── 4. API ACTIONS ─────────────────────────────────────────
async function markRead(id) {
    try {
        const res = await fetch(`${BASE_URL}/api/notifications/mark_read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        if(result.success) {
            // Optimistic update or reload
            await loadNotifications();
        }
    } catch(err) {
        console.error(err);
    }
}

async function markAllRead() {
    try {
        const res = await fetch(`${BASE_URL}/api/notifications/mark_read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: 0 })
        });
        const result = await res.json();
        if(result.success) {
            await loadNotifications();
        }
    } catch(err) {
        console.error(err);
    }
}

async function delOne(id) {
    try {
        const res = await fetch(`${BASE_URL}/api/notifications/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        if(result.success) {
            await loadNotifications();
        }
    } catch(err) {
        console.error(err);
    }
}

async function clearAll() {
    const ok = confirm("Clear all notifications?");
    if (!ok) return;

    try {
        const res = await fetch(`${BASE_URL}/api/notifications/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: 0 })
        });
        const result = await res.json();
        if(result.success) {
            await loadNotifications();
        }
    } catch(err) {
        console.error(err);
    }
}

// ── 5. UI INTERACTIONS ─────────────────────────────────────
function setFilter(type, btn) {
  currentFilter = type;
  $$(".filter-chip").forEach((b) => b.classList.remove("active"));
  btn.classList.add("active");
  render();
}

document.addEventListener("DOMContentLoaded", () => {
  $$(".filter-chip").forEach((btn) => {
    btn.addEventListener("click", () => setFilter(btn.dataset.filter, btn));
  });

  $("#markAllBtn").addEventListener("click", markAllRead);
  $("#clearAllBtn")?.addEventListener("click", clearAll);

  loadNotifications();
});

document.addEventListener("visibilitychange", () => {
  if (!document.hidden) loadNotifications();
});
