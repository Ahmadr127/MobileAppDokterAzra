import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/data/app_data_source.dart';
import 'create_leave_screen.dart';

class LeavesScreen extends StatefulWidget {
  const LeavesScreen({super.key});

  @override
  State<LeavesScreen> createState() => _LeavesScreenState();
}

class _LeavesScreenState extends State<LeavesScreen> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedFilter = 0; // 0: Semua, 1: Pending, 2: Disetujui, 3: Ditolak

  @override
  Widget build(BuildContext context) {
    final quota = _dataSource.currentDoctor.annualLeaveQuota;
    final leaves = _dataSource.leaveRequests.where((item) {
      if (_selectedFilter == 1 && item.status != 'pending') return false;
      if (_selectedFilter == 2 && item.status != 'disetujui') return false;
      if (_selectedFilter == 3 && item.status != 'ditolak') return false;
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Pengajuan Cuti'),
        actions: [
          IconButton(
            icon: const Icon(Icons.history_outlined),
            onPressed: () {},
          ),
        ],
      ),
      body: Stack(
        children: [
          Column(
            children: [
              // STATS BAR: Sisa Kuota, Terpakai, Total Cuti
              Padding(
                padding: const EdgeInsets.all(16),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 20),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.cardBorder),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _buildQuotaItem('$quota Hari', 'Sisa Kuota', AppColors.primaryPine),
                      Container(height: 30, width: 1, color: AppColors.cardBorder),
                      _buildQuotaItem('3 Hari', 'Terpakai', AppColors.textDark),
                      Container(height: 30, width: 1, color: AppColors.cardBorder),
                      _buildQuotaItem('12 Hari', 'Total Cuti', AppColors.textMuted),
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
                    _buildFilterChip('Pending', 1),
                    const SizedBox(width: 8),
                    _buildFilterChip('Disetujui', 2),
                    const SizedBox(width: 8),
                    _buildFilterChip('Ditolak', 3),
                  ],
                ),
              ),
              const SizedBox(height: 8),

              // Leaves List
              Expanded(
                child: ListView.builder(
                  padding: const EdgeInsets.fromLTRB(16, 6, 16, 80),
                  itemCount: leaves.length,
                  itemBuilder: (context, idx) {
                    final item = leaves[idx];
                    Color badgeBg = AppColors.pendingBg;
                    Color badgeText = AppColors.pendingText;

                    if (item.status == 'disetujui') {
                      badgeBg = AppColors.successBg;
                      badgeText = AppColors.successText;
                    } else if (item.status == 'ditolak') {
                      badgeBg = AppColors.dangerBg;
                      badgeText = AppColors.dangerText;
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
                                Row(
                                  children: [
                                    const Icon(Icons.date_range, size: 16, color: AppColors.primaryPine),
                                    const SizedBox(width: 6),
                                    Text(
                                      '${item.startDate} s/d ${item.endDate} (${item.durationDays} Hari)',
                                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                                    ),
                                  ],
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(
                                    color: badgeBg,
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Text(
                                    item.status.toUpperCase(),
                                    style: TextStyle(color: badgeText, fontSize: 10, fontWeight: FontWeight.bold),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Alasan: ${item.customLeaveReason ?? item.leaveReasonCategory}',
                              style: const TextStyle(fontSize: 13, color: AppColors.textDark),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              'Dokter Pengganti: ${item.poliReplacementDoctorName} (Poli) & ${item.igdVisiteReplacementDoctorName} (IGD)',
                              style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                            ),
                            if (item.reviewerNote != null) ...[
                              const SizedBox(height: 8),
                              Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: AppColors.inputBg,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  'Catatan: ${item.reviewerNote!}',
                                  style: const TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: AppColors.textDark),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    );
                  },
                ),
              ),
            ],
          ),

          // Sticky Button "+ Ajukan Cuti Baru"
          Positioned(
            bottom: 16,
            left: 16,
            right: 16,
            child: ElevatedButton.icon(
              icon: const Icon(Icons.add),
              label: const Text('+ Ajukan Cuti Baru'),
              onPressed: () {
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const CreateLeaveScreen()),
                ).then((_) => setState(() {}));
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuotaItem(String count, String label, Color color) {
    return Column(
      children: [
        Text(count, style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: color)),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
      ],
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
}
