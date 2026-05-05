# 🔗 JavaScript to API Endpoints Mapping

This document outlines the relationship between the frontend JavaScript files and the backend PHP API endpoints, explaining how data is exchanged between them.

---

## 🛠️ Centralized API Client (api-client.js)
Almost all page-specific JS files use a unified helper function called `fetchAPI` (or `uploadFile` for media) defined in `JS/api-client.js`.
*   **Purpose:** Automatically prepends the `BASE_URL`, attaches the `CSRF Token` for security, handles JSON parsing, and manages session expiration (401 redirects).

---

## 📄 1. login.js
Handles user authentication.
*   **Endpoint:** `/api/auth/login.php`
*   **Method:** `POST`
*   **Payload:** Email, Password, and "Remember Me" flag.
*   **Logic:** Uses standard `fetch()` with `credentials: 'include'` to ensure the session cookie is stored in the browser.

---

## 📄 2. Dashboard.js
Displays administrative KPIs and manages high-level project data.
*   **Endpoints:**
    *   `/api/dashboard/admin_stats.php` (GET) - Fetches global summary statistics.
    *   `/api/projects/list.php` (GET) - Retrieves the list of projects for the current tenant.
    *   `/api/projects/create.php` (POST) - Adds a new project.
    *   `/api/projects/update.php` (PUT) - Updates project details.
    *   `/api/projects/delete.php` (DELETE) - Soft-deletes a project.

---

## 📄 3. Profile.js
Manages company profile settings and team member accounts.
*   **Endpoints:**
    *   `/api/company/profile.php` (GET) - Fetches company branding and address.
    *   `/api/company/update.php` (POST) - Updates company info.
    *   `/api/company/upload-logo.php` (POST) - Handles company logo uploads via `uploadFile`.
    *   `/api/users/list.php` (GET) - Retrieves all employees for the company.
    *   `/api/users/create.php` (POST) - Creates a new user (Admin, HR, or Agent).
    *   `/api/users/update.php` (PUT) - Modifies user details or password.
    *   `/api/users/delete.php` (DELETE) - Removes a user account.

---

## 📄 4. hr-dashboard.js
Dedicated dashboard for HR personnel to manage agents and performance.
*   **Endpoints:**
    *   `/api/hr/dashboard_stats.php` (GET) - Performance and attendance stats.
    *   `/api/users/list.php?role=agent` (GET) - Filtered list for Agent management.
    *   Common user CRUD endpoints: `/api/users/create.php` & `/api/users/update.php`.

---

## 📄 5. properities.js & project-units.js
Handles real estate unit inventory and gallery management.
*   **Endpoints:**
    *   `/api/units/list.php` (GET) - Fetches units for a specific project.
    *   `/api/units/create.php` (POST) & `/api/units/update.php` (PUT) - Unit data management.
    *   `/api/units/images/list.php` (GET) - Fetches image gallery for a unit.
    *   `/api/units/images/upload.php` (POST) - Uploads new gallery images.
    *   `/api/units/images/delete.php` (POST/DELETE) - Removes unit images.

---

## 📄 6. clients.js & customers.js
Manages the CRM lead pipeline and client database.
*   **Endpoints:**
    *   `/api/clients/list.php` (GET) - Fetches the client database.
    *   `/api/clients/create.php` (POST) - Registers a new client.
    *   `/api/clients/update.php` (PUT) - Updates client contact info or notes.

---

## 📄 7. notifications.js
Real-time notification system.
*   **Endpoints:**
    *   `/api/notifications/list.php` (GET) - Fetches unread notifications.
    *   `/api/notifications/mark_read.php` (POST) - Updates status to 'read'.
    *   `/api/notifications/delete.php` (POST) - Dismisses notifications.

---

## 📄 8. subscription-signup.js
Handles the complex multi-step company registration process.
*   **Main Endpoint:** `/api/company/register.php` (POST)
*   **Logic:** Sends a unified JSON object containing Company, Admin, and Subscription data to be processed in a single **Atomic Transaction**.

---

## 💡 Technical Summary: How it Connects
1.  **Request Initiation:** JavaScript gathers data from UI forms and wraps it into a JSON object using `JSON.stringify()`.
2.  **Dispatch:** The `fetchAPI()` utility sends the request with the appropriate HTTP Verb (GET/POST/PUT/DELETE) and includes the session credentials.
3.  **Server Processing:** PHP receives the request, validates the session/tenant (company_id), performs the DB operation, and returns a JSON envelope:
    *   `success`: (Boolean)
    *   `data`: (Requested data payload)
    *   `message`: (Status description)
4.  **UI Update:** JavaScript parses the response and updates the DOM dynamically using `async/await` patterns without refreshing the page.
