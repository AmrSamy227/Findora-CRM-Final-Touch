const PLACEHOLDER_IMAGE = "https://placehold.co/600x300?text=No+Image";
const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);

let view = "units";
let allProjects = [];
let allUnits = [];
let filteredResults = { projects: [], units: [] };

function parseNum(v) {
  if (v == null) return 0;
  const n = parseFloat(String(v).replace(/[^\d.]/g, ""));
  return Number.isFinite(n) ? n : 0;
}

function safeImg(src, salt = 1) {
  return src || PLACEHOLDER_IMAGE;
}

// Auth initialization
async function initAuth() {
  if (window.__user) return;

  try {
    const data = await fetchAPI("/api/auth/me.php");
    if (!data || !data.success) {
      window.location.href = "/findoraa-crm/login.html";
      return;
    }
    window.__user = data.data.user;
    window.__csrfToken = data.data.csrf_token;
  } catch (err) {
    console.error("[search] Auth init failed:", err);
    window.location.href = "/findoraa-crm/login.html";
  }
}

// Load all projects and units from database
async function loadData() {
  try {
    // Load projects from API
    const projectRes = await fetchAPI("/api/projects/list.php");
    if (projectRes.success && projectRes.data) {
      allProjects = Array.isArray(projectRes.data) ? projectRes.data : [];
      console.log("[v0] Loaded projects:", allProjects);
    } else {
      allProjects = [];
    }

    // Load units from all projects
    allUnits = [];
    for (const p of allProjects) {
      try {
        const unitRes = await fetchAPI(
          `/api/units/list.php?project_id=${p.id}`,
        );
        if (unitRes.success && unitRes.data) {
          const units = Array.isArray(unitRes.data) ? unitRes.data : [];
          units.forEach((u, idx) => {
            allUnits.push({
              ...u,
              projectId: p.id,
              projectName: p.name,
              projectLocation: p.location || "",
              projectImg: p.cover_image_path || "",
              _idx: allUnits.length + idx,
            });
          });
        }
      } catch (err) {
        console.error(`[v0] Error loading units for project ${p.id}:`, err);
      }
    }
    console.log("[v0] Loaded units:", allUnits);
  } catch (err) {
    console.error("[v0] Load data error:", err);
  }
}

function setView(v) {
  view = v;
  $("#btnUnits").classList.toggle("active", v === "units");
  $("#btnProjects").classList.toggle("active", v === "projects");

  const unitOnlyBlocks = $$(".unit-only");
  unitOnlyBlocks.forEach((b) =>
    b.classList.toggle("disabled", v === "projects"),
  );
  $("#filtersHint").textContent =
    v === "projects" ? "Project filters enabled" : "Units filters enabled";

  filter();
}

function clearFilters() {
  $("#keywordSearch").value = "";
  $("#minPrice").value = "";
  $("#maxPrice").value = "";
  $("#minArea").value = "";
  $("#maxArea").value = "";
  $("#location").value = "";
  $("#unitTypeSearch").value = "";
  $("#paymentStatus").value = "";
  $("#deliveryStatus").value = "";
  $("#rooms").value = "";
  filter();
}

