# 🚀 Technical Integration Guide: Endpoints, Database & Frontend

This guide is designed for the team to study the "Inner Workings" of the Findoraa CRM. It explains how each module connects the **User Interface (Frontend)** to the **Server Logic (Backend)** and the **Database**.

---

## 🔐 1. Authentication & Session Flow

### Endpoint: `POST /api/auth/login.php`
- **Database Integration**:
    - **Logic**: Queries the `users` table to find the record matching the provided `email`.
    - **SQL**: `SELECT * FROM users WHERE email = ? AND is_active = 1`
    - **Verification**: Uses `password_verify($password, $user['password_hash'])`.
- **Frontend Integration**:
    - **Script**: `JS/login.js`
    - **Logic**: Captures form data, sends a `POST` request via `fetch()`. On success, it redirects the user to `index.html`.
    - **Remember Me**: If the checkbox is checked, it sends `remember_me: true`, triggering the backend to set a persistent cookie.

---

## 📊 2. Dashboard KPI Aggregation

### Endpoint: `GET /api/dashboard/stats.php`
- **Database Integration**:
    - **Logic**: Performs high-performance aggregations to avoid N+1 query problems.
    - **SQL Example**: 
      ```sql
      SELECT p.id, p.name, 
             COUNT(u.id) as total_units,
             SUM(CASE WHEN u.status = 'sold' THEN 1 ELSE 0 END) as sold_units
      FROM projects p 
      LEFT JOIN units u ON p.id = u.project_id 
      WHERE p.company_id = ? 
      GROUP BY p.id
      ```
- **Frontend Integration**:
    - **Script**: `JS/Dashboard.js`
    - **Logic**: Calls the endpoint on page load. It maps the returned JSON data to the KPI cards (Total Projects, Total Units, etc.) and populates the charts/tables.

---

## 🏗️ 3. Project Management (CRUD)

### Endpoints: `/api/projects/index.php`, `create.php`, `update.php`
- **Database Integration**:
    - **List**: `SELECT * FROM projects WHERE company_id = ? AND deleted_at IS NULL`
    - **Create**: `INSERT INTO projects (name, location, company_id) VALUES (?, ?, ?)`
    - **Update**: `UPDATE projects SET name = ?, location = ? WHERE id = ? AND company_id = ?`
- **Frontend Integration**:
    - **Script**: `JS/properities.js`
    - **Logic**: 
        - Uses a `loadProjects()` function to fetch and display projects in a grid.
        - Uses Modals to capture input for "New Project" and "Edit Project".
        - Calls the `delete` endpoint which triggers a **Soft Delete** in the DB.

---

## 🏠 4. Unit Inventory (Project Scoped)

### Endpoints: `/api/units/index.php`, `create.php`
- **Database Integration**:
    - **Logic**: Every unit is strictly linked to a `project_id`.
    - **SQL**: `SELECT * FROM units WHERE project_id = ? AND company_id = ?`
- **Frontend Integration**:
    - **Script**: `JS/project-units.js`
    - **Logic**: 
        - Reads the `projectId` from the URL parameters (`?id=X`).
        - Fetches units belonging to that specific ID.
        - Handles real-time status updates (e.g., changing a unit from "Available" to "Sold").

---

## 🖼️ 5. Image & Media System

### Endpoint: `POST /api/projects/upload-cover.php`
- **Logic**:
    1. **Validation**: Checks if the file is an image and under 10MB.
    2. **Processing**: Generates a unique filename (`uniqid()`) to prevent name collisions.
    3. **Storage**: Moves the file to `uploads/projects/`.
    4. **DB Update**: Updates the `cover_image_path` for that specific project ID.
- **Frontend Integration**:
    - **Logic**: When a project card is rendered, the `src` attribute of the `<img>` tag is set to the path returned by the API. If no path exists, it falls back to `placeholder.svg`.

---

## 🗺️ 6. Page-by-Page Endpoint Reference

Use this list to know exactly which APIs are called by each page in the application.

### 1. Login Page (`login.html`)
- `POST /api/auth/login.php`: Authenticates the user and sets sessions/cookies.
- `GET /api/auth/me.php`: (Used on redirect) to verify session health.

### 2. Registration Page (`company-signup.html`)
- `POST /api/company/register.php`: Provisions a new Company, Admin, and Subscription.

### 3. Dashboard Page (`dashbord.html`)
- `GET /api/dashboard/stats.php`: Fetches KPI numbers, project summaries, and chart data.
- `GET /api/auth/me.php`: Displays user name and role in the header.

