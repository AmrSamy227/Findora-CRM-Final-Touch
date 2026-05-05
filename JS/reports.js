// ============================================================
// JS/reports.js — DB Integrated Reports Logic
// ============================================================

const $ = (s) => document.querySelector(s);
const BASE_URL = window.BASE_URL || "/findoraa-crm";

const formatCurrency = (v) =>
  new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "EGP",
    minimumFractionDigits: 0,
  }).format(v || 0);

// ── 1. DATA LOADING ─────────────────────────────────────────

async function fetchReportData() {
    const projectId = $("#projectScope").value;
    const period = $("#periodScope").value;
    
    try {
        const res = await fetch(`${BASE_URL}/api/reports/get_stats.php?project_id=${projectId}&days=${period}`, {
            credentials: 'include'
        });
        const result = await res.json();
        
        if (result.success) {
            const data = result.data;
            
            // Only rebuild scope options if it's the first load or "all"
            if (projectId === 'all') {
                buildScopeOptions(data.projects_list);
            }
            
            renderMetrics(data.metrics);
            renderProjectSummary(data.project_summary);
            renderAgentPerformance(data.agents);
            renderUnitsBreakdown(data.units);
            
            updateHints(projectId, period);
        }
    } catch (err) {
        console.error("Error loading report data:", err);
    }
}

// ── 2. RENDERING ──────────────────────────────────────────────

function buildScopeOptions(projects) {
    const scope = $("#projectScope");
    const currentVal = scope.value;
    
    scope.innerHTML = `<option value="all">All Projects</option>`;
    projects.forEach((p) => {
        const opt = document.createElement("option");
        opt.value = String(p.id);
        opt.textContent = p.name;
        scope.appendChild(opt);
    });
    
    scope.value = currentVal;
}

function renderMetrics(m) {
    $("#totalProjects").textContent = m.totalProjects;
    $("#totalUnits").textContent = m.totalUnits;
    $("#unitsSold").textContent = m.unitsSold;
    $("#unitsAvailable").textContent = m.unitsAvailable;
    $("#unitsPending").textContent = m.unitsPending;
    $("#totalRevenue").textContent = formatCurrency(m.totalRevenue);

    const revEl = document.getElementById("totalRevenue");
    if (revEl) {
        revEl.style.fontSize = revEl.textContent.length > 14 ? "clamp(0.9rem, 3.2vw, 1.15rem)" : "";
    }
}

function renderProjectSummary(projects) {
    const tbody = $("#projectsTableBody");
    tbody.innerHTML = "";

    if (!projects.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No projects found.</td></tr>`;
        return;
    }

    projects.forEach((p) => {
        tbody.innerHTML += `
            <tr>
                <td>${p.name}</td>
                <td>${p.location || "-"}</td>
                <td class="text-end">${p.total_units}</td>
                <td class="text-end positive">${p.sold_units}</td>
                <td class="text-end">${p.available_units}</td>
                <td class="text-end warning">${p.pending_units}</td>
            </tr>`;
    });
}

function renderAgentPerformance(agents) {
    const tbody = $("#agentsTableBody");
    tbody.innerHTML = "";

    if (!agents.length) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">No agents found.</td></tr>`;
        return;
    }

    agents.forEach((a) => {
        const deals = Number(a.deals_closed || 0);
        const revenue = Number(a.total_revenue || 0);
        const commissionRate = Number(a.commission_rate || 3.0);
        const estimatedCommission = (revenue * commissionRate) / 100;
        
        const st = (a.status || 'active').toLowerCase();
        const badgeClass = st === "active" ? "bg-success" : st === "on leave" ? "bg-warning text-dark" : "bg-danger";

        tbody.innerHTML += `
            <tr>
                <td>${a.name}</td>
                <td><span class="badge badge-status ${badgeClass}">${a.status || "Active"}</span></td>
                <td class="text-end">${deals}</td>
                <td class="text-end">${commissionRate}%</td>
                <td class="text-end positive">${formatCurrency(estimatedCommission)}</td>
            </tr>`;
    });
}

function renderUnitsBreakdown(units) {
    const tbody = $("#unitsTableBody");
    tbody.innerHTML = "";

    if (!units.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No units found.</td></tr>`;
        return;
    }

    units.forEach((u) => {
        const st = (u.status || 'available').toLowerCase();
        const badgeClass = st === "sold" ? "bg-danger" : st === "reserved" ? "bg-warning text-dark" : "bg-success";

        tbody.innerHTML += `
            <tr>
                <td>${u.project_name}</td>
                <td>${u.unit_name}</td>
                <td>${u.type || "-"}</td>
                <td class="text-end">${formatCurrency(u.price)}</td>
                <td><span class="badge badge-status ${badgeClass}">${u.status}</span></td>
                <td>${u.payment || "-"}</td>
            </tr>`;
    });
}

function updateHints(projectId, period) {
    $("#projectSummaryHint").textContent = projectId === "all" ? "Showing all projects" : "Filtered by selected project";
    $("#unitsBreakdownHint").textContent = period === "all" ? "All units across time" : `Filtered by last ${period} days`;
}

function exportPDF() {
    window.print();
}

// ── INIT ────────────────────────────────────────────────────

document.addEventListener("DOMContentLoaded", () => {
    fetchReportData();

    $("#projectScope").addEventListener("change", fetchReportData);
    $("#periodScope").addEventListener("change", fetchReportData);
    $("#exportBtn").addEventListener("click", exportPDF);
});
