// ============================================================
//  JS/properities.js  — Properties Page (Projects + Units)
// ============================================================

let allProjects = [];
let allUnits = [];
let currentView = "projects";
let isAdmin = false;
let projectFormModal = null;
let unitFormModal = null;
let currentEditingUnitId = null;
let currentUnitImages = [];

// ── Init ───────────────────────────────────────────────────
document.addEventListener("DOMContentLoaded", async () => {
  await initAuth();
  isAdmin = window.__user && window.__user.role === "admin";

  projectFormModal = new bootstrap.Modal(
    document.getElementById("projectFormModal"),
  );
  unitFormModal = new bootstrap.Modal(document.getElementById("unitFormModal"));

  // Show admin Add-Project button
  if (isAdmin) {
    const adminArea = document.getElementById("adminActions");
    if (adminArea) {
      adminArea.innerHTML = `
        <button class="btn btn-primary" id="addProjectBtn">
          <i class="fas fa-plus me-1"></i><span data-i18n="new_project">Add Project</span>
        </button>`;
      document
        .getElementById("addProjectBtn")
        .addEventListener("click", openAddProject);
    }
  }

  // Tab buttons
  document
    .getElementById("btnProjects")
    ?.addEventListener("click", () => switchView("projects"));
  document
    .getElementById("btnUnits")
    ?.addEventListener("click", () => switchView("units"));

  // Filters
  document
    .getElementById("searchInput")
    ?.addEventListener("input", applyFilters);
  document
    .getElementById("projectFilter")
    ?.addEventListener("change", applyFilters);
  document
    .getElementById("statusFilter")
    ?.addEventListener("change", applyFilters);

  // Save buttons
  document
    .getElementById("saveProjectBtn")
    ?.addEventListener("click", saveProject);
  document.getElementById("saveUnitBtn")?.addEventListener("click", saveUnit);

  // Image previews
  setupImagePreviews();

  // Unit image upload
  document
    .getElementById("uploadUnitImageBtn")
    ?.addEventListener("click", uploadUnitImage);

  // Logout handled globally in auth-utils.js

  await loadProjects();
  switchView("projects");
});

// ── Auth ───────────────────────────────────────────────────
async function initAuth() {
  if (window.__user) return;
  try {
    const res = await fetch(`${window.BASE_URL}/api/auth/me.php`, {
      credentials: "include",
    });
    if (!res.ok) {
      window.location.href = `${window.BASE_URL}/login.html`;
      return;
    }
    const data = await res.json();
    window.__user = data.data.user;
    window.__csrfToken = data.data.csrf_token;
  } catch {
    window.location.href = `${window.BASE_URL}/login.html`;
  }
}

// ── Load Projects (Modified) ───────────────────────────────
async function loadProjects() {
  try {
    // التعديل هنا: التأكد من المسار واستقبال res.data مباشرة
    const res = await fetchAPI("/api/projects/list.php");
    if (res && res.success) {
      allProjects = Array.isArray(res.data) ? res.data : [];

      // Populate project filter dropdown
      const sel = document.getElementById("projectFilter");
      if (sel) {
        sel.innerHTML =
          '<option value="">All Projects</option>' +
          allProjects
            .map((p) => `<option value="${p.id}">${p.name}</option>`)
            .join("");
      }
    } else {
      allProjects = [];
      showError(
        "Failed to load projects: " + (res?.message || "Unknown error"),
      );
    }
  } catch (err) {
    console.error("Load projects error:", err);
    allProjects = [];
    showError("Error loading projects");
  }
}

