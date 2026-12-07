@props([
    'formAction',
    'user' => null,
    'selectedRoles' => [],
    'doctorRoleSlug' => 'doctor',
])

@php
    $isEdit = $user !== null;
    $doctor = $user?->doctor;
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

    <!-- Bagian 1: Identitas Akun -->
    <div class="p-5 sm:p-6 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Identitas Akun User</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Kredensial login yang digunakan di Portal Dokter maupun Web Dashboard.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="userName" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input id="userName" type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
                    placeholder="Contoh: Ahmad Fauzan, SE"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="userUsername" class="block text-xs font-bold text-slate-700 mb-1.5">Username Masuk <span class="text-rose-500">*</span></label>
                <input id="userUsername" type="text" name="username" value="{{ old('username', $user->username ?? '') }}" required
                    placeholder="Contoh: keuangan_azra"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs font-mono transition">
            </div>
            <div>
                <label for="userEmail" class="block text-xs font-bold text-slate-700 mb-1.5">Surel (Email) <span class="text-rose-500">*</span></label>
                <input id="userEmail" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required
                    placeholder="Contoh: keuangan@rsazra.co.id"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="userPassword" class="block text-xs font-bold text-slate-700 mb-1.5">
                    {{ $isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi Awal' }}
                    @if(!$isEdit)<span class="text-rose-500">*</span>@endif
                </label>
                <input id="userPassword" type="password" name="password" minlength="6" {{ $isEdit ? '' : 'required' }}
                    placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 6 karakter' }}"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
        </div>
    </div>

    <!-- Bagian 2: Penetapan Role (Lazy-Load & Debounced Dropdown) -->
    <div class="p-5 sm:p-6 space-y-3">
        <div>
            <label class="block text-sm font-bold text-slate-800">Penetapan Role <span class="text-rose-500">*</span></label>
            <p class="text-[11px] text-slate-500 mt-0.5">Bisa memilih lebih dari satu role. Jika role <strong>Dokter</strong> dipilih, kolom profil dokter akan muncul otomatis.</p>
        </div>

        <x-forms.role-selector
            id="userFormRoleSelector"
            :selected-roles="$selectedRoles"
            on-change-callback="handleUserRoleSelectionChange"
        />
    </div>

    <!-- Bagian 3: Profil Dokter (Dinamis saat Role Dokter Dipilih) -->
    <div id="userDoctorFieldsSection" class="hidden p-5 sm:p-6 bg-azra-mint/25 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-azra-pine">Profil Klinis Dokter</h2>
            <p class="text-[11px] text-slate-600 mt-0.5">Wajib diisi agar akun terhubung ke Portal Dokter dan pilihan dokter pengganti cuti.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="userDoctorCode" class="block text-xs font-bold text-slate-700 mb-1.5">Kode Dokter <span class="text-rose-500">*</span></label>
                <input id="userDoctorCode" type="text" name="doctor_code"
                    value="{{ old('doctor_code', $doctor->doctor_code ?? '') }}"
                    placeholder="Contoh: AZ-SP-A02"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs font-mono transition">
            </div>
            <div>
                <label for="userDoctorSpecialty" class="block text-xs font-bold text-slate-700 mb-1.5">Spesialisasi <span class="text-rose-500">*</span></label>
                <input id="userDoctorSpecialty" type="text" name="specialty"
                    value="{{ old('specialty', $doctor->specialty ?? '') }}"
                    placeholder="Contoh: Spesialis Anak"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="userDoctorQuota" class="block text-xs font-bold text-slate-700 mb-1.5">Kuota Cuti Tahunan (Hari)</label>
                <input id="userDoctorQuota" type="number" name="annual_leave_quota" min="0" max="60"
                    value="{{ old('annual_leave_quota', $doctor->annual_leave_quota ?? 12) }}"
                    class="w-full bg-white border border-slate-200 focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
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
        <button type="submit"
            class="px-5 py-2.5 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs shadow-xs cursor-pointer transition inline-flex items-center space-x-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan User Baru' }}</span>
        </button>
    </div>
</form>

<script>
    window.handleUserRoleSelectionChange = function (selectedRoles) {
        const doctorSlug = @json($doctorRoleSlug);
        const hasDoctor = Array.isArray(selectedRoles) && selectedRoles.some((r) => r.name === doctorSlug);
        const section = document.getElementById('userDoctorFieldsSection');
        const codeInput = document.getElementById('userDoctorCode');
        const specInput = document.getElementById('userDoctorSpecialty');

        if (!section) return;
        section.classList.toggle('hidden', !hasDoctor);
        if (codeInput) codeInput.required = hasDoctor;
        if (specInput) specInput.required = hasDoctor;
    };
</script>
