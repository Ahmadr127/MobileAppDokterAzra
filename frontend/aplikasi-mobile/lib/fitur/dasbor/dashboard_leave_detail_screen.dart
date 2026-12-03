import 'package:flutter/material.dart';
import '../../inti/data/app_data_source.dart';
import '../../inti/tema/app_theme.dart';
import '../../inti/widgets/azra_confirm_dialog.dart';

class DashboardLeaveDetailScreen extends StatefulWidget {
  final Map<String, dynamic> leave;

  const DashboardLeaveDetailScreen({super.key, required this.leave});

  @override
  State<DashboardLeaveDetailScreen> createState() => _DashboardLeaveDetailScreenState();
}

class _DashboardLeaveDetailScreenState extends State<DashboardLeaveDetailScreen> {
  final AppDataSource _dataSource = AppDataSource();
  bool _submitting = false;

  String _initials(String name) {
    final cleaned = name.replaceFirst(RegExp(r'^(dr\.?|prof\.?)\s+', caseSensitive: false), '').trim();
    final parts = cleaned.split(RegExp(r'\s+')).where((e) => e.isNotEmpty).take(2).toList();
    if (parts.isEmpty) return 'DR';
    return parts.map((e) => e[0].toUpperCase()).join();
  }

  String _formatDate(String? dateStr) {
    if (dateStr == null || dateStr.isEmpty) return '-';
    final dt = DateTime.tryParse(dateStr)?.toLocal();
    if (dt == null) return dateStr;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year}';
  }

  String _formatDateTime(String? iso) {
    if (iso == null || iso.isEmpty) return '-';
    final dt = DateTime.tryParse(iso)?.toLocal();
    if (dt == null) return iso;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year}, $hh:$mm';
  }

  Future<void> _approve(int level) async {
    final doctorName = (widget.leave['doctor_name'] ?? 'dokter ini').toString();
    final confirmed = await showAzraConfirmDialog(
      context,
      title: level == 1 ? 'Konfirmasi Persetujuan Manajer' : 'Konfirmasi Persetujuan Direktur',
      message: level == 1
          ? 'Apakah Anda yakin ingin menyetujui pengajuan cuti untuk $doctorName?'
          : 'Apakah Anda yakin ingin menyetujui final pengajuan cuti untuk $doctorName?',
      confirmText: 'Ya, Setuju',
      cancelText: 'Tidak',
    );
    if (!confirmed) return;

    setState(() => _submitting = true);
    try {
      await _dataSource.api.postJson('/dashboard/leaves/${widget.leave['id']}/approve-l$level');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Cuti $doctorName disetujui (L$level).')),
      );
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _reject(int level) async {
    final noteCtrl = TextEditingController();
    final submitted = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Alasan Penolakan Cuti', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: TextField(
          controller: noteCtrl,
          maxLines: 3,
          decoration: const InputDecoration(hintText: 'Tuliskan alasan penolakan (minimal 5 karakter)...'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.dangerText, minimumSize: const Size(0, 38)),
            child: const Text('Tolak Cuti'),
          ),
        ],
      ),
    );
    if (submitted != true || noteCtrl.text.trim().length < 5) return;

    setState(() => _submitting = true);
    try {
      await _dataSource.api.postJson('/dashboard/leaves/${widget.leave['id']}/reject-l$level', {
        'reviewer_note': noteCtrl.text.trim(),
      });
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _delete() async {
    final confirmed = await showAzraConfirmDialog(
      context,
      title: 'Konfirmasi Hapus Cuti',
      message: 'Apakah Anda yakin ingin menghapus data pengajuan cuti ini?',
      confirmText: 'Ya, Hapus',
      cancelText: 'Tidak',
      isDanger: true,
    );
    if (!confirmed) return;

    setState(() => _submitting = true);
    try {
      await _dataSource.api.deleteJson('/dashboard/leaves/${widget.leave['id']}');
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.leave;
    final status = (item['status'] ?? 'pending').toString();
    final stage = (item['approval_stage'] ?? '').toString();
    final hasL1 = item['level_1_approved_at'] != null;
    final hasL2 = item['level_2_approved_at'] != null;
    final canApproveL1 = status == 'pending' && stage == 'level_1_review' && _dataSource.isApproverL1;
    final canApproveL2 = status == 'pending' && stage == 'level_2_review' && _dataSource.isApproverL2;
    final doctorName = (item['doctor_name'] ?? 'Dokter').toString();
    final doctorCode = item['doctor_code']?.toString();

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        shape: const Border(bottom: BorderSide(color: AppColors.cardBorder)),
        title: const Text(
          'Detail Pengajuan Cuti Dokter',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppColors.textDark),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (canApproveL1 || canApproveL2 || _dataSource.canDeleteLeaves) ...[
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (canApproveL1 || canApproveL2) ...[
                  ElevatedButton.icon(
                    onPressed: _submitting ? null : () => _approve(canApproveL1 ? 1 : 2),
                    icon: const Icon(Icons.check_rounded, size: 16),
                    label: const Text('Setuju', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF059669),
                      minimumSize: const Size(0, 38),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  OutlinedButton.icon(
                    onPressed: _submitting ? null : () => _reject(canApproveL1 ? 1 : 2),
                    icon: const Icon(Icons.close_rounded, size: 16),
                    label: const Text('Tolak', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.dangerText,
                      backgroundColor: Colors.white,
                      side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.45)),
                      minimumSize: const Size(0, 38),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ],
                if (_dataSource.canDeleteLeaves)
                  OutlinedButton.icon(
                    onPressed: _submitting ? null : _delete,
                    icon: const Icon(Icons.delete_outline_rounded, size: 16),
                    label: const Text('Hapus', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.dangerText,
                      backgroundColor: Colors.white,
                      side: BorderSide(color: AppColors.dangerText.withValues(alpha: 0.3)),
                      minimumSize: const Size(0, 38),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 14),
          ],
          Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppColors.cardBorder),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            width: 44,
                            height: 44,
                            decoration: BoxDecoration(
                              color: AppColors.mintAccent,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            alignment: Alignment.center,
                            child: Text(
                              _initials(doctorName),
                              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.primaryPine),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(doctorName, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.textDark)),
                                const SizedBox(height: 2),
                                Text(
                                  '${item['doctor_specialty'] ?? '-'}${doctorCode != null ? ' · $doctorCode' : ''} · Sisa Kuota: ${item['annual_leave_quota'] ?? 0} hari',
                                  style: const TextStyle(fontSize: 11, color: AppColors.textMuted),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      _dualBadges(status, stage, hasL1, hasL2),
                    ],
                  ),
                ),
                const Divider(height: 1, color: AppColors.cardBorder),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _infoRow('Tanggal & Durasi', '${_formatDate(item['start_date']?.toString())} – ${_formatDate(item['end_date']?.toString())} (${item['duration_days'] ?? 0} Hari)'),
                      const SizedBox(height: 12),
                      _infoRow(
                        'Alasan Cuti',
                        '${(item['leave_reason_category'] ?? '-').toString().toUpperCase()}${item['custom_leave_reason'] != null && item['custom_leave_reason'].toString().isNotEmpty ? '\n${item['custom_leave_reason']}' : ''}',
                      ),
                      const SizedBox(height: 12),
                      _infoRow(
                        'Dokter Pengganti',
                        'Poli: ${item['poli_replacement_doctor_name'] ?? '-'}\nIGD & Visite: ${item['igd_visite_replacement_doctor_name'] ?? '-'}',
                      ),
                      const SizedBox(height: 12),
                      _infoRow('Bukti Lampiran', item['attachment_name']?.toString() ?? 'Tidak ada berkas'),
                      if (item['reviewer_note'] != null && item['reviewer_note'].toString().isNotEmpty) ...[
                        const SizedBox(height: 12),
                        _infoRow('Catatan Peninjau', item['reviewer_note'].toString()),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppColors.cardBorder),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Alur Persetujuan', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textDark)),
                const SizedBox(height: 12),
                _timelineItem(
                  title: 'Pengajuan Dikirim',
                  subtitle: _formatDateTime(item['submitted_at']?.toString()),
                  done: true,
                ),
                const SizedBox(height: 10),
                _timelineItem(
                  title: 'Persetujuan Manajer (L1)',
                  subtitle: hasL1
                      ? 'Disetujui ${item['level_1_approver_name'] ?? ''} · ${_formatDateTime(item['level_1_approved_at']?.toString())}'
                      : (status == 'ditolak' ? 'Ditolak di tahap Manajer' : 'Menunggu tinjauan Manajer'),
                  done: hasL1,
                  rejected: status == 'ditolak' && !hasL1,
                ),
                const SizedBox(height: 10),
                _timelineItem(
                  title: 'Persetujuan Final Direktur (L2)',
                  subtitle: hasL2
                      ? 'Disetujui ${item['level_2_approver_name'] ?? ''} · ${_formatDateTime(item['level_2_approved_at']?.toString())}'
                      : (status == 'ditolak' && hasL1
                          ? 'Ditolak di tahap Direktur'
                          : (stage == 'level_2_review' ? 'Menunggu persetujuan final Direktur' : 'Menunggu tahap sebelumnya')),
                  done: hasL2,
                  rejected: status == 'ditolak' && hasL1,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoRow(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMuted)),
        const SizedBox(height: 2),
        Text(value, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textDark, height: 1.35)),
      ],
    );
  }

  Widget _timelineItem({required String title, required String subtitle, required bool done, bool rejected = false}) {
    final color = rejected
        ? AppColors.dangerText
        : (done ? const Color(0xFF059669) : const Color(0xFF94A3B8));
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(
          rejected ? Icons.cancel_rounded : (done ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded),
          size: 18,
          color: color,
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.textDark)),
              Text(subtitle, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
            ],
          ),
        ),
      ],
    );
  }

  Widget _dualBadges(String status, String stage, bool hasL1, bool hasL2) {
    Widget pill(String text, Color bg, Color fg, Color border) => Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
          decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(6), border: Border.all(color: border)),
          child: Text(text, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: fg)),
        );

    final l1 = hasL1
        ? pill('Manajer: Disetujui', const Color(0xFFECFDF5), const Color(0xFF047857), const Color(0xFFA7F3D0))
        : (status == 'ditolak'
            ? pill('Manajer: Ditolak', const Color(0xFFFFF1F2), const Color(0xFFBE123C), const Color(0xFFFECDD3))
            : pill('Manajer: Menunggu', const Color(0xFFFFFBEB), const Color(0xFFB45309), const Color(0xFFFDE68A)));

    final l2 = hasL2
        ? pill('Direktur: Disetujui', const Color(0xFFECFDF5), const Color(0xFF047857), const Color(0xFFA7F3D0))
        : (status == 'ditolak' && hasL1
            ? pill('Direktur: Ditolak', const Color(0xFFFFF1F2), const Color(0xFFBE123C), const Color(0xFFFECDD3))
            : (status == 'pending' && stage == 'level_2_review'
                ? pill('Direktur: Menunggu', const Color(0xFFEFF6FF), const Color(0xFF1D4ED8), const Color(0xFFBFDBFE))
                : pill('Direktur: -', const Color(0xFFF8FAFC), const Color(0xFF64748B), const Color(0xFFE2E8F0))));

    return Wrap(spacing: 6, runSpacing: 6, children: [l1, l2]);
  }
}
