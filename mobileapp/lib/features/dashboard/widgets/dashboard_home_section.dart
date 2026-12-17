import 'package:flutter/material.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/azra_widgets.dart';
import '../../auth/models/app_models.dart';
import 'dashboard_common_widgets.dart';

List<Widget> buildDashboardHomeSection({
  required BuildContext context,
  required UserProfile user,
  required Map<String, dynamic> summary,
  required bool summaryExpanded,
  required VoidCallback onToggleSummaryExpanded,
  required void Function(String section, {String status}) onOpenSectionWithFilter,
  required bool isManager,
  required bool isDirektur,
  required int? busyId,
  required Future<void> Function(int id) onApproveLeave,
  required Future<void> Function(int id) onRejectLeave,
}) {
  final leaves = summary['leaves'] as Map<String, dynamic>?;
  final jasmed = summary['jasmed'] as Map<String, dynamic>?;
  final recentLeaves = (summary['recent_leaves'] as List<dynamic>? ?? []);
  final canApproveLeaves = user.hasPermission('leave:approve');
  final isAdmin = user.hasRole('admin');
  final canViewLeaves = user.hasPermission('leave:view');

  final leaveCards = <Widget>[
    if (leaves != null && canApproveLeaves)
      DashboardKpiCard(
        label: 'Menunggu Persetujuan Anda',
        value: '${leaves['actionable'] ?? 0}',
        pillText: 'Giliran Anda',
        dotColor: const Color(0xFFF59E0B),
        pillBg: const Color(0xFFFFFBEB),
        pillFg: const Color(0xFFB45309),
        onTap: () => onOpenSectionWithFilter('leaves', status: 'pending'),
      ),
    if (leaves != null) ...[
      DashboardKpiCard(
        label: 'Cuti Sedang Diproses',
        value: '${leaves['pending'] ?? 0}',
        pillText: 'Proses',
        dotColor: const Color(0xFFFBBF24),
        pillBg: const Color(0xFFFFFBEB),
        pillFg: const Color(0xFFB45309),
        onTap: () => onOpenSectionWithFilter('leaves', status: 'pending'),
      ),
      DashboardKpiCard(
        label: 'Cuti Disetujui',
        value: '${leaves['approved'] ?? 0}',
        pillText: 'Disetujui',
        dotColor: const Color(0xFF10B981),
        pillBg: const Color(0xFFECFDF5),
        pillFg: const Color(0xFF047857),
        onTap: () => onOpenSectionWithFilter('leaves', status: 'disetujui'),
      ),
      DashboardKpiCard(
        label: 'Cuti Ditolak',
        value: '${leaves['rejected'] ?? 0}',
        pillText: 'Ditolak',
        dotColor: const Color(0xFFF43F5E),
        pillBg: const Color(0xFFFFF1F2),
        pillFg: const Color(0xFFBE123C),
        onTap: () => onOpenSectionWithFilter('leaves', status: 'ditolak'),
      ),
      DashboardKpiCard(
        label: 'Cuti Dibatalkan',
        value: '${leaves['cancelled'] ?? 0}',
        pillText: 'Dibatalkan',
        dotColor: const Color(0xFF94A3B8),
        pillBg: const Color(0xFFF1F5F9),
        pillFg: const Color(0xFF475569),
        onTap: () => onOpenSectionWithFilter('leaves', status: 'dibatalkan'),
      ),
    ],
  ];

  final opCards = <Widget>[
    if (summary['users_count'] != null)
      DashboardKpiCard(
        label: 'Akun User',
        value: '${summary['users_count']}',
        pillText: 'Terdaftar',
        dotColor: AzraColors.pine,
        pillBg: AzraColors.mint,
        pillFg: AzraColors.pine,
        onTap: () => onOpenSectionWithFilter('users'),
      ),
    if (summary['doctors_count'] != null)
      DashboardKpiCard(
        label: 'Dokter Aktif',
        value: '${summary['doctors_count']}',
        pillText: 'Aktif',
        dotColor: const Color(0xFF10B981),
        pillBg: const Color(0xFFECFDF5),
        pillFg: const Color(0xFF047857),
        onTap: () => onOpenSectionWithFilter('users', status: 'dokter'),
      ),
    if (summary['roles_count'] != null)
      DashboardKpiCard(
        label: 'Role RBAC',
        value: '${summary['roles_count']}',
        pillText: 'Role',
        dotColor: const Color(0xFF64748B),
        pillBg: const Color(0xFFF1F5F9),
        pillFg: const Color(0xFF475569),
        onTap: () => onOpenSectionWithFilter('roles'),
      ),
    if (summary['workflows_count'] != null)
      DashboardKpiCard(
        label: 'Workflow Approval',
        value: '${summary['workflows_count']}',
        pillText: 'Alur',
        dotColor: const Color(0xFF6366F1),
        pillBg: const Color(0xFFEEF2FF),
        pillFg: const Color(0xFF4338CA),
        onTap: () => onOpenSectionWithFilter('workflows'),
      ),
    if (jasmed != null)
      DashboardKpiCard(
        label: 'Jasmed Proses',
        value: '${jasmed['pending_count'] ?? 0}',
        valueColor: ((jasmed['pending_count'] as num?)?.toInt() ?? 0) > 0
            ? const Color(0xFFD97706)
            : const Color(0xFF0F172A),
        pillText: 'Verifikasi',
        dotColor: const Color(0xFFF59E0B),
        pillBg: const Color(0xFFFFFBEB),
        pillFg: const Color(0xFFB45309),
        onTap: () => onOpenSectionWithFilter('jasmed', status: 'pending'),
      ),
    if (summary['patients_count'] != null)
      DashboardKpiCard(
        label: 'Master Pasien',
        value: '${summary['patients_count']}',
        pillText: 'Pasien',
        dotColor: const Color(0xFF0EA5E9),
        pillBg: const Color(0xFFF0F9FF),
        pillFg: const Color(0xFF0369A1),
        onTap: () => onOpenSectionWithFilter('patients'),
      ),
    if (summary['visits_today_count'] != null)
      DashboardKpiCard(
        label: 'Jadwal Visite Hari Ini',
        value: '${summary['visits_today_count']}',
        pillText: 'Hari Ini',
        dotColor: const Color(0xFF14B8A6),
        pillBg: const Color(0xFFF0FDFA),
        pillFg: const Color(0xFF0F766E),
        onTap: () => onOpenSectionWithFilter('visits'),
      ),
  ];

  final hasKpiSection = leaveCards.isNotEmpty || opCards.isNotEmpty;

  return [
    if (hasKpiSection) ...[
      DashboardSummaryToggleHeader(
        expanded: summaryExpanded,
        onToggle: onToggleSummaryExpanded,
        inlinePills: [
          if (leaves != null) ...[
            if (canApproveLeaves)
              DashboardInlinePill(
                text: 'Giliran Anda: ${leaves['actionable'] ?? 0}',
                bg: const Color(0xFFFEF3C7),
                fg: const Color(0xFF92400E),
              ),
            DashboardInlinePill(
              text: 'Diproses: ${leaves['pending'] ?? 0}',
              bg: const Color(0xFFFEF3C7),
              fg: const Color(0xFF92400E),
            ),
            DashboardInlinePill(
              text: 'Disetujui: ${leaves['approved'] ?? 0}',
              bg: const Color(0xFFD1FAE5),
              fg: const Color(0xFF065F46),
            ),
            DashboardInlinePill(
              text: 'Ditolak: ${leaves['rejected'] ?? 0}',
              bg: const Color(0xFFFFE4E6),
              fg: const Color(0xFF9F1239),
            ),
            DashboardInlinePill(
              text: 'Dibatalkan: ${leaves['cancelled'] ?? 0}',
              bg: const Color(0xFFE2E8F0),
              fg: const Color(0xFF334155),
            ),
          ],
          if (summary['users_count'] != null)
            DashboardInlinePill(
              text: 'User: ${summary['users_count']}',
              bg: AzraColors.mint,
              fg: AzraColors.pine,
            ),
          if (summary['doctors_count'] != null)
            DashboardInlinePill(
              text: 'Dokter: ${summary['doctors_count']}',
              bg: const Color(0xFFD1FAE5),
              fg: const Color(0xFF065F46),
            ),
          if (summary['roles_count'] != null)
            DashboardInlinePill(
              text: 'Role: ${summary['roles_count']}',
              bg: const Color(0xFFE2E8F0),
              fg: const Color(0xFF334155),
            ),
          if (summary['workflows_count'] != null)
            DashboardInlinePill(
              text: 'Workflow: ${summary['workflows_count']}',
              bg: const Color(0xFFE2E8F0),
              fg: const Color(0xFF334155),
            ),
          if (jasmed != null)
            DashboardInlinePill(
              text: 'Jasmed Proses: ${jasmed['pending_count'] ?? 0}',
              bg: const Color(0xFFFEF3C7),
              fg: const Color(0xFF92400E),
            ),
          if (summary['patients_count'] != null)
            DashboardInlinePill(
              text: 'Pasien: ${summary['patients_count']}',
              bg: const Color(0xFFE0F2FE),
              fg: const Color(0xFF075985),
            ),
          if (summary['visits_today_count'] != null)
            DashboardInlinePill(
              text: 'Visite Hari Ini: ${summary['visits_today_count']}',
              bg: const Color(0xFFE0F2FE),
              fg: const Color(0xFF075985),
            ),
        ],
      ),
      if (summaryExpanded) ...[
        if (leaveCards.isNotEmpty) ...[
          DashboardTwoColumnGrid(children: leaveCards),
          const SizedBox(height: 12),
        ],
        if (opCards.isNotEmpty) DashboardTwoColumnGrid(children: opCards),
      ],
    ],
    if (canViewLeaves && !isAdmin) ...[
      const SizedBox(height: 20),
      Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              decoration: const BoxDecoration(
                border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
              ),
              child: Row(
                children: [
                  const Text(
                    'Pengajuan Cuti Terbaru',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      '${recentLeaves.length}',
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                    ),
                  ),
                ],
              ),
            ),
            if (recentLeaves.isEmpty)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(
                  child: Text(
                    'Belum ada pengajuan cuti dokter.',
                    style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
                  ),
                ),
              )
            else
              ...List.generate(recentLeaves.length, (idx) {
                final l = recentLeaves[idx] as Map<String, dynamic>;
                return Column(
                  children: [
                    if (idx > 0) const Divider(height: 1, color: Color(0xFFF1F5F9)),
                    _buildRecentLeaveMobileItem(
                      context: context,
                      leave: l,
                      isAdmin: isAdmin,
                      isManager: isManager,
                      isDirektur: isDirektur,
                      busyId: busyId,
                      onApproveLeave: onApproveLeave,
                      onRejectLeave: onRejectLeave,
                    ),
                  ],
                );
              }),
          ],
        ),
      ),
    ],
  ];
}

