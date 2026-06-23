<?php

require_once __DIR__ . '/../../config.php';

function parseExcelFile(string $filePath): array {

    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return [
            'success' => false,
            'error'   => 'Excel parsing library not available.',
            'data'    => [],
        ];
    }

    require_once $autoload;

    try {
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();

        $data = $worksheet->toArray(null, true, true, true);

        if (empty($data)) {
            return [
                'success' => false,
                'error'   => 'Excel file is empty.',
                'data'    => [],
            ];
        }

        $headers = array_map('strtolower', array_filter($data[1]));

        $rows = [];
        for ($i = 2; $i <= count($data); $i++) {
            if (empty($data[$i][1])) {
                continue;
            }

            $row = [];
            $col = 'A';
            foreach ($headers as $key) {
                $cell = $data[$i][$col] ?? null;
                if ($key) {
                    $row[$key] = $cell;
                }
                $col++;
            }
            if (!empty($row)) {
                $rows[] = $row;
            }
        }

        return [
            'success' => true,
            'data'    => $rows,
            'headers' => $headers,
            'error'   => null,
        ];

    } catch (\Exception $e) {
        error_log('Excel parsing error: ' . $e->getMessage());
        return [
            'success' => false,
            'error'   => 'Failed to parse Excel file.',
            'data'    => [],
        ];
    }
}

function mapExcelColumns(array $row): array {
    $mapping = [
        'project name'       => 'project_name',
        'project'           => 'project_name',
        'projectname'       => 'project_name',
        'location'          => 'location',
        'description'       => 'description',
        'unit name'         => 'unit_name',
        'unit'              => 'unit_name',
        'title'             => 'unit_name',
        'unitname'          => 'unit_name',
        'type'              => 'type',
        'price'             => 'price',
        'area'              => 'area_sqm',
        'area (m²)'         => 'area_sqm',
        'area sqm'          => 'area_sqm',
        'rooms'             => 'rooms',
        'bathrooms'         => 'bathrooms',
        'floor'             => 'floor',
        'status'            => 'status',
        'payment plan'      => 'payment_plan',
        'payment'           => 'payment_plan',
        'delivery date'     => 'delivery_date',
        'delivery'          => 'delivery_date',
    ];

    $mapped = [];
    foreach ($row as $key => $value) {
        $normalizedKey = strtolower(trim($key));
        $standardKey   = $mapping[$normalizedKey] ?? $normalizedKey;
        $mapped[$standardKey] = $value;
    }

    return $mapped;
}
