class JasmedListResponse {
  final List<dynamic> items;
  final Map<String, dynamic> counts;
  final Map<String, dynamic> totals;

  const JasmedListResponse({
    required this.items,
    required this.counts,
    required this.totals,
  });

  factory JasmedListResponse.fromJson(Map<String, dynamic> json) {
    return JasmedListResponse(
      items: (json['data'] as List<dynamic>?) ?? const [],
      counts: (json['counts'] as Map<String, dynamic>?) ?? const {},
      totals: (json['totals'] as Map<String, dynamic>?) ?? const {},
    );
  }
}
