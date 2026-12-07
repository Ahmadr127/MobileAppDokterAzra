class UserModel {
  final int id;
  final String name;
  final String email;
  final String username;
  final String role;

  UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.username,
    required this.role,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'],
      name: json['name'],
      email: json['email'],
      username: json['username'],
      role: json['role'],
    );
  }
}

class DoctorModel {
  final int id;
  final int userId;
  final String doctorCode;
  final String fullName;
  final String specialty;
  int annualLeaveQuota;
  final bool isActive;

  DoctorModel({
    required this.id,
    required this.userId,
    required this.doctorCode,
    required this.fullName,
    required this.specialty,
    required this.annualLeaveQuota,
    required this.isActive,
  });

  factory DoctorModel.fromJson(Map<String, dynamic> json) {
    return DoctorModel(
      id: json['id'],
      userId: json['user_id'],
      doctorCode: json['doctor_code'],
      fullName: json['full_name'],
      specialty: json['specialty'],
      annualLeaveQuota: json['annual_leave_quota'] ?? 12,
      isActive: json['is_active'] ?? true,
    );
  }
}

class PatientModel {
  final int id;
  final String medicalRecordNo;
  final String fullName;
  final int ageYears;
  final String careType;
  final String locationLabel;
  final String clinicalNote;

  PatientModel({
    required this.id,
    required this.medicalRecordNo,
    required this.fullName,
    required this.ageYears,
    required this.careType,
    required this.locationLabel,
    required this.clinicalNote,
  });

  factory PatientModel.fromJson(Map<String, dynamic> json) {
    return PatientModel(
      id: json['id'],
      medicalRecordNo: json['medical_record_no'],
      fullName: json['full_name'],
      ageYears: json['age_years'],
      careType: json['care_type'],
      locationLabel: json['location_label'],
      clinicalNote: json['clinical_note'] ?? '',
    );
  }
}

class PatientVisitModel {
  final int id;
  final int doctorId;
  final int patientId;
  final String visitDate;
  final String scheduledTime;
  String visitStatus; // 'belum_visit' | 'sudah_visit'
  String? visitedAt;
  final PatientModel patient;

  PatientVisitModel({
    required this.id,
    required this.doctorId,
    required this.patientId,
    required this.visitDate,
    required this.scheduledTime,
    required this.visitStatus,
    this.visitedAt,
    required this.patient,
  });

  bool get isVisited => visitStatus == 'sudah_visit';
}

class JasmedItemModel {
  final int id;
  final int doctorId;
  final String periodKey; // YYYY-MM
  final String serviceDate;
  final String serviceType;
  final String patientLabel;
  final double amount;
  String status; // 'pending' | 'terverifikasi' | 'cair'
  final String? verifiedAt;
  final String? disbursedAt;

  JasmedItemModel({
    required this.id,
    required this.doctorId,
    required this.periodKey,
    required this.serviceDate,
    required this.serviceType,
    required this.patientLabel,
    required this.amount,
    required this.status,
    this.verifiedAt,
    this.disbursedAt,
  });
}

class LeaveRequestModel {
  final int id;
  final int doctorId;
  final String leaveReasonCategory;
  final String? customLeaveReason;
  final String startDate;
  final String endDate;
  final int durationDays;
  final String poliReplacementDoctorName;
  final String igdVisiteReplacementDoctorName;
  String status; // 'pending' | 'disetujui' | 'ditolak'
  String approvalStage; // 'level_1_review' | 'level_2_review' | 'completed'
  final String? level1ApprovedAt;
  final String? level2ApprovedAt;
  final String? reviewerNote;
  final String submittedAt;

  LeaveRequestModel({
    required this.id,
    required this.doctorId,
    required this.leaveReasonCategory,
    this.customLeaveReason,
    required this.startDate,
    required this.endDate,
    required this.durationDays,
    required this.poliReplacementDoctorName,
    required this.igdVisiteReplacementDoctorName,
    required this.status,
    required this.approvalStage,
    this.level1ApprovedAt,
    this.level2ApprovedAt,
    this.reviewerNote,
    required this.submittedAt,
  });
}

class NotificationModel {
  final int id;
  final int doctorId;
  final String category; // 'visit' | 'jasmed' | 'cuti' | 'info_rs'
  final String title;
  final String body;
  bool isRead;
  final String createdAt;

  NotificationModel({
    required this.id,
    required this.doctorId,
    required this.category,
    required this.title,
    required this.body,
    required this.isRead,
    required this.createdAt,
  });
}

class HospitalAnnouncementModel {
  final int id;
  final String title;
  final String summary;
  final String category;
  final String publishedAt;

  HospitalAnnouncementModel({
    required this.id,
    required this.title,
    required this.summary,
    required this.category,
    required this.publishedAt,
  });
}
