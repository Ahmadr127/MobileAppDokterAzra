import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';

class JasmedTab extends StatefulWidget {
  final ApiClient api;

  const JasmedTab({super.key, required this.api});

  @override
  State<JasmedTab> createState() => _JasmedTabState();
}

class _JasmedTabState extends State<JasmedTab> {
  bool _loading = true;
  bool _masked = false;
  String _status = '';
  Map<String, dynamic> _counts = {};
  Map<String, dynamic> _totals = {};
  List<dynamic> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await widget.api.get('/doctor/jasmed', query: {
        if (_status.isNotEmpty) 'status': _status,
      });
      if (!mounted) return;
      setState(() {
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _totals = res['totals'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      });
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _formatRp(num? amount) {
    if (_masked) return 'Rp •••••••';
    final intVal = (amount ?? 0).round();
    final str = intVal.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.');
    return 'Rp $str';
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
              const Text('Rekapitulasi Jasa Medis', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [AzraColors.dark, AzraColors.pine],
                  ),
                  borderRadius: BorderRadius.circular(16),
                  boxShadow: [
                    BoxShadow(
                      color: AzraColors.dark.withValues(alpha: 0.22),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Sudah Cair', style: TextStyle(fontSize: 12, color: const Color(0xFFD1FAE5).withValues(alpha: 0.85), fontWeight: FontWeight.w600)),
                        const SizedBox(height: 4),
                        Text(
                          _formatRp((_totals['cair'] ?? _totals['all']) as num?),
                          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF6EE7B7)),
                        ),
                      ],
                    ),
                    Container(
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: IconButton(
                        icon: Icon(_masked ? Icons.visibility_off_outlined : Icons.visibility_outlined, color: const Color(0xFFD1FAE5), size: 20),
                        onPressed: () => setState(() => _masked = !_masked),
                        tooltip: _masked ? 'Tampilkan Nominal' : 'Samarkan Nominal',
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _chip('Semua (${_counts['all'] ?? 0})', ''),
                  _chip('Proses (${_counts['pending'] ?? 0})', 'pending'),
                  _chip('Verifikasi (${_counts['terverifikasi'] ?? 0})', 'terverifikasi'),
                  _chip('Cair (${_counts['cair'] ?? 0})', 'cair'),
                ],
              ),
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
                            Center(child: Text('Belum ada data jasa medis.', style: TextStyle(color: Color(0xFF94A3B8)))),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _items.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final j = _items[idx] as Map<String, dynamic>;
                            return AzraCard(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Expanded(
                                        child: Text(
                                          j['service_type']?.toString() ?? '-',
                                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                        ),
                                      ),
                                      AzraBadge.forStatus(j['status']?.toString() ?? 'pending'),
                                    ],
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'Pasien: ${j['patient_label'] ?? '-'} • ${j['service_date'] ?? '-'}',
                                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    _formatRp(j['amount'] as num?),
                                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: AzraColors.dark),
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
