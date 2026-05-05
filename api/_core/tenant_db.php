function tenant($db, $sql, $params = []) {
    $company_id = requireCompany();

    // inject company filter automatically
    if (str_contains($sql, "WHERE")) {
        $sql .= " AND company_id = ?";
    } else {
        $sql .= " WHERE company_id = ?";
    }

    $params[] = $company_id;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt;
}