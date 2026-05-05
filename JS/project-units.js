// ============================================================
//  JS/project-units.js  — Project Units Page
// ============================================================
const $ = (s) => document.querySelector(s);

function qParam(name) {
  return new URLSearchParams(location.search).get(name);
}

// NEW: Constant for placeholder image
const PLACEHOLDER_IMAGE = "https://placehold.co/600x300?text=No+Image";

let currentProjectId = null;
let currentProject = null;
let allUnits = [];
let unitFormModal = null;
let isAdminUser = false;
let currentUnitImages = []; // Track images for current unit being edited
let currentEditingUnitId = null; // Track which unit is being edited

// ============================================================
// IMAGE HELPER
// ============================================================
function getImageUrl(path) {
  if (!path) return PLACEHOLDER_IMAGE;
  if (path.startsWith("http")) return path;
  return `${window.BASE_URL}/${path}`;
}

document.addEventListener("DOMContentLoaded", async () => {
  await initAuth();
  isAdminUser = window.__user && window.__user.role === "admin";

  // Hide Add Unit button for non-admins
  if (!isAdminUser) {
    const btn = document.getElementById("addUnitBtnPage");
    if (btn) btn.style.display = "none";
  }

  currentProjectId = qParam("project_id") || qParam("id");
  if (!currentProjectId) {
    $("#projectHeader").innerHTML = `
      <div class="p-5 text-center">
        <h3 class="gold">No Project Selected</h3>
        <p class="muted mb-3">Please select a project first.</p>
        <a href="properities.html" class="btn btn-primary">Back</a>
      </div>`;
    return;
  }

  const modalEl = document.getElementById("unitFormModal");
  if (modalEl) unitFormModal = new bootstrap.Modal(modalEl);

  await loadProject();

  $("#searchInput")?.addEventListener("input", renderUnits);
  $("#statusFilter")?.addEventListener("change", renderUnits);
  $("#saveUnitBtn")?.addEventListener("click", handleSaveUnit);
  $("#addUnitBtnPage")?.addEventListener("click", () => openUnitForm());
  wireUnitImagePreview();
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

// ── Load Project ───────────────────────────────────────────
async function loadProject() {
  try {
    const res = await fetchAPI(`/api/projects/list.php?id=${currentProjectId}`);
    if (!res || !res.success || !res.data) {
      showProjectError(
        "Failed to load project: " + (res?.message || "Unknown error"),
      );
      return;
    }
    const projects = Array.isArray(res.data) ? res.data : [];
    currentProject = projects.find(
      (p) => String(p.id) === String(currentProjectId),
    );
    if (!currentProject) {
      showProjectError("Project not found");
      return;
    }
    renderHeader();
    await loadUnits();
  } catch (err) {
    console.error("Load project error:", err);
    showProjectError("Error loading project");
  }
}

// ── Load Units ─────────────────────────────────────────────
async function loadUnits() {
  try {
    const res = await fetchAPI(
      `/api/units/list.php?project_id=${currentProjectId}`,
    );
    if (res && res.success) {
      allUnits = Array.isArray(res.data) ? res.data : [];
      renderHeader();
      renderUnits();
    } else {
      showError("Failed to load units: " + (res?.message || "Unknown error"));
    }
  } catch (err) {
    console.error("Load units error:", err);
    showError("Error loading units");
  }
}

// ── Render Header ──────────────────────────────────────────
function renderHeader() {
  const total = allUnits.length;
  const available = allUnits.filter(
    (u) => (u.status || "").toLowerCase() === "available",
  ).length;
  const sold = allUnits.filter(
    (u) => (u.status || "").toLowerCase() === "sold",
  ).length;
  const pending = allUnits.filter(
    (u) => (u.status || "").toLowerCase() === "pending",
  ).length;

  const img = getImageUrl(currentProject.cover_image_path);

  $("#projectHeader").innerHTML = `
    <img class="cover" 
         src="${img}" 
         alt="${currentProject.name}" 
         onerror="this.src='${PLACEHOLDER_IMAGE}'">
    <div class="p-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h2 class="gold mb-1">${currentProject.name || "Project"}</h2>
          <div class="muted">
            <i class="fas fa-map-marker-alt me-1"></i>${currentProject.location || "Unknown"}
          </div>
        </div>
        <a href="properities.html" class="btn btn-outline-light">
          <i class="fas fa-arrow-left me-2"></i>Back
        </a>
      </div>
      <div class="d-flex gap-2 flex-wrap mt-3">
        <span class="badge bg-dark border" style="border-color:#383838;">Total: ${total}</span>
        <span class="badge" style="background:#28a745">Available: ${available}</span>
        <span class="badge bg-warning text-dark">Pending: ${pending}</span>
        <span class="badge bg-danger">Sold: ${sold}</span>
      </div>
    </div>`;
}

// ── Render Units ───────────────────────────────────────────
function renderUnits() {
  const area = $("#unitsArea");
  if (!area) return;
  area.innerHTML = "";

  const q = ($("#searchInput")?.value || "").toLowerCase();
  const st = ($("#statusFilter")?.value || "").toLowerCase();

  const units = allUnits.filter((u) => {
    const text = `${u.name || ""} ${u.type || ""}`.toLowerCase();
    const matchQ = !q || text.includes(q);
    const matchSt = !st || (u.status || "").toLowerCase() === st;
    return matchQ && matchSt;
  });

  if (!units.length) {
    area.innerHTML =
      '<div class="col-12"><div class="empty">No units found.</div></div>';
    return;
  }

  units.forEach((u) => {
    const statusLower = (u.status || "").toLowerCase();
    const statusColor =
      {
        available: "status-available",
        sold: "status-sold",
        pending: "status-pending",
      }[statusLower] || "status-available";

    const mainImage = u.images?.find((i) => i.is_main);

    const imgSrc = getImageUrl(
      mainImage?.image_path || u.images?.[0]?.image_path,
    );
    const viewBtn = `<button class="btn btn-sm btn-primary flex-fill" onclick="viewUnitDetails('${u.id}')"><i class="fas fa-eye me-1"></i>View Details</button>`;
    const adminBtns = isAdminUser
      ? `<button class="btn btn-sm btn-primary flex-fill" onclick="openUnitForm('${u.id}')"><i class="fas fa-pen me-1"></i>Edit</button>
         <button class="btn btn-sm btn-primary flex-fill" onclick="deleteUnit('${u.id}')"><i class="fas fa-trash me-1"></i>Delete</button>`
      : "";

    area.innerHTML += `
      <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="unit-card h-100">
          <img class="unit-img" 
               src="${imgSrc}" 
               alt="${u.name}" 
               onerror="this.src='${PLACEHOLDER_IMAGE}'">
          <div class="p-3">
            <div class="d-flex justify-content-between align-items-start mb-1">
              <h6 class="mb-0">${u.name || "Unit"}</h6>
              <span class="badge ${statusColor}">${u.status || "Unknown"}</span>
            </div>
            <div class="small muted mb-2">${u.type || "N/A"}</div>
            <div class="small">
              <div><span class="muted">Area:</span> ${u.area_sqm || "N/A"} m²</div>
              <div><span class="muted">Rooms:</span> ${u.rooms || "N/A"}</div>
              <div><span class="muted">Price:</span> ${u.price ? Number(u.price).toLocaleString() : "N/A"}</div>
            </div>
            <div class="mt-3 d-flex gap-2 flex-wrap">
              ${viewBtn}
              ${adminBtns}
            </div>
          </div>
        </div>
      </div>`;
  });
}

// ── Open Unit Form ─────────────────────────────────────────
async function openUnitForm(unitId = null) {
  if (!isAdminUser) return;

  // ── RESET STATE ────────────────────────────────────────────
  currentUnitImages = [];
  currentEditingUnitId = null;

  const fields = [
    "unitId",
    "unitName",
    "unitArea",
    "unitRooms",
    "unitBathrooms",
    "unitPrice",
    "unitPayment",
    "unitDelivery",
    "unitFloor",
    "unitDesc",
    "unitImg",
  ];

  fields.forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.value = "";
  });

  // Reset select dropdowns
  if (document.getElementById("unitType")) {
    document.getElementById("unitType").value = "Apartment";
  }
  if (document.getElementById("unitStatus")) {
    document.getElementById("unitStatus").value = "Available";
  }

  // Clear preview image
  const prev = document.getElementById("unitImgPreview");
  if (prev) {
    prev.src = "";
    prev.style.display = "none";
  }

  // Clear file input
  const fileInput = document.getElementById("unitImgFile");
  if (fileInput) {
    fileInput.value = "";
  }

  // Clear gallery
  const galleryDiv = document.getElementById("unitImageGallery");
  if (galleryDiv) {
    galleryDiv.innerHTML = "";
  }

  // ── LOAD EXISTING UNIT ─────────────────────────────────────
  if (unitId) {
    currentEditingUnitId = unitId;
    document.getElementById("unitFormTitle").textContent = "Edit Unit";

    let unit = allUnits.find((u) => String(u.id) === String(unitId));

    if (!unit) {
      try {
        const res = await fetchAPI(`/api/units/get.php?id=${unitId}`);
        if (res?.success) unit = res.data;
      } catch (err) {
        console.error("Fetch unit error:", err);
      }
    }

    if (unit) {
      document.getElementById("unitId").value = unit.id;
      document.getElementById("unitName").value = unit.name || "";
      document.getElementById("unitArea").value = unit.area_sqm || "";
      document.getElementById("unitRooms").value = unit.rooms || "";
      document.getElementById("unitBathrooms").value = unit.bathrooms || "";
      document.getElementById("unitPrice").value = unit.price || "";
      document.getElementById("unitFloor").value = unit.floor || "";
      document.getElementById("unitDesc").value = unit.description || "";
      document.getElementById("unitImg").value = unit.cover_image_path || "";

      // Set dropdowns intelligently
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

      // Show cover image preview if available
      if (unit.cover_image_path && prev) {
        prev.src = getImageUrl(unit.cover_image_path);
        prev.style.display = "block";
      }

      // Load images for gallery
      await loadUnitImages(unitId);
    }
  } else {
    // ── NEW UNIT (CREATE MODE) ────────────────────────────────
    document.getElementById("unitFormTitle").textContent = "Add Unit";
    currentEditingUnitId = null;
    renderUnitImageGallery();
  }

  unitFormModal.show();
}

