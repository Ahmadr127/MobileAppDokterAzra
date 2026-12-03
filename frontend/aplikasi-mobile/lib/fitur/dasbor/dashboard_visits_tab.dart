import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardVisitsTab extends StatefulWidget {
  const DashboardVisitsTab({super.key});

  @override
  State<DashboardVisitsTab> createState() => _DashboardVisitsTabState();
}

class _DashboardVisitsTabState extends State<DashboardVisitsTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  String _statusFilter = '';
  List<Map<String, dynamic>> _visits = [];
  List<Map<String, dynamic>> _patients = [];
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
      final q = _statusFilter.isNotEmpty ? '?status=$_statusFilter' : '';
      final res = await _dataSource.api.getJson('/dashboard/visits$q');
      setState(() {
        _visits = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _patients = List<Map<String, dynamic>>.from(res['patients'] ?? []);
        _doctors = List<Map<String, dynamic>>.from(res['doctors'] ?? []);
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
    int? patientId = item?['patient_id'] as int? ?? (_patients.isNotEmpty ? _patients.first['id'] as int : null);
    int? doctorId = item?['doctor_id'] as int? ?? (_doctors.isNotEmpty ? _doctors.first['id'] as int : null);
    final dateCtrl = TextEditingController(text: item?['visit_date']?.toString() ?? DateTime.now().toIso8601String().substring(0, 10));
    final timeCtrl = TextEditingController(text: item?['scheduled_time']?.toString() ?? '09:00');
    String visitStatus = item?['visit_status']?.toString() ?? 'belum_visit';

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah Jadwal Visite' : 'Tambah Jadwal Visite', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (!isEdit && _patients.isNotEmpty) ...[
                  DropdownButtonFormField<int>(
                    value: patientId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Pasien'),
                    items: _patients.map((p) => DropdownMenuItem<int>(value: p['id'] as int, child: Text('${p['full_name']} (${p['location_label']})'))).toList(),
                    onChanged: (v) => setDialogState(() => patientId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                if (_doctors.isNotEmpty)
                  DropdownButtonFormField<int>(
                    value: doctorId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Dokter DPJP'),
                    items: _doctors.map((d) => DropdownMenuItem<int>(value: d['id'] as int, child: Text(d['full_name'].toString()))).toList(),
                    onChanged: (v) => setDialogState(() => doctorId = v),
                  ),
                const SizedBox(height: 10),
                TextField(controller: dateCtrl, decoration: const InputDecoration(labelText: 'Tanggal (YYYY-MM-DD)')),
                const SizedBox(height: 10),
                TextField(controller: timeCtrl, decoration: const InputDecoration(labelText: 'Jam (HH:MM)')),
                if (isEdit) ...[
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    value: visitStatus,
                    decoration: const InputDecoration(labelText: 'Status Visite'),
                    items: const [
                      DropdownMenuItem(value: 'belum_visit', child: Text('Belum Visite')),
                      DropdownMenuItem(value: 'sudah_visit', child: Text('Sudah Visite')),
                    ],
                    onChanged: (v) => setDialogState(() => visitStatus = v ?? 'belum_visit'),
                  ),
                ],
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
        await _dataSource.api.patchJson('/dashboard/visits/${item['id']}', {
          'doctor_id': doctorId,
          'visit_date': dateCtrl.text.trim(),
          'scheduled_time': timeCtrl.text.trim(),
          'visit_status': visitStatus,
        });
      } else {
        await _dataSource.api.postJson('/dashboard/visits', {
          'patient_id': patientId,
          'doctor_id': doctorId,
          'visit_date': dateCtrl.text.trim(),
          'scheduled_time': timeCtrl.text.trim(),
        });
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deleteVisit(Map<String, dynamic> item) async {
    final ok = await showAzraConfirmDialog(
      context,
      title: 'Hapus Jadwal Visite',
      message: 'Hapus jadwal visite untuk ${item['patient_name']}?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!ok) return;
    try {
      await _dataSource.api.deleteJson('/dashboard/visits/${item['id']}');
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Total Jadwal Visite', shortLabel: 'Total', value: '${_stats['total'] ?? 0}', color: AppColors.primaryPine, badgeBg: AppColors.mintAccent),
      SummaryStatItem(label: 'Belum Visite', shortLabel: 'Belum', value: '${_stats['pending'] ?? 0}', color: AppColors.pendingText, badgeBg: AppColors.pendingBg),
      SummaryStatItem(label: 'Sudah Visite', shortLabel: 'Sudah', value: '${_stats['completed'] ?? 0}', color: AppColors.successText, badgeBg: AppColors.successBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Jadwal', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 34,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: [
                      _chip('', 'Semua'),
                      const SizedBox(width: 6),
                      _chip('belum_visit', 'Belum Visite'),
                      const SizedBox(width: 6),
                      _chip('sudah_visit', 'Sudah Visite'),
                    ],
                  ),
                ),
              ),
              if (_dataSource.canCreateVisit) ...[
                const SizedBox(width: 8),
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.add_rounded, size: 16),
                  label: const Text('Tambah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  style: ElevatedButton.styleFrom(minimumSize: const Size(0, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                ),
              ],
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
                  child: _visits.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada jadwal visite pasien.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 175),
                              itemCount: _visits.length,
                              itemBuilder: (_, i) => _card(_visits[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _visits.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_visits[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _chip(String status, String label) {
    final active = _statusFilter == status;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _statusFilter = status);
        _load();
      },
      selectedColor: AppColors.darkPine,
      backgroundColor: Colors.white,
      side: BorderSide(color: active ? AppColors.darkPine : AppColors.cardBorder),
      labelStyle: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: active ? Colors.white : AppColors.textMuted),
    );
  }

  Widget _card(Map<String, dynamic> v) {
    final done = v['visit_status'] == 'sudah_visit';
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
                  Expanded(child: Text(v['patient_name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark))),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: done ? AppColors.successBg : AppColors.pendingBg, borderRadius: BorderRadius.circular(8)),
                    child: Text(done ? 'SUDAH VISITE' : 'BELUM VISITE', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: done ? AppColors.successText : AppColors.pendingText)),
                  ),
                ],
              ),
              const SizedBox(height: 2),
              Text('${v['medical_record_no']} • ${v['location_label']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(10), border: Border.all(color: AppColors.cardBorder)),
                child: Text('${v['doctor_name']} • ${v['visit_date']} (${v['scheduled_time']} WIB)', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textDark)),
              ),
            ],
          ),
          if (_dataSource.canEditVisit || _dataSource.canDeleteVisit) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                if (_dataSource.canEditVisit)
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () => _openFormModal(v),
                      icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                      label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                      style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                    ),
                  ),
                if (_dataSource.canEditVisit && _dataSource.canDeleteVisit) const SizedBox(width: 8),
                if (_dataSource.canDeleteVisit)
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _deleteVisit(v),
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
