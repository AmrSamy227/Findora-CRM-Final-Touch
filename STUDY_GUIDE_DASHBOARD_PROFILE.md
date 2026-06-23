# 📊 Exam Study Guide: Dashboard & Admin Profile
## Findoraa CRM - Practical Exam Prep

This guide covers data aggregation for stats and company profile management.

---

## 1. Dashboard Logic (Aggregations)

### A. Frontend Flow (`Dashboard.js`)
*   **Initialization**: Calls `GET /api/dashboard/admin_stats.php` immediately on page load.
*   **Rendering**: Uses the JSON data to update "Stat Cards" (Total Projects, Sold Units, Revenue).

### B. Backend Flow (`api/dashboard/admin_stats.php`)
1.  **Complexity**: Instead of 10 small queries, we use one large query with `COUNT()` and `SUM()`.
2.  **Logic**: 
    *   `COUNT(DISTINCT p.id)` for total projects.
    *   `SUM(CASE WHEN u.status = 'sold' THEN 1 ELSE 0 END)` for sold units.
3.  **Grouping**: Data is grouped by `company_id`.

---

## 2. Admin Profile Logic

### A. Company Update (`api/company/update.php`)
*   **Purpose**: Allows the admin to change company name, address, and contact details.
*   **Security**: Only users with `role = 'admin'` can access this endpoint.

### B. Logo Upload Logic
*   **Endpoint**: `/api/company/upload-logo.php`.
*   **Flow**: Validates image -> Moves to `/uploads/logos/` -> Updates `logo_path` in the `companies` table for that specific `company_id`.

---

## 3. Key Technical Points

### 📈 SQL Aggregation Functions
*   `COUNT()`: To count records.
*   `SUM()`: To total values (like Revenue).
*   `AVG()`: To find average prices.
*   **Important**: Always include `WHERE company_id = ?` so you don't sum the revenue of other companies!

### 🖼️ File System Permissions
*   Ensure the `uploads/` directory is writable by the web server (XAMPP usually handles this, but on Linux, it's `chmod -R 775`).

---

## ❓ Probable Exam Questions
1.  **Q: Why use `LEFT JOIN` in dashboard queries instead of `INNER JOIN`?**
    *   **A**: Because a project might have zero units. An `INNER JOIN` would exclude that project from the count, while a `LEFT JOIN` includes it but returns `0` for unit counts.
---
## 4. Complete List of Related Endpoints
### Dashboards (`api/dashboard/`)
*   **`admin_stats.php` (GET)**: Global KPIs for company administrators.
*   **`agent_stats.php` (GET)**: Specific KPIs for agents (deals, units sold).

### Company Profile (`api/company/`)
*   **`profile.php` (GET)**: Fetches branding, address, and contact info.
*   **`update.php` (POST)**: Updates company metadata.
*   **`upload-logo.php` (POST)**: Processes and renames company logo files.
*   **`stats.php` (GET)**: Simplified statistics for quick overview.

---
*End of Dashboard Study Guide.*
