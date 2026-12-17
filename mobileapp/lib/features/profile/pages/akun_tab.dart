import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/services/fcm_service.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/widgets/azra_widgets.dart';
import '../../auth/models/app_models.dart';

class AkunTab extends StatefulWidget {
  final ApiClient api;
  final UserProfile user;
  final String currentFontScale;
  final ValueChanged<String> onFontScaleChanged;
  final VoidCallback onLogout;

  const AkunTab({
    super.key,
    required this.api,
    required this.user,
    required this.currentFontScale,
    required this.onFontScaleChanged,
    required this.onLogout,
  });

  @override
  State<AkunTab> createState() => _AkunTabState();
}

class _AkunTabState extends State<AkunTab> {
  late String _selectedScale;
  bool _saving = false;
  bool _loggingOut = false;

  @override
  void initState() {
    super.initState();
    _selectedScale = widget.currentFontScale;
  }

  Future<void> _saveScale() async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Simpan Preferensi Akun',
      message: 'Apakah Anda yakin ingin menyimpan perubahan pengaturan dan preferensi akun ini?',
      confirmText: 'Ya, Simpan',
      cancelText: 'Tidak',
    );
    if (!confirmed || !mounted) return;
    setState(() => _saving = true);
    try {
      await widget.api.patch('/account/settings', body: {'font_scale': _selectedScale});
      widget.onFontScaleChanged(_selectedScale);
      if (mounted) showAzraSnack(context, 'Skala font berhasil disimpan.');
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _logout() async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Konfirmasi Keluar Akun',
      message: 'Apakah Anda yakin ingin keluar dari akun Portal DokterAzra?',
      confirmText: 'Ya, Keluar',
      cancelText: 'Batal',
      isDanger: true,
    );
    if (!confirmed || !mounted) return;
    setState(() => _loggingOut = true);
    try {
      await FcmService(widget.api).unregisterDeviceToken();
      await widget.api.post('/auth/logout');
    } catch (_) {
      // Tetap logout lokal
    } finally {
      await widget.api.clearToken();
      if (mounted) {
        setState(() => _loggingOut = false);
        widget.onLogout();
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AzraCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: const [
                  Text('Skala Font Aplikasi', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  Text('Berlaku di seluruh halaman', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8), fontWeight: FontWeight.w500)),
                ],
              ),
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    _segBtn('Normal', 'normal'),
                    _segBtn('Besar', 'large'),
                    _segBtn('Sangat Besar', 'extra_large'),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        SizedBox(
          width: double.infinity,
          child: AzraLoadingButton(
            label: 'Simpan Perubahan Akun & Preferensi',
            loading: _saving,
            icon: Icons.check,
            onPressed: _saveScale,
          ),
        ),
        const SizedBox(height: 14),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: _loggingOut ? null : _logout,
            icon: _loggingOut
                ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFFE11D48)))
                : const Icon(Icons.logout, size: 17, color: Color(0xFFE11D48)),
            label: Text(
              _loggingOut ? 'Memproses...' : 'Keluar dari Akun Dokter',
              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFFE11D48)),
            ),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(vertical: 14),
              side: const BorderSide(color: Color(0xFFFDA4AF)),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
        ),
      ],
    );
  }

  Widget _segBtn(String label, String value) {
    final active = _selectedScale == value;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _selectedScale = value),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(
            color: active ? AzraColors.pine : Colors.transparent,
            borderRadius: BorderRadius.circular(9),
          ),
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: active ? Colors.white : const Color(0xFF475569),
            ),
          ),
        ),
      ),
    );
  }
}
