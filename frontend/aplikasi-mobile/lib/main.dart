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
    return ValueListenableBuilder<double>(
      valueListenable: appFontScaleNotifier,
      builder: (context, scale, _) {
        return MaterialApp(
          title: 'DokterAzra',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.lightTheme,
          builder: (context, child) {
            return MediaQuery(
              data: MediaQuery.of(context).copyWith(
                textScaler: TextScaler.linear(scale),
              ),
              child: child ?? const SizedBox.shrink(),
            );
          },
          home: const SplashScreen(),
        );
      },
    );
  }
}
