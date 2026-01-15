// ...

#ifndef ROBOTO-32
#define ROBOTO-32 1
#endif

#if ROBOTO-32

/*-----------------
*    BITMAPS
*----------------*/

/*Store the image of the glyphs*/
static LV_ATTRIBUTE_LARGE_CONST const uint8_t glyph_bitmap[] = {
 /* U+0020 " " */
 0x0,

 /* U+0021 "!" */
 0xff, 0xff, 0xff, 0xff, 0xff, 0xff, 0xff, 0xff,
 0x0, 0x6f, 0xf6,

 /* U+0022 "\"" */
 0xe7, 0xe7, 0xe7, 0xe7, 0xe7, 0xe7, 0xe7, 0xc6,

 /* U+0027 "'" */
 0xff, 0xff, 0xff,

 /* U+0028 "(" */
 0x1, 0x81, 0xc1, 0xc1, 0xe1, 0xe0, 0xe0, 0xf0,
 0x70, 0x78, 0x3c, 0x1c, 0x1e, 0xf, 0x7, 0x83,
 0xc1, 0xe0, 0xf0, 0x78, 0x3c, 0x1e, 0xf, 0x3,
 0x81, 0xe0, 0xf0, 0x38, 0x1e, 0x7, 0x3, 0xc0,
 0xf0, 0x38, 0xe, 0x3,

 /* U+0029 ")" */
 0xc0, 0x70, 0x1c, 0xf, 0x3, 0xc0, 0xe0, 0x78,
 0x1c, 0xf, 0x7, 0x83, 0xc0, 0xf0, 0x78, 0x3c,
 0x1e, 0xf, 0x7, 0x83, 0xc1, 0xe0, 0xf0, 0x78,
 0x78, 0x3c, 0x1e, 0xe, 0xf, 0x7, 0x7, 0x83,
 0x83, 0x83, 0x81, 0x80

};


/*---------------------
*  GLYPH DESCRIPTION
*--------------------*/

static const lv_font_fmt_txt_glyph_dsc_t glyph_dsc[] = {
 {.bitmap_index = 0, .adv_w = 0, .box_w = 0, .box_h = 0, .ofs_x = 0, .ofs_y = 0} /* id = 0 reserved */,
 {.bitmap_index = 0, .adv_w = 127, .box_w = 1, .box_h = 1, .ofs_x = 0, .ofs_y = 0},
 {.bitmap_index = 1, .adv_w = 136, .box_w = 4, .box_h = 22, .ofs_x = 2, .ofs_y = 0},
 {.bitmap_index = 12, .adv_w = 164, .box_w = 8, .box_h = 8, .ofs_x = 1, .ofs_y = 15},
 {.bitmap_index = 20, .adv_w = 86, .box_w = 3, .box_h = 8, .ofs_x = 1, .ofs_y = 15},
 {.bitmap_index = 23, .adv_w = 177, .box_w = 9, .box_h = 32, .ofs_x = 2, .ofs_y = -7},
 {.bitmap_index = 59, .adv_w = 179, .box_w = 9, .box_h = 32, .ofs_x = 1, .ofs_y = -7},
 {.bitmap_index = 95, .adv_w = 115, .box_w = 6, .box_h = 9, .ofs_x = 0, .ofs_y = -5},
 {.bitmap_index = 102, .adv_w = 174, .box_w = 8, .box_h = 3, .ofs_x = 1, .ofs_y = 8},
 {.bitmap_index = 6081, .adv_w = 274, .box_w = 15, .box_h = 22, .ofs_x = 1, .ofs_y = 0},
 {.bitmap_index = 6123, .adv_w = 329, .box_w = 16, .box_h = 3, .ofs_x = 2, .ofs_y = 10},
 {.bitmap_index = 6129, .adv_w = 395, .box_w = 21, .box_h = 3, .ofs_x = 2, .ofs_y = 10}
};

/*---------------------
*  CHARACTER MAPPING
*--------------------*/

