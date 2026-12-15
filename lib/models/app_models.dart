class DoctorInfo {
  final int id;
  final String fullName;
  final String? specialty;
  final String? ksmName;
  final bool isKsmChair;
  final int usedLeaveDays;

  DoctorInfo({
    required this.id,
    required this.fullName,
    this.specialty,
    this.ksmName,
    required this.isKsmChair,
    required this.usedLeaveDays,
  });

  factory DoctorInfo.fromJson(Map<String, dynamic> json) {
    return DoctorInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: json['full_name']?.toString() ?? '-',
      specialty: json['specialty']?.toString(),
      ksmName: json['ksm_name']?.toString(),
      isKsmChair: json['is_ksm_chair'] == true,
      usedLeaveDays: (json['used_leave_days'] as num?)?.toInt() ?? 0,
    );
  }
}

class UserProfile {
  final int id;
  final String name;
  final String username;
  final String email;
  final List<String> roleNames;
  final List<String> roleDisplayNames;
  final List<String> permissions;
  final String portalType;
  final String fontScale;
  final DoctorInfo? doctor;

  UserProfile({
    required this.id,
    required this.name,
    required this.username,
    required this.email,
    required this.roleNames,
    required this.roleDisplayNames,
    required this.permissions,
    required this.portalType,
    required this.fontScale,
    this.doctor,
  });

  bool hasPermission(String perm) => permissions.contains(perm);
  bool hasRole(String role) => roleNames.contains(role);
  String get primaryRoleDisplay => roleDisplayNames.isNotEmpty ? roleDisplayNames.first : 'Staf';

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    final rawRoles = json['roles'] as List<dynamic>? ?? [];
    final rNames = <String>[];
    final rDisplays = <String>[];
    for (final r in rawRoles) {
      if (r is Map<String, dynamic>) {
        if (r['name'] != null) rNames.add(r['name'].toString());
        if (r['display_name'] != null) rDisplays.add(r['display_name'].toString());
      } else {
        rNames.add(r.toString());
        rDisplays.add(r.toString());
      }
    }
    return UserProfile(
      id: (json['id'] as num).toInt(),
      name: json['name']?.toString() ?? '-',
      username: json['username']?.toString() ?? '-',
      email: json['email']?.toString() ?? '-',
      roleNames: rNames,
      roleDisplayNames: rDisplays,
      permissions: (json['permissions'] as List<dynamic>? ?? [])
          .map((e) => e.toString())
          .toList(),
      portalType: json['portal_type']?.toString() ?? 'doctor',
      fontScale: json['font_scale']?.toString() ?? 'normal',
      doctor: json['doctor'] is Map<String, dynamic>
          ? DoctorInfo.fromJson(json['doctor'] as Map<String, dynamic>)
          : null,
    );
  }
}
