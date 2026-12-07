import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/model/models.dart';
import '../../inti/tema/app_theme.dart';
import 'create_leave_screen.dart';

class LeavesScreen extends StatefulWidget {
  final VoidCallback onDataChanged;

  const LeavesScreen({super.key, required this.onDataChanged});

  @override
  State<LeavesScreen> createState() => _LeavesScreenState();
}

class _LeavesScreenState extends State<LeavesScreen> {
  final AppDataSource _dataSource = AppDataSource();
  String _statusFilter = 'all';

  String _formatDateRange(String startStr, String endStr) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final start = DateTime.tryParse(startStr);
    final end = DateTime.tryParse(endStr);
    if (start == null || end == null) return '$startStr – $endStr';
    return '${start.day.toString().padLeft(2, '0')} ${months[start.month - 1]} – ${end.day.toString().padLeft(2, '0')} ${months[end.month - 1]} ${end.year}';
  }

  String _capitalize(String s) => s.isEmpty ? '-' : s[0].toUpperCase() + s.substring(1);

  @override
  Widget build(BuildContext context) {
    final filtered = _statusFilter == 'all'
        ? _dataSource.leaveRequests
        : _dataSource.leaveRequests.where((l) => l.status == _statusFilter).toList();

    return Stack(
      children: [
        Column(
          children: [
            Container(
              color: AppColors.lightSurface,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Riwayat Cuti', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 36,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      children: [
                        _filterChip('all', 'Semua'),
                        const SizedBox(width: 8),
                        _filterChip('pending', 'Proses'),
                        const SizedBox(width: 8),
                        _filterChip('disetujui', 'Disetujui'),
                        const SizedBox(width: 8),
                        _filterChip('ditolak', 'Ditolak'),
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
                  await _dataSource.fetchLeaves();
                  if (mounted) {
                    setState(() {});
                    widget.onDataChanged();
                  }
                },
                child: filtered.isEmpty
                    ? ListView(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(vertical: 42, horizontal: 16),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: AppColors.cardBorder),
                            ),
                            child: const Text(
                              'Belum ada riwayat pengajuan cuti.',
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 13, color: AppColors.textMuted),
                            ),
                          ),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
                        itemCount: filtered.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 12),
                        itemBuilder: (_, index) => _leaveCard(filtered[index]),
                      ),
              ),
            ),
          ],
        ),
        Positioned(
          left: 16,
          right: 16,
          bottom: 14,
          child: ElevatedButton.icon(
            onPressed: () async {
              final created = await Navigator.push<bool>(
                context,
                MaterialPageRoute(builder: (_) => const CreateLeaveScreen()),
              );
              if (created == true && mounted) {
                setState(() {});
                widget.onDataChanged();
              }
            },
            icon: const Icon(Icons.add_rounded, size: 20),
            label: const Text('Ajukan Cuti Baru', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.primaryPine,
              foregroundColor: Colors.white,
              minimumSize: const Size(double.infinity, 48),
              elevation: 4,
              shadowColor: AppColors.primaryPine.withValues(alpha: 0.35),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
          ),
        ),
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

  Widget _leaveCard(LeaveRequestModel item) {
    Color badgeBg = AppColors.pendingBg;
    Color badgeText = AppColors.pendingText;
    String badgeLabel = 'Proses';
    if (item.status == 'disetujui') {
      badgeBg = AppColors.successBg;
      badgeText = AppColors.successText;
      badgeLabel = 'Disetujui';
    } else if (item.status == 'ditolak') {
      badgeBg = AppColors.dangerBg;
      badgeText = AppColors.dangerText;
      badgeLabel = 'Ditolak';
    }
    final approvedL1InProcess = item.status == 'pending' &&
        ((item.level1ApprovedAt != null && item.level1ApprovedAt!.isNotEmpty) || item.approvalStage == 'level_2_review');
    final rejectedByDirector = item.status == 'ditolak' &&
        (item.level1ApprovedAt != null && item.level1ApprovedAt!.isNotEmpty);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(10)),
                child: const Icon(Icons.calendar_today_rounded, size: 16, color: AppColors.primaryPine),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _formatDateRange(item.startDate, item.endDate),
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark),
                    ),
                    Text(
                      'Durasi ${item.durationDays} Hari',
                      style: const TextStyle(fontSize: 11, color: AppColors.textMuted),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(20)),
                child: Text(badgeLabel, style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: badgeText)),
              ),
            ],
          ),
          if (approvedL1InProcess) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: AppColors.successBg,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFA7F3D0)),
              ),
              child: const Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.check_rounded, size: 14, color: AppColors.successText),
                  SizedBox(width: 6),
                  Flexible(
                    child: Text(
                      'Sudah disetujui oleh Manajer · Menunggu persetujuan Direktur',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.successText),
                    ),
                  ),
                ],
              ),
            ),
          ] else if (item.status == 'ditolak') ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: AppColors.dangerBg,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFFECDD3)),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.close_rounded, size: 14, color: AppColors.dangerText),
                  const SizedBox(width: 6),
                  Text(
                    rejectedByDirector ? 'Ditolak oleh Direktur' : 'Ditolak oleh Manajer',
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.dangerText),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          RichText(
            text: TextSpan(
              style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
              children: [
                const TextSpan(text: 'Alasan: '),
                TextSpan(
                  text: (item.customLeaveReason != null && item.customLeaveReason!.trim().isNotEmpty)
                      ? item.customLeaveReason!
                      : _capitalize(item.leaveReasonCategory),
                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.textDark),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.cardBorder),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Pengganti Poli', style: TextStyle(fontSize: 11, color: AppColors.textMuted)),
                Text(item.poliReplacementDoctorName, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark)),
                const SizedBox(height: 6),
                const Text('Pengganti IGD & Visite', style: TextStyle(fontSize: 11, color: AppColors.textMuted)),
                Text(item.igdVisiteReplacementDoctorName, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark)),
              ],
            ),
          ),
          if (item.reviewerNote != null && item.reviewerNote!.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFFDE68A)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Catatan Peninjau', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.pendingText)),
                  const SizedBox(height: 2),
                  Text(item.reviewerNote!, style: const TextStyle(fontSize: 12, color: AppColors.textDark)),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}
