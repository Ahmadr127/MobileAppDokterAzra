import 'package:flutter/material.dart';
import '../../../core/theme/azra_theme.dart';
import '../../../core/utils/formatters.dart';

Future<List<DateTime>?> showAzraMultiDatePickerDialog({
  required BuildContext context,
  required List<DateTime> initialDates,
  required DateTime firstDate,
  required DateTime lastDate,
  required bool Function(DateTime day) isBlocked,
}) {
  return showDialog<List<DateTime>>(
    context: context,
    builder: (ctx) => _MultiDatePickerDialog(
      title: 'Pilih Tanggal Cuti',
      subtitle: 'Ketuk tanggal untuk memilih atau membatalkan lebih dari satu tanggal.',
      singleSelect: false,
      initialDates: initialDates,
      firstDate: firstDate,
      lastDate: lastDate,
      isBlocked: isBlocked,
    ),
  );
}

Future<DateTime?> showAzraSingleDatePickerDialog({
  required BuildContext context,
  required String title,
  DateTime? initialDate,
  required DateTime firstDate,
  required DateTime lastDate,
  required bool Function(DateTime day) isBlocked,
}) async {
  final result = await showDialog<List<DateTime>>(
    context: context,
    builder: (ctx) => _MultiDatePickerDialog(
      title: title,
      subtitle: 'Ketuk satu tanggal pada kalender lalu tekan Selesai.',
      singleSelect: true,
      initialDates: initialDate != null ? [initialDate] : const [],
      firstDate: firstDate,
      lastDate: lastDate,
      isBlocked: isBlocked,
    ),
  );
  if (result == null || result.isEmpty) return null;
  return result.first;
}

class _MultiDatePickerDialog extends StatefulWidget {
  final String title;
  final String subtitle;
  final bool singleSelect;
  final List<DateTime> initialDates;
  final DateTime firstDate;
  final DateTime lastDate;
  final bool Function(DateTime day) isBlocked;

  const _MultiDatePickerDialog({
    required this.title,
    required this.subtitle,
    required this.singleSelect,
    required this.initialDates,
    required this.firstDate,
    required this.lastDate,
    required this.isBlocked,
  });

  @override
  State<_MultiDatePickerDialog> createState() => _MultiDatePickerDialogState();
}

