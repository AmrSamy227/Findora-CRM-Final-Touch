# Findoraa CRM - Enterprise Multi-Tenant Real Estate Platform

Findoraa CRM is a professional, full-stack CRM and management dashboard designed specifically for real-estate agencies. It provides a centralized platform to manage projects, units, clients, agent performance, notifications, and financial reports within a secure, multi-tenant environment.

## 🌟 Description / Overview
Findoraa CRM transforms real estate operations from fragmented local storage into a robust, database-driven enterprise solution. It is built for agencies that require strict data isolation between teams (Multi-Tenancy) and a premium, responsive user experience.

## 🚀 Features

### Dashboard
- High-level KPIs (Total Projects, Units, Revenue) with real-time data aggregation.
- Quick navigation and system-wide search.

### Project & Unit Management
- **Projects**: Create and manage large-scale developments.
- **Units**: Granular inventory control (Apartments, Villas, Shops).
- **Status Tracking**: Real-time updates (Available / Pending / Sold).
- **Agent Assignment**: Link agents to specific units and track performance.

### Premium Property Views
- Detailed unit details with dynamic image galleries.
- Integrated Google Maps for location previews.
- Status and assignment controls.

### Enterprise Search & Filters
- Advanced filtering for units by price, area, rooms, and type.
- Global search for projects and individual units.

### Clients & Lead Management
- Store and manage comprehensive client records.
- Track client-specific activity, deals, and communication history.

### HR & Performance Dashboard
- **Agent Metrics**: Real-time tracking of deals, revenue, and commissions.
- **Employee Management**: Status tracking and role assignment for agency staff.

### Automated Reporting
- Financial overviews including project summaries and unit breakdowns.
- Professional, print-ready layouts for business presentations.

### Security & Authentication
- **Multi-Tenant Auth**: Strict isolation using `company_id`.
- **Persistent Session**: Secure "Remember Me" feature using token hashing.
- **Role-Based Access (RBAC)**: Different interfaces for Admin, Agent, and HR roles.
- **CSRF Protection**: Guarding all state-changing API operations.

---

## 🛠️ Tech Stack
- **Backend**: PHP 8.x (PDO), MySQL 8.x
- **Frontend**: Vanilla JavaScript (ES6+), Bootstrap 5, CSS3 (Modern Variables)
- **Security**: SHA-256 Hashing, Bcrypt, CSRF-Tokens
- **Icons/UI**: Font Awesome, Bootstrap Icons
- **Maps**: Google Maps Embed API
- **Tools**: Composer, Fetch API (Async/Await)

---

## 📂 Project Structure
```text
Findoraa-crm/
├─ api/                              # Backend PHP logic (Modules: auth, projects, units, etc.)
│  ├─ _core/                         # Security, DB connection, & Auth-Check middleware
├─ CSS/                              # Stylesheets per module + global theme
│  ├─ styles.css                     # Global Gold Branding & UI components
├─ JS/                               # Frontend scripts & API integration
│  ├─ api-client.js                  # Centralized Fetch utility for backend communication
│  ├─ auth-utils.js                  # Auth helpers & session guards
├─ db/                               # SQL schema and migration scripts
├─ docs/                             # Comprehensive technical documentation
├─ img/                              # Static assets, logos, and icons
├─ uploads/                          # Secure server-side storage for user media
├─ About.html                        # About page
├─ dashbord.html                     # Main Dashboard
├─ properities.html                  # Projects list
├─ project-units.html                # Units management
├─ signup.html                       # Company/Tenant registration
└─ README.md                         # Main documentation
```

---

## 🗄️ Database Data Model (Multi-Tenant)
Unlike legacy solutions, data is stored in a relational MySQL database with strict company-level isolation.

### Example: Project Entity
```json
{
  "id": 1001,
  "company_id": 5,
  "name": "Creek Town",
  "location": "New Cairo",
  "cover_image_path": "uploads/projects/creek.jpg",
  "units_count": 12,
  "available_count": 8
}
```

### Example: Notification Entity
```json
{
  "id": "uuid",
  "company_id": 5,
  "type": "deal",
  "title": "Deal Closed: Creek Apt 101",
  "text": "Unit sold by Ahmed Hassan.",
  "read": false,
  "timestamp": "2026-05-04T12:00:00.000Z"
}
```

---

## ⚙️ Installation
1. Clone the repository.
2. Import `db/schema.sql` into your MySQL server.
3. Configure `.env` with your database credentials.
4. Ensure the `uploads/` directory is writable by the server.

## 📄 License
Distributed under the **Enterprise Commercial License**.

## 🤝 Credits
- **University Team**: Final Project implementation.
- **Antigravity AI**: Full-stack architecture & security guidance.
"# Findora-CRM-Final-Touch" 
