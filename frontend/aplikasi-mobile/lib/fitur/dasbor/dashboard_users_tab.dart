import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';
import 'dashboard_summary_bar.dart';

class DashboardUsersTab extends StatefulWidget {
  const DashboardUsersTab({super.key});

  @override
  State<DashboardUsersTab> createState() => _DashboardUsersTabState();
}

class _DashboardUsersTabState extends State<DashboardUsersTab> {
  final AppDataSource _dataSource = AppDataSource();
  bool _loading = true;
  List<Map<String, dynamic>> _users = [];
  List<Map<String, dynamic>> _roles = [];
  Map<String, dynamic> _stats = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await _dataSource.api.getJson('/dashboard/users');
      setState(() {
        _users = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _roles = List<Map<String, dynamic>>.from(res['roles'] ?? []);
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
    final userCtrl = TextEditingController(text: item?['username']?.toString() ?? '');
    final emailCtrl = TextEditingController(text: item?['email']?.toString() ?? '');
    final passCtrl = TextEditingController();
    final selectedRoleIds = <int>{
      ...(item?['roles'] as List<dynamic>? ?? []).map((r) => (r as Map<String, dynamic>)['id'] as int),
    };

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Ubah User' : 'Tambah User Baru', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap')),
                const SizedBox(height: 10),
                TextField(controller: userCtrl, decoration: const InputDecoration(labelText: 'Username')),
                const SizedBox(height: 10),
                TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Email')),
                const SizedBox(height: 10),
                TextField(
                  controller: passCtrl,
                  obscureText: true,
                  decoration: InputDecoration(labelText: isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi (Min 6 karakter)'),
                ),
                const SizedBox(height: 12),
                const Text('Role Pengguna', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                const SizedBox(height: 4),
                ..._roles.map((r) {
                  final id = r['id'] as int;
                  return CheckboxListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    value: selectedRoleIds.contains(id),
                    activeColor: AppColors.primaryPine,
                    title: Text(r['display_name'].toString(), style: const TextStyle(fontSize: 12)),
                    onChanged: (checked) {
                      setDialogState(() {
                        if (checked == true) {
                          selectedRoleIds.add(id);
                        } else {
                          selectedRoleIds.remove(id);
                        }
                      });
                    },
                  );
                }),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: selectedRoleIds.isEmpty ? null : () => Navigator.pop(ctx, true),
              style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    if (saved != true) return;

    try {
      final payload = <String, dynamic>{
        'name': nameCtrl.text.trim(),
        'username': userCtrl.text.trim(),
        'email': emailCtrl.text.trim(),
        'role_ids': selectedRoleIds.toList(),
      };
      if (passCtrl.text.isNotEmpty) payload['password'] = passCtrl.text;

      if (isEdit) {
        await _dataSource.api.patchJson('/dashboard/users/${item['id']}', payload);
      } else {
        await _dataSource.api.postJson('/dashboard/users', payload);
      }
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _deleteUser(Map<String, dynamic> item) async {
    final ok = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus User',
      message: 'Hapus akun user ${item['name']}?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!ok) return;
    try {
      await _dataSource.api.deleteJson('/dashboard/users/${item['id']}');
      await _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isTablet = MediaQuery.of(context).size.width >= 768;
    final summaryItems = [
      SummaryStatItem(label: 'Total User', shortLabel: 'User', value: '${_stats['total_users'] ?? 0}', color: AppColors.primaryPine, badgeBg: AppColors.mintAccent),
      SummaryStatItem(label: 'Akun Dokter', shortLabel: 'Dokter', value: '${_stats['total_doctors'] ?? 0}', color: AppColors.successText, badgeBg: AppColors.successBg),
    ];

    return Column(
      children: [
        DashboardSummaryBar(title: 'Ringkasan User', items: summaryItems),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Daftar User Sistem', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              if (_dataSource.canCreateUser)
                ElevatedButton.icon(
                  onPressed: () => _openFormModal(),
                  icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
                  label: const Text('Tambah User', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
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
                  child: _users.isEmpty
                      ? ListView(padding: const EdgeInsets.all(24), children: const [Center(child: Text('Belum ada data user.', style: TextStyle(color: AppColors.textMuted)))])
                      : isTablet
                          ? GridView.builder(
                              padding: const EdgeInsets.all(16),
                              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 14, mainAxisSpacing: 14, mainAxisExtent: 175),
                              itemCount: _users.length,
                              itemBuilder: (_, i) => _card(_users[i]),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.all(16),
                              itemCount: _users.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 12),
                              itemBuilder: (_, i) => _card(_users[i]),
                            ),
                ),
        ),
      ],
    );
  }

  Widget _card(Map<String, dynamic> u) {
    final userRoles = (u['roles'] as List<dynamic>? ?? []).map((r) => (r as Map<String, dynamic>)['display_name'].toString()).toList();
    final isSelf = u['id'] == _dataSource.currentUser?.id;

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
              Text(u['name'].toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              const SizedBox(height: 2),
              Text('${u['username']} • ${u['email']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 4,
                children: userRoles.map((roleName) => Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: AppColors.mintAccent, borderRadius: BorderRadius.circular(8)),
                  child: Text(roleName, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                )).toList(),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              if (_dataSource.canEditUser)
                Expanded(
                  child: TextButton.icon(
                    onPressed: () => _openFormModal(u),
                    icon: const Icon(Icons.edit_outlined, size: 14, color: AppColors.primaryPine),
                    label: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.primaryPine)),
                    style: TextButton.styleFrom(backgroundColor: const Color(0xFFF1F5F9), minimumSize: const Size(0, 34), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                  ),
                ),
              if (_dataSource.canEditUser && _dataSource.canDeleteUser && !isSelf) const SizedBox(width: 8),
              if (_dataSource.canDeleteUser && !isSelf)
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _deleteUser(u),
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
