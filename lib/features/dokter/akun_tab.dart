import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';
import '../../models/app_models.dart';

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
    setState(() => _loggingOut = true);
    try {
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
    final doc = widget.user.doctor;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AzraCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(doc?.fullName ?? widget.user.name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              const SizedBox(height: 4),
              if (doc?.ksmName != null)
                Text(
                  '${doc!.ksmName} • ${doc.isKsmChair ? 'Ketua KSM' : 'Anggota KSM'}',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AzraColors.pine),
                ),
              const SizedBox(height: 4),
              Text('${widget.user.username} • ${widget.user.email}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
        ),
        const SizedBox(height: 14),
        AzraCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Skala Font Aplikasi', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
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
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: AzraLoadingButton(
                  label: 'Simpan Preferensi',
                  loading: _saving,
                  icon: Icons.check,
                  onPressed: _saveScale,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        AzraLoadingButton(
          label: 'Keluar dari Akun',
          loading: _loggingOut,
          backgroundColor: const Color(0xFFE11D48),
          icon: Icons.logout,
          onPressed: _logout,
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
