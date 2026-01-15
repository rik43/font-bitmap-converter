// Пример использования функции конвертации UTF-8 в Windows-1251
// Подключите utf8_to_win1251.h в вашем проекте

#include "utf8_to_win1251.h"

void setup() {
  Serial.begin(9600);
  delay(1000);
  
  // Пример 1: Использование с буфером
  const char* utf8_text = "Привет, мир!";
  char win1251_buffer[100];
  
  int len = utf8_to_win1251(utf8_text, win1251_buffer, sizeof(win1251_buffer));
  
  if (len >= 0) {
    Serial.print("UTF-8: ");
    Serial.println(utf8_text);
    Serial.print("Windows-1251 (длина: ");
    Serial.print(len);
    Serial.println(" байт)");
    
    // Вывод байтов в hex для проверки
    Serial.print("Байты: ");
    for (int i = 0; i < len; i++) {
      if (win1251_buffer[i] < 0x10) Serial.print("0");
      Serial.print((unsigned char)win1251_buffer[i], HEX);
      Serial.print(" ");
    }
    Serial.println();
  }
  
  // Пример 2: Использование с String
  String utf8_string = "Тест: АБВГД abc";
  String win1251_string = utf8_to_win1251_string(utf8_string);
  
  Serial.print("UTF-8 String: ");
  Serial.println(utf8_string);
  Serial.print("Windows-1251 String: ");
  Serial.println(win1251_string);
  
  // Пример 3: Специальные символы
  const char* special = "Ёё";
  char special_buffer[10];
  utf8_to_win1251(special, special_buffer, sizeof(special_buffer));
  Serial.print("Ёё в Windows-1251: ");
  for (int i = 0; special_buffer[i] != '\0'; i++) {
    if (special_buffer[i] < 0x10) Serial.print("0");
    Serial.print((unsigned char)special_buffer[i], HEX);
    Serial.print(" ");
  }
  Serial.println();
}

void loop() {
  // Пустой цикл
}

