@extends('tata-letak.dasbor')

@section('title', 'Manajemen Jadwal Pasien')
@section('page_title', 'Pengaturan Jadwal Visite Pasien RS Azra')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary (Dapat ditutup agar tidak memakan banyak layar) -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-700">Ringkasan Jadwal</span>
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total: {{ $totalCount }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Belum: {{ $pendingVisitCount }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Sudah: {{ $completedVisitCount }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_jadwal_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Jadwal Visite</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Seluruh jadwal terdaftar</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1">{{ $totalCount }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Seluruh jadwal visite terdaftar</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Belum Visite</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Menunggu kunjungan DPJP</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 sm:mt-1">{{ $pendingVisitCount }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Menunggu kunjungan dokter</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Sudah Visite</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Kunjungan telah selesai</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1">{{ $completedVisitCount }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Pemeriksaan visite selesai</p>
            </div>
        </div>
    </div>

    <!-- Form Tambah Jadwal Visite Baru -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <h3 class="font-bold text-sm text-slate-800">Tambah Jadwal Visite Pasien</h3>
            <a href="{{ route('dashboard.patients.master.index') }}" class="text-xs font-semibold text-azra-pine hover:underline">Kelola Data Pasien &rarr;</a>
        </div>
        <form action="{{ route('dashboard.patients.store') }}" method="POST" class="space-y-4"
            data-confirm="Apakah Anda yakin ingin menambahkan jadwal visite pasien ini?"
            data-confirm-title="Konfirmasi Tambah Jadwal Pasien"
            data-confirm-btn="Ya, Tambahkan"
            data-confirm-cancel="Tidak">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pasien</label>
                    <select name="patient_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                        @forelse($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->full_name }} ({{ $patient->location_label }})</option>
                        @empty
                            <option value="" disabled selected>Belum ada data pasien — tambah di form atas dulu</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Dokter Penanggung Jawab (DPJP)</label>
                    <select name="doctor_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}">{{ $doctor->full_name }} — {{ $doctor->specialty }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Visite</label>
                    <input type="date" name="visit_date" value="{{ date('Y-m-d') }}" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jam Jadwal (WIB)</label>
                    <input type="time" name="scheduled_time" value="09:00" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>
            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow cursor-pointer inline-flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Jadwal Pasien</span>
            </button>
        </form>
    </div>

    <!-- Tabel Jadwal Pasien -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Jadwal Visite Pasien</h3>
            <div class="flex space-x-2 overflow-x-auto pb-1 sm:pb-0">
                <a href="{{ route('dashboard.patients.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Semua</a>
                <a href="{{ route('dashboard.patients.index', ['status' => 'belum_visit']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ request('status') == 'belum_visit' ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Belum Visite</a>
                <a href="{{ route('dashboard.patients.index', ['status' => 'sudah_visit']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ request('status') == 'sudah_visit' ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Sudah Visite</a>
            </div>
        </div>

        <!-- Tampilan Kartu Ringkas untuk Mobile & Tablet (Tanpa Gulir Horizontal) -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($visits as $visit)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $visit->patient->full_name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500">{{ $visit->patient->medical_record_no ?? '-' }} • {{ $visit->patient->location_label ?? '-' }}</div>
                    </div>
                    @if($visit->isCompleted())
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-lg font-bold text-[10px] uppercase shrink-0">Sudah Visite</span>
                    @else
                        <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-lg font-bold text-[10px] uppercase shrink-0">Belum Visite</span>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 bg-slate-50 rounded-xl p-3 border border-slate-200/60 text-xs">
                    <div>
                        <span class="text-[11px] text-slate-400 block">Dokter DPJP</span>
                        <span class="font-semibold text-slate-700">{{ $visit->doctor->full_name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Tanggal & Jam</span>
                        <span class="font-semibold text-slate-800">{{ $visit->visit_date ? $visit->visit_date->translatedFormat('d M Y') : '-' }}</span>
                        <span class="text-azra-pine font-bold ml-1">{{ $visit->scheduled_at ? $visit->scheduled_at->format('H:i') . ' WIB' : '' }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button"
                        onclick="openEditVisitModal('{{ $visit->id }}', '{{ $visit->doctor_id }}', '{{ $visit->visit_date ? $visit->visit_date->format('Y-m-d') : date('Y-m-d') }}', '{{ $visit->scheduled_at ? $visit->scheduled_at->format('H:i') : '09:00' }}', '{{ $visit->visit_status }}')"
                        class="w-full py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs inline-flex items-center justify-center space-x-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Ubah</span>
                    </button>
                    <form action="{{ route('dashboard.patients.destroy', $visit->id) }}" method="POST"
                        data-confirm="Apakah Anda yakin ingin menghapus jadwal visite pasien {{ $visit->patient->full_name ?? 'ini' }}?"
                        data-confirm-title="Konfirmasi Hapus Jadwal"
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
            <div class="p-8 text-center text-slate-400 text-xs">Belum ada jadwal visite pasien.</div>
            @endforelse
        </div>

        <!-- Tampilan Tabel untuk Desktop -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Pasien & Ruang</th>
                        <th class="py-3.5 px-4">Dokter DPJP</th>
                        <th class="py-3.5 px-4">Tanggal & Jam</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($visits as $visit)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $visit->patient->full_name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $visit->patient->medical_record_no ?? '-' }} • {{ $visit->patient->location_label ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-700">{{ $visit->doctor->full_name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $visit->doctor->specialty ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="font-semibold text-slate-800">{{ $visit->visit_date ? $visit->visit_date->translatedFormat('d M Y') : '-' }}</div>
                            <div class="text-[11px] text-azra-pine font-bold">{{ $visit->scheduled_at ? $visit->scheduled_at->format('H:i') . ' WIB' : '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($visit->isCompleted())
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded font-bold text-[10px] uppercase">Sudah Visite</span>
                            @else
                                <span class="px-2.5 py-1 bg-amber-100 text-amber-800 rounded font-bold text-[10px] uppercase">Belum Visite</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button type="button"
                                    onclick="openEditVisitModal('{{ $visit->id }}', '{{ $visit->doctor_id }}', '{{ $visit->visit_date ? $visit->visit_date->format('Y-m-d') : date('Y-m-d') }}', '{{ $visit->scheduled_at ? $visit->scheduled_at->format('H:i') : '09:00' }}', '{{ $visit->visit_status }}')"
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Ubah</span>
                                </button>
                                <form action="{{ route('dashboard.patients.destroy', $visit->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus jadwal visite pasien {{ $visit->patient->full_name ?? 'ini' }}?"
                                    data-confirm-title="Konfirmasi Hapus Jadwal"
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
                        <td colspan="5" class="py-8 text-center text-slate-400">Belum ada jadwal visite pasien.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ubah Jadwal Visite -->
<div id="editVisitModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Ubah Jadwal Visite Pasien</h3>
        <p class="text-xs text-slate-500 mt-1">Sesuaikan dokter DPJP, tanggal, jam, atau status kunjungan.</p>

        <form id="editVisitForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menyimpan perubahan jadwal visite pasien ini?"
            data-confirm-title="Konfirmasi Ubah Jadwal"
            data-confirm-btn="Ya, Simpan"
            data-confirm-cancel="Tidak">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Dokter Penanggung Jawab (DPJP)</label>
                <select name="doctor_id" id="editVisitDoctorId" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    @foreach($doctors as $doctor)
                        <option value="{{ $doctor->id }}">{{ $doctor->full_name }} — {{ $doctor->specialty }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="visit_date" id="editVisitDate" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jam (WIB)</label>
                    <input type="time" name="scheduled_time" id="editVisitTime" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Visite</label>
                <select name="visit_status" id="editVisitStatus" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="belum_visit">Belum Visite</option>
                    <option value="sudah_visit">Sudah Visite</option>
                </select>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditVisitModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batal</span>
                </button>
                <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Simpan Jadwal</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_jadwal_stats_collapsed'));
    function openEditVisitModal(id, doctorId, visitDate, scheduledTime, status) {
        const form = document.getElementById('editVisitForm');
        form.action = `/dasbor/jadwal-pasien/${id}`;
        document.getElementById('editVisitDoctorId').value = doctorId;
        document.getElementById('editVisitDate').value = visitDate;
        document.getElementById('editVisitTime').value = scheduledTime;
        document.getElementById('editVisitStatus').value = status;
        document.getElementById('editVisitModal').classList.remove('hidden');
    }
    function closeEditVisitModal() {
        document.getElementById('editVisitModal').classList.add('hidden');
    }
</script>
@endsection