static const uint8_t glyph_id_ofs_list_0[] = {
 0, 1, 2, 0, 0, 0, 0, 3,
 4, 5, 0, 0, 6, 7, 8, 0,
 9, 10, 11, 12, 13, 14, 15, 16,
 17, 18, 19, 0, 0, 0, 0, 20
};

static const uint16_t unicode_list_3[] = {
 0x0, 0x384
};

static const uint16_t unicode_list_5[] = {
 0x0, 0x1bc2, 0x1bc3
};

/*Collect the unicode lists and glyph_id offsets*/
static const lv_font_fmt_txt_cmap_t cmaps[] =
{
 {
     .range_start = 32, .range_length = 32, .glyph_id_start = 1,
     .unicode_list = NULL, .glyph_id_ofs_list = glyph_id_ofs_list_0, .list_length = 32, .type = LV_FONT_FMT_TXT_CMAP_FORMAT0_FULL
 }
};

/*-----------------
*    KERNING
*----------------*/


/*Pair left and right glyphs for kerning*/
static const uint8_t kern_pair_glyph_ids[] =
{
 3, 3,
 3, 4,
 4, 3,
 4, 4,
 7, 3,
 7, 4,
 9, 3,
 9, 4
};

/* Kerning between the respective left and right glyphs
* 4.4 format which needs to scaled with `kern_scale`*/
static const int8_t kern_pair_values[] =
{
 -20, -20, -20, -20, -53, -53, -53, -53
};

/*Collect the kern pair's data in one place*/
static const lv_font_fmt_txt_kern_pair_t kern_pairs =
{
 .glyph_ids = kern_pair_glyph_ids,
 .values = kern_pair_values,
 .pair_cnt = 8,
 .glyph_ids_size = 0
};

/*--------------------
*  ALL CUSTOM DATA
*--------------------*/

#if LVGL_VERSION_MAJOR == 8
/*Store all the custom data of the font*/
static  lv_font_fmt_txt_glyph_cache_t cache;
#endif

#if LVGL_VERSION_MAJOR >= 8
static const lv_font_fmt_txt_dsc_t font_dsc = {
#else
static lv_font_fmt_txt_dsc_t font_dsc = {
#endif
 .glyph_bitmap = glyph_bitmap,
 .glyph_dsc = glyph_dsc,
 .cmaps = cmaps,
 .kern_dsc = &kern_pairs,
 .kern_scale = 16,
 .cmap_num = 6,
 .bpp = 1,
 .kern_classes = 0,
 .bitmap_format = 0,
#if LVGL_VERSION_MAJOR == 8
 .cache = &cache
#endif

};



/*-----------------
*  PUBLIC FONT
*----------------*/

/*Initialize a public general font descriptor*/
#if LVGL_VERSION_MAJOR >= 8
const lv_font_t roboto-32 = {
#else
lv_font_t roboto-32 = {
#endif
 .get_glyph_dsc = lv_font_get_glyph_dsc_fmt_txt,    /*Function pointer to get glyph's data*/
 .get_glyph_bitmap = lv_font_get_bitmap_fmt_txt,    /*Function pointer to get glyph's bitmap*/
 .line_height = 35,          /*The maximum line height required by the font*/
 .base_line = 7,             /*Baseline measured from the bottom of the line*/
#if !(LVGL_VERSION_MAJOR == 6 && LVGL_VERSION_MINOR == 0)
 .subpx = LV_FONT_SUBPX_NONE,
#endif
#if LV_VERSION_CHECK(7, 4, 0) || LVGL_VERSION_MAJOR >= 8
 .underline_position = -2,
 .underline_thickness = 2,
#endif
 .static_bitmap = 0,
 .dsc = &font_dsc,          /*The custom font data. Will be accessed by `get_glyph_bitmap/dsc` */
#if LV_VERSION_CHECK(8, 2, 0) || LVGL_VERSION_MAJOR >= 9
 .fallback = NULL,
#endif
 .user_data = NULL,
};



#endif /*#if ROBOTO-32*/