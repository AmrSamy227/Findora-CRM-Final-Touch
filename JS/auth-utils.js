// ============================================================
//  JS/auth-utils.js  — Role-Based Auth Utilities
// ============================================================

window.BASE_URL = window.BASE_URL || "/findoraa-crm";

const ROLE_PERMISSIONS = {
  admin: { allow: ["*"], deny: [] },

  hr: {
    allow: [
      "hr-dashboard.html",
      "reports.html",
      "calendar.html",
      "notifications.html",
    ],
    deny: [],
  },

  agent: {
    allow: ["*"],
    deny: [
      "dashbord.html",
      "hr-dashboard.html",
      "reports.html",
    ],
  },
};

// ── Auth State ────────────────────────────────────────────────
window.__user = null;
window.__csrfToken = null;

function getCurrentUser() {
  return window.__user;
}

// ── FIXED ACCESS LOGIC ────────────────────────────────────────
function hasAccess(pageName) {
  const user = getCurrentUser();
  if (!user) return false;

  const perms = ROLE_PERMISSIONS[user.role];
  if (!perms) return false;

  const page = pageName.toLowerCase();

  // 🔥 1. DENY ALWAYS FIRST (CRITICAL FIX)
  if (perms.deny && perms.deny.map(p => p.toLowerCase()).includes(page)) {
    return false;
  }

  // 🔥 2. ADMIN / FULL ACCESS
  if (perms.allow && perms.allow.includes("*")) {
    return true;
  }

  // 🔥 3. NORMAL ALLOW CHECK
  if (perms.allow) {
    const isAllowed = perms.allow.map(p => p.toLowerCase()).includes(page);
    // console.log(`Checking ${page} against allow list: ${isAllowed}`);
    return isAllowed;
  }

  return false;
}

// ── NAV CONTROL (FIXED: remove instead of hide) ──────────────
function applyRoleBasedNav() {
  const user = getCurrentUser();
  
  // 1. Handle Public vs Private links
  document.querySelectorAll("[data-auth]").forEach((el) => {
    const authType = el.getAttribute("data-auth");
    if (user && authType === "public") {
      el.remove(); // Hide landing page links when logged in
    }
    if (!user && authType === "private") {
      el.remove(); // Hide dashboard links when logged out
    }
  });

  if (!user) return;

  // 2. Handle Profile Info
  const nameEl = document.getElementById("nav-user-name");
  if (nameEl) nameEl.textContent = user.name;

  const roleEl = document.getElementById("nav-user-role");
  if (roleEl) roleEl.textContent = user.role.toUpperCase();

  const avatarEl = document.getElementById("nav-user-avatar");
  if (avatarEl && user.avatar_path) {
    avatarEl.src = window.BASE_URL + "/" + user.avatar_path;
  }

  // 3. Handle Role-Based page visibility
  document.querySelectorAll("[data-page]").forEach((el) => {
    const page = el.getAttribute("data-page");
    if (!page) return;

    if (!hasAccess(page)) {
      el.remove(); 
    }
  });
}

// ── PAGE GUARD ────────────────────────────────────────────────
function guardPage() {
  const user = getCurrentUser();
  if (!user) {
    window.location.href = window.BASE_URL + "/login.html";
    return;
  }

  const pageName = window.location.pathname.split("/").pop() || "index.html";

  if (!hasAccess(pageName)) {
    const perms = ROLE_PERMISSIONS[user.role];

    const fallback =
      perms?.defaultPage ||
      (perms?.allow?.[0] !== "*" ? perms?.allow?.[0] : "dashbord.html") ||
      "login.html";

    window.location.href = window.BASE_URL + "/" + fallback;
  }
}

// ── NOTIFICATION BADGE ────────────────────────────────────────
async function updateNotificationCounter() {
  try {
    const res = await fetch(window.BASE_URL + "/api/notifications/count.php");
    const json = await res.json();
    if (json.success) {
      const count = json.data.unread_count;
      const counter = document.querySelector(".notification-counter");
      if (counter) {
        if (count > 0) {
          counter.textContent = count;
          counter.style.display = "inline-block";
        } else {
          counter.style.display = "none";
        }
      }
    }
  } catch (err) {
    console.error("Failed to update notification counter:", err);
  }
}

// ── INIT AUTH (ORDER FIXED) ───────────────────────────────────
document.addEventListener("DOMContentLoaded", async () => {
  const publicPages = ["login.html", "index.html", ""];
  const currentPage = window.location.pathname.split("/").pop();

  // Always try to get user state for nav control
  try {
    const res = await fetch(window.BASE_URL + "/api/auth/me.php", {
      credentials: "include",
    });

    if (res.ok) {
      const json = await res.json();
      if (json.success && json.data?.user) {
        window.__user = json.data.user;
        window.__csrfToken = json.data.csrf_token;
      }
    }
  } catch (err) {
    console.warn("Auth check failed (might be offline or public):", err);
  }

  // Apply nav logic regardless of page type
  applyRoleBasedNav();

  // If on a private page and not logged in, redirect
  if (!publicPages.includes(currentPage)) {
    if (!window.__user) {
      window.location.href = window.BASE_URL + "/login.html";
      return;
    }
    guardPage();
    updateNotificationCounter();
    document.body.style.display = "block";
  }
});

// ── GLOBAL LOGOUT HANDLER ─────────────────────────────────────
document.addEventListener("click", async (e) => {
  const logoutBtn = e.target.closest("#logoutBtn");
  if (logoutBtn) {
    e.preventDefault();
    try {
      await fetch(window.BASE_URL + "/api/auth/logout.php", {
        method: "POST",
        headers: { "X-CSRF-Token": window.__csrfToken || "" },
        credentials: "include"
      });
    } catch (err) {
      console.error("Logout error:", err);
    }
    // Clear legacy storage
    localStorage.removeItem("isLoggedIn");
    localStorage.removeItem("currentUser");
    window.location.href = window.BASE_URL + "/login.html";
  }
});