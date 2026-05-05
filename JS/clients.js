// ============================================================
// JS/clients.js — DB Integration (Removed localStorage)
// ============================================================

const BASE_URL = window.BASE_URL || '';

let contacts = [];
let agents = [];

// ── 1. HELPERS & NOTIFICATIONS ──────────────────────────────
function updateNotificationCounter() {
    fetch(`${BASE_URL}/api/notifications/list.php`)
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data && res.data.notifications) {
                const unread = res.data.notifications.filter(n => parseInt(n.is_read) === 0).length;
                const counters = document.querySelectorAll(".notification-counter");
                counters.forEach(counter => {
                    if (unread > 0) {
                        counter.textContent = unread;
                        counter.style.display = "inline-flex";
                    } else {
                        counter.style.display = "none";
                    }
                });
            }
        })
        .catch(err => console.error("Notification load error", err));
}

// ── 2. AGENTS LOGIC ─────────────────────────────────────────
async function loadAgents() {
    try {
        const response = await fetch(`${BASE_URL}/api/team/members.php`);
        const result = await response.json();
        if (result.success && result.data && result.data.members) {
            agents = result.data.members.filter(m => String(m.role).toLowerCase() === 'agent' && parseInt(m.is_active) === 1);
            refreshAgentDropdowns();
        }
    } catch (e) {
        console.error("Error loading agents:", e);
    }
}

function fillAgentDropdown(selectId, selectedId = "") {
    const select = document.getElementById(selectId);
    if (!select) return;

    select.innerHTML = "";

    if (!agents.length) {
        select.innerHTML = `<option disabled selected>No agents available</option>`;
        return;
    }

    select.insertAdjacentHTML(
        "beforeend",
        `<option value="" disabled ${!selectedId ? "selected" : ""}>Select agent</option>`
    );

    agents.forEach((agent) => {
        const opt = document.createElement("option");
        opt.value = agent.id;
        opt.textContent = agent.name;
        if (String(agent.id) === String(selectedId)) opt.selected = true;
        select.appendChild(opt);
    });
}

function refreshAgentDropdowns() {
    fillAgentDropdown("contactAgent");
    const currentEditVal = document.getElementById("editAgent")?.value || "";
    fillAgentDropdown("editAgent", currentEditVal);
}

// ── 3. CLIENTS LOGIC ────────────────────────────────────────
async function loadContacts() {
    try {
        const response = await fetch(`${BASE_URL}/api/clients/list.php`);
        const result = await response.json();
        if (result.success && result.data && result.data.clients) {
            contacts = result.data.clients;
            renderContacts();
        }
    } catch (e) {
        console.error("Error loading contacts:", e);
    }
}

function renderContacts(filteredContacts = null) {
    const contactsToRender = filteredContacts || contacts;
    const tableBody = document.getElementById("contactsTable");
    tableBody.innerHTML = "";

    if (contactsToRender.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center py-4">No contacts found.</td></tr>`;
        document.getElementById("searchInfo").style.display = "none";
        return;
    }

    contactsToRender.forEach((contact) => {
        const row = `
            <tr>
              <td>${contact.name}</td>
              <td>${contact.phone}</td>
              <td><span class="status-badge">${contact.status}</span></td>
              <td>${contact.agent_name || "-"}</td>
              <td>${formatLastContact(contact.last_contact)}</td>
              <td>${contact.notes ? contact.notes : "-"}</td>
              <td>
                <button class="btn-edit editBtn" data-id="${contact.id}">Edit</button>
                <button class="btn-delete deleteBtn" data-id="${contact.id}">Delete</button>
              </td>
            </tr>
          `;
        tableBody.insertAdjacentHTML("beforeend", row);
    });

    const searchInfo = document.getElementById("searchInfo");
    const resultsCount = document.getElementById("searchResultsCount");
    if (filteredContacts) {
        resultsCount.textContent = filteredContacts.length;
        searchInfo.style.display = "block";
    } else {
        searchInfo.style.display = "none";
    }
}

function formatLastContact(dateStr) {
    if (!dateStr) return "-";
    const contactDate = new Date(dateStr);
    if (isNaN(contactDate.getTime())) return dateStr || "-";
    const now = new Date();
    const diffMs = now - contactDate;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    if (diffDays === 0) return "Today";
    if (diffDays === 1) return "1 day ago";
    if (diffDays < 7) return `${diffDays} days ago`;
    if (diffDays < 30) return `${Math.floor(diffDays / 7)} weeks ago`;
    return contactDate.toLocaleDateString();
}

