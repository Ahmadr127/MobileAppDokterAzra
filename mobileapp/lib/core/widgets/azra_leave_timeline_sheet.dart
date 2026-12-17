import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';
import '../utils/formatters.dart';
import 'azra_badge.dart';

void showAzraLeaveTimelineSheet(BuildContext context, Map<String, dynamic> leave) {
  final approvals = (leave['approvals'] as List<dynamic>? ?? []);
  final cancelReason = leave['cancel_reason']?.toString();
  final cancelledAt = leave['cancelled_at']?.toString();
  final reviewerNote = leave['reviewer_note']?.toString();
  final submittedAt = leave['submitted_at']?.toString();
  final ksmName = leave['ksm_name']?.toString();
  final ksmChairName = leave['ksm_chair_name']?.toString();

  showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => Padding(
      padding: const EdgeInsets.fromLTRB(18, 14, 18, 24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)))),
          const SizedBox(height: 12),
          Row(
            children: [
              const Expanded(
                child: Text('Alur & Riwayat Persetujuan', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
              ),
              AzraBadge.forStatus(leave['status']?.toString() ?? 'pending'),
            ],
          ),
          const SizedBox(height: 10),
          Text('${leave['doctor_name'] ?? '-'} • ${AzraFormatters.formatLeaveDates(leave, collapseSameDay: true)} (${leave['duration_days']} hari)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
          if (ksmChairName != null && ksmChairName.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              'Ketua ${ksmName ?? 'KSM'}: $ksmChairName',
              style: const TextStyle(fontSize: 11.5, color: AzraColors.pine, fontWeight: FontWeight.w600),
            ),
          ],
          if (leave['leave_reason_category'] != null || leave['custom_leave_reason'] != null) ...[
            const SizedBox(height: 6),
            Text(
              'Alasan: ${(leave['leave_reason_category']?.toString() ?? '-').toUpperCase()}${(leave['custom_leave_reason']?.toString().isNotEmpty ?? false) ? ' (${leave['custom_leave_reason']})' : ''}',
              style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569)),
            ),
          ],
          if (leave['poli_replacement'] != null || leave['igd_replacement'] != null || leave['visite_replacement'] != null) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Pengganti Poli: ${leave['poli_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                  Text('Pengganti IGD: ${leave['igd_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                  Text('Pengganti Visite: ${leave['visite_replacement'] ?? '-'}', style: const TextStyle(fontSize: 11, color: Color(0xFF334155))),
                ],
              ),
            ),
          ],
          if (submittedAt != null && submittedAt.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text('Diajukan pada: ${submittedAt.replaceFirst('T', ' ').substring(0, submittedAt.length >= 16 ? 16 : submittedAt.length)}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
          ],
          const Divider(height: 20),
          ...approvals.map((a) {
            final status = a['status']?.toString() ?? 'pending';
            final roleName = a['role_name']?.toString() ?? '-';
            final actor = a['actor_name']?.toString();
            final actedAt = a['acted_at']?.toString();
            final note = a['note']?.toString();
            final color = status == 'approved'
                ? const Color(0xFF16A34A)
                : (status == 'rejected' ? const Color(0xFFE11D48) : const Color(0xFFD97706));
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    status == 'approved'
                        ? Icons.check_circle
                        : (status == 'rejected' ? Icons.cancel : Icons.schedule),
                    color: color,
                    size: 18,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(roleName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                        Text(
                          status == 'approved'
                              ? 'Disetujui${actor != null ? ' oleh $actor' : ''}${actedAt != null && actedAt.length >= 16 ? ' (${actedAt.replaceFirst('T', ' ').substring(0, 16)})' : ''}'
                              : (status == 'rejected'
                                  ? 'Ditolak${actor != null ? ' oleh $actor' : ''}'
                                  : 'Menunggu Persetujuan'),
                          style: TextStyle(fontSize: 11.5, color: color, fontWeight: FontWeight.w600),
                        ),
                        if (note != null && note.isNotEmpty)
                          Text('Catatan: $note', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                ],
              ),
            );
          }),
          if (leave['status'] == 'dibatalkan') ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(10)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Dibatalkan oleh Dokter${cancelledAt != null && cancelledAt.length >= 16 ? ' pada ${cancelledAt.replaceFirst('T', ' ').substring(0, 16)}' : ''}',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                  ),
                  if (cancelReason != null && cancelReason.isNotEmpty) ...[
                    const SizedBox(height: 3),
                    Text('Alasan: $cancelReason', style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569))),
                  ],
                ],
              ),
            ),
          ] else if (reviewerNote != null && reviewerNote.isNotEmpty) ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: const Color(0xFFFFF1F2), borderRadius: BorderRadius.circular(10)),
              child: Text('Catatan Penolakan: $reviewerNote', style: const TextStyle(fontSize: 11.5, color: Color(0xFF9F1239), fontWeight: FontWeight.w600)),
            ),
          ],
        ],
      ),
    ),
  );
}
