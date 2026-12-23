import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/azra_widgets.dart';
import '../../auth/models/app_models.dart';
import 'dashboard_common_widgets.dart';

List<Widget> buildDashboardLeavesSection({
  required BuildContext context,
  required ApiClient api,
  required UserProfile user,
  required bool isManager,
  required bool isDirektur,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Map<String, dynamic> counts,
  required Map<String, dynamic> summary,
  required List<String> ksmOptions,
  required String ksmFilter,
  required String statusFilter,
  required ValueChanged<String> onKsmChanged,
  required ValueChanged<String> onStatusChanged,
  required TextEditingController searchController,
  required ValueChanged<String> onSearchChanged,
  required VoidCallback onClearSearch,
  required int? busyId,
  required Future<void> Function(int id) onApproveLeave,
  required Future<void> Function(int id) onRejectLeave,
  required Future<void> Function(String endpoint, int id, String confirmMsg, String successMsg) onDeleteItem,
}) {
  final canApproveLeaves = user.hasPermission('leave:approve');
  final isAdmin = user.hasRole('admin');
  final hideDirekturStep = isManager && !isAdmin && !isDirektur;
  final actionableCount = counts['actionable'] ?? (summary['leaves'] as Map<String, dynamic>?)?['actionable'] ?? 0;

  final statCards = <Widget>[
    if (canApproveLeaves)
      DashboardMobileStatCard(
        label: 'Giliran Persetujuan Anda',
        value: '$actionableCount',
        color: const Color(0xFFD97706),
      ),
    DashboardMobileStatCard(label: 'Cuti Diproses', value: '${counts['pending'] ?? 0}', color: const Color(0xFFD97706)),
    DashboardMobileStatCard(label: 'Cuti Disetujui', value: '${counts['disetujui'] ?? 0}', color: const Color(0xFF059669)),
    DashboardMobileStatCard(label: 'Cuti Ditolak', value: '${counts['ditolak'] ?? 0}', color: const Color(0xFFE11D48)),
    DashboardMobileStatCard(label: 'Cuti Dibatalkan', value: '${counts['dibatalkan'] ?? 0}', color: const Color(0xFF475569)),
  ];

  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        if (canApproveLeaves)
          DashboardInlinePill(
            text: 'Giliran Anda: $actionableCount',
            bg: const Color(0xFFFEF3C7),
            fg: const Color(0xFF92400E),
          ),
        DashboardInlinePill(text: 'Proses: ${counts['pending'] ?? 0}', bg: const Color(0xFFFEF3C7), fg: const Color(0xFF92400E)),
        DashboardInlinePill(text: 'Disetujui: ${counts['disetujui'] ?? 0}', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46)),
        DashboardInlinePill(text: 'Ditolak: ${counts['ditolak'] ?? 0}', bg: const Color(0xFFFFE4E6), fg: const Color(0xFF9F1239)),
        DashboardInlinePill(text: 'Dibatalkan: ${counts['dibatalkan'] ?? 0}', bg: const Color(0xFFE2E8F0), fg: const Color(0xFF334155)),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(children: statCards),
      const SizedBox(height: 16),
    ],
    DashboardTableContainer(
      title: 'Daftar Pengajuan Cuti Dokter',
      filterChips: [
        DashboardFilterChip(label: 'Semua', value: '', count: counts['all'], activeValue: statusFilter, onSelected: onStatusChanged),
        DashboardFilterChip(label: 'Proses', value: 'pending', count: counts['pending'], activeValue: statusFilter, onSelected: onStatusChanged),
        DashboardFilterChip(label: 'Disetujui', value: 'disetujui', count: counts['disetujui'], activeValue: statusFilter, onSelected: onStatusChanged),
        DashboardFilterChip(label: 'Ditolak', value: 'ditolak', count: counts['ditolak'], activeValue: statusFilter, onSelected: onStatusChanged),
        DashboardFilterChip(label: 'Dibatalkan', value: 'dibatalkan', count: counts['dibatalkan'], activeValue: statusFilter, onSelected: onStatusChanged),
      ],
      extraFilter: ksmOptions.isNotEmpty
          ? DashboardKsmDropdown(ksmOptions: ksmOptions, selectedKsm: ksmFilter, onChanged: onKsmChanged)
          : null,
      showSearch: true,
      searchHint: 'Cari nama dokter (min. 2 huruf)...',
      searchController: searchController,
      onSearchChanged: onSearchChanged,
      onClearSearch: onClearSearch,
      emptyText: 'Tidak ada data cuti dalam antrean.',
      items: items.map((raw) {
        final l = raw as Map<String, dynamic>;
        final id = (l['id'] as num).toInt();
        final status = l['status']?.toString() ?? 'pending';
        final approvals = (l['approvals'] as List<dynamic>? ?? []);
        final canApprove = l['can_approve'] == true;
        final canDelete = l['can_delete'] == true;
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
                          l['doctor_name']?.toString() ?? '-',
                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B)),
                        ),
                        Text(
                          l['specialty']?.toString() ?? '-',
                          style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      if (status == 'dibatalkan')
                        const DashboardStepPill(
                          text: 'Dibatalkan',
                          bg: Color(0xFFE2E8F0),
                          fg: Color(0xFF334155),
                          border: Color(0xFFCBD5E1),
                        )
                      else
                        ...approvals.where((a) {
                          final st = (a as Map<String, dynamic>)['status']?.toString() ?? '';
                          if (st == 'skipped') return false;
                          final rName = (a['role_name']?.toString() ?? '').toLowerCase();
                          if (hideDirekturStep && rName == 'direktur') return false;
                          return true;
                        }).map((a) {
                          final m = a as Map<String, dynamic>;
                          final st = m['status']?.toString() ?? 'pending';
                          final rName = m['role_name']?.toString() ?? '-';
                          final stepOrder = (m['step_order'] as num?)?.toInt();
                          if (st == 'approved') {
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 3),
                              child: DashboardStepPill(
                                text: '$rName: Disetujui',
                                bg: const Color(0xFFD1FAE5),
                                fg: const Color(0xFF065F46),
                                border: const Color(0xFFA7F3D0),
                              ),
                            );
                          } else if (st == 'rejected') {
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 3),
                              child: DashboardStepPill(
                                text: '$rName: Ditolak',
                                bg: const Color(0xFFFFE4E6),
                                fg: const Color(0xFF9F1239),
                                border: const Color(0xFFFECDD3),
                              ),
                            );
                          } else if (status == 'pending' && stepOrder != null && stepOrder == activeStepOrder) {
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 3),
                              child: DashboardStepPill(
                                text: '$rName: Proses',
                                bg: const Color(0xFFFEF3C7),
                                fg: const Color(0xFF92400E),
                                border: const Color(0xFFFDE68A),
                              ),
                            );
                          } else {
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 3),
                              child: DashboardStepPill(
                                text: '$rName: -',
                                bg: const Color(0xFFF1F5F9),
                                fg: const Color(0xFF64748B),
                                border: const Color(0xFFE2E8F0),
                              ),
                            );
                          }
                        }),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 10),
              DashboardInfoBox(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Tanggal & Durasi', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                    Wrap(
                      crossAxisAlignment: WrapCrossAlignment.center,
                      spacing: 4,
                      runSpacing: 2,
                      children: [
                        Text(
                          AzraFormatters.formatLeaveDates(l, collapseSameDay: false),
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                        ),
                        Text(
                          '(${l['duration_days']} Hari)',
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF059669)),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    const Text('Alasan Cuti', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                    Text(
                      (l['leave_reason_category']?.toString() ?? '-').toUpperCase(),
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                    ),
                    if (l['custom_leave_reason'] != null && l['custom_leave_reason'].toString().isNotEmpty)
                      Text(l['custom_leave_reason'].toString(), style: const TextStyle(fontSize: 11, color: Color(0xFF475569))),
                    const SizedBox(height: 8),
                    const Text('Dokter Pengganti', style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                    Text('Poli: ${l['poli_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                    Text('IGD: ${l['igd_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                    Text('Visite: ${l['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                  ],
                ),
              ),
              if (status == 'ditolak' && l['reviewer_note'] != null) ...[
                const SizedBox(height: 8),
                Text(
                  'Catatan penolakan: "${l['reviewer_note']}"',
                  style: const TextStyle(fontSize: 11, color: Color(0xFFE11D48), fontStyle: FontStyle.italic),
                ),
              ] else if (status == 'dibatalkan' && (l['cancel_reason'] != null || l['reviewer_note'] != null)) ...[
                const SizedBox(height: 8),
                Text(
                  'Alasan pembatalan: "${l['cancel_reason'] ?? l['reviewer_note']}"',
                  style: const TextStyle(fontSize: 11, color: Color(0xFF475569), fontStyle: FontStyle.italic),
                ),
              ],
              const SizedBox(height: 12),
              if (canApprove) ...[
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: busy ? null : () => onApproveLeave(id),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AzraColors.pine,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.check, size: 16),
                        label: const Text('Setuju', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: busy ? null : () => onRejectLeave(id),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFFE11D48),
                          side: const BorderSide(color: Color(0xFFFB7185)),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.close, size: 16),
                        label: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
              ],
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () => showAzraLeaveTimelineSheet(context, l),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFF1F5F9),
                        foregroundColor: AzraColors.pine,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 9),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      icon: const Icon(Icons.visibility_outlined, size: 16),
                      label: const Text('Detail', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    ),
                  ),
                  if (status == 'disetujui') ...[
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => api.openExternalUrl('${api.webRootUrl}/dashboard/cuti/$id/pdf'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF334155),
                          side: const BorderSide(color: Color(0xFFE2E8F0)),
                          padding: const EdgeInsets.symmetric(vertical: 9),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.picture_as_pdf_outlined, size: 16),
                        label: const Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                  if (canDelete) ...[
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: busy ? null : () => onDeleteItem('/dashboard/leaves', id, 'Hapus data cuti ini?', 'Data cuti berhasil dihapus.'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFFE11D48),
                          side: const BorderSide(color: Color(0xFFFECDD3)),
                          padding: const EdgeInsets.symmetric(vertical: 9),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.delete_outline, size: 16),
                        label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ],
              ),
            ],
          ),
        );
      }).toList(),
    ),
  ];
}

