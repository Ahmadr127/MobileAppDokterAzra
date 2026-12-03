import 'package:flutter/material.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/data/app_data_source.dart';

class PatientsScreen extends StatefulWidget {
  const PatientsScreen({super.key});

  @override
  State<PatientsScreen> createState() => _PatientsScreenState();
}

class _PatientsScreenState extends State<PatientsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedFilter = 0; // 0: Semua, 1: Sudah, 2: Belum
  String _searchQuery = '';

  @override
  Widget build(BuildContext context) {
    final visits = _dataSource.visits.where((v) {
      if (_selectedFilter == 1 && !v.isVisited) return false;
      if (_selectedFilter == 2 && v.isVisited) return false;
      if (_searchQuery.isNotEmpty) {
        final q = _searchQuery.toLowerCase();
        final name = v.patient.fullName.toLowerCase();
        final rm = v.patient.medicalRecordNo.toLowerCase();
        return name.contains(q) || rm.contains(q);
      }
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Daftar Pasien Aktif'),
        actions: [
          IconButton(
            icon: const Icon(Icons.calendar_today_outlined),
            onPressed: () {},
          ),
        ],
      ),
      body: Column(
        children: [
          // Search Bar
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: TextField(
              onChanged: (val) => setState(() => _searchQuery = val),
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.search, color: AppColors.primaryPine),
                hintText: 'Cari Nama Pasien atau No. RM...',
                fillColor: Colors.white,
                filled: true,
                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(color: AppColors.cardBorder),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(color: AppColors.cardBorder),
                ),
              ),
            ),
          ),

          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
            child: Row(
              children: [
                _buildFilterChip('Semua Pasien', 0),
                const SizedBox(width: 8),
                _buildFilterChip('Sudah Visite', 1),
                const SizedBox(width: 8),
                _buildFilterChip('Belum Visite', 2),
              ],
            ),
          ),
          const SizedBox(height: 6),

          // Patients List
          Expanded(
            child: visits.isEmpty
                ? const Center(
                    child: Text('Tidak ada pasien sesuai kriteria.', style: TextStyle(color: AppColors.textMuted)),
                  )
                : ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    itemCount: visits.length,
                    itemBuilder: (context, idx) {
                      final item = visits[idx];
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
                                      const Icon(Icons.meeting_room_outlined, size: 16, color: AppColors.primaryPine),
                                      const SizedBox(width: 4),
                                      Text(
                                        item.patient.locationLabel,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.bold,
                                          fontSize: 13,
                                          color: AppColors.primaryPine,
                                        ),
                                      ),
                                    ],
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: item.isVisited ? AppColors.successBg : AppColors.pendingBg,
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      item.isVisited ? 'Sudah Visite' : 'Belum Visite',
                                      style: TextStyle(
                                        color: item.isVisited ? AppColors.successText : AppColors.pendingText,
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              Text(
                                item.patient.fullName,
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                  color: AppColors.textDark,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${item.patient.medicalRecordNo} • ${item.patient.ageYears} Th • ${item.patient.careType}',
                                style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                              ),
                              const SizedBox(height: 8),
                              Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: AppColors.inputBg,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  item.patient.clinicalNote,
                                  style: const TextStyle(fontSize: 12, color: AppColors.textDark),
                                ),
                              ),
                              const SizedBox(height: 12),
                              if (!item.isVisited)
                                SizedBox(
                                  width: double.infinity,
                                  child: ElevatedButton(
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: AppColors.primaryPine,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                    ),
                                    onPressed: () async {
                                      try {
                                        await _dataSource.markVisitCompleted(item.id);
                                        if (!context.mounted) return;
                                        setState(() {});
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(
                                            content: Text('Visite untuk ${item.patient.fullName} selesai.'),
                                            backgroundColor: AppColors.primaryPine,
                                          ),
                                        );
                                      } catch (e) {
                                        if (!context.mounted) return;
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(
                                            content: Text('Gagal memperbarui status visite: $e'),
                                            backgroundColor: Colors.red,
                                          ),
                                        );
                                      }
                                    },
                                    child: const Text('Tandai Sudah Visite'),
                                  ),
                                )
                              else
                                Row(
                                  children: [
                                    const Icon(Icons.check_circle, color: AppColors.successText, size: 16),
                                    const SizedBox(width: 6),
                                    Text(
                                      'Diselesaikan: ${item.visitedAt ?? "Hari ini"}',
                                      style: const TextStyle(color: AppColors.successText, fontSize: 12, fontWeight: FontWeight.w600),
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
            fontSize: 13,
            fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
          ),
        ),
      ),
    );
  }
}
