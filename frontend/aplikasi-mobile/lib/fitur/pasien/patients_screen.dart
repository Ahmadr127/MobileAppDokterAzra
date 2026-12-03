import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/model/models.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';

class PatientsScreen extends StatefulWidget {
  final VoidCallback onDataChanged;

  const PatientsScreen({super.key, required this.onDataChanged});

  @override
  State<PatientsScreen> createState() => _PatientsScreenState();
}

class _PatientsScreenState extends State<PatientsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  final TextEditingController _searchController = TextEditingController();
  String _statusFilter = 'all'; // 'all' | 'belum_visit' | 'sudah_visit'

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  String _todayLabel() {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final now = DateTime.now();
    return '${now.day.toString().padLeft(2, '0')} ${months[now.month - 1]} ${now.year}';
  }

  Future<void> _markVisited(PatientVisitModel visit) async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Selesai Visite',
      message: 'Apakah Anda yakin telah menyelesaikan pemeriksaan dan visite untuk pasien ${visit.patient.fullName} (${visit.patient.locationLabel})?',
      confirmText: 'Ya, Selesaikan',
      cancelText: 'Tidak',
    );
    if (!confirmed) return;

    try {
      await _dataSource.markVisitCompleted(visit.id);
      if (!mounted) return;
      setState(() {});
      widget.onDataChanged();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Visite ${visit.patient.fullName} ditandai selesai.')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final query = _searchController.text.trim().toLowerCase();
    final filtered = _dataSource.visits.where((v) {
      final matchesStatus = _statusFilter == 'all' || v.visitStatus == _statusFilter;
      final matchesSearch = query.isEmpty ||
          v.patient.fullName.toLowerCase().contains(query) ||
          v.patient.medicalRecordNo.toLowerCase().contains(query);
      return matchesStatus && matchesSearch;
    }).toList();

    return Column(
      children: [
        Container(
          color: AppColors.lightSurface,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Daftar Pasien Aktif', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                    decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(20)),
                    child: Text(_todayLabel(), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _searchController,
                      onChanged: (_) => setState(() {}),
                      decoration: const InputDecoration(
                        hintText: 'Cari nama pasien atau No. RM...',
                        fillColor: Colors.white,
                        prefixIcon: Icon(Icons.search_rounded, color: AppColors.textMuted, size: 20),
                      ),
                    ),
                  ),
                  if (_searchController.text.isNotEmpty) ...[
                    const SizedBox(width: 8),
                    TextButton(
                      onPressed: () {
                        _searchController.clear();
                        setState(() {});
                      },
                      style: TextButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: AppColors.textDark,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                          side: const BorderSide(color: AppColors.cardBorder),
                        ),
                        minimumSize: const Size(0, 44),
                      ),
                      child: const Text('Reset', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 10),
              SizedBox(
                height: 36,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    _filterChip('all', 'Semua Pasien'),
                    const SizedBox(width: 8),
                    _filterChip('belum_visit', 'Belum Visite'),
                    const SizedBox(width: 8),
                    _filterChip('sudah_visit', 'Sudah Visite'),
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
              await _dataSource.fetchVisits();
              if (mounted) {
                setState(() {});
                widget.onDataChanged();
              }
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
                          'Tidak ada jadwal visite yang sesuai kriteria.',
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
                    itemBuilder: (_, index) => _patientCard(filtered[index]),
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

  Widget _patientCard(PatientVisitModel item) {
    final completed = item.visitStatus == 'sudah_visit';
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
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(8)),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.apartment_rounded, size: 14, color: AppColors.primaryPine),
                    const SizedBox(width: 6),
                    Text(item.patient.locationLabel, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: completed ? AppColors.successBg : AppColors.pendingBg,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  completed ? 'Sudah Visite' : 'Belum Visite',
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: completed ? AppColors.successText : AppColors.pendingText),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(item.patient.fullName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.textDark)),
          const SizedBox(height: 4),
          Wrap(
            spacing: 6,
            runSpacing: 4,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(item.patient.medicalRecordNo, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.textDark)),
              const Text('•', style: TextStyle(color: AppColors.textMuted)),
              Text('${item.patient.ageYears} Th', style: const TextStyle(fontSize: 12, color: AppColors.textMuted)),
              const Text('•', style: TextStyle(color: AppColors.textMuted)),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                child: Text(item.patient.careType, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textDark)),
              ),
              const Text('•', style: TextStyle(color: AppColors.textMuted)),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.access_time_rounded, size: 13, color: AppColors.textMuted),
                  const SizedBox(width: 3),
                  Text('Jadwal ${item.scheduledTime}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: AppColors.textMuted)),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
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
                const Text('Catatan Klinis', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMuted)),
                const SizedBox(height: 3),
                Text(item.patient.clinicalNote.isEmpty ? '-' : item.patient.clinicalNote, style: const TextStyle(fontSize: 12, color: AppColors.textDark)),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (!completed)
            ElevatedButton.icon(
              onPressed: () => _markVisited(item),
              icon: const Icon(Icons.check_rounded, size: 18),
              label: const Text('Tandai Sudah Visite', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            )
          else
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(
                color: AppColors.successBg,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.primaryPine.withValues(alpha: 0.2)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Row(
                    children: [
                      Icon(Icons.check_circle_rounded, color: AppColors.successText, size: 18),
                      SizedBox(width: 8),
                      Text('Pemeriksaan Visite Selesai', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.successText)),
                    ],
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(6)),
                    child: Text(item.visitedAt ?? 'Hari ini', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.successText)),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
