import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/widgets/azra_widgets.dart';

class NotifikasiScreen extends StatefulWidget {
  final ApiClient api;
  final bool embedded;
  final ValueChanged<int>? onUnreadUpdated;

  const NotifikasiScreen({
    super.key,
    required this.api,
    this.embedded = false,
    this.onUnreadUpdated,
  });

  @override
  State<NotifikasiScreen> createState() => _NotifikasiScreenState();
}

class _NotifikasiScreenState extends State<NotifikasiScreen> {
  bool _loading = true;
  bool _markingAll = false;
  String _category = '';
  Map<String, dynamic> _counts = {};
  List<dynamic> _items = [];
  int? _markingId;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await widget.api.get('/doctor/notifications', query: {
        if (_category.isNotEmpty) 'category': _category,
      });
      if (!mounted) return;
      final items = res['data'] as List<dynamic>? ?? [];
      final counts = res['counts'] as Map<String, dynamic>? ?? {};
      setState(() {
        _counts = counts;
        _items = items;
      });
      final unread = (res['unread_count'] as num?)?.toInt() ??
          items.where((n) => (n as Map<String, dynamic>)['is_read'] != true).length;
      widget.onUnreadUpdated?.call(unread);
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _markAll() async {
    final confirmed = await showAzraConfirmDialog(
      context: context,
      title: 'Konfirmasi Notifikasi',
      message: 'Apakah Anda yakin ingin menandai semua notifikasi sebagai telah dibaca?',
      confirmText: 'Ya, Tandai Semua',
      cancelText: 'Tidak',
    );
    if (!confirmed || !mounted) return;
    setState(() => _markingAll = true);
    try {
      await widget.api.patch('/doctor/notifications/read-all');
      if (!mounted) return;
      showAzraSnack(context, 'Semua notifikasi ditandai sudah dibaca.');
      await _load();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _markingAll = false);
    }
  }

  Future<void> _markRead(int id) async {
    setState(() => _markingId = id);
    try {
      await widget.api.patch('/doctor/notifications/$id/read');
      await _load();
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _markingId = null);
    }
  }

  String _categoryLabel(String? cat) {
    switch (cat) {
      case 'visit':
        return 'VISITE';
      case 'jasmed':
        return 'JASA MEDIS';
      case 'cuti':
        return 'CUTI';
      default:
        return 'UMUM';
    }
  }

  Color _categoryBg(String? cat) {
    switch (cat) {
      case 'visit':
        return const Color(0xFFD1FAE5);
      case 'jasmed':
        return const Color(0xFFFEF3C7);
      case 'cuti':
        return const Color(0xFFF3E8FF);
      default:
        return const Color(0xFFDBEAFE);
    }
  }

  Color _categoryFg(String? cat) {
    switch (cat) {
      case 'visit':
        return const Color(0xFF065F46);
      case 'jasmed':
        return const Color(0xFF92400E);
      case 'cuti':
        return const Color(0xFF6B21A8);
      default:
        return const Color(0xFF1E40AF);
    }
  }

  @override
  Widget build(BuildContext context) {
    final content = Column(
      children: [
          Container(
            color: AzraColors.surface,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            width: double.infinity,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Pusat Notifikasi', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B))),
                    ElevatedButton.icon(
                      onPressed: _markingAll ? null : _markAll,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AzraColors.pine,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
                      ),
                      icon: _markingAll
                          ? const SizedBox(width: 13, height: 13, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Icon(Icons.check, size: 15),
                      label: const Text('Tandai Semua Dibaca', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      _chip('Semua', '', (_counts['all'] as num?)?.toInt()),
                      _chip('Visite', 'visit', (_counts['visit'] as num?)?.toInt()),
                      _chip('Jasmed', 'jasmed', (_counts['jasmed'] as num?)?.toInt()),
                      _chip('Cuti', 'cuti', (_counts['cuti'] as num?)?.toInt()),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: AnimatedSwitcher(
              duration: const Duration(milliseconds: 220),
              child: _loading
                  ? const AzraListSkeleton(key: ValueKey('notif-loading'))
                  : RefreshIndicator(
                      key: const ValueKey('notif-loaded'),
                      onRefresh: _load,
                      child: _items.isEmpty
                          ? ListView(
                              children: const [
                                SizedBox(height: 80),
                                Center(child: Text('Tidak ada notifikasi untuk kategori ini.', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 12))),
                              ],
                            )
                          : AzraLazyListView(
                              padding: const EdgeInsets.all(16),
                              totalCount: _items.length,
                              itemBuilder: (_, idx) {
                              final n = _items[idx] as Map<String, dynamic>;
                              final id = (n['id'] as num).toInt();
                              final isRead = n['is_read'] == true;
                              final cat = n['category']?.toString();
                              final created = n['created_at']?.toString() ?? '';
                              final timeText = created.length >= 16 ? created.replaceFirst('T', ' ').substring(0, 16) : created;

                              return Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: isRead ? Colors.white : AzraColors.mint.withValues(alpha: 0.45),
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: isRead ? AzraColors.border : AzraColors.pine.withValues(alpha: 0.35),
                                  ),
                                  boxShadow: [
                                    BoxShadow(
                                      color: AzraColors.dark.withValues(alpha: 0.04),
                                      blurRadius: 8,
                                      offset: const Offset(0, 2),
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
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: _categoryBg(cat),
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            _categoryLabel(cat),
                                            style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: _categoryFg(cat)),
                                          ),
                                        ),
                                        if (timeText.isNotEmpty)
                                          Text(timeText, style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      n['title']?.toString() ?? '-',
                                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: Color(0xFF1E293B)),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      n['body']?.toString() ?? '-',
                                      style: const TextStyle(fontSize: 12, color: Color(0xFF475569), height: 1.4),
                                    ),
                                    if (!isRead) ...[
                                      const SizedBox(height: 10),
                                      Align(
                                        alignment: Alignment.centerRight,
                                        child: OutlinedButton.icon(
                                          onPressed: _markingId == id ? null : () => _markRead(id),
                                          style: OutlinedButton.styleFrom(
                                            backgroundColor: Colors.white,
                                            foregroundColor: AzraColors.pine,
                                            side: BorderSide(color: AzraColors.pine.withValues(alpha: 0.35)),
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                          ),
                                          icon: _markingId == id
                                              ? const SizedBox(width: 13, height: 13, child: CircularProgressIndicator(strokeWidth: 2, color: AzraColors.pine))
                                              : const Icon(Icons.check, size: 14),
                                          label: const Text('Tandai dibaca', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              );
                            },
                          ),
                    ),
            ),
          ),
        ],
      );

    if (widget.embedded) return content;
    return Scaffold(
      appBar: AppBar(title: const Text('Pusat Notifikasi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
      body: content,
    );
  }

  Widget _chip(String label, String val, int? count) {
    return AzraFilterChip(
      label: label,
      count: count,
      selected: _category == val,
      onTap: () {
        setState(() => _category = val);
        _load();
      },
    );
  }
}
