import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';
import '../../models/app_models.dart';

class LoginScreen extends StatefulWidget {
  final ApiClient api;
  final void Function(UserProfile user) onLoginSuccess;

  const LoginScreen({
    super.key,
    required this.api,
    required this.onLoginSuccess,
  });

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _usernameCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _obscurePassword = true;
  bool _loading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _usernameCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || _loading) return;
    setState(() {
      _loading = true;
      _errorMessage = null;
    });
    try {
      final res = await widget.api.post('/auth/login', body: {
        'username': _usernameCtrl.text.trim(),
        'password': _passwordCtrl.text,
      });
      final token = res['token']?.toString() ?? '';
      final userMap = res['user'] as Map<String, dynamic>;
      await widget.api.setToken(token);
      if (!mounted) return;
      widget.onLoginSuccess(UserProfile.fromJson(userMap));
    } catch (e) {
      if (!mounted) return;
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _editServerUrl() async {
    final ctrl = TextEditingController(text: widget.api.baseUrl);
    final saved = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Alamat Server API', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: TextField(
          controller: ctrl,
          decoration: const InputDecoration(
            hintText: 'http://10.0.2.2:8000/api/v1',
            labelText: 'Base URL API',
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.pop(ctx, ctrl.text), child: const Text('Simpan')),
        ],
      ),
    );
    if (saved != null && saved.trim().isNotEmpty) {
      await widget.api.setBaseUrl(saved);
      if (mounted) {
        showAzraSnack(context, 'Server API diatur ke ${widget.api.baseUrl}');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: AzraCard(
                padding: const EdgeInsets.all(28),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: Image.asset('assets/images/logo.png', width: 64, height: 64, fit: BoxFit.contain),
                      ),
                      const SizedBox(height: 16),
                      const Text(
                        'Masuk Portal DokterAzra',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 21,
                          fontWeight: FontWeight.w800,
                          color: AzraColors.dark,
                        ),
                      ),
                      const SizedBox(height: 4),
                      const Text(
                        'Gunakan Username dan Kata Sandi RS Azra Anda',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 20),
                      if (_errorMessage != null) ...[
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFFF1F2),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFFECDD3)),
                          ),
                          child: Text(
                            _errorMessage!,
                            style: const TextStyle(fontSize: 12, color: Color(0xFF9F1239), fontWeight: FontWeight.w600),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],
                      const Text('Username', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155))),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _usernameCtrl,
                        textInputAction: TextInputAction.next,
                        decoration: InputDecoration(
                          hintText: 'Masukkan Username Anda',
                          filled: true,
                          fillColor: AzraColors.input,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                          enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                          focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AzraColors.pine, width: 1.8)),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty) ? 'Username wajib diisi.' : null,
                      ),
                      const SizedBox(height: 14),
                      const Text('Kata Sandi', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155))),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _passwordCtrl,
                        obscureText: _obscurePassword,
                        onFieldSubmitted: (_) => _submit(),
                        decoration: InputDecoration(
                          hintText: 'Masukkan kata sandi Anda',
                          filled: true,
                          fillColor: AzraColors.input,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                          enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                          focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AzraColors.pine, width: 1.8)),
                          suffixIcon: IconButton(
                            icon: Icon(_obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined, size: 19, color: const Color(0xFF94A3B8)),
                            onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                          ),
                        ),
                        validator: (v) => (v == null || v.isEmpty) ? 'Kata sandi wajib diisi.' : null,
                      ),
                      const SizedBox(height: 20),
                      AzraLoadingButton(
                        label: 'Masuk',
                        loading: _loading,
                        icon: Icons.arrow_forward_rounded,
                        onPressed: _submit,
                      ),
                      const SizedBox(height: 10),
                      TextButton.icon(
                        onPressed: _editServerUrl,
                        icon: const Icon(Icons.settings_ethernet, size: 14),
                        label: const Text('Pengaturan URL Server', style: TextStyle(fontSize: 11)),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
