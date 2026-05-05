// ============================================================
//  JS/Dashboard.js — Modern Admin Dashboard (v2)
// ============================================================

const PLACEHOLDER_IMAGE = "https://placehold.co/600x300?text=No+Image";
const BASE_URL = window.BASE_URL || "/findoraa-crm";
let currentProjectId = null;
let currentUnitId = null;
let dashboardData = {};
let revenueChart = null;

// ── Initialization ─────────────────────────────────────────
async function initDashboard() {
    console.log("Initializing Dashboard...");
    
    const start = async () => {
        if (!window.__user) return;
        console.log("Auth verified. User:", window.__user.name, "Role:", window.__user.role);
        
        if (window.__user.role !== "admin") {
            window.location.href = `${BASE_URL}/login.html`;
            return;
        }
        await loadAdminDashboard();
        setupEventListeners();
        
        window.addEventListener("themeChanged", () => {
            if (dashboardData.stats) renderRevenueChart(dashboardData.stats);
        });
    };

    if (window.__user) {
        await start();
    } else {
        const checkAuth = setInterval(async () => {
            if (window.__user) {
                clearInterval(checkAuth);
                await start();
            }
        }, 50);
        setTimeout(() => {
            clearInterval(checkAuth);
            if (!window.__user) window.location.href = `${BASE_URL}/login.html`;
        }, 5000);
    }
}

// ── Load All Data ──────────────────────────────────────────
async function loadAdminDashboard() {
    try {
        const res = await fetch(`${BASE_URL}/api/dashboard/admin_stats.php`, { credentials: 'include' });
        const result = await res.json();
        
        if (result.success) {
            const d = result.data;
            dashboardData = d;
            
            renderKpis(d.kpis);
            renderListings(d.listings); // Top Listings (Units)
            renderRevenueChart(d.revenue_stats);
            renderActivities(d.activities);
            renderPerformance(d.performance);
            renderNotifications(d.notifications);
            
            await loadProjects();
        }
    } catch (err) {
        console.error("Dashboard error:", err);
    }
}

async function loadProjects() {
    try {
        const res = await fetch(`${BASE_URL}/api/projects/list.php`, { credentials: 'include' });
        const result = await res.json();
        if (result.success) {
            dashboardData.projects = result.data;
            renderProjectsGrid(result.data);
        }
    } catch (err) {
        console.error(err);
    }
}

// ── Rendering Functions ────────────────────────────────────

function renderKpis(k) {
    if (!k) return;
    document.getElementById("totalProjectsKpi").textContent = k.projects || 0;
    document.getElementById("totalUnitsKpi").textContent = k.units || 0;
    document.getElementById("soldUnitsKpi").textContent = k.sold || 0;
    document.getElementById("pendingUnitsKpi").textContent = k.pending || 0;
}

