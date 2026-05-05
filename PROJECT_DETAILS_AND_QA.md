# 📄 Project Implementation Details & Technical Q&A

This document provides a detailed breakdown of how each project requirement was implemented across the application and includes an extensive Q&A section for project defense/viva.

---

## 🏗️ 1. Page-by-Page Feature Mapping

### A. Authentication & Onboarding (Login / Signup)
- **Endpoints**: `/api/auth/login.php`, `/api/company/register.php`
- **Implemented Requirements**:
    - **Registration**: Creates a Company, Admin User, and Subscription in one transaction.
    - **Authentication**: Verifies credentials using `password_verify()`.
    - **Sessions**: Stores `user_id`, `role`, and `company_id` in `$_SESSION`.
    - **Cookies (Remember Me)**: Generates a secure random token, stores its SHA-256 hash in the DB, and sets a 30-day persistent cookie.

### B. Dashboard (KPI Hub)
- **Endpoints**: `/api/dashboard/stats.php`
- **Implemented Requirements**:
    - **Authorization**: Restricts data view based on user role (Admin vs. Agent).
    - **Database Integration**: Uses complex SQL `JOIN` and `GROUP BY` to aggregate project and unit stats.
    - **Data Isolation**: Filters all statistics by `company_id`.

### C. Properties Management (Projects)
- **Endpoints**: `/api/projects/index.php`, `create.php`, `update.php`, `delete.php`
- **Implemented Requirements**:
    - **CRUD**: Full implementation (Create, Read, Update, Soft-Delete).
    - **Image Handling**: `upload-cover.php` handles project thumbnails with MIME-type and size validation.
    - **File Storage**: Stores relative paths in the database and physical files in `/uploads/projects/`.

### D. Inventory Management (Units)
- **Endpoints**: `/api/units/index.php`, `create.php`, `update.php`, `delete.php`
- **Implemented Requirements**:
    - **Relationship**: Implements a One-to-Many relationship (One Project has Many Units).
    - **Authorization**: Agents can only view/edit units assigned to them.
    - **CRUD**: Real-time management of unit price, status (Available/Sold), and specifications.

---

## 🛠️ 2. Technical Implementation Details

### CRUD Operations
We use **PHP PDO (PHP Data Objects)** for all database interactions.
- **Create**: `INSERT INTO` with prepared parameters.
- **Read**: `SELECT` with `WHERE company_id = ?` to ensure tenant isolation.
- **Update**: `UPDATE` with specific field validation.
- **Delete**: **Soft Delete** mechanism (`deleted_at` timestamp) instead of hard deletion to preserve data integrity.

### Security
- **Passwords**: Hashed using `password_hash()` with the `BCRYPT` algorithm.
- **SQL Injection**: Prevented 100% via **Prepared Statements**.
- **CSRF Protection**: State-changing requests require a custom `X-CSRF-TOKEN` header validated against the session.
- **Input Validation**: All user inputs are sanitized and validated server-side.

### File & Image Handling
- **Validation**: Checks `$_FILES['error']`, `mime_content_type()`, and file size.
- **Sanitization**: Filenames are hashed using `uniqid()` to prevent overwriting and directory traversal attacks.

---

## 👥 3. Team Roles & Responsibilities

### 🖥️ Backend Team: System & Data Architecture
The Backend team focused on building a secure, scalable, and multi-tenant server-side infrastructure.
- **API Development**: Created a structured RESTful API using PHP. Each endpoint (Login, Projects, Units) was designed to communicate via JSON, allowing for a clean separation between data and presentation.
- **Database Operations**: 
    - **PDO Implementation**: Standardized all database interactions using the **PHP Data Objects (PDO)** extension for better security and flexibility.
    - **Security & Integrity**: Implemented **Prepared Statements** to prevent SQL injection and **Atomic Transactions** (using `beginTransaction`, `commit`, and `rollBack`) to ensure data consistency during complex operations like multi-tenant registration.
    - **Multi-Tenant Logic**: Developed a centralized context-aware system where every query is automatically filtered by the `company_id` retrieved from the secure session.
