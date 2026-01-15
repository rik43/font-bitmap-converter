<?php

/**
 * Скрипт для конвертации (из lvgl) и объединения двух файлов формата GFX Font в один.
 *
 * font1.h - файл с латиницей/спецсимволами/цифрами (utf-8: 0x20-0x7E)
 * font2.h - файл с кириллицей (utf-8: 0x410-0x44F)
 * output.h - выходной файл (с кодами в кодировке windows-1251)
 * fontName - имя шрифта
 */

$fontName =     "roboto_16";

$font1Path =    "fonts/roboto/source/{$fontName}_en.h";
$font2Path =    "fonts/roboto/source/{$fontName}_ru.h";
$outputPath =   "fonts/roboto/{$fontName}.h";

// Функция для парсинга GFX Font файла
function parseGFXFont($filePath) {
    $content = file_get_contents($filePath);
    if ($content === false) {
        fwrite(STDERR, "Не удалось прочитать файл: {$filePath}\n");
        exit(1);
    }

    // Парсим bitmaps
    if (!preg_match('/const\s+uint8_t\s+(\w+)_Bitmaps\[\]\s+PROGMEM\s*=\s*\{(.*?)\};/s', $content, $bmMatch)) {
        fwrite(STDERR, "Не найден блок Bitmaps в файле: {$filePath}\n");
        exit(1);
    }
    $bitmapName = $bmMatch[1];
    $bitmapBody = trim($bmMatch[2]);

    // Парсим Unicode коды из комментариев в bitmap
    // Ищем комментарии вида /* U+XXXX "символ" */
    preg_match_all('/\/\*\s*U\+([0-9A-Fa-f]{4})\s*"[^"]*"\s*\*\//', $bitmapBody, $unicodeComments, PREG_OFFSET_CAPTURE);
    $unicodeMap = [];
    $lastOffset = 0;
    $glyphIndex = 0;

    // Подсчитываем размер bitmap в байтах и создаем маппинг Unicode -> glyph index
    $cleanBitmap = preg_replace('/\/\*.*?\*\//s', '', $bitmapBody);
    $cleanBitmap = preg_replace('/\s+/', '', $cleanBitmap);
    $hexValues = preg_split('/,/', $cleanBitmap, -1, PREG_SPLIT_NO_EMPTY);

    $bitmapSize = 0;
    $currentGlyphStart = 0;
    $bitmapPos = 0;

    // Проходим по bitmap и находим начало каждого glyph по комментариям
    foreach ($unicodeComments[0] as $idx => $commentMatch) {
        $unicode = hexdec($unicodeComments[1][$idx][0]);
        // Подсчитываем байты до этого комментария
        $commentPos = $commentMatch[1];
        $beforeComment = substr($bitmapBody, 0, $commentPos);
        $beforeClean = preg_replace('/\/\*.*?\*\//s', '', $beforeComment);
        $beforeClean = preg_replace('/\s+/', '', $beforeClean);
        $bytesBefore = preg_split('/,/', $beforeClean, -1, PREG_SPLIT_NO_EMPTY);
        $unicodeMap[$unicode] = count(array_filter($bytesBefore, function($v) {
            return preg_match('/^0x[0-9A-Fa-f]+$/', trim($v));
        }));
    }

    // Подсчитываем общий размер bitmap
    foreach ($hexValues as $val) {
        $val = trim($val);
        if (preg_match('/^0x[0-9A-Fa-f]+$/', $val)) {
            $bitmapSize++;
        }
    }

    // Парсим glyphs - ищем блок между const GFXglyph ... = { и };
    if (!preg_match('/const\s+GFXglyph\s+(\w+)_Glyphs\[\]\s+PROGMEM\s*=\s*\{/s', $content, $glyphStartMatch, PREG_OFFSET_CAPTURE)) {
        fwrite(STDERR, "Не найден блок Glyphs в файле: {$filePath}\n");
        exit(1);
    }
    $glyphName = $glyphStartMatch[1][0];
    $startPos = $glyphStartMatch[0][1] + strlen($glyphStartMatch[0][0]);

    // Находим закрывающую скобку с точкой с запятой
    $braceCount = 1;
    $pos = $startPos;
    $endPos = -1;
    while ($pos < strlen($content) && $braceCount > 0) {
        if ($content[$pos] === '{') $braceCount++;
        if ($content[$pos] === '}') {
            $braceCount--;
            if ($braceCount === 0 && $pos + 1 < strlen($content) && $content[$pos + 1] === ';') {
                $endPos = $pos;
                break;
            }
        }
        $pos++;
    }

    if ($endPos === -1) {
        fwrite(STDERR, "Не найдена закрывающая скобка для Glyphs в файле: {$filePath}\n");
        exit(1);
    }

    $glyphBlock = substr($content, $startPos, $endPos - $startPos);

    // Парсим каждую строку glyph (игнорируя комментарии)
    $cleanGlyphBlock = preg_replace('/\/\/.*$/m', '', $glyphBlock);
    preg_match_all('/\{\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*([-]?\d+)\s*,\s*([-]?\d+)\s*\}/', $cleanGlyphBlock, $glyphMatches, PREG_SET_ORDER);

    $glyphs = [];
    foreach ($glyphMatches as $match) {
        $glyphs[] = [
            'bitmapOffset' => (int)$match[1],
            'width' => (int)$match[2],
            'height' => (int)$match[3],
            'xAdvance' => (int)$match[4],
            'xOffset' => (int)$match[5],
            'yOffset' => (int)$match[6],
        ];
    }

    // Логирование для отладки
    fwrite(STDERR, "Файл: {$filePath}\n");
    fwrite(STDERR, "  Найдено glyphs: " . count($glyphs) . "\n");
    if (count($glyphs) > 0) {
        fwrite(STDERR, "  Первый glyph: " . json_encode($glyphs[0]) . "\n");
        fwrite(STDERR, "  Последний glyph: " . json_encode($glyphs[count($glyphs) - 1]) . "\n");
    }

    // Парсим диапазон символов из блока const GFXfont
    // Находим позицию блока const GFXfont
    if (preg_match('/const\s+GFXfont\s+\w+\s+PROGMEM\s*=\s*\{/s', $content, $fontMatch, PREG_OFFSET_CAPTURE)) {
        $fontStart = $fontMatch[0][1] + strlen($fontMatch[0][0]);
        // Находим закрывающую скобку с точкой с запятой
        $braceCount = 1;
        $pos = $fontStart;
        $fontEnd = -1;
        while ($pos < strlen($content) && $braceCount > 0) {
            if ($content[$pos] === '{') $braceCount++;
            if ($content[$pos] === '}') {
                $braceCount--;
                if ($braceCount === 0 && $pos + 1 < strlen($content) && $content[$pos + 1] === ';') {
                    $fontEnd = $pos;
                    break;
                }
            }
            $pos++;
        }

        if ($fontEnd !== -1) {
            $fontBlock = substr($content, $fontStart, $fontEnd - $fontStart);
            // Ищем последнюю строку с 0x значениями
            if (preg_match('/0x([0-9A-Fa-f]+)\s*,\s*0x([0-9A-Fa-f]+)\s*,\s*(\d+)/', $fontBlock, $rangeMatch)) {
                $firstChar = hexdec($rangeMatch[1]);
                $lastChar = hexdec($rangeMatch[2]);
                $yAdvance = (int)$rangeMatch[3];
                fwrite(STDERR, "  Найден диапазон в GFXfont: 0x" . dechex($firstChar) . "-0x" . dechex($lastChar) . ", yAdvance: {$yAdvance}\n");
            } else {
                $firstChar = 0x20;
                $lastChar = 0x7E;
                $yAdvance = 0;
                fwrite(STDERR, "  Диапазон не найден в блоке GFXfont, используется по умолчанию: 0x20-0x7E\n");
            }
        } else {
            $firstChar = 0x20;
            $lastChar = 0x7E;
            $yAdvance = 0;
            fwrite(STDERR, "  Блок GFXfont не закрыт корректно, используется по умолчанию: 0x20-0x7E\n");
        }
    } else {
        $firstChar = 0x20;
        $lastChar = 0x7E;
        $yAdvance = 0;
        fwrite(STDERR, "  Блок const GFXfont не найден, используется по умолчанию: 0x20-0x7E\n");
    }

    return [
        'bitmapName' => $bitmapName,
        'bitmapBody' => $bitmapBody,
        'bitmapSize' => $bitmapSize,
        'glyphName' => $glyphName,
        'glyphs' => $glyphs,
        'firstChar' => $firstChar,
        'lastChar' => $lastChar,
        'yAdvance' => $yAdvance,
        'unicodeMap' => $unicodeMap, // Маппинг Unicode -> bitmapOffset
    ];
}

