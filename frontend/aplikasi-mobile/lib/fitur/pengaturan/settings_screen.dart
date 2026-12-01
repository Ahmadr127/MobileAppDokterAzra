import 'package:flutter/material.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/data/app_data_source.dart';
import '../autentikasi/login_screen.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final AppDataSource _dataSource = AppDataSource();

  bool _isDarkMode = false;
  late String _fontScale;
  late bool _soundEnabled;
  late int _reminderLead;
  late bool _hideJasmed;

  @override
  void initState() {
    super.initState();
    _fontScale = _dataSource.fontScale;
    _soundEnabled = _dataSource.reminderSoundEnabled;
    _reminderLead = _dataSource.reminderLeadMinutes;
    _hideJasmed = _dataSource.hideJasmedAmount;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Pengaturan & Preferensi'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // TAMPILAN & TEMA
            const Text(
              'TAMPILAN & TEMA',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: InkWell(
                    onTap: () => setState(() => _isDarkMode = false),
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      decoration: BoxDecoration(
                        color: !_isDarkMode ? AppColors.mintAccent : Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: !_isDarkMode ? AppColors.primaryPine : AppColors.cardBorder,
                        ),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.wb_sunny_outlined, size: 18, color: !_isDarkMode ? AppColors.primaryPine : AppColors.textDark),
                          const SizedBox(width: 8),
                          Text('Mode Siang', style: TextStyle(fontWeight: !_isDarkMode ? FontWeight.bold : FontWeight.normal, color: !_isDarkMode ? AppColors.primaryPine : AppColors.textDark)),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: InkWell(
                    onTap: () => setState(() => _isDarkMode = true),
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      decoration: BoxDecoration(
                        color: _isDarkMode ? AppColors.darkPine : Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: _isDarkMode ? AppColors.darkPine : AppColors.cardBorder,
                        ),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.nightlight_outlined, size: 18, color: _isDarkMode ? Colors.white : AppColors.textDark),
                          const SizedBox(width: 8),
                          Text('Mode Malam', style: TextStyle(fontWeight: _isDarkMode ? FontWeight.bold : FontWeight.normal, color: _isDarkMode ? Colors.white : AppColors.textDark)),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // UKURAN FONT TEKS
            const Text(
              'UKURAN FONT TEKS',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                _buildFontOption('Kecil', 'small'),
                const SizedBox(width: 8),
                _buildFontOption('Normal', 'normal'),
                const SizedBox(width: 8),
                _buildFontOption('Besar', 'large'),
              ],
            ),
            const SizedBox(height: 24),

            // NOTIFIKASI & PENGINGAT VISIT
            const Text(
              'NOTIFIKASI & PENGINGAT VISIT',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Card(
              child: Column(
                children: [
                  SwitchListTile(
                    title: const Text('Suara Notifikasi Pengingat', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                    subtitle: const Text('Bunyikan peringatan audio saat ada visit', style: TextStyle(fontSize: 12, color: AppColors.textMuted)),
                    value: _soundEnabled,
                    activeColor: AppColors.primaryPine,
                    onChanged: (val) {
                      setState(() {
                        _soundEnabled = val;
                        _dataSource.reminderSoundEnabled = val;
                      });
                    },
                  ),
                  const Divider(height: 1),
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Waktu Pengingat Sebelum Visite:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 10),
                        Row(
                          children: [15, 30, 45, 60].map((mins) {
                            final isSel = _reminderLead == mins;
                            return Expanded(
                              child: Padding(
                                padding: const EdgeInsets.symmetric(horizontal: 4),
                                child: InkWell(
                                  onTap: () {
                                    setState(() {
                                      _reminderLead = mins;
                                      _dataSource.reminderLeadMinutes = mins;
                                    });
                                  },
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(vertical: 10),
                                    decoration: BoxDecoration(
                                      color: isSel ? AppColors.primaryPine : AppColors.inputBg,
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: Center(
                                      child: Text(
                                        '$mins Mnt',
                                        style: TextStyle(
                                          color: isSel ? Colors.white : AppColors.textDark,
                                          fontSize: 12,
                                          fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),

            // PRIVASI FINANSIAL
            const Text(
              'PRIVASI FINANSIAL (JASMED)',
              style: TextStyle(fontSize: 11, letterSpacing: 0.8, fontWeight: FontWeight.bold, color: AppColors.textMuted),
            ),
            const SizedBox(height: 8),
            Card(
              child: SwitchListTile(
                title: const Text('Sembunyikan Nominal Jasmed', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                subtitle: const Text('Samarkan nominal di tab jasmed secara otomatis', style: TextStyle(fontSize: 12, color: AppColors.textMuted)),
                value: _hideJasmed,
                activeColor: AppColors.primaryPine,
                onChanged: (val) {
                  setState(() {
                    _hideJasmed = val;
                    _dataSource.hideJasmedAmount = val;
                  });
                },
              ),
            ),
            const SizedBox(height: 32),

            // Logout Button
            OutlinedButton(
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.dangerText,
                side: const BorderSide(color: AppColors.dangerText),
                minimumSize: const Size(double.infinity, 48),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              onPressed: () {
                Navigator.of(context).pushAndRemoveUntil(
                  MaterialPageRoute(builder: (_) => const LoginScreen()),
                  (route) => false,
                );
              },
              child: const Text('Keluar dari Portal Dokter', style: TextStyle(fontWeight: FontWeight.bold)),
            ),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  Widget _buildFontOption(String label, String key) {
    final isSelected = _fontScale == key;
    return Expanded(
      child: InkWell(
        onTap: () {
          setState(() {
            _fontScale = key;
            _dataSource.fontScale = key;
          });
        },
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: isSelected ? AppColors.primaryPine : Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: isSelected ? AppColors.primaryPine : AppColors.cardBorder,
            ),
          ),
          child: Center(
            child: Text(
              label,
              style: TextStyle(
                color: isSelected ? Colors.white : AppColors.textDark,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                fontSize: 13,
              ),
            ),
          ),
        ),
      ),
    );
  }
}
