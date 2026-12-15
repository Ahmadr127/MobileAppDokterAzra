import 'package:flutter/material.dart';
import 'core/network/api_client.dart';
import 'core/storage/local_storage.dart';
import 'core/theme/azra_theme.dart';
import 'features/auth/login_screen.dart';
import 'features/dashboard/dashboard_shell.dart';
import 'features/dokter/dokter_shell.dart';
import 'models/app_models.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const DokterAzraApp());
}

class DokterAzraApp extends StatefulWidget {
  final ApiClient? apiClient;
  final bool skipAutoRestore;

  const DokterAzraApp({
    super.key,
    this.apiClient,
    this.skipAutoRestore = false,
  });

  @override
  State<DokterAzraApp> createState() => _DokterAzraAppState();
}

class _DokterAzraAppState extends State<DokterAzraApp> {
  late final ApiClient _api;
  bool _bootstrapping = true;
  UserProfile? _user;
  String _fontScale = 'normal';

  @override
  void initState() {
    super.initState();
    _api = widget.apiClient ?? ApiClient();
    _bootstrap();
  }

  Future<void> _bootstrap() async {
    if (widget.skipAutoRestore) {
      if (mounted) setState(() => _bootstrapping = false);
      return;
    }
    await _api.init();
    final savedScale = await LocalStorage.getString('font_scale');
    if (savedScale != null && savedScale.isNotEmpty) {
      _fontScale = savedScale;
    }
    if (_api.hasToken) {
      try {
        final res = await _api.get('/auth/me');
        final userMap = res['user'] as Map<String, dynamic>;
        final user = UserProfile.fromJson(userMap);
        if (mounted) {
          setState(() {
            _user = user;
            if (savedScale == null || savedScale.isEmpty) {
              _fontScale = user.fontScale;
            }
          });
        }
      } catch (_) {
        await _api.clearToken();
      }
    }
    if (mounted) setState(() => _bootstrapping = false);
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DokterAzra',
      debugShowCheckedModeBanner: false,
      theme: AzraTheme.light(),
      builder: (context, child) {
        final mq = MediaQuery.of(context);
        return MediaQuery(
          data: mq.copyWith(textScaler: TextScaler.linear(AzraTheme.textScaleFor(_fontScale))),
          child: child ?? const SizedBox.shrink(),
        );
      },
      home: _buildHome(),
    );
  }

  Widget _buildHome() {
    if (_bootstrapping) {
      return Scaffold(
        body: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Image.asset('assets/images/logo.png', width: 72, height: 72),
              const SizedBox(height: 16),
              const CircularProgressIndicator(color: AzraColors.pine),
            ],
          ),
        ),
      );
    }

    if (_user == null) {
      return LoginScreen(
        api: _api,
        onLoginSuccess: (u) async {
          final savedScale = await LocalStorage.getString('font_scale');
          if (!mounted) return;
          setState(() {
            _user = u;
            _fontScale = (savedScale != null && savedScale.isNotEmpty) ? savedScale : u.fontScale;
          });
        },
      );
    }

    if (_user!.portalType == 'dashboard') {
      return DashboardShell(
        api: _api,
        user: _user!,
        onLogout: () => setState(() {
          _user = null;
          _fontScale = 'normal';
        }),
      );
    }

    return DokterShell(
      api: _api,
      user: _user!,
      fontScale: _fontScale,
      onFontScaleChanged: (scale) {
        LocalStorage.setString('font_scale', scale);
        setState(() => _fontScale = scale);
      },
      onLogout: () => setState(() {
        _user = null;
        _fontScale = 'normal';
      }),
    );
  }
}
