import 'dart:async';
import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';

class AzraCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry? padding;
  final Color? accentColor;
  final VoidCallback? onTap;

  const AzraCard({
    super.key,
    required this.child,
    this.padding,
    this.accentColor,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final card = Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AzraColors.border),
        boxShadow: [
          BoxShadow(
            color: AzraColors.dark.withValues(alpha: 0.06),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 4,
            offset: const Offset(0, 1),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(16),
        child: Container(
          decoration: accentColor != null
              ? BoxDecoration(
                  border: Border(left: BorderSide(color: accentColor!, width: 4)),
                )
              : null,
          padding: padding ?? const EdgeInsets.all(14),
          child: child,
        ),
      ),
    );

    if (onTap == null) return card;
    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: card,
      ),
    );
  }
}

class AzraLoadingButton extends StatelessWidget {
  final String label;
  final bool loading;
  final VoidCallback? onPressed;
  final Color? backgroundColor;
  final Color? foregroundColor;
  final IconData? icon;

  const AzraLoadingButton({
    super.key,
    required this.label,
    required this.loading,
    required this.onPressed,
    this.backgroundColor,
    this.foregroundColor,
    this.icon,
  });

  @override
  Widget build(BuildContext context) {
    final bg = backgroundColor ?? AzraColors.pine;
    final fg = foregroundColor ?? Colors.white;
    final disabled = loading || onPressed == null;

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        boxShadow: disabled
            ? null
            : [
                BoxShadow(
                  color: bg.withValues(alpha: 0.28),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
      ),
      child: ElevatedButton(
        onPressed: disabled ? null : onPressed,
        style: ElevatedButton.styleFrom(
          backgroundColor: bg,
          foregroundColor: fg,
          disabledBackgroundColor: const Color(0xFFCBD5E1),
          disabledForegroundColor: Colors.grey.shade600,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
        child: loading
            ? Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.2,
                      valueColor: AlwaysStoppedAnimation<Color>(fg),
                    ),
                  ),
                  const SizedBox(width: 8),
                  const Text('Memproses...', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                ],
              )
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon != null) ...[
                    Icon(icon, size: 17),
                    const SizedBox(width: 6),
                  ],
                  Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                ],
              ),
      ),
    );
  }
}

class AzraBadge extends StatelessWidget {
  final String text;
  final Color background;
  final Color foreground;

  const AzraBadge({
    super.key,
    required this.text,
    required this.background,
    required this.foreground,
  });

