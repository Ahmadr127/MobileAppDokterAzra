import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardLeavesTab extends StatefulWidget {
  const DashboardLeavesTab({super.key});

  @override
  State<DashboardLeavesTab> createState() => _DashboardLeavesTabState();
}

class _DashboardLeavesTabState extends State<DashboardLeavesTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _leaves = [];
  List<Map<String, dynamic>> _doctors = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _dataSource.api.getJson('/dashboard/leaves');
      setState(() {
        _leaves = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _doctors = List<Map<String, dynamic>>.from(res['doctors'] ?? []);
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
      });
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _approve(Map<String, dynamic> item, int level) async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: level == 1 ? 'Konfirmasi Persetujuan Manajer (L1)' : 'Konfirmasi Persetujuan Final (L2)',
      message: 'Setujui pengajuan cuti untuk ${item['doctor_name']}?',
      confirmText: level == 1 ? 'Ya, Setujui L1' : 'Ya, Setujui Final',
      cancelText: 'Tidak',
    );
    if (!confirmed) return;

    try {
      await _dataSource.api.postJson('/dashboard/leaves/${item['id']}/approve-l$level');
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Cuti ${item['doctor_name']} disetujui (L$level).')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _reject(Map<String, dynamic> item, int level) async {
    final noteCtrl = TextEditingController();
    final submitted = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Alasan Penolakan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: TextField(
          controller: noteCtrl,
          maxLines: 3,
          decoration: const InputDecoration(hintText: 'Tuliskan alasan penolakan (minimal 5 karakter)...'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.dangerText, minimumSize: const Size(0, 38)),
            child: const Text('Tolak Cuti'),
          ),
        ],
      ),
    );
    if (submitted != true || noteCtrl.text.trim().length < 5) return;

    try {
      await _dataSource.api.postJson('/dashboard/leaves/${item['id']}/reject-l$level', {
        'reviewer_note': noteCtrl.text.trim(),
      });
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deleteLeave(Map<String, dynamic> item) async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus Cuti',
      message: 'Hapus data pengajuan cuti untuk ${item['doctor_name']}?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!confirmed) return;

    try {
      await _dataSource.api.deleteJson('/dashboard/leaves/${item['id']}');
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _editLeave(Map<String, dynamic> item) async {
    final startCtrl = TextEditingController(text: (item['start_date'] ?? '').toString());
    final endCtrl = TextEditingController(text: (item['end_date'] ?? '').toString());
    final customCtrl = TextEditingController(text: (item['custom_leave_reason'] ?? '').toString());
    final noteCtrl = TextEditingController(text: (item['reviewer_note'] ?? '').toString());
    String category = (item['leave_reason_category'] ?? 'seminar').toString();
    int? poliId = item['poli_replacement_doctor_id'] as int?;
    int? igdId = item['igd_visite_replacement_doctor_id'] as int?;

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text('Ubah Pengajuan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: startCtrl, decoration: const InputDecoration(labelText: 'Tanggal Mulai (YYYY-MM-DD)')),
                const SizedBox(height: 10),
                TextField(controller: endCtrl, decoration: const InputDecoration(labelText: 'Tanggal Selesai (YYYY-MM-DD)')),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  value: category,
                  decoration: const InputDecoration(labelText: 'Kategori'),
                  items: const [
                    DropdownMenuItem(value: 'seminar', child: Text('Seminar')),
                    DropdownMenuItem(value: 'ibadah', child: Text('Ibadah')),
                    DropdownMenuItem(value: 'liburan', child: Text('Liburan')),
                    DropdownMenuItem(value: 'keluarga', child: Text('Keluarga')),
                    DropdownMenuItem(value: 'sakit', child: Text('Sakit')),
                    DropdownMenuItem(value: 'pendidikan', child: Text('Pendidikan')),
                    DropdownMenuItem(value: 'lainnya', child: Text('Lainnya')),
                  ],
                  onChanged: (v) => setDialogState(() => category = v ?? 'seminar'),
                ),
                const SizedBox(height: 10),
                TextField(controller: customCtrl, decoration: const InputDecoration(labelText: 'Alasan Kustom')),
                const SizedBox(height: 10),
                if (_doctors.isNotEmpty) ...[
                  DropdownButtonFormField<int>(
                    value: poliId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Pengganti Poli'),
                    items: _doctors.map((d) => DropdownMenuItem<int>(value: d['id'] as int, child: Text(d['full_name'].toString()))).toList(),
                    onChanged: (v) => setDialogState(() => poliId = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    value: igdId,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Pengganti IGD & Visite'),
                    items: _doctors.map((d) => DropdownMenuItem<int>(value: d['id'] as int, child: Text(d['full_name'].toString()))).toList(),
                    onChanged: (v) => setDialogState(() => igdId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: noteCtrl, decoration: const InputDecoration(labelText: 'Catatan Peninjau')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, true),
              style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    if (saved != true) return;

    try {
      await _dataSource.api.patchJson('/dashboard/leaves/${item['id']}', {
        'start_date': startCtrl.text.trim(),
        'end_date': endCtrl.text.trim(),
        'leave_reason_category': category,
        'custom_leave_reason': customCtrl.text.trim(),
        'poli_replacement_doctor_id': poliId,
        'igd_visite_replacement_doctor_id': igdId,
        'reviewer_note': noteCtrl.text.trim(),
      });
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = <SummaryStatItem>[
      if (_dataSource.isApproverL1)
        SummaryStatItem(
          label: 'Antrean Tingkat 1 (Manajer)',
          shortLabel: 'L1',
          value: '${_stats['pending_l1'] ?? 0}',
          color: AppColors.pendingText,
          badgeBg: AppColors.pendingBg,
        ),
      if (_dataSource.isApproverL2)
        SummaryStatItem(
          label: 'Antrean Tingkat 2 (Direktur)',
          shortLabel: 'L2',
          value: '${_stats['pending_l2'] ?? 0}',
          color: AppColors.blueText,
          badgeBg: AppColors.blueBg,
        ),
      SummaryStatItem(
        label: 'Cuti Disetujui',
        shortLabel: 'Disetujui',
        value: '${_stats['approved'] ?? 0}',
        color: AppColors.successText,
        badgeBg: AppColors.successBg,
      ),
      SummaryStatItem(
        label: 'Cuti Ditolak',
        shortLabel: 'Ditolak',
        value: '${_stats['rejected'] ?? 0}',
        color: AppColors.dangerText,
        badgeBg: AppColors.dangerBg,
      ),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Antrean', items: summaryItems),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
              : _error != null
                  ? Center(child: Text(_error!, style: const TextStyle(color: AppColors.dangerText)))
                  : RefreshIndicator(
                      color: AppColors.primaryPine,
                      onRefresh: _load,
                      child: _leaves.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: const [Center(child: Text('Tidak ada data cuti dalam antrean.', style: TextStyle(color: AppColors.textMuted)))],
                            )
                          : isTablet
                              ? GridView.builder(
                                  padding: const EdgeInsets.all(16),
                                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                                    crossAxisCount: 2,
                                    crossAxisSpacing: 14,
                                    mainAxisSpacing: 14,
                                    mainAxisExtent: 330,
                                  ),
                                  itemCount: _leaves.length,
                                  itemBuilder: (_, i) => _leaveCard(_leaves[i]),
                                )
                              : ListView.separated(
                                  padding: const EdgeInsets.all(16),
                                  itemCount: _leaves.length,
                                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                                  itemBuilder: (_, i) => _leaveCard(_leaves[i]),
                                ),
                    ),
        ),
      ],
    );
  }

  Widget _leaveCard(Map<String, dynamic> item) {
    final status = (item['status'] ?? 'pending').toString();
    final stage = (item['approval_stage'] ?? '').toString();
    final canApproveL1 = status == 'pending' && stage == 'level_1_review' && _dataSource.isApproverL1;
    final canApproveL2 = status == 'pending' && stage == 'level_2_review' && _dataSource.isApproverL2;

    Color badgeBg = AppColors.pendingBg;
    Color badgeText = AppColors.pendingText;
    String badgeLabel = stage == 'level_1_review' ? 'Tinjauan L1' : 'Tinjauan L2';
    if (status == 'disetujui') {
      badgeBg = AppColors.successBg;
      badgeText = AppColors.successText;
      badgeLabel = 'Disetujui';
    } else if (status == 'ditolak') {
      badgeBg = AppColors.dangerBg;
      badgeText = AppColors.dangerText;
      badgeLabel = 'Ditolak';
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.cardBorder),
      ),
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
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(item['doctor_name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                        Text('${item['doctor_specialty']} • Sisa: ${item['annual_leave_quota']} Hari', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(8)),
                    child: Text(badgeLabel, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: badgeText)),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(12), border: Border.all(color: AppColors.cardBorder)),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('${item['start_date']} s/d ${item['end_date']} (${item['duration_days']} Hari)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                    const SizedBox(height: 3),
                    Text('Alasan: ${item['leave_reason_category']}${item['custom_leave_reason'] != null ? ' — ${item['custom_leave_reason']}' : ''}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
                    const SizedBox(height: 3),
                    Text('Poli: ${item['poli_replacement_doctor_name']} | IGD: ${item['igd_visite_replacement_doctor_name']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textDark)),
                    if (item['attachment_name'] != null) ...[
                      const SizedBox(height: 3),
                      Row(
                        children: [
                          const Icon(Icons.attach_file_rounded, size: 13, color: AppColors.primaryPine),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              'Lampiran: ${item['attachment_name']}',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.primaryPine),
                            ),
                          ),
                        ],
                      ),
                    ],
                    if (item['reviewer_note'] != null && item['reviewer_note'].toString().isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Text(
                        'Catatan: ${item['reviewer_note']}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: AppColors.textMuted),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Column(
            children: [
              if (canApproveL1 || canApproveL2) ...[
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => _approve(item, canApproveL1 ? 1 : 2),
                        icon: const Icon(Icons.check_rounded, size: 16),
                        label: Text(canApproveL1 ? 'Setujui L1' : 'Setujui Final (L2)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: canApproveL1 ? const Color(0xFF059669) : AppColors.primaryPine,
                          minimumSize: const Size(0, 38),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => _reject(item, canApproveL1 ? 1 : 2),
                        icon: const Icon(Icons.close_rounded, size: 16),
                        label: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.dangerText,
                          side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.5)),
                          minimumSize: const Size(0, 38),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
              ],
              if (_dataSource.canDeleteLeaves) ...[
              Row(
                children: [
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () => _editLeave(item),
                      icon: const Icon(Icons.edit_outlined, size: 15, color: AppColors.primaryPine),
                      label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                      style: TextButton.styleFrom(
                        backgroundColor: const Color(0xFFF1F5F9),
                        minimumSize: const Size(0, 36),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _deleteLeave(item),
                      icon: const Icon(Icons.delete_outline_rounded, size: 15),
                      label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.dangerText,
                        side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3)),
                        minimumSize: const Size(0, 36),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ],
              ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}