class _MultiDatePickerDialogState extends State<_MultiDatePickerDialog> {
  static const List<String> _months = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];
  static const List<String> _days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

  late int _viewYear;
  late int _viewMonth;
  late final Set<String> _selectedKeys;

  @override
  void initState() {
    super.initState();
    final ref = widget.initialDates.isNotEmpty ? widget.initialDates.first : widget.firstDate;
    _viewYear = ref.year;
    _viewMonth = ref.month;
    _selectedKeys = widget.initialDates.map(_ymd).toSet();
  }

  String _ymd(DateTime d) {
    final m = d.month.toString().padLeft(2, '0');
    final day = d.day.toString().padLeft(2, '0');
    return '${d.year}-$m-$day';
  }

  bool get _canGoPrev {
    if (_viewYear < widget.firstDate.year) return false;
    if (_viewYear == widget.firstDate.year && _viewMonth <= widget.firstDate.month) return false;
    return true;
  }

  bool get _canGoNext {
    if (_viewYear > widget.lastDate.year) return false;
    if (_viewYear == widget.lastDate.year && _viewMonth >= widget.lastDate.month) return false;
    return true;
  }

  void _prevMonth() {
    if (!_canGoPrev) return;
    setState(() {
      if (_viewMonth == 1) {
        _viewMonth = 12;
        _viewYear -= 1;
      } else {
        _viewMonth -= 1;
      }
    });
  }

  void _nextMonth() {
    if (!_canGoNext) return;
    setState(() {
      if (_viewMonth == 12) {
        _viewMonth = 1;
        _viewYear += 1;
      } else {
        _viewMonth += 1;
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final firstOfMonth = DateTime(_viewYear, _viewMonth, 1);
    final leadingEmpty = firstOfMonth.weekday % 7; // Sunday = 0, Monday = 1, ..., Saturday = 6
    final daysInMonth = DateTime(_viewYear, _viewMonth + 1, 0).day;
    final sortedSelected = _selectedKeys.toList()..sort();

    return Dialog(
      backgroundColor: Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      insetPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(18),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    widget.title,
                    style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AzraColors.mint,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    widget.singleSelect
                        ? (sortedSelected.isNotEmpty ? AzraFormatters.formatShortDate(sortedSelected.first) : 'Belum dipilih')
                        : '${_selectedKeys.length} dipilih',
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AzraColors.pine),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              widget.subtitle,
              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                IconButton(
                  onPressed: _canGoPrev ? _prevMonth : null,
                  icon: const Icon(Icons.chevron_left),
                  visualDensity: VisualDensity.compact,
                ),
                Text(
                  '${_months[_viewMonth - 1]} $_viewYear',
                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                ),
                IconButton(
                  onPressed: _canGoNext ? _nextMonth : null,
                  icon: const Icon(Icons.chevron_right),
                  visualDensity: VisualDensity.compact,
                ),
              ],
            ),
            const SizedBox(height: 4),
            Row(
              children: _days
                  .map(
                    (d) => Expanded(
                      child: Center(
                        child: Text(
                          d,
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF94A3B8)),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
            const SizedBox(height: 6),
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 7,
                mainAxisSpacing: 4,
                crossAxisSpacing: 4,
              ),
              itemCount: leadingEmpty + daysInMonth,
              itemBuilder: (_, idx) {
                if (idx < leadingEmpty) return const SizedBox.shrink();
                final dayNum = idx - leadingEmpty + 1;
                final date = DateTime(_viewYear, _viewMonth, dayNum);
                final key = _ymd(date);
                final disabledByRange = date.isBefore(widget.firstDate) || date.isAfter(widget.lastDate);
                final blocked = widget.isBlocked(date);
                final disabled = disabledByRange || blocked;
                final selected = _selectedKeys.contains(key);

                return InkWell(
                  borderRadius: BorderRadius.circular(999),
                  onTap: disabled
                      ? null
                      : () {
                          setState(() {
                            if (widget.singleSelect) {
                              _selectedKeys
                                ..clear()
                                ..add(key);
                            } else if (selected) {
                              _selectedKeys.remove(key);
                            } else {
                              _selectedKeys.add(key);
                            }
                          });
                        },
                  child: Container(
                    decoration: BoxDecoration(
                      color: selected
                          ? AzraColors.pine
                          : (blocked ? const Color(0xFFF1F5F9) : Colors.transparent),
                      shape: BoxShape.circle,
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      '$dayNum',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
                        color: selected
                            ? Colors.white
                            : (disabled ? const Color(0xFFCBD5E1) : const Color(0xFF1E293B)),
                        decoration: blocked ? TextDecoration.lineThrough : null,
                      ),
                    ),
                  ),
                );
              },
            ),
            if (sortedSelected.isNotEmpty) ...[
              const SizedBox(height: 10),
              ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 64),
                child: SingleChildScrollView(
                  child: Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: sortedSelected.map((k) {
                      return Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: AzraColors.mint,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          AzraFormatters.formatShortDate(k),
                          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: AzraColors.pine),
                        ),
                      );
                    }).toList(),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 14),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Batal', style: TextStyle(color: Color(0xFF64748B), fontWeight: FontWeight.w700)),
                ),
                const SizedBox(width: 8),
                ElevatedButton(
                  onPressed: () {
                    final result = sortedSelected
                        .map((k) => DateTime.tryParse(k))
                        .whereType<DateTime>()
                        .toList();
                    Navigator.pop(context, result);
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AzraColors.pine,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: const Text('Selesai', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
