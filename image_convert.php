<?php

if ($argc < 2) {
    die("Использование: php " . $argv[0] . " image.png [имя_массива]\n");
}

$input_file = $argv[1];
$array_name = $argv[2] ?? 'icon';

if (!file_exists($input_file)) {
    die("Файл не найден: $input_file\n");
}

$img = imagecreatefrompng($input_file);
if (!$img) {
    die("Не удалось открыть изображение\n");
}

$width  = imagesx($img);
$height = imagesy($img);

echo "// $width × $height monochrome image\n";
echo "const unsigned char {$array_name}[] = \n{\n";

// Обрабатываем по строкам
for ($y = 0; $y < $height; $y++) {
    $bytes = [];
    $current_byte = 0;
    $bit_count = 0;

    for ($x = 0; $x < $width; $x++) {
        // Берём цвет пикселя с учётом альфа-канала
        $rgba = imagecolorat($img, $x, $y);
        $a = ($rgba >> 24) & 0x7F; // альфа-канал (0 = непрозрачный, 127 = прозрачный)
        $r = ($rgba >> 16) & 0xFF;
        $g = ($rgba >> 8)  & 0xFF;
        $b = $rgba         & 0xFF;

        // Если пиксель прозрачный, считаем его белым (0)
        if ($a > 64) {
            $current_byte = ($current_byte << 1) | 0;
        } else {
            // Преобразование в ч/б: тёмный пиксель = 1, светлый = 0
            // Используем среднюю яркость (0-255)
            $brightness = ($r + $g + $b) / 3;
            // Порог: пиксели темнее 127 считаем черными (1), светлее - белыми (0)
            $is_black = $brightness < 128;
            $current_byte = ($current_byte << 1) | ($is_black ? 1 : 0);
        }
        $bit_count++;

        if ($bit_count === 8 || $x === $width - 1) {
            // Дополняем нули справа, если строка закончилась не на байте
            if ($bit_count < 8) {
                $current_byte <<= (8 - $bit_count);
            }
            $bytes[] = $current_byte;
            $current_byte = 0;
            $bit_count = 0;
        }
    }

    // Формируем визуализацию всей строки для комментария
    $row_comment = "";
    foreach ($bytes as $byte) {
        for ($bit = 7; $bit >= 0; $bit--) {
            $bit_value = ($byte >> $bit) & 1;
            $row_comment .= $bit_value ? "#" : " ";
            // Останавливаемся, если достигли ширины изображения
            if (strlen($row_comment) >= $width) {
                break;
            }
        }
        if (strlen($row_comment) >= $width) {
            break;
        }
    }
    // Обрезаем до ширины изображения
    $row_comment = substr($row_comment, 0, $width);

    // Формируем строку с байтами
    $byte_strings = [];
    foreach ($bytes as $i => $byte) {
        $bin = sprintf("0b%08b", $byte);
        $byte_strings[] = $bin;
    }

    // Выводим все байты строки в одной строке с общим комментарием
    echo "    " . implode(", ", $byte_strings) . ", // " . $row_comment . "\n";
}

echo "};\n";

echo "\n// Размер массива: " . ($width * $height + 7) / 8 . " байт\n";
