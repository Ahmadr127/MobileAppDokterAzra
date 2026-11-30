<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $password = Hash::make('password123');

        // 1. Users
        $users = [
            ['id' => 1, 'name' => 'dr. Andi Pratama, Sp.PD', 'email' => 'andi.pratama@rsazra.co.id', 'username' => '198504122010121001', 'password' => $password, 'role' => 'doctor'],
            ['id' => 2, 'name' => 'dr. Budi Santoso, Sp.PD', 'email' => 'budi.santoso@rsazra.co.id', 'username' => '198703152012121002', 'password' => $password, 'role' => 'doctor'],
            ['id' => 3, 'name' => 'dr. Citra Dewi, Sp.PD', 'email' => 'citra.dewi@rsazra.co.id', 'username' => '199008202015022003', 'password' => $password, 'role' => 'doctor'],
            ['id' => 4, 'name' => 'dr. Riko Kusuma, Sp.A', 'email' => 'riko.kusuma@rsazra.co.id', 'username' => '198211052008121004', 'password' => $password, 'role' => 'doctor'],
            ['id' => 5, 'name' => 'Siti Rahmawati, S.Psi (SDM)', 'email' => 'sdm.approval@rsazra.co.id', 'username' => 'sdm_azra', 'password' => $password, 'role' => 'approver_l1'],
            ['id' => 6, 'name' => 'dr. H. Hendra Wijaya, MARS (Direksi)', 'email' => 'direksi@rsazra.co.id', 'username' => 'direksi_azra', 'password' => $password, 'role' => 'approver_l2'],
            ['id' => 7, 'name' => 'Ahmad Fauzan, SE (Keuangan)', 'email' => 'keuangan@rsazra.co.id', 'username' => 'keuangan_azra', 'password' => $password, 'role' => 'admin_keuangan'],
            ['id' => 8, 'name' => 'Super Administrator RS Azra', 'email' => 'admin.it@rsazra.co.id', 'username' => 'superadmin', 'password' => $password, 'role' => 'super_admin'],
        ];
        foreach ($users as $u) {
            DB::table('users')->updateOrInsert(['id' => $u['id']], array_merge($u, ['created_at' => $now, 'updated_at' => $now]));
        }

        // 2. Doctors
        $doctors = [
            ['id' => 1, 'user_id' => 1, 'doctor_code' => 'AZ-SP-PD01', 'full_name' => 'dr. Andi Pratama, Sp.PD', 'specialty' => 'Spesialis Penyakit Dalam', 'annual_leave_quota' => 9, 'is_active' => true],
            ['id' => 2, 'user_id' => 2, 'doctor_code' => 'AZ-SP-PD02', 'full_name' => 'dr. Budi Santoso, Sp.PD', 'specialty' => 'Spesialis Penyakit Dalam', 'annual_leave_quota' => 12, 'is_active' => true],
            ['id' => 3, 'user_id' => 3, 'doctor_code' => 'AZ-SP-PD03', 'full_name' => 'dr. Citra Dewi, Sp.PD', 'specialty' => 'Spesialis Penyakit Dalam', 'annual_leave_quota' => 10, 'is_active' => true],
            ['id' => 4, 'user_id' => 4, 'doctor_code' => 'AZ-SP-A01', 'full_name' => 'dr. Riko Kusuma, Sp.A', 'specialty' => 'Spesialis Anak', 'annual_leave_quota' => 12, 'is_active' => true],
        ];
        foreach ($doctors as $d) {
            DB::table('doctors')->updateOrInsert(['id' => $d['id']], array_merge($d, ['created_at' => $now, 'updated_at' => $now]));
        }

        // 3. Doctor Settings
        foreach ($doctors as $d) {
            DB::table('doctor_settings')->updateOrInsert(
                ['doctor_id' => $d['id']],
                [
                    'notifications_enabled' => true,
                    'font_scale' => 'normal',
                    'reminder_lead_minutes' => 30,
                    'hide_jasmed_amount' => false,
                    'reminder_sound_enabled' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // 4. Patients
        $patients = [
            ['id' => 1, 'medical_record_no' => 'RM-2024-00129', 'full_name' => 'Ahmad Fauzi', 'age_years' => 42, 'care_type' => 'Rawat Inap', 'location_label' => 'Ruang Marwah 504 - Bed A', 'clinical_note' => 'Diabetes Melitus Tipe 2 + Dislipidemia. Cek gula darah pagi.'],
            ['id' => 2, 'medical_record_no' => 'RM-0036-0923', 'full_name' => 'Siti Nurhaliza', 'age_years' => 35, 'care_type' => 'Rawat Inap', 'location_label' => 'Ruang Marwah 505 - Bed B', 'clinical_note' => 'Dispepsia Sindrom + Dehidrasi Sedang.'],
            ['id' => 3, 'medical_record_no' => 'RM-0037-1102', 'full_name' => 'Bambang Soeprapto', 'age_years' => 58, 'care_type' => 'Rawat Inap VIP', 'location_label' => 'Ruang Shofa 201 - Bed VIP', 'clinical_note' => 'Hipertensi Grade II + PJK Stabil.'],
            ['id' => 4, 'medical_record_no' => 'RM-0038-0412', 'full_name' => 'Ratna Wulandari', 'age_years' => 29, 'care_type' => 'Poli Eksekutif', 'location_label' => 'Poliklinik Penyakit Dalam', 'clinical_note' => 'Kontrol rutin tiroid.'],
            ['id' => 5, 'medical_record_no' => 'RM-0039-0815', 'full_name' => 'H. Dedi Suhendar', 'age_years' => 54, 'care_type' => 'Rawat Inap', 'location_label' => 'Ruang Arafah 302 - Bed A', 'clinical_note' => 'Post PCI Hari ke-2 + Hipertensi Stage 2. Observasi EKG & tanda vital berkala.'],
        ];
        foreach ($patients as $p) {
            DB::table('patients')->updateOrInsert(['id' => $p['id']], array_merge($p, ['created_at' => $now, 'updated_at' => $now]));
        }

        // 5. Patient Visits
        $visits = [
            ['id' => 1, 'doctor_id' => 1, 'patient_id' => 1, 'visit_date' => $now->toDateString(), 'scheduled_at' => $now->copy()->setTime(9, 30), 'visit_status' => 'belum_visit', 'visited_at' => null],
            ['id' => 2, 'doctor_id' => 1, 'patient_id' => 2, 'visit_date' => $now->toDateString(), 'scheduled_at' => $now->copy()->setTime(10, 15), 'visit_status' => 'belum_visit', 'visited_at' => null],
            ['id' => 3, 'doctor_id' => 1, 'patient_id' => 3, 'visit_date' => $now->toDateString(), 'scheduled_at' => $now->copy()->setTime(11, 0), 'visit_status' => 'sudah_visit', 'visited_at' => $now->copy()->setTime(8, 45)],
            ['id' => 4, 'doctor_id' => 1, 'patient_id' => 4, 'visit_date' => $now->toDateString(), 'scheduled_at' => $now->copy()->setTime(13, 30), 'visit_status' => 'belum_visit', 'visited_at' => null],
            ['id' => 5, 'doctor_id' => 1, 'patient_id' => 5, 'visit_date' => $now->toDateString(), 'scheduled_at' => $now->copy()->setTime(14, 15), 'visit_status' => 'belum_visit', 'visited_at' => null],
        ];
        foreach ($visits as $v) {
            DB::table('patient_visits')->updateOrInsert(['id' => $v['id']], array_merge($v, ['created_at' => $now, 'updated_at' => $now]));
        }

        // 6. Jasmed Items
        $periodKey = $now->format('Y-m');
        $jasmed = [
            ['id' => 1, 'doctor_id' => 1, 'period_key' => $periodKey, 'service_date' => $now->copy()->subDays(2)->toDateString(), 'service_type' => 'Konsultasi Spesialis Poliklinik Reguler', 'patient_label' => 'Pasien RM-0035-0412', 'amount' => 190000.00, 'status' => 'terverifikasi', 'verified_at' => $now->copy()->subDay()],
            ['id' => 2, 'doctor_id' => 1, 'period_key' => $periodKey, 'service_date' => $now->copy()->subDay()->toDateString(), 'service_type' => 'Visite Dokter Spesialis Rawat Inap', 'patient_label' => 'Ahmad Fauzi (Ruang Marwah)', 'amount' => 237500.00, 'status' => 'pending', 'verified_at' => null],
            ['id' => 3, 'doctor_id' => 1, 'period_key' => $periodKey, 'service_date' => $now->copy()->subDays(5)->toDateString(), 'service_type' => 'Tindakan Endoskopi Diagnostik', 'patient_label' => 'Pasien VIP Shofa', 'amount' => 1950000.00, 'status' => 'cair', 'verified_at' => $now->copy()->subDays(4), 'disbursed_at' => $now->copy()->subDays(2)],
            ['id' => 4, 'doctor_id' => 1, 'period_key' => $periodKey, 'service_date' => $now->copy()->subDays(6)->toDateString(), 'service_type' => 'Visite Dokter Spesialis Rawat Inap', 'patient_label' => 'Bambang S (Ruang Shofa)', 'amount' => 425000.00, 'status' => 'cair', 'verified_at' => $now->copy()->subDays(5), 'disbursed_at' => $now->copy()->subDays(2)],
        ];
        foreach ($jasmed as $j) {
            DB::table('jasmed_items')->updateOrInsert(['id' => $j['id']], array_merge($j, ['synced_at' => $now, 'created_at' => $now, 'updated_at' => $now]));
        }

        // 7. Leave Requests
        $leaves = [
            [
                'id' => 1,
                'doctor_id' => 1,
                'leave_reason_category' => 'seminar',
                'custom_leave_reason' => 'Seminar Nasional Endokrinologi Klinis 2026',
                'start_date' => $now->copy()->addDays(7)->toDateString(),
                'end_date' => $now->copy()->addDays(8)->toDateString(),
                'duration_days' => 2,
                'poli_replacement_doctor_id' => 2,
                'igd_visite_replacement_doctor_id' => 3,
                'status' => 'pending',
                'approval_stage' => 'level_1_review',
                'reviewer_note' => 'Menunggu verifikasi berkas oleh SDM RS Azra',
                'submitted_at' => $now->copy()->subDays(1),
            ],
            [
                'id' => 2,
                'doctor_id' => 1,
                'leave_reason_category' => 'seminar',
                'custom_leave_reason' => 'Pelatihan Penanganan Kritis ICU RS Kemenkes',
                'start_date' => $now->copy()->subDays(10)->toDateString(),
                'end_date' => $now->copy()->subDays(8)->toDateString(),
                'duration_days' => 3,
                'poli_replacement_doctor_id' => 2,
                'igd_visite_replacement_doctor_id' => 3,
                'status' => 'disetujui',
                'approval_stage' => 'completed',
                'level_1_approved_by' => 5,
                'level_1_approved_at' => $now->copy()->subDays(12),
                'level_2_approved_by' => 6,
                'level_2_approved_at' => $now->copy()->subDays(11),
                'reviewer_note' => 'Disetujui lengkap oleh Komite Medik dan SDM RS Azra',
                'submitted_at' => $now->copy()->subDays(15),
            ],
        ];
        foreach ($leaves as $l) {
            DB::table('leave_requests')->updateOrInsert(['id' => $l['id']], array_merge($l, ['created_at' => $now, 'updated_at' => $now]));
        }

        // 8. Notifications
        $notifs = [
            ['id' => 1, 'doctor_id' => 1, 'category' => 'visit', 'title' => 'Jadwal Visite Pasien: Ahmad Fauzi', 'body' => 'Pasien Ruang Marwah 504 - Bed A memerlukan cek hasil lab GDS pagi ini.', 'is_read' => false, 'created_at' => $now->copy()->subMinutes(15)],
            ['id' => 2, 'doctor_id' => 1, 'category' => 'jasmed', 'title' => 'Pencairan Jasa Medis Telah Masuk', 'body' => 'Rekapitulasi jasa medis periode ini telah diverifikasi dan cair sebagian ke rekening RS.', 'is_read' => false, 'created_at' => $now->copy()->subHours(2)],
            ['id' => 3, 'doctor_id' => 1, 'category' => 'cuti', 'title' => 'Pengajuan Cuti Anda Disetujui', 'body' => 'Pengajuan cuti seminar tgl 24-26 Nov telah disetujui lengkap oleh Komite Medik RS Azra.', 'is_read' => true, 'created_at' => $now->copy()->subDay()],
            ['id' => 4, 'doctor_id' => 1, 'category' => 'info_rs', 'title' => 'Pemberlakuan Alur Pelayanan Pasien BPJS IGD', 'body' => 'Mulai 25 Nov 2026, verifikasi rujukan BPJS dialihkan ke sistem bridging SIMRS.', 'is_read' => true, 'created_at' => $now->copy()->subDays(3)],
        ];
        foreach ($notifs as $n) {
            DB::table('notifications')->updateOrInsert(['id' => $n['id']], array_merge($n, ['updated_at' => $now]));
        }

        // 9. Hospital Announcements
        $announcements = [
            ['id' => 1, 'title' => 'Pemberlakuan Alur Pelayanan Pasien Rujukan BPJS di IGD', 'summary' => 'Mulai 25 Nov 2026, verifikasi rujukan BPJS dialihkan ke sistem bridging SIMRS terpadu di Gedung A.', 'category' => 'Pengumuman', 'published_at' => $now->copy()->subDays(2)],
            ['id' => 2, 'title' => 'SOP Pelayanan Resusitasi Jantung Paru & Code Blue Ruang Rawat Inap', 'summary' => 'Prosedur pemanggilan tim Code Blue dan penatalaksanaan awal henti jantung di Nurse Station lantai 3-5.', 'category' => 'SOP Medis', 'published_at' => $now->copy()->subDays(3)],
            ['id' => 3, 'title' => 'Jadwal Jaga Dokter Spesialis & IGD Shift Malam Desember 2026', 'summary' => 'Daftar dinas jaga malam dan dokter konsulen on-call SMF Penyakit Dalam dan Anak telah disahkan.', 'category' => 'Jadwal Jaga', 'published_at' => $now->copy()->subDays(4)],
            ['id' => 4, 'title' => 'Protokol Kebersihan Tangan dan Pencegahan Infeksi (PPI)', 'summary' => 'Audit berkala kepatuhan 5 momen cuci tangan akan dilaksanakan serentak di seluruh ruang rawat inap.', 'category' => 'Pengumuman', 'published_at' => $now->copy()->subDays(8)],
        ];
        foreach ($announcements as $a) {
            DB::table('hospital_announcements')->updateOrInsert(['id' => $a['id']], array_merge($a, ['created_at' => $now, 'updated_at' => $now]));
        }
    }
}
