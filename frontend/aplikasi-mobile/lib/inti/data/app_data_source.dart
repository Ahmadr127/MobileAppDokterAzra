import '../model/models.dart';
import '../tema/app_theme.dart';
import 'api_client.dart';

class AppDataSource {
  static final AppDataSource _instance = AppDataSource._internal();
  factory AppDataSource() => _instance;
  AppDataSource._internal();

  final ApiClient api = ApiClient();

  UserModel? currentUser;
  List<String> roles = [];
  List<String> permissions = [];

  bool get isDoctor => roles.contains('doctor') || permissions.contains('portal:doctor');
  bool get isManajer => roles.contains('manajer');
  bool get isDirektur => roles.contains('direktur');
  bool get isAdmin => roles.contains('admin');
  bool get isDashboardStaff => !isDoctor && (isManajer || isDirektur || isAdmin || permissions.contains('dashboard:view'));
  bool hasPermission(String perm) => permissions.contains(perm) || (permissions.isEmpty && isAdmin);

  bool get isApproverL1 => permissions.contains('leave:approve:manager') || (permissions.isEmpty && isManajer);
  bool get isApproverL2 => permissions.contains('leave:approve:director') || (permissions.isEmpty && isDirektur);
  bool get canViewLeaves => permissions.contains('leave:view') || (permissions.isEmpty && (isAdmin || isManajer || isDirektur));
  bool get canDeleteLeaves => hasPermission('leave:delete');

  bool get canViewJasmed => hasPermission('jasmed:view');
  bool get canCreateJasmed => hasPermission('jasmed:create');
  bool get canEditJasmed => hasPermission('jasmed:edit');
  bool get canDeleteJasmed => hasPermission('jasmed:delete');
  bool get canVerifyJasmed => hasPermission('jasmed:verify');
  bool get canDisburseJasmed => hasPermission('jasmed:disburse');

  bool get canViewPatients => hasPermission('patient:view');
  bool get canCreatePatient => hasPermission('patient:create');
  bool get canEditPatient => hasPermission('patient:edit');
  bool get canDeletePatient => hasPermission('patient:delete');

  bool get canViewVisits => hasPermission('visit:view');
  bool get canCreateVisit => hasPermission('visit:create');
  bool get canEditVisit => hasPermission('visit:edit');
  bool get canDeleteVisit => hasPermission('visit:delete');

  bool get canViewDoctors => hasPermission('doctor:view');
  bool get canCreateDoctor => hasPermission('doctor:create');
  bool get canEditDoctor => hasPermission('doctor:edit');
  bool get canDeleteDoctor => hasPermission('doctor:delete');

  bool get canViewUsers => hasPermission('user:view');
  bool get canCreateUser => hasPermission('user:create');
  bool get canEditUser => hasPermission('user:edit');
  bool get canDeleteUser => hasPermission('user:delete');

  bool get canViewRoles => hasPermission('role:view');
  bool get canCreateRole => hasPermission('role:create');
  bool get canEditRole => hasPermission('role:edit');
  bool get canDeleteRole => hasPermission('role:delete');

  bool get hasOperationalStats =>
      canViewUsers || canViewRoles || canViewDoctors || canViewJasmed || canViewPatients || canViewVisits;

  bool get isKeuangan => hasPermission('jasmed:verify');
  bool get hasUnreadNotifications => notifications.any((n) => !n.isRead);
  int dashboardUnreadNotifications = 0;

  String get roleDisplayLabel {
    if (isDirektur) return 'Direktur';
    if (isManajer) return 'Manajer';
    if (isAdmin) return 'Admin';
    return 'Dokter';
  }

  DoctorModel currentDoctor = DoctorModel(
    id: 1,
    userId: 1,
    doctorCode: 'AZ-SP-PD01',
    fullName: 'dr. Andi Pratama, Sp.PD',
    specialty: 'Spesialis Penyakit Dalam',
    annualLeaveQuota: 9,
    isActive: true,
  );

  String fontScale = 'normal'; // 'normal' | 'large' | 'extra_large'
  bool hideJasmedAmount = false;

  List<DoctorModel> replacementDoctors = [
    DoctorModel(
      id: 2,
      userId: 2,
      doctorCode: 'AZ-SP-PD02',
      fullName: 'dr. Budi Santoso, Sp.PD',
      specialty: 'Spesialis Penyakit Dalam',
      annualLeaveQuota: 12,
      isActive: true,
    ),
    DoctorModel(
      id: 3,
      userId: 3,
      doctorCode: 'AZ-SP-PD03',
      fullName: 'dr. Citra Dewi, Sp.PD',
      specialty: 'Spesialis Penyakit Dalam',
      annualLeaveQuota: 10,
      isActive: true,
    ),
  ];

  final List<PatientVisitModel> visits = [];
  final List<JasmedItemModel> jasmedList = [];
  final List<LeaveRequestModel> leaveRequests = [];
  final List<NotificationModel> notifications = [];

