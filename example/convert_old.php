<?php

$fontName = "roboto_16_ru";

$inputPath = "fonts/{$fontName}.c";
$outputPath = "fonts/{$fontName}.h";

$content = file_get_contents($inputPath);
if ($content === false) {
    fwrite(STDERR, "Не удалось прочитать файл: {$inputPath}\n");
    exit(1);
}

if (!preg_match('/glyph_bitmap\s*\[\]\s*=\s*\{(.*?)\};/s', $content, $bmMatch)) {
    fwrite(STDERR, "Не найден блок glyph_bitmap\n");
    exit(1);
}
$bitmapBody = trim($bmMatch[1]);

if (!preg_match('/glyph_dsc\s*\[\]\s*=\s*\{(.*?)\};/s', $content, $gdMatch)) {
    fwrite(STDERR, "Не найден блок glyph_dsc\n");
    exit(1);
}
$glyphBlock = $gdMatch[1];

preg_match_all(
    '/\{\s*\.bitmap_index\s*=\s*(\d+)\s*,\s*\.adv_w\s*=\s*(\d+)\s*,\s*\.box_w\s*=\s*(\d+)\s*,\s*\.box_h\s*=\s*(\d+)\s*,\s*\.ofs_x\s*=\s*([-]?\d+)\s*,\s*\.ofs_y\s*=\s*([-]?\d+)\s*\}\s*,?/m',
    $glyphBlock,
    $glyphMatches,
    PREG_SET_ORDER
);

if (empty($glyphMatches)) {
    fwrite(STDERR, "Не удалось распарсить glyph_dsc\n");
    exit(1);
}

$glyphLines = [];
foreach ($glyphMatches as $idx => $g) {
    // Пропускаем id 0 (зарезервирован).
    if ($idx === 0) {
        continue;
    }
    [$full, $bitmapIndex, $advW, $boxW, $boxH, $ofsX, $ofsY] = $g;
    $yOffset = -((int) $boxH + (int) $ofsY);
    $glyphLines[] = sprintf(
        "  { %5d, %3d, %3d, %3d, %4d, %4d },",
        (int) $bitmapIndex,
        (int) $boxW,
        (int) $boxH,
        intdiv((int) $advW, 16),
        (int) $ofsX,
        $yOffset
    );
}

if (preg_match('/\.range_start\s*=\s*(\d+)/', $content, $mStart)) {
    $firstChar = (int) $mStart[1];
} else {
    $firstChar = 0x20;
}

if (preg_match('/\.range_length\s*=\s*(\d+)/', $content, $mLen)) {
    $rangeLength = (int) $mLen[1];
    $lastChar = $firstChar + $rangeLength - 1;
} else {
    $lastChar = $firstChar + count($glyphLines) - 1;
}

if (preg_match('/\.line_height\s*=\s*(\d+)/', $content, $mHeight)) {
    $yAdvance = (int) $mHeight[1];
} else {
    $yAdvance = 0;
}

$output = [];
$output[] = "const uint8_t {$fontName}_Bitmaps[] PROGMEM = {";
$output[] = $bitmapBody;
$output[] = "};";
$output[] = "";
$output[] = "const GFXglyph {$fontName}_Glyphs[] PROGMEM = {";
$output[] = "  // bitmapOffset, width, height, xAdvance, xOffset, yOffset";
$output = array_merge($output, $glyphLines);
$output[] = "};";
$output[] = "";
$output[] = "const GFXfont {$fontName} PROGMEM = {";
$output[] = "  (uint8_t  *){$fontName}_Bitmaps,";
$output[] = "  (GFXglyph *){$fontName}_Glyphs,";
$output[] = sprintf("  0x%02X, 0x%02X, %d", $firstChar, $lastChar, $yAdvance);
$output[] = "};";
$output[] = "";

$result = implode(PHP_EOL, $output);

if ($outputPath) {
    if (file_put_contents($outputPath, $result) === false) {
        fwrite(STDERR, "Не удалось записать файл: {$outputPath}\n");
        exit(1);
    }
} else {
    echo $result;
}