Widget _buildRecentLeaveMobileItem({
  required BuildContext context,
  required Map<String, dynamic> leave,
  required bool isAdmin,
  required bool isManager,
  required bool isDirektur,
  required int? busyId,
  required Future<void> Function(int id) onApproveLeave,
  required Future<void> Function(int id) onRejectLeave,
}) {
  final id = (leave['id'] as num).toInt();
  final status = leave['status']?.toString() ?? 'pending';
  final approvals = (leave['approvals'] as List<dynamic>? ?? []);
  final hideDirekturStep = isManager && !isAdmin && !isDirektur;
  final canApprove = leave['can_approve'] == true;
  final busy = busyId == id;

  int? activeStepOrder;
  if (status == 'pending') {
    for (final rawStep in approvals) {
      final step = rawStep as Map<String, dynamic>;
      if (step['status'] == 'pending') {
        activeStepOrder = (step['step_order'] as num?)?.toInt();
        break;
      }
    }
  }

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
                    leave['doctor_name']?.toString() ?? 'Dokter',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${AzraFormatters.formatLeaveDates(leave, collapseSameDay: false)} · ${leave['duration_days'] ?? 0} hari',
                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            InkWell(
              onTap: () => showAzraLeaveTimelineSheet(context, leave),
              borderRadius: BorderRadius.circular(6),
              child: const Padding(
                padding: EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                child: Text(
                  'Detail →',
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AzraColors.pine),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: [
            if (status == 'dibatalkan')
              const DashboardStepPill(
                text: 'Dibatalkan',
                bg: Color(0xFFF1F5F9),
                fg: Color(0xFF475569),
                border: Color(0xFFE2E8F0),
              )
            else
              ...approvals.where((raw) {
                final step = raw as Map<String, dynamic>;
                final stepStatus = step['status']?.toString() ?? '';
                if (stepStatus == 'skipped') return false;
                final rName = (step['role_name']?.toString() ?? '').toLowerCase();
                if (hideDirekturStep && rName == 'direktur') return false;
                return true;
              }).map((raw) {
                final step = raw as Map<String, dynamic>;
                final stepStatus = step['status']?.toString() ?? 'pending';
                final rName = step['role_name']?.toString() ?? '-';
                final stepOrder = (step['step_order'] as num?)?.toInt();
                if (stepStatus == 'approved') {
                  return DashboardStepPill(
                    text: '$rName: Disetujui',
                    bg: const Color(0xFFECFDF5),
                    fg: const Color(0xFF047857),
                    border: const Color(0xFFA7F3D0),
                  );
                } else if (stepStatus == 'rejected') {
                  return DashboardStepPill(
                    text: '$rName: Ditolak',
                    bg: const Color(0xFFFFF1F2),
                    fg: const Color(0xFFBE123C),
                    border: const Color(0xFFFECDD3),
                  );
                } else if (status == 'pending' && stepOrder != null && stepOrder == activeStepOrder) {
                  return DashboardStepPill(
                    text: '$rName: Proses',
                    bg: const Color(0xFFFFFBEB),
                    fg: const Color(0xFFB45309),
                    border: const Color(0xFFFDE68A),
                  );
                } else {
                  return DashboardStepPill(
                    text: '$rName: -',
                    bg: const Color(0xFFF8FAFC),
                    fg: const Color(0xFF64748B),
                    border: const Color(0xFFE2E8F0),
                  );
                }
              }),
          ],
        ),
        if (canApprove) ...[
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: ElevatedButton(
                  onPressed: busy ? null : () => onApproveLeave(id),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                    foregroundColor: Colors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: busy
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Text('Setuju', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: busy ? null : () => onRejectLeave(id),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFFE11D48),
                    side: const BorderSide(color: Color(0xFFFDA4AF)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ],
    ),
  );
}
