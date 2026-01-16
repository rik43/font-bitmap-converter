<?php

/**
 * Скрипт для конвертации одного файла формата GFX Font (диапазон 0x00-0x44F)
 * в выходной файл с кодами символов в кодировке windows-1251.
 *
 * Выходной файл содержит только указанные диапазоны символов:
 * - пробел и спецсимволы (0x20-0x2F, 0x3A-0x40, 0x5B-0x60, 0x7B-0x7E)
 * - цифры (0x30-0x39)
 * - латинские символы (0x41-0x5A, 0x61-0x7A)
 * - кириллица прописные буквы (0x410-0x42F, включая Ё 0x401)
 * - кириллица строчные буквы (0x430-0x44F, включая ё 0x451)
 * - знак градуса (U+00B0 -> 0xB0 в Windows-1251)
 *
 * Промежуточные символы заполняются ссылкой на пробел.
 */

$fontName = "roboto_32";

$inputPath = "fonts/roboto/source/medium/{$fontName}.c";  // Входной файл с диапазоном 0x00-0x44F
$outputPath = "fonts/roboto/{$fontName}.h";

// Функция для определения, нужно ли включать символ
function shouldIncludeChar($unicode) {
    // Пробел
    if ($unicode == 0x20) return true;

    // Исключить лишние спецсимволы
    if (in_array($unicode, [
        0x22, // "
        0x23, // #
        0x24, // $
        0x26, // &
        0x27, // '
        0x3C, // <
        0x3E, // >
        0x40, // @
        0x5B, // [
        0x5C, // \
        0x5D, // ]
        0x5E, // ^
        0x60, // `
        0x7B, // {
        0x7C, // |
        0x7D, // }
        0x7E, // ~
    ])) return false;

    // Спецсимволы: 0x21-0x2F, 0x3A-0x40, 0x5B-0x60, 0x7B-0x7E
    if ($unicode >= 0x21 && $unicode <= 0x2F) return true;
    if ($unicode >= 0x3A && $unicode <= 0x40) return true;
    if ($unicode >= 0x5B && $unicode <= 0x60) return true;
    if ($unicode >= 0x7B && $unicode <= 0x7E) return true;

    // Цифры: 0x30-0x39
    if ($unicode >= 0x30 && $unicode <= 0x39) return true;

    // Латинские заглавные: 0x41-0x5A
    if ($unicode >= 0x41 && $unicode <= 0x5A) return true;

    // Латинские строчные: 0x61-0x7A
    // if ($unicode >= 0x61 && $unicode <= 0x7A) return true;

    // Кириллица прописные: 0x410-0x42F
    if ($unicode >= 0x410 && $unicode <= 0x42F) return true;

    // Прописная Ё: 0x401
    if ($unicode == 0x401) return true;

    // Кириллица строчные: 0x430-0x44F
    // if ($unicode >= 0x430 && $unicode <= 0x44F) return true;

    // Строчная ё: 0x451
    // if ($unicode == 0x451) return true;

    // Знак градуса: U+00B0
    if ($unicode == 0x00B0) return true;

    return false;
}

// Функция для конвертации Unicode в Windows-1251
function unicodeToWindows1251($unicode) {
    // Пробел и ASCII символы 0x20-0x7E
    if ($unicode >= 0x20 && $unicode <= 0x7E) {
        return $unicode;
    }

    // Знак градуса U+00B0 -> 0xB0
    if ($unicode == 0x00B0) {
        return 0xB0;
    }

    // Кириллица прописные: 0x410-0x42F
    // В Windows-1251:
    // - А-П (0x410-0x41F) -> 0xC0-0xCF
    // - Р-Я (0x420-0x42F) -> 0xD0-0xDF
    // - Ё (0x401) -> 0xA8 (отдельно)

    if ($unicode >= 0x410 && $unicode <= 0x41F) {
        // А-П: 0x410-0x41F -> 0xC0-0xCF
        return 0xC0 + ($unicode - 0x410);
    }

    if ($unicode >= 0x420 && $unicode <= 0x42F) {
        // Р-Я: 0x420-0x42F -> 0xD0-0xDF
        return 0xD0 + ($unicode - 0x420);
    }

    if ($unicode == 0x401) {
        // Ё: 0x401 -> 0xA8
        return 0xA8;
    }

    // Кириллица строчные: 0x430-0x44F
    // В Windows-1251:
    // - а-п (0x430-0x43F) -> 0xE0-0xEF
    // - р-я (0x440-0x44F) -> 0xF0-0xFF
    // - ё (0x451) -> 0xB8 (отдельно)

    if ($unicode >= 0x430 && $unicode <= 0x43F) {
        // а-п: 0x430-0x43F -> 0xE0-0xEF
        return 0xE0 + ($unicode - 0x430);
    }

    if ($unicode >= 0x440 && $unicode <= 0x44F) {
        // р-я: 0x440-0x44F -> 0xF0-0xFF
        return 0xF0 + ($unicode - 0x440);
    }

    if ($unicode == 0x451) {
        // ё: 0x451 -> 0xB8
        return 0xB8;
    }

    return null;
}