### 4. Properties Page (`properities.html`)
- `GET /api/projects/index.php`: Lists all projects for the company (with pagination).
- `POST /api/projects/create.php`: Adds a new project.
- `PUT /api/projects/update.php`: Edits existing project details.
- `DELETE /api/projects/delete.php`: Soft-deletes a project.
- `POST /api/projects/upload-cover.php`: Uploads a cover image for a project.

### 5. Project Units Page (`project-units.html`)
- `GET /api/units/index.php?project_id=X`: Lists units belonging to a specific project.
- `POST /api/units/create.php`: Adds a new unit to the project.
- `PUT /api/units/update.php`: Edits unit details (price, rooms, etc.).
- `DELETE /api/units/delete.php`: Soft-deletes a unit.
- `PATCH /api/units/status.php`: Quick-update for unit status (Available -> Sold).

### 6. Clients/Customers Page (`clients.html`)
- `GET /api/clients/list.php`: Lists all leads/clients for the company.
- `POST /api/clients/create.php`: Adds a new client.
- `PUT /api/clients/update.php`: Updates client contact info or status.

### 7. Profile Page (`profile.html`)
- `GET /api/auth/me.php`: Fetches current user's profile data.
- `POST /api/profile/update.php`: Updates user name, email, or password.
- `POST /api/profile/upload-avatar.php`: Uploads a profile picture.

### 8. Notifications & Calendar
- `GET /api/notifications/list.php`: Fetches unread alerts for the user.
- `GET /api/calendar/events.php`: Fetches task and event dates for the calendar UI.

---

## 🛡️ 7. The "Middleware" (Auth-Check)

### File: `api/_core/auth-check.php`
- **How it works**:
    - This file is **REQUIRED** at the top of every sensitive endpoint.
    - It verifies `$_SESSION['user_id']`.
    - If the session is missing, it attempts to restore it using the **Remember Me** cookie.
    - It ensures that the rest of the script has access to `$currentUser['company_id']` for data isolation.

---

---

## 🛠️ 8. Error Handling & Response Structure

A critical part of any enterprise app is how it handles failures.
- **Backend Consistency**: All API responses follow a unified JSON structure:
  ```json
  {
    "success": false,
    "message": "Error description here",
    "data": null
  }
  ```
- **Frontend Resilience**:
  - We use **Try/Catch blocks** around every `fetch()` call.
  - If a network error occurs or the backend returns `success: false`, the frontend displays a user-friendly alert or Toast notification instead of crashing.
  - **Auto-Redirect**: If the backend returns a `401 Unauthorized` status (session expired), the `api-client.js` automatically redirects the user to the login page.

---

## 🗄️ 9. Database Schema & Relationships

Be ready to explain how the data is logically organized.
- **Foreign Keys**: We use Foreign Keys to maintain **Referential Integrity**.
  - `units.project_id` links a unit to its parent project.
  - `projects.company_id` links a project to its parent company.
- **Indexes**: We have indexed the `company_id` columns across all tables. This ensures that even as the database grows to thousands of records, searching for a specific company's data remains lightning-fast.
- **Normalization**: The database is normalized to the **3rd Normal Form (3NF)** to reduce data redundancy and ensure that each piece of data is stored in only one place.

---

## ⚡ 10. Modern JavaScript Practices

We moved away from legacy techniques (like jQuery) to use modern ES6+ features:
- **Async/Await**: Used instead of "Callback Hell" or `.then()` chains. It makes asynchronous code look and behave like synchronous code, improving readability.
- **Fetch API**: A native browser API for making network requests. It's more lightweight and powerful than the old `XMLHttpRequest`.
- **Template Literals**: Used to dynamically build HTML strings for the UI (e.g., `` `<div>${project.name}</div>` ``).
- **Modules**: The code is organized into scripts (like `api-client.js`, `auth-utils.js`) to keep the global namespace clean and make the code reusable.

---

## 💡 Study Tips for the Team:
1. **Understand Tenant Isolation**: Be ready to explain that no user can see another company's data because of the mandatory `company_id` check in every SQL query.
2. **Prepared Statements**: Always mention that we use `prepare()` and `execute()` for security.
3. **Fetch API**: Be able to explain how `async/await` in JavaScript makes the app feel smooth while talking to the PHP backend.
4. **Soft Deletes**: Explain that we don't use `DELETE FROM` but rather `UPDATE ... SET deleted_at = NOW()` to keep data for auditing.