// ── Load All Units (Modified for efficiency) ───────────────
async function loadAllUnits() {
  allUnits = [];
  // استخدام Promise.all عشان نجيب كل الوحدات بسرعة بدل الـ loop البطئ
  const promises = allProjects.map(async (project) => {
    try {
      const res = await fetchAPI(
        `/api/units/list.php?project_id=${project.id}`,
      );
      if (res && res.success && res.data) {
        const units = Array.isArray(res.data) ? res.data : [];
        return units.map((u) => ({
          ...u,
          project_name: project.name,
          project_id: project.id,
        }));
      }
    } catch (err) {
      console.error(`Units load error for project ${project.id}:`, err);
    }
    return [];
  });

  const results = await Promise.all(promises);
  allUnits = results.flat();
}

// ── Switch View ────────────────────────────────────────────
async function switchView(view) {
  currentView = view;
  document
    .getElementById("btnProjects")
    ?.classList.toggle("active", view === "projects");
  document
    .getElementById("btnUnits")
    ?.classList.toggle("active", view === "units");

  if (view === "projects") {
    renderProjects(applyProjectFilters(allProjects));
  } else {
    // Show loading
    document.getElementById("contentArea").innerHTML =
      '<div class="col-12 text-center py-5"><div class="spinner-border" style="color:var(--primary-gold)"></div></div>';
    await loadAllUnits();
    renderUnits(applyUnitFilters(allUnits));
  }
}

// ── Apply Filters ──────────────────────────────────────────
function applyFilters() {
  if (currentView === "projects") {
    renderProjects(applyProjectFilters(allProjects));
  } else {
    renderUnits(applyUnitFilters(allUnits));
  }
}

function applyProjectFilters(list) {
  const q = (document.getElementById("searchInput")?.value || "").toLowerCase();
  return list.filter(
    (p) =>
      !q ||
      (p.name || "").toLowerCase().includes(q) ||
      (p.location || "").toLowerCase().includes(q) ||
      (p.description || "").toLowerCase().includes(q),
  );
}

function applyUnitFilters(list) {
  const q = (document.getElementById("searchInput")?.value || "").toLowerCase();
  const projId = document.getElementById("projectFilter")?.value || "";
  const status = (
    document.getElementById("statusFilter")?.value || ""
  ).toLowerCase();
  return list.filter((u) => {
    const text =
      `${u.name} ${u.type || ""} ${u.project_name || ""}`.toLowerCase();
    return (
      (!q || text.includes(q)) &&
      (!projId || String(u.project_id) === String(projId)) &&
      (!status || (u.status || "").toLowerCase() === status)
    );
  });
}

// ── Render Projects ────────────────────────────────────────
function renderProjects(list) {
  const container = document.getElementById("contentArea");
  container.innerHTML = "";

  if (!list.length) {
    container.innerHTML = `
      <div class="col-12">
        <div class="empty text-center py-5">
          <i class="fas fa-city fa-3x mb-3"></i>
          <p data-i18n="no_projects">No projects found.</p>
        </div>
      </div>`;
    return;
  }

  list.forEach((project) => {
    const imgSrc = project.cover_image_path
      ? project.cover_image_path.startsWith("http")
        ? project.cover_image_path
        : `${window.BASE_URL}/${project.cover_image_path}`
      : "https://placehold.co/600x400?text=No+Project+Image";

    const adminControls = isAdmin
      ? `
        <div class="proj-admin-actions mt-3 d-flex gap-2">
          <button class="btn btn-sm btn-outline-warning w-100"
            onclick="event.stopPropagation(); editProject('${project.id}')">
            <i class="fas fa-pen me-1"></i> Edit
          </button>
          <button class="btn btn-sm btn-outline-danger w-100"
            onclick="event.stopPropagation(); deleteProject('${project.id}','${(project.name || "").replace(/'/g, "\\'")}')">
            <i class="fas fa-trash me-1"></i> Delete
          </button>
        </div>
      `
      : "";

    const col = document.createElement("div");
    col.className = "col-xl-3 col-lg-4 col-md-6";

    col.innerHTML = `
      <div class="proj-card clickable" onclick="viewProjectUnits('${project.id}')">
        
        <img class="proj-img" src="${imgSrc}" alt="${project.name}">

        <div class="p-3">

          <div class="d-flex justify-content-between align-items-start mb-2">
            <h5 class="mb-0">${project.name || "Untitled Project"}</h5>
            <span class="badge badge-soft">${project.location || "New Cairo"}</span>
          </div>

          <div class="small text-muted mb-2" data-i18n="mixed_units">
            Mixed Units
          </div>

          <div class="d-flex gap-2 flex-wrap small">
            <span class="badge bg-dark border"><span data-i18n="units">Units</span>: ${project.units_count || 0}</span>
            <span class="badge bg-dark border"><span data-i18n="available">Available</span>: ${project.available_count || 0}</span>
            <span class="badge bg-dark border"><span data-i18n="sold">Sold</span>: ${project.sold_count || 0}</span>
          </div>

          <div class="mt-3 d-flex justify-content-between align-items-center">
            <div class="small" data-i18n="check_units">Check Units</div>
            <i class="fas fa-chevron-right gold"></i>
          </div>

          ${adminControls}

        </div>
      </div>
    `;

    container.appendChild(col);
  });
}

