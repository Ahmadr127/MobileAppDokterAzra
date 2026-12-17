class NotificationListResponse {
  final List<dynamic> items;
  final Map<String, dynamic> counts;
  final int unreadCount;

  const NotificationListResponse({
    required this.items,
    required this.counts,
    required this.unreadCount,
  });

  factory NotificationListResponse.fromJson(Map<String, dynamic> json) {
    return NotificationListResponse(
      items: (json['data'] as List<dynamic>?) ?? const [],
      counts: (json['counts'] as Map<String, dynamic>?) ?? const {},
      unreadCount: (json['unread_count'] as num?)?.toInt() ?? 0,
    );
  }
}
