import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardDoctorsTab extends StatefulWidget {
  const DashboardDoctorsTab({super.key});

  @override
  State<DashboardDoctorsTab> createState() => _DashboardDoctorsTabState();
}

class _DashboardDoctorsTabState extends State<DashboardDoctorsTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  List<Map<String, dynamic>> _doctors = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/doctors');
      setState(() {
        _doctors = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
      });
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openFormModal([Map<String, dynamic>? item]) async {
    final isEdit = item != null;
    final nameCtrl = TextEditingController(text: item?['full_name']?.toString() ?? '');
    final specCtrl = TextEditingController(text: item?['specialty']?.toString() ?? '');
    final codeCtrl = TextEditingController(text: item?['doctor_code']?.toString() ?? '');
    final userCtrl = TextEditingController(text: item?['username']?.toString() ?? '');
    final emailCtrl = TextEditingController(text: item?['email']?.toString() ?? '');
    final passCtrl = TextEditingController();
    bool isActive = item?['is_active'] != false;

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah Data Dokter' : 'Daftarkan Akun Dokter Baru', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap & Gelar')),
                const SizedBox(height: 10),
                TextField(controller: specCtrl, decoration: const InputDecoration(labelText: 'Spesialisasi')),
                if (!isEdit) ...[
                  const SizedBox(height: 10),
                  TextField(controller: codeCtrl, decoration: const InputDecoration(labelText: 'Kode Dokter')),
                  const SizedBox(height: 10),
                  TextField(controller: userCtrl, decoration: const InputDecoration(labelText: 'Username Masuk')),
                  const SizedBox(height: 10),
                  TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Surel (Email)')),
                ] else ...[
                  const SizedBox(height: 10),
                  DropdownButtonFormField<bool>(
                    value: isActive,
                    decoration: const InputDecoration(labelText: 'Status Dokter'),
                    items: const [
                      DropdownMenuItem(value: true, child: Text('Aktif')),
                      DropdownMenuItem(value: false, child: Text('Nonaktif')),
                    ],
                    onChanged: (v) => setDialogState(() => isActive = v ?? true),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(
                  controller: passCtrl,
                  obscureText: true,
                  decoration: InputDecoration(labelText: isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Awal (Min 6 karakter)'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
            ElevatedButton(onPressed: () => Navigator.pop(ctx, true), style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)), child: const Text('Simpan')),
          ],
        ),
      ),
    );
    if (saved != true) return;

    try {
      if (isEdit) {
        final payload = <String, dynamic>{
          'full_name': nameCtrl.text.trim(),
          'specialty': specCtrl.text.trim(),
          'is_active': isActive,
        };
        if (passCtrl.text.isNotEmpty) payload['password'] = passCtrl.text;
        await _dataSource.api.patchJson('/dashboard/doctors/${item['id']}', payload);
      } else {
        await _dataSource.api.postJson('/dashboard/doctors', {
          'full_name': nameCtrl.text.trim(),
          'specialty': specCtrl.text.trim(),
          'doctor_code': codeCtrl.text.trim(),
          'username': userCtrl.text.trim(),
          'email': emailCtrl.text.trim(),
          'password': passCtrl.text,
        });
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deleteDoctor(Map<String, dynamic> item) async {
    final ok = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus Dokter',
      message: 'Hapus akun dokter ${item['full_name']}?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!ok) return;
    try {
      await _dataSource.api.deleteJson('/dashboard/doctors/${item['id']}');
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Total Dokter Terdaftar', shortLabel: 'Total', value: '${_stats['total'] ?? 0}', color: AppColors.primaryPine, badgeBg: AppColors.mintAccent),
      SummaryStatItem(label: 'Dokter Aktif', shortLabel: 'Aktif', value: '${_stats['active'] ?? 0}', color: AppColors.successText, badgeBg: AppColors.successBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Dokter', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Daftar Akun Dokter', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              if (_dataSource.canCreateDoctor)
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
                  label: const Text('Daftarkan Dokter', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  style: ElevatedButton.styleFrom(minimumSize: const Size(0, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                ),
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.cardBorder),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
              : RefreshIndicator(
                  color: AppColors.primaryPine,
                  onRefresh: _load,
                  child: _doctors.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada data dokter terdaftar.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 175),
                              itemCount: _doctors.length,
                              itemBuilder: (_, i) => _card(_doctors[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _doctors.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_doctors[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _card(Map<String, dynamic> d) {
    final active = d['is_active'] == true;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: AppColors.cardBorder)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(child: Text(d['full_name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark))),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: active ? AppColors.successBg : const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(8)),
                    child: Text(active ? 'AKTIF' : 'NONAKTIF', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: active ? AppColors.successText : AppColors.textMuted)),
                  ),
                ],
              ),
              const SizedBox(height: 2),
              Text('${d['doctor_code']} • ${d['specialty']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.primaryPine)),
              const SizedBox(height: 6),
              Text('Username: ${d['username']} • ${d['email']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
            ],
          ),
          if (_dataSource.canEditDoctor || _dataSource.canDeleteDoctor) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                if (_dataSource.canEditDoctor)
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () => _openFormModal(d),
                      icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                      label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                      style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                    ),
                  ),
                if (_dataSource.canEditDoctor && _dataSource.canDeleteDoctor) const SizedBox(width: 8),
                if (_dataSource.canDeleteDoctor)
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _deleteDoctor(d),
                      icon: const Icon(Icons.delete_outline_rounded, size: 14),
                      label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                      style: OutlinedButton.styleFrom(foregroundColor: AppColors.dangerText, side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3)), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                    ),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
