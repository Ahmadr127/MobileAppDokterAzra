import 'package:flutter/material.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/data/app_data_source.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  int _selectedFilter = 0; // 0: Semua, 1: Visite, 2: Jasmed, 3: Cuti

  @override
  Widget build(BuildContext context) {
    final list = _dataSource.notifications.where((n) {
      if (_selectedFilter == 1 && n.category != 'visit') return false;
      if (_selectedFilter == 2 && n.category != 'jasmed') return false;
      if (_selectedFilter == 3 && n.category != 'cuti') return false;
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        title: const Text('Notifikasi'),
        actions: [
          TextButton(
            onPressed: () {
              setState(() {
                _dataSource.markAllNotificationsAsRead();
              });
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('Semua notifikasi ditandai dibaca.')),
              );
            },
            child: const Text('Tandai Dibaca', style: TextStyle(color: AppColors.primaryPine, fontSize: 13, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
      body: Column(
        children: [
          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Row(
              children: [
                _buildFilterChip('Semua', 0),
                const SizedBox(width: 8),
                _buildFilterChip('Visite', 1),
                const SizedBox(width: 8),
                _buildFilterChip('Jasmed', 2),
                const SizedBox(width: 8),
                _buildFilterChip('Cuti', 3),
              ],
            ),
          ),
          const SizedBox(height: 6),

          // Notification Cards
          Expanded(
            child: list.isEmpty
                ? const Center(child: Text('Tidak ada notifikasi.', style: TextStyle(color: AppColors.textMuted)))
                : ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                    itemCount: list.length,
                    itemBuilder: (context, idx) {
                      final item = list[idx];
                      IconData iconData = Icons.notifications_outlined;
                      Color iconColor = AppColors.primaryPine;

                      if (item.category == 'visit') {
                        iconData = Icons.medical_services_outlined;
                        iconColor = AppColors.primaryPine;
                      } else if (item.category == 'jasmed') {
                        iconData = Icons.monetization_on_outlined;
                        iconColor = AppColors.pendingText;
                      } else if (item.category == 'cuti') {
                        iconData = Icons.beach_access_outlined;
                        iconColor = AppColors.successText;
                      }

                      return Card(
                        color: item.isRead ? Colors.white : AppColors.mintAccent.withOpacity(0.5),
                        margin: const EdgeInsets.only(bottom: 12),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: iconColor.withOpacity(0.12),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Icon(iconData, color: iconColor, size: 20),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Expanded(
                                          child: Text(
                                            item.title,
                                            style: TextStyle(
                                              fontWeight: item.isRead ? FontWeight.w600 : FontWeight.bold,
                                              fontSize: 14,
                                              color: AppColors.textDark,
                                            ),
                                          ),
                                        ),
                                        Text(
                                          item.createdAt,
                                          style: const TextStyle(fontSize: 11, color: AppColors.textMuted),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      item.body,
                                      style: const TextStyle(fontSize: 13, color: AppColors.textMuted, height: 1.4),
                                    ),
                                    const SizedBox(height: 8),
                                    if (!item.isRead)
                                      InkWell(
                                        onTap: () async {
                                          await _dataSource.markNotificationAsRead(item.id);
                                          if (!context.mounted) return;
                                          setState(() {});
                                        },
                                        child: const Text(
                                          'Tandai sudah dibaca',
                                          style: TextStyle(fontSize: 12, color: AppColors.primaryPine, fontWeight: FontWeight.bold),
                                        ),
                                      ),
                                  ],
                                ),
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
            fontSize: 12,
            fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
          ),
        ),
      ),
    );
  }
}
