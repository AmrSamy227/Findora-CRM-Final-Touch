// ============================================================
// JS/hr-dashboard.js — DB Integrated HR Logic
// ============================================================

const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);
const BASE_URL = window.BASE_URL || "/findoraa-crm";

let employeesData = [];

// ── 1. HELPERS ──────────────────────────────
const statusBadge = (s) => {
    const status = (s || 'Active').toLowerCase();
    if (status === "active") return '<span class="badge bg-success">Active</span>';
    if (status === "on leave") return '<span class="badge bg-warning text-dark">On Leave</span>';
    return '<span class="badge bg-secondary">Inactive</span>';
};

const formatCurrency = (v) =>
  new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "EGP",
    minimumFractionDigits: 0,
  }).format(v || 0);

// ── 2. DATA LOADING ─────────────────────────────────────────
async function loadDashboardStats() {
    try {
        const res = await fetch(`api/hr/dashboard_stats.php`, {
            credentials: 'include'
        });
        
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }

        const result = await res.json();
        if (result.success && result.data) {
            updateKpis(result.data.kpis);
            renderLeaderboard(result.data.leaderboard);
            renderTopPerformers(result.data.leaderboard);
        } else {
            console.error("HR stats failed:", result.message);
            $("#leaderboardTbody").innerHTML = `<tr><td colspan="4" class="text-center text-danger py-4">Error: ${result.message || 'Unknown error'}</td></tr>`;
        }
    } catch (err) {
        console.error("Error loading HR stats:", err);
        $("#leaderboardTbody").innerHTML = `<tr><td colspan="4" class="text-center text-danger py-4">Failed to load data. Please check your connection.</td></tr>`;
    }
}

async function loadEmployees() {
    try {
        const res = await fetch(`api/users/list.php?role=agent`, {
            credentials: 'include'
        });
        
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }

        const result = await res.json();
        if (result.success) {
            employeesData = result.data;
            renderEmployees();
        } else {
            console.error("Load employees failed:", result.message);
            $("#employeeTbody").innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">Error: ${result.message}</td></tr>`;
        }
    } catch (err) {
        console.error("Error loading employees:", err);
        $("#employeeTbody").innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">Failed to load employees list.</td></tr>`;
    }
}

// ── 3. RENDERING ───────────────────────────────────────────
const updateKpis = (kpis) => {
  $("#totalEmployeesKpi").textContent = kpis.total_employees;
  $("#activeEmployeesKpi").textContent = kpis.active_agents;
  $("#totalDealsKpi").textContent = kpis.total_deals;
  $("#totalRevenueKpi").textContent = formatCurrency(kpis.total_revenue);
};

const renderEmployees = (list = employeesData) => {
  const tbody = $("#employeeTbody");
  tbody.innerHTML = "";

  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">No employees found.</td></tr>';
    return;
  }

  list.forEach((emp) => {
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${emp.id}</td>
      <td><strong>${emp.name}</strong><div class="small text-muted">${emp.email}</div></td>
      <td>${emp.job_title || emp.role.toUpperCase()}</td>
      <td>${emp.team || '—'}</td>
      <td>${statusBadge(emp.status)}</td>
      <td class="text-end">${formatCurrency(emp.total_revenue || 0)}</td>
      <td class="text-end">
        <button class="btn btn-sm btn-info" onclick="editEmployee(${emp.id})" title="Edit"><i class="fas fa-edit"></i></button>
        <button class="btn btn-sm btn-danger" onclick="deleteEmployee(${emp.id})" title="Delete"><i class="fas fa-trash"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
  });
};

const renderLeaderboard = (leaderboard) => {
  const tbody = $("#leaderboardTbody");
  tbody.innerHTML = "";

  if (!leaderboard || !leaderboard.length) {
    tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4">No data available.</td></tr>';
    return;
  }

  leaderboard.forEach((emp, idx) => {
    const tr = document.createElement("tr");
    const medal = idx === 0 ? "🥇" : idx === 1 ? "🥈" : idx === 2 ? "🥉" : idx + 1;

    tr.innerHTML = `
      <td>${medal}</td>
      <td><strong>${emp.name}</strong> <span class="text-muted small">${emp.job_title || emp.role}</span></td>
      <td class="text-end"><strong style="color:var(--primary-gold);">${emp.deals_count || 0}</strong></td>
      <td class="text-end"><strong style="color:var(--primary-gold);">${formatCurrency(emp.revenue || 0)}</strong></td>
    `;
    tbody.appendChild(tr);
  });
};

const renderTopPerformers = (leaderboard) => {
  const top = [...leaderboard]
    .sort((a, b) => (b.revenue || 0) - (a.revenue || 0))
    .slice(0, 3);

  const container = $("#topPerformersContainer");
  if (!top.length || top[0].revenue === 0) {
    container.innerHTML = '<p class="text-center mb-0 text-secondary-muted">No revenue data yet</p>';
    return;
  }

  container.innerHTML = `
    <div class="d-flex flex-column gap-2">
      ${top.map((emp, i) => `
          <div class="d-flex justify-content-between align-items-center p-2 rounded border" style="background: var(--bg-dark); border-color: var(--border-color) !important;">
            <div>
              <div style="color: var(--text-primary);"><strong>${i + 1}. ${emp.name}</strong></div>
              <div class="text-muted small">${emp.job_title || emp.role}</div>
            </div>
            <div class="text-end">
              <div class="gold" style="font-size:1.2rem;font-weight:700">${formatCurrency(emp.revenue || 0)}</div>
              <div class="text-muted small">${emp.deals_count || 0} deals</div>
            </div>
          </div>`
        ).join("")}
    </div>
  `;
};

