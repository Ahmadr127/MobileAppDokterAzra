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

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Column(
          children: [
            Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              width: double.infinity,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Riwayat Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                      AzraBadge(
                        text: 'Cuti Terpakai: $_usedLeaveDays Hari',
                        background: AzraColors.mint,
                        foreground: AzraColors.pine,
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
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
                                  onTap: () => showAzraLeaveTimelineSheet(context, l),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Expanded(
                                            child: Text(
                                              '${l['start_date']} s/d ${l['end_date']} (${l['duration_days']} Hari)',
                                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                            ),
                                          ),
                                          AzraBadge.forStatus(status),
                                        ],
                                      ),
                                      if (approvals.isNotEmpty) ...[
                                        const SizedBox(height: 8),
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
                                            final text = st == 'approved'
                                                ? '$roleName: Sudah Disetujui'
                                                : (st == 'rejected' ? '$roleName: Ditolak' : '$roleName: Belum Disetujui');
                                            return AzraBadge(
                                              text: text,
                                              background: st == 'approved'
                                                  ? const Color(0xFFDCFCE7)
                                                  : (st == 'rejected' ? const Color(0xFFFFE4E6) : const Color(0xFFFEF3C7)),
                                              foreground: st == 'approved'
                                                  ? const Color(0xFF166534)
                                                  : (st == 'rejected' ? const Color(0xFF9F1239) : const Color(0xFF92400E)),
                                            );
                                          }).toList(),
                                        ),
                                      ],
                                      const SizedBox(height: 8),
                                      Text(
                                        'Alasan: ${l['custom_leave_reason'] ?? l['leave_reason_category']}',
                                        style: const TextStyle(fontSize: 12),
                                      ),
                                      const SizedBox(height: 6),
                                      Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.all(10),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFF8FAFC),
                                          borderRadius: BorderRadius.circular(10),
                                          border: Border.all(color: AzraColors.border),
                                        ),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text('Poli: ${l['poli_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11)),
                                            Text('IGD: ${l['igd_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11)),
                                            Text('Visite: ${l['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11)),
                                          ],
                                        ),
                                      ),
                                      if (note != null && note.isNotEmpty) ...[
                                        const SizedBox(height: 8),
                                        Text(
                                          '${status == 'dibatalkan' ? 'Alasan Pembatalan' : 'Catatan Peninjau'}: $note',
                                          style: const TextStyle(fontSize: 11, color: Color(0xFF92400E), fontStyle: FontStyle.italic),
                                        ),
                                      ],
                                      const SizedBox(height: 10),
                                      Row(
                                        children: [
                                          Expanded(
                                            child: OutlinedButton.icon(
                                              onPressed: () => showAzraLeaveTimelineSheet(context, l),
                                              icon: const Icon(Icons.timeline, size: 16),
                                              label: const Text('Alur & Detail', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                              style: OutlinedButton.styleFrom(
                                                foregroundColor: AzraColors.pine,
                                                side: const BorderSide(color: AzraColors.border),
                                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                              ),
                                            ),
                                          ),
                                          if (canPrint) ...[
                                            const SizedBox(width: 8),
                                            Expanded(
                                              child: OutlinedButton.icon(
                                                onPressed: () => widget.api.openExternalUrl('${widget.api.webRootUrl}/cuti/$id/pdf'),
                                                icon: const Icon(Icons.picture_as_pdf_outlined, size: 16),
                                                label: const Text('Surat PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                                style: OutlinedButton.styleFrom(
                                                  foregroundColor: AzraColors.dark,
                                                  side: const BorderSide(color: AzraColors.border),
                                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                      if (canCancel) ...[
                                        const SizedBox(height: 8),
                                        SizedBox(
                                          width: double.infinity,
                                          child: AzraLoadingButton(
                                            label: 'Batalkan Pengajuan',
                                            loading: _cancellingId == id,
                                            backgroundColor: const Color(0xFFE11D48),
                                            icon: Icons.close,
                                            onPressed: () => _cancelLeave(id),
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
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: active ? Colors.white : const Color(0xFF334155))),
      selected: active,
      selectedColor: AzraColors.pine,
      backgroundColor: const Color(0xFFF1F5F9),
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _status = val);
        load();
      },
    );
  }
}