function viewUnitDetails(unitId) {
  window.location.href = `${window.BASE_URL}/property.html?unit_id=${unitId}`;
}
// ── Render Units ───────────────────────────────────────────
function renderUnits(list) {
  const container = document.getElementById("contentArea");
  container.innerHTML = "";

  if (!list.length) {
    container.innerHTML = `
      <div class="col-12">
        <div class="empty text-center py-5">
          <i class="fas fa-home fa-3x mb-3"></i>
          <p data-i18n="no_units">No units found in this category.</p>
        </div>
      </div>`;
    return;
  }

  list.forEach((unit) => {
    const status = (unit.status || "available").toLowerCase();
    
    const mainImage = unit.images?.find((i) => i.is_main);
    const imgSrc =
      getImageUrl(mainImage?.image_path || unit.images?.[0]?.image_path) ||
      "https://placehold.co/600x400?text=No+Unit+Image";
    const viewBtn = `<button class="btn btn-sm btn-primary flex-fill" onclick="viewUnitDetails('${unit.id}')"><i class="fas fa-eye me-1"></i>View Details</button>`;

    

    const col = document.createElement("div");
    col.className = "col-xl-3 col-lg-4 col-md-6";

    col.innerHTML = `
      <div class="unit-card">

        <img class="unit-img" src="${imgSrc}" alt="${unit.name}"
          onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">

        <div class="p-3">

          <div class="d-flex justify-content-between align-items-start mb-1">
            <h6 class="mb-0">${unit.name || "Unit"}</h6>
            <span class="badge status-${status}">${unit.status || "N/A"}</span>
          </div>

          <div class="small text-muted mb-2">
            <i class="fas fa-building me-1"></i>
            ${unit.project_name || "Standalone"}
          </div>

          <div class="small">
            <div><span data-i18n="type">Type</span>: ${unit.type || "-"}</div>
            <div><span data-i18n="area">Area</span>: ${unit.area_sqm || 0} m²</div>
            <div><span data-i18n="rooms">Rooms</span>: ${unit.rooms || 0}</div>
            <div><span data-i18n="baths">Baths</span>: ${unit.bathrooms || 0}</div>
          </div>

          <div class="mt-3 d-flex justify-content-between align-items-center">
            <div class="fw-bold">
              ${unit.price ? Number(unit.price).toLocaleString() : "Contact"} EGP
            </div>

        <div class="mt-3 d-flex gap-2 flex-wrap">
          ${viewBtn}

         
        </div>

        </div>
      </div>
    `;

    container.appendChild(col);
  });
}

// ── Navigate ───────────────────────────────────────────────
function viewProjectUnits(projectId) {
  window.location.href = `${window.BASE_URL}/project-units.html?project_id=${projectId}`;
}

