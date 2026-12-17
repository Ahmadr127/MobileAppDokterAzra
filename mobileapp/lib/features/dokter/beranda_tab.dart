import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';

class BerandaTab extends StatefulWidget {
  final ApiClient api;
  final VoidCallback onOpenAjukanCuti;
  final VoidCallback onOpenRiwayatCuti;
  final ValueChanged<int>? onUnreadUpdated;

  const BerandaTab({
    super.key,
    required this.api,
    required this.onOpenAjukanCuti,
    required this.onOpenRiwayatCuti,
    this.onUnreadUpdated,
  });

  @override
  State<BerandaTab> createState() => _BerandaTabState();
}

class _BerandaTabState extends State<BerandaTab> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _data = {};
  int? _processingLeaveId;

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
      final res = await widget.api.get('/doctor/home');
      if (!mounted) return;
      setState(() => _data = res);
      widget.onUnreadUpdated?.call((res['unread_notifications'] as num?)?.toInt() ?? 0);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _approveKsm(int id, String doctorName) async {
    final confirm = await showAzraConfirmDialog(
      context: context,
      title: 'Setujui Cuti Anggota KSM',
      message: 'Setujui pengajuan cuti $doctorName?',
      confirmText: 'Ya, Setujui',
      cancelText: 'Batal',
    );
    if (!confirm || !mounted) return;
    setState(() => _processingLeaveId = id);
    try {
      await widget.api.post('/doctor/leaves/$id/ksm-approve');
      if (!mounted) return;
      showAzraSnack(context, 'Pengajuan cuti anggota KSM disetujui.');
      await _load();
    } catch (e) {
      if (!mounted) return;
      showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _processingLeaveId = null);
    }
  }

  Future<void> _rejectKsm(int id, String doctorName) async {
    final noteCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final note = await showDialog<String>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => AlertDialog(
          title: const Text('Tolak Pengajuan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Atas nama: $doctorName', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                const SizedBox(height: 10),
                TextFormField(
                  controller: noteCtrl,
                  maxLines: 3,
                  maxLength: 500,
                  decoration: const InputDecoration(
                    hintText: 'Tuliskan alasan penolakan (5-500 karakter)...',
                  ),
                  validator: (v) {
                    final len = (v ?? '').trim().length;
                    if (len < 5) return 'Minimal 5 karakter.';
                    if (len > 500) return 'Maksimal 500 karakter.';
                    return null;
                  },
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFE11D48), foregroundColor: Colors.white),
              onPressed: () {
                if (formKey.currentState!.validate()) {
                  Navigator.pop(ctx, noteCtrl.text.trim());
                }
              },
              child: const Text('Kirim Penolakan'),
            ),
          ],
        ),
      ),
    );
    if (note == null) return;
    setState(() => _processingLeaveId = id);
    try {
      await widget.api.post('/doctor/leaves/$id/ksm-reject', body: {'reviewer_note': note});
      if (!mounted) return;
      showAzraSnack(context, 'Pengajuan cuti anggota KSM ditolak.');
      await _load();
    } catch (e) {
      if (!mounted) return;
      showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _processingLeaveId = null);
    }
  }

  String _formatDate(String? iso) {
    if (iso == null || iso.isEmpty) return '-';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final d = DateTime.tryParse(iso);
    if (d == null) return iso;
    return '${d.day} ${months[d.month - 1]} ${d.year}';
  }

  String _formatDateRange(String? startIso, String? endIso) {
    final s = _formatDate(startIso);
    final e = _formatDate(endIso);
    if (s == e) return s;
    return '$s – $e';
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              AzraLoadingButton(label: 'Muat Ulang', loading: false, onPressed: _load),
            ],
          ),
        ),
      );
    }

    final assignments = (_data['replacement_assignments'] as List<dynamic>? ?? []);
    final myPendingLeaves = (_data['my_pending_leaves'] as List<dynamic>? ?? []);
    final canApproveKsm = _data['can_approve_ksm'] == true;
    final ksmPending = (_data['ksm_pending_leaves'] as List<dynamic>? ?? []);
    final pendingCount = (_data['pending_leave_count'] as num?)?.toInt() ?? 0;
    final ksmName = (_data['doctor'] as Map<String, dynamic>?)?['ksm_name']?.toString() ?? 'KSM';

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (assignments.isNotEmpty) ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Expanded(
                  child: Text(
                    'Pemberitahuan Dokter Pengganti Cuti',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                ),
                AzraBadge(
                  text: '${assignments.length} Jadwal',
                  background: AzraColors.mint,
                  foreground: AzraColors.pine,
                ),
              ],
            ),
            const SizedBox(height: 10),
            ...assignments.map((item) {
              final map = item as Map<String, dynamic>;
              final roles = (map['assigned_roles'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: AzraCard(
                  accentColor: AzraColors.pine,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              map['doctor_name']?.toString() ?? '-',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                            ),
                          ),
                          AzraBadge.forStatus(map['status']?.toString() ?? 'pending'),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${_formatDateRange(map['start_date']?.toString(), map['end_date']?.toString())} • ${map['duration_days']} Hari',
                        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                      ),
                      if (roles.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: roles
                              .map((r) => AzraBadge(text: r, background: AzraColors.mint, foreground: AzraColors.pine))
                              .toList(),
                        ),
                      ],
                    ],
                  ),
                ),
              );
            }),
            const SizedBox(height: 12),
          ],
          if (canApproveKsm) ...[
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    'Approval Cuti Anggota $ksmName',
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                  ),
                ),
                const SizedBox(width: 8),
                AzraBadge(
                  text: '${ksmPending.length} Menunggu',
                  background: const Color(0xFFFEF3C7),
                  foreground: const Color(0xFF92400E),
                ),
              ],
            ),
            const SizedBox(height: 10),
            if (ksmPending.isEmpty)
              AzraCard(
                padding: const EdgeInsets.all(20),
                child: Text(
                  'Tidak ada pengajuan cuti anggota $ksmName yang menunggu persetujuan.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
                ),
              )
            else
              ...ksmPending.map((item) {
                final l = item as Map<String, dynamic>;
                final id = (l['id'] as num).toInt();
                final docName = l['doctor_name']?.toString() ?? '-';
                final busy = _processingLeaveId == id;
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: AzraCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(child: Text(docName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B)))),
                            const AzraBadge(
                              text: 'Menunggu Ketua KSM',
                              background: Color(0xFFFEF3C7),
                              foreground: Color(0xFF92400E),
                            ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Text(
                              _formatDateRange(l['start_date']?.toString(), l['end_date']?.toString()),
                              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                            ),
                            const Text(' • ', style: TextStyle(fontSize: 12, color: Color(0xFFCBD5E1))),
                            Text(
                              '${l['duration_days']} Hari',
                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AzraColors.pine),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        RichText(
                          text: TextSpan(
                            style: const TextStyle(fontSize: 12, color: Color(0xFF1E293B)),
                            children: [
                              const TextSpan(text: 'Alasan: ', style: TextStyle(color: Color(0xFF94A3B8))),
                              TextSpan(
                                text: '${l['custom_leave_reason'] ?? l['leave_reason_category'] ?? '-'}',
                                style: const TextStyle(fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFE2E8F0).withValues(alpha: 0.7)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Pengganti Poli: ${l['poli_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                              Text('Pengganti IGD: ${l['igd_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                              Text('Pengganti Visite: ${l['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                            ],
                          ),
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: AzraLoadingButton(
                                label: 'Setuju',
                                loading: busy,
                                backgroundColor: const Color(0xFF059669),
                                icon: Icons.check,
                                onPressed: () => _approveKsm(id, docName),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: busy ? null : () => _rejectKsm(id, docName),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: const Color(0xFFE11D48),
                                  side: const BorderSide(color: Color(0xFFFDA4AF)),
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                icon: const Icon(Icons.close, size: 16),
                                label: const Text('Tolak', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              }),
            const SizedBox(height: 14),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Expanded(
                child: Text('Menunggu Persetujuan', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
              ),
              const SizedBox(width: 8),
              AzraBadge(
                text: '${myPendingLeaves.length} Menunggu',
                background: const Color(0xFFFEF3C7),
                foreground: const Color(0xFF92400E),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (myPendingLeaves.isEmpty)
            const AzraCard(
              padding: EdgeInsets.all(20),
              child: Text(
                'Tidak ada pengajuan cuti yang sedang menunggu persetujuan.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
              ),
            )
          else
            ...myPendingLeaves.map((item) {
              final l = item as Map<String, dynamic>;
              final steps = (l['approvals'] as List<dynamic>? ?? [])
                  .where((a) => (a as Map<String, dynamic>)['status'] != 'skipped')
                  .toList();
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: AzraCard(
                  accentColor: AzraColors.pine,
                  onTap: widget.onOpenRiwayatCuti,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              '${l['custom_leave_reason'] ?? l['leave_reason_category'] ?? '-'}',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                            ),
                          ),
                          AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${_formatDateRange(l['start_date']?.toString(), l['end_date']?.toString())} • ${l['duration_days']} Hari',
                        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                      ),
                      if (steps.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: steps.map((rawStep) {
                            final step = rawStep as Map<String, dynamic>;
                            final approved = step['status'] == 'approved';
                            final roleName = step['role_name']?.toString() ?? '-';
                            return AzraBadge(
                              text: approved ? '$roleName: Sudah Disetujui' : '$roleName: Belum Disetujui',
                              background: approved ? const Color(0xFFECFDF5) : AzraColors.mint,
                              foreground: approved ? const Color(0xFF047857) : AzraColors.pine,
                            );
                          }).toList(),
                        ),
                      ],
                    ],
                  ),
                ),
              );
            }),
          const SizedBox(height: 14),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Aksi Cepat', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
              if (pendingCount > 0)
                AzraBadge(
                  text: '$pendingCount Menunggu Persetujuan',
                  background: const Color(0xFFFEF3C7),
                  foreground: const Color(0xFF92400E),
                ),
            ],
          ),
          const SizedBox(height: 10),
          AzraCard(
            padding: const EdgeInsets.all(18),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: AzraColors.mint,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.calendar_today_outlined, color: AzraColors.pine, size: 22),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Ajukan Cuti Praktik Dokter',
                        style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5, color: Color(0xFF1E293B)),
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 10,
                        runSpacing: 8,
                        children: [
                          ElevatedButton.icon(
                            onPressed: widget.onOpenAjukanCuti,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AzraColors.pine,
                              foregroundColor: Colors.white,
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            icon: const Icon(Icons.add, size: 17),
                            label: const Text('Ajukan Cuti Sekarang', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                          ),
                          ElevatedButton(
                            onPressed: widget.onOpenRiwayatCuti,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF1F5F9),
                              foregroundColor: const Color(0xFF334155),
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Riwayat Cuti', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12.5)),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
