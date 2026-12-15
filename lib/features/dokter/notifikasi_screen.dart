import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/azra_theme.dart';
import '../../core/widgets/azra_widgets.dart';

class NotifikasiScreen extends StatefulWidget {
  final ApiClient api;

  const NotifikasiScreen({super.key, required this.api});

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
      setState(() {
        _counts = res['counts'] as Map<String, dynamic>? ?? {};
        _items = res['data'] as List<dynamic>? ?? [];
      });
    } catch (e) {
      if (mounted) showAzraSnack(context, e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _markAll() async {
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pusat Notifikasi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            width: double.infinity,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: double.infinity,
                  child: AzraLoadingButton(
                    label: 'Tandai Semua Dibaca',
                    loading: _markingAll,
                    icon: Icons.done_all,
                    onPressed: _markAll,
                  ),
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    _chip('Semua (${_counts['all'] ?? 0})', ''),
                    _chip('Visite (${_counts['visit'] ?? 0})', 'visit'),
                    _chip('Jasmed (${_counts['jasmed'] ?? 0})', 'jasmed'),
                    _chip('Cuti (${_counts['cuti'] ?? 0})', 'cuti'),
                  ],
                ),
              ],
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _items.isEmpty
                        ? ListView(
                            children: const [
                              SizedBox(height: 80),
                              Center(child: Text('Tidak ada notifikasi.', style: TextStyle(color: Color(0xFF94A3B8)))),
                            ],
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: _items.length,
                            separatorBuilder: (_, _) => const SizedBox(height: 10),
                            itemBuilder: (_, idx) {
                              final n = _items[idx] as Map<String, dynamic>;
                              final id = (n['id'] as num).toInt();
                              final isRead = n['is_read'] == true;
                              return AzraCard(
                                accentColor: isRead ? null : AzraColors.pine,
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      n['title']?.toString() ?? '-',
                                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      n['body']?.toString() ?? '-',
                                      style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                                    ),
                                    if (!isRead) ...[
                                      const SizedBox(height: 10),
                                      Align(
                                        alignment: Alignment.centerRight,
                                        child: AzraLoadingButton(
                                          label: 'Tandai dibaca',
                                          loading: _markingId == id,
                                          icon: Icons.check,
                                          onPressed: () => _markRead(id),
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
        ],
      ),
    );
  }

  Widget _chip(String label, String val) {
    final active = _category == val;
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: active ? Colors.white : const Color(0xFF334155))),
      selected: active,
      selectedColor: AzraColors.pine,
      backgroundColor: const Color(0xFFF1F5F9),
      showCheckmark: false,
      onSelected: (_) {
        setState(() => _category = val);
        _load();
      },
    );
  }
}
