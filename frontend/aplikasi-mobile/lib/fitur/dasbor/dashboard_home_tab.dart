import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';

class DashboardHomeTab extends StatefulWidget {
  final ValueChanged<String> onNavigateKey;

  const DashboardHomeTab({super.key, required this.onNavigateKey});

  @override
  State<DashboardHomeTab> createState() => _DashboardHomeTabState();
}

class _DashboardHomeTabState extends State<DashboardHomeTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  Map<String, dynamic> _stats = {};
  List<Map<String, dynamic>> _recentLeaves = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/home');
      if (res['unread_notifications'] != null) {
        _dataSource.dashboardUnreadNotifications = (res['unread_notifications'] as num).toInt();
      }
      if (mounted) {
        setState(() {
          _stats = Map<String, dynamic>.from(res['stats'] ?? {});
          _recentLeaves = List<Map<String, dynamic>>.from(res['recent_leaves'] ?? []);
        });
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _formatDateRange(String? start, String? end) {
    if (start == null || end == null) return '-';
    final s = DateTime.tryParse(start);
    final e = DateTime.tryParse(end);
    if (s == null || e == null) return '$start – $end';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final sDay = s.day.toString().padLeft(2, '0');
    final eDay = e.day.toString().padLeft(2, '0');
    return '$sDay ${months[s.month - 1]} – $eDay ${months[e.month - 1]} ${e.year}';
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;

    if (_loading) {
      return const Center(child: CircularProgressIndicator(color: AppColors.primaryPine));
    }

    final canViewLeaves = _dataSource.canViewLeaves;
    final canApproveL1 = _dataSource.isApproverL1;
    final canApproveL2 = _dataSource.isApproverL2;
    final hasOperationalStats = _dataSource.hasOperationalStats;

    final kpiCards = <Widget>[
      if (canApproveL1 || !canApproveL2)
        _kpiCard(
          label: 'Antrean Manajer (L1)',
          dotColor: const Color(0xFFF59E0B),
          value: '${_stats['pending_l1'] ?? 0}',
          badgeLabel: 'Menunggu L1',
          badgeBg: const Color(0xFFFFFBEB),
          badgeText: const Color(0xFFB45309),
          onTap: () => widget.onNavigateKey('leaves'),
        ),
      if (canApproveL2 || !canApproveL1)
        _kpiCard(
          label: 'Antrean Direktur (L2)',
          dotColor: const Color(0xFF3B82F6),
          value: '${_stats['pending_l2'] ?? 0}',
          badgeLabel: 'Menunggu L2',
          badgeBg: const Color(0xFFEFF6FF),
          badgeText: const Color(0xFF1D4ED8),
          onTap: () => widget.onNavigateKey('leaves'),
        ),
      _kpiCard(
        label: 'Cuti Disetujui',
        dotColor: const Color(0xFF10B981),
        value: '${_stats['approved_leaves'] ?? 0}',
        badgeLabel: 'Final',
        badgeBg: const Color(0xFFECFDF5),
        badgeText: const Color(0xFF047857),
        onTap: () => widget.onNavigateKey('leaves'),
      ),
      _kpiCard(
        label: 'Cuti Ditolak',
        dotColor: const Color(0xFFF43F5E),
        value: '${_stats['rejected_leaves'] ?? 0}',
        badgeLabel: 'Ditolak',
        badgeBg: const Color(0xFFFFF1F2),
        badgeText: const Color(0xFFBE123C),
        onTap: () => widget.onNavigateKey('leaves'),
      ),
    ];

    return RefreshIndicator(
      color: AppColors.primaryPine,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (canViewLeaves) ...[
            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: isTablet ? kpiCards.length.clamp(2, 4) : 2,
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
              childAspectRatio: isTablet ? 1.75 : 1.7,
              children: kpiCards,
            ),
            const SizedBox(height: 16),
            _buildRecentLeavesCard(),
          ],
          if (hasOperationalStats) ...[
            if (canViewLeaves) const SizedBox(height: 16),
            _buildOperationalStatsCard(),
          ],
        ],
      ),
    );
  }

  Widget _kpiCard({
    required String label,
    required Color dotColor,
    required String value,
    required String badgeLabel,
    required Color badgeBg,
    required Color badgeText,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.cardBorder),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                  ),
                ),
                const SizedBox(width: 6),
                Container(width: 8, height: 8, decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle)),
              ],
            ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(value, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                  decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(6)),
                  child: Text(badgeLabel, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: badgeText)),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRecentLeavesCard() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    const Text('Pengajuan Cuti Terbaru', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                      child: Text('${_recentLeaves.length}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B))),
                    ),
                  ],
                ),
                InkWell(
                  onTap: () => widget.onNavigateKey('leaves'),
                  child: const Text('Lihat semua →', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: AppColors.cardBorder),
          if (_recentLeaves.isEmpty)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Text('Belum ada pengajuan cuti dokter.', style: TextStyle(fontSize: 12, color: AppColors.textMuted)),
            )
          else
            ...List.generate(_recentLeaves.length, (i) {
              final l = _recentLeaves[i];
              return InkWell(
                onTap: () => widget.onNavigateKey('leaves'),
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    border: i < _recentLeaves.length - 1
                        ? const Border(bottom: BorderSide(color: Color(0xFFF1F5F9)))
                        : null,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  (l['doctor_name'] ?? 'Dokter').toString(),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '${_formatDateRange(l['start_date']?.toString(), l['end_date']?.toString())} · ${l['duration_days'] ?? 0} hari',
                                  style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          const Text('Detail →', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                        ],
                      ),
                      const SizedBox(height: 8),
                      _dualApprovalBadges(l),
                    ],
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _dualApprovalBadges(Map<String, dynamic> item) {
    final status = (item['status'] ?? 'pending').toString();
    final stage = (item['approval_stage'] ?? '').toString();
    final hasL1 = item['level_1_approved_at'] != null;
    final hasL2 = item['level_2_approved_at'] != null;

    String l1Text = 'Manajer: Menunggu';
    Color l1Bg = const Color(0xFFFFFBEB);
    Color l1Color = const Color(0xFFB45309);
    Color l1Border = const Color(0xFFFDE68A);
    if (hasL1) {
      l1Text = 'Manajer: Disetujui';
      l1Bg = const Color(0xFFECFDF5);
      l1Color = const Color(0xFF047857);
      l1Border = const Color(0xFFA7F3D0);
    } else if (status == 'ditolak') {
      l1Text = 'Manajer: Ditolak';
      l1Bg = const Color(0xFFFFF1F2);
      l1Color = const Color(0xFFBE123C);
      l1Border = const Color(0xFFFECDD3);
    }

    String l2Text = 'Direktur: -';
    Color l2Bg = const Color(0xFFF8FAFC);
    Color l2Color = const Color(0xFF64748B);
    Color l2Border = const Color(0xFFE2E8F0);
    if (hasL2) {
      l2Text = 'Direktur: Disetujui';
      l2Bg = const Color(0xFFECFDF5);
      l2Color = const Color(0xFF047857);
      l2Border = const Color(0xFFA7F3D0);
    } else if (status == 'ditolak' && hasL1) {
      l2Text = 'Direktur: Ditolak';
      l2Bg = const Color(0xFFFFF1F2);
      l2Color = const Color(0xFFBE123C);
      l2Border = const Color(0xFFFECDD3);
    } else if (status == 'pending' && stage == 'level_2_review') {
      l2Text = 'Direktur: Menunggu';
      l2Bg = const Color(0xFFEFF6FF);
      l2Color = const Color(0xFF1D4ED8);
      l2Border = const Color(0xFFBFDBFE);
    }

    return Wrap(
      spacing: 6,
      runSpacing: 6,
      children: [
        _statusPill(l1Text, l1Bg, l1Color, l1Border),
        _statusPill(l2Text, l2Bg, l2Color, l2Border),
      ],
    );
  }

  Widget _statusPill(String text, Color bg, Color fg, Color border) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: border),
      ),
      child: Text(text, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: fg)),
    );
  }

  Widget _buildOperationalStatsCard() {
    final rows = <_OperationalRowData>[
      if (_dataSource.canViewUsers)
        _OperationalRowData('Akun User', 'Dokter, Admin, Manajer, Direktur', '${_stats['total_users'] ?? 0}', 'users', false),
      if (_dataSource.canViewRoles)
        _OperationalRowData('Role RBAC', 'Role sistem & kustom', '${_stats['total_roles'] ?? 0}', 'roles', false),
      if (_dataSource.canViewDoctors)
        _OperationalRowData('Dokter Aktif', 'Profil klinis & pengganti', '${_stats['total_doctors'] ?? 0}', 'doctors', false),
      if (_dataSource.canViewJasmed)
        _OperationalRowData(
          'Jasmed Menunggu',
          'Perlu verifikasi & pencairan',
          '${_stats['pending_jasmed'] ?? 0}',
          'jasmed',
          ((_stats['pending_jasmed'] ?? 0) as num) > 0,
        ),
      if (_dataSource.canViewPatients)
        _OperationalRowData('Master Pasien', 'Pasien terdaftar RS Azra', '${_stats['total_patients'] ?? 0}', 'patients', false),
      if (_dataSource.canViewVisits)
        _OperationalRowData('Jadwal Visite Hari Ini', 'Poli, Rawat Inap & IGD', '${_stats['visits_today'] ?? 0}', 'visits', false),
    ];

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Padding(
            padding: EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Text('Data Operasional & Akses', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
          ),
          const Divider(height: 1, color: AppColors.cardBorder),
          ...List.generate(rows.length, (i) {
            final row = rows[i];
            return InkWell(
              onTap: () => widget.onNavigateKey(row.navKey),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                decoration: BoxDecoration(
                  border: i < rows.length - 1 ? const Border(bottom: BorderSide(color: Color(0xFFF1F5F9))) : null,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(row.title, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark)),
                          Text(row.subtitle, style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                        ],
                      ),
                    ),
                    Text(
                      row.value,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: row.highlightAmber ? const Color(0xFFD97706) : const Color(0xFF0F172A),
                      ),
                    ),
                  ],
                ),
              ),
            );
          }),
        ],
      ),
    );
  }
}

class _OperationalRowData {
  final String title;
  final String subtitle;
  final String value;
  final String navKey;
  final bool highlightAmber;

  const _OperationalRowData(this.title, this.subtitle, this.value, this.navKey, this.highlightAmber);
}
