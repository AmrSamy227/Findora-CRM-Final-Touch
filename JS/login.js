document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");
  const BASE_URL = window.location.pathname.split("/").slice(0, -1).join("/");

  // ── AUTO LOGIN CHECK ──
  // Check if session or remember_me cookie is already active
  (async function checkAutoLogin() {
    try {
      const res = await fetch(`${BASE_URL}/api/auth/me.php`, { credentials: "include" });
      if (res.ok) {
        const data = await res.json();
        if (data?.success && data?.data?.user) {
          const role = data.data.user.role;
          const redirectMap = {
            hr: "hr-dashboard.html",
            admin: "dashbord.html",
            agent: "properities.html",
          };
          window.location.href = `${BASE_URL}/${redirectMap[role] || "properities.html"}`;
        }
      }
    } catch (err) {
      console.warn("Auto-login check failed:", err);
    }
  })();

  if (!loginForm) return;

  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const email = loginForm.querySelector('input[type="email"]').value.trim();
    const password = loginForm.querySelector('input[type="password"]').value.trim();
    const submitBtn = loginForm.querySelector('button[type="submit"]');

    if (!email || !password) {
      showError("Please enter email and password");
      return;
    }

    // Disable button
    submitBtn.disabled = true;
    const originalText = submitBtn.textContent;
    submitBtn.textContent = "Logging in...";

    // Get remember_me checkbox
    const rememberMeCheckbox = document.getElementById('rememberMe');
    const remember_me = rememberMeCheckbox ? rememberMeCheckbox.checked : false;

    try {
      const res = await fetch(`${BASE_URL}/api/auth/login.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ email, password, remember_me }),
        credentials: "include",
      });

      let data = null;

      // 🛡️ Safe JSON parsing
      const rawText = await res.text();
      try {
        data = JSON.parse(rawText);
      } catch (err) {
        console.error("RAW SERVER RESPONSE:", rawText);
        throw new Error("Invalid server response. See console for details.");
      }

      console.log("LOGIN RESPONSE:", data);

      // 🛑 Handle API failure
      if (!res.ok || !data?.success) {
        showError(data?.message || "Login failed");
        return;
      }

      // 🛡️ Validate structure
      const user = data?.data?.user;
      const csrf = data?.data?.csrf_token;

      if (!user || !user.role) {
        throw new Error("Invalid user data from server");
      }

      // Store globally
      window.__user = user;
      window.__csrfToken = csrf;

      // 🎯 Role-based redirect
      const redirectMap = {
        hr: "hr-dashboard.html",
        admin: "dashbord.html",
        agent: "properities.html",
      };

      const redirectUrl = redirectMap[user.role] || "properities.html";

      showSuccess("Login successful!");

      setTimeout(() => {
        window.location.href = `${BASE_URL}/${redirectUrl}`;
      }, 600);

    } catch (error) {
      console.error("Login error:", error);
      showError(error.message || "Something went wrong");
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;
    }
  });

  // =========================
  // ✅ TOAST SYSTEM (SAFE)
  // =========================
  function showToast(message, type = "success") {
    // 🛑 Ensure Bootstrap exists
    if (typeof bootstrap === "undefined") {
      console.error("Bootstrap JS not loaded");
      alert(message); // fallback
      return;
    }

    const toastId = "toast-" + Date.now();
    const bgClass = type === "success" ? "bg-success" : "bg-danger";

    const html = `
      <div id="${toastId}" class="toast align-items-center text-white ${bgClass} border-0" role="alert">
        <div class="d-flex">
          <div class="toast-body">${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>
    `;

    let container = document.getElementById("toast-container");

    if (!container) {
      container = document.createElement("div");
      container.id = "toast-container";
      container.className = "toast-container position-fixed bottom-0 end-0 p-3";
      document.body.appendChild(container);
    }

    container.insertAdjacentHTML("beforeend", html);

    const toastEl = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastEl, {
      delay: 4000,
    });

    toast.show();

    toastEl.addEventListener("hidden.bs.toast", () => {
      toastEl.remove();
    });
  }

  function showError(message) {
    showToast(message, "error");
  }

  function showSuccess(message) {
    showToast(message, "success");
  }
});