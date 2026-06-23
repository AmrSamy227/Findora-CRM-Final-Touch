
function updateNotificationCounter() {
  const notifs = JSON.parse(localStorage.getItem("notificationsData")) || [];
  const unreadCount = notifs.filter((n) => !n.read).length;
  const counter = document.querySelector(".notification-counter");
  if (counter) {
    if (unreadCount > 0) {
      counter.textContent = unreadCount;
      counter.style.display = "inline-block";
    } else {
      counter.style.display = "none";
    }
  }
}

window.addEventListener("scroll", function () {
  const navbar = document.querySelector(".navbar");
  if (window.scrollY > 50) {
    navbar.classList.add("scrolled");
  } else {
    navbar.classList.remove("scrolled");
  }
});

const revealElements = () => {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('active');
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
};

document.addEventListener("DOMContentLoaded", () => {
  updateNotificationCounter();
  revealElements();

  const BASE_URL = window.location.pathname.split("/").slice(0, -1).join("/");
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
});

window.addEventListener("storage", updateNotificationCounter);

document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
  anchor.addEventListener("click", function (e) {
    const href = this.getAttribute("href");

    if (href !== "#" && href !== "#home") {
      e.preventDefault();
      const target = document.querySelector(href);
      if (target) {
        target.scrollIntoView({
          behavior: "smooth",
          block: "start",
        });
      }
    }
  });
});