import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_leave_detail_screen.dart';
import 'dashboard_summary_bar.dart';

class DashboardLeavesTab extends StatefulWidget {
  const DashboardLeavesTab({super.key});

  @override
  State<DashboardLeavesTab> createState() => _DashboardLeavesTabState();
}

class _DashboardLeavesTabState extends State<DashboardLeavesTab> {
  final AppDataSource _dataSource = AppDataSource();
  final TextEditingController _searchController = TextEditingController();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _leaves = [];
  Map<String, dynamic> _stats = {};
  String _statusFilter = 'all';
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  List<Map<String, dynamic>> get _filteredLeaves {
    final q = _searchQuery.trim().toLowerCase();
    return _leaves.where((item) {
      final status = (item['status'] ?? '').toString();
      if (_statusFilter != 'all' && status != _statusFilter) {
        return false;
      }
      if (q.isNotEmpty) {
        final name = (item['doctor_name'] ?? '').toString().toLowerCase();
        if (!name.contains(q)) return false;
      }
      return true;
    }).toList();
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

    final filtered = _filteredLeaves;

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Antrean', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: Column(
            children: [
              TextField(
                controller: _searchController,
                onChanged: (v) => setState(() => _searchQuery = v),
                decoration: InputDecoration(
                  hintText: 'Cari nama dokter...',
                  prefixIcon: const Icon(Icons.search_rounded, size: 18, color: AppColors.textMuted),
                  suffixIcon: _searchQuery.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.close_rounded, size: 18, color: AppColors.textMuted),
                          onPressed: () {
                            _searchController.clear();
                            setState(() => _searchQuery = '');
                          },
                        )
                      : null,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  filled: true,
                  fillColor: AppColors.inputBg,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: AppColors.cardBorder),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: AppColors.cardBorder),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              SizedBox(
                height: 34,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    _chip('all', 'Semua'),
                    const SizedBox(width: 6),
                    _chip('pending', 'Proses'),
                    const SizedBox(width: 6),
                    _chip('disetujui', 'Disetujui'),
                    const SizedBox(width: 6),
                    _chip('ditolak', 'Ditolak'),
                  ],
                ),
              ),
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.cardBorder),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
              : _error != null
                  ? Center(child: Text(_error!, style: const TextStyle(color: AppColors.dangerText)))
                  : RefreshIndicator(
                      color: AppColors.primaryPine,
                      onRefresh: _load,
                      child: filtered.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: const [Center(child: Text('Tidak ada data cuti yang sesuai.', style: TextStyle(color: AppColors.textMuted)))],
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
                                  itemCount: filtered.length,
                                  itemBuilder: (_, i) => _leaveCard(filtered[i]),
                                )
                              : ListView.separated(
                                  padding: const EdgeInsets.all(16),
                                  itemCount: filtered.length,
                                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                                  itemBuilder: (_, i) => _leaveCard(filtered[i]),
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
      onSelected: (_) => setState(() => _statusFilter = status),
      selectedColor: AppColors.darkPine,
      backgroundColor: Colors.white,
      side: BorderSide(color: active ? AppColors.darkPine : AppColors.cardBorder),
      labelStyle: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: active ? Colors.white : AppColors.textMuted),
    );
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final changed = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => DashboardLeaveDetailScreen(leave: item)),
    );
    if (changed == true) {
      await _load();
    }
  }

  Widget _leaveCard(Map<String, dynamic> item) {
    final status = (item['status'] ?? 'pending').toString();
    final stage = (item['approval_stage'] ?? '').toString();
    final hasL1 = item['level_1_approved_at'] != null;
    final hasL2 = item['level_2_approved_at'] != null;
    final canApproveL1 = status == 'pending' && stage == 'level_1_review' && _dataSource.isApproverL1;
    final canApproveL2 = status == 'pending' && stage == 'level_2_review' && _dataSource.isApproverL2;

    Widget statusPill(String text, Color bg, Color fg) => Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
          decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(6)),
          child: Text(text, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: fg)),
        );

    final l1Pill = hasL1
        ? statusPill('Manajer: Disetujui', const Color(0xFFD1FAE5), const Color(0xFF065F46))
        : (status == 'ditolak'
            ? statusPill('Manajer: Ditolak', const Color(0xFFFFE4E6), const Color(0xFF9F1239))
            : statusPill('Manajer: Menunggu', const Color(0xFFFEF3C7), const Color(0xFF92400E)));

    final l2Pill = hasL2
        ? statusPill('Direktur: Disetujui', const Color(0xFFD1FAE5), const Color(0xFF065F46))
        : (status == 'ditolak' && hasL1
            ? statusPill('Direktur: Ditolak', const Color(0xFFFFE4E6), const Color(0xFF9F1239))
            : (status == 'pending' && stage == 'level_2_review'
                ? statusPill('Direktur: Menunggu', const Color(0xFFDBEAFE), const Color(0xFF1E40AF))
                : statusPill('Direktur: -', const Color(0xFFF1F5F9), const Color(0xFF64748B))));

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
                crossAxisAlignment: CrossAxisAlignment.start,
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
                  const SizedBox(width: 8),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      l1Pill,
                      const SizedBox(height: 4),
                      l2Pill,
                    ],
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
              Row(
                children: [
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () => _openDetail(item),
                      icon: const Icon(Icons.visibility_outlined, size: 15, color: AppColors.primaryPine),
                      label: const Text('Detail', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                      style: TextButton.styleFrom(
                        backgroundColor: const Color(0xFFF1F5F9),
                        minimumSize: const Size(0, 36),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                  if (_dataSource.canDeleteLeaves) ...[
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
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }
}
