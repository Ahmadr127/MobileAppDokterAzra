-- ============================================================================
-- DOKTERAZRA POSTGRESQL SCHEMA (11 TABLES)
-- Single Source of Truth for RS Azra Ecosystem
-- ============================================================================

-- 1. USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL CHECK (role IN ('doctor', 'approver_l1', 'admin_sdm', 'approver_l2', 'manajemen_rs', 'admin_keuangan', 'super_admin')),
    remember_token VARCHAR(100),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 2. DOCTORS TABLE
CREATE TABLE IF NOT EXISTS doctors (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    doctor_code VARCHAR(30) UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    annual_leave_quota INT NOT NULL DEFAULT 12,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 3. DOCTOR_SETTINGS TABLE
CREATE TABLE IF NOT EXISTS doctor_settings (
    id BIGSERIAL PRIMARY KEY,
    doctor_id BIGINT UNIQUE NOT NULL REFERENCES doctors(id) ON DELETE CASCADE,
    notifications_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    font_scale VARCHAR(20) NOT NULL DEFAULT 'normal' CHECK (font_scale IN ('normal', 'large', 'extra_large')),
    reminder_lead_minutes INT NOT NULL DEFAULT 30 CHECK (reminder_lead_minutes IN (15, 30, 45, 60)),
    hide_jasmed_amount BOOLEAN NOT NULL DEFAULT FALSE,
    reminder_sound_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 4. PATIENTS TABLE
CREATE TABLE IF NOT EXISTS patients (
    id BIGSERIAL PRIMARY KEY,
    medical_record_no VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    age_years INT NOT NULL,
    care_type VARCHAR(50) NOT NULL,
    location_label VARCHAR(100) NOT NULL,
    clinical_note TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 5. PATIENT_VISITS TABLE
CREATE TABLE IF NOT EXISTS patient_visits (
    id BIGSERIAL PRIMARY KEY,
    doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE RESTRICT,
    patient_id BIGINT NOT NULL REFERENCES patients(id) ON DELETE RESTRICT,
    visit_date DATE NOT NULL,
    scheduled_at TIMESTAMP WITH TIME ZONE NOT NULL,
    visit_status VARCHAR(30) NOT NULL DEFAULT 'belum_visit' CHECK (visit_status IN ('belum_visit', 'sudah_visit')),
    visited_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_visit_status_visited_at CHECK (
        (visit_status = 'belum_visit' AND visited_at IS NULL) OR
        (visit_status = 'sudah_visit' AND visited_at IS NOT NULL)
    )
);
CREATE INDEX IF NOT EXISTS idx_visits_doctor_date_status ON patient_visits (doctor_id, visit_date, visit_status);

-- 6. JASMED_ITEMS TABLE
CREATE TABLE IF NOT EXISTS jasmed_items (
    id BIGSERIAL PRIMARY KEY,
    doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE RESTRICT,
    period_key VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    service_date DATE NOT NULL,
    service_type VARCHAR(100) NOT NULL,
    patient_label VARCHAR(150) NOT NULL,
    amount NUMERIC(14,2) NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'terverifikasi', 'cair')),
    verified_at TIMESTAMP WITH TIME ZONE,
    disbursed_at TIMESTAMP WITH TIME ZONE,
    synced_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_jasmed_doctor_period ON jasmed_items (doctor_id, period_key, status);

-- 7. LEAVE_REQUESTS TABLE
CREATE TABLE IF NOT EXISTS leave_requests (
    id BIGSERIAL PRIMARY KEY,
    doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE RESTRICT,
    leave_reason_category VARCHAR(50) NOT NULL CHECK (leave_reason_category IN ('ibadah', 'liburan', 'seminar', 'keluarga', 'sakit', 'pendidikan', 'lainnya')),
    custom_leave_reason TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    duration_days INT NOT NULL,
    poli_replacement_doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE RESTRICT,
    igd_visite_replacement_doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE RESTRICT,
    status VARCHAR(30) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'disetujui', 'ditolak')),
    approval_stage VARCHAR(30) NOT NULL DEFAULT 'level_1_review' CHECK (approval_stage IN ('level_1_review', 'level_2_review', 'completed')),
    level_1_approved_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    level_1_approved_at TIMESTAMP WITH TIME ZONE,
    level_2_approved_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    level_2_approved_at TIMESTAMP WITH TIME ZONE,
    reviewer_note TEXT,
    submitted_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_leave_dates CHECK (end_date >= start_date AND duration_days > 0),
    CONSTRAINT chk_replacement_not_self CHECK (
        poli_replacement_doctor_id <> doctor_id AND
        igd_visite_replacement_doctor_id <> doctor_id
    )
);
CREATE INDEX IF NOT EXISTS idx_leaves_doctor_status_stage ON leave_requests (doctor_id, status, approval_stage);

-- 8. LEAVE_ATTACHMENTS TABLE
CREATE TABLE IF NOT EXISTS leave_attachments (
    id BIGSERIAL PRIMARY KEY,
    leave_request_id BIGINT NOT NULL REFERENCES leave_requests(id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    storage_key VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size_bytes BIGINT NOT NULL,
    uploaded_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 9. NOTIFICATIONS TABLE
CREATE TABLE IF NOT EXISTS notifications (
    id BIGSERIAL PRIMARY KEY,
    doctor_id BIGINT NOT NULL REFERENCES doctors(id) ON DELETE CASCADE,
    category VARCHAR(50) NOT NULL CHECK (category IN ('visit', 'jasmed', 'cuti', 'info_rs')),
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_notifications_doctor_read ON notifications (doctor_id, is_read, created_at);

-- 10. HOSPITAL_ANNOUNCEMENTS TABLE
CREATE TABLE IF NOT EXISTS hospital_announcements (
    id BIGSERIAL PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    summary TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    published_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 11. AUDIT_LOGS TABLE
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGSERIAL PRIMARY KEY,
    actor_user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(100) NOT NULL,
    target_id BIGINT NOT NULL,
    old_values JSONB,
    new_values JSONB,
    ip_address VARCHAR(45),
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);
