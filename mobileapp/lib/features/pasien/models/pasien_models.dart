class PasienVisitsResponse {
  final List<dynamic> items;
  final Map<String, dynamic> counts;

  const PasienVisitsResponse({
    required this.items,
    required this.counts,
  });

  factory PasienVisitsResponse.fromJson(Map<String, dynamic> json) {
    return PasienVisitsResponse(
      items: (json['data'] as List<dynamic>?) ?? const [],
      counts: (json['counts'] as Map<String, dynamic>?) ?? const {},
    );
  }
}