- **Security Engine**: Built the authentication system (Bcrypt hashing), session management, and the CSRF protection layer.
- **Media Controller**: Developed robust logic for handling, validating, and storing file uploads securely.

### 🎨 Frontend Team: UI & API Integration
The Frontend team focused on creating a premium user experience and bridging the gap between the user and the backend.
- **Premium UI/UX**: Developed a modern, responsive interface using HTML5 and CSS3. Applied a consistent **Gold Branding (#D4AF37)** and implemented a global **Dark/Light Mode** toggle that syncs across all pages.
- **API Connectivity**: 
    - **Centralized Client**: Created `api-client.js`, a unified utility using the **Fetch API** to handle all outgoing requests.
    - **Async/Await**: Used modern asynchronous JavaScript to ensure the UI remains fast and responsive while waiting for API data.
    - **Authentication Bridge**: Implemented logic to send the `remember_me` flag and handle the persistent token cookies provided by the backend.
- **Data Rendering**: Wrote dynamic JavaScript to parse JSON responses from the backend and transform them into interactive UI components (like the Project Dashboard, Unit lists, and search results).
- **Client-Side Security**: Integrated CSRF token management, ensuring every state-changing request includes the necessary security headers.

---

## ❓ 4. Comprehensive Project Defense Q&A

### Q1: Why did you use PDO instead of the standard `mysqli`?
**A**: PDO (PHP Data Objects) is more flexible as it supports multiple database drivers. It also forces the use of prepared statements and allows for better error handling via exceptions.

### Q2: How do you prevent SQL Injection?
**A**: I use **Prepared Statements**. Instead of concatenating variables into the SQL string, I use placeholders (`?` or `:name`). The database then compiles the query structure first, and the data is sent separately. This makes it impossible for malicious SQL code in the input to be executed.

### Q3: What is "Multi-Tenancy" and how is it implemented here?
**A**: Multi-tenancy is an architecture where a single instance of the software serves multiple customers (tenants). In this project, it's implemented via a "Shared Schema" approach. Every table has a `company_id` column, and every query includes `WHERE company_id = ?` based on the logged-in user's session.

### Q4: Explain the security of your "Remember Me" feature.
**A**: We don't store the user's password or the raw token in the cookie. We generate a 64-character random selector. We store only the **SHA-256 hash** of that selector in our database. If a database leak occurs, the attacker cannot use the hashes to log in as users because they don't have the original tokens stored in the users' browsers.

### Q5: How do you handle password security?
**A**: We use `password_hash()` with the **Bcrypt** algorithm. Bcrypt is inherently "slow," which makes brute-force attacks difficult. It also handles the "salting" process automatically, ensuring that two users with the same password have different hashes.

### Q6: What is a "Soft Delete" and why use it?
**A**: A soft delete updates a `deleted_at` column instead of removing the row from the table. We use it to maintain data history and allow for "undo" actions or auditing without breaking foreign key relationships (like units belonging to a project).

### Q7: How does your system handle Authorization?
**A**: It uses **Role-Based Access Control (RBAC)**. Upon login, the user's role (Admin, Agent, HR) is stored in the session. Before any sensitive operation (like deleting a project), the backend checks if `$_SESSION['role'] === 'admin'`.

### Q8: How did you optimize the Dashboard performance?
**A**: Instead of running a loop to count units for every project (which causes N+1 query issues), I used a single SQL query with `LEFT JOIN` and `GROUP BY`. This aggregates all project and unit counts in one trip to the database.

### Q9: What happens if a user tries to access a project belonging to another company by changing the ID in the URL?
**A**: The request will fail. Every single query includes a check: `WHERE id = ? AND company_id = ?`. Since the `company_id` comes from the secure session (not the URL), the query will return zero results if the IDs don't match the user's company.

### Q10: How do you validate image uploads?
**A**: I check three things:
1. **Error Code**: Ensure `$_FILES['image']['error'] === 0`.
2. **Size**: Ensure it's under 10MB.
3. **MIME Type**: I use `finfo_file` or `mime_content_type` to verify it's actually an image (image/jpeg, image/png) and not just a renamed executable file.

### Q11: What is CSRF and how do you protect against it?
**A**: Cross-Site Request Forgery (CSRF) is an attack where a malicious site tricks a user's browser into performing an action on your site. I prevent this by generating a unique `csrf_token` in the session and requiring it to be sent in the `X-CSRF-TOKEN` header for all POST/PUT/DELETE requests.

### Q12: Why use Sessions instead of just Cookies for login?
**A**: Sessions are stored on the server, making them much harder to tamper with than cookies. Cookies are only used as a "pointer" (Session ID) to tell the server which session belongs to the user.

---

### Q13: What is "Session Fixation" and how do you prevent it?
**A**: Session Fixation is an attack where an attacker sets a user's session ID before they log in. I prevent this by calling `session_regenerate_id(true)` immediately after a successful login. This gives the user a brand new, secure session ID, making any pre-existing IDs useless.

### Q14: How does your logout process ensure a user is fully signed out?
**A**: My logout script does three things:
1. Clears the `$_SESSION` array using `session_unset()`.
2. Destroys the session on the server using `session_destroy()`.
3. Clears the "Remember Me" cookie by setting its expiration date to the past.
4. Deletes the persistent token from the `remember_tokens` table in the database to prevent reuse.

### Q15: Why is it important to use `password_verify()` instead of just comparing strings?
**A**: `password_verify()` is designed to handle the complexity of hashed passwords. It extracts the salt and the algorithm used from the hash itself and performs a constant-time comparison. This prevents "Timing Attacks" where an attacker could guess characters based on how long the comparison takes.

### Q16: How do you handle restricted pages for unauthorized users?
**A**: I use a centralized "Auth Guard" (e.g., `auth-check.php`). This script is included at the top of every protected API or page. It checks if `$_SESSION['user_id']` exists. If not, it returns a `401 Unauthorized` response or redirects the user to the login page.

### Q17: What is an "Atomic Transaction" and where did you use it?
**A**: An Atomic Transaction (ACID) ensures that a series of database operations either all succeed or all fail together. I used this in the **Company Signup** process. When a new company registers, we must create the Company, the Subscription, and the Admin User. If any of these fail, we roll back the entire process so we don't end up with "orphaned" data.

### Q18: How do you handle data validation during a "Create" (CRUD) operation?
**A**: We use a two-layer validation:
1. **Frontend**: HTML5 attributes (required, type="email") and JavaScript for instant feedback.
2. **Backend**: Before any `INSERT`, we check if the data is empty, if numbers are valid, and if strings exceed column lengths. Backend validation is the most important as it cannot be bypassed.

### Q19: How do you handle "Read" operations when there is no data?
**A**: Our API is designed to return a successful `200 OK` status but with an empty `data` array (e.g., `{"success": true, "data": []}`). The frontend then checks the length of this array and displays a "No items found" message instead of an error.

### Q20: What is the benefit of "Soft Delete" over "Hard Delete" for business apps?
**A**: In a CRM, data is valuable. If an admin accidentally deletes a Project, a "Hard Delete" would permanently erase all associated Units and Sales data. A "Soft Delete" allows the Admin to "Restore" the data if needed. It also ensures that historical reports (like "Total Sales last year") still have access to the deleted record's information.

### Q21: How do you manage the relationship between Projects and Units in your code?
**A**: This is a **One-to-Many** relationship. In the `units` table, we have a `project_id` foreign key. When we want to show units for a specific project, our SQL query uses `WHERE project_id = ?`. This ensures that units are always correctly linked to their parent project.

### Q22: How do you handle "Update" (CRUD) operations to prevent overwriting data with empty values?
**A**: In our `update.php` endpoints, we check if a field was actually sent in the request. If a field is missing from the JSON payload, we don't include it in the `UPDATE` query. This allows for "Partial Updates" where only the changed fields are sent.

---

**Good luck with your project defense!** 🚀
