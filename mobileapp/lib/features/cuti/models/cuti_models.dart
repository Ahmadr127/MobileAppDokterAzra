class LeaveSubmitRequest {
  final String dateMode;
  final String? startDate;
  final String? endDate;
  final List<String>? selectedDates;
  final String leaveReasonCategory;
  final String? customLeaveReason;
  final String poliReplacement;
  final String igdReplacement;
  final String visiteReplacement;

  const LeaveSubmitRequest({
    this.dateMode = 'range',
    this.startDate,
    this.endDate,
    this.selectedDates,
    required this.leaveReasonCategory,
    this.customLeaveReason,
    required this.poliReplacement,
    required this.igdReplacement,
    required this.visiteReplacement,
  });

  Map<String, dynamic> toJson() => {
        'date_mode': dateMode,
        if (dateMode == 'dates') 'selected_dates': selectedDates ?? const [] else ...{
          'start_date': startDate,
          'end_date': endDate,
        },
        'leave_reason_category': leaveReasonCategory,
        'custom_leave_reason': customLeaveReason,
        'poli_replacement': poliReplacement,
        'igd_replacement': igdReplacement,
        'visite_replacement': visiteReplacement,
      };
}

class LeaveListResponse {
  final List<dynamic> items;
  final Map<String, dynamic> counts;
  final int usedDays;
  final List<dynamic> blockedRanges;

  const LeaveListResponse({
    required this.items,
    required this.counts,
    required this.usedDays,
    required this.blockedRanges,
  });

  factory LeaveListResponse.fromJson(Map<String, dynamic> json) {
    return LeaveListResponse(
      items: (json['data'] as List<dynamic>?) ?? const [],
      counts: (json['counts'] as Map<String, dynamic>?) ?? const {},
      usedDays: (json['used_days'] as num?)?.toInt() ?? 0,
      blockedRanges: (json['blocked_ranges'] as List<dynamic>?) ?? const [],
    );
  }
}