// Парсим оба файла
$font1 = parseGFXFont($font1Path);
$font2 = parseGFXFont($font2Path);

// Создаем маппинг Unicode -> Windows-1251 для кириллицы
// Unicode 0x410-0x44F -> Windows-1251 0xC0-0xFF (без ё и Ё)
function unicodeToWindows1251($unicode) {
    // Пропускаем ё (0x401) и Ё (0x451)
    if ($unicode == 0x401) return null; // Ё
    if ($unicode == 0x451) return null; // ё

    // А-Я: 0x410-0x42F -> 0xC0-0xDF
    if ($unicode >= 0x410 && $unicode <= 0x42F) {
        return 0xC0 + ($unicode - 0x410);
    }
    // а-п: 0x430-0x43F -> 0xE0-0xEF
    if ($unicode >= 0x430 && $unicode <= 0x43F) {
        return 0xE0 + ($unicode - 0x430);
    }
    // р-я: 0x440-0x44F -> 0xF0-0xFF
    if ($unicode >= 0x440 && $unicode <= 0x44F) {
        return 0xF0 + ($unicode - 0x440);
    }

    return null;
}

// Создаем массив для результирующих glyphs
// Диапазон: 0x20-0xFF (256 символов)
$resultGlyphs = array_fill(0, 256, null);
$spaceGlyph = null;