// ── Load Unit Images ──────────────────────────────────────
async function loadUnitImages(unitId) {
  if (!unitId) {
    console.warn("loadUnitImages called without unitId");
    currentUnitImages = [];
    renderUnitImageGallery();
    return;
  }

  try {
    const res = await fetchAPI(`/api/units/images/list.php?unit_id=${unitId}`);

    if (res?.success && res.data?.images) {
      currentUnitImages = res.data.images;
      console.log("Images loaded:", currentUnitImages.length, "images");
    } else {
      console.warn("Failed to load images:", res?.message);
      currentUnitImages = [];
    }

    renderUnitImageGallery();
  } catch (err) {
    console.error("Load unit images error:", err);
    currentUnitImages = [];
    renderUnitImageGallery();
  }
}

// ── Render Unit Image Gallery ──────────────────────────────
function renderUnitImageGallery() {
  const galleryDiv = document.getElementById("unitImageGallery");
  if (!galleryDiv) return;

  galleryDiv.innerHTML = "";

  // Show placeholder if no images
  if (!currentUnitImages || currentUnitImages.length === 0) {
    galleryDiv.innerHTML =
      '<div class="small muted">No images yet. Upload one above.</div>';
    return;
  }

  // Render each image in gallery
  currentUnitImages.forEach((img) => {
    if (!img || !img.id) return; // Skip invalid entries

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
               onerror="this.src='${PLACEHOLDER_IMAGE}'">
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

// ── Upload Unit Image (File or URL) ────────────────────────
async function uploadUnitImage() {
  console.log("UPLOAD CLICKED");

  const fileInput = document.getElementById("unitImgFile");
  const urlInput = document.getElementById("unitImgUrl");
  const file = fileInput?.files?.[0];
  const imageUrl = urlInput?.value.trim();

  // Validate: must have either file or URL
  if (!file && !imageUrl) {
    showError("Select an image file or paste a URL");
    return;
  }

  // If URL provided, validate it
  if (imageUrl && !file) {
    if (!isValidUrl(imageUrl)) {
      showError("Invalid image URL format");
      return;
    }
  }

  // ── AUTO-CREATE UNIT IF NOT SAVED ─────────────────────────
  if (!currentEditingUnitId) {
    console.log("Unit not saved yet. Auto-creating before upload...");

    const name = document.getElementById("unitName")?.value.trim();
    const typeEl = document.getElementById("unitType");

    if (!name) {
      showError("Unit name is required");
      return;
    }

    if (!typeEl || !typeEl.value) {
      showError("Unit type is required");
      return;
    }

    const payload = {
      project_id: currentProjectId,
      name: name,
      type: typeEl.value,
      area_sqm: parseFloat(document.getElementById("unitArea")?.value) || null,
      rooms: parseInt(document.getElementById("unitRooms")?.value) || 1,
      bathrooms: parseInt(document.getElementById("unitBathrooms")?.value) || 1,
      price: parseFloat(document.getElementById("unitPrice")?.value) || null,
      payment_plan: document.getElementById("unitPayment")?.value || null,
      delivery_date: document.getElementById("unitDelivery")?.value || null,
      status: document.getElementById("unitStatus")?.value || "available",
      floor: parseInt(document.getElementById("unitFloor")?.value) || null,
      description: document.getElementById("unitDesc")?.value?.trim() || null,
    };

    try {
      const createRes = await fetchAPI("/api/units/create.php", {
        method: "POST",
        body: JSON.stringify(payload),
      });

      console.log("CREATE RESPONSE:", createRes);

      if (!createRes?.success || !createRes?.data?.id) {
        showError(createRes?.message || "Failed to create unit");
        return;
      }

      currentEditingUnitId = createRes.data.id;
      document.getElementById("unitId").value = createRes.data.id;
      currentUnitImages = createRes.data.images || [];
      document.getElementById("unitFormTitle").textContent = "Edit Unit";
      renderUnitImageGallery();

      showSuccess("Unit created. Now uploading image...");

    } catch (err) {
      console.error(err);
      showError("Create unit failed");
      return;
    }
  }

  // ── UPLOAD IMAGE (FILE OR URL) ───────────────────────────
  const fd = new FormData();
  fd.append("unit_id", currentEditingUnitId);
  fd.append("set_as_main", currentUnitImages.length === 0 ? "1" : "0");

  // Add file OR URL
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
      // Refresh gallery immediately
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(data.message || "Upload failed");
    }

  } catch (err) {
    console.error(err);
    showError("Upload error: " + err.message);
  }
}

// ── URL Validation Helper ──────────────────────────────────
function isValidUrl(str) {
  try {
    new URL(str);
    return true;
  } catch {
    return false;
  }
}

// ── Set Image As Main ──────────────────────────────────────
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
      showSuccess("Cover updated");
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(res?.message || "Failed");
    }

  } catch (err) {
    console.error(err);
    showError("Error");
  }
}

