import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';

class PasienTab extends StatefulWidget {
  final ApiClient api;

  const PasienTab({super.key, required this.api});

  @override
  State<PasienTab> createState() => _PasienTabState();
}

class _PasienTabState extends State<PasienTab> {
  bool _loading = true;
  String _status = '';
  Map<String, dynamic> _counts = {};
  List<dynamic> _items = [];
  int? _updatingId;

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
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          width: double.infinity,
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              _chip('Semua (${_counts['all'] ?? 0})', ''),
              _chip('Belum Visite (${_counts['belum_visit'] ?? 0})', 'belum_visit'),
              _chip('Sudah Visite (${_counts['sudah_visit'] ?? 0})', 'sudah_visit'),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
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
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Expanded(
                                        child: Text(
                                          p['full_name']?.toString() ?? '-',
                                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                                        ),
                                      ),
                                      AzraBadge.forStatus(status),
                                    ],
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    '${p['location_label']} • ${p['medical_record_no']} • ${v['visit_date']} ${v['scheduled_time'] ?? ''} WIB',
                                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                  ),
                                  const SizedBox(height: 10),
                                  SizedBox(
                                    width: double.infinity,
                                    child: AzraLoadingButton(
                                      label: done ? 'Tandai Belum Visite' : 'Tandai Sudah Visite',
                                      loading: _updatingId == id,
                                      backgroundColor: done ? const Color(0xFF475569) : AzraColors.pine,
                                      onPressed: () => _toggleVisit(id, done ? 'belum_visit' : 'sudah_visit'),
                                    ),
                                  ),
                                ],
                              ),
                            );
                          },
                        ),
                ),
        ),
      ],
    );
  }

  Widget _chip(String label, String val) {
    final active = _status == val;
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : const Color(0xFF334155))),
      selected: active,
      selectedColor: AzraColors.pine,
      backgroundColor: const Color(0xFFF1F5F9),
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _status = val);
        _load();
      },
    );
  }
}
