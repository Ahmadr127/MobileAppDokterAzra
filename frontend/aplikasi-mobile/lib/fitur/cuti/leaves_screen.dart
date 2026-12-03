import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import 'create_leave_screen.dart';

class LeavesScreen extends StatefulWidget {
  const LeavesScreen({super.key});

  @override
  State<LeavesScreen> createState() => _LeavesScreenState();
}

class _LeavesScreenState extends State<LeavesScreen> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedFilter = 0; // 0: Semua, 1: Pending, 2: Disetujui, 3: Ditolak

  Future<void> _refresh() async {
    try {
      await _dataSource.fetchLeaves();
    } catch (_) {}
    if (mounted) setState(() {});
  }

  String _statusLabel(String status, String stage) {
    if (status == 'disetujui') return 'DISETUJUI';
    if (status == 'ditolak') return 'DITOLAK';
    if (stage == 'level_2_review') return 'MENUNGGU DIREKTUR (L2)';
    return 'MENUNGGU MANAJER (L1)';
  }

  @override
  Widget build(BuildContext context) {
    final leaves = _dataSource.leaveRequests.where((item) {
      if (_selectedFilter == 1 && item.status != 'pending') return false;
      if (_selectedFilter == 2 && item.status != 'disetujui') return false;
      if (_selectedFilter == 3 && item.status != 'ditolak') return false;
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Riwayat Pengajuan Cuti'),
      ),
      body: Stack(
        children: [
          Column(
            children: [
              // Filter Chips (tanpa kartu kuota — selaras dengan Web Dokter /cuti)
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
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

              Expanded(
                child: RefreshIndicator(
                  onRefresh: _refresh,
                  color: AppColors.primaryPine,
                  child: leaves.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: const [
                            SizedBox(height: 80),
                            Center(
                              child: Text(
                                'Belum ada riwayat pengajuan cuti.',
                                style: TextStyle(color: AppColors.textMuted, fontSize: 13),
                              ),
                            ),
                          ],
                        )
                      : ListView.builder(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 92),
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
                                        Expanded(
                                          child: Row(
                                            children: [
                                              const Icon(Icons.date_range, size: 16, color: AppColors.primaryPine),
                                              const SizedBox(width: 6),
                                              Flexible(
                                                child: Text(
                                                  '${item.startDate} s/d ${item.endDate} (${item.durationDays} Hari)',
                                                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: badgeBg,
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            _statusLabel(item.status, item.approvalStage),
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.bold,
                                              color: badgeText,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 10),
                                    Text(
                                      'Alasan: ${item.customLeaveReason ?? item.leaveReasonCategory}',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark),
                                    ),
                                    const SizedBox(height: 8),
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.all(10),
                                      decoration: BoxDecoration(
                                        color: AppColors.lightSurface,
                                        borderRadius: BorderRadius.circular(10),
                                        border: Border.all(color: AppColors.cardBorder),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text('Pengganti Poli: ${item.poliReplacementDoctorName}', style: const TextStyle(fontSize: 12)),
                                          const SizedBox(height: 3),
                                          Text('Pengganti IGD & Visite: ${item.igdVisiteReplacementDoctorName}', style: const TextStyle(fontSize: 12)),
                                        ],
                                      ),
                                    ),
                                    if (item.reviewerNote != null && item.reviewerNote!.isNotEmpty) ...[
                                      const SizedBox(height: 8),
                                      Text(
                                        'Catatan: ${item.reviewerNote}',
                                        style: const TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: AppColors.textMuted),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                ),
              ),
            ],
          ),

          // Tombol Ajukan Cuti Baru di Bawah (selaras dengan Web Dokter /cuti)
          Positioned(
            left: 16,
            right: 16,
            bottom: 16,
            child: ElevatedButton.icon(
              onPressed: () {
                Navigator.of(context)
                    .push(MaterialPageRoute(builder: (_) => const CreateLeaveScreen()))
                    .then((_) => _refresh());
              },
              icon: const Icon(Icons.add, size: 18),
              label: const Text('Ajukan Cuti Baru'),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String label, int index) {
    final isSelected = _selectedFilter == index;
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (_) => setState(() => _selectedFilter = index),
      selectedColor: AppColors.primaryPine,
      labelStyle: TextStyle(
        color: isSelected ? Colors.white : AppColors.textDark,
        fontWeight: FontWeight.bold,
        fontSize: 12,
      ),
    );
  }
}
