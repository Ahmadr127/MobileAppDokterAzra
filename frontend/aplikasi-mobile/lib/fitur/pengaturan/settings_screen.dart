import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../autentikasi/login_screen.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  late String _fontScale;

  @override
  void initState() {
    super.initState();
    _fontScale = _dataSource.fontScale;
  }

  Future<void> _confirmLogout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Konfirmasi Keluar'),
        content: const Text('Apakah Anda yakin ingin keluar dari Portal DokterAzra?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Tidak')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.dangerText),
            child: const Text('Ya, Keluar'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await _dataSource.logout();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LoginScreen()),
        (route) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final doc = _dataSource.currentDoctor;

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Akun & Profil Dokter'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Kartu Profil Dokter (selaras dengan Web /akun — tanpa Sisa Kuota Cuti)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    const CircleAvatar(
                      radius: 26,
                      backgroundColor: AppColors.mintAccent,
                      child: Icon(Icons.person, size: 28, color: AppColors.primaryPine),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(doc.fullName, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                          const SizedBox(height: 2),
                          Text(doc.specialty, style: const TextStyle(fontSize: 12, color: AppColors.textMuted)),
                          const SizedBox(height: 2),
                          Text('Kode: ${doc.doctorCode}', style: const TextStyle(fontSize: 11, color: AppColors.primaryPine, fontWeight: FontWeight.w600)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 20),

            // Skala Font Aplikasi (selaras dengan Web /akun)
            const Text(
              'SKALA FONT APLIKASI',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                _buildFontOption('Normal', 'normal'),
                const SizedBox(width: 8),
                _buildFontOption('Besar', 'large'),
                const SizedBox(width: 8),
                _buildFontOption('Ekstra Besar', 'extra_large'),
              ],
            ),
            const SizedBox(height: 28),

            // Tombol Keluar dengan Dialog Konfirmasi
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: _confirmLogout,
                icon: const Icon(Icons.logout, color: AppColors.dangerText, size: 18),
                label: const Text('Keluar dari Akun', style: TextStyle(color: AppColors.dangerText, fontWeight: FontWeight.bold)),
                style: OutlinedButton.styleFrom(
                  side: const BorderSide(color: AppColors.dangerText),
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFontOption(String label, String value) {
    final isSelected = _fontScale == value;
    return Expanded(
      child: InkWell(
        onTap: () {
          setState(() {
            _fontScale = value;
            _dataSource.fontScale = value;
          });
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Skala font diubah ke $label.')),
          );
        },
        borderRadius: BorderRadius.circular(10),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: isSelected ? AppColors.mintAccent : Colors.white,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color: isSelected ? AppColors.primaryPine : AppColors.cardBorder,
            ),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
              color: isSelected ? AppColors.primaryPine : AppColors.textDark,
            ),
          ),
        ),
      ),
    );
  }
}