// Функция для парсинга LVGL Font файла
function parseLVGLFont($filePath) {
    $content = file_get_contents($filePath);
    if ($content === false) {
        fwrite(STDERR, "Не удалось прочитать файл: {$filePath}\n");
        exit(1);
    }

    // Парсим bitmaps
    if (!preg_match('/glyph_bitmap\s*\[\]\s*=\s*\{(.*?)\};/s', $content, $bmMatch)) {
        fwrite(STDERR, "Не найден блок glyph_bitmap в файле: {$filePath}\n");
        exit(1);
    }
    $bitmapBody = trim($bmMatch[1]);

    // Парсим bitmap в массив байтов
    $cleanBitmap = preg_replace('/\/\*.*?\*\//s', '', $bitmapBody);
    $cleanBitmap = preg_replace('/\s+/', '', $cleanBitmap);
    $hexValues = preg_split('/,/', $cleanBitmap, -1, PREG_SPLIT_NO_EMPTY);

    $bitmapBytes = [];
    foreach ($hexValues as $val) {
        $val = trim($val);
        if (preg_match('/^0x([0-9A-Fa-f]+)$/i', $val, $hexMatch)) {
            $bitmapBytes[] = hexdec($hexMatch[1]);
        }
    }
    $bitmapSize = count($bitmapBytes);

    // Парсим glyphs (LVGL формат)
    if (!preg_match('/glyph_dsc\s*\[\]\s*=\s*\{(.*?)\};/s', $content, $gdMatch)) {
        fwrite(STDERR, "Не найден блок glyph_dsc в файле: {$filePath}\n");
        exit(1);
    }
    $glyphBlock = $gdMatch[1];

    // Парсим glyph описания в формате LVGL
    preg_match_all(
        '/\{\s*\.bitmap_index\s*=\s*(\d+)\s*,\s*\.adv_w\s*=\s*(\d+)\s*,\s*\.box_w\s*=\s*(\d+)\s*,\s*\.box_h\s*=\s*(\d+)\s*,\s*\.ofs_x\s*=\s*([-]?\d+)\s*,\s*\.ofs_y\s*=\s*([-]?\d+)\s*\}\s*,?/m',
        $glyphBlock,
        $glyphMatches,
        PREG_SET_ORDER
    );

    if (empty($glyphMatches)) {
        fwrite(STDERR, "Не удалось распарсить glyph_dsc в файле: {$filePath}\n");
        exit(1);
    }

    // Конвертируем из LVGL формата в GFX формат и вычисляем размер битмапа каждого glyph
    $glyphs = [];
    $allGlyphMatches = $glyphMatches; // Сохраняем все matches включая индекс 0

    foreach ($glyphMatches as $idx => $match) {
        // Пропускаем id 0 (зарезервирован)
        if ($idx === 0) {
            continue;
        }

        $bitmapIndex = (int)$match[1];
        $advW = (int)$match[2];
        $boxW = (int)$match[3];
        $boxH = (int)$match[4];
        $ofsX = (int)$match[5];
        $ofsY = (int)$match[6];

        // Вычисляем размер битмапа: разница между текущим и следующим bitmap_index
        $nextBitmapIndex = $bitmapSize; // По умолчанию - конец bitmap
        if ($idx + 1 < count($allGlyphMatches)) {
            $nextBitmapIndex = (int)$allGlyphMatches[$idx + 1][1];
        }
        $bitmapSizeForGlyph = $nextBitmapIndex - $bitmapIndex;

        // Конвертация из LVGL в GFX:
        // xAdvance = adv_w / 16 (формат 8.4)
        // yOffset = -(box_h + ofs_y) (в LVGL ofs_y относительно baseline, в GFX yOffset - расстояние от курсора до UL угла)
        $glyphs[] = [
            'bitmapOffset' => $bitmapIndex, // Исходный offset в исходном bitmap
            'bitmapSize' => $bitmapSizeForGlyph, // Размер битмапа в байтах
            'width' => $boxW,
            'height' => $boxH,
            'xAdvance' => intdiv($advW, 16),
            'xOffset' => $ofsX,
            'yOffset' => -($boxH + $ofsY),
        ];
    }

    // Парсим line_height
    $yAdvance = 0;
    if (preg_match('/\.line_height\s*=\s*(\d+)/', $content, $mHeight)) {
        $yAdvance = (int)$mHeight[1];
    }

    // Парсим диапазоны из cmaps для создания маппинга Unicode -> glyph_id
    $unicodeToGlyphIndex = [];

    // Парсим все диапазоны
    preg_match_all(
        '/\.range_start\s*=\s*(\d+)\s*,\s*\.range_length\s*=\s*(\d+)\s*,\s*\.glyph_id_start\s*=\s*(\d+)/',
        $content,
        $rangeMatches,
        PREG_SET_ORDER
    );

    foreach ($rangeMatches as $rangeMatch) {
        $rangeStart = (int)$rangeMatch[1];
        $rangeLength = (int)$rangeMatch[2];
        $glyphIdStart = (int)$rangeMatch[3];

        // Для упрощения создаем последовательный маппинг (формат FORMAT0_TINY)
        for ($i = 0; $i < $rangeLength; $i++) {
            $unicode = $rangeStart + $i;
            $glyphId = $glyphIdStart + $i;
            // glyph_id начинается с 1, но мы пропустили индекс 0, поэтому вычитаем 1
            if ($glyphId > 0 && ($glyphId - 1) < count($glyphs)) {
                $unicodeToGlyphIndex[$unicode] = $glyphId - 1;
            }
        }
    }

    // Находим минимальный и максимальный Unicode
    $firstChar = 0x00;
    $lastChar = 0x44F;
    if (!empty($unicodeToGlyphIndex)) {
        $firstChar = min(array_keys($unicodeToGlyphIndex));
        $lastChar = max(array_keys($unicodeToGlyphIndex));
    }

    fwrite(STDERR, "Файл: {$filePath}\n");
    fwrite(STDERR, "  Найдено glyphs: " . count($glyphs) . "\n");
    fwrite(STDERR, "  Диапазон Unicode: 0x" . dechex($firstChar) . "-0x" . dechex($lastChar) . "\n");
    fwrite(STDERR, "  yAdvance: {$yAdvance}\n");

    return [
        'bitmapBytes' => $bitmapBytes, // Массив байтов bitmap
        'bitmapSize' => $bitmapSize,
        'glyphs' => $glyphs,
        'firstChar' => $firstChar,
        'lastChar' => $lastChar,
        'yAdvance' => $yAdvance,
        'unicodeToGlyphIndex' => $unicodeToGlyphIndex,
    ];
}

