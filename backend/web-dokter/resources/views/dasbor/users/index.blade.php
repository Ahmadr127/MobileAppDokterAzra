@extends('tata-letak.dasbor')

@section('title', 'Manajemen User')
@section('page_title', 'Manajemen Akun User & Penetapan Role')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-700">Ringkasan User</span>
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total User: {{ $totalUsers }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Profil Dokter: {{ $totalDoctors }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_users_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-2 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Akun User</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Seluruh peran</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1">{{ $totalUsers }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Admin, Manajer, Direktur, Dokter, & role tambahan</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Terhubung Profil Dokter</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Masuk tabel doctors</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1">{{ $totalDoctors }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Tersedia di Portal Dokter & pilihan dokter pengganti</p>
            </div>
        </div>
    </div>

    <!-- Form Buat User Baru -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-sm text-slate-800 mb-1">Buat Akun User Baru</h3>
        <p class="text-[11px] text-slate-500 mb-4">Jika role <strong>Dokter</strong> dicentang, kolom profil dokter akan muncul otomatis agar terhubung ke data dokter & pilihan dokter pengganti cuti.</p>

        <form action="{{ route('dashboard.users.store') }}" method="POST" class="space-y-4"
            data-confirm="Apakah Anda yakin ingin membuat akun user baru ini?"
            data-confirm-title="Konfirmasi Buat User"
            data-confirm-btn="Ya, Simpan User"
            data-confirm-cancel="Tidak">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ahmad Fauzan, SE"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username Masuk</label>
                    <input type="text" name="username" value="{{ old('username') }}" required placeholder="Contoh: keuangan_azra"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Surel (Email)</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="Contoh: keuangan@rsazra.co.id"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" minlength="6" required placeholder="Minimal 6 karakter"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Role (boleh lebih dari satu)</label>
                <div class="flex flex-wrap gap-2">
                    @foreach($roles as $role)
                    <label class="inline-flex items-center space-x-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 hover:border-azra-pine/50 cursor-pointer text-xs">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                            onchange="toggleCreateDoctorFields()"
                            class="create-user-role rounded border-slate-300 text-azra-pine focus:ring-azra-pine"
                            {{ in_array($role->id, (array) old('roles', [])) ? 'checked' : '' }}>
                        <span class="font-bold text-slate-700">{{ $role->display_name }}</span>
                        <span class="text-[10px] font-mono text-slate-400">({{ $role->name }})</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <!-- Profil Dokter Dinamis (muncul saat role doctor dipilih) -->
            <div id="createDoctorFields" class="hidden p-4 rounded-xl bg-azra-mint/50 border border-azra-pine/20 space-y-3">
                <div class="text-xs font-extrabold text-azra-pine uppercase tracking-wider">Profil Dokter (Wajib untuk Role Dokter)</div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Dokter</label>
                        <input type="text" id="createDoctorCode" name="doctor_code" value="{{ old('doctor_code') }}" placeholder="Contoh: AZ-SP-A02"
                            class="w-full bg-white border border-slate-200 rounded-xl p-2.5 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Spesialisasi</label>
                        <input type="text" id="createDoctorSpecialty" name="specialty" value="{{ old('specialty') }}" placeholder="Contoh: Spesialis Anak"
                            class="w-full bg-white border border-slate-200 rounded-xl p-2.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kuota Cuti Tahunan (Hari)</label>
                        <input type="number" name="annual_leave_quota" value="{{ old('annual_leave_quota', 12) }}" min="0" max="60"
                            class="w-full bg-white border border-slate-200 rounded-xl p-2.5 text-xs">
                    </div>
                </div>
            </div>

            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow cursor-pointer inline-flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span>Simpan User Baru</span>
            </button>
        </form>
    </div>

    <!-- Daftar User -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Akun User Terdaftar</h3>
        </div>

        <!-- Mobile / Tablet Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @foreach($users as $u)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-bold text-sm text-slate-800">{{ $u->name }}</div>
                        <div class="text-[11px] font-mono text-slate-500">{{ $u->username }} · {{ $u->email }}</div>
                    </div>
                    @if($u->id === Auth::id())
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">Anda</span>
                    @endif
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($u->roles as $r)
                        <span class="px-2 py-0.5 rounded-md bg-azra-mint text-azra-pine text-[10px] font-bold">{{ $r->display_name }}</span>
                    @endforeach
                </div>
                @if($u->doctor)
                    <div class="text-[11px] text-slate-600 bg-slate-50 rounded-lg px-2.5 py-1.5">
                        Dokter: <span class="font-mono font-bold">{{ $u->doctor->doctor_code }}</span> · {{ $u->doctor->specialty }} · Kuota {{ $u->doctor->annual_leave_quota }} hari
                    </div>
                @endif
                <div class="flex items-center gap-2 pt-1">
                    <button type="button"
                        onclick='openEditUserModal(@json($u->id), @json($u->name), @json($u->username), @json($u->email), @json($u->roles->pluck("id")->values()), @json($u->doctor?->doctor_code ?? ""), @json($u->doctor?->specialty ?? ""), @json($u->doctor?->annual_leave_quota ?? 12))'
                        class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs cursor-pointer transition">
                        Ubah
                    </button>
                    @if($u->id !== Auth::id())
                    <form action="{{ route('dashboard.users.destroy', $u->id) }}" method="POST" class="flex-1"
                        data-confirm="Hapus akun user {{ $u->name }}?"
                        data-confirm-title="Konfirmasi Hapus User"
                        data-confirm-btn="Ya, Hapus"
                        data-confirm-cancel="Tidak"
                        data-confirm-danger="true">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 px-3 border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer transition">
                            Hapus
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Nama & Email</th>
                        <th class="py-3.5 px-4">Username</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Profil Dokter</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                <span>{{ $u->name }}</span>
                                @if($u->id === Auth::id())
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase">Anda</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">{{ $u->username }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex flex-wrap gap-1">
                                @foreach($u->roles as $r)
                                    <span class="px-2 py-0.5 rounded-md bg-azra-mint text-azra-pine text-[10px] font-bold">{{ $r->display_name }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">
                            @if($u->doctor)
                                <div class="font-mono text-[11px] font-bold text-slate-700">{{ $u->doctor->doctor_code }}</div>
                                <div class="text-[11px] text-slate-500">{{ $u->doctor->specialty }} · Kuota {{ $u->doctor->annual_leave_quota }} hr</div>
                            @else
                                <span class="text-slate-400 italic text-[11px]">Non-dokter</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                    onclick='openEditUserModal(@json($u->id), @json($u->name), @json($u->username), @json($u->email), @json($u->roles->pluck("id")->values()), @json($u->doctor?->doctor_code ?? ""), @json($u->doctor?->specialty ?? ""), @json($u->doctor?->annual_leave_quota ?? 12))'
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] cursor-pointer transition">
                                    Ubah
                                </button>
                                @if($u->id !== Auth::id())
                                <form action="{{ route('dashboard.users.destroy', $u->id) }}" method="POST"
                                    data-confirm="Hapus akun user {{ $u->name }}?"
                                    data-confirm-title="Konfirmasi Hapus User"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-lg text-[11px] cursor-pointer transition">
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div id="editUserModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h3 class="font-bold text-sm text-slate-800">Ubah Akun User & Role</h3>
            <button type="button" onclick="closeEditUserModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form id="editUserForm" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" id="editUserName" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>
                    <input type="text" id="editUserUsername" name="username" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" id="editUserEmail" name="email" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Role Aktif</label>
                <div class="flex flex-wrap gap-2">
                    @foreach($roles as $role)
                    <label class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer text-xs">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                            onchange="toggleEditDoctorFields()"
                            class="edit-user-role rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                        <span class="font-bold text-slate-700">{{ $role->display_name }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div id="editDoctorFields" class="hidden p-3.5 rounded-xl bg-azra-mint/50 border border-azra-pine/20 space-y-3">
                <div class="text-xs font-extrabold text-azra-pine uppercase tracking-wider">Profil Dokter</div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Dokter</label>
                        <input type="text" id="editDoctorCode" name="doctor_code" class="w-full bg-white border border-slate-200 rounded-xl p-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Spesialisasi</label>
                        <input type="text" id="editDoctorSpecialty" name="specialty" class="w-full bg-white border border-slate-200 rounded-xl p-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kuota Cuti</label>
                        <input type="number" id="editDoctorQuota" name="annual_leave_quota" min="0" max="60" class="w-full bg-white border border-slate-200 rounded-xl p-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const DOCTOR_ROLE_ID = {{ (int) ($doctorRoleId ?? 0) }};

    function toggleCreateDoctorFields() {
        const checked = Array.from(document.querySelectorAll('.create-user-role:checked')).map((el) => Number(el.value));
        const isDoctor = DOCTOR_ROLE_ID > 0 && checked.includes(DOCTOR_ROLE_ID);
        document.getElementById('createDoctorFields').classList.toggle('hidden', !isDoctor);
        document.getElementById('createDoctorCode').required = isDoctor;
        document.getElementById('createDoctorSpecialty').required = isDoctor;
    }

    function toggleEditDoctorFields() {
        const checked = Array.from(document.querySelectorAll('.edit-user-role:checked')).map((el) => Number(el.value));
        const isDoctor = DOCTOR_ROLE_ID > 0 && checked.includes(DOCTOR_ROLE_ID);
        document.getElementById('editDoctorFields').classList.toggle('hidden', !isDoctor);
        document.getElementById('editDoctorCode').required = isDoctor;
        document.getElementById('editDoctorSpecialty').required = isDoctor;
    }

    function openEditUserModal(id, name, username, email, roleIds, doctorCode, specialty, quota) {
        const form = document.getElementById('editUserForm');
        form.action = `/dasbor/users/${id}`;
        document.getElementById('editUserName').value = name;
        document.getElementById('editUserUsername').value = username;
        document.getElementById('editUserEmail').value = email;
        document.getElementById('editDoctorCode').value = doctorCode;
        document.getElementById('editDoctorSpecialty').value = specialty;
        document.getElementById('editDoctorQuota').value = quota;

        const idSet = new Set(roleIds.map(Number));
        document.querySelectorAll('.edit-user-role').forEach((cb) => {
            cb.checked = idSet.has(Number(cb.value));
        });

        toggleEditDoctorFields();
        document.getElementById('editUserModal').classList.remove('hidden');
    }

    function closeEditUserModal() {
        document.getElementById('editUserModal').classList.add('hidden');
    }

    toggleCreateDoctorFields();
</script>
@endsection
