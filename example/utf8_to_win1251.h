#ifndef UTF8_TO_WIN1251_H
#define UTF8_TO_WIN1251_H

#include <Arduino.h>

/**
 * Конвертирует UTF-8 строку в Windows-1251 (только кириллица)
 * @param utf8_str - входная строка в UTF-8
 * @param output - выходной буфер для результата
 * @param output_size - размер выходного буфера
 * @return количество записанных байт, или -1 при ошибке
 */
int utf8_to_win1251(const char* utf8_str, char* output, size_t output_size) {
  if (!utf8_str || !output || output_size == 0) {
    return -1;
  }
  
  size_t out_pos = 0;
  size_t in_pos = 0;
  
  while (utf8_str[in_pos] != '\0' && out_pos < output_size - 1) {
    unsigned char byte1 = (unsigned char)utf8_str[in_pos];
    
    // Обычные ASCII символы (0x00-0x7F) копируем как есть
    if (byte1 < 0x80) {
      output[out_pos++] = utf8_str[in_pos++];
      continue;
    }
    
    // UTF-8 кириллица начинается с 0xD0 или 0xD1
    if (byte1 == 0xD0 || byte1 == 0xD1) {
      if (utf8_str[in_pos + 1] == '\0') {
        // Неполная последовательность
        break;
      }
      
      unsigned char byte2 = (unsigned char)utf8_str[in_pos + 1];
      
      // Проверяем, что второй байт в диапазоне 0x80-0xBF
      if (byte2 < 0x80 || byte2 > 0xBF) {
        // Некорректная UTF-8 последовательность, пропускаем
        in_pos++;
        continue;
      }
      
      // Конвертируем UTF-8 в Unicode код
      uint16_t unicode;
      if (byte1 == 0xD0) {
        unicode = 0x0400 + (byte2 - 0x80);
      } else { // byte1 == 0xD1
        unicode = 0x0500 + (byte2 - 0x80);
      }
      
      // Конвертируем Unicode в Windows-1251
      unsigned char win1251_char = 0;
      
      if (unicode >= 0x0410 && unicode <= 0x044F) {
        // Основной диапазон кириллицы (А-Я, а-я)
        if (unicode <= 0x042F) {
          // Заглавные буквы А-Я (0x0410-0x042F -> 0xC0-0xDF)
          win1251_char = 0xC0 + (unicode - 0x0410);
        } else {
          // Строчные буквы а-я (0x0430-0x044F -> 0xE0-0xFF)
          win1251_char = 0xE0 + (unicode - 0x0430);
        }
      } else if (unicode == 0x0401) {
        // Ё
        win1251_char = 0xA8;
      } else if (unicode == 0x0451) {
        // ё
        win1251_char = 0xB8;
      } else {
        // Символ не поддерживается, заменяем на пробел
        win1251_char = ' ';
      }
      
      output[out_pos++] = win1251_char;
      in_pos += 2;
    } else {
      // Не UTF-8 кириллица, пропускаем байт
      in_pos++;
    }
  }
  
  output[out_pos] = '\0';
  return out_pos;
}

/**
 * Версия функции для Arduino String
 * @param utf8_str - входная строка в UTF-8
 * @return строка в Windows-1251
 */
String utf8_to_win1251_string(const String& utf8_str) {
  size_t len = utf8_str.length() * 2 + 1; // Максимальная длина результата
  char* buffer = (char*)malloc(len);
  
  if (!buffer) {
    return String();
  }
  
  int result_len = utf8_to_win1251(utf8_str.c_str(), buffer, len);
  
  if (result_len < 0) {
    free(buffer);
    return String();
  }
  
  String result = String(buffer);
  free(buffer);
  return result;
}

#endif // UTF8_TO_WIN1251_H

