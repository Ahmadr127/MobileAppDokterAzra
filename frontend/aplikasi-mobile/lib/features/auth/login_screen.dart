import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../main_navigation_shell.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final TextEditingController _nipController = TextEditingController(text: '198504122010121001');
  final TextEditingController _passController = TextEditingController(text: 'password123');
  bool _obscureText = true;

  void _handleLogin() {
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const MainNavigationShell()),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              const SizedBox(height: 24),
              // App Logo
              Container(
                width: 70,
                height: 70,
                decoration: BoxDecoration(
                  color: AppColors.mintAccent,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Center(
                  child: Stack(
                    alignment: Alignment.center,
                    children: [
                      Icon(Icons.add, size: 44, color: AppColors.primaryPine),
                      const Text(
                        'da',
                        style: TextStyle(
                          color: AppColors.darkPine,
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),
              const Text(
                'Masuk Portal Dokter',
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppColors.darkPine,
                ),
              ),
              const SizedBox(height: 6),
              const Text(
                'Gunakan NIP/Email terdaftar di RS Azra',
                style: TextStyle(
                  fontSize: 13,
                  color: AppColors.textMuted,
                ),
              ),
              const SizedBox(height: 32),

              // NIP Input
              Align(
                alignment: Alignment.centerLeft,
                child: Text(
                  'NIP atau Surel',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: AppColors.textDark,
                  ),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _nipController,
                decoration: const InputDecoration(
                  prefixIcon: Icon(Icons.person_outline, color: AppColors.primaryPine),
                  hintText: 'Contoh: 198504122010121001',
                ),
              ),
              const SizedBox(height: 18),

              // Password Input
              Align(
                alignment: Alignment.centerLeft,
                child: Text(
                  'Kata Sandi',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: AppColors.textDark,
                  ),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _passController,
                obscureText: _obscureText,
                decoration: InputDecoration(
                  prefixIcon: const Icon(Icons.lock_outline, color: AppColors.primaryPine),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureText ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                      color: AppColors.textMuted,
                    ),
                    onPressed: () => setState(() => _obscureText = !_obscureText),
                  ),
                  hintText: 'Masukkan kata sandi Anda',
                ),
              ),
              const SizedBox(height: 24),

              // Login Button
              ElevatedButton(
                onPressed: _handleLogin,
                child: const Text('Masuk'),
              ),
              const SizedBox(height: 32),

              // Demo Doctor Picker
              Row(
                children: [
                  const Expanded(child: Divider()),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    child: Text(
                      'ATAU PILIH DOKTER (DEMO)',
                      style: TextStyle(
                        fontSize: 11,
                        letterSpacing: 0.5,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textMuted,
                      ),
                    ),
                  ),
                  const Expanded(child: Divider()),
                ],
              ),
              const SizedBox(height: 16),

              // Demo Account 1
              Card(
                child: ListTile(
                  leading: CircleAvatar(
                    backgroundColor: AppColors.mintAccent,
                    child: const Text('A', style: TextStyle(color: AppColors.primaryPine, fontWeight: FontWeight.bold)),
                  ),
                  title: const Text('dr. Andi Pratama, Sp.PD', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                  subtitle: const Text('Spesialis Penyakit Dalam', style: TextStyle(fontSize: 12)),
                  trailing: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.mintAccent,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: const Text('Pilih', style: TextStyle(color: AppColors.primaryPine, fontSize: 12, fontWeight: FontWeight.bold)),
                  ),
                  onTap: () {
                    _nipController.text = '198504122010121001';
                    _handleLogin();
                  },
                ),
              ),
              const SizedBox(height: 8),

              // Demo Account 2
              Card(
                child: ListTile(
                  leading: CircleAvatar(
                    backgroundColor: AppColors.mintAccent,
                    child: const Text('R', style: TextStyle(color: AppColors.primaryPine, fontWeight: FontWeight.bold)),
                  ),
                  title: const Text('dr. Riko Kusuma, Sp.A', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                  subtitle: const Text('Spesialis Anak', style: TextStyle(fontSize: 12)),
                  trailing: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.mintAccent,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: const Text('Pilih', style: TextStyle(color: AppColors.primaryPine, fontSize: 12, fontWeight: FontWeight.bold)),
                  ),
                  onTap: () {
                    _nipController.text = '198211052008121004';
                    _handleLogin();
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
