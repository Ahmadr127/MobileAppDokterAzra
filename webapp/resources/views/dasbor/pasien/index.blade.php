@extends('tata-letak.dasbor')

@section('title', 'Data Pasien')
@section('page_title', 'Manajemen Data Master Pasien RS Azra')

@section('content')
@php
    $canCreate = Auth::user()?->hasPermission(\App\Enums\PermissionName::PatientCreate) ?? false;
    $canEdit = Auth::user()?->hasPermission(\App\Enums\PermissionName::PatientEdit) ?? false;
    $canDelete = Auth::user()?->hasPermission(\App\Enums\PermissionName::PatientDelete) ?? false;
@endphp

<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total: {{ $totalPatients }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">Rawat Inap: {{ $inpatientCount }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">IGD/Poli: {{ $outpatientCount }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_pasien_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pasien</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Seluruh data master pasien</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1 tabular-nums">{{ $totalPatients }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Seluruh data master pasien</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Rawat Inap</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Pasien rawat inap</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-sky-600 sm:mt-1 tabular-nums">{{ $inpatientCount }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Pasien perawatan rawat inap</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">IGD & Rawat Jalan</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Pasien IGD dan poli</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 sm:mt-1 tabular-nums">{{ $outpatientCount }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Pasien IGD & rawat jalan</p>
            </div>
        </div>
    </div>

    <x-forms.validation-errors />

    <!-- Tabel Daftar Data Master Pasien (Bersih, Form Tambah & Edit di Modal) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-slate-50/50">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Daftar Pasien Terdaftar</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Kelola data pasien untuk kebutuhan penjadwalan visite dokter.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <x-dashboard.live-search
                    :action="route('dashboard.patients.master.index')"
                    :search="$search ?? ''"
                    placeholder="Cari nama pasien (min. 2 huruf)..."
                    container-id="patientsMasterListContainer"
                    prefix="patientMasterSearch" />
                @if($canCreate)
                    <button type="button" onclick="openCreatePatientModal()"
                        class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs cursor-pointer inline-flex items-center space-x-1.5 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Pasien</span>
                    </button>
                @endif
            </div>
        </div>

        <div id="patientsMasterListContainer" class="transition-opacity duration-150 max-h-[65vh] overflow-y-auto">
        <!-- Mobile / Tablet Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($patients as $patient)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $patient->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $patient->medical_record_no }} • {{ $patient->age_years }} Tahun</div>
                    </div>
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded-lg font-semibold text-[10px] shrink-0">{{ $patient->care_type }}</span>
                </div>

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60 text-xs space-y-1">
                    <div><span class="text-slate-400">Ruangan:</span> <span class="font-semibold text-slate-700">{{ $patient->location_label }}</span></div>
                    <div><span class="text-slate-400">Catatan:</span> <span class="text-slate-600">{{ $patient->clinical_note ?: '-' }}</span></div>
                </div>

                @if($canEdit || $canDelete)
                <div class="flex items-center gap-2">
                    @if($canEdit)
                    <button type="button"
                        onclick="openEditPatientModal(this)"
                        data-id="{{ $patient->id }}"
                        data-rm="{{ $patient->medical_record_no }}"
                        data-name="{{ $patient->full_name }}"
                        data-age="{{ $patient->age_years }}"
                        data-care-type="{{ $patient->care_type }}"
                        data-location="{{ $patient->location_label }}"
                        data-note="{{ $patient->clinical_note }}"
                        class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs cursor-pointer transition">
                        Ubah
                    </button>
                    @endif
                    @if($canDelete)
                    <form action="{{ route('dashboard.patients.master.destroy', $patient->id) }}" method="POST" class="flex-1"
                        data-confirm="Apakah Anda yakin ingin menghapus data pasien {{ $patient->full_name }} beserta seluruh jadwal visitenya?"
                        data-confirm-title="Konfirmasi Hapus Data Pasien"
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
                @endif
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-xs">Belum ada data pasien terdaftar.</div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">No. RM & Nama Pasien</th>
                        <th class="py-3.5 px-4">Perawatan & Ruang</th>
                        <th class="py-3.5 px-4">Catatan Klinis</th>
                        @if($canEdit || $canDelete)
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($patients as $patient)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $patient->full_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $patient->medical_record_no }} • {{ $patient->age_years }} Tahun</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-block px-2 py-0.5 bg-slate-100 text-slate-700 rounded font-semibold text-[10px] mb-1">{{ $patient->care_type }}</span>
                            <div class="text-[11px] text-slate-600 font-medium">{{ $patient->location_label }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 max-w-xs">{{ $patient->clinical_note ?: '-' }}</td>
                        @if($canEdit || $canDelete)
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                @if($canEdit)
                                <button type="button"
                                    onclick="openEditPatientModal(this)"
                                    data-id="{{ $patient->id }}"
                                    data-rm="{{ $patient->medical_record_no }}"
                                    data-name="{{ $patient->full_name }}"
                                    data-age="{{ $patient->age_years }}"
                                    data-care-type="{{ $patient->care_type }}"
                                    data-location="{{ $patient->location_label }}"
                                    data-note="{{ $patient->clinical_note }}"
                                    title="Ubah Data Pasien"
                                    aria-label="Ubah {{ $patient->full_name }}"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                @endif
                                @if($canDelete)
                                <form action="{{ route('dashboard.patients.master.destroy', $patient->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus data pasien {{ $patient->full_name }} beserta seluruh jadwal visitenya?"
                                    data-confirm-title="Konfirmasi Hapus Data Pasien"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Pasien"
                                        aria-label="Hapus {{ $patient->full_name }}"
                                        class="h-8 w-8 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ ($canEdit || $canDelete) ? 4 : 3 }}" class="py-8 text-center text-slate-400">Belum ada data pasien terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>

@if($canCreate)
<!-- Modal Tambah Data Pasien Baru -->
<x-forms.modal id="createPatientModal" title="Tambah Data Pasien Baru" subtitle="Tambahkan data master pasien RS Azra." max-width="max-w-lg">
    <form action="{{ route('dashboard.patients.master.store') }}" method="POST" class="space-y-4"
        data-confirm="Apakah Anda yakin ingin menambahkan data pasien baru ini?"
        data-confirm-title="Konfirmasi Tambah Pasien"
        data-confirm-btn="Ya, Simpan Pasien"
        data-confirm-cancel="Tidak">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Rekam Medis (RM)</label>
                <input type="text" name="medical_record_no" value="{{ old('medical_record_no') }}" required placeholder="Contoh: RM-0041-0101"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Usia (Tahun)</label>
                <input type="number" name="age_years" value="{{ old('age_years') }}" min="0" max="150" required placeholder="Contoh: 45"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Pasien</label>
            <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Contoh: Tn. Ahmad Suryana"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Perawatan</label>
                <select name="care_type" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="Rawat Inap">Rawat Inap</option>
                    <option value="IGD">IGD</option>
                    <option value="Rawat Jalan">Rawat Jalan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ruangan / Bed</label>
                <input type="text" name="location_label" value="{{ old('location_label') }}" required placeholder="Contoh: Ruang Shofa 204"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Klinis / Diagnosa</label>
            <input type="text" name="clinical_note" value="{{ old('clinical_note') }}" placeholder="Contoh: Observasi pasca tindakan"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeCreatePatientModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Simpan Pasien</button>
        </div>
    </form>
</x-forms.modal>
@endif

@if($canEdit)
<!-- Modal Ubah Data Pasien -->
<x-forms.modal id="editPatientModal" title="Ubah Data Pasien" subtitle="Perbarui informasi rekam medis, identitas, ruangan, atau catatan klinis pasien." max-width="max-w-lg">
    <form id="editPatientForm" method="POST" class="space-y-4"
        data-confirm="Apakah Anda yakin ingin menyimpan perubahan data pasien ini?"
        data-confirm-title="Konfirmasi Ubah Data Pasien"
        data-confirm-btn="Ya, Simpan"
        data-confirm-cancel="Tidak">
        @csrf
        @method('PATCH')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Rekam Medis (RM)</label>
                <input type="text" name="medical_record_no" id="editPatientRm" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Usia (Tahun)</label>
                <input type="number" name="age_years" id="editPatientAge" min="0" max="150" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Pasien</label>
            <input type="text" name="full_name" id="editPatientName" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Perawatan</label>
                <select name="care_type" id="editPatientCareType" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="Rawat Inap">Rawat Inap</option>
                    <option value="IGD">IGD</option>
                    <option value="Rawat Jalan">Rawat Jalan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ruangan / Bed</label>
                <input type="text" name="location_label" id="editPatientLocation" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Klinis / Diagnosa</label>
            <input type="text" name="clinical_note" id="editPatientNote" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeEditPatientModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Simpan Pasien</button>
        </div>
    </form>
</x-forms.modal>
@endif

<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_pasien_stats_collapsed'));
    function openCreatePatientModal() {
        document.getElementById('createPatientModal')?.classList.remove('hidden');
    }
    function closeCreatePatientModal() {
        document.getElementById('createPatientModal')?.classList.add('hidden');
    }
    function openEditPatientModal(button) {
        const form = document.getElementById('editPatientForm');
        form.action = `/dashboard/pasien/${button.dataset.id}`;
        document.getElementById('editPatientRm').value = button.dataset.rm || '';
        document.getElementById('editPatientName').value = button.dataset.name || '';
        document.getElementById('editPatientAge').value = button.dataset.age || '';
        document.getElementById('editPatientCareType').value = button.dataset.careType || 'Rawat Inap';
        document.getElementById('editPatientLocation').value = button.dataset.location || '';
        document.getElementById('editPatientNote').value = button.dataset.note || '';
        document.getElementById('editPatientModal')?.classList.remove('hidden');
    }
    function closeEditPatientModal() {
        document.getElementById('editPatientModal')?.classList.add('hidden');
    }
</script>
@endsection
