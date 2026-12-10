@extends('tata-letak.dasbor')

@section('title', 'Manajemen Real Bill Jasmed')
@section('page_title', 'Verifikasi & Pencairan Real Bill Jasmed RS Azra')

@section('content')
@php
    $canCreate = Auth::user()?->hasPermission(\App\Enums\PermissionName::JasmedCreate) ?? false;
    $canEdit = Auth::user()?->hasPermission(\App\Enums\PermissionName::JasmedEdit) ?? false;
    $canDelete = Auth::user()?->hasPermission(\App\Enums\PermissionName::JasmedDelete) ?? false;
    $canVerify = Auth::user()?->hasPermission(\App\Enums\PermissionName::JasmedVerify) ?? false;
    $canDisburse = Auth::user()?->hasPermission(\App\Enums\PermissionName::JasmedDisburse) ?? false;
    $hasAnyRowAction = $canEdit || $canDelete || $canVerify || $canDisburse;
@endphp

<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Proses: Rp {{ number_format($pendingAmount, 0, ',', '.') }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-bold">Verifikasi: Rp {{ number_format($verifiedAmount, 0, ',', '.') }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Cair: Rp {{ number_format($disbursedAmount, 0, ',', '.') }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_jasmed_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Proses Audit Keuangan</span>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:hidden">Status: proses</p>
                </div>
                <div class="text-lg sm:text-2xl font-extrabold text-amber-600 sm:mt-1 tabular-nums">Rp {{ number_format($pendingAmount, 0, ',', '.') }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Status: proses</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Verifikasi</span>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:hidden">Status: verifikasi</p>
                </div>
                <div class="text-lg sm:text-2xl font-extrabold text-blue-600 sm:mt-1 tabular-nums">Rp {{ number_format($verifiedAmount, 0, ',', '.') }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Status: verifikasi (siap cair)</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Dana Dicairkan</span>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:hidden">Status: cair</p>
                </div>
                <div class="text-lg sm:text-2xl font-extrabold text-emerald-600 sm:mt-1 tabular-nums">Rp {{ number_format($disbursedAmount, 0, ',', '.') }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Status: cair (masuk penggajian)</p>
            </div>
        </div>
    </div>

    <x-forms.validation-errors />

    <!-- Tabel Jasmed (Bersih, Form Tambah & Edit di Modal) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-slate-50/50">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-sm text-slate-800">Daftar Tagihan Jasa Medis</h3>
                <div class="flex space-x-1.5 overflow-x-auto">
                    <a href="{{ route('dashboard.jasmed.index', array_filter(['search' => $search ?? null])) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Semua ({{ $filterCounts['all'] ?? 0 }})</a>
                    <a href="{{ route('dashboard.jasmed.index', array_filter(['status' => 'pending', 'search' => $search ?? null])) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ request('status') == 'pending' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Proses ({{ $filterCounts['pending'] ?? 0 }})</a>
                    <a href="{{ route('dashboard.jasmed.index', array_filter(['status' => 'terverifikasi', 'search' => $search ?? null])) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ request('status') == 'terverifikasi' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Verifikasi ({{ $filterCounts['terverifikasi'] ?? 0 }})</a>
                    <a href="{{ route('dashboard.jasmed.index', array_filter(['status' => 'cair', 'search' => $search ?? null])) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ request('status') == 'cair' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Cair ({{ $filterCounts['cair'] ?? 0 }})</a>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <x-dashboard.live-search
                    :action="route('dashboard.jasmed.index')"
                    :search="$search ?? ''"
                    placeholder="Cari nama dokter / pasien..."
                    container-id="jasmedListContainer"
                    prefix="jasmedSearch"
                    :hidden-params="['status' => request('status')]" />
                @if($canCreate)
                    <button type="button" onclick="openCreateJasmedModal()"
                        class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs cursor-pointer inline-flex items-center space-x-1.5 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Jasmed</span>
                    </button>
                @endif
            </div>
        </div>

        <div id="jasmedListContainer" class="transition-opacity duration-150 max-h-[65vh] overflow-y-auto">
        <!-- Mobile / Tablet Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($items as $item)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $item->service_type }}</div>
                        <div class="text-xs text-slate-500">{{ $item->doctor->full_name }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg font-bold uppercase text-[10px] shrink-0
                        {{ $item->status == 'cair' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'terverifikasi' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $item->status == 'pending' ? 'proses' : ($item->status == 'terverifikasi' ? 'verifikasi' : $item->status) }}
                    </span>
                </div>

                <div class="flex items-center justify-between bg-slate-50 rounded-xl p-3 border border-slate-200/60 text-xs">
                    <div class="min-w-0">
                        <span class="text-[11px] text-slate-400 block">Pasien & Tanggal</span>
                        <span class="font-medium text-slate-700">{{ $item->patient_label }} • {{ $item->service_date->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="text-right shrink-0 ml-2">
                        <span class="text-[11px] text-slate-400 block">Nominal</span>
                        <span class="font-extrabold text-sm text-azra-pine tabular-nums">Rp {{ number_format($item->amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if($hasAnyRowAction)
                <div class="space-y-2">
                    @if($canVerify && $item->status == 'pending')
                    <form action="{{ route('dashboard.jasmed.verify', $item->id) }}" method="POST"
                        data-confirm="Apakah Anda yakin ingin memverifikasi tagihan jasmed {{ $item->service_type }}?"
                        data-confirm-title="Konfirmasi Verifikasi Jasmed"
                        data-confirm-btn="Ya, Verifikasi"
                        data-confirm-cancel="Tidak">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-3 rounded-xl text-xs cursor-pointer transition">Verifikasi</button>
                    </form>
                    @elseif($canDisburse && $item->status == 'terverifikasi')
                    <form action="{{ route('dashboard.jasmed.disburse', $item->id) }}" method="POST"
                        data-confirm="Apakah Anda yakin ingin mencairkan dana jasmed sebesar Rp {{ number_format($item->amount, 0, ',', '.') }}?"
                        data-confirm-title="Konfirmasi Pencairan Dana"
                        data-confirm-btn="Ya, Cairkan"
                        data-confirm-cancel="Tidak">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2 px-3 rounded-xl text-xs cursor-pointer transition">Cairkan Dana</button>
                    </form>
                    @endif

                    @if($canEdit || $canDelete)
                    <div class="flex items-center gap-2">
                        @if($canEdit)
                        <button type="button"
                            onclick="openEditJasmedModal('{{ $item->id }}', '{{ $item->doctor_id }}', {{ json_encode($item->service_type) }}, {{ json_encode($item->patient_label) }}, '{{ $item->amount }}', '{{ $item->service_date->format('Y-m-d') }}', '{{ $item->status }}')"
                            class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs cursor-pointer transition">
                            Ubah
                        </button>
                        @endif
                        @if($canDelete)
                        <form action="{{ route('dashboard.jasmed.destroy', $item->id) }}" method="POST" class="flex-1"
                            data-confirm="Apakah Anda yakin ingin menghapus tagihan jasmed {{ $item->service_type }}?"
                            data-confirm-title="Konfirmasi Hapus Jasmed"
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
                @endif
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-xs">Belum ada rincian jasa medis.</div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Dokter</th>
                        <th class="py-3.5 px-4">Tindakan Medis</th>
                        <th class="py-3.5 px-4">Pasien & Tanggal</th>
                        <th class="py-3.5 px-4">Nominal</th>
                        <th class="py-3.5 px-4">Status Klaim</th>
                        @if($hasAnyRowAction)
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-800">{{ $item->doctor->full_name }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-700">{{ $item->service_type }}</td>
                        <td class="py-3.5 px-4 text-slate-500">{{ $item->patient_label }} • {{ $item->service_date->translatedFormat('d M Y') }}</td>
                        <td class="py-3.5 px-4 font-extrabold text-azra-pine tabular-nums">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px]
                                {{ $item->status == 'cair' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'terverifikasi' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $item->status == 'pending' ? 'proses' : ($item->status == 'terverifikasi' ? 'verifikasi' : $item->status) }}
                            </span>
                        </td>
                        @if($hasAnyRowAction)
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                @if($canVerify && $item->status == 'pending')
                                <form action="{{ route('dashboard.jasmed.verify', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin memverifikasi tagihan jasmed {{ $item->service_type }}?"
                                    data-confirm-title="Konfirmasi Verifikasi Jasmed"
                                    data-confirm-btn="Ya, Verifikasi"
                                    data-confirm-cancel="Tidak">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="h-8 px-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-[11px] cursor-pointer inline-flex items-center gap-1 transition">
                                        <span>Verifikasi</span>
                                    </button>
                                </form>
                                @elseif($canDisburse && $item->status == 'terverifikasi')
                                <form action="{{ route('dashboard.jasmed.disburse', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin mencairkan dana jasmed sebesar Rp {{ number_format($item->amount, 0, ',', '.') }}?"
                                    data-confirm-title="Konfirmasi Pencairan Dana"
                                    data-confirm-btn="Ya, Cairkan"
                                    data-confirm-cancel="Tidak">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="h-8 px-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-[11px] cursor-pointer inline-flex items-center gap-1 transition">
                                        <span>Cairkan</span>
                                    </button>
                                </form>
                                @endif

                                @if($canEdit)
                                <button type="button"
                                    onclick="openEditJasmedModal('{{ $item->id }}', '{{ $item->doctor_id }}', {{ json_encode($item->service_type) }}, {{ json_encode($item->patient_label) }}, '{{ $item->amount }}', '{{ $item->service_date->format('Y-m-d') }}', '{{ $item->status }}')"
                                    title="Ubah Tagihan Jasmed"
                                    aria-label="Ubah Tagihan Jasmed"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                @endif

                                @if($canDelete)
                                <form action="{{ route('dashboard.jasmed.destroy', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus tagihan jasmed {{ $item->service_type }}?"
                                    data-confirm-title="Konfirmasi Hapus Jasmed"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Tagihan Jasmed"
                                        aria-label="Hapus Tagihan Jasmed"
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
                        <td colspan="{{ $hasAnyRowAction ? 6 : 5 }}" class="py-8 text-center text-slate-400 text-xs">Belum ada rincian jasa medis.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>

@if($canCreate)
<!-- Modal Tambah Tagihan Jasmed Baru -->
<x-forms.modal id="createJasmedModal" title="Tambah Tagihan Jasa Medis Baru" subtitle="Catat rincian jasa medis baru untuk dokter terkait." max-width="max-w-md">
    <form action="{{ route('dashboard.jasmed.store') }}" method="POST" autocomplete="off" class="space-y-3.5"
        data-confirm="Apakah Anda yakin ingin menambahkan tagihan jasa medis ini?"
        data-confirm-title="Konfirmasi Tambah Jasmed"
        data-confirm-btn="Ya, Tambahkan"
        data-confirm-cancel="Tidak">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Dokter</label>
            <select name="doctor_id" id="createJasmedDoctorId" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                <option value="" disabled {{ old('doctor_id') ? '' : 'selected' }}>-</option>
                @foreach($doctors as $doc)
                    <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>{{ $doc->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Layanan Medis</label>
            <input type="text" name="service_type" value="{{ old('service_type') }}" required placeholder="Contoh: Visite Rawat Inap"
                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pasien</label>
            <select name="patient_id" id="createJasmedPatientId" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                <option value="" disabled {{ old('patient_id') ? '' : 'selected' }}>-</option>
                @forelse($patients as $patient)
                    <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>{{ $patient->full_name }}{{ $patient->location_label ? ' (' . $patient->location_label . ')' : '' }}</option>
                @empty
                    <option value="" disabled>Belum ada data pasien</option>
                @endforelse
            </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" value="{{ old('amount') }}" min="1000" step="1000" required placeholder="250000"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Layanan</label>
                <input type="date" name="service_date" id="createJasmedDate" value="{{ old('service_date') }}" min="{{ date('Y-m-d') }}" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeCreateJasmedModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Simpan Jasmed</button>
        </div>
    </form>
</x-forms.modal>
@endif

@if($canEdit)
<!-- Modal Ubah Tagihan Jasmed -->
<x-forms.modal id="editJasmedModal" title="Ubah Tagihan Jasa Medis" subtitle="Perbarui detail tindakan, nominal, tanggal layanan, atau status klaim." max-width="max-w-md">
    <form id="editJasmedForm" method="POST" class="space-y-3.5"
        data-confirm="Apakah Anda yakin ingin menyimpan perubahan tagihan jasa medis ini?"
        data-confirm-title="Konfirmasi Ubah Jasmed"
        data-confirm-btn="Ya, Simpan"
        data-confirm-cancel="Tidak">
        @csrf
        @method('PATCH')
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Dokter</label>
            <select name="doctor_id" id="editJasmedDoctor" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                @foreach($doctors as $doc)
                    <option value="{{ $doc->id }}">{{ $doc->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Layanan Medis</label>
            <input type="text" name="service_type" id="editJasmedService" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama / Label Pasien</label>
            <input type="text" name="patient_label" id="editJasmedPatient" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" id="editJasmedAmount" min="1000" step="1000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Layanan</label>
                <input type="date" name="service_date" id="editJasmedDate" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Status Klaim</label>
            <select name="status" id="editJasmedStatus" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                <option value="pending">Proses</option>
                <option value="terverifikasi">Verifikasi</option>
                <option value="cair">Cair</option>
            </select>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeEditJasmedModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Simpan Perubahan</button>
        </div>
    </form>
</x-forms.modal>
@endif

<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_jasmed_stats_collapsed'));
    function openCreateJasmedModal() {
        const doctorSelect = document.getElementById('createJasmedDoctorId');
        const patientSelect = document.getElementById('createJasmedPatientId');
        const dateInput = document.getElementById('createJasmedDate');
        const now = new Date();
        const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

        if (doctorSelect) doctorSelect.value = '';
        if (patientSelect) patientSelect.value = '';
        if (dateInput) {
            dateInput.min = today;
            dateInput.value = '';
        }

        document.getElementById('createJasmedModal')?.classList.remove('hidden');
    }
    function closeCreateJasmedModal() {
        document.getElementById('createJasmedModal')?.classList.add('hidden');
    }
    function openEditJasmedModal(id, doctorId, service, patient, amount, date, status) {
        const form = document.getElementById('editJasmedForm');
        form.action = `/dashboard/jasmed/${id}`;
        document.getElementById('editJasmedDoctor').value = doctorId;
        document.getElementById('editJasmedService').value = service;
        document.getElementById('editJasmedPatient').value = patient;
        document.getElementById('editJasmedAmount').value = amount;
        document.getElementById('editJasmedDate').value = date;
        document.getElementById('editJasmedStatus').value = status;
        document.getElementById('editJasmedModal')?.classList.remove('hidden');
    }
    function closeEditJasmedModal() {
        document.getElementById('editJasmedModal')?.classList.add('hidden');
    }
</script>
@endsection
