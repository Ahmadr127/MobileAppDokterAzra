import 'dart:convert';
import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../auth/models/app_models.dart';
import 'dashboard_common_widgets.dart';
import 'dashboard_forms.dart';

List<Widget> buildDashboardUsersSection({
  required BuildContext context,
  required ApiClient api,
  required UserProfile user,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required List<dynamic> roleSummary,
  required int totalUsers,
  required int trashedCount,
  required String statusFilter,
  required ValueChanged<String> onStatusChanged,
  required TextEditingController searchController,
  required ValueChanged<String> onSearchChanged,
  required VoidCallback onClearSearch,
  required int? busyId,
  required Future<void> Function() onReload,
  required Future<void> Function(int id) onRestoreUser,
  required Future<void> Function(String endpoint, int id, String confirmMsg, String successMsg) onDeleteItem,
}) {
  final canCreate = user.hasPermission('user:create');
  final canEdit = user.hasPermission('user:edit');
  final canDelete = user.hasPermission('user:delete');
  final canRestore = user.hasPermission('user:restore');

  const orderedSlugs = ['admin', 'direktur', 'manajer', 'dokter', 'doctor', 'ketua_ksm'];
  final sortedRoles = [...roleSummary]..sort((a, b) {
      final ia = orderedSlugs.indexOf((a as Map<String, dynamic>)['name']?.toString() ?? '');
      final ib = orderedSlugs.indexOf((b as Map<String, dynamic>)['name']?.toString() ?? '');
      return (ia == -1 ? 99 : ia).compareTo(ib == -1 ? 99 : ib);
    });

  return [
    if (sortedRoles.isNotEmpty) ...[
      DashboardSummaryToggleHeader(
        expanded: summaryExpanded,
        onToggle: onToggleSummary,
        inlinePills: sortedRoles.map((r) {
          final m = r as Map<String, dynamic>;
          return DashboardInlinePill(
            text: '${m['display_name'] ?? '-'}: ${m['users_count'] ?? 0}',
            bg: const Color(0xFFE2E8F0),
            fg: const Color(0xFF334155),
          );
        }).toList(),
      ),
      if (summaryExpanded) ...[
        DashboardTwoColumnGrid(
          children: sortedRoles.map((r) {
            final m = r as Map<String, dynamic>;
            return DashboardMobileStatCard(
              label: m['display_name']?.toString() ?? '-',
              value: '${m['users_count'] ?? 0}',
              color: const Color(0xFF1E293B),
              subtitle: m['name']?.toString(),
            );
          }).toList(),
        ),
        const SizedBox(height: 16),
      ],
    ],
    DashboardTableContainer(
      title: 'Daftar Akun User Terdaftar',
      subtitle: 'Kelola akun pengguna dan penetapan role RS Azra.',
      primaryAction: canCreate
          ? DashboardPrimaryButton(
              label: 'Tambah User',
              icon: Icons.add,
              onPressed: () async {
                final responses = await Future.wait([
                  api.get('/dashboard/roles'),
                  api.get('/dashboard/users'),
                ]);
                if (!context.mounted) return;
                final roles = responses[0]['data'] as List<dynamic>? ?? [];
                final ksmOptions = (responses[1]['ksm_options'] as List<dynamic>? ?? [])
                    .map((e) => e.toString())
                    .toList();
                if (await showUserFormSheet(context, api, roles: roles, ksmOptions: ksmOptions)) {
                  await onReload();
                }
              },
            )
          : null,
      filterChips: [
        DashboardFilterChip(label: 'Semua', value: '', count: totalUsers, activeValue: statusFilter, onSelected: onStatusChanged),
        ...sortedRoles.map((r) {
          final m = r as Map<String, dynamic>;
          return DashboardFilterChip(
            label: m['display_name']?.toString() ?? '-',
            value: m['name']?.toString() ?? '',
            count: (m['users_count'] as num?)?.toInt(),
            activeValue: statusFilter,
            onSelected: onStatusChanged,
          );
        }),
        DashboardFilterChip(label: 'Terhapus', value: 'trashed', count: trashedCount, activeValue: statusFilter, onSelected: onStatusChanged),
      ],
      showSearch: true,
      searchHint: 'Cari nama / username...',
      searchController: searchController,
      onSearchChanged: onSearchChanged,
      onClearSearch: onClearSearch,
      emptyText: 'Belum ada akun user untuk filter role ini.',
      items: items.map((raw) {
        final u = raw as Map<String, dynamic>;
        final id = (u['id'] as num).toInt();
        final isTrashed = u['deleted_at'] != null;
        final roles = (u['roles'] as List<dynamic>? ?? []);
        final busy = busyId == id;

        return Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(u['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                        Text('${u['username'] ?? '-'} Â· ${u['email'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                  if (id == user.id)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(color: AzraColors.mint, borderRadius: BorderRadius.circular(999)),
                      child: const Text('Anda', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AzraColors.pine)),
                    ),
                ],
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: roles.isEmpty
                    ? [const Text('Tanpa role', style: TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: Color(0xFF94A3B8)))]
                    : roles.map((r) {
                        return Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(color: AzraColors.mint.withValues(alpha: 0.7), borderRadius: BorderRadius.circular(6)),
                          child: Text(r.toString(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AzraColors.pine)),
                        );
                      }).toList(),
              ),
              if (u['ksm_name'] != null) ...[
                const SizedBox(height: 4),
                Text('${u['ksm_name']}${u['is_ksm_chair'] == true ? ' (Ketua KSM)' : ''}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
              ],
              if ((isTrashed && canRestore) || (!isTrashed && (canEdit || (canDelete && id != user.id)))) ...[
                const SizedBox(height: 10),
                if (isTrashed && canRestore)
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: busy ? null : () => onRestoreUser(id),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AzraColors.pine,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 9),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Pulihkan Akun', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    ),
                  )
                else
                  Row(
                    children: [
                      if (canEdit)
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () async {
                              final responses = await Future.wait([
                                api.get('/dashboard/roles'),
                                api.get('/dashboard/users'),
                              ]);
                              if (!context.mounted) return;
                              final roles = responses[0]['data'] as List<dynamic>? ?? [];
                              final ksmOptions = (responses[1]['ksm_options'] as List<dynamic>? ?? [])
                                  .map((e) => e.toString())
                                  .toList();
                              if (await showUserFormSheet(context, api, roles: roles, ksmOptions: ksmOptions, existing: u)) {
                                await onReload();
                              }
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF1F5F9),
                              foregroundColor: AzraColors.pine,
                              elevation: 0,
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                      if (canEdit && canDelete && id != user.id) const SizedBox(width: 8),
                      if (canDelete && id != user.id)
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => onDeleteItem('/dashboard/users', id, 'Hapus akun user ${u['name']}?', 'Akun user berhasil dihapus.'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFE11D48),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                              padding: const EdgeInsets.symmetric(vertical: 9),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          ),
                        ),
                    ],
                  ),
              ],
            ],
          ),
        );
      }).toList(),
    ),
  ];
}