// Парсим входной файл
$font = parseLVGLFont($inputPath);

// Создаем маппинг нужных символов Unicode -> Windows-1251 -> glyph
$resultGlyphs = array_fill(0, 256, null);
$spaceGlyph = null;
$resultBitmapBytes = []; // Новый bitmap только с нужными символами
$newBitmapOffset = 0; // Текущий offset в новом bitmap

fwrite(STDERR, "\nОбработка символов:\n");

// Собираем все нужные Unicode символы
$neededUnicodes = [];
for ($unicode = 0x00; $unicode <= 0x44F; $unicode++) {
    if (shouldIncludeChar($unicode)) {
        $neededUnicodes[] = $unicode;
    }
}

// Добавляем знак градуса (U+00B0), если его нет в основном диапазоне
if (!in_array(0x00B0, $neededUnicodes)) {
    $neededUnicodes[] = 0x00B0;
}
sort($neededUnicodes);

$mappedCount = 0;
$skippedCount = 0;

// Обрабатываем каждый нужный Unicode символ
foreach ($neededUnicodes as $unicode) {
    $win1251 = unicodeToWindows1251($unicode);

    if ($win1251 === null) {
        $skippedCount++;
        continue;
    }

    // Находим соответствующий glyph
    if (isset($font['unicodeToGlyphIndex'][$unicode])) {
        $glyphIndex = $font['unicodeToGlyphIndex'][$unicode];
        if ($glyphIndex < count($font['glyphs'])) {
            $glyph = $font['glyphs'][$glyphIndex];

            // Копируем битмап символа из исходного bitmap в новый
            $oldOffset = $glyph['bitmapOffset'];
            $bitmapSizeForGlyph = $glyph['bitmapSize'];

            // Копируем байты битмапа
            for ($i = 0; $i < $bitmapSizeForGlyph; $i++) {
                if ($oldOffset + $i < count($font['bitmapBytes'])) {
                    $resultBitmapBytes[] = $font['bitmapBytes'][$oldOffset + $i];
                }
            }

            // Создаем новый glyph с обновленным offset
            $newGlyph = $glyph;
            $newGlyph['bitmapOffset'] = $newBitmapOffset;
            unset($newGlyph['bitmapSize']); // Удаляем временное поле

            // Если это пробел, сохраняем для заполнения пустых позиций
            if ($unicode == 0x20 && $spaceGlyph === null) {
                $spaceGlyph = $newGlyph;
            }

            $resultGlyphs[$win1251 - 0x20] = $newGlyph;
            $newBitmapOffset += $bitmapSizeForGlyph;
            $mappedCount++;

            if ($mappedCount <= 5) {
                fwrite(STDERR, "  U+0x" . strtoupper(sprintf("%04X", $unicode)) . " -> 0x" . dechex($win1251) . " (bitmap: {$oldOffset}+{$bitmapSizeForGlyph} -> {$newGlyph['bitmapOffset']})\n");
            }
        }
    }
}