List<Widget> buildDashboardLeaveReportsSection({
  required BuildContext context,
  required ApiClient api,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Map<String, dynamic> counts,
  required Map<String, dynamic> summary,
  required List<String> ksmOptions,
  required String ksmFilter,
  required String statusFilter,
  required String searchQuery,
  required String reportPeriodStart,
  required String reportPeriodEnd,
  required ValueChanged<String> onPeriodStartChanged,
  required ValueChanged<String> onPeriodEndChanged,
  required ValueChanged<String> onKsmChanged,
  required ValueChanged<String> onStatusChanged,
  required TextEditingController searchController,
  required ValueChanged<String> onSearchChanged,
}) {
  final reportQuery = [
    if (reportPeriodStart.isNotEmpty) 'period_start=$reportPeriodStart',
    if (reportPeriodEnd.isNotEmpty) 'period_end=$reportPeriodEnd',
    if (statusFilter.isNotEmpty) 'status=$statusFilter',
    if (ksmFilter.isNotEmpty) 'ksm=${Uri.encodeComponent(ksmFilter)}',
    if (searchQuery.trim().length >= 2) 'search=${Uri.encodeComponent(searchQuery.trim())}',
  ].join('&');
  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        DashboardInlinePill(text: 'Total: ${summary['total_requests'] ?? items.length}', bg: AzraColors.mint, fg: AzraColors.pine),
        DashboardInlinePill(text: 'Disetujui: ${summary['approved_requests'] ?? 0}', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46)),
        DashboardInlinePill(text: 'Hari: ${summary['total_approved_days'] ?? 0}', bg: const Color(0xFFE0F2FE), fg: const Color(0xFF075985)),
        DashboardInlinePill(text: 'Proses: ${summary['pending_requests'] ?? 0}', bg: const Color(0xFFFEF3C7), fg: const Color(0xFF92400E)),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(
        children: [
          DashboardMobileStatCard(label: 'Total Pengajuan', value: '${summary['total_requests'] ?? items.length}', color: AzraColors.pine),
          DashboardMobileStatCard(label: 'Disetujui', value: '${summary['approved_requests'] ?? 0}', color: const Color(0xFF059669)),
          DashboardMobileStatCard(label: 'Total Hari Terpakai', value: '${summary['total_approved_days'] ?? 0} Hari', color: const Color(0xFF0284C7)),
          DashboardMobileStatCard(label: 'Diproses', value: '${summary['pending_requests'] ?? 0}', color: const Color(0xFFD97706)),
          DashboardMobileStatCard(label: 'Ditolak', value: '${summary['rejected_requests'] ?? 0}', color: const Color(0xFFE11D48)),
          DashboardMobileStatCard(label: 'Cuti Dibatalkan', value: '${summary['cancelled_requests'] ?? 0}', color: const Color(0xFF475569)),
        ],
      ),
      const SizedBox(height: 16),
    ],
    Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: _ReportMonthPickerField(
                  label: 'Dari Bulan',
                  value: reportPeriodStart,
                  maxValue: reportPeriodEnd,
                  onChanged: onPeriodStartChanged,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _ReportMonthPickerField(
                  label: 'Sampai Bulan',
                  value: reportPeriodEnd,
                  minValue: reportPeriodStart,
                  onChanged: onPeriodEndChanged,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Text('Status Pengajuan', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
          const SizedBox(height: 6),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              DashboardFilterChip(label: 'Semua Status', value: '', count: counts['all'] ?? summary['total_requests'], activeValue: statusFilter, onSelected: onStatusChanged),
              DashboardFilterChip(label: 'Disetujui', value: 'disetujui', count: counts['disetujui'] ?? summary['approved_requests'], activeValue: statusFilter, onSelected: onStatusChanged),
              DashboardFilterChip(label: 'Proses', value: 'pending', count: counts['pending'] ?? summary['pending_requests'], activeValue: statusFilter, onSelected: onStatusChanged),
              DashboardFilterChip(label: 'Ditolak', value: 'ditolak', count: counts['ditolak'] ?? summary['rejected_requests'], activeValue: statusFilter, onSelected: onStatusChanged),
              DashboardFilterChip(label: 'Dibatalkan', value: 'dibatalkan', count: counts['dibatalkan'] ?? summary['cancelled_requests'], activeValue: statusFilter, onSelected: onStatusChanged),
            ],
          ),
          const SizedBox(height: 12),
          if (ksmOptions.isNotEmpty) ...[
            const Text('KSM', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
            const SizedBox(height: 6),
            DashboardKsmDropdown(ksmOptions: ksmOptions, selectedKsm: ksmFilter, onChanged: onKsmChanged),
            const SizedBox(height: 12),
          ],
          const Text('Cari Nama Dokter', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
          const SizedBox(height: 6),
          TextField(
            controller: searchController,
            decoration: InputDecoration(
              prefixIcon: const Icon(Icons.search, size: 17, color: Color(0xFF94A3B8)),
              hintText: 'Ketik nama dokter...',
              hintStyle: const TextStyle(fontSize: 12, color: Color(0xFF94A3B8)),
              filled: true,
              fillColor: const Color(0xFFF8FAFC),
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
            onChanged: onSearchChanged,
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF334155),
                    side: const BorderSide(color: Color(0xFFE2E8F0)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: () => api.openExternalUrl(
                    '${api.webRootUrl}/dashboard/laporan-cuti/pdf${reportQuery.isNotEmpty ? '?$reportQuery' : ''}',
                  ),
                  icon: const Icon(Icons.print_outlined, size: 16),
                  label: const Text('Cetak PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AzraColors.pine,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: () => api.openExternalUrl(
                    '${api.webRootUrl}/dashboard/laporan-cuti/excel${reportQuery.isNotEmpty ? '?$reportQuery' : ''}',
                  ),
                  icon: const Icon(Icons.table_view_outlined, size: 16),
                  label: const Text('Export Excel', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ),
    ),
    const SizedBox(height: 16),
    DashboardTableContainer(
      title: 'Daftar Detail Pengajuan Cuti',
      subtitle: 'Rincian pengajuan cuti sesuai filter periode.',
      emptyText: 'Tidak ada data cuti pada periode ini.',
      items: items.map((raw) {
        final l = raw as Map<String, dynamic>;
        return Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l['doctor_name']?.toString() ?? '-',
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${AzraFormatters.formatLeaveDates(l, collapseSameDay: false)} (${l['duration_days']} hari)',
                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              AzraBadge.forStatus(l['status']?.toString() ?? 'pending'),
            ],
          ),
        );
      }).toList(),
    ),
  ];
}

