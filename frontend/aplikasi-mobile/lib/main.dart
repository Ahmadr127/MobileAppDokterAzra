import 'package:flutter/material.dart';
import 'inti/tema/app_theme.dart';
import 'fitur/autentikasi/splash_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const DokterAzraApp());
}

class DokterAzraApp extends StatelessWidget {
  const DokterAzraApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DokterAzra',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      home: const SplashScreen(),
    );
  }
}