fwrite(STDERR, "  Сопоставлено символов: {$mappedCount}\n");
fwrite(STDERR, "  Пропущено символов: {$skippedCount}\n");
fwrite(STDERR, "  Размер нового bitmap: " . count($resultBitmapBytes) . " байт\n");

// Заполняем пробелами все пустые позиции
if ($spaceGlyph === null) {
    // Если пробел не найден, создаем минимальный (1 байт нуля)
    $spaceGlyph = [
        'bitmapOffset' => $newBitmapOffset,
        'width' => 1,
        'height' => 1,
        'xAdvance' => 4,
        'xOffset' => 0,
        'yOffset' => -1,
    ];
    // Добавляем один байт нуля для пробела
    $resultBitmapBytes[] = 0x00;
    $newBitmapOffset++;
    fwrite(STDERR, "\nПробел не найден, создан минимальный\n");
}

$spaceBitmapOffset = $spaceGlyph['bitmapOffset'];
$filledCount = 0;
for ($i = 0; $i < 256; $i++) {
    if ($resultGlyphs[$i] === null) {
        // Все пробелы ссылаются на один и тот же bitmapOffset
        $resultGlyphs[$i] = $spaceGlyph;
        $filledCount++;
    }
}
fwrite(STDERR, "\nЗаполнено пробелами: {$filledCount} позиций (bitmapOffset: {$spaceBitmapOffset})\n");
fwrite(STDERR, "Всего glyphs в результате: " . count($resultGlyphs) . "\n");

// Формируем строковое представление нового bitmap
$outputBitmapLines = [];
$bytesPerLine = 16; // Форматирование: 16 байт на строку
for ($i = 0; $i < count($resultBitmapBytes); $i++) {
    $hexValue = "0x" . str_pad(dechex($resultBitmapBytes[$i]), 2, '0', STR_PAD_LEFT) . ",";
    if ($i % $bytesPerLine == 0) {
        $outputBitmapLines[] = "  " . $hexValue;
    } else {
        $outputBitmapLines[count($outputBitmapLines) - 1] .= " " . $hexValue;
    }
}
// Удаляем последнюю запятую
if (count($outputBitmapLines) > 0) {
    $lastIdx = count($outputBitmapLines) - 1;
    $outputBitmapLines[$lastIdx] = rtrim($outputBitmapLines[$lastIdx], ',');
}
$outputBitmapString = implode("\n", $outputBitmapLines);


// Находим последний символ с ненулевым bitmapOffset (исключаем неизвестные глифы в конце)
$lastCharIndex = 0; // По умолчанию начинаем с пробела (индекс 0)
for ($i = 255; $i >= 0; $i--) {
    $glyph = $resultGlyphs[$i];
    // Пропускаем символы, которые ссылаются на пробел (неизвестные глифы)
    if ($glyph['bitmapOffset'] != $spaceBitmapOffset) {
        $lastCharIndex = $i;
        break;
    }
}
$lastCharCode = $lastCharIndex + 0x20; // Код символа для вывода
$glyphsCount = $lastCharIndex + 1; // Количество символов в таблице