function filterUnits() {
  const kw = $("#keywordSearch").value.trim().toLowerCase();
  const minP = parseNum($("#minPrice").value);
  const maxP = parseNum($("#maxPrice").value) || Infinity;
  const minA = parseNum($("#minArea").value);
  const maxA = parseNum($("#maxArea").value) || Infinity;
  const loc = $("#location").value.trim().toLowerCase();
  const type = $("#unitTypeSearch").value;
  const pay = $("#paymentStatus").value;
  const del = $("#deliveryStatus").value;
  const rms = parseInt($("#rooms").value || "0", 10);

  return allUnits.filter((u) => {
    const fields = [
      u.name,
      u.projectName,
      u.status,
      u.payment_plan,
      u.delivery_date,
      u.area_sqm,
      u.type,
      u.projectLocation,
    ]
      .filter(Boolean)
      .join(" ")
      .toLowerCase();

    const keywordMatch =
      !kw ||
      fields.includes(kw) ||
      (kw.match(/^\d+$/) &&
        (parseInt(u.rooms || "0", 10) === parseInt(kw, 10) ||
          parseNum(u.area_sqm) === parseInt(kw, 10)));

    const priceVal = parseNum(u.price);
    const areaVal = parseNum(u.area_sqm);

    const priceMatch = priceVal >= minP && priceVal <= maxP;
    const areaMatch = areaVal >= minA && areaVal <= maxA;

    const locationMatch =
      !loc ||
      String(u.projectLocation || "")
        .toLowerCase()
        .includes(loc);

    const typeMatch = !type || String(u.type || "") === type;
    const payMatch = !pay || String(u.payment_plan || "") === pay;
    const delMatch = !del || String(u.delivery_date || "") === del;

    const roomsMatch = !rms || parseInt(u.rooms || "0", 10) === rms;

    return (
      keywordMatch &&
      priceMatch &&
      areaMatch &&
      locationMatch &&
      typeMatch &&
      payMatch &&
      delMatch &&
      roomsMatch
    );
  });
}

function filterProjects() {
  const kw = $("#keywordSearch").value.trim().toLowerCase();
  const minP = parseNum($("#minPrice").value);
  const maxP = parseNum($("#maxPrice").value) || Infinity;
  const loc = $("#location").value.trim().toLowerCase();

  return allProjects.filter((p) => {
    const text = [p.name, p.location, p.description]
      .filter(Boolean)
      .join(" ")
      .toLowerCase();

    const keywordMatch = !kw || text.includes(kw);

    const locationMatch =
      !loc ||
      String(p.location || "")
        .toLowerCase()
        .includes(loc) ||
      text.includes(loc);

    return keywordMatch && locationMatch;
  });
}

function renderUnits(list) {
  const container = $("#resultsContainer");
  container.innerHTML = "";

  if (!list.length) {
    container.innerHTML = `<p class="text-center mt-3 muted">No units found</p>`;
    return;
  }

  list.forEach((u, i) => {
    const statusKey = (u.status || "").toLowerCase();
    const statusClass = ["available", "pending", "sold"].includes(statusKey)
      ? `status-${statusKey}`
      : "";

    container.innerHTML += `
      <div class="result-card">
        <div class="row g-0 align-items-center">
          <div class="col-md-4">
            <img src="${safeImg(u.cover_image_path || u.projectImg, i + 5)}" class="card-img" alt="${u.name || 'Unit'}">
          </div>
          <div class="col-md-6 p-3">
            <div class="card-title">
              ${u.name || "Unit"}
              <span class="card-subtitle ms-1">(${u.projectName || "-"})</span>
            </div>
            <div class="card-meta">
              ${u.rooms ?? "-"} Rooms &nbsp;|&nbsp;
              ${u.area_sqm || "-"} m² &nbsp;|&nbsp;
              ${u.price ? Number(u.price).toLocaleString() : "-"} &nbsp;|&nbsp;
              ${u.payment_plan || "-"} &nbsp;|&nbsp;
              ${u.delivery_date || "-"} &nbsp;|&nbsp;
              <span class="status-badge ${statusClass}">${u.status || "-"}</span>
              &nbsp;
              <span class="badge bg-secondary ms-1">${u.type || "-"}</span>
            </div>
          </div>
          <div class="col-md-2 text-md-end text-center p-3">
            <a href="/findoraa-crm/property.html?unit_id=${u.id}" class="btn-view">View Details</a>
          </div>
        </div>
      </div>
    `;
  });
}

