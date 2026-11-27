import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/theme/app_theme.dart';
import '../../core/data/app_data_source.dart';
import '../../core/models/models.dart';

class JasmedScreen extends StatefulWidget {
  const JasmedScreen({super.key});

  @override
  State<JasmedScreen> createState() => _JasmedScreenState();
}

class _JasmedScreenState extends State<JasmedScreen> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedFilter = 0; // 0: Semua, 1: Verifikasi, 2: Pending, 3: Cair
  late bool _hideAmount;
  final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

  @override
  void initState() {
    super.initState();
    _hideAmount = _dataSource.hideJasmedAmount;
  }

  String _formatAmount(double amount) {
    if (_hideAmount) return 'Rp ••••••••';
    return currencyFormat.format(amount);
  }

  @override
  Widget build(BuildContext context) {
    final list = _dataSource.jasmedList.where((item) {
      if (_selectedFilter == 1 && item.status != 'terverifikasi') return false;
      if (_selectedFilter == 2 && item.status != 'pending') return false;
      if (_selectedFilter == 3 && item.status != 'cair') return false;
      return true;
    }).toList();

    double totalKlaim = 0;
    double totalPending = 0;
    double totalCair = 0;
    for (var item in _dataSource.jasmedList) {
      totalKlaim += item.amount;
      if (item.status == 'pending') totalPending += item.amount;
      if (item.status == 'cair') totalCair += item.amount;
    }

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Transparansi Jasa Medis'),
        actions: [
          IconButton(
            icon: Icon(
              _hideAmount ? Icons.visibility_off_outlined : Icons.visibility_outlined,
              color: AppColors.textDark,
            ),
            onPressed: () {
              setState(() {
                _hideAmount = !_hideAmount;
                _dataSource.hideJasmedAmount = _hideAmount;
              });
            },
          ),
        ],
      ),
      body: Column(
        children: [
          // SUMMARY HERO CARD (Dark Pine #074033)
          Padding(
            padding: const EdgeInsets.all(16),
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppColors.darkPine,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _buildSummaryColumn('Total Klaim', _formatAmount(totalKlaim)),
                      Container(height: 36, width: 1, color: Colors.white24),
                      _buildSummaryColumn('Pending', _formatAmount(totalPending)),
                      Container(height: 36, width: 1, color: Colors.white24),
                      _buildSummaryColumn('Sudah Cair', _formatAmount(totalCair)),
                    ],
                  ),
                ],
              ),
            ),
          ),

          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Row(
              children: [
                _buildFilterChip('Semua', 0),
                const SizedBox(width: 8),
                _buildFilterChip('Verifikasi', 1),
                const SizedBox(width: 8),
                _buildFilterChip('Pending', 2),
                const SizedBox(width: 8),
                _buildFilterChip('Cair', 3),
              ],
            ),
          ),
          const SizedBox(height: 8),

          // Items List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              itemCount: list.length,
              itemBuilder: (context, idx) {
                final item = list[idx];
                Color badgeBg = AppColors.pendingBg;
                Color badgeText = AppColors.pendingText;
                String labelStatus = 'PENDING';

                if (item.status == 'terverifikasi') {
                  badgeBg = AppColors.mintAccent;
                  badgeText = AppColors.primaryPine;
                  labelStatus = 'TERVERIFIKASI';
                } else if (item.status == 'cair') {
                  badgeBg = AppColors.successBg;
                  badgeText = AppColors.successText;
                  labelStatus = 'CAIR';
                }

                return Card(
                  margin: const EdgeInsets.only(bottom: 12),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                item.serviceType,
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: AppColors.textDark),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: badgeBg,
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Text(
                                labelStatus,
                                style: TextStyle(color: badgeText, fontSize: 10, fontWeight: FontWeight.bold),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${item.patientLabel} • ${item.serviceDate}',
                          style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              _formatAmount(item.amount),
                              style: const TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: AppColors.darkPine,
                              ),
                            ),
                            TextButton(
                              onPressed: () {
                                showModalBottomSheet(
                                  context: context,
                                  shape: const RoundedRectangleBorder(
                                    borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
                                  ),
                                  builder: (_) => _buildDetailBottomSheet(item),
                                );
                              },
                              child: const Text('Lihat Rincian', style: TextStyle(fontSize: 12, color: AppColors.primaryPine)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryColumn(String title, String val) {
    return Expanded(
      child: Column(
        children: [
          Text(title, style: const TextStyle(color: Colors.white70, fontSize: 11)),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(
              val,
              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String label, int index) {
    final isSelected = _selectedFilter == index;
    return GestureDetector(
      onTap: () => setState(() => _selectedFilter = index),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primaryPine : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected ? AppColors.primaryPine : AppColors.cardBorder,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: isSelected ? Colors.white : AppColors.textDark,
            fontSize: 12,
            fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
          ),
        ),
      ),
    );
  }

  Widget _buildDetailBottomSheet(JasmedItemModel item) {
    return Container(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Rincian Jasa Medis', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
              IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close)),
            ],
          ),
          const Divider(),
          const SizedBox(height: 8),
          _buildRow('Jenis Tindakan', item.serviceType),
          _buildRow('Pasien / Ruangan', item.patientLabel),
          _buildRow('Tanggal Layanan', item.serviceDate),
          _buildRow('Nominal', currencyFormat.format(item.amount)),
          _buildRow('Status Klaim', item.status.toUpperCase()),
          if (item.verifiedAt != null) _buildRow('Diverifikasi Pada', item.verifiedAt!),
          if (item.disbursedAt != null) _buildRow('Dicairkan Pada', item.disbursedAt!),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  Widget _buildRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: AppColors.textMuted, fontSize: 13)),
          Text(value, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
        ],
      ),
    );
  }
}
