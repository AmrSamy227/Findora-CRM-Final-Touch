// ============================================================
//  JS/property.js — Real-Time Property Details (Exact UI)
// ============================================================

const $ = (s) => document.querySelector(s);
const BASE_URL = window.BASE_URL || '';

// ── 1. HELPERS ──────────────────────────────────────────────
function qParam(name) {
  const params = new URLSearchParams(window.location.search);
  return params.get(name);
}

function createFeatureCard(icon, value, label) {
  return `
    <div class="feature-card">
      <i class="${icon}"></i>
      <strong>${value}</strong>
      <small>${label}</small>
    </div>
  `;
}

// ── 2. DATA LOADING ─────────────────────────────────────────
let currentUnit = null;

async function loadPropertyDetails() {
  const unitId = qParam("unit_id") || qParam("id");

  if (!unitId) {
    renderNotFound();
    return;
  }

  try {
    const response = await fetch(
      `${BASE_URL}/api/units/get.php?id=${unitId}`,
      { credentials: "include" },
    );

    if (!response.ok) {
      throw new Error(`Server Error: ${response.status}`);
    }

    const result = await response.json();

    if (result.success && result.data) {
      currentUnit = result.data;
      renderProperty(currentUnit);
    } else {
      renderNotFound();
    }
  } catch (err) {
    console.error("Fetch Error:", err);
    $("#content").innerHTML = `
      <div class="property-card p-4 text-center">
        <h2 class="text-danger">Error Loading Property</h2>
        <p class="text-white-50">Please make sure you are logged in and the property exists.</p>
      </div>
    `;
  }
}

// ── 3. GALLERY LOGIC ────────────────────────────────────────
let galleryIndex = 0;
let galleryImgs = [];

function updateGallery(i) {
  if (!galleryImgs.length) return;
  galleryIndex = (i + galleryImgs.length) % galleryImgs.length;
  $("#mainImg").src = galleryImgs[galleryIndex];

  document.querySelectorAll(".gallery-thumbs img").forEach((t, idx) => {
    t.classList.toggle("active", idx === galleryIndex);
  });
}

window.nextGallery = () => updateGallery(galleryIndex + 1);
window.prevGallery = () => updateGallery(galleryIndex - 1);

// ── DEAL MANAGEMENT MODAL ───────────────────────────────────
function injectDealModal() {
  if (document.getElementById('dealModal')) return;
  
  const modalHtml = `
    <div class="modal fade" id="dealModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content bg-dark text-light">
          <div class="modal-header">
            <h5 class="modal-title">Start Deal (Set Pending)</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form id="dealForm">
              <div class="mb-3">
                <label class="form-label">Client</label>
                <select class="form-select" id="dealClient" required>
                  <option value="" disabled selected>Loading clients...</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Deal Value</label>
                <input type="number" class="form-control" id="dealValue" required />
              </div>
              <button type="submit" class="btn btn-primary w-100">Confirm Deal</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  `;
  document.body.insertAdjacentHTML('beforeend', modalHtml);

  document.getElementById('dealForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const clientId = document.getElementById('dealClient').value;
    const dealValue = document.getElementById('dealValue').value;

    try {
        const res = await fetch(`${BASE_URL}/api/deals/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                property_id: currentUnit.id,
                client_id: clientId,
                deal_value: dealValue
            })
        });
        const result = await res.json();
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('dealModal')).hide();
            alert('Deal started successfully!');
            loadPropertyDetails();
        } else {
            alert(result.message || 'Error creating deal');
        }
    } catch(err) {
        console.error(err);
        alert('Server error creating deal');
    }
  });
}

async function fetchClientsForDeal() {
    const select = document.getElementById('dealClient');
    try {
        const res = await fetch(`${BASE_URL}/api/clients/list.php`);
        const result = await res.json();
        if (result.success && result.data && result.data.clients) {
            select.innerHTML = '<option value="" disabled selected>Select Client</option>';
            result.data.clients.forEach(c => {
                select.insertAdjacentHTML('beforeend', `<option value="${c.id}">${c.name} (${c.phone})</option>`);
            });
        }
    } catch(err) {
        console.error('Error fetching clients', err);
    }
}

window.openDealModal = () => {
    injectDealModal();
    fetchClientsForDeal();
    if(currentUnit && currentUnit.price) {
        document.getElementById('dealValue').value = currentUnit.price;
    }
    new bootstrap.Modal(document.getElementById('dealModal')).show();
};

window.closeDeal = async () => {
    if(!confirm("Are you sure you want to close this deal and mark property as Sold?")) return;
    try {
        const res = await fetch(`${BASE_URL}/api/deals/close.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ deal_id: currentUnit.active_deal_id })
        });
        const result = await res.json();
        if (result.success) {
            alert('Deal closed successfully!');
            loadPropertyDetails();
        } else {
            alert(result.message || 'Error closing deal');
        }
    } catch(err) {
        alert('Server error closing deal');
    }
};