List<Widget> buildDashboardRolesSection({
  required BuildContext context,
  required ApiClient api,
  required UserProfile user,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Future<void> Function() onReload,
  required Future<void> Function(String endpoint, int id, String confirmMsg, String successMsg) onDeleteItem,
}) {
  final canCreate = user.hasPermission('role:create');
  final canEdit = user.hasPermission('role:edit');
  final canDelete = user.hasPermission('role:delete');

  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        DashboardInlinePill(text: 'Total Role: ${items.length}', bg: AzraColors.mint, fg: AzraColors.pine),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(
        children: [
          DashboardMobileStatCard(label: 'Total Role Terdaftar', value: '${items.length}', color: AzraColors.pine, subtitle: 'Role sistem & custom'),
          const DashboardMobileStatCard(label: 'Permission Sistem', value: 'RBAC', color: Color(0xFF059669), subtitle: 'Hak akses granular'),
        ],
      ),
      const SizedBox(height: 16),
    ],
    DashboardTableContainer(
      title: 'Daftar Role & Hak Akses',
      subtitle: 'Kelola peran dan izin granular akses fitur RS Azra.',
      primaryAction: canCreate
          ? DashboardPrimaryButton(
              label: 'Buat Role',
              icon: Icons.add,
              onPressed: () async {
                final permsRes = await api.get('/dashboard/permissions');
                if (!context.mounted) return;
                if (await showRoleFormSheet(context, api, permissions: permsRes['data'] as List<dynamic>? ?? [])) {
                  await onReload();
                }
              },
            )
          : null,
      emptyText: 'Belum ada data role.',
      items: items.map((raw) {
        final r = raw as Map<String, dynamic>;
        final id = (r['id'] as num).toInt();
        final isSystem = r['is_system'] == true;
        return Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(r['display_name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B))),
                        Text('${r['name'] ?? '-'} Â· ${r['users_count'] ?? 0} user', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                    decoration: BoxDecoration(
                      color: isSystem ? AzraColors.mint : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      isSystem ? 'SISTEM' : 'CUSTOM',
                      style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: isSystem ? AzraColors.pine : const Color(0xFF475569)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                child: Text('${r['permissions_count'] ?? 0} permission aktif', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
              ),
              if (canEdit || (canDelete && !isSystem)) ...[
                const SizedBox(height: 10),
                Row(
                  children: [
                    if (canEdit)
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () async {
                            final permsRes = await api.get('/dashboard/permissions');
                            if (!context.mounted) return;
                            if (await showRoleFormSheet(context, api, permissions: permsRes['data'] as List<dynamic>? ?? [], existing: r)) {
                              await onReload();
                            }
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFF1F5F9),
                            foregroundColor: AzraColors.pine,
                            elevation: 0,
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: const Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                    if (canEdit && canDelete && !isSystem) const SizedBox(width: 8),
                    if (canDelete && !isSystem)
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => onDeleteItem('/dashboard/roles', id, 'Hapus role ${r['display_name']}?', 'Role berhasil dihapus.'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFE11D48),
                            side: const BorderSide(color: Color(0xFFFECDD3)),
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                  ],
                ),
              ],
            ],
          ),
        );
      }).toList(),
    ),
  ];
}

