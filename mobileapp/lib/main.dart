import 'package:flutter/material.dart';
import 'core/navigation/dokter_shell.dart';
import 'core/network/api_client.dart';
import 'core/services/fcm_service.dart';
import 'core/storage/local_storage.dart';
import 'core/theme/azra_theme.dart';
import 'features/auth/models/app_models.dart';
import 'features/auth/pages/login_screen.dart';
import 'features/auth/pages/splash_screen.dart';
import 'features/auth/services/auth_service.dart';
import 'features/dashboard/pages/dashboard_shell.dart';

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
  final GlobalKey<ScaffoldMessengerState> _messengerKey = GlobalKey<ScaffoldMessengerState>();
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
    await FcmService.initializeFirebase();
    FcmService.listenForegroundMessages((message) {
      final title = message.notification?.title;
      final body = message.notification?.body;
      if (title == null && body == null) return;
      _messengerKey.currentState?.showSnackBar(
        SnackBar(
          behavior: SnackBarBehavior.floating,
          backgroundColor: AzraColors.pine,
          content: Text(
            [?title, ?body].join('\n'),
            style: const TextStyle(color: Colors.white, fontSize: 12),
          ),
        ),
      );
    });
    final savedScale = await LocalStorage.getString('font_scale');
    if (savedScale != null && savedScale.isNotEmpty) {
      _fontScale = savedScale;
    }
    if (_api.hasToken) {
      try {
        final user = await AuthService(_api).fetchCurrentUser();
        await FcmService(_api).registerDeviceToken();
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
  void dispose() {
    FcmService.disposeListeners();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      scaffoldMessengerKey: _messengerKey,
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
      return const SplashScreen();
    }

    if (_user == null) {
      return LoginScreen(
        api: _api,
        onLoginSuccess: (u) async {
          final savedScale = await LocalStorage.getString('font_scale');
          await FcmService(_api).registerDeviceToken();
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
