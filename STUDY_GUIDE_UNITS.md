# 🏢 Exam Study Guide: Units & Inventory
## Findoraa CRM - Practical Exam Prep

This guide covers the logic for managing individual real estate units within a project.

---

## 1. Unit Logic & Relationships

### A. Frontend Flow (`project-units.js`)
*   **Relationship Navigation**: Units are usually viewed within a project context (e.g., `project-units.html?project_id=5`).
*   **Listing**: Calls `GET /api/units/list.php?project_id=X`.
*   **Image Management**: Uses `uploadFile` to send images to `/api/units/images/upload.php`.

### B. Backend Flow (`api/units/create.php`)
1.  **Validation**: Checks if `project_id` exists and belongs to the user's `company_id`.
2.  **Data Types**: Price is handled as `DECIMAL(15,2)` to avoid floating-point errors.
3.  **Status**: New units default to `'available'`.

### C. Image Handling Logic
1.  **Validation**: Checks file size (max 10MB) and MIME type (must be `image/jpeg` or `image/png`).
2.  **Naming**: Renames files using `uniqid()` to prevent collisions.
3.  **DB Record**: Stores the relative path in the `unit_images` table.

---

## 2. Key Technical Points

### 🔗 One-to-Many Relationship
*   **Database**: The `units` table has a `project_id` foreign key.
*   **Integrity**: If a project is deleted, its units are usually also soft-deleted or hidden.

### 💰 Handling Currency
*   **Rule**: Never use `float` or `double` for money. Always use `DECIMAL` in SQL and treat as strings or scaled integers in PHP to maintain precision.

---

## ❓ Probable Exam Questions
1.  **Q: How do you handle multiple image uploads for a single unit?**
    *   **A**: We have a separate table `unit_images`. Each row links to a `unit_id`. This allows a unit to have an unlimited number of photos.
---
## 3. Complete List of Unit & Image Endpoints
### Units (`api/units/`)
*   **`list.php` (GET)**: Fetches all units, usually filtered by `project_id`.
*   **`get.php` (GET)**: Retrieves detailed specifications of a single unit.
*   **`create.php` (POST)**: Adds a new unit to a project.
*   **`update.php` (PUT/POST)**: Updates unit price, area, or status.
*   **`delete.php` (DELETE/POST)**: Soft-deletes a unit.
*   **`assign_agent.php` (POST)**: Links an Agent (employee) to a unit.

### Unit Images (`api/units/images/`)
*   **`list.php` (GET)**: Retrieves the image gallery for a unit.
*   **`upload.php` (POST)**: Handles multi-file uploads and stores paths.
*   **`delete.php` (POST)**: Removes an image record and deletes the physical file.
*   **`set-main.php` (POST)**: Designates one image as the primary cover.

---
*End of Units Study Guide.*
