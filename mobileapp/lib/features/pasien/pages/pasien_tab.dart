import 'dart:async';
import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/widgets/azra_widgets.dart';

class PasienTab extends StatefulWidget {
  final ApiClient api;

  const PasienTab({super.key, required this.api});

  @override
  State<PasienTab> createState() => _PasienTabState();
}

class _PasienTabState extends State<PasienTab> {
  bool _loading = true;
  String _status = '';
  String _search = '';
  Timer? _debounce;
  final _searchCtrl = TextEditingController();
  Map<String, dynamic> _counts = {};
  List<dynamic> _items = [];
  int? _updatingId;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await widget.api.get('/doctor/visits', query: {
        if (_status.isNotEmpty) 'status': _status,
        if (_search.length >= 2) 'search': _search,
      });
      if (!mounted) return;
      setState(() {
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      });
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _toggleVisit(int id, String nextStatus) async {
    final toDone = nextStatus == 'sudah_visit';
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: toDone ? 'Konfirmasi Selesai Visite' : 'Batalkan Status Visite',
      message: toDone
          ? 'Tandai pasien ini sudah selesai divisite?'
          : 'Kembalikan status pasien ini menjadi Belum Visite?',
      confirmText: toDone ? 'Ya, Sudah Visite' : 'Ya, Batalkan',
      cancelText: 'Tidak',
      isDanger: !toDone,
    );
    if (!confirmed || !mounted) return;
    setState(() => _updatingId = id);
    try {
      await widget.api.patch('/doctor/visits/$id/status', body: {'visit_status': nextStatus});
      if (!mounted) return;
      showAzraSnack(context, 'Status visite berhasil diperbarui.');
      await _load();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _updatingId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Container(
          color: AzraColors.surface,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          width: double.infinity,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Daftar Pasien Aktif', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
              const SizedBox(height: 10),
              TextField(
                controller: _searchCtrl,
                decoration: InputDecoration(
                  prefixIcon: const Icon(Icons.search, size: 19),
                  hintText: 'Cari nama pasien atau No. RM (min. 2 huruf)...',
                  fillColor: Colors.white,
                  isDense: true,
                  suffixIcon: _search.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.close, size: 16),
                          onPressed: () {
                            _searchCtrl.clear();
                            setState(() => _search = '');
                            _load();
                          },
                        )
                      : null,
                ),
                onChanged: (v) {
                  _debounce?.cancel();
                  _debounce = Timer(const Duration(milliseconds: 280), () {
                    setState(() => _search = v.trim());
                    _load();
                  });
                },
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _chip('Semua Pasien (${_counts['all'] ?? 0})', ''),
                  _chip('Belum Visite (${_counts['belum_visit'] ?? 0})', 'belum_visit'),
                  _chip('Sudah Visite (${_counts['sudah_visit'] ?? 0})', 'sudah_visit'),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child: AnimatedSwitcher(
            duration: const Duration(milliseconds: 220),
            child: _loading
                ? const AzraListSkeleton(key: ValueKey('pasien-loading'))
                : RefreshIndicator(
                  onRefresh: _load,
                  child: _items.isEmpty
                      ? ListView(
                          children: const [
                            SizedBox(height: 80),
                            Center(child: Text('Belum ada jadwal visite pasien.', style: TextStyle(color: Color(0xFF94A3B8)))),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _items.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final v = _items[idx] as Map<String, dynamic>;
                            final p = v['patient'] as Map<String, dynamic>? ?? {};
                            final id = (v['id'] as num).toInt();
                            final status = v['visit_status']?.toString() ?? 'belum_visit';
                            final done = status == 'sudah_visit';
                            return AzraCard(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Flexible(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                          decoration: BoxDecoration(
                                            color: AzraColors.mint.withValues(alpha: 0.7),
                                            borderRadius: BorderRadius.circular(8),
                                          ),
                                          child: Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              const Icon(Icons.apartment_outlined, size: 14, color: AzraColors.pine),
                                              const SizedBox(width: 6),
                                              Flexible(
                                                child: Text(
                                                  p['location_label']?.toString() ?? '-',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AzraColors.pine),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: done ? const Color(0xFFECFDF5) : const Color(0xFFFFFBEB),
                                          borderRadius: BorderRadius.circular(999),
                                          border: Border.all(color: done ? const Color(0xFFA7F3D0) : const Color(0xFFFDE68A)),
                                        ),
                                        child: Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Container(
                                              width: 6,
                                              height: 6,
                                              decoration: BoxDecoration(
                                                color: done ? const Color(0xFF10B981) : const Color(0xFFF59E0B),
                                                shape: BoxShape.circle,
                                              ),
                                            ),
                                            const SizedBox(width: 6),
                                            Text(
                                              done ? 'Sudah Visite' : 'Belum Visite',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w700,
                                                color: done ? const Color(0xFF047857) : const Color(0xFFB45309),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 12),
                                  Text(
                                    p['full_name']?.toString() ?? '-',
                                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5, color: Color(0xFF1E293B)),
                                  ),
                                  const SizedBox(height: 4),
                                  Wrap(
                                    crossAxisAlignment: WrapCrossAlignment.center,
                                    spacing: 6,
                                    runSpacing: 4,
                                    children: [
                                      Text(
                                        p['medical_record_no']?.toString() ?? '-',
                                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                                      ),
                                      const Text('•', style: TextStyle(color: Color(0xFFCBD5E1))),
                                      Text(
                                        '${p['age_years'] ?? '-'} Th (${p['gender'] == 'L' ? 'L' : 'P'})',
                                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                      ),
                                      if (p['care_type'] != null) ...[
                                        const Text('•', style: TextStyle(color: Color(0xFFCBD5E1))),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFF1F5F9),
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            p['care_type'].toString(),
                                            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w500, color: Color(0xFF334155)),
                                          ),
                                        ),
                                      ],
                                      if (v['scheduled_time'] != null) ...[
                                        const Text('•', style: TextStyle(color: Color(0xFFCBD5E1))),
                                        Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            const Icon(Icons.access_time, size: 13, color: Color(0xFF94A3B8)),
                                            const SizedBox(width: 3),
                                            Text(
                                              '${v['scheduled_time']} WIB',
                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: Color(0xFF475569)),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ],
                                  ),
                                  if ((p['clinical_note']?.toString().isNotEmpty ?? false)) ...[
                                    const SizedBox(height: 12),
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
                                          const Text('Catatan Klinis', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B))),
                                          const SizedBox(height: 2),
                                          Text(p['clinical_note'].toString(), style: const TextStyle(fontSize: 12, color: Color(0xFF1E293B), height: 1.4)),
                                        ],
                                      ),
                                    ),
                                  ],
                                  const SizedBox(height: 12),
                                  if (!done)
                                    SizedBox(
                                      width: double.infinity,
                                      child: AzraLoadingButton(
                                        label: 'Tandai Sudah Visite',
                                        icon: Icons.check,
                                        loading: _updatingId == id,
                                        backgroundColor: AzraColors.pine,
                                        onPressed: () => _toggleVisit(id, 'sudah_visit'),
                                      ),
                                    )
                                  else
                                    InkWell(
                                      borderRadius: BorderRadius.circular(12),
                                      onTap: _updatingId == id ? null : () => _toggleVisit(id, 'belum_visit'),
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFECFDF5).withValues(alpha: 0.85),
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(color: const Color(0xFFA7F3D0).withValues(alpha: 0.8)),
                                        ),
                                        child: Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            const Row(
                                              children: [
                                                Icon(Icons.check_circle, size: 17, color: Color(0xFF059669)),
                                                SizedBox(width: 8),
                                                Text(
                                                  'Pemeriksaan Visite Selesai',
                                                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF065F46)),
                                                ),
                                              ],
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: Colors.white,
                                                borderRadius: BorderRadius.circular(6),
                                                border: Border.all(color: const Color(0xFFA7F3D0)),
                                              ),
                                              child: Text(
                                                v['visited_time'] != null ? '${v['visited_time']} WIB' : 'Hari ini',
                                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF047857)),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                            );
                          },
                        ),
                ),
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
        _load();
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