List<Widget> buildDashboardAuditLogsSection({
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Map<String, dynamic> counts,
  required List<String> actionOptions,
  required String selectedAction,
  required ValueChanged<String> onActionChanged,
  required TextEditingController searchController,
  required ValueChanged<String> onSearchChanged,
  required VoidCallback onClearSearch,
}) {
  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        DashboardInlinePill(text: 'Total: ${counts['total'] ?? items.length}', bg: AzraColors.mint, fg: AzraColors.pine),
        DashboardInlinePill(text: 'Hari Ini: ${counts['today'] ?? 0}', bg: const Color(0xFFE0F2FE), fg: const Color(0xFF075985)),
        DashboardInlinePill(text: 'Aktor: ${counts['unique_actors'] ?? 0}', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46)),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(
        children: [
          DashboardMobileStatCard(label: 'Total Aktivitas', value: '${counts['total'] ?? items.length}', color: const Color(0xFF1E293B)),
          DashboardMobileStatCard(label: 'Hari Ini', value: '${counts['today'] ?? 0}', color: AzraColors.pine),
          DashboardMobileStatCard(label: 'Aktor Unik', value: '${counts['unique_actors'] ?? 0}', color: const Color(0xFF059669)),
        ],
      ),
      const SizedBox(height: 16),
    ],
    DashboardTableContainer(
      title: 'Riwayat Audit Log',
      subtitle: 'Pantau aktivitas perubahan data dan persetujuan pada sistem RS Azra (khusus Admin).',
      extraFilter: actionOptions.isNotEmpty
          ? DropdownButtonFormField<String>(
              initialValue: actionOptions.contains(selectedAction) ? selectedAction : '',
              isExpanded: true,
              decoration: InputDecoration(
                filled: true,
                fillColor: Colors.white,
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
              ),
              style: const TextStyle(fontSize: 12, color: Color(0xFF334155), fontWeight: FontWeight.w600),
              items: [
                const DropdownMenuItem(value: '', child: Text('Semua Aksi')),
                ...actionOptions.map(
                  (act) => DropdownMenuItem(
                    value: act,
                    child: Text(act, overflow: TextOverflow.ellipsis),
                  ),
                ),
              ],
              onChanged: (v) => onActionChanged(v ?? ''),
            )
          : null,
      showSearch: true,
      searchHint: 'Cari aktor, aksi, target, IP...',
      searchController: searchController,
      onSearchChanged: onSearchChanged,
      onClearSearch: onClearSearch,
      emptyText: 'Belum ada catatan audit log.',
      items: items.map((raw) {
        final log = raw as Map<String, dynamic>;
        final created = log['created_at']?.toString() ?? '';
        final timeText = created.length >= 19 ? created.replaceFirst('T', ' ').substring(0, 19) : created;
        final oldVals = log['old_values'];
        final newVals = log['new_values'];

        return Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          log['actor_name']?.toString() ?? 'System / Unknown',
                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: Color(0xFF1E293B)),
                        ),
                        Text(
                          '${log['actor_username'] ?? '-'} â€¢ ${log['ip_address'] ?? '-'}',
                          style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: AzraColors.mint, borderRadius: BorderRadius.circular(999)),
                    child: Text(
                      log['action']?.toString() ?? '-',
                      style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AzraColors.pine),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 4,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                    decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6)),
                    child: Text(
                      '${log['target_type'] ?? '-'} #${log['target_id'] ?? '-'}',
                      style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                    ),
                  ),
                  if (timeText.isNotEmpty)
                    Text(timeText, style: const TextStyle(fontSize: 10.5, color: Color(0xFF94A3B8))),
                ],
              ),
              if (oldVals != null || newVals != null) ...[
                const SizedBox(height: 8),
                DashboardInfoBox(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (oldVals != null) ...[
                        const Text('Nilai Lama:', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFFBE123C))),
                        const SizedBox(height: 2),
                        Text(
                          const JsonEncoder.withIndent('  ').convert(oldVals),
                          style: const TextStyle(fontSize: 10, fontFamily: 'monospace', color: Color(0xFF334155)),
                        ),
                      ],
                      if (oldVals != null && newVals != null) const SizedBox(height: 6),
                      if (newVals != null) ...[
                        const Text('Nilai Baru:', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF047857))),
                        const SizedBox(height: 2),
                        Text(
                          const JsonEncoder.withIndent('  ').convert(newVals),
                          style: const TextStyle(fontSize: 10, fontFamily: 'monospace', color: Color(0xFF334155)),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ],
          ),
        );
      }).toList(),
    ),
  ];
}

