# 🏗️ Exam Study Guide: Projects Management
## Findoraa CRM - Practical Exam Prep

This guide covers the logic for managing real estate projects (Properties).

---

## 1. Project CRUD Logic

### A. Frontend Flow (`properities.js`)
*   **Listing**: Calls `GET /api/projects/list.php`. It receives an array of project objects and renders them as cards.
*   **Creation**: Opens a modal, collects data, and sends a `POST` request to `create.php`.
*   **Update**: Sends a `PUT` request with the project `id`.
*   **Delete**: Sends a `DELETE` request (which triggers a soft-delete).

### B. Backend Flow (`api/projects/create.php`)
1.  **Auth & Role Check**: Calls `requireRole(['admin'])`. Only admins can create projects.
2.  **Tenant Context**: Retrieves `company_id` from the session. This is **CRITICAL** for isolation.
3.  **Validation**: Ensures name and location are provided.
4.  **Insert**: Executes a prepared statement including `company_id`.
5.  **Notifications**: Calls `createNotification()` to alert other staff about the new project.

### C. Backend Flow (`api/projects/list.php`)
1.  **Isolation**: The SQL query **MUST** include `WHERE company_id = ? AND deleted_at IS NULL`.
2.  **JOINs**: Usually joins with `users` to show who created the project.

---

## 2. Key Technical Points

### 🛡️ Multi-Tenancy (Data Isolation)
*   **The Problem**: If you only use `WHERE id = ?`, an attacker can change the ID in the URL to see another company's project.
*   **The Solution**: Always use `WHERE id = ? AND company_id = ?`. The `company_id` comes from the **Session**, which the user cannot change.

### 🗑️ Soft Delete Logic
*   **Why?**: We don't want to lose history or break links to units/deals.
*   **How?**: The SQL is `UPDATE projects SET deleted_at = NOW() WHERE id = ?`.
*   **Reading**: When selecting projects, we add `AND deleted_at IS NULL`.

---

## ❓ Probable Exam Questions
1.  **Q: How do you ensure a user from Company A cannot delete a project from Company B?**
    *   **A**: By including `AND company_id = ?` in the `DELETE/UPDATE` SQL query, where the ID comes from the authenticated session.
2.  **Q: What is the benefit of using `lastInsertId()`?**
---
## 3. Complete List of Project Endpoints (`api/projects/`)
*   **`list.php` (GET)**: Fetches all active projects for the company.
*   **`get.php` (GET)**: Retrieves full details of a single project by ID.
*   **`create.php` (POST)**: Creates a new project (Admin only).
*   **`update.php` (PUT/POST)**: Modifies an existing project's data.
*   **`delete.php` (DELETE/POST)**: Soft-deletes a project (sets `deleted_at`).

---
*End of Projects Study Guide.*