  void _applyAuthPayload(Map<String, dynamic> res) {
    final doctorJson = res['doctor'] as Map<String, dynamic>?;
    final userJson = res['user'] as Map<String, dynamic>?;

    roles = (userJson?['roles'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
    permissions = (userJson?['permissions'] as List<dynamic>? ?? []).map((e) => e.toString()).toList();
    if (userJson != null) {
      currentUser = UserModel(
        id: userJson['id'] ?? 0,
        name: (userJson['name'] ?? '').toString(),
        email: (userJson['email'] ?? '').toString(),
        username: (userJson['username'] ?? '').toString(),
        role: roles.isNotEmpty ? roles.first : 'doctor',
      );
    }

    if (doctorJson != null) {
      currentDoctor = DoctorModel(
        id: doctorJson['id'] ?? 1,
        userId: userJson?['id'] ?? 1,
        doctorCode: (doctorJson['doctor_code'] ?? '-').toString(),
        fullName: (doctorJson['full_name'] ?? userJson?['name'] ?? 'Dokter').toString(),
        specialty: (doctorJson['specialty'] ?? '-').toString(),
        annualLeaveQuota: doctorJson['annual_leave_quota'] ?? 12,
        isActive: doctorJson['is_active'] ?? true,
      );
    }
  }

  Future<void> loginAndSync(String username, String password) async {
    final res = await api.login(username, password);
    _applyAuthPayload(res);

    if (isDoctor) {
      await syncAll();
    }
  }

  Future<bool> tryRestoreSession() async {
    await api.loadStoredToken();
    if (!api.isAuthenticated) return false;

    try {
      final res = await api.getJson('/auth/me');
      _applyAuthPayload(res);
      if (isDoctor) {
        await syncAll();
      }
      return currentUser != null;
    } on ApiException catch (e) {
      if (e.statusCode == 401 || e.statusCode == 403) {
        await api.clearStoredToken();
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  Future<void> syncAll() async {
    if (!api.isAuthenticated || !isDoctor) return;

    await Future.wait([
      fetchVisits(),
      fetchJasmed(),
      fetchLeaves(),
      fetchReplacements(),
      fetchNotifications(),
      fetchAccountSettings(),
    ]);
  }

  Future<void> fetchAccountSettings() async {
    try {
      final res = await api.getJson('/account');
      final data = res['data'] as Map<String, dynamic>?;
      if (data != null && data['font_scale'] != null) {
        fontScale = data['font_scale'].toString();
        applyAppFontScale(fontScale);
      }
    } catch (_) {}
  }

  Future<void> updateFontScale(String scale) async {
    if (api.isAuthenticated && isDoctor) {
      await api.patchJson('/account', {'font_scale': scale});
    }
    fontScale = scale;
    applyAppFontScale(scale);
  }

  Future<void> fetchVisits() async {
    final res = await api.getJson('/visits');
    final raw = (res['data'] as List<dynamic>? ?? []);
    visits
      ..clear()
      ..addAll(raw.map((e) {
        final m = e as Map<String, dynamic>;
        final p = (m['patient'] as Map<String, dynamic>? ?? {});
        return PatientVisitModel(
          id: m['id'] ?? 0,
          doctorId: m['doctor_id'] ?? currentDoctor.id,
          patientId: p['id'] ?? 0,
          visitDate: (m['visit_date'] ?? '').toString(),
          scheduledTime: _formatTime(m['scheduled_at']?.toString()),
          visitStatus: (m['visit_status'] ?? 'belum_visit').toString(),
          visitedAt: m['visited_at'] != null ? _formatTime(m['visited_at'].toString()) : null,
          patient: PatientModel(
            id: p['id'] ?? 0,
            medicalRecordNo: (p['medical_record_no'] ?? '-').toString(),
            fullName: (p['full_name'] ?? '-').toString(),
            ageYears: p['age_years'] ?? 0,
            careType: (p['care_type'] ?? '-').toString(),
            locationLabel: (p['location_label'] ?? '-').toString(),
            clinicalNote: (p['clinical_note'] ?? '').toString(),
          ),
        );
      }));
  }

  Future<void> fetchJasmed({String? period}) async {
    final query = period != null && period.isNotEmpty ? '?period=$period' : '';
    final res = await api.getJson('/jasmed$query');
    final raw = (res['data'] as List<dynamic>? ?? []);
    jasmedList
      ..clear()
      ..addAll(raw.map((e) {
        final m = e as Map<String, dynamic>;
        return JasmedItemModel(
          id: m['id'] ?? 0,
          doctorId: currentDoctor.id,
          periodKey: (m['period_key'] ?? '').toString(),
          serviceDate: (m['service_date'] ?? '').toString(),
          serviceType: (m['service_type'] ?? '-').toString(),
          patientLabel: (m['patient_label'] ?? '-').toString(),
          amount: (m['amount'] is num) ? (m['amount'] as num).toDouble() : 0.0,
          status: (m['status'] ?? 'pending').toString(),
          verifiedAt: m['verified_at']?.toString(),
          disbursedAt: m['disbursed_at']?.toString(),
        );
      }));
  }

  Future<void> fetchLeaves() async {
    final res = await api.getJson('/leaves');
    final meta = res['meta'] as Map<String, dynamic>?;
    if (meta != null && meta['annual_leave_quota'] is int) {
      currentDoctor.annualLeaveQuota = meta['annual_leave_quota'] as int;
    }

    final raw = (res['data'] as List<dynamic>? ?? []);
    leaveRequests
      ..clear()
      ..addAll(raw.map((e) {
        final m = e as Map<String, dynamic>;
        final poli = m['poli_replacement_doctor'] as Map<String, dynamic>?;
        final igd = m['igd_visite_replacement_doctor'] as Map<String, dynamic>?;
        return LeaveRequestModel(
          id: m['id'] ?? 0,
          doctorId: m['doctor_id'] ?? currentDoctor.id,
          leaveReasonCategory: (m['leave_reason_category'] ?? '').toString(),
          customLeaveReason: m['custom_leave_reason']?.toString(),
          startDate: (m['start_date'] ?? '').toString(),
          endDate: (m['end_date'] ?? '').toString(),
          durationDays: m['duration_days'] ?? 1,
          poliReplacementDoctorName: (poli?['full_name'] ?? '-').toString(),
          igdVisiteReplacementDoctorName: (igd?['full_name'] ?? '-').toString(),
          status: (m['status'] ?? 'pending').toString(),
          approvalStage: (m['approval_stage'] ?? 'level_1_review').toString(),
          level1ApprovedAt: m['level_1_approved_at']?.toString(),
          level2ApprovedAt: m['level_2_approved_at']?.toString(),
          reviewerNote: m['reviewer_note']?.toString(),
          submittedAt: (m['submitted_at'] ?? '').toString(),
        );
      }));
  }

  Future<void> fetchReplacements() async {
    final res = await api.getJson('/doctors/replacements');
    final raw = (res['data'] as List<dynamic>? ?? []);
    replacementDoctors = raw.map((e) {
      final m = e as Map<String, dynamic>;
      return DoctorModel(
        id: m['id'] ?? 0,
        userId: 0,
        doctorCode: (m['doctor_code'] ?? '').toString(),
        fullName: (m['full_name'] ?? '').toString(),
        specialty: (m['specialty'] ?? '').toString(),
        annualLeaveQuota: m['annual_leave_quota'] ?? 12,
        isActive: m['is_active'] ?? true,
      );
    }).toList();
  }

  Future<void> fetchNotifications() async {
    final res = await api.getJson('/notifications');
    final raw = (res['data'] as List<dynamic>? ?? []);
    notifications
      ..clear()
      ..addAll(raw.map((e) {
        final m = e as Map<String, dynamic>;
        return NotificationModel(
          id: m['id'] ?? 0,
          doctorId: m['user_id'] ?? currentDoctor.userId,
          category: (m['category'] ?? 'cuti').toString(),
          title: (m['title'] ?? '').toString(),
          body: (m['body'] ?? '').toString(),
          isRead: m['is_read'] == true,
          createdAt: (m['created_at'] ?? '').toString(),
        );
      }));
  }

  Future<void> markVisitCompleted(int visitId) async {
    if (api.isAuthenticated) {
      await api.patchJson('/visits/$visitId/complete');
      await fetchNotifications();
    }
    final index = visits.indexWhere((v) => v.id == visitId);
    if (index != -1) {
      visits[index].visitStatus = 'sudah_visit';
      visits[index].visitedAt = 'Baru saja';
    }
  }

  void addLeaveRequest(LeaveRequestModel request) {
    leaveRequests.insert(0, request);
  }

  Future<void> markNotificationAsRead(int notificationId) async {
    if (api.isAuthenticated) {
      await api.patchJson('/notifications/$notificationId/read');
    }
    final index = notifications.indexWhere((n) => n.id == notificationId);
    if (index != -1) {
      notifications[index].isRead = true;
    }
  }

  Future<void> markAllNotificationsAsRead() async {
    if (api.isAuthenticated) {
      await api.patchJson('/notifications/read-all');
    }
    for (final n in notifications) {
      n.isRead = true;
    }
  }

  Future<void> logout() async {
    await api.logout();
    currentUser = null;
    roles.clear();
    permissions.clear();
    visits.clear();
    jasmedList.clear();
    leaveRequests.clear();
    notifications.clear();
    applyAppFontScale('normal');
  }

  String _formatTime(String? iso) {
    if (iso == null || iso.isEmpty) return '-';
    final parsed = DateTime.tryParse(iso);
    if (parsed == null) return iso;
    final local = parsed.toLocal();
    final hh = local.hour.toString().padLeft(2, '0');
    final mm = local.minute.toString().padLeft(2, '0');
    return '$hh:$mm WIB';
  }
}
