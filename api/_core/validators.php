<?php

function validateRequired(array $data, array $fields): array {
    $errors = [];
    foreach ($fields as $field) {
        if (empty($data[$field] ?? null)) {
            $errors[$field] = "Required field";
        }
    }
    return $errors;
}

function validatePrice(mixed $value): ?float {
    if (empty($value)) {
        return null;
    }
    $price = (float) $value;
    return $price > 0 ? $price : null;
}

function validateEnum(mixed $value, array $allowedValues): bool {
    return in_array($value, $allowedValues, true);
}

function validatePositiveInt(mixed $value): ?int {
    $int = (int) $value;
    return $int > 0 ? $int : null;
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function sanitizeText(mixed $value, int $maxLength = 500): string {
    $text = trim((string) $value);
    return substr($text, 0, $maxLength);
}

function sanitizeFilename(string $filename): string {
    $filename = basename($filename);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return substr($filename, 0, 255);
}