// Top Listings (Properties Style - Scaled Down)
function renderListings(listings) {
    const grid = document.getElementById("listingsGrid");
    if (!grid) return;
    grid.innerHTML = "";
    
    if (!listings || !listings.length) {
        grid.innerHTML = '<p class="text-muted small p-4">No listings found.</p>';
        return;
    }

    listings.forEach(u => {
        const status = (u.status || "available").toLowerCase();
        const imgSrc = getFullUrl(u.image);

        const card = document.createElement("div");
        card.className = "dash-unit-card";
        card.innerHTML = `
            <div class="dash-unit-img-box">
                <img src="${imgSrc}" class="dash-unit-img" alt="${u.name}" onerror="this.src='${PLACEHOLDER_IMAGE}'">
                <span class="dash-unit-status st-${status}">${u.status}</span>
            </div>
            <div class="dash-unit-body">
                <h6 class="dash-unit-title">${u.name}</h6>
                <div class="dash-unit-proj"><i class="fas fa-building me-1"></i> ${u.project_name || "Standalone"}</div>
                <div class="dash-unit-specs">
                    <span>${u.area_sqm || 0}</span>m² | <span>${u.rooms || 0}</span>R | <span>${u.bathrooms || 0}</span>B
                </div>
                <div class="dash-unit-footer">
                    <div class="dash-unit-price">EGP ${Number(u.price).toLocaleString()}</div>
                    <button class="btn-dash-view-gold" onclick="location.href='property.html?unit_id=${u.id}'">Details</button>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

// Portfolio Projects (Properties Style - Scaled Down)
function renderProjectsGrid(projects) {
    const grid = document.getElementById("projectsGrid");
    if (!grid) return;
    grid.innerHTML = "";

    if (!projects || !projects.length) {
        renderEmptyState(grid);
        injectFloatingQuickActions();
        return;
    }

    projects.forEach(p => {
        const imgSrc = getFullUrl(p.cover_image_path);
        const col = document.createElement("div");
        col.className = "col-xl-4 col-lg-6 col-md-6"; // 3 per row on XL, 2 on LG/MD
        col.innerHTML = `
            <div class="dash-proj-card" onclick="location.href='project-units.html?id=${p.id}'">
                <img src="${imgSrc}" class="dash-proj-img" alt="${p.name}" onerror="this.src='${PLACEHOLDER_IMAGE}'">
                <div class="dash-proj-body">
                    <div class="dash-proj-header">
                        <div>
                            <h6 class="dash-proj-name">${p.name}</h6>
                            <p class="dash-proj-loc"><i class="fas fa-map-marker-alt me-1"></i> ${p.location || "N/A"}</p>
                        </div>
                    </div>
                    <div class="dash-proj-badges">
                        <span class="dash-proj-badge">Units: ${p.units_count || 0}</span>
                        <span class="dash-proj-badge avail">Avail: ${p.available_count || 0}</span>
                    </div>
                    <div class="dash-proj-footer">
                        <div class="btn-dash-action btn-dash-edit" onclick="event.stopPropagation(); openProjectForm(${p.id})">Edit</div>
                        <div class="btn-dash-action btn-dash-delete" onclick="event.stopPropagation(); deleteProject(${p.id})">Delete</div>
                    </div>
                </div>
            </div>
        `;
        grid.appendChild(col);
    });
}

function getFullUrl(path) {
    if (!path) return PLACEHOLDER_IMAGE;
    if (path.startsWith("http")) return path;
    return `${BASE_URL}/${path}`;
}

// ── Chart, Activities, etc ─────────────────────────────────

function renderRevenueChart(stats) {
    const canvas = document.getElementById('revenueChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (revenueChart) revenueChart.destroy();
    if (!stats || !stats.length) return;

    const isLight = document.documentElement.classList.contains("light-theme");
    const gridColor = isLight ? "rgba(0,0,0,0.05)" : "rgba(255,255,255,0.05)";
    const textColor = isLight ? "#444" : "#888";

    revenueChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: stats.map(s => s.month),
            datasets: [{
                label: 'Revenue (EGP)',
                data: stats.map(s => s.value),
                backgroundColor: '#d4af37',
                borderRadius: 8,
                barThickness: 20
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } }
            }
        }
    });
}

function renderActivities(acts) {
    const list = document.getElementById("activitiesList");
    if (!list) return;
    list.innerHTML = "";
    if (!acts || !acts.length) {
        list.innerHTML = '<p class="text-muted small">No recent activity.</p>';
        return;
    }
    acts.forEach(a => {
        const iconClass = { deal: "fa-handshake text-warning", unit: "fa-home text-info", project: "fa-city text-primary" }[a.type] || "fa-bell text-gold";
        list.innerHTML += `
            <div class="activity-item">
                <div class="activity-icon"><i class="fas ${iconClass}"></i></div>
                <div class="activity-info">
                    <div class="activity-title">${a.title}</div>
                    <div class="activity-time">${timeAgo(a.created_at)}</div>
                </div>
            </div>`;
    });
}

function renderPerformance(agents) {
    const list = document.getElementById("performanceList");
    if (!list) return;
    list.innerHTML = "";
    if (!agents || !agents.length) {
        list.innerHTML = '<p class="text-muted small">No agent data yet.</p>';
        return;
    }
    agents.forEach((a, i) => {
        list.innerHTML += `
            <div class="perf-card">
                <div class="perf-rank">${i + 1}</div>
                <img src="${a.avatar_path || 'https://i.pravatar.cc/32'}" class="rounded-circle" width="32" height="32">
                <div class="perf-name">
                    <div>${a.name}</div>
                    <div class="text-muted" style="font-size:0.7rem;">${a.job_title || 'Agent'}</div>
                </div>
                <div class="perf-value">
                    <div>${a.deals_count} deals</div>
                    <div style="font-size:0.7rem;">EGP ${Number(a.total_revenue).toLocaleString()}</div>
                </div>
            </div>`;
    });
}

function renderNotifications(notifs) {
    const list = document.getElementById("notificationsList");
    if (!list) return;
    list.innerHTML = "";
    if (!notifs || !notifs.length) {
        list.innerHTML = '<p class="text-muted small text-center py-2">No new alerts.</p>';
        return;
    }
    notifs.forEach(n => {
        list.innerHTML += `
            <div class="notif-item">
                <div class="notif-avatar">${n.title.charAt(0)}</div>
                <div class="notif-body">
                    <div class="notif-text">${n.body.substring(0, 45)}...</div>
                    <div class="notif-meta">${timeAgo(n.created_at)}</div>
                </div>
            </div>`;
    });
}

// ── CRUD Helpers ───────────────────────────────────────────

window.openProjectForm = (id = null) => {
    currentProjectId = id;
    const modal = new bootstrap.Modal(document.getElementById("projectFormModal"));
    if (id) {
        const p = dashboardData.projects.find(x => x.id == id);
        document.getElementById("projectName").value = p.name || "";
        document.getElementById("projectLocation").value = p.location || "";
        document.getElementById("projectDesc").value = p.description || "";
        document.getElementById("projectImg").value = p.cover_image_path || "";
        const prev = document.getElementById("projectImgPreview");
        if (p.cover_image_path) {
            prev.src = p.cover_image_path.startsWith("http") ? p.cover_image_path : `${BASE_URL}/${p.cover_image_path}`;
            prev.style.display = "block";
        } else prev.style.display = "none";
    } else {
        document.getElementById("projectName").value = "";
        document.getElementById("projectLocation").value = "";
        document.getElementById("projectDesc").value = "";
        document.getElementById("projectImg").value = "";
        document.getElementById("projectImgPreview").style.display = "none";
    }
    modal.show();
};

window.saveProject = async () => {
    const payload = {
        id: currentProjectId || undefined,
        name: document.getElementById("projectName").value.trim(),
        location: document.getElementById("projectLocation").value.trim(),
        description: document.getElementById("projectDesc").value.trim(),
        cover_image_path: document.getElementById("projectImg").value.trim()
    };
    if (!payload.name) return;
    const endpoint = currentProjectId ? `${BASE_URL}/api/projects/update.php` : `${BASE_URL}/api/projects/create.php`;
    const res = await fetch(endpoint, {
        method: currentProjectId ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.__csrfToken },
        credentials: 'include',
        body: JSON.stringify(payload)
    });
    const result = await res.json();
    if (result.success) {
        bootstrap.Modal.getInstance(document.getElementById("projectFormModal")).hide();
        await loadAdminDashboard();
    }
};

window.deleteProject = async (id) => {
    if (!confirm("Are you sure you want to delete this project and all its units? This action cannot be undone.")) return;
    
    try {
        const res = await fetch(`${BASE_URL}/api/projects/delete.php?id=${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': window.__csrfToken },
            credentials: 'include'
        });
        const result = await res.json();
        if (result.success) {
            await loadAdminDashboard();
        } else {
            alert(result.message || "Failed to delete project.");
        }
    } catch (err) {
        console.error(err);
        alert("An error occurred while deleting the project.");
    }
};

