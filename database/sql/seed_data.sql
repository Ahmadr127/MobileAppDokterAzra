-- ============================================================================
-- DOKTERAZRA SEED DATA (Idempotent Test Data matching Mockups)
-- ============================================================================

-- 1. USERS SEED
-- Passwords all default to '$2y$12$e68d9w28m6YV.8p...': 'password123'
INSERT INTO users (id, name, email, username, password, role) VALUES
(1, 'dr. Andi Pratama, Sp.PD', 'andi.pratama@rsazra.co.id', '198504122010121001', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'doctor'),
(2, 'dr. Budi Santoso, Sp.PD', 'budi.santoso@rsazra.co.id', '198703152012121002', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'doctor'),
(3, 'dr. Citra Dewi, Sp.PD', 'citra.dewi@rsazra.co.id', '199008202015022003', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'doctor'),
(4, 'dr. Riko Kusuma, Sp.A', 'riko.kusuma@rsazra.co.id', '198211052008121004', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'doctor'),
(5, 'Siti Rahmawati, S.Psi (SDM)', 'sdm.approval@rsazra.co.id', 'sdm_azra', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'approver_l1'),
(6, 'dr. H. Hendra Wijaya, MARS (Direksi)', 'direksi@rsazra.co.id', 'direksi_azra', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'approver_l2'),
(7, 'Ahmad Fauzan, SE (Keuangan)', 'keuangan@rsazra.co.id', 'keuangan_azra', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'admin_keuangan'),
(8, 'Super Administrator RS Azra', 'admin.it@rsazra.co.id', 'superadmin', '$2y$12$DqXyWvJ9Q90GZ6BqO2vVne8xQjYv4eUjB2E69bKqE2K0C2qM1fB9O', 'super_admin')
ON CONFLICT (id) DO NOTHING;
SELECT setval('users_id_seq', (SELECT MAX(id) FROM users));

-- 2. DOCTORS SEED
INSERT INTO doctors (id, user_id, doctor_code, full_name, specialty, annual_leave_quota, is_active) VALUES
(1, 1, 'AZ-SP-PD01', 'dr. Andi Pratama, Sp.PD', 'Spesialis Penyakit Dalam', 9, TRUE),
(2, 2, 'AZ-SP-PD02', 'dr. Budi Santoso, Sp.PD', 'Spesialis Penyakit Dalam', 12, TRUE),
(3, 3, 'AZ-SP-PD03', 'dr. Citra Dewi, Sp.PD', 'Spesialis Penyakit Dalam', 10, TRUE),
(4, 4, 'AZ-SP-A01', 'dr. Riko Kusuma, Sp.A', 'Spesialis Anak', 12, TRUE)
ON CONFLICT (id) DO NOTHING;
SELECT setval('doctors_id_seq', (SELECT MAX(id) FROM doctors));

-- 3. DOCTOR_SETTINGS SEED
INSERT INTO doctor_settings (doctor_id, notifications_enabled, font_scale, reminder_lead_minutes, hide_jasmed_amount, reminder_sound_enabled) VALUES
(1, TRUE, 'normal', 30, FALSE, TRUE),
(2, TRUE, 'normal', 30, FALSE, TRUE),
(3, TRUE, 'large', 45, TRUE, TRUE),
(4, TRUE, 'normal', 15, FALSE, TRUE)
ON CONFLICT (doctor_id) DO NOTHING;

