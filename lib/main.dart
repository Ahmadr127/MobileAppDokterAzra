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
      return _buildSplashScreen();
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

  Widget _buildSplashScreen() {
    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 448, maxHeight: 680),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(32),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.12),
                      blurRadius: 32,
                      offset: const Offset(0, 16),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const SizedBox.shrink(),
                    Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          margin: const EdgeInsets.only(bottom: 24),
                          decoration: BoxDecoration(
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.08),
                                blurRadius: 12,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          ),
                          child: Image.asset('assets/images/logo.png', width: 96, height: 96, fit: BoxFit.contain),
                        ),
                        const Text(
                          'DokterAzra',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 30,
                            fontWeight: FontWeight.w800,
                            color: AzraColors.dark,
                            letterSpacing: -0.5,
                          ),
                        ),
                        const SizedBox(height: 8),
                        const SizedBox(
                          width: 260,
                          child: Text(
                            'Portal Mobile Dokter RS Azra Bogor',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w500,
                              color: Color(0xFF64748B),
                              height: 1.5,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.2,
                                color: AzraColors.pine,
                              ),
                            ),
                            SizedBox(width: 8),
                            Text(
                              'Memuat ekosistem dokter...',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                                color: AzraColors.pine,
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: 16),
                        Text(
                          'Versi 1.0.0',
                          style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
