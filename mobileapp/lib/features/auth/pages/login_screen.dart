import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../models/app_models.dart';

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
  final _usernameFocus = FocusNode();
  final _passwordFocus = FocusNode();
  bool _obscurePassword = true;
  bool _loading = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _usernameFocus.addListener(() {
      if (mounted) setState(() {});
    });
    _passwordFocus.addListener(() {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _usernameFocus.dispose();
    _passwordFocus.dispose();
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 448),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(32),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFF1F5F9)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.08),
                      blurRadius: 24,
                      offset: const Offset(0, 10),
                    ),
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.04),
                      blurRadius: 8,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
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
                              fontSize: 22,
                              fontWeight: FontWeight.w700,
                              color: AzraColors.dark,
                            ),
                          ),
                          const SizedBox(height: 4),
                          const Text(
                            'Gunakan Username dan Kata Sandi RS Azra Anda',
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 13.5, color: Color(0xFF64748B)),
                          ),
                          const SizedBox(height: 24),
                          if (_errorMessage != null) ...[
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: const Color(0xFFFFF1F2),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: const Color(0xFFFECDD3)),
                              ),
                              child: Text(
                                _errorMessage!,
                                style: const TextStyle(fontSize: 12, color: Color(0xFF9F1239), fontWeight: FontWeight.w600),
                              ),
                            ),
                            const SizedBox(height: 16),
                          ],
                          const Text('Username', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155))),
                          const SizedBox(height: 4),
                          TextFormField(
                            controller: _usernameCtrl,
                            focusNode: _usernameFocus,
                            textInputAction: TextInputAction.next,
                            style: const TextStyle(fontSize: 14, color: Color(0xFF1E293B)),
                            decoration: InputDecoration(
                              hintText: 'Masukkan Username Anda',
                              hintStyle: const TextStyle(fontSize: 14, color: Color(0xFF94A3B8)),
                              filled: true,
                              fillColor: _usernameFocus.hasFocus ? Colors.white : AzraColors.input,
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                              enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                              focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AzraColors.pine, width: 2)),
                            ),
                            validator: (v) => (v == null || v.trim().isEmpty) ? 'Username wajib diisi.' : null,
                          ),
                          const SizedBox(height: 16),
                          const Text('Kata Sandi', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155))),
                          const SizedBox(height: 4),
                          TextFormField(
                            controller: _passwordCtrl,
                            focusNode: _passwordFocus,
                            obscureText: _obscurePassword,
                            onFieldSubmitted: (_) => _submit(),
                            style: const TextStyle(fontSize: 14, color: Color(0xFF1E293B)),
                            decoration: InputDecoration(
                              hintText: 'Masukkan kata sandi Anda',
                              hintStyle: const TextStyle(fontSize: 14, color: Color(0xFF94A3B8)),
                              filled: true,
                              fillColor: _passwordFocus.hasFocus ? Colors.white : AzraColors.input,
                              contentPadding: const EdgeInsets.fromLTRB(16, 13, 12, 13),
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                              enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                              focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AzraColors.pine, width: 2)),
                              suffixIcon: IconButton(
                                tooltip: 'Tampilkan / Sembunyikan Kata Sandi',
                                icon: Icon(
                                  _obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                                  size: 20,
                                  color: const Color(0xFF94A3B8),
                                ),
                                onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                              ),
                            ),
                            validator: (v) => (v == null || v.isEmpty) ? 'Kata sandi wajib diisi.' : null,
                          ),
                          const SizedBox(height: 20),
                          Container(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(12),
                              boxShadow: _loading
                                  ? null
                                  : [
                                      BoxShadow(
                                        color: AzraColors.pine.withValues(alpha: 0.20),
                                        blurRadius: 10,
                                        offset: const Offset(0, 4),
                                      ),
                                    ],
                            ),
                            child: ElevatedButton(
                              onPressed: _loading ? null : _submit,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AzraColors.pine,
                                foregroundColor: Colors.white,
                                disabledBackgroundColor: const Color(0xFFCBD5E1),
                                elevation: 0,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: _loading
                                  ? const Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        SizedBox(
                                          width: 16,
                                          height: 16,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2.2,
                                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                          ),
                                        ),
                                        SizedBox(width: 8),
                                        Text('Memproses...', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                                      ],
                                    )
                                  : const Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text('Masuk', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                                        SizedBox(width: 8),
                                        Icon(Icons.arrow_forward_rounded, size: 17),
                                      ],
                                    ),
                            ),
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
