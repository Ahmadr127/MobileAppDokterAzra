@extends('tata-letak.dasbor')

@section('title', 'Data Dokter')
@section('page_title', 'Manajemen Akun & Profil Dokter RS Azra')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary (Dapat ditutup agar tidak memakan banyak layar) -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-700">Ringkasan Dokter</span>
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total: {{ $totalDoctors }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Aktif: {{ $activeDoctors }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_dokter_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-2 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Dokter Terdaftar</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Seluruh akun dokter</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1">{{ $totalDoctors }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Seluruh dokter di ekosistem DokterAzra</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Dokter Aktif</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Dapat dipilih sebagai pengganti</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1">{{ $activeDoctors }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Aktif untuk visite & dokter pengganti cuti</p>
            </div>
        </div>
    </div>

    <!-- Form Tambah Dokter Baru -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-sm text-slate-800 mb-4">Daftarkan Akun Dokter Baru</h3>
        <form action="{{ route('dashboard.doctors.store') }}" method="POST" class="space-y-4"
            data-confirm="Apakah Anda yakin ingin mendaftarkan akun dokter baru ini?"
            data-confirm-title="Konfirmasi Tambah Dokter"
            data-confirm-btn="Ya, Daftarkan"
            data-confirm-cancel="Tidak">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                    <input type="text" name="full_name" required placeholder="Contoh: dr. Rina Kusuma, Sp.A"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Spesialisasi</label>
                    <input type="text" name="specialty" required placeholder="Contoh: Spesialis Anak"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Dokter</label>
                    <input type="text" name="doctor_code" required placeholder="Contoh: DR-002"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username Masuk</label>
                    <input type="text" name="username" required placeholder="Contoh: dr_rina"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Surel (Email)</label>
                    <input type="email" name="email" required placeholder="Contoh: rina@rsazra.co.id"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" minlength="6" required placeholder="Minimal 6 karakter"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>
            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow cursor-pointer inline-flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span>Daftarkan Dokter</span>
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Dokter -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Akun Dokter Terdaftar</h3>
        </div>
        <!-- Tampilan Kartu Ringkas untuk Mobile & Tablet (Tanpa Gulir Horizontal) -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($doctors as $doc)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $doc->full_name }}</div>
                        <div class="text-[11px] text-azra-pine font-mono font-semibold">{{ $doc->doctor_code }} • {{ $doc->specialty }}</div>
                    </div>
                    @if($doc->is_active)
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-lg font-bold text-[10px] uppercase shrink-0">Aktif</span>
                    @else
                        <span class="px-2 py-0.5 bg-slate-200 text-slate-700 rounded-lg font-bold text-[10px] uppercase shrink-0">Nonaktif</span>
                    @endif
                </div>

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60 text-xs space-y-0.5">
                    <div><span class="text-slate-400">Username:</span> <span class="font-mono font-bold text-slate-700">{{ $doc->user->username ?? '-' }}</span></div>
                    <div><span class="text-slate-400">Surel:</span> <span class="text-slate-600">{{ $doc->user->email ?? '-' }}</span></div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button"
                        onclick="openEditDoctorModal('{{ $doc->id }}', {{ json_encode($doc->full_name) }}, {{ json_encode($doc->specialty) }}, '{{ $doc->is_active ? '1' : '0' }}')"
                        class="w-full py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs inline-flex items-center justify-center space-x-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Ubah</span>
                    </button>
                    <form action="{{ route('dashboard.doctors.destroy', $doc->id) }}" method="POST"
                        data-confirm="Apakah Anda yakin ingin menghapus akun dokter {{ $doc->full_name }}?"
                        data-confirm-title="Konfirmasi Hapus Dokter"
                        data-confirm-btn="Ya, Hapus"
                        data-confirm-cancel="Tidak"
                        data-confirm-danger="true">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 px-3 border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs inline-flex items-center justify-center space-x-1.5 cursor-pointer transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-xs">Belum ada data dokter terdaftar.</div>
            @endforelse
        </div>

        <!-- Tampilan Tabel untuk Desktop -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Kode & Nama Dokter</th>
                        <th class="py-3.5 px-4">Spesialisasi</th>
                        <th class="py-3.5 px-4">Username & Surel</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($doctors as $doc)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $doc->full_name }}</div>
                            <div class="text-[11px] text-azra-pine font-mono font-semibold">{{ $doc->doctor_code }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $doc->specialty }}</td>
                        <td class="py-3.5 px-4">
                            <div class="font-mono font-bold text-slate-800">{{ $doc->user->username ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $doc->user->email ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($doc->is_active)
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded font-bold text-[10px] uppercase">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 bg-slate-200 text-slate-700 rounded font-bold text-[10px] uppercase">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button type="button"
                                    onclick="openEditDoctorModal('{{ $doc->id }}', {{ json_encode($doc->full_name) }}, {{ json_encode($doc->specialty) }}, '{{ $doc->is_active ? '1' : '0' }}')"
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Ubah</span>
                                </button>
                                <form action="{{ route('dashboard.doctors.destroy', $doc->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus akun dokter {{ $doc->full_name }}?"
                                    data-confirm-title="Konfirmasi Hapus Dokter"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-400">Belum ada data dokter terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ubah Dokter -->
<div id="editDoctorModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Ubah Data Dokter</h3>
        <p class="text-xs text-slate-500 mt-1">Perbarui profil dokter atau atur ulang kata sandi.</p>

        <form id="editDoctorForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menyimpan perubahan data dokter ini?"
            data-confirm-title="Konfirmasi Ubah Dokter"
            data-confirm-btn="Ya, Simpan"
            data-confirm-cancel="Tidak">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                <input type="text" name="full_name" id="editDoctorName" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Spesialisasi</label>
                <input type="text" name="specialty" id="editDoctorSpecialty" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Dokter</label>
                <select name="is_active" id="editDoctorActive" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditDoctorModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batal</span>
                </button>
                <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_dokter_stats_collapsed'));
    function openEditDoctorModal(id, name, specialty, isActive) {
        const form = document.getElementById('editDoctorForm');
        form.action = `/dasbor/dokter/${id}`;
        document.getElementById('editDoctorName').value = name;
        document.getElementById('editDoctorSpecialty').value = specialty;
        document.getElementById('editDoctorActive').value = isActive;
        document.getElementById('editDoctorModal').classList.remove('hidden');
    }
    function closeEditDoctorModal() {
        document.getElementById('editDoctorModal').classList.add('hidden');
    }
</script>
@endsection