// ── Project CRUD ───────────────────────────────────────────
function openAddProject() {
  document.getElementById("projectFormTitle").textContent = "Add Project";
  document.getElementById("projectId").value = "";
  document.getElementById("projectName").value = "";
  document.getElementById("projectLocation").value = "";
  document.getElementById("projectDescription").value = "";
  document.getElementById("projectImg").value = "";
  document.getElementById("projectImgFile").value = "";
  document.getElementById("projectImgPreview").style.display = "none";
  projectFormModal.show();
}

function editProject(projectId) {
  const p = allProjects.find((p) => String(p.id) === String(projectId));
  if (!p) return;
  document.getElementById("projectFormTitle").textContent = "Edit Project";
  document.getElementById("projectId").value = p.id;
  document.getElementById("projectName").value = p.name;
  document.getElementById("projectLocation").value = p.location || "";
  document.getElementById("projectDescription").value = p.description || "";
  document.getElementById("projectImg").value = p.cover_image_path || "";
  document.getElementById("projectImgFile").value = "";

  const preview = document.getElementById("projectImgPreview");
  if (p.cover_image_path) {
    const src = p.cover_image_path.startsWith("http")
      ? p.cover_image_path
      : `${window.BASE_URL}/${p.cover_image_path}`;
    preview.src = src;
    preview.style.display = "block";
  } else {
    preview.style.display = "none";
  }

  projectFormModal.show();
}

async function saveProject() {
  const id = document.getElementById("projectId").value;
  const name = document.getElementById("projectName").value.trim();
  const location = document.getElementById("projectLocation").value.trim();
  const desc = document.getElementById("projectDescription").value.trim();
  const imgUrl = document.getElementById("projectImg").value.trim();
  const fileInput = document.getElementById("projectImgFile");
  const btn = document.getElementById("saveProjectBtn");

  if (!name || !location) {
    showError("Name and location are required");
    return;
  }

  btn.disabled = true;
  btn.textContent = "Saving…";

  try {
    let cover_image_path = imgUrl || null;

    if (fileInput.files && fileInput.files[0]) {
      const fd = new FormData();
      fd.append("image", fileInput.files[0]);
      fd.append("type", "project");
      if (id) fd.append("id", id);
      const upRes = await uploadFile("/api/upload/image.php", fd);
      if (upRes && upRes.success) cover_image_path = upRes.data.path;
    }

    const payload = {
      name,
      location,
      description: desc || null,
      cover_image_path,
    };
    if (id) payload.id = id;

    const endpoint = id
      ? "/api/projects/update.php"
      : "/api/projects/create.php";
    const res = await fetchAPI(endpoint, {
      method: "POST",
      body: JSON.stringify(payload),
    });

    if (res && res.success) {
      showSuccess(id ? "Project updated" : "Project created");
      projectFormModal.hide();
      await loadProjects();
      switchView(currentView);
    } else {
      showError(res?.message || "Failed to save project");
    }
  } catch (err) {
    console.error("Save project error:", err);
    showError("Error saving project");
  } finally {
    btn.disabled = false;
    btn.textContent = "Save";
  }
}

async function deleteProject(projectId, projectName) {
  if (!confirm(`Delete project "${projectName}"? This cannot be undone.`))
    return;
  try {
    const res = await fetchAPI("/api/projects/delete.php", {
      method: "POST",
      body: JSON.stringify({ id: projectId }),
    });
    if (res && res.success) {
      showSuccess("Project deleted");
      await loadProjects();
      switchView(currentView);
    } else {
      showError(res?.message || "Failed to delete project");
    }
  } catch (err) {
    showError("Error deleting project");
  }
}

