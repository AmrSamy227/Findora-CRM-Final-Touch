# Findoraa CRM - Final API Documentation

**Base URL**: `http://localhost/api/`  
**Authentication**: Session-based with persistent token support ("Remember Me").  
**Data Isolation**: All endpoints automatically filter by the authenticated user's `company_id`.

---

## 1. Authentication Endpoints

### POST /auth/login.php
Authenticates a user and optionally sets a persistent login cookie.

**Request Body**:
```json
{
  "email": "admin@example.com",
  "password": "secure_password",
  "remember_me": true
}
```
**Response**:
- Sets `PHPSESSID` cookie.
- Sets `remember_token` cookie (if `remember_me` is true).

---

### GET /auth/me.php
Returns the currently authenticated user's profile and company context.

**Response**:
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Admin User",
    "role": "admin",
    "company_id": 5,
    "company_name": "Findoraa Real Estate"
  }
}
```

---

## 2. Multi-Tenant Onboarding

### POST /company/register.php
Creates a new company and its initial admin user.

**Request Body**:
```json
{
  "company_name": "New Agency",
  "admin_email": "admin@newagency.com",
  "admin_password": "password123",
  "plan_id": 1
}
```

---

## 3. Project & Unit Modules

### GET /projects/index.php
Lists projects for the current company.

**Query Params**:
- `page` (int)
- `limit` (int)

---

### POST /units/create.php
Creates a unit within a project.

**Request Body**:
```json
{
  "project_id": 10,
  "name": "Apartment 101",
  "type": "apartment",
  "price": 5000000,
  "status": "available"
}
```

---

## 4. Dashboard Statistics

### GET /dashboard/stats.php
Returns high-level KPIs for the company dashboard.

**Features**:
- Aggregated unit counts (Available vs Sold).
- Total Project count.
- Recent activity feed.
- Revenue trends.

---

## 5. Media API

### POST /projects/upload-cover.php
Uploads a cover image for a project.

**Form Data**:
- `project_id`: (int)
- `cover_image`: (file)

---

## 6. Security Headers & CSRF
Every state-changing request (POST, PUT, DELETE) must include the `X-CSRF-TOKEN` header.

**Verification Flow**:
1. Frontend reads `csrf_token` from `auth/me.php` or a meta tag.
2. Frontend includes token in `X-CSRF-TOKEN` header.
3. Backend validates token against session value.

---

## Error Handling
The API uses standard HTTP status codes:
- `200 OK`: Success.
- `401 Unauthorized`: Authentication required.
- `403 Forbidden`: Cross-tenant access attempt or insufficient role.
- `422 Unprocessable Entity`: Validation failure.
- `500 Internal Server Error`: Backend exception.
