# Backend Implementation - Findoraa CRM Enterprise

**Status:** ✅ FINAL RELEASE (v1.0.0)
**Architecture:** PHP 8.x / MySQL 8.x / Multi-Tenant

---

## 1. Core Principles
The backend is built with three main pillars:
1. **Multi-Tenant Isolation**: Every database query is filtered by `company_id` to ensure absolute data privacy between organizations.
2. **Security by Design**: 100% usage of Prepared Statements, CSRF Protection, and Secure Password/Token hashing.
3. **Performance Optimization**: Complex aggregations handled via SQL JOINs to avoid N+1 query overhead.

---

## 2. Authentication System

### Secure Persistent Login ("Remember Me")
- **Mechanism**: When "Remember Me" is checked, a cryptographically secure 64-character token is generated.
- **Storage**: Only the **SHA-256 hash** of the token is stored in the `remember_tokens` table.
- **Verification**: On browser restart, the `_tryRememberMe` hook validates the cookie token against the database hash.
- **Automatic Session Restoration**: If valid, the user's session is restored without requiring a manual login.

### Multi-Tenant Auth
- Users are linked to a specific `company_id`.
- The login process verifies both user credentials and the active status of their parent company.

---

## 3. SaaS & Multi-Tenancy

### Company Provisioning
- **Endpoint**: `/api/company/register.php`
- **Logic**: Performs an atomic database transaction:
  1. Creates the `companies` record.
  2. Provisions a `subscriptions` plan.
  3. Creates the `admin` user account.
  4. Initializes default settings.

### Data Isolation Guard
A centralized `auth-check.php` ensures that `$currentUser['company_id']` is always available and used in all subsequent database queries.

---

## 4. Module Implementation

### Project & Inventory Management
- **Projects**: CRUD operations with support for pagination and real-time unit counting.
- **Units**: Granular control with project scoping. Statuses include `available`, `pending`, and `sold`.
- **Media Support**: Secure upload handlers for project and unit cover images with automatic old-file cleanup.

### Dashboard KPI Engine
- Optimized SQL that returns:
  - Total Projects/Units per Company.
  - Revenue breakdowns.
  - Agent performance stats.
  - Monthly trends.

---

## 5. Security & Protection

| Layer | Implementation |
| :--- | :--- |
| **SQL Injection** | PDO Prepared Statements (Always) |
| **CSRF** | Synchronizer Token Pattern (X-CSRF-TOKEN) |
| **Passwords** | Bcrypt (Default cost: 10) |
| **Tokens** | SHA-256 Hashing |
| **Session** | Regeneration on login & Privilege changes |
| **File Uploads** | MIME-type validation + Filename Hashing |

---

## 6. Database Schema Summary
- `companies`: The tenant root.
- `users`: Accounts linked to companies.
- `projects/units`: Core business data, company-scoped.
- `remember_tokens`: Secure persistent login storage.
- `subscriptions/payments`: SaaS billing management.

---

## 7. Setup & Maintenance
1. Ensure `.env` is configured with correct DB credentials.
2. Run `db/schema.sql` for initial setup.
3. Verify `uploads/` directory is writable.
4. Set up a cron job for cleaning expired `remember_tokens`.