// ── Delete Unit Image ──────────────────────────────────────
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
      // Refresh gallery immediately - removes the deleted image and may update cover
      await loadUnitImages(currentEditingUnitId);
    } else {
      showError(res?.message || "Failed to delete image");
    }
  } catch (err) {
    console.error("Delete image error:", err);
    showError("Error deleting image");
  }
}

// ── Save Unit ──────────────────────────────────────────────
async function handleSaveUnit() {
  if (!isAdminUser) return;

  const uid = document.getElementById("unitId").value;
  const name = document.getElementById("unitName").value.trim();
  const btn = document.getElementById("saveUnitBtn");

  if (!name) {
    showError("Unit name is required");
    return;
  }

  btn.disabled = true;
  const orig = btn.textContent;
  btn.textContent = "Saving…";

  try {
    const payload = {
      project_id: currentProjectId,
      name,
      type: document.getElementById("unitType").value || "apartment",
      area_sqm: parseFloat(document.getElementById("unitArea").value) || null,
      rooms: parseInt(document.getElementById("unitRooms").value) || 1,
      bathrooms: parseInt(document.getElementById("unitBathrooms").value) || 1,
      price: parseFloat(document.getElementById("unitPrice").value) || null,
      payment_plan: document.getElementById("unitPayment").value || null,
      delivery_date: document.getElementById("unitDelivery").value || null,
      status: document.getElementById("unitStatus").value || "available",
      floor: parseInt(document.getElementById("unitFloor").value) || null,
      description: document.getElementById("unitDesc").value.trim() || null,
    };

    if (uid) payload.id = uid;

    const endpoint = uid ? "/api/units/update.php" : "/api/units/create.php";
    const res = await fetchAPI(endpoint, {
      method: "POST",
      body: JSON.stringify(payload),
    });

    if (res?.success) {
      if (!uid && res.data?.id) {
        // ── NEW UNIT CREATED ───────────────────────────────
        currentEditingUnitId = res.data.id;
        document.getElementById("unitId").value = res.data.id;
        currentUnitImages = res.data.images || [];
        document.getElementById("unitFormTitle").textContent = "Edit Unit";

        showSuccess("Unit created. Ready for images.");
        renderUnitImageGallery();
      } else {
        // ── UNIT UPDATED ───────────────────────────────────
        showSuccess("Unit updated successfully");
        unitFormModal.hide();
        await loadUnits();
      }
    } else {
      showError(res?.message || "Failed to save unit");
    }
  } catch (err) {
    console.error("Save unit error:", err);
    showError("Error saving unit");
  } finally {
    btn.disabled = false;
    btn.textContent = orig;
  }
}