class _ReportMonthPickerField extends StatelessWidget {
  final String label;
  final String value;
  final String minValue;
  final String maxValue;
  final ValueChanged<String> onChanged;

  const _ReportMonthPickerField({
    required this.label,
    required this.value,
    this.minValue = '',
    this.maxValue = '',
    required this.onChanged,
  });

  static const _months = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  ];
  static const _shortMonths = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
  ];

  String _displayValue() {
    if (!RegExp(r'^\d{4}-\d{2}$').hasMatch(value)) return 'Semua';
    final parts = value.split('-');
    final y = parts[0];
    final m = int.tryParse(parts[1]) ?? 1;
    return '${_shortMonths[(m - 1).clamp(0, 11)]} $y';
  }

  Future<void> _pickMonth(BuildContext context) async {
    final now = DateTime.now();
    int year = now.year;
    int month = now.month;
    if (RegExp(r'^\d{4}-\d{2}$').hasMatch(value)) {
      final parts = value.split('-');
      year = int.tryParse(parts[0]) ?? now.year;
      month = int.tryParse(parts[1]) ?? now.month;
    }

    final picked = await showDialog<String>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(label, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
          content: SizedBox(
            width: 300,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    IconButton(
                      onPressed: () => setDialogState(() => year--),
                      icon: const Icon(Icons.chevron_left),
                    ),
                    Text('$year', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                    IconButton(
                      onPressed: () => setDialogState(() => year++),
                      icon: const Icon(Icons.chevron_right),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 3,
                    mainAxisSpacing: 6,
                    crossAxisSpacing: 6,
                    childAspectRatio: 2.2,
                  ),
                  itemCount: 12,
                  itemBuilder: (_, idx) {
                    final mNum = idx + 1;
                    final ym = '$year-${mNum.toString().padLeft(2, '0')}';
                    final selected = mNum == month && value.startsWith('$year-');
                    final disabled = (minValue.isNotEmpty && ym.compareTo(minValue) < 0) ||
                        (maxValue.isNotEmpty && ym.compareTo(maxValue) > 0);
                    return InkWell(
                      borderRadius: BorderRadius.circular(10),
                      onTap: disabled ? null : () => Navigator.of(ctx).pop(ym),
                      child: Container(
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: selected
                              ? AzraColors.pine
                              : (disabled ? const Color(0xFFF1F5F9) : const Color(0xFFF8FAFC)),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: selected
                                ? AzraColors.pine
                                : (disabled ? const Color(0xFFE2E8F0) : const Color(0xFFCBD5E1)),
                          ),
                        ),
                        child: Text(
                          _months[idx].substring(0, 3),
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: selected
                                ? Colors.white
                                : (disabled ? const Color(0xFFCBD5E1) : const Color(0xFF334155)),
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ],
            ),
          ),
          actions: [
            if (value.isNotEmpty)
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(''),
                child: const Text('Hapus'),
              ),
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('Batal'),
            ),
          ],
        ),
      ),
    );
    if (picked != null) onChanged(picked);
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
        const SizedBox(height: 6),
        InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () => _pickMonth(context),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              children: [
                const Icon(Icons.calendar_month_outlined, size: 15, color: Color(0xFF64748B)),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    _displayValue(),
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: value.isEmpty ? const Color(0xFF94A3B8) : const Color(0xFF1E293B),
                    ),
                  ),
                ),
                if (value.isNotEmpty)
                  GestureDetector(
                    onTap: () => onChanged(''),
                    child: const Icon(Icons.close, size: 15, color: Color(0xFF94A3B8)),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
