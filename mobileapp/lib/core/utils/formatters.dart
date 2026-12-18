class AzraFormatters {
  static const List<String> _shortMonths = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
  ];

  static String formatShortDate(String? iso) {
    if (iso == null || iso.isEmpty) return '-';
    final d = DateTime.tryParse(iso);
    if (d == null) return iso;
    return '${d.day} ${_shortMonths[d.month - 1]} ${d.year}';
  }

  static String formatShortDateRange(String? startIso, String? endIso, {bool collapseSameDay = false}) {
    if (startIso == null || endIso == null) return '-';
    final s = DateTime.tryParse(startIso);
    final e = DateTime.tryParse(endIso);
    if (s == null || e == null) return '$startIso – $endIso';
    if (collapseSameDay && s.year == e.year && s.month == e.month && s.day == e.day) {
      return '${s.day} ${_shortMonths[s.month - 1]} ${s.year}';
    }
    if (s.year == e.year) {
      return '${s.day} ${_shortMonths[s.month - 1]} – ${e.day} ${_shortMonths[e.month - 1]} ${e.year}';
    }
    return '${s.day} ${_shortMonths[s.month - 1]} ${s.year} – ${e.day} ${_shortMonths[e.month - 1]} ${e.year}';
  }

  static String formatLeaveDates(Map<String, dynamic> leave, {bool collapseSameDay = false}) {
    final rawDates = leave['leave_dates'];
    if (rawDates is List && rawDates.isNotEmpty) {
      final parsed = rawDates
          .map((e) => DateTime.tryParse(e.toString()))
          .whereType<DateTime>()
          .toList()
        ..sort((a, b) => a.compareTo(b));
      if (parsed.isNotEmpty) {
        return parsed
            .map((d) => '${d.day} ${_shortMonths[d.month - 1]} ${d.year}')
            .join(', ');
      }
    }
    final label = leave['date_label']?.toString();
    if (label != null && label.isNotEmpty) return label;
    return formatShortDateRange(
      leave['start_date']?.toString(),
      leave['end_date']?.toString(),
      collapseSameDay: collapseSameDay,
    );
  }

  static String formatLeaveReason(Map<String, dynamic> leave) {
    final custom = leave['custom_leave_reason']?.toString().trim();
    final raw = (custom != null && custom.isNotEmpty)
        ? custom
        : (leave['leave_reason_category']?.toString().trim() ?? '-');
    if (raw.isEmpty || raw == '-') return '-';
    return '${raw[0].toUpperCase()}${raw.substring(1)}';
  }

  static String formatRupiah(dynamic val) {
    final n = (val as num?)?.toInt() ?? 0;
    final s = n.toString();
    final buf = StringBuffer();
    for (int i = 0; i < s.length; i++) {
      if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
      buf.write(s[i]);
    }
    return buf.toString();
  }
}