function searchContacts(query) {
    const searchTerm = query.toLowerCase().trim();
    if (!searchTerm) {
        renderContacts();
        return;
    }

    const filtered = contacts.filter(
        (contact) =>
            contact.name.toLowerCase().includes(searchTerm) ||
            (contact.status || "").toLowerCase().includes(searchTerm) ||
            (contact.phone || "").toLowerCase().includes(searchTerm) ||
            (contact.agent_name || "").toLowerCase().includes(searchTerm) ||
            (contact.notes && contact.notes.toLowerCase().includes(searchTerm))
    );

    renderContacts(filtered);
}

// Add new contact
document.getElementById("addContactForm").addEventListener("submit", async function (e) {
    e.preventDefault();

    const newContact = {
        name: document.getElementById("contactName").value.trim(),
        phone: document.getElementById("contactNumber").value.trim(),
        status: document.getElementById("contactStatus").value,
        agent_id: document.getElementById("contactAgent").value,
        notes: document.getElementById("contactNotes").value.trim(),
    };

    if (!newContact.name || !newContact.phone || !newContact.agent_id) {
        alert("Name, Number, and Agent are required.");
        return;
    }

    try {
        const res = await fetch(`${BASE_URL}/api/clients/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(newContact)
        });
        const result = await res.json();
        
        if (result.success) {
            await loadContacts();
            document.getElementById("addContactForm").reset();
            const modal = bootstrap.Modal.getInstance(document.getElementById("addContactModal"));
            modal.hide();
            alert("Contact added successfully!");
        } else {
            alert(result.message || "Failed to add contact");
        }
    } catch (err) {
        console.error(err);
        alert("An error occurred");
    }
});

// Edit Contact
let currentEditId = null;
document.addEventListener("click", function (e) {
    if (e.target.classList.contains("editBtn")) {
        currentEditId = parseInt(e.target.getAttribute("data-id"));
        const contact = contacts.find(c => c.id == currentEditId);
        
        if (contact) {
            document.getElementById("editName").value = contact.name;
            document.getElementById("editNumber").value = contact.phone;
            document.getElementById("editStatus").value = contact.status || 'new';
            
            fillAgentDropdown("editAgent", contact.assigned_agent_id);

            document.getElementById("editNotes").value = contact.notes || "";
            new bootstrap.Modal(document.getElementById("editContactModal")).show();
        }
    }
});

document.getElementById("editContactForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    if (currentEditId) {
        const updatedContact = {
            id: currentEditId,
            name: document.getElementById("editName").value.trim(),
            phone: document.getElementById("editNumber").value.trim(),
            status: document.getElementById("editStatus").value,
            agent_id: document.getElementById("editAgent").value,
            notes: document.getElementById("editNotes").value.trim(),
        };

        if (!updatedContact.name || !updatedContact.phone || !updatedContact.agent_id) {
            alert("Name, Number, and Agent are required.");
            return;
        }

        try {
            const res = await fetch(`${BASE_URL}/api/clients/update.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(updatedContact)
            });
            const result = await res.json();
            
            if (result.success) {
                await loadContacts();
                bootstrap.Modal.getInstance(document.getElementById("editContactModal")).hide();
                alert("Contact updated successfully!");
                currentEditId = null;
            } else {
                alert(result.message || "Failed to update contact");
            }
        } catch (err) {
            console.error(err);
            alert("An error occurred");
        }
    }
});

// Delete contact
document.addEventListener("click", async function (e) {
    if (e.target.classList.contains("deleteBtn")) {
        const id = parseInt(e.target.getAttribute("data-id"));
        if (confirm("Are you sure you want to delete this contact?")) {
            try {
                const res = await fetch(`${BASE_URL}/api/clients/delete.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                const result = await res.json();
                
                if (result.success) {
                    await loadContacts();
                } else {
                    alert(result.message || "Failed to delete contact");
                }
            } catch (err) {
                console.error(err);
                alert("An error occurred");
            }
        }
    }
});

document.getElementById("contactSearch").addEventListener("input", function (e) {
    searchContacts(e.target.value);
});

// Chat Ball
document.getElementById("chatBallBtn").onclick = function () {
    document.getElementById("chatBallModal").classList.add("active");
};
document.getElementById("chatBallForm").onsubmit = function (e) {
    e.preventDefault();
    document.getElementById("chatBallSuccess").style.display = "block";
    setTimeout(function () {
        document.getElementById("chatBallSuccess").style.display = "none";
        document.getElementById("chatBallModal").classList.remove("active");
        document.getElementById("chatBallForm").reset();
    }, 2000);
};

// Logout handled globally in auth-utils.js

document.addEventListener("DOMContentLoaded", () => {
    updateNotificationCounter();
    loadAgents();
    loadContacts();
});
