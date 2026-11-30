import '../models/models.dart';

class AppDataSource {
  static final AppDataSource _instance = AppDataSource._internal();
  factory AppDataSource() => _instance;
  AppDataSource._internal();

  // Current logged in user & doctor
  DoctorModel currentDoctor = DoctorModel(
    id: 1,
    userId: 1,
    doctorCode: 'AZ-SP-PD01',
    fullName: 'dr. Andi Pratama, Sp.PD',
    specialty: 'Spesialis Penyakit Dalam',
    annualLeaveQuota: 9,
    isActive: true,
  );

  // Doctor Settings
  bool notificationsEnabled = true;
  String fontScale = 'normal'; // 'normal' | 'large' | 'extra_large'
  int reminderLeadMinutes = 30; // 15, 30, 45, 60
  bool hideJasmedAmount = false;
  bool reminderSoundEnabled = true;

  // Patient Visits
  final List<PatientVisitModel> visits = [
    PatientVisitModel(
      id: 1,
      doctorId: 1,
      patientId: 1,
      visitDate: '2026-11-27',
      scheduledTime: '09:30 WIB',
      visitStatus: 'belum_visit',
      patient: PatientModel(
        id: 1,
        medicalRecordNo: 'RM-2024-00129',
        fullName: 'Ahmad Fauzi',
        ageYears: 42,
        careType: 'Rawat Inap',
        locationLabel: 'Ruang Marwah 504 - Bed A',
        clinicalNote: 'Diabetes Melitus Tipe 2 + Dislipidemia. Cek gula darah pagi.',
      ),
    ),
    PatientVisitModel(
      id: 2,
      doctorId: 1,
      patientId: 2,
      visitDate: '2026-11-27',
      scheduledTime: '10:15 WIB',
      visitStatus: 'belum_visit',
      patient: PatientModel(
        id: 2,
        medicalRecordNo: 'RM-0036-0923',
        fullName: 'Siti Nurhaliza',
        ageYears: 35,
        careType: 'Rawat Inap',
        locationLabel: 'Ruang Marwah 505 - Bed B',
        clinicalNote: 'Dispepsia Sindrom + Dehidrasi Sedang.',
      ),
    ),
    PatientVisitModel(
      id: 3,
      doctorId: 1,
      patientId: 3,
      visitDate: '2026-11-27',
      scheduledTime: '11:00 WIB',
      visitStatus: 'belum_visit',
      patient: PatientModel(
        id: 3,
        medicalRecordNo: 'RM-0037-1102',
        fullName: 'Bambang Soeprapto',
        ageYears: 58,
        careType: 'Rawat Inap VIP',
        locationLabel: 'Ruang Shofa 201 - Bed VIP',
        clinicalNote: 'Hipertensi Grade II + PJK Stabil.',
      ),
    ),
    PatientVisitModel(
      id: 4,
      doctorId: 1,
      patientId: 4,
      visitDate: '2026-11-27',
      scheduledTime: '13:30 WIB',
      visitStatus: 'sudah_visit',
      visitedAt: '08:45 WIB',
      patient: PatientModel(
        id: 4,
        medicalRecordNo: 'RM-0038-0412',
        fullName: 'Ratna Wulandari',
        ageYears: 29,
        careType: 'Poli Eksekutif',
        locationLabel: 'Poliklinik Penyakit Dalam',
        clinicalNote: 'Kontrol rutin tiroid.',
      ),
    ),
    PatientVisitModel(
      id: 5,
      doctorId: 1,
      patientId: 5,
      visitDate: '2026-11-30',
      scheduledTime: '14:15 WIB',
      visitStatus: 'belum_visit',
      patient: PatientModel(
        id: 5,
        medicalRecordNo: 'RM-0039-0815',
        fullName: 'H. Dedi Suhendar',
        ageYears: 54,
        careType: 'Rawat Inap',
        locationLabel: 'Ruang Arafah 302 - Bed A',
        clinicalNote: 'Post PCI Hari ke-2 + Hipertensi Stage 2. Observasi EKG & tanda vital berkala.',
      ),
    ),
  ];

  // Jasmed Items
  final List<JasmedItemModel> jasmedList = [
    JasmedItemModel(
      id: 1,
      doctorId: 1,
      periodKey: '2026-11',
      serviceDate: '15 Nov 2026',
      serviceType: 'Konsultasi Spesialis Poliklinik Reguler',
      patientLabel: 'RM-0035-0412',
      amount: 190000,
      status: 'terverifikasi',
      verifiedAt: '16 Nov 2026 14:00',
    ),
    JasmedItemModel(
      id: 2,
      doctorId: 1,
      periodKey: '2026-11',
      serviceDate: '16 Nov 2026',
      serviceType: 'Visite Dokter Spesialis Rawat Inap',
      patientLabel: 'Ahmad Fauzi (Ruang Marwah)',
      amount: 237500,
      status: 'pending',
    ),
    JasmedItemModel(
      id: 3,
      doctorId: 1,
      periodKey: '2026-11',
      serviceDate: '17 Nov 2026',
      serviceType: 'Visite Dokter Spesialis Rawat Inap',
      patientLabel: 'Siti Nurhaliza (Ruang Marwah)',
      amount: 237500,
      status: 'terverifikasi',
      verifiedAt: '18 Nov 2026 09:30',
    ),
    JasmedItemModel(
      id: 4,
      doctorId: 1,
      periodKey: '2026-11',
      serviceDate: '12 Nov 2026',
      serviceType: 'Tindakan Endoskopi Diagnostik',
      patientLabel: 'Pasien VIP Shofa',
      amount: 2375000,
      status: 'cair',
      verifiedAt: '13 Nov 2026',
      disbursedAt: '20 Nov 2026',
    ),
  ];

