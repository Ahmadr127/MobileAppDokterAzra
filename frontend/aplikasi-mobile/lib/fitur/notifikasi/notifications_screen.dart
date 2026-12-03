import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/model/models.dart';
import '../../inti/tema/app_theme.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  String _categoryFilter = 'all';

  @override
  Widget build(BuildContext context) {
    final filtered = _categoryFilter == 'all'
        ? _dataSource.notifications
        : _dataSource.notifications.where((n) => n.category == _categoryFilter).toList();

    return Scaffold(
      backgroundColor: AppColors.lightSurface,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        shape: const Border(bottom: BorderSide(color: AppColors.cardBorder)),
        title: const Text('Pusat Notifikasi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark)),
        actions: [
          TextButton.icon(
            onPressed: () async {
              await _dataSource.markAllNotificationsAsRead();
              if (mounted) setState(() {});
            },
            icon: const Icon(Icons.done_all_rounded, size: 16, color: AppColors.primaryPine),
            label: const Text('Tandai Semua Dibaca', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
          ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 680),
          child: Column(
            children: [
              Container(
                color: AppColors.lightSurface,
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
                child: SizedBox(
                  height: 36,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: [
                      _filterChip('all', 'Semua'),
                      const SizedBox(width: 8),
                      _filterChip('visit', 'Visite'),
                      const SizedBox(width: 8),
                      _filterChip('jasmed', 'Jasmed'),
                      const SizedBox(width: 8),
                      _filterChip('cuti', 'Cuti'),
                    ],
                  ),
                ),
              ),
              Expanded(
                child: filtered.isEmpty
                    ? Center(
                        child: Container(
                          margin: const EdgeInsets.all(16),
                          padding: const EdgeInsets.symmetric(vertical: 40, horizontal: 20),
                          width: double.infinity,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: AppColors.cardBorder),
                          ),
                          child: const Text('Belum ada notifikasi.', textAlign: TextAlign.center, style: TextStyle(fontSize: 13, color: AppColors.textMuted)),
                        ),
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: filtered.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (_, index) => _notificationCard(filtered[index]),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _filterChip(String key, String label) {
    final active = _categoryFilter == key;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      showCheckmark: false,
      onSelected: (_) => setState(() => _categoryFilter = key),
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

  String _relativeTime(String raw) {
    final dt = DateTime.tryParse(raw);
    if (dt == null) return raw;
    final diff = DateTime.now().difference(dt.toLocal());
    if (diff.inSeconds < 60) return 'Baru saja';
    if (diff.inMinutes < 60) return '${diff.inMinutes} menit yang lalu';
    if (diff.inHours < 24) return '${diff.inHours} jam yang lalu';
    return '${diff.inDays} hari yang lalu';
  }

  Widget _notificationCard(NotificationModel item) {
    Color catBg = const Color(0xFFF3E8FF);
    Color catText = const Color(0xFF7E22CE);
    String catLabel = 'CUTI';
    if (item.category == 'visit') {
      catBg = AppColors.successBg;
      catText = AppColors.successText;
      catLabel = 'VISITE';
    } else if (item.category == 'jasmed') {
      catBg = AppColors.pendingBg;
      catText = AppColors.pendingText;
      catLabel = 'JASA MEDIS';
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: item.isRead ? Colors.white : AppColors.mintAccent.withValues(alpha: 0.45),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: item.isRead ? AppColors.cardBorder : AppColors.primaryPine.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: catBg, borderRadius: BorderRadius.circular(6)),
                child: Text(catLabel, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: catText)),
              ),
              Text(_relativeTime(item.createdAt), style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
            ],
          ),
          const SizedBox(height: 8),
          Text(item.title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
          const SizedBox(height: 4),
          Text(item.body, style: const TextStyle(fontSize: 12, color: AppColors.textMuted, height: 1.45)),
          if (!item.isRead) ...[
            const SizedBox(height: 8),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton.icon(
                onPressed: () async {
                  await _dataSource.markNotificationAsRead(item.id);
                  if (mounted) setState(() {});
                },
                icon: const Icon(Icons.check_rounded, size: 15, color: AppColors.primaryPine),
                label: const Text('Tandai dibaca', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
