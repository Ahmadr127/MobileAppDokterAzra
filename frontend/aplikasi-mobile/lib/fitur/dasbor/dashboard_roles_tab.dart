import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardRolesTab extends StatefulWidget {
  const DashboardRolesTab({super.key});

  @override
  State<DashboardRolesTab> createState() => _DashboardRolesTabState();
}

class _DashboardRolesTabState extends State<DashboardRolesTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  List<Map<String, dynamic>> _roles = [];
  List<Map<String, dynamic>> _permissions = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/roles');
      setState(() {
        _roles = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _permissions = List<Map<String, dynamic>>.from(res['permissions'] ?? []);
        _stats = Map<String, dynamic>.from(res['stats'] ?? {});
      });
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openFormModal([Map<String, dynamic>? item]) async {
    final isEdit = item != null;
    final nameCtrl = TextEditingController(text: item?['name']?.toString() ?? '');
    final displayCtrl = TextEditingController(text: item?['display_name']?.toString() ?? '');
    final descCtrl = TextEditingController(text: item?['description']?.toString() ?? '');
    final selectedPermIds = <int>{
      ...(item?['permission_ids'] as List<dynamic>? ?? []).map((e) => e as int),
    };

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah Role & Hak Akses' : 'Tambah Role Baru', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (!isEdit) ...[
                    TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Slug Role (mis. supervisor)')),
                    const SizedBox(height: 10),
                  ],
                  TextField(controller: displayCtrl, decoration: const InputDecoration(labelText: 'Nama Tampilan Role')),
                  const SizedBox(height: 10),
                  TextField(controller: descCtrl, decoration: const InputDecoration(labelText: 'Deskripsi')),
                  const SizedBox(height: 12),
                  const Text('Daftar Hak Akses (Permissions)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                  const SizedBox(height: 4),
                  ..._permissions.map((p) {
                    final id = p['id'] as int;
                    return CheckboxListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      value: selectedPermIds.contains(id),
                      activeColor: AppColors.primaryPine,
                      title: Text(p['name'].toString(), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                      subtitle: p['description'] != null ? Text(p['description'].toString(), style: const TextStyle(fontSize: 10)) : null,
                      onChanged: (checked) {
                        setDialogState(() {
                          if (checked == true) {
                            selectedPermIds.add(id);
                          } else {
                            selectedPermIds.remove(id);
                          }
                        });
                      },
                    );
                  }),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, true),
              style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    if (saved != true) return;

    try {
      if (isEdit) {
        await _dataSource.api.patchJson('/dashboard/roles/${item['id']}', {
          'display_name': displayCtrl.text.trim(),
          'description': descCtrl.text.trim(),
          'permission_ids': selectedPermIds.toList(),
        });
      } else {
        await _dataSource.api.postJson('/dashboard/roles', {
          'name': nameCtrl.text.trim(),
          'display_name': displayCtrl.text.trim(),
          'description': descCtrl.text.trim(),
          'permission_ids': selectedPermIds.toList(),
        });
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deleteRole(Map<String, dynamic> item) async {
    final ok = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus Role',
      message: 'Hapus role ${item['display_name']}?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!ok) return;
    try {
      await _dataSource.api.deleteJson('/dashboard/roles/${item['id']}');
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Total Role', shortLabel: 'Role', value: '${_stats['total_roles'] ?? 0}', color: AppColors.primaryPine, badgeBg: AppColors.mintAccent),
      SummaryStatItem(label: 'Total Hak Akses', shortLabel: 'Hak Akses', value: '${_stats['total_permissions'] ?? 0}', color: AppColors.blueText, badgeBg: AppColors.blueBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan Role', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Daftar Role & Hak Akses', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              if (_dataSource.canCreateRole)
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.add_moderator_outlined, size: 16),
                  label: const Text('Tambah Role', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                  style: ElevatedButton.styleFrom(minimumSize: const Size(0, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                ),
            ],
          ),
        ),
        const Divider(height: 1, color: AppColors.cardBorder),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: AppColors.primaryPine))
              : RefreshIndicator(
                  color: AppColors.primaryPine,
                  onRefresh: _load,
                  child: _roles.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada data role.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 185),
                              itemCount: _roles.length,
                              itemBuilder: (_, i) => _card(_roles[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _roles.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_roles[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _card(Map<String, dynamic> r) {
    final isSystem = r['is_system'] == true;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: AppColors.cardBorder)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(child: Text(r['display_name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark))),
                  if (isSystem)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(8)),
                      child: const Text('SISTEM', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                    ),
                ],
              ),
              const SizedBox(height: 2),
              Text('${r['name']} • ${r['users_count']} User • ${r['permissions_count']} Permission', style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
              if (r['description'] != null) ...[
                const SizedBox(height: 6),
                Text(r['description'].toString(), maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textDark)),
              ],
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              if (_dataSource.canEditRole)
                Expanded(
                  child: TextButton.icon(
                    onPressed: () => _openFormModal(r),
                    icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                    label: const Text('Ubah Hak Akses', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                    style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                  ),
                ),
              if (_dataSource.canEditRole && _dataSource.canDeleteRole && !isSystem) const SizedBox(width: 8),
              if (_dataSource.canDeleteRole && !isSystem)
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _deleteRole(r),
                    icon: const Icon(Icons.delete_outline_rounded, size: 14),
                    label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                    style: OutlinedButton.styleFrom(foregroundColor: AppColors.dangerText, side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3)), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