// ── Unit CRUD ──────────────────────────────────────────────
async function editUnit(unitId) {
  const unit = allUnits.find((u) => String(u.id) === String(unitId));
  if (!unit) return;

  // Set current editing ID for image management
  currentEditingUnitId = unitId;
  currentUnitImages = [];

  document.getElementById("unitFormTitle").textContent = "Edit Unit";
  document.getElementById("unitId").value = unit.id;
  document.getElementById("unitName").value = unit.name || "";
  document.getElementById("unitArea").value = unit.area_sqm || "";
  document.getElementById("unitRooms").value = unit.rooms || "";
  document.getElementById("unitBathrooms").value = unit.bathrooms || "";
  document.getElementById("unitFloor").value = unit.floor || "";
  document.getElementById("unitPrice").value = unit.price || "";
  document.getElementById("unitDesc").value = unit.description || "";

  // Clear image inputs
  const fileInput = document.getElementById("unitImgFile");
  const urlInput = document.getElementById("unitImgUrl");
  const preview = document.getElementById("unitImgPreview");

  if (fileInput) fileInput.value = "";
  if (urlInput) urlInput.value = "";
  if (preview) {
    preview.src = "";
    preview.style.display = "none";
  }

  // Load existing images for this unit
  await loadUnitImages(unitId);

  const matchOpt = (elId, val) => {
    const el = document.getElementById(elId);
    if (!el) return;
    const opt = [...el.options].find(
      (o) => o.value.toLowerCase() === (val || "").toLowerCase(),
    );
    if (opt) el.value = opt.value;
  };
  matchOpt("unitType", unit.type);
  matchOpt("unitStatus", unit.status);
  matchOpt("unitPayment", unit.payment_plan);
  matchOpt("unitDelivery", unit.delivery_date);

  unitFormModal.show();
}

async function saveUnit() {
  const id = document.getElementById("unitId").value;
  const projectId = allUnits.find(
    (u) => String(u.id) === String(id),
  )?.project_id;
  const name = document.getElementById("unitName").value.trim();
  const btn = document.getElementById("saveUnitBtn");

  if (!name) {
    showError("Unit name is required");
    return;
  }

  btn.disabled = true;
  btn.textContent = "Saving…";

  try {
    const payload = {
      project_id: projectId,
      name,
      type: document.getElementById("unitType").value,
      area_sqm: document.getElementById("unitArea").value
        ? parseFloat(document.getElementById("unitArea").value)
        : null,
      rooms: document.getElementById("unitRooms").value
        ? parseInt(document.getElementById("unitRooms").value)
        : null,
      bathrooms: document.getElementById("unitBathrooms").value
        ? parseInt(document.getElementById("unitBathrooms").value)
        : null,
      floor: document.getElementById("unitFloor").value
        ? parseInt(document.getElementById("unitFloor").value)
        : null,
      price: document.getElementById("unitPrice").value
        ? parseFloat(document.getElementById("unitPrice").value)
        : null,
      payment_plan: document.getElementById("unitPayment").value,
      delivery_date: document.getElementById("unitDelivery").value,
      status: document.getElementById("unitStatus").value,
      description: document.getElementById("unitDesc").value.trim() || null,
    };
    if (id) payload.id = id;

    const endpoint = id ? "/api/units/update.php" : "/api/units/create.php";
    const res = await fetchAPI(endpoint, {
      method: "POST",
      body: JSON.stringify(payload),
    });

    if (res && res.success) {
      showSuccess(id ? "Unit updated" : "Unit created");
      unitFormModal.hide();
      await loadAllUnits();
      if (currentView === "units") renderUnits(applyUnitFilters(allUnits));
    } else {
      showError(res?.message || "Failed to save unit");
    }
  } catch (err) {
    showError("Error saving unit");
  } finally {
    btn.disabled = false;
    btn.textContent = "Save Unit";
  }
}