// ── 4. ACTIONS ──────────────────────────────────────────────
const employeeModal = new bootstrap.Modal($("#addEmployeeModal"));

window.addNewEmployee = () => {
    $("#employeeForm").reset();
    $("#employeeId").value = "";
    $("#pwNote").style.display = "none";
    $("#employeeEmail").disabled = false;
    $("#modalTitle").textContent = "Add New Employee";
    employeeModal.show();
};

window.editEmployee = (id) => {
    const emp = employeesData.find(e => e.id === id);
    if (!emp) return;

    $("#employeeId").value = emp.id;
    $("#employeeName").value = emp.name;
    $("#employeeEmail").value = emp.email;
    $("#employeeEmail").disabled = true; // Email usually not editable for safety
    $("#employeeRole").value = emp.role;
    $("#employeeJobTitle").value = emp.job_title || "";
    $("#employeeTeam").value = emp.team || "";
    $("#employeeStatus").value = emp.status || "Active";
    $("#employeeCommission").value = emp.commission_rate || 3.0;
    $("#employeePassword").value = "";
    $("#pwNote").style.display = "block";
    
    $("#modalTitle").textContent = "Edit Employee";
    employeeModal.show();
};

$("#saveEmployeeBtn").addEventListener("click", async () => {
    const id = $("#employeeId").value;
    const name = $("#employeeName").value.trim();
    const email = $("#employeeEmail").value.trim();
    const password = $("#employeePassword").value;
    const role = $("#employeeRole").value;
    const job_title = $("#employeeJobTitle").value.trim();
    const team = $("#employeeTeam").value;
    const status = $("#employeeStatus").value;
    const commission_rate = $("#employeeCommission").value;

    if (!name || !role || (!id && (!email || !password))) {
        return alert("Please fill in all required fields (Name, Email, Password, Role).");
    }

    const payload = {
        id: id || undefined,
        name,
        email,
        role,
        job_title,
        team,
        status,
        commission_rate
    };

    if (password) payload.password = password;

    try {
        const endpoint = id ? `${BASE_URL}/api/users/update.php` : `${BASE_URL}/api/users/create.php`;
        const method = id ? 'PUT' : 'POST';
        
        const res = await fetch(endpoint, {
            method: method,
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.__csrfToken
            },
            credentials: 'include',
            body: JSON.stringify(payload)
        });

        const result = await res.json();
        if (result.success) {
            employeeModal.hide();
            loadEmployees();
            loadDashboardStats();
        } else {
            alert(result.message);
        }
    } catch (err) {
        console.error(err);
    }
});

window.deleteEmployee = async (id) => {
    if (!confirm("Are you sure you want to delete this employee?")) return;
    try {
        const res = await fetch(`${BASE_URL}/api/users/delete.php`, {
            method: 'DELETE',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.__csrfToken
            },
            credentials: 'include',
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        if (result.success) {
            loadEmployees();
            loadDashboardStats();
        } else {
            alert(result.message);
        }
    } catch (err) {
        console.error(err);
    }
};

// ── 5. FILTERS ──────────────────────────────────────────────
const applyFilters = () => {
  const q = $("#searchInput").value.toLowerCase().trim();
  const role = $("#roleFilter").value.toLowerCase();
  const status = $("#statusFilter").value;

  const filtered = employeesData.filter((emp) => {
    const matchesQ = !q || 
        emp.name.toLowerCase().includes(q) || 
        emp.id.toString().includes(q) || 
        (emp.job_title && emp.job_title.toLowerCase().includes(q));
    
    // Filter matches system role (agent, hr) OR custom job title (Senior Agent, etc)
    const matchesRole = !role || 
        emp.role.toLowerCase() === role || 
        (emp.job_title && emp.job_title.toLowerCase().includes(role));
        
    const matchesStatus = !status || emp.status === status;

    return matchesQ && matchesRole && matchesStatus;
  });

  renderEmployees(filtered);
};

$("#searchInput").addEventListener("input", applyFilters);
$("#roleFilter").addEventListener("change", applyFilters);
$("#statusFilter").addEventListener("change", applyFilters);

// ── INIT ────────────────────────────────────────────────────
document.addEventListener("DOMContentLoaded", () => {
    // Wait for auth-utils to possibly finish
    const init = () => {
        loadDashboardStats();
        loadEmployees();
    };

    if (window.__user) {
        init();
    } else {
        // If auth-utils is still fetching, it might set __user later
        // or we can just wait a bit or listen for an event
        // For now, let's just run it; cookies will handle auth.
        init();
    }
});
