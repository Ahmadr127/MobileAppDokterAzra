import 'package:flutter/material.dart';

class AzraColors {
  static const Color pine = Color(0xFF007774);
  static const Color dark = Color(0xFF094745);
  static const Color mint = Color(0xFFEAF4F0);
  static const Color input = Color(0xFFEDF4F1);
  static const Color surface = Color(0xFFF8FAFB);
  static const Color border = Color(0xFFE6EFEA);
}

class AzraTheme {
  static ThemeData light() {
    return ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(
        seedColor: AzraColors.pine,
        primary: AzraColors.pine,
        secondary: AzraColors.dark,
        surface: AzraColors.surface,
      ),
      scaffoldBackgroundColor: AzraColors.surface,
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: AzraColors.dark,
        elevation: 0,
        scrolledUnderElevation: 1,
        surfaceTintColor: Colors.transparent,
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        elevation: 2,
        shadowColor: Colors.black.withValues(alpha: 0.08),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: AzraColors.border),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: const Color(0xFFF8FAFC),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AzraColors.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AzraColors.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AzraColors.pine, width: 1.5),
        ),
      ),
    );
  }

  static double textScaleFor(String scale) {
    switch (scale) {
      case 'large':
        return 1.12;
      case 'extra_large':
        return 1.24;
      default:
        return 1.0;
    }
  }
}
