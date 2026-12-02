@extends('layouts.doctor')

@section('title', 'Beranda')
@section('header_title', $doctor->full_name)

@section('content')
<div class="space-y-6">
    <!-- HERO CARD: Jadwal Visite Terdekat -->
    @if($upcomingVisit)
    <div class="bg-gradient-to-br from-azra-dark to-azra-pine text-white rounded-2xl p-5 sm:p-6 shadow-md relative overflow-hidden">
        <div class="flex items-center justify-between gap-2 mb-3">
            <span class="inline-flex items-center space-x-1.5 bg-white/15 text-emerald-100 text-xs font-semibold px-3 py-1 rounded-full">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>{{ $upcomingVisit->scheduled_at->format('H:i') }} WIB</span>
            </span>
            <span class="bg-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full">
                {{ $upcomingVisit->patient->care_type }}
            </span>
        </div>

        <p class="text-xs font-medium text-emerald-200">Jadwal Visite Terdekat</p>
        <h2 class="text-xl sm:text-2xl font-extrabold mt-0.5 tracking-tight">{{ $upcomingVisit->patient->full_name }}</h2>
        <p class="text-xs sm:text-sm text-emerald-100/90 mt-1">
            {{ $upcomingVisit->patient->location_label }} • {{ $upcomingVisit->patient->medical_record_no }}
        </p>

        <div class="mt-4 pt-4 border-t border-white/15 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-emerald-100 line-clamp-1">{{ $upcomingVisit->patient->clinical_note }}</p>
            <a href="{{ route('patients.index') }}" class="bg-white text-azra-dark font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm hover:bg-emerald-50 transition inline-flex items-center justify-center space-x-1.5 shrink-0">
                <span>Lihat Pasien</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    </div>
    @else
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-azra-pine">Jadwal Hari Ini</p>
            <h2 class="text-base font-bold text-slate-800 mt-0.5">Tidak ada jadwal visite aktif</h2>
            <p class="text-xs text-slate-500 mt-1">Anda tetap dapat memantau daftar pasien atau mengajukan cuti.</p>
        </div>
        <a href="{{ route('patients.index') }}" class="px-3.5 py-2 bg-azra-mint text-azra-pine font-bold text-xs rounded-xl hover:bg-azra-pine hover:text-white transition shrink-0">
            Cek Pasien
        </a>
    </div>
    @endif

    <!-- RINGKASAN HARI INI -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Ringkasan Hari Ini</h3>
            <span class="text-xs text-slate-500">{{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</span>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
                <div class="text-2xl font-extrabold text-azra-pine">{{ $totalInap }}</div>
                <div class="text-xs font-medium text-slate-500 mt-1">Rawat Inap</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
                <div class="text-2xl font-extrabold text-amber-600">{{ $belumVisit }}</div>
                <div class="text-xs font-medium text-slate-500 mt-1">Belum Visite</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
                <div class="text-2xl font-extrabold text-slate-800">{{ $poli }}</div>
                <div class="text-xs font-medium text-slate-500 mt-1">Poliklinik</div>
            </div>
        </div>
    </section>

    <!-- AKSI CEPAT: AJUKAN CUTI -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Aksi Cepat</h3>
            @if(($pendingLeaveCount ?? 0) > 0)
            <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                {{ $pendingLeaveCount }} Menunggu Persetujuan
            </span>
            @endif
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-start space-x-4">
                <div class="w-11 h-11 rounded-xl bg-azra-mint text-azra-pine flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-bold text-sm sm:text-base text-slate-800">Ajukan Cuti Praktik Dokter</h4>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">
                        Butuh izin atau cuti? Pilih tanggal, tentukan dokter pengganti, dan unggah berkas pendukung dengan cepat.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('leaves.create') }}" class="bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-xs transition inline-flex items-center space-x-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Ajukan Cuti Sekarang</span>
                        </a>
                        <a href="{{ route('leaves.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition inline-flex items-center space-x-1.5">
                            <span>Riwayat Cuti</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