async function deleteUnit(unitId) {
  if (!confirm("Delete this unit? This cannot be undone.")) return;
  try {
    const res = await fetchAPI("/api/units/delete.php", {
      method: "POST",
      body: JSON.stringify({ id: unitId }),
    });
    if (res && res.success) {
      showSuccess("Unit deleted");
      await loadAllUnits();
      renderUnits(applyUnitFilters(allUnits));
    } else {
      showError(res?.message || "Failed to delete unit");
    }
  } catch {
    showError("Error deleting unit");
  }
}

// ── Image Previews ─────────────────────────────────────────
function setupImagePreviews() {
  document.getElementById("projectImgFile")?.addEventListener("change", (e) => {
    const f = e.target.files[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = (ev) => {
      const p = document.getElementById("projectImgPreview");
      p.src = ev.target.result;
      p.style.display = "block";
    };
    r.readAsDataURL(f);
  });

  document.getElementById("projectImg")?.addEventListener("input", (e) => {
    const p = document.getElementById("projectImgPreview");
    if (e.target.value) {
      p.src = e.target.value;
      p.style.display = "block";
    } else p.style.display = "none";
  });

  // Unit image file preview
  document.getElementById("unitImgFile")?.addEventListener("change", (e) => {
    const f = e.target.files[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = (ev) => {
      const p = document.getElementById("unitImgPreview");
      p.src = ev.target.result;
      p.style.display = "block";
      // Clear URL input when file is selected
      const urlInput = document.getElementById("unitImgUrl");
      if (urlInput) urlInput.value = "";
    };
    r.readAsDataURL(f);
  });

  // Unit image URL preview
  document.getElementById("unitImgUrl")?.addEventListener("input", (e) => {
    const value = e.target.value.trim();
    const p = document.getElementById("unitImgPreview");
    if (value && isValidUrl(value)) {
      p.src = value;
      p.style.display = "block";
      // Clear file input when URL is entered
      const fileInput = document.getElementById("unitImgFile");
      if (fileInput) fileInput.value = "";
    } else {
      p.style.display = "none";
    }
  });
}

// ── Unit Image Management ──────────────────────────────────
function isValidUrl(str) {
  try {
    new URL(str);
    return true;
  } catch {
    return false;
  }
}

async function loadUnitImages(unitId) {
  if (!unitId) {
    currentUnitImages = [];
    renderUnitImageGallery();
    return;
  }

  try {
    const res = await fetchAPI(`/api/units/images/list.php?unit_id=${unitId}`);
    if (res?.success && res.data?.images) {
      currentUnitImages = res.data.images;
    } else {
      currentUnitImages = [];
    }
    renderUnitImageGallery();
  } catch (err) {
    console.error("Load unit images error:", err);
    currentUnitImages = [];
    renderUnitImageGallery();
  }
}

function getImageUrl(path) {
  if (!path) return "https://placehold.co/600x300?text=No+Image";
  if (path.startsWith("http")) return path;
  return `${window.BASE_URL}/${path}`;
}

function renderUnitImageGallery() {
  const galleryDiv = document.getElementById("unitImageGallery");
  if (!galleryDiv) return;

  galleryDiv.innerHTML = "";

  if (!currentUnitImages || currentUnitImages.length === 0) {
    galleryDiv.innerHTML =
      '<div class="small muted">No images yet. Upload one above.</div>';
    return;
  }

  currentUnitImages.forEach((img) => {
    if (!img || !img.id) return;

    const src = getImageUrl(img.image_path);
    const isMain = img.is_main === 1 || img.is_main === "1";

    const mainBtn = isMain
      ? '<span class="badge bg-success ms-1">📌 Main</span>'
      : `<button class="btn btn-xs btn-outline-secondary ms-1" onclick="setImageAsMain('${img.id}')" title="Set as cover image">Set Main</button>`;

    const galleryItemHtml = `
      <div class="small mb-2 p-2 border rounded d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <img src="${src}" alt="Unit image" 
               style="width:40px;height:40px;object-fit:cover;border-radius:3px;"
               onerror="this.src='https://placehold.co/40x40?text=Err'">
          <span>${isMain ? "📌 Cover" : "Gallery"}</span>
        </div>
        <div class="d-flex gap-1">
          ${mainBtn}
          <button class="btn btn-xs btn-danger" onclick="deleteUnitImage('${img.id}')" title="Delete image">Delete</button>
        </div>
      </div>`;

    galleryDiv.innerHTML += galleryItemHtml;
  });
}

async function uploadUnitImage() {
  console.log("UPLOAD UNIT IMAGE CLICKED");

  const fileInput = document.getElementById("unitImgFile");
  const urlInput = document.getElementById("unitImgUrl");
  const file = fileInput?.files?.[0];
  const imageUrl = urlInput?.value.trim();

  if (!file && !imageUrl) {
    showError("Select an image file or paste a URL");
    return;
  }

  if (!currentEditingUnitId) {
    showError("Save unit first before uploading images");
    return;
  }

  if (imageUrl && !isValidUrl(imageUrl)) {
    showError("Invalid image URL format");
    return;
  }

  const fd = new FormData();
  fd.append("unit_id", currentEditingUnitId);
  fd.append("set_as_main", currentUnitImages.length === 0 ? "1" : "0");

  if (file) {
    fd.append("image", file);
  } else if (imageUrl) {
    fd.append("image_url", imageUrl);
  }

  try {
    const res = await fetch(`${window.BASE_URL}/api/units/images/upload.php`, {
      method: "POST",
      body: fd,
      credentials: "include",
    });

    const data = await res.json();
    console.log("UPLOAD RESPONSE:", data);

    if (data.success) {
      showSuccess("Image uploaded successfully");
      fileInput.value = "";
      urlInput.value = "";
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(data.message || "Upload failed");
    }
  } catch (err) {
    console.error("Upload error:", err);
    showError("Upload error: " + err.message);
  }
}

async function setImageAsMain(imageId) {
  if (!currentEditingUnitId) {
    showError("No unit selected");
    return;
  }

  try {
    const res = await fetchAPI("/api/units/images/set-main.php", {
      method: "POST",
      body: JSON.stringify({
        image_id: imageId,
        unit_id: currentEditingUnitId,
      }),
    });

    if (res?.success) {
      showSuccess("Cover image updated");
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(res?.message || "Failed to set main image");
    }
  } catch (err) {
    console.error("Set main image error:", err);
    showError("Error setting main image");
  }
}

async function deleteUnitImage(imageId) {
  if (!currentEditingUnitId) {
    showError("No unit selected");
    return;
  }

  if (!confirm("Delete this image?")) return;

  try {
    const res = await fetchAPI("/api/units/images/delete.php", {
      method: "POST",
      body: JSON.stringify({
        image_id: imageId,
        unit_id: currentEditingUnitId,
      }),
    });

    if (res?.success) {
      showSuccess("Image deleted");
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(res?.message || "Failed to delete image");
    }
  } catch (err) {
    console.error("Delete image error:", err);
    showError("Error deleting image");
  }
}

// ── Toasts ─────────────────────────────────────────────────
function showToast(message, type = "success") {
  const id = "toast-" + Date.now();
  const bg = type === "success" ? "bg-success" : "bg-danger";
  const html = `<div id="${id}" class="toast align-items-center text-white ${bg} border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div></div>`;
  let c = document.getElementById("toast-container");
  if (!c) {
    c = document.createElement("div");
    c.id = "toast-container";
    c.className = "toast-container position-fixed bottom-0 end-0 p-3";
    document.body.appendChild(c);
  }
  c.insertAdjacentHTML("beforeend", html);
  const el = document.getElementById(id);
  new bootstrap.Toast(el, { delay: 4000 }).show();
  el.addEventListener("hidden.bs.toast", () => el.remove());
}
function showError(m) {
  showToast(m, "error");
}
function showSuccess(m) {
  showToast(m, "success");
}
