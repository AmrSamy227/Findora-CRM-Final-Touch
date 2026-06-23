

// Dynamically detect BASE_URL
const pathParts = window.location.pathname.split('/');
window.BASE_URL = (pathParts[1] && pathParts[1].toLowerCase().includes('findoraa-crm')) ? '/' + pathParts[1] : '';

console.log("[AUTH] Initialized. BASE_URL:", window.BASE_URL);
console.log("[AUTH] Pathname:", window.location.pathname);

const ROLE_PERMISSIONS = {
  admin: { 
    allow: ["*"], 
    deny: [],
    defaultPage: "dashbord.html" 
  },

  hr: {
    allow: [
      "hr-dashboard.html",
      "reports.html",
      "calendar.html",
      "notifications.html"
    ],
    deny: [],
    defaultPage: "hr-dashboard.html"
  },

  agent: {
    allow: ["*"],
    deny: [
      "dashbord.html",
      "hr-dashboard.html",
      "reports.html",
    ],
    defaultPage: "properities.html"
  },
};

window.__user = null;
window.__csrfToken = null;

function getCurrentUser() {
  return window.__user;
}

function hasAccess(pageName) {
  const user = getCurrentUser();
  if (!user) return false;

  const perms = ROLE_PERMISSIONS[user.role];
  if (!perms) return false;

  const page = pageName.toLowerCase();

  if (perms.deny && perms.deny.map(p => p.toLowerCase()).includes(page)) {
    return false;
  }

  if (perms.allow && perms.allow.includes("*")) {
    return true;
  }

  if (perms.allow) {
    const isAllowed = perms.allow.map(p => p.toLowerCase()).includes(page);

    return isAllowed;
  }

  return false;
}

function applyRoleBasedNav() {
  const user = getCurrentUser();

  document.querySelectorAll("[data-auth]").forEach((el) => {
    const authType = el.getAttribute("data-auth");
    if (user && authType === "public") {
      el.remove(); 
    }
    if (!user && authType === "private") {
      el.remove(); 
    }
  });

  if (!user) return;

  const nameEl = document.getElementById("nav-user-name");
  if (nameEl) nameEl.textContent = user.name;

  const roleEl = document.getElementById("nav-user-role");
  if (roleEl) roleEl.textContent = user.role.toUpperCase();

  const avatarEl = document.getElementById("nav-user-avatar");
  if (avatarEl && user.avatar_path) {
    avatarEl.src = window.BASE_URL + "/" + user.avatar_path;
  }

  document.querySelectorAll("[data-page]").forEach((el) => {
    const page = el.getAttribute("data-page");
    if (!page) return;

    if (!hasAccess(page)) {
      el.remove(); 
    }
  });
}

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
      (perms?.allow?.[0] && perms?.allow?.[0] !== "*" ? perms?.allow?.[0] : null) ||
      "index.html";

    window.location.href = window.BASE_URL + "/" + fallback;
  }
}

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

document.addEventListener("DOMContentLoaded", async () => {
  const publicPages = ["login.html", "index.html", ""];
  const currentPage = window.location.pathname.split("/").pop() || "";
  
  console.log("[AUTH] Current Page Detected:", currentPage);

  try {
    const origin = window.location.origin;
    const res = await fetch(origin + "/api/auth/me.php", {
      credentials: "include",
    });

    if (res.ok) {
      const json = await res.json();
      if (json.success && json.data?.user) {
        window.__user = json.data.user;
        window.__csrfToken = json.data.csrf_token;
        console.log("[AUTH] User logged in:", window.__user.email, "Role:", window.__user.role);
      } else {
        console.log("[AUTH] Not logged in (Session empty)");
      }
    } else {
      console.warn("[AUTH] API returned error status:", res.status);
    }
  } catch (err) {
    console.error("[AUTH] Auth check failed:", err);
  }

  applyRoleBasedNav();

  if (!publicPages.includes(currentPage)) {
    if (!window.__user) {
      console.log("[AUTH] Access denied: No user. Redirecting to login.");
      window.location.href = window.location.origin + "/login.html";
      return;
    }
    
    console.log("[AUTH] Running guardPage for:", currentPage);
    guardPage();
    updateNotificationCounter();
    document.body.style.display = "block";
  } else {
    console.log("[AUTH] Public page, skipping guard.");
  }
});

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

    localStorage.removeItem("isLoggedIn");
    localStorage.removeItem("currentUser");
    window.location.href = window.BASE_URL + "/login.html";
  }
});