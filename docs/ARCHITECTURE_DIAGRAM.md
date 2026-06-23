# 🏗️ Findoraa CRM - Final Architecture & Security Diagram

## 1. Multi-Tenant Data Isolation Model
The system uses a "Logical Separation" model where all tenants share the same database schema, but data is isolated using a mandatory `company_id` column.

```mermaid
graph TD
    subgraph "Client Layer"
        UI[Premium Gold UI]
        JS[API Client / JS]
        TH[Theme Engine]
    end

    subgraph "Application Layer (PHP)"
        AUTH[Auth Guard / Remember Me]
        CSRF[CSRF Protection]
        API[API Endpoints]
        TENANT[Tenant Context Provider]
    end

    subgraph "Data Layer (MySQL)"
        DB[(Multi-Tenant DB)]
        subgraph "Tables (Scoped by company_id)"
            PRJ[Projects]
            UNT[Units]
            USR[Users]
        end
    end

    UI --> JS
    JS -- "X-CSRF-TOKEN" --> AUTH
    AUTH --> TENANT
    TENANT --> API
    API -- "WHERE company_id = ?" --> DB
```

---

## 2. Secure Persistent Login ("Remember Me") Flow

```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant API
    participant DB

    User->>Browser: Check "Remember Me" & Login
    Browser->>API: POST /login (remember_me=true)
    API->>DB: Verify Credentials
    API->>API: Generate Random Token (64 chars)
    API->>DB: Store SHA-256(Token)
    API->>Browser: Set Secure Cookie (Token)
    
    Note over User,DB: Browser Restarted
    
    Browser->>API: Any Request (Includes Token Cookie)
    API->>DB: Check SHA-256(Cookie Token)
    DB-->>API: Valid / Match Found
    API->>API: Restore Session (user_id, company_id)
    API-->>Browser: Authorized Content
```

---

## 3. Request Security Lifecycle
1. **Authentication**: Session check or Remember Me token validation.
2. **Tenant Context**: Inject `$currentUser['company_id']` into the global scope.
3. **CSRF Validation**: Compare `X-CSRF-TOKEN` header with `$_SESSION['csrf_token']`.
4. **Authorization**: Check if user role (Admin/Agent) allows the requested action.
5. **Data Access**: Append `AND company_id = ?` to all SQL queries.

---

## 4. Scalability & Performance
- **Database**: Indexes on `company_id` across all tables ensure O(log N) query performance.
- **Aggregation**: Units are counted via `LEFT JOIN` and `GROUP BY` in the project listing API, preventing N+1 performance bottlenecks.
- **Frontend**: `api-client.js` handles centralized error handling and session management.

---

## 5. Summary of Boundaries
- **Logical Boundary**: `company_id` column.
- **Physical Boundary**: `uploads/{tenant_id}/` (Optional future implementation).
- **Session Boundary**: PHP Native Sessions with Secure/HttpOnly cookies.