// ── Delete Unit ────────────────────────────────────────────
async function deleteUnit(unitId) {
  if (!isAdminUser || !confirm("Delete this unit?")) return;
  try {
    const res = await fetchAPI("/api/units/delete.php", {
      method: "POST",
      body: JSON.stringify({ id: unitId }),
    });
    if (res?.success) {
      showSuccess("Unit deleted");
      await loadUnits();
    } else showError(res?.message || "Failed to delete unit");
  } catch {
    showError("Error deleting unit");
  }
}

function viewUnitDetails(unitId) {
  window.location.href = `${window.BASE_URL}/property.html?unit_id=${unitId}`;
}

// ── Image Preview Logic ────────────────────────────────────
function wireUnitImagePreview() {
  const fileInput = document.getElementById("unitImgFile");
  const urlInput = document.getElementById("unitImgUrl");
  const preview = document.getElementById("unitImgPreview");

  // file upload preview
  if (fileInput) {
    fileInput.addEventListener("change", (e) => {
      const file = e.target.files?.[0];
      if (!file) return;

      const reader = new FileReader();

      reader.onload = (ev) => {
        if (preview) {
          preview.src = ev.target.result;
          preview.style.display = "block";
        }

        // Clear URL input when file is selected
        if (urlInput) urlInput.value = "";
      };

      reader.readAsDataURL(file);
    });
  }

  // URL input preview
  if (urlInput) {
    urlInput.addEventListener("input", (e) => {
      const value = e.target.value.trim();

      if (preview) {
        if (value) {
          // Only show preview if it looks like a valid URL
          if (isValidUrl(value)) {
            preview.src = value;
            preview.style.display = "block";
          }
        } else {
          preview.src = "";
          preview.style.display = "none";
        }
      }

      // Clear file input when URL is entered
      if (fileInput && value) {
        fileInput.value = "";
      }
    });
  }
}

// ── Error display ──────────────────────────────────────────
function showProjectError(msg) {
  $("#projectHeader").innerHTML = `
    <div class="p-5 text-center">
      <h3 class="gold">Error</h3>
      <p class="muted mb-3">${msg}</p>
      <a href="properities.html" class="btn btn-primary">Back</a>
    </div>`;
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

document.addEventListener("click", (e) => {
  if (e.target && e.target.id === "uploadUnitImageBtn") {
    uploadUnitImage();
  }
});
