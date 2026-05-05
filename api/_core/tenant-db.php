<?php
// ============================================================
//  TENANT DATABASE WRAPPER (FINDORA SaaS CORE)
//  Enforces company_id isolation automatically
// ============================================================

require_once __DIR__ . '/db.php';

class TenantDB {
    private PDO $db;
    private int $companyId;

    public function __construct(PDO $db, int $companyId) {
        $this->db = $db;
        $this->companyId = $companyId;
    }

    /**
     * SELECT with automatic tenant filter
     */
    public function select(string $sql, array $params = []): array {
        $sql = $this->injectTenantWhere($sql);
        $params[] = $this->companyId;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * SELECT ONE row
     */
    public function findOne(string $sql, array $params = []): ?array {
        $result = $this->select($sql, $params);
        return $result[0] ?? null;
    }

    /**
     * INSERT with automatic company_id injection
     */
    public function insert(string $table, array $data): int {
        $data['company_id'] = $this->companyId;

        $columns = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));

        return (int)$this->db->lastInsertId();
    }

    /**
     * UPDATE with tenant safety
     */
    public function update(string $table, array $data, string $where, array $params = []): bool {
        $set = implode(',', array_map(fn($k) => "$k = ?", array_keys($data)));

        $sql = "UPDATE $table SET $set WHERE company_id = ? AND $where";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ...array_values($data),
            $this->companyId,
            ...$params
        ]);
    }

    /**
     * DELETE with tenant protection
     */
    public function delete(string $table, string $where, array $params = []): bool {
        $sql = "DELETE FROM $table WHERE company_id = ? AND $where";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $this->companyId,
            ...$params
        ]);
    }

    /**
     * Inject company filter automatically
     */
    private function injectTenantWhere(string $sql): string {
        if (stripos($sql, 'where') === false) {
            return $sql . " WHERE company_id = ?";
        }

        return $sql . " AND company_id = ?";
    }
}