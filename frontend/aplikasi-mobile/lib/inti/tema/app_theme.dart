import 'package:flutter/material.dart';

final ValueNotifier<double> appFontScaleNotifier = ValueNotifier<double>(1.0);

void applyAppFontScale(String scale) {
  switch (scale) {
    case 'large':
      appFontScaleNotifier.value = 1.15;
      break;
    case 'extra_large':
      appFontScaleNotifier.value = 1.30;
      break;
    default:
      appFontScaleNotifier.value = 1.0;
  }
}

class AppColors {
  static const Color primaryPine = Color(0xFF0B5A47);
  static const Color darkPine = Color(0xFF074033);
  static const Color mintAccent = Color(0xFFEAF4F0);
  static const Color lightSurface = Color(0xFFF8FAFB);
  static const Color cardBorder = Color(0xFFE2E8F0);
  static const Color inputBg = Color(0xFFF8FAFC);

  static const Color successBg = Color(0xFFECFDF5);
  static const Color successText = Color(0xFF047857);

  static const Color pendingBg = Color(0xFFFEF3C7);
  static const Color pendingText = Color(0xFFB45309);

  static const Color blueBg = Color(0xFFDBEAFE);
  static const Color blueText = Color(0xFF1D4ED8);

  static const Color dangerBg = Color(0xFFFEE2E2);
  static const Color dangerText = Color(0xFFDC2626);

  static const Color textDark = Color(0xFF1E293B);
  static const Color textMuted = Color(0xFF64748B);
}

class AppTheme {
  static ThemeData get lightTheme {
    return ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.primaryPine,
        primary: AppColors.primaryPine,
        secondary: AppColors.darkPine,
        surface: AppColors.lightSurface,
      ),
      scaffoldBackgroundColor: AppColors.lightSurface,
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: AppColors.textDark,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(
          color: AppColors.textDark,
          fontSize: 16,
          fontWeight: FontWeight.bold,
        ),
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: AppColors.cardBorder, width: 1),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primaryPine,
          foregroundColor: Colors.white,
          minimumSize: const Size(double.infinity, 46),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          textStyle: const TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.inputBg,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppColors.cardBorder),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppColors.cardBorder),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppColors.primaryPine, width: 1.5),
        ),
        hintStyle: const TextStyle(color: AppColors.textMuted, fontSize: 13),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      ),
    );
  }
}
