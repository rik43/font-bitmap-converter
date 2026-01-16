
## Как сделать новый шрифт (новое, фильтрацией общего файла):
https://lvgl.io/tools/fontconverter
	- Name: roboto_16
	- Size: 16
	- Range: 0x00-0x44F
	- Остальное по умолчанию

Шрифт положить в fonts/{name}/source

Далее использовать font_convert.php

Выодной с-файл в fonts/{name}/


## Конвертация Bitmap

php image_convert.php img/pixil-frame-0.png

выведет С код битмапа







## Depreceted

## Как сделать шрифт из двух range частей (старое, не поддерживается):

Файл шрифта конвертируется в утилите для lvgl а затем перегоняется через этот скрипт в нужный формат GFX Font
https://lvgl.io/tools/fontconverter
	- Name: roboto_32
	- Size: 32
	- Bpp: 1 bit per pixel
	- Output: C file
	- Range: 0x20-0x7F   - файл roboto_32_en.h
	- Range: 0x410-0x44F - файл roboto_32_ru.h
	- сохранить файлы в подпапку fonts

запустить 2 раза (каждый раз прописывать нужные файлы)
php convert.php

прописать оба файла в merge_fonts и запустить
php merge_fonts.php

на выходе будет готовый файл для прошивки.









## Описание конвертации

Кириллица 0x410-0x44F


Пример правильного формата для GFX Font
https://oleddisplay.squix.ch/
    - Library Version: Adafruit GFX Font

```
const uint8_t DejaVu_Serif_16Bitmaps[] PROGMEM = {
	// Bitmap Data:
	0x00, // ' '
	0xDB,0x6D,0xB6,0xC3,0x60, // '!'
	0x94,0xA5,0x20, // '"'
	0x0C,0x80,0x88,0x09,0x87,0xFE,0x11,0x01,0x30,0x13,0x0F,0xFC,0x32,0x02,0x60,0x26,0x00, // '#'
	0x10,0x08,0x1F,0x92,0x69,0x16,0x81,0xE0,0x3C,0x13,0x48,0xB4,0xCF,0x81,0x00,0x80, // '$'
	0x70,0x42,0x21,0x08,0x88,0x22,0x60,0x89,0x01,0xC8,0x00,0x27,0x01,0x22,0x0C,0x88,0x22,0x21,0x08,0x84,0x1C, // '%'
	0x1E,0x00,0x8C,0x02,0x10,0x08,0x00,0x30,0x01,0x21,0xC8,0x42,0x20,0x88,0x81,0x42,0x02,0x06,0x1C,0x0F,0x8E, // '&'
};
const GFXglyph DejaVu_Serif_16Glyphs[] PROGMEM = {
// bitmapOffset, width, height, xAdvance, xOffset, yOffset
	  {     0,   2,   1,   6,    0,   -1 }, // ' '
	  {     1,   3,  12,   7,    2,  -12 }, // '!'
	  {     6,   5,   4,   8,    2,  -12 }, // '"'
	  {     9,  12,  11,  14,    1,  -11 }, // '#'
	  {    26,   9,  14,  11,    1,  -12 }, // '$'
	  {    42,  14,  12,  16,    1,  -12 }, // '%'
	  {    63,  14,  12,  15,    1,  -12 }, // '&'
};
const GFXfont DejaVu_Serif_16 PROGMEM = {
(uint8_t  *)DejaVu_Serif_16Bitmaps,(GFXglyph *)DejaVu_Serif_16Glyphs,0x20, 0x7E, 19};
```


Как преобразовывать:

1) Битмапы:
Код между секциями:
```
/*-----------------
*    BITMAPS
*----------------*/
```

и
```
/*---------------------
*  GLYPH DESCRIPTION
*--------------------*/
```

можно взять как есть и заменить только объявление
```
static LV_ATTRIBUTE_LARGE_CONST const uint8_t glyph_bitmap[]
```

на

```
const uint8_t DejaVu_Serif_16Bitmaps[] PROGMEM
```



2) Описания:
Код между секциями:
```
/*---------------------
*  GLYPH DESCRIPTION
*--------------------*/
```

и
```
/*---------------------
*  CHARACTER MAPPING
*--------------------*/
```

нужно построчно парсить регулярными выражениями.
id = 0 - пропустить.

исходный код:
```
{.bitmap_index = 0, .adv_w = 127, .box_w = 1, .box_h = 1, .ofs_x = 0, .ofs_y = 0},
```

распарсить и превратить в
```
{     0,   2,   1,   6,    0,   -1 },
```



Описание входных и выходных структур Glyph:

Входная:
Struct lv_font_fmt_txt_glyph_dsc_t
    uint32_t 	bitmap_index: 20
    uint32_t 	adv_w:12   // Draw the next glyph after this width. 8.4 format (real_value * 16 is stored).
    uint8_t 	box_w
    uint8_t 	box_h
    int8_t 	ofs_x
    uint8_t 	ofs_y


Adafruit GFX GFXglyph
uint16_t 	bitmapOffset     	Pointer into GFXfont->bitmap.
uint8_t 	width        	Bitmap dimensions in pixels.
uint8_t 	height       	Bitmap dimensions in pixels.
uint8_t 	xAdvance        Distance to advance cursor (x axis)
int8_t 	xOffset         	X dist from cursor pos to UL corner.
int8_t 	yOffset          	Y dist from cursor pos to UL corner.

То есть у полей разные позиции:
- xAdvance = adv_w / 16 (формат 8.4)
- xOffset = ofs_x (без изменений)
- yOffset = ofs_y - box_h (в LVGL ofs_y относительно baseline, в GFX yOffset - расстояние от курсора до UL угла)
- width = box_w, height = box_h (без изменений)


Также нужно распарсить строку
.range_start = 32, .range_length = 32,

