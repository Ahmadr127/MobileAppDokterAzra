import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/model/models.dart';
import '../../inti/tema/app_theme.dart';

class JasmedScreen extends StatefulWidget {
  const JasmedScreen({super.key});

  @override
  State<JasmedScreen> createState() => _JasmedScreenState();
}

class _JasmedScreenState extends State<JasmedScreen> {
  final AppDataSource _dataSource = AppDataSource();
  String _statusFilter = 'all';

  String _formatRp(double amount) {
    if (_dataSource.hideJasmedAmount) return 'Rp ••••••••';
    final formatter = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    return formatter.format(amount);
  }

  String _currentPeriod() {
    final now = DateTime.now();
    return '${now.year}-${now.month.toString().padLeft(2, '0')}';
  }

  String _formatIndoDate(String? raw) {
    if (raw == null || raw.isEmpty) return '-';
    final dt = DateTime.tryParse(raw);
    if (dt == null) return raw;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final local = dt.toLocal();
    return '${local.day.toString().padLeft(2, '0')} ${months[local.month - 1]} ${local.year}';
  }

  @override
  Widget build(BuildContext context) {
    final all = _dataSource.jasmedList;
    final totalKlaim = all.fold<double>(0, (sum, i) => sum + i.amount);
    final totalPending = all.where((i) => i.status == 'pending').fold<double>(0, (sum, i) => sum + i.amount);
    final totalCair = all.where((i) => i.status == 'cair').fold<double>(0, (sum, i) => sum + i.amount);

    final filtered = _statusFilter == 'all'
        ? all
        : all.where((i) => i.status == _statusFilter).toList();

    return Column(
      children: [
        Container(
          color: AppColors.lightSurface,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [AppColors.darkPine, AppColors.primaryPine],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(18),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.primaryPine.withValues(alpha: 0.2),
                      blurRadius: 14,
                      offset: const Offset(0, 5),
                    ),
                  ],
                ),
                child: Column(
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            const Text('Rekapitulasi Jasa Medis', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFFA7F3D0))),
                            const SizedBox(width: 8),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                              decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(20)),
                              child: Text('Periode ${_currentPeriod()}', style: const TextStyle(fontSize: 11, color: Color(0xFFD1FAE5), fontWeight: FontWeight.w500)),
                            ),
                          ],
                        ),
                        InkWell(
                          borderRadius: BorderRadius.circular(8),
                          onTap: () => setState(() => _dataSource.hideJasmedAmount = !_dataSource.hideJasmedAmount),
                          child: Container(
                            padding: const EdgeInsets.all(6),
                            decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)),
                            child: Icon(
                              _dataSource.hideJasmedAmount ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                              color: const Color(0xFFD1FAE5),
                              size: 18,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.only(top: 12),
                      decoration: BoxDecoration(border: Border(top: BorderSide(color: Colors.white.withValues(alpha: 0.15)))),
                      child: Row(
                        children: [
                          Expanded(child: _summaryCol('Total Klaim', _formatRp(totalKlaim), Colors.white)),
                          Container(width: 1, height: 34, color: Colors.white.withValues(alpha: 0.15)),
                          Expanded(child: _summaryCol('Pending', _formatRp(totalPending), const Color(0xFFFCD34D))),
                          Container(width: 1, height: 34, color: Colors.white.withValues(alpha: 0.15)),
                          Expanded(child: _summaryCol('Sudah Cair', _formatRp(totalCair), const Color(0xFF6EE7B7))),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                height: 36,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    _filterChip('all', 'Semua'),
                    const SizedBox(width: 8),
                    _filterChip('terverifikasi', 'Verifikasi'),
                    const SizedBox(width: 8),
                    _filterChip('pending', 'Menunggu'),
                    const SizedBox(width: 8),
                    _filterChip('cair', 'Cair'),
                  ],
                ),
              ),
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.cardBorder),
        Expanded(
          child: RefreshIndicator(
            color: AppColors.primaryPine,
            onRefresh: () async {
              await _dataSource.fetchJasmed();
              if (mounted) setState(() {});
            },
            child: filtered.isEmpty
                ? ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(vertical: 42, horizontal: 16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: AppColors.cardBorder),
                        ),
                        child: const Text(
                          'Belum ada data rincian jasa medis untuk periode ini.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 13, color: AppColors.textMuted),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: filtered.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (_, index) => _jasmedCard(filtered[index]),
                  ),
          ),
        ),
      ],
    );
  }

  Widget _summaryCol(String label, String val, Color color) {
    return Column(
      children: [
        Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFFD1FAE5))),
        const SizedBox(height: 4),
        Text(val, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: color)),
      ],
    );
  }

  Widget _filterChip(String key, String label) {
    final active = _statusFilter == key;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      showCheckmark: false,
      onSelected: (_) => setState(() => _statusFilter = key),
      selectedColor: AppColors.primaryPine,
      backgroundColor: Colors.white,
      side: BorderSide(color: active ? AppColors.primaryPine : AppColors.cardBorder),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      labelStyle: TextStyle(
        fontSize: 12,
        fontWeight: FontWeight.w600,
        color: active ? Colors.white : AppColors.textMuted,
      ),
    );
  }

  Widget _jasmedCard(JasmedItemModel item) {
    Color badgeBg = AppColors.pendingBg;
    Color badgeText = AppColors.pendingText;
    String badgeLabel = 'Menunggu Verif';
    if (item.status == 'cair') {
      badgeBg = AppColors.successBg;
      badgeText = AppColors.successText;
      badgeLabel = 'Sudah Cair';
    } else if (item.status == 'terverifikasi') {
      badgeBg = AppColors.mintAccent;
      badgeText = AppColors.primaryPine;
      badgeLabel = 'Terverifikasi';
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item.serviceType, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        const Icon(Icons.person_outline_rounded, size: 14, color: AppColors.textMuted),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(item.patientLabel, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: AppColors.textMuted)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Text(_formatRp(item.amount), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.primaryPine)),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.only(top: 10),
            decoration: const BoxDecoration(border: Border(top: BorderSide(color: Color(0xFFF1F5F9)))),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(20)),
                  child: Text(badgeLabel, style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: badgeText)),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text('Layanan: ${_formatIndoDate(item.serviceDate)}', style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
                    Text(
                      'Verif: ${item.verifiedAt != null ? _formatIndoDate(item.verifiedAt) : 'Belum verif'}',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: item.verifiedAt != null ? AppColors.primaryPine : AppColors.textMuted),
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