// Обрабатываем первый файл (латиница 0x20-0x7E)
fwrite(STDERR, "\nОбработка первого файла:\n");
fwrite(STDERR, "  Диапазон: 0x" . dechex($font1['firstChar']) . "-0x" . dechex($font1['lastChar']) . "\n");
fwrite(STDERR, "  Количество glyphs: " . count($font1['glyphs']) . "\n");

$font1CharIndex = 0;
$mappedCount1 = 0;
for ($char = $font1['firstChar']; $char <= $font1['lastChar'] && $font1CharIndex < count($font1['glyphs']); $char++) {
    if ($char >= 0x20 && $char <= 0x7E) {
        $resultGlyphs[$char - 0x20] = $font1['glyphs'][$font1CharIndex];
        $mappedCount1++;
        if ($char == 0x20 && $spaceGlyph === null) {
            $spaceGlyph = $font1['glyphs'][$font1CharIndex];
            fwrite(STDERR, "  Пробел найден: " . json_encode($spaceGlyph) . "\n");
        }
    }
    $font1CharIndex++;
}
fwrite(STDERR, "  Сопоставлено символов: {$mappedCount1}\n");

// Обрабатываем второй файл (кириллица 0x410-0x44F)
fwrite(STDERR, "\nОбработка второго файла:\n");
fwrite(STDERR, "  Диапазон: 0x" . dechex($font2['firstChar']) . "-0x" . dechex($font2['lastChar']) . "\n");
fwrite(STDERR, "  Количество glyphs: " . count($font2['glyphs']) . "\n");
fwrite(STDERR, "  Размер первого bitmap для смещения: {$font1['bitmapSize']}\n");