window.openUnitsModal = async (projectId) => {
    currentProjectId = projectId;
    const res = await fetch(`${BASE_URL}/api/units/list.php?project_id=${projectId}`, { credentials: 'include' });
    const result = await res.json();
    if (result.success) {
        const container = document.getElementById("modalUnitsContainer");
        container.innerHTML = "";
        result.data.forEach(u => {
            container.innerHTML += `
                <div class="col-md-4">
                    <div class="bg-black p-3 rounded border border-secondary text-center">
                        <div class="text-gold fw-bold">${u.name}</div>
                        <div class="small text-muted mb-2">${u.type} - ${u.status}</div>
                        <div class="gold fw-bold">EGP ${Number(u.price).toLocaleString()}</div>
                        <button class="btn btn-sm btn-outline-gold w-100 mt-2" onclick="location.href='property.html?unit_id=${u.id}'">View</button>
                    </div>
                </div>`;
        });
        new bootstrap.Modal(document.getElementById("unitsModal")).show();
    }
};


function setupEventListeners() {
    // Logout handled globally in auth-utils.js
}

function timeAgo(date) {
    if (!date) return "";
    const seconds = Math.floor((new Date() - new Date(date)) / 1000);
    if (seconds < 60) return "just now";
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return minutes + "m ago";
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + "h ago";
    return Math.floor(hours / 24) + "d ago";
}