-- 4. PATIENTS SEED
INSERT INTO patients (id, medical_record_no, full_name, age_years, care_type, location_label, clinical_note) VALUES
(1, 'RM-2024-00129', 'Ahmad Fauzi', 42, 'Rawat Inap', 'Ruang Marwah 504 - Bed A', 'Diabetes Melitus Tipe 2 + Dislipidemia. Cek gula darah pagi.'),
(2, 'RM-0036-0923', 'Siti Nurhaliza', 35, 'Rawat Inap', 'Ruang Marwah 505 - Bed B', 'Dispepsia Sindrom + Dehidrasi Sedang.'),
(3, 'RM-0037-1102', 'Bambang Soeprapto', 58, 'Rawat Inap VIP', 'Ruang Shofa 201 - Bed VIP', 'Hipertensi Grade II + PJK Stabil.'),
(4, 'RM-0038-0412', 'Ratna Wulandari', 29, 'Poli Eksekutif', 'Poliklinik Penyakit Dalam', 'Kontrol rutin tiroid.'),
(5, 'RM-0039-0815', 'H. Dedi Suhendar', 54, 'Rawat Inap', 'Ruang Arafah 302 - Bed A', 'Post PCI Hari ke-2 + Hipertensi Stage 2. Observasi EKG & tanda vital berkala.')
ON CONFLICT (id) DO NOTHING;
SELECT setval('patients_id_seq', (SELECT MAX(id) FROM patients));

-- 5. PATIENT_VISITS SEED (dr. Andi Pratama)
INSERT INTO patient_visits (id, doctor_id, patient_id, visit_date, scheduled_at, visit_status, visited_at) VALUES
(1, 1, 1, CURRENT_DATE, CURRENT_DATE + TIME '09:30:00', 'belum_visit', NULL),
(2, 1, 2, CURRENT_DATE, CURRENT_DATE + TIME '10:15:00', 'belum_visit', NULL),
(3, 1, 3, CURRENT_DATE, CURRENT_DATE + TIME '11:00:00', 'sudah_visit', CURRENT_DATE + TIME '08:45:00'),
(4, 1, 4, CURRENT_DATE, CURRENT_DATE + TIME '13:30:00', 'belum_visit', NULL),
(5, 1, 5, CURRENT_DATE, CURRENT_DATE + TIME '14:15:00', 'belum_visit', NULL)
ON CONFLICT (id) DO NOTHING;
SELECT setval('patient_visits_id_seq', (SELECT MAX(id) FROM patient_visits));

-- 6. JASMED_ITEMS SEED
INSERT INTO jasmed_items (id, doctor_id, period_key, service_date, service_type, patient_label, amount, status, verified_at, disbursed_at) VALUES
(1, 1, TO_CHAR(CURRENT_DATE, 'YYYY-MM'), CURRENT_DATE - INTERVAL '2 days', 'Konsultasi Spesialis Poliklinik Reguler', 'Pasien RM-0035-0412', 190000.00, 'terverifikasi', CURRENT_TIMESTAMP - INTERVAL '1 day', NULL),
(2, 1, TO_CHAR(CURRENT_DATE, 'YYYY-MM'), CURRENT_DATE - INTERVAL '1 day', 'Visite Dokter Spesialis Rawat Inap', 'Ahmad Fauzi (Ruang Marwah)', 237500.00, 'pending', NULL, NULL),
(3, 1, TO_CHAR(CURRENT_DATE, 'YYYY-MM'), CURRENT_DATE - INTERVAL '5 days', 'Tindakan Endoskopi Diagnostik', 'Pasien VIP Shofa', 1950000.00, 'cair', CURRENT_TIMESTAMP - INTERVAL '4 days', CURRENT_TIMESTAMP - INTERVAL '2 days'),
(4, 1, TO_CHAR(CURRENT_DATE, 'YYYY-MM'), CURRENT_DATE - INTERVAL '6 days', 'Visite Dokter Spesialis Rawat Inap', 'Bambang S (Ruang Shofa)', 425000.00, 'cair', CURRENT_TIMESTAMP - INTERVAL '5 days', CURRENT_TIMESTAMP - INTERVAL '2 days')
ON CONFLICT (id) DO NOTHING;
SELECT setval('jasmed_items_id_seq', (SELECT MAX(id) FROM jasmed_items));

