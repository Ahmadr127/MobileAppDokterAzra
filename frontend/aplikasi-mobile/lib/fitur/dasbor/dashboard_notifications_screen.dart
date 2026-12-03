import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';

class DashboardNotificationsScreen extends StatefulWidget {
  const DashboardNotificationsScreen({super.key});

  @override
  State<DashboardNotificationsScreen> createState() => _DashboardNotificationsScreenState();
}

class _DashboardNotificationsScreenState extends State<DashboardNotificationsScreen> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];
  int _unreadCount = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/notifications');
      final list = List<Map<String, dynamic>>.from(res['data'] ?? []);
      final unread = (res['unread_count'] as num?)?.toInt() ??
          list.where((n) => n['is_read'] != true).length;
      _dataSource.dashboardUnreadNotifications = unread;
      if (mounted) {
        setState(() {
          _items = list;
          _unreadCount = unread;
        });
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _markAsRead(int id) async {
    try {
      await _dataSource.api.patchJson('/dashboard/notifications/$id/read');
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _markAllAsRead() async {
    try {
      await _dataSource.api.patchJson('/dashboard/notifications/read-all');
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  String _formatDate(String? iso) {
    if (iso == null || iso.isEmpty) return '';
    final dt = DateTime.tryParse(iso)?.toLocal();
    if (dt == null) return iso;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hh:$mm';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        shape: const Border(bottom: BorderSide(color: AppColors.cardBorder)),
        title: const Text(
          'Pusat Notifikasi Dashboard',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
          : RefreshIndicator(
              color: AppColors.primaryPine,
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: AppColors.cardBorder),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: RichText(
                            text: TextSpan(
                              style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                              children: [
                                const TextSpan(text: 'Menampilkan '),
                                TextSpan(
                                  text: '${_items.length}',
                                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.textDark),
                                ),
                                const TextSpan(text: ' notifikasi ('),
                                TextSpan(
                                  text: '$_unreadCount belum dibaca',
                                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.primaryPine),
                                ),
                                const TextSpan(text: ').'),
                              ],
                            ),
                          ),
                        ),
                        if (_unreadCount > 0) ...[
                          const SizedBox(width: 8),
                          ElevatedButton(
                            onPressed: _markAllAsRead,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppColors.primaryPine,
                              minimumSize: const Size(0, 34),
                              padding: const EdgeInsets.symmetric(horizontal: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                            child: const Text(
                              'Tandai Semua Dibaca',
                              style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: AppColors.cardBorder),
                    ),
                    child: _items.isEmpty
                        ? const Padding(
                            padding: EdgeInsets.all(32),
                            child: Center(
                              child: Text(
                                'Belum ada notifikasi untuk akun Anda.',
                                style: TextStyle(fontSize: 12, color: AppColors.textMuted),
                              ),
                            ),
                          )
                        : Column(
                            children: List.generate(_items.length, (i) {
                              final n = _items[i];
                              final isRead = n['is_read'] == true;
                              final cat = (n['category'] ?? 'sistem').toString().toUpperCase();
                              return Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: isRead ? Colors.white : AppColors.mintAccent.withValues(alpha: 0.35),
                                  border: i < _items.length - 1
                                      ? const Border(bottom: BorderSide(color: AppColors.cardBorder))
                                      : null,
                                  borderRadius: i == 0 && _items.length == 1
                                      ? BorderRadius.circular(16)
                                      : i == 0
                                          ? const BorderRadius.vertical(top: Radius.circular(16))
                                          : i == _items.length - 1
                                              ? const BorderRadius.vertical(bottom: Radius.circular(16))
                                              : null,
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: isRead ? const Color(0xFFF1F5F9) : AppColors.primaryPine,
                                            borderRadius: BorderRadius.circular(20),
                                          ),
                                          child: Text(
                                            cat,
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.bold,
                                              color: isRead ? AppColors.textMuted : Colors.white,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        Text(
                                          _formatDate(n['created_at']?.toString()),
                                          style: const TextStyle(fontSize: 11, color: AppColors.textMuted),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      (n['title'] ?? '').toString(),
                                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark),
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      (n['body'] ?? '').toString(),
                                      style: const TextStyle(fontSize: 12, color: AppColors.textMuted, height: 1.4),
                                    ),
                                    if (!isRead) ...[
                                      const SizedBox(height: 10),
                                      OutlinedButton(
                                        onPressed: () => _markAsRead((n['id'] as num).toInt()),
                                        style: OutlinedButton.styleFrom(
                                          foregroundColor: AppColors.primaryPine,
                                          side: BorderSide(color: AppColors.primaryPine.withValues(alpha: 0.4)),
                                          minimumSize: const Size(0, 32),
                                          padding: const EdgeInsets.symmetric(horizontal: 12),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                        child: const Text(
                                          'Tandai Dibaca',
                                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              );
                            }),
                          ),
                  ),
                ],
              ),
            ),
    );
  }
}
