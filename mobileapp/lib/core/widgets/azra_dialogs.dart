import 'dart:async';
import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';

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
