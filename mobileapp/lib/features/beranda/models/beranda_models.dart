class BerandaSummary {
  final int unreadNotifications;
  final Map<String, dynamic> raw;

  const BerandaSummary({
    required this.unreadNotifications,
    required this.raw,
  });

  factory BerandaSummary.fromJson(Map<String, dynamic> json) {
    return BerandaSummary(
      unreadNotifications: (json['unread_notifications'] as num?)?.toInt() ?? 0,
      raw: json,
    );
  }
}