List<Widget> buildDashboardWorkflowsSection({
  required BuildContext context,
  required ApiClient api,
  required UserProfile user,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Future<void> Function() onReload,
  required Future<void> Function(String endpoint, int id, String confirmMsg, String successMsg) onDeleteItem,
}) {
  final canCreate = user.hasPermission('workflow:create');
  final canEdit = user.hasPermission('workflow:edit');
  final canDelete = user.hasPermission('workflow:delete');
  final activeCount = items.where((w) => (w as Map<String, dynamic>)['is_active'] != false).length;
  final defaultCount = items.where((w) => (w as Map<String, dynamic>)['is_default'] == true).length;

  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        DashboardInlinePill(text: 'Total: ${items.length}', bg: const Color(0xFFE2E8F0), fg: const Color(0xFF334155)),
        DashboardInlinePill(text: 'Aktif: $activeCount', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46)),
        DashboardInlinePill(text: 'Default: $defaultCount', bg: const Color(0xFFFEF3C7), fg: const Color(0xFF92400E)),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(
        children: [
          DashboardMobileStatCard(label: 'Total Workflow', value: '${items.length}', color: const Color(0xFF1E293B)),
          DashboardMobileStatCard(label: 'Aktif', value: '$activeCount', color: const Color(0xFF059669)),
          DashboardMobileStatCard(label: 'Default', value: '$defaultCount', color: const Color(0xFFD97706)),
        ],
      ),
      const SizedBox(height: 16),
    ],
    DashboardTableContainer(
      title: 'Daftar Workflow Approval Cuti',
      subtitle: 'Atur urutan langkah dan role penyetuju cuti dokter secara dinamis.',
      primaryAction: canCreate
          ? DashboardPrimaryButton(
              label: 'Tambah Workflow',
              icon: Icons.add,
              onPressed: () async {
                final rolesRes = await api.get('/dashboard/roles');
                if (!context.mounted) return;
                if (await showWorkflowFormSheet(context, api, roles: rolesRes['data'] as List<dynamic>? ?? [])) {
                  await onReload();
                }
              },
            )
          : null,
      emptyText: 'Belum ada template workflow approval.',
      items: items.map((raw) {
        final w = raw as Map<String, dynamic>;
        final id = (w['id'] as num).toInt();
        final isDefault = w['is_default'] == true;
        final isActive = w['is_active'] != false;
        final stepList = (w['steps'] as List<dynamic>? ?? []);
        final steps = stepList.map((s) => '${s['step_order']}. ${s['role'] ?? s['name']}').join(' â†’ ');

        return Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(w['name']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: AzraColors.pine)),
                        if (w['description'] != null && w['description'].toString().isNotEmpty)
                          Text(w['description'].toString(), style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                  if (isDefault)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                      decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(999)),
                      child: const Text('Default', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF92400E))),
                    ),
                ],
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(6)),
                    child: Text('${stepList.length} Step', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: isActive ? const Color(0xFFECFDF5) : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isActive ? 'Aktif' : 'Nonaktif',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: isActive ? const Color(0xFF047857) : const Color(0xFF64748B)),
                    ),
                  ),
                ],
              ),
              if (steps.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(steps, style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569), fontWeight: FontWeight.w500)),
              ],
              if (canEdit || (canDelete && !isDefault)) ...[
                const SizedBox(height: 10),
                Row(
                  children: [
                    if (canEdit)
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () async {
                            final rolesRes = await api.get('/dashboard/roles');
                            if (!context.mounted) return;
                            if (await showWorkflowFormSheet(context, api, roles: rolesRes['data'] as List<dynamic>? ?? [], existing: w)) {
                              await onReload();
                            }
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFFEF3C7),
                            foregroundColor: const Color(0xFFB45309),
                            elevation: 0,
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: const Text('Edit', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                    if (canEdit && canDelete && !isDefault) const SizedBox(width: 8),
                    if (canDelete && !isDefault)
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => onDeleteItem('/dashboard/workflows', id, 'Hapus workflow ${w['name']}?', 'Workflow dihapus.'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFE11D48),
                            side: const BorderSide(color: Color(0xFFFECDD3)),
                            padding: const EdgeInsets.symmetric(vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                      ),
                  ],
                ),
              ],
            ],
          ),
        );
      }).toList(),
    ),
  ];
}
