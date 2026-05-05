<?php
// ============================================================
//  _core/validators.php  — Input Validation Helpers
// ============================================================

/**
 * Validate required fields in an array
 * @return array of field names that are missing/empty
 */
function validateRequired(array $data, array $fields): array {
    $errors = [];
    foreach ($fields as $field) {
        if (empty($data[$field] ?? null)) {
            $errors[$field] = "Required field";
        }
    }
    return $errors;
}

/**
 * Sanitize and validate a price value (convert to decimal)
 */
function validatePrice(mixed $value): ?float {
    if (empty($value)) {
        return null;
    }
    $price = (float) $value;
    return $price > 0 ? $price : null;
}

/**
 * Validate enum value
 */
function validateEnum(mixed $value, array $allowedValues): bool {
    return in_array($value, $allowedValues, true);
}

/**
 * Validate positive integer
 */
function validatePositiveInt(mixed $value): ?int {
    $int = (int) $value;
    return $int > 0 ? $int : null;
}

/**
 * Validate email format
 */
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL format
 */
function validateUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Sanitize text input (trim and escape)
 */
function sanitizeText(mixed $value, int $maxLength = 500): string {
    $text = trim((string) $value);
    return substr($text, 0, $maxLength);
}

/**
 * Sanitize filename for safe storage
 */
function sanitizeFilename(string $filename): string {
    $filename = basename($filename);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return substr($filename, 0, 255);
}