// ── Empty State: Guided Onboarding UI ─────────────────────
function renderEmptyState(grid) {
  grid.innerHTML = `
    <div class="col-12">
      <!-- Hero Onboarding Card -->
      <div class="onboarding-hero">
        <div class="onboarding-glow"></div>
        <div class="onboarding-inner">
          <div class="onboarding-icon-wrap">
            <i class="fas fa-city"></i>
          </div>
          <h2 class="onboarding-title">Welcome to <span>FINDORA</span></h2>
          <p class="onboarding-sub">Your real estate command center. Start by creating your first project and adding units to manage everything in one place.</p>

          <!-- Quick Start Steps -->
          <div class="quickstart-steps">
            <div class="qs-step completed" onclick="openProjectForm()">
              <div class="qs-num">1</div>
              <div class="qs-content">
                <div class="qs-label">Create your first project</div>
                <div class="qs-desc">Add a compound or development with name, location & cover image</div>
              </div>
              <div class="qs-arrow"><i class="fas fa-chevron-right"></i></div>
            </div>
            <div class="qs-step" onclick="document.getElementById('importExcelBtn')?.click()">
              <div class="qs-num">2</div>
              <div class="qs-content">
                <div class="qs-label">Import from Excel</div>
                <div class="qs-desc">Bulk-import projects & units from your existing spreadsheets</div>
              </div>
              <div class="qs-arrow"><i class="fas fa-chevron-right"></i></div>
            </div>
            <div class="qs-step qs-disabled">
              <div class="qs-num">3</div>
              <div class="qs-content">
                <div class="qs-label">Add units to your project</div>
                <div class="qs-desc">Manage apartments, villas, offices with full details & status tracking</div>
              </div>
              <div class="qs-arrow"><i class="fas fa-lock" style="color:#555;font-size:.85rem;"></i></div>
            </div>
          </div>

          <div class="onboarding-cta-row">
            <button class="onboarding-cta-primary" onclick="openProjectForm()">
              <i class="fas fa-plus-circle"></i> Create First Project
            </button>
            <button class="onboarding-cta-secondary" onclick="document.getElementById('importExcelBtn')?.click()">
              <i class="fas fa-file-excel"></i> Import from Excel
            </button>
          </div>
        </div>
      </div>

      <!-- Skeleton Preview Cards Label -->
      <div class="skeleton-label">
        <div class="skeleton-label-line"></div>
        <span>Preview — this is what your projects will look like</span>
        <div class="skeleton-label-line"></div>
      </div>

      <!-- Skeleton / Ghost Cards -->
      <div class="row g-3 skeleton-cards-row">
        ${[
          { name: "Al Nakheel Compound", loc: "New Cairo", units: 48, avail: 22 },
          { name: "Marina Heights", loc: "North Coast", units: 120, avail: 67 },
          { name: "Business District", loc: "6th of October", units: 35, avail: 10 }
        ].map((p, i) => `
          <div class="col-md-6 col-lg-4">
            <div class="skeleton-card" style="animation-delay:${i * 0.15}s">
              <div class="skeleton-img">
                <div class="skeleton-shimmer"></div>
                <div class="skeleton-overlay">
                  <i class="fas fa-building"></i>
                </div>
                <div class="skeleton-badge-row">
                  <span class="skeleton-badge">${p.units} Units</span>
                  <span class="skeleton-badge avail">${p.avail} Available</span>
                </div>
              </div>
              <div class="skeleton-body">
                <div class="skeleton-name">${p.name}</div>
                <div class="skeleton-loc"><i class="fas fa-map-marker-alt"></i> ${p.loc}</div>
                <div class="skeleton-desc-line"></div>
                <div class="skeleton-desc-line short"></div>
                <div class="skeleton-actions">
                  <div class="skeleton-btn-ghost gold">View</div>
                  <div class="skeleton-btn-ghost outline">Edit</div>
                  <div class="skeleton-btn-ghost red">Delete</div>
                </div>
              </div>
              <div class="skeleton-blur-overlay">
                <span>Your project here</span>
              </div>
            </div>
          </div>
        `).join("")}
      </div>
    </div>
  `;

  injectOnboardingStyles();
}

