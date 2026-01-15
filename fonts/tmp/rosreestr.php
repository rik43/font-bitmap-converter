<?php

/**
 * Парсит JSON D:/reestr.json и складывает выбранные поля в CSV (reestr.csv).
 * Поля: goodClasses, tmk_kind, open_registry_url, appl_date, reg_date, holders, files.file_url.
 */

$jsonPath = 'D:/reestr.json';
$csvPath = 'D:/reestr.csv';

if (!file_exists($jsonPath)) {
    exit("Файл {$jsonPath} не найден\n");
}

$rows = json_decode(file_get_contents($jsonPath), true);
if (!is_array($rows)) {
    exit("Не удалось распарсить JSON или корень не массив\n");
}

$fh = fopen($csvPath, 'w');
if (!$fh) {
    exit("Не удалось открыть {$csvPath} для записи\n");
}

// Заголовок CSV
fputcsv($fh, [
    'goodClasses',
    'tmk_kind',
    'open_registry_url',
    'appl_date',
    'reg_date',
    'holders',
    'file_urls',
]);

foreach ($rows as $row) {
    if (!is_array($row)) {
        continue;
    }

    $goodClasses = isset($row['goodClasses']) && is_array($row['goodClasses'])
        ? implode(',', $row['goodClasses'])
        : '';

    $fileUrls = '';
    if (!empty($row['files']) && is_array($row['files'])) {
        $urls = [];
        foreach ($row['files'] as $file) {
            if (is_array($file) && isset($file['file_url'])) {
                $urls[] = $file['file_url'];
            }
        }
        $fileUrls = implode(' ', $urls);
    }

    fputcsv($fh, [
        $goodClasses,
        $row['tmk_kind'] ?? '',
        $row['open_registry_url'] ?? '',
        $row['appl_date'] ?? '',
        $row['reg_date'] ?? '',
        $row['holders'] ?? '',
        $fileUrls,
    ]);
}

fclose($fh);
echo "Готово: {$csvPath}\n";


