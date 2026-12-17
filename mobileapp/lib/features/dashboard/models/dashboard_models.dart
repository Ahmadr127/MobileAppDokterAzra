class DashboardSectionData {
  final Map<String, dynamic> summary;
  final List<dynamic> items;
  final Map<String, dynamic> counts;
  final Map<String, dynamic> amounts;
  final List<dynamic> roleSummary;
  final int totalUsers;
  final int trashedCount;
  final List<String> ksmOptions;

  const DashboardSectionData({
    this.summary = const {},
    this.items = const [],
    this.counts = const {},
    this.amounts = const {},
    this.roleSummary = const [],
    this.totalUsers = 0,
    this.trashedCount = 0,
    this.ksmOptions = const [],
  });
}