  // Leave Requests
  final List<LeaveRequestModel> leaveRequests = [
    LeaveRequestModel(
      id: 1,
      doctorId: 1,
      leaveReasonCategory: 'seminar',
      customLeaveReason: 'Seminar Nasional Endokrinologi Klinis',
      startDate: '5 Des 2026',
      endDate: '6 Des 2026',
      durationDays: 2,
      poliReplacementDoctorName: 'dr. Budi Santoso, Sp.PD',
      igdVisiteReplacementDoctorName: 'dr. Citra Dewi, Sp.PD',
      status: 'pending',
      approvalStage: 'level_1_review',
      reviewerNote: 'Dalam proses review SDM RS',
      submittedAt: '25 Nov 2026',
    ),
    LeaveRequestModel(
      id: 2,
      doctorId: 1,
      leaveReasonCategory: 'seminar',
      customLeaveReason: 'Workshop Kardiologi Intervensi',
      startDate: '24 Nov 2026',
      endDate: '26 Nov 2026',
      durationDays: 3,
      poliReplacementDoctorName: 'dr. Budi Santoso, Sp.PD',
      igdVisiteReplacementDoctorName: 'dr. Citra Dewi, Sp.PD',
      status: 'disetujui',
      approvalStage: 'completed',
      reviewerNote: 'Disetujui oleh Komite Medik dan SDM RS Azra',
      submittedAt: '15 Nov 2026',
    ),
    LeaveRequestModel(
      id: 3,
      doctorId: 1,
      leaveReasonCategory: 'liburan',
      customLeaveReason: 'Cuti Tahunan Keluarga',
      startDate: '1 Sep 2026',
      endDate: '5 Sep 2026',
      durationDays: 5,
      poliReplacementDoctorName: 'dr. Budi Santoso, Sp.PD',
      igdVisiteReplacementDoctorName: 'dr. Citra Dewi, Sp.PD',
      status: 'ditolak',
      approvalStage: 'completed',
      reviewerNote: 'Jadwal bertabrakan dengan jadwal audit akreditasi RS',
      submittedAt: '20 Agu 2026',
    ),
  ];

  // Notifications
  final List<NotificationModel> notifications = [
    NotificationModel(
      id: 1,
      doctorId: 1,
      category: 'visit',
      title: 'Jadwal Visite Pasien: Ahmad Fauzi',
      body: 'Pasien Ruang Marwah 504 - Bed A memerlukan cek hasil lab GDS pagi ini.',
      isRead: false,
      createdAt: '15 Menit Lalu',
    ),
    NotificationModel(
      id: 2,
      doctorId: 1,
      category: 'jasmed',
      title: 'Pencairan Jasa Medis Telah Masuk',
      body: 'Rekapitulasi jasa medis periode 2026-11 telah cair sebesar Rp 2.375.000.',
      isRead: false,
      createdAt: '2 Jam Lalu',
    ),
    NotificationModel(
      id: 3,
      doctorId: 1,
      category: 'cuti',
      title: 'Pengajuan Cuti Anda Disetujui',
      body: 'Pengajuan cuti Seminar Anda tanggal 24-26 Nov 2026 telah disetujui.',
      isRead: true,
      createdAt: '1 Hari Lalu',
    ),
    NotificationModel(
      id: 4,
      doctorId: 1,
      category: 'info_rs',
      title: 'Pemberlakuan Alur Baru Rujukan BPJS di IGD',
      body: 'Mulai 25 Nov 2026, verifikasi rujukan dialihkan ke SIMRS Terpadu.',
      isRead: true,
      createdAt: '3 Hari Lalu',
    ),
  ];

  // Hospital Announcements
  final List<HospitalAnnouncementModel> announcements = [
    HospitalAnnouncementModel(
      id: 1,
      title: 'Pemberlakuan Alur Pelayanan Pasien Rujukan BPJS di IGD',
      summary: 'Mulai 25 Nov 2026, verifikasi rujukan BPJS dialihkan ke sistem bridging SIMRS terpadu.',
      category: 'Operasional',
      publishedAt: '25 Nov 2026',
    ),
    HospitalAnnouncementModel(
      id: 2,
      title: 'SOP Terbaru Penggunaan APD di Ruang Isolasi',
      summary: 'Protokol pengendalian infeksi terupdate telah dirilis oleh Komite PPI RS Azra.',
      category: 'SOP Medis',
      publishedAt: '20 Nov 2026',
    ),
    HospitalAnnouncementModel(
      id: 3,
      title: 'Jadwal Jaga Dokter Spesialis Periode Desember 2026',
      summary: 'Draft jadwal jaga dapat diakses melalui portal internal atau koordinasi Kepala SMF.',
      category: 'Jadwal Jaga',
      publishedAt: '18 Nov 2026',
    ),
  ];

  // Actions
  void markVisitComplete(int visitId) {
    final idx = visits.indexWhere((v) => v.id == visitId);
    if (idx != -1) {
      visits[idx].visitStatus = 'sudah_visit';
      visits[idx].visitedAt = 'Sekarang';
    }
  }

  void addLeaveRequest(LeaveRequestModel req) {
    leaveRequests.insert(0, req);
  }

  void markNotificationAsRead(int notifId) {
    final idx = notifications.indexWhere((n) => n.id == notifId);
    if (idx != -1) {
      notifications[idx].isRead = true;
    }
  }

  void markAllNotificationsAsRead() {
    for (var n in notifications) {
      n.isRead = true;
    }
  }
}
