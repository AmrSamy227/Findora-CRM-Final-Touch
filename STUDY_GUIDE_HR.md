# 👥 Exam Study Guide: HR Dashboard & User Management
## Findoraa CRM - Practical Exam Prep

This guide covers HR-specific functions and managing employee accounts.

---

## 1. HR Logic

### A. Frontend Flow (`hr-dashboard.js`)
*   **Stats**: Fetches employee distribution (Active vs. Inactive).
*   **User Management**: Provides an interface to create, edit, or disable accounts for Agents.

### B. Backend Flow (`api/hr/dashboard_stats.php`)
1.  **Scope**: Only counts users belonging to the logged-in user's `company_id`.
2.  **Roles**: Often filters out the 'admin' to show only 'agents' and 'hr' staff in the stats.

---

## 2. User Management Logic (CRUD)

### A. Creating a User (`api/users/create.php`)
1.  **Duplicate Check**: Before `INSERT`, the code checks if the `email` already exists in the `users` table.
2.  **Default Role**: HR can create 'agents'.
3.  **Security**: The initial password is hashed using `password_hash()`.

### B. Updating Status
*   Instead of deleting an employee (which would break history of their sales), we change their `status` to `'inactive'`. This is a type of **Logical Restriction**.

---

## 3. Key Technical Points

### 🔒 Role-Based Access Control (RBAC)
*   **Admin**: Can manage everyone and company settings.
*   **HR**: Can manage Agents and view employee-related stats.
*   **Agent**: Can only manage their own clients and units.
*   **Implementation**: Checked via `$_SESSION['role']` at the start of each API request.

### 📧 Email Uniqueness
*   The `email` column in the `users` table should have a `UNIQUE` constraint in the database to prevent duplicate accounts.

---

## ❓ Probable Exam Questions
1.  **Q: Why shouldn't we delete a user who has made sales (deals)?**
    *   **A**: Because of **Foreign Key Constraints**. If we delete the user, the `deals.agent_id` would point to a non-existent record. We should use a `status` column or `deleted_at` instead.
---
## 4. Complete List of Related Endpoints
### HR Operations (`api/hr/`)
*   **`dashboard_stats.php` (GET)**: Aggregated workforce metrics (active/inactive counts).

### User Management (`api/users/`)
*   **`list.php` (GET)**: Returns all employees (can be filtered by `role`).
*   **`create.php` (POST)**: Adds a new user account with hashed password.
*   **`update.php` (PUT/POST)**: Updates user info or password.
*   **`delete.php` (DELETE/POST)**: Removes a user record.
*   **`toggle-status.php` (POST)**: Switches user between 'active' and 'inactive'.

---
*End of HR Study Guide.*
