import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';
import 'ajukan_cuti_screen.dart';

class CutiTab extends StatefulWidget {
  final ApiClient api;
  final String? doctorName;
  final String? doctorSpecialty;

  const CutiTab({super.key, required this.api, this.doctorName, this.doctorSpecialty});

  @override
  State<CutiTab> createState() => CutiTabState();
}

class CutiTabState extends State<CutiTab> {
  bool _loading = true;
  String _status = '';
  int _usedLeaveDays = 0;
  bool _isKsmChair = false;
  Map<String, dynamic> _counts = {};
  List<dynamic> _blockedRanges = [];
  List<dynamic> _items = [];
  int? _cancellingId;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() => _loading = true);
    try {
      final res = await widget.api.get('/doctor/leaves', query: {
        if (_status.isNotEmpty) 'status': _status,
      });
      if (!mounted) return;
      setState(() {
        _usedLeaveDays = (res['used_leave_days'] as num?)?.toInt() ?? 0;
        _isKsmChair = res['is_ksm_chair'] == true;
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _blockedRanges = res['blocked_ranges'] as List<dynamic>? ?? [];
        _items = res['data'] as List<dynamic>? ?? [];
      });
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> openAjukanCuti() async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => AjukanCutiScreen(
          api: widget.api,
          usedLeaveDays: _usedLeaveDays,
          blockedRanges: _blockedRanges,
          doctorName: widget.doctorName,
          doctorSpecialty: widget.doctorSpecialty,
        ),
      ),
    );
    if (submitted == true) {
      await load();
    }
  }

  Future<void> _cancelLeave(int id) async {
    final reasonCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final reason = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Batalkan Pengajuan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: reasonCtrl,
            maxLines: 3,
            maxLength: 500,
            decoration: const InputDecoration(
              labelText: 'Alasan Pembatalan',
              hintText: 'Tuliskan alasan pembatalan (5-500 karakter)...',
            ),
            validator: (v) {
              final len = (v ?? '').trim().length;
              if (len < 5) return 'Minimal 5 karakter.';
              if (len > 500) return 'Maksimal 500 karakter.';
              return null;
            },
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Tutup')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFE11D48), foregroundColor: Colors.white),
            onPressed: () {
              if (formKey.currentState!.validate()) {
                Navigator.pop(ctx, reasonCtrl.text.trim());
              }
            },
            child: const Text('Ya, Batalkan'),
          ),
        ],
      ),
    );
    if (reason == null) return;
    setState(() => _cancellingId = id);
    try {
      await widget.api.delete('/doctor/leaves/$id/cancel', body: {'cancel_reason': reason});
      if (!mounted) return;
      showAzraSnack(context, 'Pengajuan cuti berhasil dibatalkan.');
      await load();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _cancellingId = null);
    }
  }

  String _formatShortDateRange(String? startIso, String? endIso) {
    if (startIso == null || endIso == null) return '-';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final s = DateTime.tryParse(startIso);
    final e = DateTime.tryParse(endIso);
    if (s == null || e == null) return '$startIso – $endIso';
    if (s.year == e.year) {
      return '${s.day} ${months[s.month - 1]} – ${e.day} ${months[e.month - 1]} ${e.year}';
    }
    return '${s.day} ${months[s.month - 1]} ${s.year} – ${e.day} ${months[e.month - 1]} ${e.year}';
  }

  String _formatReason(Map<String, dynamic> l) {
    final custom = l['custom_leave_reason']?.toString().trim();
    if (custom != null && custom.isNotEmpty) return custom;
    final cat = l['leave_reason_category']?.toString().trim() ?? '-';
    if (cat.isEmpty) return '-';
    return '${cat[0].toUpperCase()}${cat.substring(1)}';
  }

  Widget _statusPill(String status) {
    final Color bg;
    final Color fg;
    final Color border;
    final String label;
    switch (status) {
      case 'disetujui':
        bg = const Color(0xFFECFDF5);
        fg = const Color(0xFF047857);
        border = const Color(0xFFA7F3D0);
        label = 'Disetujui';
        break;
      case 'ditolak':
        bg = const Color(0xFFFFF1F2);
        fg = const Color(0xFFBE123C);
        border = const Color(0xFFFECDD3);
        label = 'Ditolak';
        break;
      case 'dibatalkan':
        bg = const Color(0xFFF1F5F9);
        fg = const Color(0xFF475569);
        border = const Color(0xFFE2E8F0);
        label = 'Dibatalkan';
        break;
      default:
        bg = const Color(0xFFFFFBEB);
        fg = const Color(0xFFB45309);
        border = const Color(0xFFFDE68A);
        label = 'Proses';
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: border),
      ),
      child: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Column(
          children: [
            Container(
              decoration: BoxDecoration(
                color: AzraColors.surface,
                border: Border(bottom: BorderSide(color: const Color(0xFFE2E8F0).withValues(alpha: 0.7))),
              ),
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              width: double.infinity,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Riwayat Cuti', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                        decoration: BoxDecoration(
                          color: AzraColors.mint,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: AzraColors.pine.withValues(alpha: 0.2)),
                        ),
                        child: Text(
                          'Cuti Terpakai: $_usedLeaveDays Hari',
                          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: AzraColors.pine),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: [
                      _chip('Semua (${_counts['all'] ?? 0})', ''),
                      _chip('Proses (${_counts['pending'] ?? 0})', 'pending'),
                      _chip('Disetujui (${_counts['disetujui'] ?? 0})', 'disetujui'),
                      _chip('Ditolak (${_counts['ditolak'] ?? 0})', 'ditolak'),
                      _chip('Dibatalkan (${_counts['dibatalkan'] ?? 0})', 'dibatalkan'),
                    ],
                  ),
                ],
              ),
            ),
            Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : RefreshIndicator(
                      onRefresh: load,
                      child: _items.isEmpty
                          ? ListView(
                              children: const [
                                SizedBox(height: 80),
                                Center(child: Text('Belum ada riwayat pengajuan cuti.', style: TextStyle(color: Color(0xFF94A3B8)))),
                              ],
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
                              itemCount: _items.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 10),
                              itemBuilder: (_, idx) {
                                final l = _items[idx] as Map<String, dynamic>;
                                final id = (l['id'] as num).toInt();
                                final status = l['status']?.toString() ?? 'pending';
                                final approvals = l['approvals'] as List<dynamic>? ?? [];
                                final note = l['reviewer_note']?.toString();
                                final canCancel = l['can_cancel'] == true;
                                final canPrint = l['can_print_letter'] == true;

                                return AzraCard(
                                  padding: const EdgeInsets.all(16),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Expanded(
                                            child: Row(
                                              children: [
                                                Container(
                                                  padding: const EdgeInsets.all(6),
                                                  decoration: BoxDecoration(
                                                    color: AzraColors.mint,
                                                    borderRadius: BorderRadius.circular(8),
                                                  ),
                                                  child: const Icon(Icons.calendar_today_outlined, size: 16, color: AzraColors.pine),
                                                ),
                                                const SizedBox(width: 8),
                                                Expanded(
                                                  child: Column(
                                                    crossAxisAlignment: CrossAxisAlignment.start,
                                                    children: [
                                                      Text(
                                                        _formatShortDateRange(l['start_date']?.toString(), l['end_date']?.toString()),
                                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: Color(0xFF1E293B)),
                                                      ),
                                                      Text(
                                                        'Durasi ${l['duration_days']} Hari',
                                                        style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          _statusPill(status),
                                        ],
                                      ),
                                      if (approvals.isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        Wrap(
                                          spacing: 6,
                                          runSpacing: 6,
                                          children: approvals.where((a) {
                                            final rName = (a as Map<String, dynamic>)['role_name']?.toString() ?? '';
                                            if (_isKsmChair && rName == 'Ketua KSM') return false;
                                            return true;
                                          }).map((a) {
                                            final step = a as Map<String, dynamic>;
                                            final st = step['status']?.toString() ?? 'pending';
                                            final roleName = step['role_name']?.toString() ?? '-';
                                            final isApproved = st == 'approved';
                                            final isRejected = st == 'rejected';
                                            final text = isApproved
                                                ? '$roleName: Sudah Disetujui'
                                                : (isRejected ? '$roleName: Ditolak' : '$roleName: Belum Disetujui');
                                            final bg = isApproved
                                                ? const Color(0xFFECFDF5)
                                                : (isRejected ? const Color(0xFFFFF1F2) : const Color(0xFFFFFBEB));
                                            final fg = isApproved
                                                ? const Color(0xFF047857)
                                                : (isRejected ? const Color(0xFFBE123C) : const Color(0xFFB45309));
                                            final border = isApproved
                                                ? const Color(0xFFA7F3D0)
                                                : (isRejected ? const Color(0xFFFECDD3) : const Color(0xFFFDE68A));
                                            final icon = isApproved
                                                ? Icons.check
                                                : (isRejected ? Icons.close : Icons.access_time);
                                            return Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: bg,
                                                borderRadius: BorderRadius.circular(8),
                                                border: Border.all(color: border.withValues(alpha: 0.8)),
                                              ),
                                              child: Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  Icon(icon, size: 13, color: fg),
                                                  const SizedBox(width: 4),
                                                  Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: fg)),
                                                ],
                                              ),
                                            );
                                          }).toList(),
                                        ),
                                      ],
                                      const SizedBox(height: 10),
                                      RichText(
                                        text: TextSpan(
                                          style: const TextStyle(fontSize: 12, color: Color(0xFF1E293B)),
                                          children: [
                                            const TextSpan(text: 'Alasan: ', style: TextStyle(color: Color(0xFF64748B))),
                                            TextSpan(
                                              text: _formatReason(l),
                                              style: const TextStyle(fontWeight: FontWeight.w600),
                                            ),
                                          ],
                                        ),
                                      ),
                                      const SizedBox(height: 10),
                                      Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.all(12),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFF8FAFC),
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(color: const Color(0xFFE2E8F0).withValues(alpha: 0.7)),
                                        ),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            const Text('Pengganti Poli', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                                            Text(
                                              l['poli_replacement']?.toString() ?? '-',
                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                                            ),
                                            const SizedBox(height: 8),
                                            const Text('Pengganti IGD', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                                            Text(
                                              l['igd_replacement']?.toString() ?? '-',
                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                                            ),
                                            const SizedBox(height: 8),
                                            const Text('Pengganti Visite', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                                            Text(
                                              l['visite_replacement']?.toString() ?? '-',
                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                                            ),
                                          ],
                                        ),
                                      ),
                                      if (note != null && note.isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        Container(
                                          width: double.infinity,
                                          padding: const EdgeInsets.all(12),
                                          decoration: BoxDecoration(
                                            color: status == 'dibatalkan' ? const Color(0xFFF1F5F9) : const Color(0xFFFFFBEB),
                                            borderRadius: BorderRadius.circular(12),
                                            border: Border.all(
                                              color: status == 'dibatalkan' ? const Color(0xFFE2E8F0) : const Color(0xFFFDE68A).withValues(alpha: 0.7),
                                            ),
                                          ),
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                status == 'dibatalkan' ? 'Alasan Pembatalan' : 'Catatan Peninjau',
                                                style: TextStyle(
                                                  fontSize: 11.5,
                                                  fontWeight: FontWeight.w600,
                                                  color: status == 'dibatalkan' ? const Color(0xFF334155) : const Color(0xFF92400E),
                                                ),
                                              ),
                                              const SizedBox(height: 2),
                                              Text(note, style: const TextStyle(fontSize: 12, color: Color(0xFF334155), height: 1.4)),
                                            ],
                                          ),
                                        ),
                                      ],
                                      if (canCancel) ...[
                                        const SizedBox(height: 10),
                                        SizedBox(
                                          width: double.infinity,
                                          child: OutlinedButton.icon(
                                            onPressed: _cancellingId == id ? null : () => _cancelLeave(id),
                                            style: OutlinedButton.styleFrom(
                                              backgroundColor: const Color(0xFFFFF1F2),
                                              foregroundColor: const Color(0xFFE11D48),
                                              side: const BorderSide(color: Color(0xFFFECDD3)),
                                              padding: const EdgeInsets.symmetric(vertical: 10),
                                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                            ),
                                            icon: _cancellingId == id
                                                ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFFE11D48)))
                                                : const Icon(Icons.close, size: 16),
                                            label: const Text('Batalkan Pengajuan', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                          ),
                                        ),
                                      ],
                                      if (canPrint) ...[
                                        const SizedBox(height: 10),
                                        SizedBox(
                                          width: double.infinity,
                                          child: ElevatedButton.icon(
                                            onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/cuti/$id/pdf'),
                                            icon: const Icon(Icons.print_outlined, size: 16),
                                            label: const Text('Cetak Surat Cuti', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                            style: ElevatedButton.styleFrom(
                                              backgroundColor: AzraColors.mint,
                                              foregroundColor: AzraColors.pine,
                                              elevation: 0,
                                              padding: const EdgeInsets.symmetric(vertical: 10),
                                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ],
                                  ),
                                );
                              },
                            ),
                    ),
            ),
          ],
        ),
        Positioned(
          left: 16,
          right: 16,
          bottom: 14,
          child: AzraLoadingButton(
            label: 'Ajukan Cuti Baru',
            loading: false,
            icon: Icons.add,
            onPressed: openAjukanCuti,
          ),
        ),
      ],
    );
  }

  Widget _chip(String label, String val) {
    final active = _status == val;
    return InkWell(
      borderRadius: BorderRadius.circular(999),
      onTap: () {
        setState(() => _status = val);
        load();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: active ? AzraColors.pine : Colors.white,
          borderRadius: BorderRadius.circular(999),
          border: active ? null : Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: active ? Colors.white : const Color(0xFF475569),
          ),
        ),
      ),
    );
  }
}
