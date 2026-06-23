# Multi-Tenant Data Isolation Guide

## 🔐 CRITICAL: Multi-Tenant Architecture

This is a **SaaS system** with **company-based data isolation**. Every API endpoint MUST enforce `company_id` validation.

---

## Session & Authentication

### After Login (auth/login.php)

```php
// Session contains BOTH user and company info
$_SESSION['user_id']    = 1;  // User ID
$_SESSION['company_id'] = 5;  // CRITICAL: Company ID for isolation
$_SESSION['role']       = 'admin';
$_SESSION['email']      = 'admin@company.com';
```

### Auth Guard (require at TOP of every protected endpoint)

```php
<?php
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';  // ← MUST INCLUDE
require_once __DIR__ . '/../_core/response.php';

// After include, $currentUser is populated:
// $currentUser['id'] = user ID
// $currentUser['company_id'] = COMPANY ID (for isolation)
// $currentUser['role'] = user role
```

---

## Example 1: Protected Query (SELECT)

### ❌ WRONG - No company isolation (INSECURE)

```php
$stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$project_id]);
$project = $stmt->fetch();
// ⚠️ BUG: User can access ANY project in the system!
```

### ✅ CORRECT - Company isolated (SECURE)

```php
$stmt = $db->prepare("
    SELECT * FROM projects
    WHERE id = ?
    AND company_id = ?  // ← REQUIRED
");
$stmt->execute([$project_id, $currentUser['company_id']]);
$project = $stmt->fetch();

if (!$project) {
    fail('Project not found or access denied', 404);
}
```

---

## Example 2: Create Resource (INSERT)

### ❌ WRONG - Forgot to set company_id

```php
$stmt = $db->prepare("
    INSERT INTO projects (name, location, created_by)
    VALUES (?, ?, ?)
");
$stmt->execute([$name, $location, $currentUser['id']]);
// ⚠️ BUG: Project has NULL company_id!
```

### ✅ CORRECT - Always include company_id

```php
$stmt = $db->prepare("
    INSERT INTO projects (company_id, name, location, created_by, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->execute([
    $currentUser['company_id'],  // ← REQUIRED
    $name,
    $location,
    $currentUser['id']
]);
```

---

## Example 3: Update Resource (UPDATE)

### ❌ WRONG - Could update other company's data

```php
$stmt = $db->prepare("
    UPDATE projects SET name = ? WHERE id = ?
");
$stmt->execute([$newName, $projectId]);
// ⚠️ BUG: Updates ANY project, even from other companies!
```

### ✅ CORRECT - Scope to company_id

```php
$stmt = $db->prepare("
    UPDATE projects
    SET name = ?, updated_at = NOW()
    WHERE id = ?
    AND company_id = ?  // ← REQUIRED
");
$stmt->execute([$newName, $projectId, $currentUser['company_id']]);

if ($stmt->rowCount() === 0) {
    fail('Project not found or access denied', 404);
}
```

---

## Example 4: Delete Resource (DELETE)

### ❌ WRONG - Could delete other company's data

```php
$stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
$stmt->execute([$projectId]);
// ⚠️ BUG: Deletes ANY project!
```

### ✅ CORRECT - Scope to company_id

```php
// Soft delete (preferred)
$stmt = $db->prepare("
    UPDATE projects
    SET deleted_at = NOW()
    WHERE id = ?
    AND company_id = ?  // ← REQUIRED
");
$stmt->execute([$projectId, $currentUser['company_id']]);

if ($stmt->rowCount() === 0) {
    fail('Project not found or access denied', 404);
}
```

---

## Example 5: Listing with Pagination

```php
<?php
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';

// Pagination
$page = intval($_GET['page'] ?? 1);
$limit = intval($_GET['limit'] ?? 20);
$offset = ($page - 1) * $limit;

$db = getDB();

// CRITICAL: Filter by company_id
$stmt = $db->prepare("
    SELECT id, name, location, created_at
    FROM projects
    WHERE company_id = ?  // ← COMPANY ISOLATION
    AND deleted_at IS NULL
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$currentUser['company_id'], $limit, $offset]);
$projects = $stmt->fetchAll();

// Get total count for pagination
$countStmt = $db->prepare("
    SELECT COUNT(*) as total
    FROM projects
    WHERE company_id = ?
    AND deleted_at IS NULL
");
$countStmt->execute([$currentUser['company_id']]);
$total = $countStmt->fetch()['total'];

ok([
    'data' => $projects,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'pages' => ceil($total / $limit)
    ]
], 'Projects retrieved');
```

---

## Example 6: Complete Protected Endpoint

### GET /api/projects/get.php?id=123

