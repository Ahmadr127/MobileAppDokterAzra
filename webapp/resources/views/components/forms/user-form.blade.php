@props([
    'formAction',
    'user' => null,
    'selectedRoles' => [],
    'doctorRoleSlug' => 'doctor',
    'ksmOptions' => [],
])

@php
    $isEdit = $user !== null;
    $doctor = $user?->doctor;
    $initialHasRole = $isEdit || !empty($selectedRoles);
    $selectedKsm = old('ksm_name', $doctor?->ksm_name ?: $doctor?->specialty ?: '');
    $allKsmOptions = collect($ksmOptions)->filter()->values();
    if ($selectedKsm !== '' && !$allKsmOptions->contains($selectedKsm)) {
        $allKsmOptions->push($selectedKsm);
    }
@endphp

<x-forms.validation-errors />

<form action="{{ $formAction }}" method="POST" class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-200"
    data-confirm="{{ $isEdit ? 'Apakah Anda yakin ingin menyimpan perubahan data user ini?' : 'Apakah Anda yakin ingin membuat akun user baru ini?' }}"
    data-confirm-title="{{ $isEdit ? 'Konfirmasi Ubah User' : 'Konfirmasi Buat User' }}"
    data-confirm-btn="{{ $isEdit ? 'Ya, Simpan Perubahan' : 'Ya, Simpan User' }}"
    data-confirm-cancel="Tidak">
    @csrf
    @if($isEdit)
        @method('PATCH')
    @endif

    <!-- Bagian 1: Penetapan Role (Wajib dipilih pertama, hanya 1 role) -->
    <div class="p-5 sm:p-6 space-y-3">
        <div>
            <label class="block text-sm font-bold text-slate-800">1. Penetapan Role <span class="text-rose-500">*</span></label>
            <p class="text-[11px] text-slate-500 mt-0.5">Pilih satu role terlebih dahulu. Setelah role dipilih, formulir identitas akun akan terbuka.</p>
        </div>

        <x-forms.role-selector
            id="userFormRoleSelector"
            :selected-roles="$selectedRoles"
            :multiple="false"
            on-change-callback="handleUserRoleSelectionChange"
        />
    </div>

    <!-- Bagian 2: Identitas Akun -->
    <div id="userIdentitySection" class="p-5 sm:p-6 space-y-4 transition-opacity {{ $initialHasRole ? '' : 'opacity-50' }}">
        <div>
            <h2 class="text-sm font-bold text-slate-800">2. Identitas Akun User</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Kredensial login yang digunakan di Portal Dokter maupun Web Dashboard.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="userName" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input id="userName" type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required {{ $initialHasRole ? '' : 'disabled' }}
                    placeholder="Contoh: Ahmad Fauzan, SE"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
            </div>
            <div>
                <label for="userUsername" class="block text-xs font-bold text-slate-700 mb-1.5">Username Masuk <span class="text-rose-500">*</span></label>
                <input id="userUsername" type="text" name="username" value="{{ old('username', $user->username ?? '') }}" required {{ $initialHasRole ? '' : 'disabled' }}
                    placeholder="Contoh: keuangan_azra"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs font-mono disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
            </div>
            <div>
                <label for="userEmail" class="block text-xs font-bold text-slate-700 mb-1.5">Surel (Email) <span class="text-rose-500">*</span></label>
                <input id="userEmail" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required {{ $initialHasRole ? '' : 'disabled' }}
                    placeholder="Contoh: keuangan@rsazra.co.id"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
            </div>
            <div>
                <label for="userNik" class="block text-xs font-bold text-slate-700 mb-1.5">NIK <span class="text-rose-500">*</span></label>
                <input id="userNik" type="text" name="nik" maxlength="32" value="{{ old('nik', $user->nik ?? '') }}" required {{ $initialHasRole ? '' : 'disabled' }}
                    placeholder="Contoh: 3201010101010001"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs font-mono disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
            </div>
            <div>
                <label for="userPassword" class="block text-xs font-bold text-slate-700 mb-1.5">
                    {{ $isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Awal' }}
                    @if(!$isEdit)<span class="text-rose-500">*</span>@endif
                </label>
                <div class="relative">
                    <input id="userPassword" type="password" name="password" minlength="6" {{ $isEdit ? '' : 'required' }} {{ $initialHasRole ? '' : 'disabled' }}
                        placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 6 karakter (saran: rsazra)' }}"
                        class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl pl-3 pr-10 py-2.5 text-xs disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
                    <button type="button" id="toggleUserPasswordBtn" {{ $initialHasRole ? '' : 'disabled' }}
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        title="Tampilkan / sembunyikan kata sandi"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-slate-400 hover:text-azra-pine disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition">
                        <svg id="userPasswordEyeOpen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg id="userPasswordEyeClosed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                    </button>
                </div>
                @if(!$isEdit)
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">Saran sandi awal: <strong class="font-mono text-slate-700">rsazra</strong></span>
                        <button type="button" id="suggestDefaultPasswordBtn" {{ $initialHasRole ? '' : 'disabled' }}
                            class="px-2.5 py-1 rounded-lg bg-azra-mint text-azra-pine hover:bg-azra-pine hover:text-white font-bold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition">
                            Gunakan "rsazra"
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bagian 3: Profil Dokter (Dinamis saat Role Dokter / Ketua KSM Dipilih) -->
    <div id="userDoctorFieldsSection" class="hidden p-5 sm:p-6 bg-azra-mint/25 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-azra-pine">3. Profil Klinis Dokter</h2>
            <p class="text-[11px] text-slate-600 mt-0.5">Wajib diisi agar akun terhubung ke Portal Dokter dan pilihan dokter pengganti cuti.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="userDoctorCode" class="block text-xs font-bold text-slate-700 mb-1.5">Kode Dokter <span class="text-rose-500">*</span></label>
                <input id="userDoctorCode" type="text" name="doctor_code"
                    value="{{ old('doctor_code', $doctor->doctor_code ?? '') }}"
                    placeholder="Contoh: AZ-SP-A02"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs font-mono transition">
            </div>
            <div>
                <label for="userDoctorKsm" class="block text-xs font-bold text-slate-700 mb-1.5">KSM <span class="text-rose-500">*</span></label>
                <select id="userDoctorKsm" name="ksm_name"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
                    <option value="">- Pilih KSM Terdaftar -</option>
                    @foreach($allKsmOptions as $ksm)
                        <option value="{{ $ksm }}" {{ $selectedKsm === $ksm ? 'selected' : '' }}>{{ $ksm }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="userDoctorActive" class="block text-xs font-bold text-slate-700 mb-1.5">Status Dokter</label>
                <select id="userDoctorActive" name="is_active"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
                    @php($doctorActive = (string) old('is_active', ($doctor->is_active ?? true) ? '1' : '0'))
                    <option value="1" {{ $doctorActive === '1' ? 'selected' : '' }}>Aktif (Pengganti & Visite)</option>
                    <option value="0" {{ $doctorActive === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Footer Aksi -->
    <div class="px-5 sm:px-6 py-4 bg-slate-50/70 flex flex-wrap items-center justify-end gap-2">
        <a href="{{ route('dashboard.users.index') }}"
            class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
            Batal
        </a>
        <button type="submit" id="userFormSubmitBtn" {{ $initialHasRole ? '' : 'disabled' }}
            class="px-5 py-2.5 rounded-xl bg-[#007774] hover:bg-[#094745] text-white font-bold text-xs shadow-xs disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed cursor-pointer transition inline-flex items-center space-x-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan User Baru' }}</span>
        </button>
    </div>
</form>

<script>
    window.handleUserRoleSelectionChange = function (selectedRoles) {
        const isEdit = @json($isEdit);
        const doctorSlug = @json($doctorRoleSlug);
        const hasAnyRole = Array.isArray(selectedRoles) && selectedRoles.length > 0;
        const hasDoctor = Array.isArray(selectedRoles) && selectedRoles.some((r) => r.name === doctorSlug || r.name === 'ketua_ksm');

        const identitySection = document.getElementById('userIdentitySection');
        const togglePasswordBtn = document.getElementById('toggleUserPasswordBtn');
        const suggestPasswordBtn = document.getElementById('suggestDefaultPasswordBtn');
        const submitBtn = document.getElementById('userFormSubmitBtn');

        if (!isEdit && identitySection) {
            identitySection.classList.toggle('opacity-50', !hasAnyRole);
            ['userName', 'userUsername', 'userEmail', 'userNik', 'userPassword'].forEach((fieldId) => {
                const el = document.getElementById(fieldId);
                if (el) el.disabled = !hasAnyRole;
            });
            if (togglePasswordBtn) togglePasswordBtn.disabled = !hasAnyRole;
            if (suggestPasswordBtn) suggestPasswordBtn.disabled = !hasAnyRole;
            if (submitBtn) submitBtn.disabled = !hasAnyRole;
        }

        const section = document.getElementById('userDoctorFieldsSection');
        const codeInput = document.getElementById('userDoctorCode');
        const ksmSelect = document.getElementById('userDoctorKsm');

        if (!section) return;
        section.classList.toggle('hidden', !hasDoctor);
        if (codeInput) codeInput.required = hasDoctor;
        if (ksmSelect) ksmSelect.required = hasDoctor;
    };

    (function () {
        const passwordInput = document.getElementById('userPassword');
        const toggleBtn = document.getElementById('toggleUserPasswordBtn');
        const suggestBtn = document.getElementById('suggestDefaultPasswordBtn');
        const eyeOpen = document.getElementById('userPasswordEyeOpen');
        const eyeClosed = document.getElementById('userPasswordEyeClosed');
        if (!passwordInput || !toggleBtn) return;

        toggleBtn.addEventListener('click', function () {
            if (toggleBtn.disabled) return;
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            eyeOpen?.classList.toggle('hidden', isHidden);
            eyeClosed?.classList.toggle('hidden', !isHidden);
        });

        suggestBtn?.addEventListener('click', function () {
            if (suggestBtn.disabled) return;
            passwordInput.value = 'rsazra';
            passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
    })();
</script>
