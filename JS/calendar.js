// ============================================================
// JS/calendar.js — DB Integration (Removed localStorage)
// ============================================================

const $ = (s) => document.querySelector(s);
const BASE_URL = window.BASE_URL || '';

let currentDate = new Date();
let eventsData = [];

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

// ── 2. DATA LOADING ─────────────────────────────────────────
async function loadEvents() {
    try {
        const response = await fetch(`${BASE_URL}/api/calendar/list.php`);
        const result = await response.json();
        if (result.success && result.data && result.data.events) {
            eventsData = result.data.events;
            renderCalendar();
            renderUpcomingDeals();
        }
    } catch (e) {
        console.error("Error loading events:", e);
    }
}

async function loadUsersForDropdown() {
    try {
        const response = await fetch(`${BASE_URL}/api/users/list.php`, { credentials: "include" });
        const result = await response.json();
        if (result.success && result.data) {
            const select = $("#dealAgent");
            if (!select) return;
            
            // Keep the default option
            select.innerHTML = '<option value="">Myself (Default)</option>';
            
            result.data.forEach(user => {
                // Don't add if it's the current user (handled by default option)
                if (window.__user && parseInt(user.id) === parseInt(window.__user.id)) return;
                
                const option = document.createElement("option");
                option.value = user.id;
                option.textContent = user.name + (user.role ? ` (${user.role})` : '');
                select.appendChild(option);
            });
        }
    } catch (e) {
        console.error("Error loading users:", e);
    }
}

// ── 3. CALENDAR RENDERING ───────────────────────────────────
function renderCalendar() {
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();

    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);

    $("#monthYear").textContent = firstDay.toLocaleString("default", {
        month: "long",
        year: "numeric",
    });

    const grid = $("#calendarGrid");

    grid.innerHTML =
        `<div class="day-header">Sun</div>
         <div class="day-header">Mon</div>
         <div class="day-header">Tue</div>
         <div class="day-header">Wed</div>
         <div class="day-header">Thu</div>
         <div class="day-header">Fri</div>
         <div class="day-header">Sat</div>`;

    // Previous month days
    for (let i = firstDay.getDay() - 1; i >= 0; i--) {
        const day = new Date(year, month, -i);
        grid.innerHTML += `<div class="day-cell other-month"><div class="day-number">${day.getDate()}</div></div>`;
    }

    // Current month days
    for (let day = 1; day <= lastDay.getDate(); day++) {
        const date = new Date(year, month, day);
        const isToday = date.toDateString() === new Date().toDateString();
        // Local offset aware string
        const dateStr = date.toLocaleDateString('en-CA'); // format: YYYY-MM-DD

        const dayEvents = eventsData.filter((e) => e.event_date === dateStr);

        let html = `<div class="day-cell ${isToday ? "today" : ""}">
                        <div class="day-number">${day}</div>`;

        dayEvents.forEach((ev) => {
            html += `<div class="day-event" title="${ev.title}">${ev.title}</div>`;
        });

        html += `</div>`;

        grid.innerHTML += html;
    }

    // Next month days
    for (let day = 1; day < 7 - lastDay.getDay(); day++) {
        grid.innerHTML += `<div class="day-cell other-month"><div class="day-number">${day}</div></div>`;
    }
}

// ── 4. UPCOMING EVENTS ──────────────────────────────────────
function renderUpcomingDeals() {
    const today = new Date().toLocaleDateString('en-CA');

    const upcoming = eventsData
        .filter((e) => e.event_date >= today)
        .sort((a, b) => new Date(a.event_date) - new Date(b.event_date))
        .slice(0, 6);

    const container = $("#upcomingDeals");
    container.innerHTML = "";

    if (upcoming.length === 0) {
        container.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; color: var(--text-secondary);">No upcoming events scheduled</div>`;
        return;
    }

    upcoming.forEach((ev) => {
        const dateObj = new Date(ev.event_date);

        const formattedDate = dateObj.toLocaleDateString("default", {
            weekday: "short",
            month: "short",
            day: "numeric",
        });

        container.innerHTML += `
            <div class="deal-card">
                <div class="deal-date">📅 ${formattedDate} ${ev.event_time || ""}</div>
                <div class="deal-title">${ev.title}</div>
                <div class="deal-desc"><strong>Agent:</strong> ${ev.agent_name || "-"}</div>
                ${
                    ev.description
                        ? `<div class="deal-desc" style="margin-top: 0.5rem;">${ev.description}</div>`
                        : ""
                }
                <div class="deal-actions">
                    <button class="btn-sm-gold" onclick="deleteEvent('${ev.id}')">Delete</button>
                </div>
            </div>
        `;
    });
}

// ── 5. EVENT MANAGEMENT ─────────────────────────────────────
async function scheduleDeal() {
    const title = $("#dealTitle").value.trim();
    const event_date = $("#dealDate").value;
    const event_time = $("#dealTime").value;
    const agent_id = $("#dealAgent").value.trim(); // Might be empty or mapped to current user
    const description = $("#dealDesc").value.trim();

    if (!title || !event_date) {
        alert("Please fill in title and date");
        return;
    }

    try {
        const res = await fetch(`${BASE_URL}/api/calendar/create.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                title,
                event_date,
                event_time,
                agent_id,
                description
            })
        });
        const result = await res.json();
        if (result.success) {
            await loadEvents();
            
            // Clear fields
            $("#dealTitle").value = "";
            $("#dealDate").value = "";
            $("#dealTime").value = "";
            $("#dealAgent").value = "";
            $("#dealDesc").value = "";
            alert("Event scheduled successfully!");
        } else {
            alert(result.message || "Failed to schedule event");
        }
    } catch (err) {
        alert("Server error scheduling event");
    }
}

async function deleteEvent(id) {
    if (!confirm("Delete this event?")) return;

    try {
        const res = await fetch(`${BASE_URL}/api/calendar/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        if (result.success) {
            await loadEvents();
        } else {
            alert(result.message || "Failed to delete event");
        }
    } catch (err) {
        alert("Server error deleting event");
    }
}

function previousMonth() {
    currentDate.setMonth(currentDate.getMonth() - 1);
    renderCalendar();
}

function nextMonth() {
    currentDate.setMonth(currentDate.getMonth() + 1);
    renderCalendar();
}

function todayMonth() {
    currentDate = new Date();
    renderCalendar();
}

// ── 6. INITIALIZE ───────────────────────────────────────────
document.addEventListener("DOMContentLoaded", async () => {
    updateNotificationCounter();
    await loadUsersForDropdown();
    loadEvents();
});
