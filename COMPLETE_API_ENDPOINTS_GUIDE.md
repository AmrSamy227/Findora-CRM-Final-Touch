# 🚀 Complete API Endpoints Study Guide
## Findoraa CRM - Full System Documentation

This document lists **every** functional API endpoint in the `api/` folder, organized by module. Use this to understand the entire backend surface.

---

## 🔐 1. Authentication (`api/auth/`)
*   **`login.php` (POST)**: Validates credentials, regenerates session, and stores user context.
*   **`logout.php` (POST)**: Destroys the session and clears cookies.
*   **`me.php` (GET)**: Returns the currently logged-in user's profile and company info.
*   **`reset-password.php` (POST)**: Initiates a password reset flow.
*   **`set-new-password.php` (POST)**: Updates the password via a secure token.

---

## 🏢 2. Company & Subscription (`api/company/`, `api/subscriptions/`, `api/payments/`)
*   **`company/register.php` (POST)**: Atomic transaction to create Company + Admin + Subscription.
*   **`company/profile.php` (GET)**: Fetches branding and company details.
*   **`company/update.php` (POST)**: Updates company metadata.
*   **`company/upload-logo.php` (POST)**: Processes and stores the company logo.
*   **`company/stats.php` (GET)**: Basic statistics specific to the company.
*   **`subscriptions/list.php` (GET)**: Shows history of plans.
*   **`payments/history.php` (GET)**: List of all financial transactions.

---

## 🏗️ 3. Projects Management (`api/projects/`)
*   **`list.php` (GET)**: Returns all active projects for the tenant.
*   **`get.php` (GET)**: Returns a single project's details.
*   **`create.php` (POST)**: Creates a new project record.
*   **`update.php` (PUT/POST)**: Updates an existing project.
*   **`delete.php` (DELETE/POST)**: Performs a soft-delete on a project.

---

## 🏠 4. Units & Inventory (`api/units/`, `api/units/images/`)
*   **`units/list.php` (GET)**: List units (filter by `project_id`).
*   **`units/get.php` (GET)**: Fetch single unit details.
*   **`units/create.php` (POST)**: Add a unit to a project.
*   **`units/update.php` (PUT/POST)**: Update unit price, status, or details.
*   **`units/delete.php` (DELETE/POST)**: Soft-delete a unit.
*   **`units/assign_agent.php` (POST)**: Links an Agent to a specific unit.
*   **`units/images/list.php` (GET)**: Gallery for a specific unit.
*   **`units/images/upload.php` (POST)**: Uploads one or more images.
*   **`units/images/delete.php` (POST)**: Deletes a unit image from DB and disk.
*   **`units/images/set-main.php` (POST)**: Marks one image as the primary thumbnail.

---

## 📊 5. Dashboards (`api/dashboard/`, `api/hr/`)
*   **`dashboard/admin_stats.php` (GET)**: Aggregated KPIs for the Admin.
*   **`dashboard/agent_stats.php` (GET)**: Personal KPIs for the Agent (their sales/clients).
*   **`hr/dashboard_stats.php` (GET)**: Workforce and employee performance metrics.

---

## 👥 6. Clients & CRM (`api/clients/`, `api/customers/`, `api/deals/`)
*   **`clients/list.php` (GET)**: All registered clients.
*   **`clients/create.php` (POST)**: Add a new client.
*   **`clients/delete.php` (POST)**: Soft-delete a client.
*   **`customers/list.php` (GET)**: Potential leads management.
*   **`deals/create.php` (POST)**: Initiates a sale transaction.
*   **`deals/close.php` (POST)**: Marks a deal as 'Closed/Won'.
*   **`deals/mark-lost.php` (POST)**: Marks a deal as 'Lost'.

---

## 🔔 7. Utilities (`api/notifications/`, `api/calendar/`)
*   **`notifications/list.php` (GET)**: Recent alerts for the user.
*   **`notifications/mark_read.php` (POST)**: Updates unread status.
*   **`notifications/delete.php` (POST)**: Removes a notification.
*   **`calendar/list.php` (GET)**: Fetches events and tasks.
*   **`calendar/create.php` (POST)**: Adds a new schedule item.

---

## 👤 8. User Management (`api/users/`)
*   **`users/list.php` (GET)**: List of all company employees.
*   **`users/create.php` (POST)**: Add a new employee.
*   **`users/update.php` (PUT/POST)**: Modify profile or role.
*   **`users/delete.php` (DELETE/POST)**: Remove account.
*   **`users/toggle-status.php` (POST)**: Deactivate or activate an account.

---

## 🧠 Logical Principles for the Practical Exam
1.  **Consistency**: Every endpoint starts with `auth-check.php` (except login/register).
2.  **Safety**: All use `tenant.php` to ensure the `company_id` matches the user's session.
3.  **Response Format**: All return JSON using a centralized `ok()` or `fail()` function from `_core/response.php`.
4.  **Security**: Mutating endpoints (POST/PUT/DELETE) check for a valid `X-CSRF-TOKEN`.

---
*End of Complete API Guide.*