// ── Inject Onboarding CSS ──────────────────────────────────
function injectOnboardingStyles() {
  if (document.getElementById("onboarding-styles")) return;
  const style = document.createElement("style");
  style.id = "onboarding-styles";
  style.textContent = `
    /* Hero Card */
    .onboarding-hero {
      position: relative;
      background: #141414;
      border: 1px solid rgba(212,175,55,.25);
      border-radius: 20px;
      overflow: hidden;
      margin-bottom: 2.5rem;
    }
    .onboarding-glow {
      position: absolute;
      top: -80px; left: 50%;
      transform: translateX(-50%);
      width: 500px; height: 300px;
      background: radial-gradient(ellipse, rgba(212,175,55,.12) 0%, transparent 70%);
      pointer-events: none;
    }
    .onboarding-inner {
      position: relative;
      padding: 2.5rem 2rem 2rem;
      text-align: center;
    }
    .onboarding-icon-wrap {
      width: 72px; height: 72px;
      background: linear-gradient(135deg, rgba(212,175,55,.2), rgba(212,175,55,.05));
      border: 1.5px solid rgba(212,175,55,.35);
      border-radius: 20px;
      display: flex; align-items: center; justify-content: center;
      font-size: 2rem; color: #d4af37;
      margin: 0 auto 1.2rem;
      animation: floatIcon 3s ease-in-out infinite;
    }
    @keyframes floatIcon {
      0%,100% { transform: translateY(0); }
      50% { transform: translateY(-6px); }
    }
    .onboarding-title {
      font-size: clamp(1.4rem, 4vw, 2rem);
      font-weight: 800;
      color: #ffffffff;
      margin-bottom: .6rem;
      letter-spacing: -0.5px;
    }
    .onboarding-title span { color: #d4af37; }
    .onboarding-sub {
      color: #ffffffff;
      font-size: .95rem;
      max-width: 540px;
      margin: 0 auto 2rem;
      line-height: 1.6;
    }

    /* Quick Start Steps */
    .quickstart-steps {
      display: flex;
      flex-direction: column;
      gap: 10px;
      max-width: 560px;
      margin: 0 auto 2rem;
      text-align: left;
    }
    .qs-step {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px 16px;
      background: #1a1a1a;
      border: 1px solid rgba(212,175,55,.15);
      border-radius: 12px;
      cursor: pointer;
      transition: all .25s;
    }
    .qs-step:hover:not(.qs-disabled) {
      border-color: #d4af37;
      background: rgba(212,175,55,.06);
      transform: translateX(4px);
    }
    .qs-step.qs-disabled { opacity: .45; cursor: not-allowed; }
    .qs-num {
      width: 34px; height: 34px; min-width: 34px;
      background: rgba(212,175,55,.15);
      border: 1.5px solid rgba(212,175,55,.4);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; font-size: .85rem; color: #d4af37;
    }
    .qs-step.completed .qs-num {
      background: rgba(212,175,55,.25);
      border-color: #d4af37;
    }
    .qs-content { flex: 1; }
    .qs-label { font-weight: 700; font-size: .9rem; color: #fff; margin-bottom: 2px; }
    .qs-desc { font-size: .78rem; color: #777; }
    .qs-arrow { color: #d4af37; font-size: .8rem; }

    /* CTA Row */
    .onboarding-cta-row {
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
    }
    .onboarding-cta-primary {
      background: #d4af37;
      color: #000;
      font-weight: 700;
      border: none;
      border-radius: 12px;
      padding: .8rem 1.8rem;
      font-size: .95rem;
      cursor: pointer;
      transition: all .25s;
      display: flex; align-items: center; gap: 8px;
      box-shadow: 0 4px 20px rgba(212,175,55,.3);
    }
    .onboarding-cta-primary:hover {
      background: #ffc107;
      transform: translateY(-3px);
      box-shadow: 0 8px 28px rgba(212,175,55,.45);
    }
    .onboarding-cta-secondary {
      background: transparent;
      color: #d4af37;
      font-weight: 600;
      border: 1.5px solid #d4af37;
      border-radius: 12px;
      padding: .8rem 1.8rem;
      font-size: .95rem;
      cursor: pointer;
      transition: all .25s;
      display: flex; align-items: center; gap: 8px;
    }
    .onboarding-cta-secondary:hover {
      background: rgba(212,175,55,.1);
      transform: translateY(-3px);
    }

    /* Skeleton Label */
    .skeleton-label {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 1.2rem;
      font-size: .78rem;
      color: #555;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .skeleton-label-line { flex: 1; height: 1px; background: #2a2a2a; }

    /* Skeleton Cards */
    .skeleton-card {
      position: relative;
      background: #141414;
      border: 1px solid #222;
      border-radius: 14px;
      overflow: hidden;
      animation: fadeInUp .5s ease-out both;
    }
    .skeleton-img {
      position: relative;
      height: 170px;
      background: #1a1a1a;
      overflow: hidden;
    }
    .skeleton-shimmer {
      position: absolute; inset: 0;
      background: linear-gradient(90deg, transparent 0%, rgba(212,175,55,.06) 50%, transparent 100%);
      animation: shimmer 2.2s ease-in-out infinite;
      background-size: 200% 100%;
    }
    @keyframes shimmer {
      0% { background-position: -200% 0; }
      100% { background-position: 200% 0; }
    }
    .skeleton-overlay {
      position: absolute; inset: 0;
      display: flex; align-items: center; justify-content: center;
      font-size: 3rem; color: #2a2a2a;
    }
    .skeleton-badge-row {
      position: absolute;
      bottom: 8px; left: 8px;
      display: flex; gap: 6px;
    }
    .skeleton-badge {
      background: rgba(0,0,0,.6);
      color: #666;
      font-size: .72rem;
      padding: 3px 8px;
      border-radius: 20px;
      border: 1px solid #333;
    }
    .skeleton-badge.avail { color: #3a7a3a; border-color: #2a4a2a; }
    .skeleton-body { padding: 1rem; }
    .skeleton-name { color: #444; font-weight: 700; font-size: .95rem; margin-bottom: .3rem; }
    .skeleton-loc { color: #333; font-size: .78rem; margin-bottom: .6rem; }
    .skeleton-loc i { color: #3a3a2a; margin-right: 4px; }
    .skeleton-desc-line {
      height: 10px; background: #222; border-radius: 6px; margin-bottom: 6px;
    }
    .skeleton-desc-line.short { width: 60%; }
    .skeleton-actions { display: flex; gap: 6px; margin-top: .8rem; }
    .skeleton-btn-ghost {
      flex: 1; padding: 7px 0; border-radius: 8px;
      font-size: .78rem; font-weight: 700;
      text-align: center; opacity: .35;
    }
    .skeleton-btn-ghost.gold { background: #d4af37; color: #000; }
    .skeleton-btn-ghost.outline { border: 1.5px solid #d4af37; color: #d4af37; }
    .skeleton-btn-ghost.red { border: 1.5px solid #ff4500; color: #ff4500; }

    /* Blur overlay on skeleton cards */
    .skeleton-blur-overlay {
      position: absolute; inset: 0;
      background: rgba(10,10,10,.55);
      backdrop-filter: blur(4px);
      display: flex; align-items: center; justify-content: center;
      font-size: .8rem;
      color: rgba(212,175,55,.5);
      font-weight: 600;
      letter-spacing: 2px;
      text-transform: uppercase;
    }

    /* Floating Quick Actions */
    .fqa-panel {
      position: fixed;
      bottom: 28px; right: 24px;
      z-index: 1000;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 10px;
    }
    .fqa-items {
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 8px;
      transition: all .3s;
    }
    .fqa-items.hidden { opacity: 0; pointer-events: none; transform: translateY(10px); }
    .fqa-item {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #1a1a1a;
      border: 1px solid rgba(212,175,55,.3);
      border-radius: 50px;
      padding: 9px 16px;
      cursor: pointer;
      color: #fff;
      font-size: .82rem;
      font-weight: 600;
      transition: all .2s;
      white-space: nowrap;
      box-shadow: 0 4px 16px rgba(0,0,0,.4);
    }
    .fqa-item:hover {
      border-color: #d4af37;
      background: rgba(212,175,55,.1);
      transform: translateX(-4px);
    }
    .fqa-item i { color: #d4af37; width: 16px; text-align: center; }
    .fqa-trigger {
      width: 52px; height: 52px;
      background: #d4af37;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer;
      font-size: 1.3rem;
      color: #000;
      border: none;
      box-shadow: 0 4px 20px rgba(212,175,55,.4);
      transition: all .25s;
    }
    .fqa-trigger:hover { background: #ffc107; transform: scale(1.08); }
    .fqa-trigger.open { transform: rotate(45deg); }
    .fqa-trigger.open:hover { transform: rotate(45deg) scale(1.08); }

    @media (max-width: 576px) {
      .onboarding-inner { padding: 1.5rem 1rem; }
      .quickstart-steps { max-width: 100%; }
      .fqa-panel { bottom: 16px; right: 14px; }
    }
  `;
  document.head.appendChild(style);
}

// ── Floating Quick Actions (always visible) ────────────────
function injectFloatingQuickActions() {
  if (document.getElementById("fqa-panel")) return;

  const panel = document.createElement("div");
  panel.id = "fqa-panel";
  panel.className = "fqa-panel";
  panel.innerHTML = `
    <div class="fqa-items hidden" id="fqaItems">
      <div class="fqa-item" onclick="openProjectForm(); toggleFQA()">
        <i class="fas fa-plus-circle"></i> Add Project
      </div>
      <div class="fqa-item" onclick="document.getElementById('importExcelBtn')?.click(); toggleFQA()">
        <i class="fas fa-file-excel"></i> Import Excel
      </div>
    </div>
    <button class="fqa-trigger" id="fqaTrigger" onclick="toggleFQA()" title="Quick Actions">
      <i class="fas fa-plus"></i>
    </button>
  `;
  document.body.appendChild(panel);

  injectOnboardingStyles();
}

function toggleFQA() {
  const items = document.getElementById("fqaItems");
  const trigger = document.getElementById("fqaTrigger");
  items.classList.toggle("hidden");
  trigger.classList.toggle("open");
}

initDashboard();
