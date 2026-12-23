import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/azra_widgets.dart';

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
          child: AnimatedSwitcher(
            duration: const Duration(milliseconds: 220),
            child: _loading
                ? const AzraListSkeleton(key: ValueKey('jasmed-loading'))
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
                            final status = j['status']?.toString() ?? 'pending';
                            final isCair = status == 'cair';
                            final isVerif = status == 'terverifikasi';
                            final stBg = isCair
                                ? const Color(0xFFECFDF5)
                                : (isVerif ? AzraColors.mint : const Color(0xFFFFFBEB));
                            final stFg = isCair
                                ? const Color(0xFF047857)
                                : (isVerif ? AzraColors.pine : const Color(0xFFB45309));
                            final stBorder = isCair
                                ? const Color(0xFFA7F3D0)
                                : (isVerif ? AzraColors.pine.withValues(alpha: 0.25) : const Color(0xFFFDE68A));
                            final stDot = isCair
                                ? const Color(0xFF10B981)
                                : (isVerif ? AzraColors.pine : const Color(0xFFF59E0B));
                            final stLabel = isCair ? 'Cair' : (isVerif ? 'Verifikasi' : 'Proses');

                            return AzraCard(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              j['service_type']?.toString() ?? '-',
                                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5, color: Color(0xFF1E293B)),
                                            ),
                                            const SizedBox(height: 4),
                                            Row(
                                              children: [
                                                const Icon(Icons.person_outline, size: 14, color: Color(0xFF94A3B8)),
                                                const SizedBox(width: 5),
                                                Expanded(
                                                  child: Text(
                                                    j['patient_label']?.toString() ?? '-',
                                                    maxLines: 1,
                                                    overflow: TextOverflow.ellipsis,
                                                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: Color(0xFF64748B)),
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Text(
                                        _formatRp(j['amount'] as num?),
                                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5, color: AzraColors.pine),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 12),
                                  const Divider(height: 1, color: Color(0xFFF1F5F9)),
                                  const SizedBox(height: 12),
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: stBg,
                                          borderRadius: BorderRadius.circular(999),
                                          border: Border.all(color: stBorder),
                                        ),
                                        child: Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Container(width: 6, height: 6, decoration: BoxDecoration(color: stDot, shape: BoxShape.circle)),
                                            const SizedBox(width: 6),
                                            Text(stLabel, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: stFg)),
                                          ],
                                        ),
                                      ),
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          RichText(
                                            text: TextSpan(
                                              style: const TextStyle(fontSize: 11, color: Color(0xFF475569)),
                                              children: [
                                                const TextSpan(text: 'Layanan: ', style: TextStyle(color: Color(0xFF94A3B8))),
                                                TextSpan(text: AzraFormatters.formatShortDate(j['service_date']?.toString()), style: const TextStyle(fontWeight: FontWeight.w500)),
                                              ],
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          RichText(
                                            text: TextSpan(
                                              style: const TextStyle(fontSize: 11),
                                              children: [
                                                const TextSpan(text: 'Verif: ', style: TextStyle(color: Color(0xFF94A3B8))),
                                                TextSpan(
                                                  text: j['verified_at'] != null ? j['verified_at'].toString() : 'Belum verif',
                                                  style: TextStyle(
                                                    fontWeight: FontWeight.w600,
                                                    color: j['verified_at'] != null ? AzraColors.pine : const Color(0xFF94A3B8),
                                                    fontStyle: j['verified_at'] != null ? FontStyle.normal : FontStyle.italic,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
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