function renderProjects(list) {
  const container = $("#resultsContainer");
  container.innerHTML = "";

  if (!list.length) {
    container.innerHTML = `<p class="text-center mt-3 muted">No projects found</p>`;
    return;
  }

  list.forEach((p, i) => {
    const unitsCount = p.units_count || 0;
    const availableCount = p.available_count || 0;

    container.innerHTML += `
      <div class="result-card">
        <div class="row g-0 align-items-center">
          <div class="col-md-4">
            <img src="${safeImg(p.cover_image_path, i + 20)}" class="card-img" alt="${p.name || 'Project'}">
          </div>
          <div class="col-md-6 p-3">
            <div class="card-title">${p.name || "Project"}</div>
            <div class="card-meta">
              <i class="fas fa-location-dot me-1"></i>${p.location || "-"}
            </div>
            <div class="card-meta mt-1">
              ${p.description ? p.description.substring(0, 100) + "..." : "No description"}
            </div>
            <div class="d-flex gap-2 flex-wrap small mt-2">
              <span class="badge" style="background:rgba(212,175,55,0.15);color:var(--primary-gold);border:1px solid rgba(212,175,55,0.4);">Units: ${unitsCount}</span>
              <span class="badge" style="background:rgba(212,175,55,0.15);color:var(--primary-gold);border:1px solid rgba(212,175,55,0.4);">Available: ${availableCount}</span>
            </div>
          </div>
          <div class="col-md-2 text-md-end text-center p-3">
            <button class="btn-view" onclick="openProject('${p.id}')">
              View Units
            </button>
          </div>
        </div>
      </div>
    `;
  });
}

window.openProject = function (projectId) {
  window.location.href = `${window.BASE_URL}/project-units.html?project_id=${projectId}`;
};

function filter() {
  if (view === "units") {
    const res = filterUnits();
    $("#resultsCount").textContent = `Results: ${res.length}`;
    renderUnits(res);
  } else {
    const res = filterProjects();
    $("#resultsCount").textContent = `Results: ${res.length}`;
    renderProjects(res);
  }
}

function setQuickFilter(val) {
  $("#keywordSearch").value = val;
  filter();
  $("#resultsContainer").scrollIntoView({ behavior: "smooth" });
}

function updateNotificationCounter() {
  const notifs = JSON.parse(localStorage.getItem("notificationsData")) || [];
  const unread = notifs.filter((n) => !n.read).length;
  const counters = document.querySelectorAll(".notification-counter");

  if (!counters.length) return;

  counters.forEach((counter) => {
    if (unread > 0) {
      counter.textContent = unread;
      counter.style.display = "inline-flex"; // أو "inline-block" لو حابب
    } else {
      counter.style.display = "none";
    }
  });
}

document.addEventListener("DOMContentLoaded", async () => {
  // Initialize auth
  await initAuth();

  // Load data from database
  await loadData();

  $("#btnUnits").addEventListener("click", () => setView("units"));
  $("#btnProjects").addEventListener("click", () => setView("projects"));

  $("#clearBtn").addEventListener("click", clearFilters);

  $$("input,select").forEach((el) => el.addEventListener("input", filter));

  $$(".chip").forEach((chip) =>
    chip.addEventListener("click", () => setQuickFilter(chip.dataset.quick)),
  );

  $("#chatBallBtn")?.addEventListener("click", () =>
    $("#chatBallModal").classList.add("active"),
  );
  $("#chatCloseBtn")?.addEventListener("click", () =>
    $("#chatBallModal").classList.remove("active"),
  );

  $("#chatBallForm")?.addEventListener("submit", (e) => {
    e.preventDefault();
    const successMsg = $("#chatBallSuccess");
    if (successMsg) {
      successMsg.style.display = "block";
      setTimeout(() => {
        successMsg.style.display = "none";
        $("#chatBallModal").classList.remove("active");
        $("#chatBallForm").reset();
      }, 2000);
    }
  });

  updateNotificationCounter();
  filter();
});
window.addEventListener("storage", updateNotificationCounter);