```php
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';  // Loads $currentUser
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed', 405);
}

// Get project ID from query string
$projectId = intval($_GET['id'] ?? 0);

if ($projectId <= 0) {
    fail('Project ID is required', 422);
}

try {
    $db = getDB();

    // ✅ MULTI-TENANT: Include company_id in WHERE clause
    $stmt = $db->prepare("
        SELECT
            id, company_id, name, location, description,
            cover_image_path, created_by, created_at, updated_at
        FROM projects
        WHERE id = ?
        AND company_id = ?  // ← ISOLATION
        AND deleted_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([$projectId, $currentUser['company_id']]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        fail('Project not found or access denied', 404);
    }

    ok($project, 'Project retrieved');

} catch (Exception $e) {
    error_log("GET PROJECT ERROR: " . $e->getMessage());
    fail('Server error', 500);
}
```

---

## ⚠️ RULES TO REMEMBER

| Operation     | Rule                                                   |
| ------------- | ------------------------------------------------------ |
| **SELECT**    | Always: `WHERE ... AND company_id = ?`                 |
| **INSERT**    | Always: `company_id` from `$currentUser['company_id']` |
| **UPDATE**    | Always: `WHERE ... AND company_id = ?`                 |
| **DELETE**    | Always: `WHERE ... AND company_id = ?`                 |
| **JOIN**      | Filter on primary table's company_id                   |
| **COUNT**     | Always: `WHERE company_id = ?`                         |
| **AGGREGATE** | Always: `WHERE company_id = ?`                         |

---

## Checklist for New Endpoint

- [ ] Include `require_once __DIR__ . '/../_core/auth-check.php';`
- [ ] Verify `$currentUser['company_id']` is available
- [ ] All SELECT queries include `WHERE ... AND company_id = ?`
- [ ] All INSERT queries include `company_id => $currentUser['company_id']`
- [ ] All UPDATE/DELETE queries include `WHERE ... AND company_id = ?`
- [ ] Return 404 if resource not found (could be access denied)
- [ ] Use prepared statements (never string interpolation)
- [ ] Log errors but don't expose DB details
- [ ] Test with users from different companies

---

## Testing Multi-Tenant Isolation

### Setup: Create 2 Companies

```sql
INSERT INTO companies (name, email, is_active)
VALUES ('Company A', 'a@company.com', 1);

INSERT INTO companies (name, email, is_active)
VALUES ('Company B', 'b@company.com', 1);

-- User in Company A
INSERT INTO users (name, email, password_hash, role, company_id, is_active)
VALUES ('User A', 'user.a@company.com', '$2y$12$...', 'admin', 1, 1);

-- User in Company B
INSERT INTO users (name, email, password_hash, role, company_id, is_active)
VALUES ('User B', 'user.b@company.com', '$2y$12$...', 'admin', 2, 1);

-- Projects owned by Company A
INSERT INTO projects (company_id, name, created_by)
VALUES (1, 'Project A', 1);

-- Projects owned by Company B
INSERT INTO projects (company_id, name, created_by)
VALUES (2, 'Project B', 2);
```

### Test Case 1: User A should NOT see Company B's projects

```bash
curl -H "Cookie: PHPSESSID=..." \
  "http://localhost/api/projects/list.php"

# Should return:
# {
#   "success": true,
#   "data": [
#     { "id": 1, "name": "Project A", "company_id": 1 }
#   ]
# }
# ❌ Project B (company_id=2) is NOT included
```

### Test Case 2: User A should NOT be able to UPDATE Company B's project

```bash
curl -X PUT \
  -H "Cookie: PHPSESSID=..." \
  -H "Content-Type: application/json" \
  -d '{"name":"Hacked Project B"}' \
  "http://localhost/api/projects/update.php?id=2"

# Should return: 404 (Project not found)
# ❌ NOT 200 (success)
```

### Test Case 3: Direct SQL injection attempt

```bash
# Attacker tries: ?id=2 OR 1=1
# This should NOT work because of parameterized query:
$stmt->execute([$projectId, $currentUser['company_id']]);
# The company_id filter ensures isolation even if SQL is injected
```

---

## Common Mistakes

### ❌ Mistake 1: Forgetting company_id in WHERE clause

```php
// BAD
$stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
```

### ❌ Mistake 2: Using $\_GET directly without validation

```php
// BAD
$sql = "WHERE id = {$_GET['id']}";  // SQL injection!
```

### ❌ Mistake 3: Not checking if resource exists after UPDATE

```php
// BAD
$stmt->execute([...]);
// Doesn't verify if record was actually updated

// GOOD
if ($stmt->rowCount() === 0) {
    fail('Record not found', 404);
}
```

### ❌ Mistake 4: Storing password in API response

```php
// BAD
ok(['user' => $user, 'password' => $password]);

// GOOD
ok(['user' => ['id' => $user['id'], 'email' => $user['email']]]);
```

---

## Summary

**Company-based isolation is the foundation of this SaaS system.**

Every query must include `company_id` to prevent:

- ✅ Data leaks between companies
- ✅ Unauthorized access
- ✅ Accidental data modification

**Always ask: "Does this query respect company isolation?"**