fwrite(STDERR, "\nОтфильтровано неизвестных глифов в конце: " . (256 - $glyphsCount) . "\n");
fwrite(STDERR, "Символов в таблице GFXglyph: {$glyphsCount} (0x20-0x" . dechex($lastCharCode) . ")\n");


// Генерируем выходной файл
$output = [];
$output[] = "#pragma once";
$output[] = "";
$output[] = "const uint8_t {$fontName}_bitmaps[] PROGMEM = {";
$output[] = $outputBitmapString;
$output[] = "};";
$output[] = "";

$output[] = "const GFXglyph {$fontName}_glyphs[] PROGMEM = {";
$output[] = "  // bitmapOffset, width, height, xAdvance, xOffset, yOffset";

// Генерируем таблицу только до последнего реального символа
for ($charCode = 0; $charCode <= $lastCharIndex; $charCode++) {
    $glyph = $resultGlyphs[$charCode];
    $actualChar = $charCode + 0x20;
    $charName = '';

    if ($actualChar >= 0x20 && $actualChar < 0x7F) {
        $charName = " // '" . chr($actualChar) . "'";
    } elseif ($actualChar == 0xA8) {
        $charName = " // 'Ё' (U+0401)";
    } elseif ($actualChar == 0xB0) {
        $charName = " // '°' (U+00B0)";
    } elseif ($actualChar == 0xB8) {
        $charName = " // 'ё' (U+0451)";
    } elseif ($actualChar >= 0xC0 && $actualChar <= 0xFF) {
        // Windows-1251 -> Unicode для кириллицы
        if ($actualChar >= 0xC0 && $actualChar <= 0xCF) {
            // А-П: 0xC0-0xCF -> 0x410-0x41F
            $unicode = 0x410 + ($actualChar - 0xC0);
            $charName = " // U+" . strtoupper(sprintf("%04X", $unicode));
        } elseif ($actualChar >= 0xD0 && $actualChar <= 0xDF) {
            // Р-Я: 0xD0-0xDF -> 0x420-0x42F
            $unicode = 0x420 + ($actualChar - 0xD0);
            $charName = " // U+" . strtoupper(sprintf("%04X", $unicode));
        } elseif ($actualChar >= 0xE0 && $actualChar <= 0xEF) {
            // а-п: 0xE0-0xEF -> 0x430-0x43F
            $unicode = 0x430 + ($actualChar - 0xE0);
            $charName = " // U+" . strtoupper(sprintf("%04X", $unicode));
        } elseif ($actualChar >= 0xF0 && $actualChar <= 0xFF) {
            // р-я: 0xF0-0xFF -> 0x440-0x44F
            $unicode = 0x440 + ($actualChar - 0xF0);
            $charName = " // U+" . strtoupper(sprintf("%04X", $unicode));
        }
    } else {
    }
    $actualCharHex = strtoupper(dechex($actualChar));
    $charName = " // 0x{$actualCharHex} - {$actualChar}{$charName}";

    $output[] = sprintf(
        "  { %5d, %3d, %3d, %3d, %4d, %4d },%s",
        $glyph['bitmapOffset'],
        $glyph['width'],
        $glyph['height'],
        $glyph['xAdvance'],
        $glyph['xOffset'],
        $glyph['yOffset'],
        $charName
    );
}

$output[] = "};";
$output[] = "";

$output[] = "const GFXfont {$fontName} PROGMEM = {";
$output[] = "  (uint8_t  *){$fontName}_bitmaps,";
$output[] = "  (GFXglyph *){$fontName}_glyphs,";
$output[] = sprintf("  0x%02X, 0x%02X, %d", 0x20, $lastCharCode, $font['yAdvance']);
$output[] = "};";
$output[] = "";

$result = implode(PHP_EOL, $output);

if (file_put_contents($outputPath, $result) === false) {
    fwrite(STDERR, "Не удалось записать файл: {$outputPath}\n");
    exit(1);
}

echo "Файл успешно конвертирован: {$outputPath}\n";
echo "Диапазон символов: 0x20-0x" . dechex($lastCharCode) . " (Windows-1251)\n";
echo "Размер исходного bitmap: {$font['bitmapSize']} байт\n";
echo "Размер нового bitmap: " . count($resultBitmapBytes) . " байт\n";
