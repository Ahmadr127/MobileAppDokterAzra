import 'package:flutter/material.dart';

/// Normalized route names and navigation helpers for DokterAzra.
class AppRoutes {
  static const String splash = '/';
  static const String login = '/login';
  static const String dokter = '/dokter';
  static const String dashboard = '/dashboard';
  static const String ajukanCuti = '/cuti/ajukan';
  static const String notifikasi = '/notifikasi';

  static Future<T?> push<T>(BuildContext context, Widget page, {String? routeName}) {
    return Navigator.of(context).push<T>(
      MaterialPageRoute<T>(
        settings: routeName != null ? RouteSettings(name: routeName) : null,
        builder: (_) => page,
      ),
    );
  }

  static void pop<T>(BuildContext context, [T? result]) {
    Navigator.of(context).pop<T>(result);
  }
}
