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
      setState(() {
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
        _recentLeaves = List<Map<String, dynamic>>.from(res['recent_leaves'] ?? []);
      });
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;

    if (_loading) {
      return const Center(child: CircularProgressIndicator(color: AppColors.primaryPine));
    }

    final cards = <Widget>[
      if (_dataSource.isApproverL1 || _dataSource.isAdmin)
        _metricCard('Antrean Cuti L1', '${_stats['pending_l1'] ?? 0}', AppColors.pendingText, () => widget.onNavigateKey('leaves')),
      if (_dataSource.isApproverL2 || _dataSource.isAdmin)
        _metricCard('Antrean Cuti L2', '${_stats['pending_l2'] ?? 0}', AppColors.blueText, () => widget.onNavigateKey('leaves')),
      _metricCard('Cuti Disetujui', '${_stats['approved_leaves'] ?? 0}', AppColors.successText, () => widget.onNavigateKey('leaves')),
      if (_stats['total_patients'] != null)
        _metricCard('Total Pasien', '${_stats['total_patients']}', AppColors.primaryPine, () => widget.onNavigateKey('patients')),
      if (_stats['visits_today'] != null)
        _metricCard('Visite Hari Ini', '${_stats['visits_today']}', AppColors.darkPine, () => widget.onNavigateKey('visits')),
      if (_stats['pending_jasmed'] != null)
        _metricCard('Jasmed Pending', '${_stats['pending_jasmed']}', AppColors.pendingText, () => widget.onNavigateKey('jasmed')),
      if (_stats['total_doctors'] != null)
        _metricCard('Dokter Aktif', '${_stats['total_doctors']}', AppColors.primaryPine, () => widget.onNavigateKey('doctors')),
      if (_stats['total_users'] != null)
        _metricCard('Total User', '${_stats['total_users']}', AppColors.textDark, () => widget.onNavigateKey('users')),
      if (_stats['total_roles'] != null)
        _metricCard('Total Role', '${_stats['total_roles']}', AppColors.textDark, () => widget.onNavigateKey('roles')),
    ];

    return RefreshIndicator(
      color: AppColors.primaryPine,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [AppColors.darkPine, AppColors.primaryPine]),
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Selamat Datang, ${_dataSource.currentUser?.name ?? 'Staff'}',
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Colors.white),
                ),
                const SizedBox(height: 4),
                Text(
                  'Peran aktif: ${_dataSource.roleDisplayLabel} • Portal Operasional RS Azra Bogor',
                  style: const TextStyle(fontSize: 12, color: Color(0xFFD1FAE5)),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          GridView.count(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisCount: isTablet ? 4 : 2,
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: isTablet ? 1.7 : 1.85,
            children: cards,
          ),
          const SizedBox(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Pengajuan Cuti Terbaru', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              TextButton(
                onPressed: () => widget.onNavigateKey('leaves'),
                child: const Text('Lihat Semua', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
              ),
            ],
          ),
          const SizedBox(height: 6),
          if (_recentLeaves.isEmpty)
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: AppColors.cardBorder)),
              child: const Text('Belum ada pengajuan cuti terbaru.', textAlign: TextAlign.center, style: TextStyle(fontSize: 12, color: AppColors.textMuted)),
            )
          else
            ..._recentLeaves.map((l) => Container(
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: AppColors.cardBorder)),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l['doctor_name'].toString(), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                        Text('${l['start_date']} s/d ${l['end_date']} (${l['duration_days']} Hari)', style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: l['status'] == 'disetujui' ? AppColors.successBg : (l['status'] == 'ditolak' ? AppColors.dangerBg : AppColors.pendingBg),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      l['status'] == 'pending' ? (l['approval_stage'] == 'level_1_review' ? 'TINJAUAN L1' : 'TINJAUAN L2') : l['status'].toString().toUpperCase(),
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color: l['status'] == 'disetujui' ? AppColors.successText : (l['status'] == 'ditolak' ? AppColors.dangerText : AppColors.pendingText),
                      ),
                    ),
                  ),
                ],
              ),
            )),
        ],
      ),
    );
  }

  Widget _metricCard(String label, String value, Color color, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: AppColors.cardBorder)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMuted)),
            const SizedBox(height: 4),
            Text(value, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: color)),
          ],
        ),
      ),
    );
  }
}
