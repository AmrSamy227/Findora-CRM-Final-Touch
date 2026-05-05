# 🎓 Exam Study Guide: Login & Registration Logic
## Findoraa CRM - Practical Exam Prep

This guide explains the core logic of the authentication and company registration modules, focusing on the integration between Frontend (JS), Backend (PHP), and Database (MySQL).

---

## 1. Authentication (Login) Logic

### A. Frontend Flow (`login.js`)
1.  **Gather Data**: JavaScript collects `email` and `password` from the form.
2.  **Dispatch Request**: Uses `fetch()` to send a `POST` request to `/api/auth/login.php`.
3.  **Security Header**: Includes `credentials: 'include'` to allow the browser to store the session cookie.
4.  **Handling Response**:
    *   If successful, it receives a `csrf_token` and user data.
    *   Saves the token to `window.__csrfToken`.
    *   Redirects to `dashbord.html` (or `company-dashboard.html`).

### B. Backend Flow (`api/auth/login.php`)
1.  **Input Parsing**: Reads the JSON body using `file_get_contents('php://input')`.
2.  **DB Lookup**: Executes a SQL `SELECT` with an `INNER JOIN` on `companies` to verify if both the user and the company are active.
3.  **Password Verification**: Uses `password_verify($password, $user['password_hash'])` to compare the plain text input with the Bcrypt hash.
4.  **Session Management**:
    *   Calls `session_regenerate_id(true)` to prevent **Session Fixation** attacks.
    *   Stores `user_id`, `company_id`, and `role` in the `$_SESSION` superglobal.
5.  **Logging**: Records the attempt in the `login_attempts` table (security audit).

### C. Database Role
*   **Table**: `users` (stores `password_hash`).
*   **Table**: `login_attempts` (stores IP, time, and status).

---

## 2. Company Registration (Onboarding) Logic

### A. Frontend Flow (`subscription-signup.js`)
1.  **Multi-Step Data**: Collects Company Info, Plan selection, and Billing details.
2.  **Request**: Sends a single large JSON object to `/api/company/register.php`.
3.  **Wait for Response**: Registration takes longer because it performs multiple DB operations and sends an email.

### B. Backend Flow (`api/company/register.php`)
This is the most critical part of the app because it uses an **Atomic Transaction**.

1.  **Start Transaction**: `$db->beginTransaction()`. If any step fails, everything is rolled back (no partial data).
2.  **Step 1 (Create Company)**: Inserts a new row into the `companies` table. Gets `$company_id` using `$db->lastInsertId()`.
3.  **Step 2 (Create Subscription)**: Links the company to a plan in the `subscriptions` table.
4.  **Step 3 (Create Payment)**: Records the initial payment transaction.
5.  **Step 4 (Create Admin User)**:
    *   Generates a random secure password.
    *   Hashes it using `password_hash()`.
    *   Creates a user with the role `'admin'` linked to the new `$company_id`.
6.  **Commit**: `$db->commit()`. All data is saved permanently.
7.  **Email Notification**: Sends the generated credentials to the user via **PHPMailer**.

### C. Database Role
*   **Tables Involved**: `companies`, `subscriptions`, `payments`, `users`.
*   **Key Concept**: **Referential Integrity**. The `users.company_id` MUST match a valid `companies.id`.

---

## 3. Key Technical Concepts for the Exam

### 🛡️ Security Measures
*   **SQL Injection**: Prevented by using **PDO Prepared Statements** (`$stmt->prepare()`).
*   **CSRF**: Prevented by checking a unique token in the `X-CSRF-TOKEN` header for all state-changing requests.
*   **Password Hashing**: NEVER store plain text. Use `password_hash()` with **BCRYPT**.
*   **Multi-Tenancy**: Every SQL query MUST include `WHERE company_id = ?` to prevent one company from seeing another company's data.

### 🍪 Authentication & Cookies ("Remember Me" Logic)
*   **Persistent Login**: Implemented a "Remember Me" feature so users stay logged in after closing the browser.
*   **Token Generation**: We generate a secure 32-byte random token using `random_bytes()`.
*   **Database Storage (`remember_tokens` table)**: We never store the plain token in the DB. We store a **SHA-256 Hash** (`hash('sha256', $token)`) linked to the `user_id`. This protects the system if the database is ever compromised.
*   **Secure Cookies**: The raw token is stored in the user's browser using a cookie with strict security flags:
    *   `HttpOnly = true`: Prevents JavaScript from reading the cookie (protects against XSS attacks).
    *   `Secure = true`: Ensures the cookie is only sent over HTTPS.
    *   `SameSite = Strict`: Prevents the browser from sending the cookie with cross-site requests (protects against CSRF).
*   **Auto-Login Flow**: When `api/auth/me.php` is called, if the PHP Session is empty, it checks for the `remember_token` cookie. If it exists, it hashes the cookie, finds the user in the database, and automatically reconstructs the PHP Session, keeping the user logged in.
*   **Secure Logout**: When logging out, we actively `DELETE` the token from the database, ensuring that even if the cookie is stolen later, it cannot be used.

### 🌐 Frontend Integration (`api-client.js`)
*   **The Wrapper**: We don't use raw `fetch()` everywhere. We use `fetchAPI()` which:
    1.  Adds the Base URL.
    2.  Sets headers (`Content-Type: application/json`).
    3.  Handles 401 (Unauthorized) errors by redirecting to login.

### 📊 Database Design Patterns
*   **One-to-Many**: One Company has Many Users. One Project has Many Units.
*   **Soft Delete**: Instead of `DELETE FROM`, we use `UPDATE ... SET deleted_at = NOW()`. This preserves history.

---

## ❓ Probable Exam Questions
1.  **Q: How do you handle a scenario where the database fails halfway through registration?**
    *   **A**: We use **PDO Transactions**. By calling `beginTransaction()` and `rollBack()` in the `catch` block, we ensure the database returns to its original state.
2.  **Q: Why use `session_regenerate_id()` during login?**
    *   **A**: To prevent Session Fixation, where an attacker might know the session ID before the user logs in.
3.  **Q: How is data isolated between companies?**
    *   **A**: Through the `company_id` column. Every query is scoped to the `company_id` stored in the user's session.

---

## 4. Complete List of Authentication Endpoints (`api/auth/`)
*   **`login.php` (POST)**: Validates credentials and starts a multi-tenant session.
*   **`logout.php` (POST)**: Ends the session and clears authentication cookies.
*   **`me.php` (GET)**: Returns the currently authenticated user's details.
*   **`reset-password.php` (POST)**: Sends a password reset link to the user's email.
*   **`set-new-password.php` (POST)**: Updates the password in the database via a token.

---
*Good luck with your exam! Study the logic of the Atomic Transaction carefully.*
