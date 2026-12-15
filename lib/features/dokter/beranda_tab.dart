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
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Setujui Cuti Anggota KSM', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: Text('Setujui pengajuan cuti $doctorName?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Ya, Setujui')),
        ],
      ),
    );
    if (confirm != true) return;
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
    final canApproveKsm = _data['can_approve_ksm'] == true;
    final ksmPending = (_data['ksm_pending_leaves'] as List<dynamic>? ?? []);
    final pendingCount = (_data['pending_leave_count'] as num?)?.toInt() ?? 0;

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
                        '${map['start_date']} s/d ${map['end_date']} • ${map['duration_days']} Hari',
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
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Expanded(
                  child: Text(
                    'Approval Cuti Anggota KSM',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                ),
                AzraBadge(
                  text: '${ksmPending.length} Menunggu',
                  background: const Color(0xFFFEF3C7),
                  foreground: const Color(0xFF92400E),
                ),
              ],
            ),
            const SizedBox(height: 10),
            if (ksmPending.isEmpty)
              const AzraCard(
                child: Text(
                  'Tidak ada pengajuan cuti anggota KSM yang menunggu persetujuan.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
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
                            Expanded(child: Text(docName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13))),
                            AzraBadge.forStatus('pending'),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${l['start_date']} s/d ${l['end_date']} • ${l['duration_days']} Hari',
                          style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'Alasan: ${l['custom_leave_reason'] ?? l['leave_reason_category']}',
                          style: const TextStyle(fontSize: 12),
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
            const SizedBox(height: 12),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Aksi Cepat', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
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
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Ajukan Cuti Praktik Dokter',
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Pilih tanggal, kategori alasan, dan tentukan dokter pengganti satu KSM dengan cepat.',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: AzraLoadingButton(
                        label: 'Ajukan Cuti',
                        loading: false,
                        icon: Icons.add,
                        onPressed: widget.onOpenAjukanCuti,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton(
                        onPressed: widget.onOpenRiwayatCuti,
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Riwayat Cuti', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