  factory AzraBadge.forStatus(String status) {
    switch (status) {
      case 'disetujui':
      case 'sudah_visit':
      case 'cair':
      case 'approved':
        return AzraBadge(
          text: status == 'cair'
              ? 'Cair'
              : (status == 'sudah_visit' ? 'Sudah Visite' : 'Disetujui'),
          background: const Color(0xFFDCFCE7),
          foreground: const Color(0xFF166534),
        );
      case 'ditolak':
      case 'rejected':
        return const AzraBadge(
          text: 'Ditolak',
          background: Color(0xFFFFE4E6),
          foreground: Color(0xFF9F1239),
        );
      case 'dibatalkan':
        return const AzraBadge(
          text: 'Dibatalkan',
          background: Color(0xFFE2E8F0),
          foreground: Color(0xFF334155),
        );
      case 'terverifikasi':
        return const AzraBadge(
          text: 'Terverifikasi',
          background: Color(0xFFDBEAFE),
          foreground: Color(0xFF1E40AF),
        );
      case 'belum_visit':
        return const AzraBadge(
          text: 'Belum Visite',
          background: Color(0xFFFEF3C7),
          foreground: Color(0xFF92400E),
        );
      default:
        return const AzraBadge(
          text: 'Proses',
          background: Color(0xFFFEF3C7),
          foreground: Color(0xFF92400E),
        );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        text,
        style: TextStyle(
          color: foreground,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class AzraFilterChip extends StatelessWidget {
  final String label;
  final int? count;
  final bool selected;
  final VoidCallback onTap;

  const AzraFilterChip({
    super.key,
    required this.label,
    this.count,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(999),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            color: selected ? AzraColors.pine : Colors.white,
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: selected ? AzraColors.pine : AzraColors.border),
            boxShadow: selected
                ? [BoxShadow(color: AzraColors.pine.withValues(alpha: 0.25), blurRadius: 8, offset: const Offset(0, 2))]
                : null,
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: selected ? Colors.white : const Color(0xFF334155),
                ),
              ),
              if (count != null) ...[
                const SizedBox(width: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: selected ? Colors.white.withValues(alpha: 0.22) : AzraColors.mint,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '$count',
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: selected ? Colors.white : AzraColors.pine,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

Future<bool> showAzraConfirmDialog({
  required BuildContext context,
  String title = 'Konfirmasi Tindakan',
  String message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
  String confirmText = 'Ya, Lanjutkan',
  String cancelText = 'Tidak',
  bool isDanger = false,
}) async {
  final res = await showDialog<bool>(
    context: context,
    barrierDismissible: true,
    builder: (ctx) {
      final accent = isDanger ? const Color(0xFFE11D48) : AzraColors.pine;
      final iconBg = isDanger ? const Color(0xFFFFE4E6) : AzraColors.mint;
      return Dialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        insetPadding: const EdgeInsets.symmetric(horizontal: 28, vertical: 24),
        child: Padding(
          padding: const EdgeInsets.all(22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(color: iconBg, shape: BoxShape.circle),
                child: Icon(
                  isDanger ? Icons.warning_amber_rounded : Icons.help_outline_rounded,
                  color: accent,
                  size: 28,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                title,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
              ),
              const SizedBox(height: 8),
              Text(
                message,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), height: 1.45),
              ),
              const SizedBox(height: 20),
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () => Navigator.pop(ctx, false),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFF1F5F9),
                        foregroundColor: const Color(0xFF334155),
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 11),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      icon: const Icon(Icons.close, size: 15),
                      label: Text(cancelText, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () => Navigator.pop(ctx, true),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: accent,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 11),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      icon: const Icon(Icons.check, size: 15),
                      label: Text(confirmText, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      );
    },
  );
  return res == true;
}

void showAzraSnack(BuildContext context, String message, {bool isError = false}) {
  final accent = isError ? const Color(0xFFE11D48) : const Color(0xFF059669);
  final bg = isError ? const Color(0xFFFFF1F2) : const Color(0xFFECFDF5);
  final border = isError ? const Color(0xFFFECDD3) : const Color(0xFFA7F3D0);
  final title = isError ? 'Terjadi Kesalahan' : 'Berhasil';

  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(
        behavior: SnackBarBehavior.floating,
        backgroundColor: Colors.transparent,
        elevation: 0,
        padding: EdgeInsets.zero,
        duration: const Duration(seconds: 4),
        content: Container(
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: border),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.10),
                blurRadius: 14,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(14),
            child: Container(
              decoration: BoxDecoration(
                border: Border(left: BorderSide(color: accent, width: 4)),
              ),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(color: accent, shape: BoxShape.circle),
                    child: Icon(
                      isError ? Icons.priority_high_rounded : Icons.check_rounded,
                      color: Colors.white,
                      size: 14,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          style: TextStyle(
                            color: isError ? const Color(0xFF881337) : const Color(0xFF065F46),
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          message,
                          style: TextStyle(
                            color: isError ? const Color(0xFF9F1239) : const Color(0xFF047857),
                            fontSize: 11.5,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    icon: Icon(Icons.close, size: 16, color: accent),
                    padding: EdgeInsets.zero,
                    constraints: const BoxConstraints(minWidth: 24, minHeight: 24),
                    onPressed: () => ScaffoldMessenger.of(context).hideCurrentSnackBar(),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
}

Future<Map<String, dynamic>?> showAzraSearchPicker({
  required BuildContext context,
  required String title,
  required Future<List<Map<String, dynamic>>> Function(String query) onSearch,
  bool showSublabel = true,
}) {
  return showModalBottomSheet<Map<String, dynamic>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (ctx) => _AzraSearchPickerSheet(
      title: title,
      onSearch: onSearch,
      showSublabel: showSublabel,
    ),
  );
}

class _AzraSearchPickerSheet extends StatefulWidget {
  final String title;
  final Future<List<Map<String, dynamic>>> Function(String query) onSearch;
  final bool showSublabel;

  const _AzraSearchPickerSheet({
    required this.title,
    required this.onSearch,
    required this.showSublabel,
  });

  @override
  State<_AzraSearchPickerSheet> createState() => _AzraSearchPickerSheetState();
}

class _AzraSearchPickerSheetState extends State<_AzraSearchPickerSheet> {
  final _ctrl = TextEditingController();
  Timer? _debounce;
  List<Map<String, dynamic>> _results = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _runSearch('');
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _ctrl.dispose();
    super.dispose();
  }

  Future<void> _runSearch(String q) async {
    setState(() => _loading = true);
    try {
      final list = await widget.onSearch(q);
      if (mounted) setState(() => _results = list);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.7,
      minChildSize: 0.45,
      maxChildSize: 0.9,
      builder: (_, scrollCtrl) => Padding(
        padding: EdgeInsets.fromLTRB(16, 12, 16, MediaQuery.of(context).viewInsets.bottom + 16),
        child: Column(
          children: [
            Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2))),
            const SizedBox(height: 12),
            Text(widget.title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AzraColors.dark)),
            const SizedBox(height: 10),
            TextField(
              controller: _ctrl,
              autofocus: true,
              decoration: const InputDecoration(
                prefixIcon: Icon(Icons.search, size: 19),
                hintText: 'Ketik nama untuk mencari...',
                isDense: true,
              ),
              onChanged: (v) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 280), () => _runSearch(v.trim()));
              },
            ),
            const SizedBox(height: 10),
            Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator(color: AzraColors.pine))
                  : _results.isEmpty
                      ? const Center(child: Text('Data tidak ditemukan.', style: TextStyle(color: Color(0xFF64748B))))
                      : ListView.separated(
                          controller: scrollCtrl,
                          itemCount: _results.length,
                          separatorBuilder: (_, _) => const Divider(height: 1),
                          itemBuilder: (_, i) {
                            final item = _results[i];
                            final sub = item['sublabel']?.toString();
                            return ListTile(
                              dense: true,
                              title: Text(item['label']?.toString() ?? '-', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                              subtitle: widget.showSublabel && sub != null && sub.isNotEmpty
                                  ? Text(sub, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)))
                                  : null,
                              onTap: () => Navigator.pop(context, item),
                            );
                          },
                        ),
            ),
          ],
        ),
      ),
    );
  }
}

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
          Text('${leave['doctor_name'] ?? '-'} • ${leave['start_date']} s/d ${leave['end_date']} (${leave['duration_days']} hari)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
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