-- 7. LEAVE_REQUESTS SEED
INSERT INTO leave_requests (id, doctor_id, leave_reason_category, custom_leave_reason, start_date, end_date, duration_days, poli_replacement_doctor_id, igd_visite_replacement_doctor_id, status, approval_stage, level_1_approved_by, level_1_approved_at, level_2_approved_by, level_2_approved_at, reviewer_note) VALUES
(1, 1, 'seminar', 'Seminar Nasional Endokrinologi Klinis 2026', CURRENT_DATE + INTERVAL '7 days', CURRENT_DATE + INTERVAL '8 days', 2, 2, 3, 'pending', 'level_1_review', NULL, NULL, NULL, NULL, 'Menunggu verifikasi berkas oleh SDM'),
(2, 1, 'seminar', 'Pelatihan Penanganan Kritis ICU RS Kemenkes', CURRENT_DATE - INTERVAL '10 days', CURRENT_DATE - INTERVAL '8 days', 3, 2, 3, 'disetujui', 'completed', 5, CURRENT_TIMESTAMP - INTERVAL '12 days', 6, CURRENT_TIMESTAMP - INTERVAL '11 days', 'Disetujui lengkap oleh Komite Medik dan SDM RS Azra'),
(3, 1, 'liburan', 'Cuti Keluarga Tahunan', CURRENT_DATE - INTERVAL '40 days', CURRENT_DATE - INTERVAL '38 days', 3, 2, 3, 'ditolak', 'completed', 5, CURRENT_TIMESTAMP - INTERVAL '42 days', NULL, NULL, 'Jadwal bertepatan dengan akreditasi rumah sakit')
ON CONFLICT (id) DO NOTHING;
SELECT setval('leave_requests_id_seq', (SELECT MAX(id) FROM leave_requests));

-- 8. NOTIFICATIONS SEED
INSERT INTO notifications (id, doctor_id, category, title, body, is_read, created_at) VALUES
(1, 1, 'visit', 'Jadwal Visite Pasien: Ahmad Fauzi', 'Pasien Ruang Marwah 504 - Bed A memerlukan cek hasil lab GDS pagi ini.', FALSE, CURRENT_TIMESTAMP - INTERVAL '15 minutes'),
(2, 1, 'jasmed', 'Pencairan Jasa Medis Telah Masuk', 'Rekapitulasi jasa medis periode ini telah diverifikasi dan cair sebagian ke rekening RS.', FALSE, CURRENT_TIMESTAMP - INTERVAL '2 hours'),
(3, 1, 'cuti', 'Pengajuan Cuti Anda Disetujui', 'Pengajuan cuti seminar tgl 24-26 Nov telah disetujui lengkap oleh Komite Medik RS Azra.', TRUE, CURRENT_TIMESTAMP - INTERVAL '1 day'),
(4, 1, 'info_rs', 'Pemberlakuan Alur Pelayanan Pasien BPJS IGD', 'Mulai 25 Nov 2026, verifikasi rujukan BPJS dialihkan ke sistem bridging SIMRS.', TRUE, CURRENT_TIMESTAMP - INTERVAL '3 days')
ON CONFLICT (id) DO NOTHING;
SELECT setval('notifications_id_seq', (SELECT MAX(id) FROM notifications));

-- 9. HOSPITAL_ANNOUNCEMENTS SEED
INSERT INTO hospital_announcements (id, title, summary, category, published_at) VALUES
(1, 'Pemberlakuan Alur Pelayanan Pasien Rujukan BPJS di IGD', 'Mulai 25 Nov 2026, verifikasi rujukan rujukan BPJS dialihkan ke sistem bridging SIMRS terpadu di Gedung A.', 'Operasional', CURRENT_TIMESTAMP - INTERVAL '2 days'),
(2, 'Pelatihan Resusitasi Jantung Paru (BCLS) Tenaga Medis', 'Wajib diikuti oleh seluruh dokter umum dan perawat jaga shift malam pada hari Sabtu pekan ini.', 'Pendidikan', CURRENT_TIMESTAMP - INTERVAL '5 days'),
(3, 'Protokol Kebersihan Tangan dan Pencegahan Infeksi (PPI)', 'Audit berkala kepatuhan 5 momen cuci tangan akan dilaksanakan serentak di seluruh ruang rawat inap.', 'Kebijakan Medis', CURRENT_TIMESTAMP - INTERVAL '8 days')
ON CONFLICT (id) DO NOTHING;
SELECT setval('hospital_announcements_id_seq', (SELECT MAX(id) FROM hospital_announcements));