// Используем последовательный порядок glyphs (они идут в порядке Unicode)
$font2CharIndex = 0;
$mappedCount2 = 0;
for ($unicode = $font2['firstChar']; $unicode <= $font2['lastChar'] && $font2CharIndex < count($font2['glyphs']); $unicode++) {
    $win1251 = unicodeToWindows1251($unicode);
    if ($win1251 !== null && $win1251 >= 0xC0 && $win1251 <= 0xFF) {
        // Пересчитываем bitmapOffset (прибавляем размер первого bitmap)
        $glyph = $font2['glyphs'][$font2CharIndex];
        $oldOffset = $glyph['bitmapOffset'];
        $glyph['bitmapOffset'] += $font1['bitmapSize'];

        $resultGlyphs[$win1251 - 0x20] = $glyph;
        $mappedCount2++;

        if ($mappedCount2 <= 3) {
            fwrite(STDERR, "  U+0x" . strtoupper(dechex($unicode)) . " -> 0x" . dechex($win1251) . ": offset {$oldOffset} -> {$glyph['bitmapOffset']}\n");
        }
    }
    // Всегда увеличиваем индекс (даже для пропущенных ё/Ё)
    $font2CharIndex++;
}
fwrite(STDERR, "  Сопоставлено символов: {$mappedCount2}\n");

// Заполняем пробелами все пустые позиции
if ($spaceGlyph === null) {
    // Если пробел не найден, создаем минимальный
    $spaceGlyph = [
        'bitmapOffset' => 0,
        'width' => 1,
        'height' => 1,
        'xAdvance' => 4,
        'xOffset' => 0,
        'yOffset' => -1,
    ];
    fwrite(STDERR, "\nПробел не найден, создан минимальный\n");
}

$filledCount = 0;
for ($i = 0; $i < 256; $i++) {
    if ($resultGlyphs[$i] === null) {
        $resultGlyphs[$i] = $spaceGlyph;
        $filledCount++;
    }
}
fwrite(STDERR, "\nЗаполнено пробелами: {$filledCount} позиций\n");
fwrite(STDERR, "Всего glyphs в результате: " . count($resultGlyphs) . "\n");

// Объединяем bitmaps
$mergedBitmaps = $font1['bitmapBody'];
if (trim($font2['bitmapBody']) !== '') {
    $mergedBitmaps .= ",\n" . $font2['bitmapBody'];
}

// Генерируем выходной файл
$output = [];
$output[] = "const uint8_t {$fontName}_Bitmaps[] PROGMEM = {";
$output[] = $mergedBitmaps;
$output[] = "};";
$output[] = "";
$output[] = "const GFXglyph {$fontName}_Glyphs[] PROGMEM = {";
$output[] = "  // bitmapOffset, width, height, xAdvance, xOffset, yOffset";

foreach ($resultGlyphs as $charCode => $glyph) {
    $actualChar = $charCode + 0x20;
    $charName = '';
    if ($actualChar >= 0x20 && $actualChar < 0x7F) {
        $charName = " // '" . chr($actualChar) . "'";
    } elseif ($actualChar >= 0xC0 && $actualChar <= 0xFF) {
        // Windows-1251 -> Unicode для кириллицы
        if ($actualChar >= 0xC0 && $actualChar <= 0xDF) {
            $unicode = 0x410 + ($actualChar - 0xC0);
        } elseif ($actualChar >= 0xE0 && $actualChar <= 0xEF) {
            $unicode = 0x430 + ($actualChar - 0xE0);
        } elseif ($actualChar >= 0xF0 && $actualChar <= 0xFF) {
            $unicode = 0x440 + ($actualChar - 0xF0);
        }
        if (isset($unicode)) {
            $charName = " // U+" . strtoupper(sprintf("%04X", $unicode));
        }
    }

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
$output[] = "  (uint8_t  *){$fontName}_Bitmaps,";
$output[] = "  (GFXglyph *){$fontName}_Glyphs,";
$output[] = sprintf("  0x%02X, 0x%02X, %d", 0x20, 0xFF, max($font1['yAdvance'], $font2['yAdvance']));
$output[] = "};";
$output[] = "";

$result = implode(PHP_EOL, $output);

if (file_put_contents($outputPath, $result) === false) {
    fwrite(STDERR, "Не удалось записать файл: {$outputPath}\n");
    exit(1);
}

echo "Файлы успешно объединены: {$outputPath}\n";
echo "Диапазон символов: 0x20-0xFF\n";
echo "Размер первого bitmap: {$font1['bitmapSize']} байт\n";
echo "Размер второго bitmap: {$font2['bitmapSize']} байт\n";

