import 'package:flutter/material.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/azra_theme.dart';
import 'dashboard_common_widgets.dart';

List<Widget> buildDashboardNotificationsSection({
  required ApiClient api,
  required bool summaryExpanded,
  required VoidCallback onToggleSummary,
  required List<dynamic> items,
  required Future<void> Function() onReload,
}) {
  final unreadCount = items.where((n) => (n as Map<String, dynamic>)['is_read'] != true).length;
  final readCount = items.length - unreadCount;

  return [
    DashboardSummaryToggleHeader(
      expanded: summaryExpanded,
      onToggle: onToggleSummary,
      inlinePills: [
        DashboardInlinePill(text: 'Total: ${items.length}', bg: const Color(0xFFE2E8F0), fg: const Color(0xFF334155)),
        DashboardInlinePill(text: 'Belum Dibaca: $unreadCount', bg: AzraColors.mint, fg: AzraColors.pine),
        DashboardInlinePill(text: 'Sudah Dibaca: $readCount', bg: const Color(0xFFD1FAE5), fg: const Color(0xFF065F46)),
      ],
    ),
    if (summaryExpanded) ...[
      DashboardTwoColumnGrid(
        children: [
          DashboardMobileStatCard(label: 'Total Notifikasi', value: '${items.length}', color: const Color(0xFF1E293B)),
          DashboardMobileStatCard(label: 'Belum Dibaca', value: '$unreadCount', color: AzraColors.pine),
          DashboardMobileStatCard(label: 'Sudah Dibaca', value: '$readCount', color: const Color(0xFF059669)),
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
      child: Wrap(
        alignment: WrapAlignment.spaceBetween,
        crossAxisAlignment: WrapCrossAlignment.center,
        spacing: 10,
        runSpacing: 10,
        children: [
          RichText(
            text: TextSpan(
              style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
              children: [
                const TextSpan(text: 'Menampilkan '),
                TextSpan(text: '${items.length}', style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                const TextSpan(text: ' notifikasi ('),
                TextSpan(text: '$unreadCount belum dibaca', style: const TextStyle(fontWeight: FontWeight.w700, color: AzraColors.pine)),
                const TextSpan(text: ').'),
              ],
            ),
          ),
          if (unreadCount > 0)
            ElevatedButton(
              onPressed: () async {
                await api.patch('/dashboard/notifications/read-all');
                await onReload();
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AzraColors.pine,
                foregroundColor: Colors.white,
                elevation: 0,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              child: const Text('Tandai Semua Dibaca', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
            ),
        ],
      ),
    ),
    const SizedBox(height: 16),
    Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      clipBehavior: Clip.antiAlias,
      child: items.isEmpty
          ? const Padding(
              padding: EdgeInsets.all(36),
              child: Center(
                child: Text('Belum ada notifikasi untuk akun Anda.', style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8))),
              ),
            )
          : Column(
              children: List.generate(items.length, (i) {
                final n = items[i] as Map<String, dynamic>;
                final isRead = n['is_read'] == true;
                final created = n['created_at']?.toString() ?? '';
                final timeText = created.length >= 16 ? created.replaceFirst('T', ' ').substring(0, 16) : created;
                return Column(
                  children: [
                    if (i > 0) const Divider(height: 1, color: Color(0xFFF1F5F9)),
                    Container(
                      width: double.infinity,
                      color: isRead ? Colors.white : AzraColors.mint.withValues(alpha: 0.3),
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                                decoration: BoxDecoration(
                                  color: isRead ? const Color(0xFFF1F5F9) : AzraColors.pine,
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Text(
                                  (n['category']?.toString() ?? 'umum').toUpperCase(),
                                  style: TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.w700,
                                    color: isRead ? const Color(0xFF64748B) : Colors.white,
                                  ),
                                ),
                              ),
                              if (timeText.isNotEmpty) ...[
                                const SizedBox(width: 8),
                                Text(timeText, style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8))),
                              ],
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            n['title']?.toString() ?? '-',
                            style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            n['body']?.toString() ?? '-',
                            style: const TextStyle(fontSize: 12, color: Color(0xFF475569), height: 1.45),
                          ),
                          if (!isRead) ...[
                            const SizedBox(height: 10),
                            OutlinedButton(
                              onPressed: () async {
                                await api.patch('/dashboard/notifications/${n['id']}/read');
                                await onReload();
                              },
                              style: OutlinedButton.styleFrom(
                                foregroundColor: AzraColors.pine,
                                side: BorderSide(color: AzraColors.pine.withValues(alpha: 0.4)),
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: const Text('Tandai Dibaca', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                );
              }),
            ),
    ),
  ];
}