window.markDealLost = async () => {
    if(!confirm("Are you sure you want to mark this deal as lost and make property Available?")) return;
    try {
        const res = await fetch(`${BASE_URL}/api/deals/mark-lost.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ deal_id: currentUnit.active_deal_id })
        });
        const result = await res.json();
        if (result.success) {
            alert('Deal marked as lost!');
            loadPropertyDetails();
        } else {
            alert(result.message || 'Error marking deal as lost');
        }
    } catch(err) {
        alert('Server error marking deal as lost');
    }
};


// ── 4. UI RENDERING (EXACT UI REPLICA) ──────────────────────
function renderProperty(u) {
  const content = $("#content");

  galleryImgs = [];
  if (u.gallery && u.gallery.length > 0) {
    galleryImgs = u.gallery.map((img) => img.image_path);
  } else if (u.cover_image_path) {
    galleryImgs = [u.cover_image_path];
  } else {
    galleryImgs = ["https://picsum.photos/900/600"];
  }

  const currentStatus = String(u.status || "available").toUpperCase();
  let statusClass = "status-available";
  if (currentStatus === "SOLD") statusClass = "status-sold";
  else if (currentStatus === "RESERVED" || currentStatus === "PENDING") statusClass = "status-pending";

  const formattedPrice = new Intl.NumberFormat("en-EG", {
    style: "currency",
    currency: "EGP",
    maximumFractionDigits: 0,
  }).format(u.price);

  let manageDealHtml = "";
  if (currentStatus === "AVAILABLE") {
      manageDealHtml = `<button class="btn btn-warning w-100 mb-2 mt-3" onclick="openDealModal()" style="font-weight: 600;"><i class="fas fa-handshake me-2"></i>Start Deal (Pending)</button>`;
  } else if ((currentStatus === "RESERVED" || currentStatus === "PENDING") && u.active_deal_id) {
      manageDealHtml = `
        <button class="btn btn-success w-100 mb-2 mt-3" onclick="closeDeal()" style="font-weight: 600;"><i class="fas fa-check-circle me-2"></i>Close Deal (Sold)</button>
        <button class="btn btn-danger w-100 mb-2" onclick="markDealLost()" style="font-weight: 600;"><i class="fas fa-times-circle me-2"></i>Mark Deal Lost</button>
      `;
  }

  // Assigned Agent Block
  let assignedAgentHtml = "";
  if (u.assigned_agent_id) {
      assignedAgentHtml = `
        <div class="d-flex align-items-center mt-3">
            <img src="${u.assigned_agent_avatar || 'https://i.pravatar.cc/150'}" alt="Agent" class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover; border: 2px solid #D4AF37;">
            <div>
                <strong class="d-block text-white">${u.assigned_agent_name || 'Agent'}</strong>
                <small class="text-gray-100">Assigned Agent</small>
            </div>
        </div>
      `;
  } else {
      assignedAgentHtml = `
        <p class=" small mt-2 mb-3">No agent is currently assigned to this property.</p>
        <button class="btn btn-outline-warning w-100 btn-sm" onclick="assignToMe()" style="font-weight: 600;">
            <i class="fas fa-user-plus me-2"></i>Assign to Me
        </button>
      `;
  }

  content.innerHTML = `
    <div class="property-card p-3 p-lg-5">
      <div class="header-row mb-3">
        <div>
          <h1 class="unit-name">${u.name}</h1>
          <div class="project-meta">
            <i class="fas fa-building me-1"></i>${u.project_name || "Standalone Unit"}
            <span class="mx-2">|</span>
            <i class="fas fa-tag me-1"></i>${u.type}
          </div>
        </div>
        <div class="status-badge-btn ${statusClass}">
          <i class="fas fa-circle" style="font-size:.6rem"></i> ${currentStatus}
        </div>
      </div>

      <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
          <div class="gallery-wrap mb-3">
            <img id="mainImg" src="${galleryImgs[0]}" class="gallery-main" alt="${u.name}" />
            <div class="gallery-nav">
              <button class="gallery-btn" type="button" onclick="prevGallery()">
                <i class="fas fa-chevron-left"></i>
              </button>
              <button class="gallery-btn" type="button" onclick="nextGallery()">
                <i class="fas fa-chevron-right"></i>
              </button>
            </div>
          </div>

          <div class="gallery-thumbs mb-4">
            ${galleryImgs
              .map(
                (src, i) => `
              <img src="${src}" class="${i === 0 ? "active" : ""}" 
                   onclick="updateGallery(${i})" alt="Thumb ${i + 1}" />
            `,
              )
              .join("")}
          </div>

          <div class="section-title">Key Features</div>
          <div class="feature-row mb-4">
            ${createFeatureCard("fas fa-hand-holding-usd", formattedPrice, "Price")}
            ${createFeatureCard("fas fa-ruler-combined", (u.area_sqm || "-") + " sqm", "Area")}
            ${createFeatureCard("fas fa-bed", u.rooms || "-", "Rooms")}
            ${createFeatureCard("fas fa-credit-card", u.payment_plan || "-", "Payment")}
            ${createFeatureCard("fas fa-truck-loading", u.delivery_date || "-", "Delivery")}
          </div>

          <div class="section-title">Description</div>
          <p class="description mb-0">
            ${u.description || "No detailed description available for this property."}
          </p>
        </div>

        <div class="col-lg-4">
          <div class="side-card" style="display: flex; flex-direction: column; gap: 1.5rem;">
            
            <!-- Location Block -->
            <div>
              <div class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Location</div>
              <div class="map-wrap mt-2">
                <iframe src="https://maps.google.com/maps?q=${encodeURIComponent(u.name + " " + (u.project_name || ""))}&t=&z=13&ie=UTF8&iwloc=&output=embed" 
                        width="100%" height="100%" style="border:0" loading="lazy"></iframe>
              </div>
            </div>

            <!-- Assigned Agent Block -->
            <div style="background: rgba(0,0,0,0.2); padding: 1.25rem; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05);">
              <div class="section-title mb-0" style="color: #D4AF37;"><i class="fas fa-user-tie me-2"></i>Assigned Agent</div>
              ${assignedAgentHtml}
            </div>

            <!-- Inquire & Deal Mgmt Block -->
            <div>
              <div class="section-title mb-3"><i class="fas fa-info-circle me-2"></i>Inquire</div>
              <button class="btn btn-primary w-100 mb-2" id="callBtn" style="font-weight: 600;">
                <i class="fas fa-phone-alt me-2"></i>Request a Call
              </button>
              <a href="properities.html" class="btn btn-outline-light w-100" style="font-weight: 600;">
                <i class="fas fa-arrow-left me-2"></i>Back to Search
              </a>
              ${manageDealHtml}
            </div>

          </div>
        </div>
      </div>
    </div>
  `;

  const obs = new IntersectionObserver(
    (entries) => {
      entries.forEach(
        (e) => e.isIntersecting && e.target.classList.add("visible"),
      );
    },
    { threshold: 0.12 },
  );
  document.querySelectorAll(".fade-up").forEach((el) => obs.observe(el));
}

window.assignToMe = async () => {
    try {
        const res = await fetch(`${BASE_URL}/api/units/assign_agent.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ property_id: currentUnit.id, action: 'assign' })
        });
        const result = await res.json();
        if (result.success) {
            alert('You are now assigned to this property!');
            loadPropertyDetails();
        } else {
            alert(result.message || 'Error assigning agent');
        }
    } catch(err) {
        alert('Server error assigning agent');
    }
};

function renderNotFound() {
  $("#content").innerHTML = `
    <div class="property-card p-5 text-center">
      <h2 class="unit-name">Property not found</h2>
      <a href="properities.html" class="btn btn-primary mt-3">Back to Properties</a>
    </div>`;
}

// ── 5. INITIALIZE ───────────────────────────────────────────
document.addEventListener("DOMContentLoaded", loadPropertyDetails);
