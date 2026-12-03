import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../cuti/create_leave_screen.dart';
import '../notifikasi/notifications_screen.dart';

class HomeScreen extends StatefulWidget {
  final Function(int) onNavigateTab;
  const HomeScreen({super.key, required this.onNavigateTab});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final AppDataSource _dataSource = AppDataSource();

  Future<void> _refresh() async {
    try {
      await _dataSource.syncAll();
    } catch (_) {}
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final visits = _dataSource.visits;
    final totalInap = visits.where((v) => v.patient.careType.contains('Rawat Inap')).length;
    final belumVisit = visits.where((v) => !v.isVisited).length;
    final poli = visits.where((v) => v.patient.careType.contains('Poli')).length;
    final unreadNotifs = _dataSource.notifications.where((n) => !n.isRead).length;
    final pendingLeaveCount = _dataSource.leaveRequests.where((l) => l.status == 'pending').length;

    final upcomingVisit = visits.isNotEmpty
        ? visits.firstWhere((v) => !v.isVisited, orElse: () => visits.first)
        : null;

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        backgroundColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Selamat Bertugas,',
              style: TextStyle(fontSize: 12, color: AppColors.textMuted, fontWeight: FontWeight.normal),
            ),
            Text(
              _dataSource.currentDoctor.fullName,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark),
            ),
          ],
        ),
        actions: [
          Stack(
            alignment: Alignment.center,
            children: [
              IconButton(
                icon: const Icon(Icons.notifications_none_outlined, color: AppColors.textDark),
                onPressed: () {
                  Navigator.of(context)
                      .push(MaterialPageRoute(builder: (_) => const NotificationsScreen()))
                      .then((_) => setState(() {}));
                },
              ),
              if (unreadNotifs > 0)
                Positioned(
                  right: 12,
                  top: 12,
                  child: Container(
                    width: 8,
                    height: 8,
                    decoration: const BoxDecoration(
                      color: AppColors.dangerText,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        color: AppColors.primaryPine,
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // HERO CARD: Jadwal Visite Terdekat
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: AppColors.darkPine,
                  borderRadius: BorderRadius.circular(16),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.darkPine.withOpacity(0.25),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: Colors.white.withOpacity(0.15),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: const Text(
                            'JADWAL VISITE TERDEKAT',
                            style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold, letterSpacing: 0.5),
                          ),
                        ),
                        if (upcomingVisit != null)
                          Text(
                            upcomingVisit.scheduledTime,
                            style: const TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.w600),
                          ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    if (upcomingVisit != null) ...[
                      Text(
                        upcomingVisit.patient.fullName,
                        style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.bold),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${upcomingVisit.patient.locationLabel} · ${upcomingVisit.patient.medicalRecordNo}',
                        style: const TextStyle(color: Colors.white70, fontSize: 12),
                      ),
                      const SizedBox(height: 14),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: () => widget.onNavigateTab(1),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.white,
                            foregroundColor: AppColors.darkPine,
                          ),
                          child: const Text('Lihat Daftar Pasien'),
                        ),
                      ),
                    ] else
                      const Text(
                        'Belum ada jadwal visite hari ini.',
                        style: TextStyle(color: Colors.white70, fontSize: 13),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // RINGKASAN PASIEN HARI INI (Real Pasien)
              const Text(
                'RINGKASAN PASIEN HARI INI',
                style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, letterSpacing: 0.8, color: AppColors.textMuted),
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(child: _buildStatCard('Rawat Inap', '$totalInap', AppColors.primaryPine)),
                  const SizedBox(width: 10),
                  Expanded(child: _buildStatCard('Belum Visit', '$belumVisit', AppColors.pendingText)),
                  const SizedBox(width: 10),
                  Expanded(child: _buildStatCard('Poliklinik', '$poli', AppColors.darkPine)),
                ],
              ),
              const SizedBox(height: 18),

              // AKSI CEPAT PENGAJUAN CUTI (Sesuai Web Dokter /beranda)
              Container(
                width: double.infinity,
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
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text(
                          'Pengajuan Cuti Dokter',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: AppColors.textDark),
                        ),
                        if (pendingLeaveCount > 0)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: AppColors.pendingBg,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              '$pendingLeaveCount Menunggu',
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.pendingText),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Ajukan permohonan cuti beserta dokter pengganti Poli & IGD untuk ditinjau Manajer (L1) dan Direktur (L2).',
                      style: TextStyle(fontSize: 12, color: AppColors.textMuted),
                    ),
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () {
                          Navigator.of(context)
                              .push(MaterialPageRoute(builder: (_) => const CreateLeaveScreen()))
                              .then((_) => _refresh());
                        },
                        icon: const Icon(Icons.add_circle_outline, size: 18),
                        label: const Text('Ajukan Cuti Sekarang'),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatCard(String label, String value, Color accent) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(value, style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: accent)),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 11, color: AppColors.textMuted, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}
