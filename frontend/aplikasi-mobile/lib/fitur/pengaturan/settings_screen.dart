import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import '../autentikasi/login_screen.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  late String _selectedScale;
  bool _isSaving = false;

  @override
  void initState() {
    super.initState();
    _selectedScale = _dataSource.fontScale;
  }

  String _getInitial(String fullName) {
    final cleaned = fullName.replaceFirst(RegExp(r'^dr\.?\s*', caseSensitive: false), '').trim();
    if (cleaned.isEmpty) return 'D';
    return cleaned[0].toUpperCase();
  }

  Future<void> _savePreferences() async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Simpan Preferensi Akun',
      message: 'Apakah Anda yakin ingin menyimpan perubahan pengaturan dan preferensi akun ini?',
      confirmText: 'Ya, Simpan',
      cancelText: 'Tidak',
    );
    if (!confirmed) return;

    setState(() => _isSaving = true);
    try {
      await _dataSource.updateFontScale(_selectedScale);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Profil dan pengaturan akun berhasil diperbarui.')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Future<void> _logout() async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Keluar Akun',
      message: 'Apakah Anda yakin ingin keluar dari akun Portal DokterAzra?',
      confirmText: 'Ya, Keluar',
      cancelText: 'Batal',
      isDanger: true,
    );
    if (!confirmed) return;

    await _dataSource.logout();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final doctor = _dataSource.currentDoctor;
    final username = _dataSource.currentUser?.username ?? '-';

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.cardBorder),
          ),
          child: Row(
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: 60,
                    height: 60,
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(colors: [AppColors.darkPine, AppColors.primaryPine]),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      _getInitial(doctor.fullName),
                      style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: Colors.white),
                    ),
                  ),
                  Positioned(
                    bottom: -3,
                    right: -3,
                    child: Container(
                      width: 20,
                      height: 20,
                      decoration: BoxDecoration(
                        color: const Color(0xFF10B981),
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 2),
                      ),
                      child: const Icon(Icons.check, size: 11, color: Colors.white),
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(doctor.fullName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.textDark)),
                    const SizedBox(height: 2),
                    Text(doctor.specialty, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.primaryPine)),
                    const SizedBox(height: 2),
                    Text('NIP: $username • Kode: ${doctor.doctorCode}', style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Skala Font Aplikasi', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  Text('Berlaku di seluruh halaman', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.primaryPine)),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(child: _fontOption('normal', 'Normal', 'Standar 100%')),
                  const SizedBox(width: 8),
                  Expanded(child: _fontOption('large', 'Besar', '+15% Ukuran')),
                  const SizedBox(width: 8),
                  Expanded(child: _fontOption('extra_large', 'Sangat Besar', '+30% Ukuran')),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        ElevatedButton.icon(
          onPressed: _isSaving ? null : _savePreferences,
          icon: _isSaving
              ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
              : const Icon(Icons.check_rounded, size: 18),
          label: const Text('Simpan Perubahan Akun & Preferensi', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: _logout,
          icon: const Icon(Icons.logout_rounded, size: 18),
          label: const Text('Keluar dari Akun Dokter', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.dangerText,
            side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.4)),
            minimumSize: const Size(double.infinity, 46),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
      ],
    );
  }

  Widget _fontOption(String value, String title, String sub) {
    final active = _selectedScale == value;
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () => setState(() => _selectedScale = value),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
        decoration: BoxDecoration(
          color: active ? AppColors.primaryPine : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: active ? AppColors.primaryPine : AppColors.cardBorder),
        ),
        child: Column(
          children: [
            Text(title, textAlign: TextAlign.center, style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: active ? Colors.white : AppColors.textDark)),
            const SizedBox(height: 2),
            Text(sub, textAlign: TextAlign.center, style: TextStyle(fontSize: 10, color: active ? Colors.white.withValues(alpha: 0.85) : AppColors.textMuted)),
          ],
        ),
      ),
    );
  }
}
