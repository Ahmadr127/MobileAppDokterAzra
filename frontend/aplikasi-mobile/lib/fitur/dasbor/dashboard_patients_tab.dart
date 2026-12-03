import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardPatientsTab extends StatefulWidget {
  const DashboardPatientsTab({super.key});

  @override
  State<DashboardPatientsTab> createState() => _DashboardPatientsTabState();
}

class _DashboardPatientsTabState extends State<DashboardPatientsTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  List<Map<String, dynamic>> _patients = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/patients');
      setState(() {
        _patients = List<Map<String, dynamic>>.from(res['data'] ?? []);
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
    final rmCtrl = TextEditingController(text: item?['medical_record_no']?.toString() ?? '');
    final nameCtrl = TextEditingController(text: item?['full_name']?.toString() ?? '');
    final ageCtrl = TextEditingController(text: item?['age_years']?.toString() ?? '');
    final locCtrl = TextEditingController(text: item?['location_label']?.toString() ?? '');
    final noteCtrl = TextEditingController(text: item?['clinical_note']?.toString() ?? '');
    String careType = item?['care_type']?.toString() ?? 'Rawat Inap';

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah Data Pasien' : 'Tambah Data Pasien', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: rmCtrl, decoration: const InputDecoration(labelText: 'No. Rekam Medis (RM)')),
                const SizedBox(height: 10),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap Pasien')),
                const SizedBox(height: 10),
                TextField(controller: ageCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Usia (Tahun)')),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  value: ['Rawat Inap', 'IGD', 'Rawat Jalan'].contains(careType) ? careType : 'Rawat Inap',
                  decoration: const InputDecoration(labelText: 'Jenis Perawatan'),
                  items: const [
                    DropdownMenuItem(value: 'Rawat Inap', child: Text('Rawat Inap')),
                    DropdownMenuItem(value: 'IGD', child: Text('IGD')),
                    DropdownMenuItem(value: 'Rawat Jalan', child: Text('Rawat Jalan')),
                  ],
                  onChanged: (v) => setDialogState(() => careType = v ?? 'Rawat Inap'),
                ),
                const SizedBox(height: 10),
                TextField(controller: locCtrl, decoration: const InputDecoration(labelText: 'Ruangan / Bed')),
                const SizedBox(height: 10),
                TextField(controller: noteCtrl, decoration: const InputDecoration(labelText: 'Catatan Klinis / Diagnosa')),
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
      final payload = {
        'medical_record_no': rmCtrl.text.trim(),
        'full_name': nameCtrl.text.trim(),
        'age_years': int.tryParse(ageCtrl.text.trim()) ?? 0,
        'care_type': careType,
        'location_label': locCtrl.text.trim(),
        'clinical_note': noteCtrl.text.trim(),
      };
      if (isEdit) {
        await _dataSource.api.patchJson('/dashboard/patients/${item['id']}', payload);
      } else {
        await _dataSource.api.postJson('/dashboard/patients', payload);
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deletePatient(Map<String, dynamic> item) async {
    final ok = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus Pasien',
      message: 'Hapus data pasien ${item['full_name']} beserta jadwal visitenya?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!ok) return;
    try {
      await _dataSource.api.deleteJson('/dashboard/patients/${item['id']}');
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Total Pasien', shortLabel: 'Total', value: '${_stats['total'] ?? 0}', color: AppColors.primaryPine, badgeBg: AppColors.mintAccent),
      SummaryStatItem(label: 'Rawat Inap', shortLabel: 'Inap', value: '${_stats['rawat_inap'] ?? 0}', color: AppColors.blueText, badgeBg: AppColors.blueBg),
      SummaryStatItem(label: 'IGD & Rawat Jalan', shortLabel: 'IGD/Poli', value: '${_stats['igd_poli'] ?? 0}', color: AppColors.pendingText, badgeBg: AppColors.pendingBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Pasien', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Daftar Pasien Terdaftar', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              if (_dataSource.canCreatePatient)
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
                  label: const Text('Tambah Pasien', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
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
                  child: _patients.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada data pasien.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 175),
                              itemCount: _patients.length,
                              itemBuilder: (_, i) => _card(_patients[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _patients.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_patients[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _card(Map<String, dynamic> p) {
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
                  Expanded(child: Text(p['full_name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark))),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)),
                    child: Text(p['care_type'].toString(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  ),
                ],
              ),
              const SizedBox(height: 2),
              Text('${p['medical_record_no']} • ${p['age_years']} Tahun • ${p['location_label']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
              const SizedBox(height: 6),
              Text('Catatan: ${p['clinical_note'] ?? '-'}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: AppColors.textDark)),
            ],
          ),
          if (_dataSource.canEditPatient || _dataSource.canDeletePatient) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                if (_dataSource.canEditPatient)
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () => _openFormModal(p),
                      icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                      label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                      style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                    ),
                  ),
                if (_dataSource.canEditPatient && _dataSource.canDeletePatient) const SizedBox(width: 8),
                if (_dataSource.canDeletePatient)
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _deletePatient(p),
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
