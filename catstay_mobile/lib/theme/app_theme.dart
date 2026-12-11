import 'package:flutter/material.dart';

class AppTheme {
  // Warna utama CatStay
  static const Color background = Color(0xFFFFF7F1);
  static const Color primary = Color(0xFFD77F7F);
  static const Color brown = Color(0xFF8A5D52);
  static const Color peach = Color(0xFFFBE4D9);
  static const Color border = Color(0xFFE5D3CA);
  static const Color white = Colors.white;

  // Tema aplikasi
  static ThemeData lightTheme = ThemeData(
    useMaterial3: true,
    scaffoldBackgroundColor: background,
    colorScheme: ColorScheme.fromSeed(
      seedColor: primary,
      primary: primary,
      surface: background,
    ),
    appBarTheme: const AppBarTheme(
      backgroundColor: background,
      foregroundColor: brown,
      elevation: 0,
    ),
  );
}
