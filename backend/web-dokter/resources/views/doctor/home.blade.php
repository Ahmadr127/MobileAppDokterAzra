@extends('layouts.doctor')

@section('title', 'Beranda')
@section('header_title', $doctor->full_name)

@section('content')
<div class="space-y-4">
    <!-- HERO CARD: Jadwal Visite Terdekat (Dark Pine #074033) -->
    @if($upcomingVisit)
    <div class="bg-azra-dark text-white rounded-2xl p-5 shadow-lg relative overflow-hidden">
        <div class="flex justify-between items-center mb-3">
            <div class="flex items-center space-x-1.5 text-xs text-emerald-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="font-bold">{{ $upcomingVisit->scheduled_at->format('H:i') }} WIB</span>
            </div>
            <span class="bg-white/20 text-white text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                {{ $upcomingVisit->patient->care_type }}
            </span>
        </div>

        <p class="text-[10px] uppercase font-bold text-emerald-300 tracking-wider">JADWAL VISITE TERDEKAT</p>
        <h2 class="text-xl font-extrabold mt-0.5">{{ $upcomingVisit->patient->full_name }}</h2>
        <p class="text-xs text-slate-200 mt-1">
            {{ $upcomingVisit->patient->location_label }} • {{ $upcomingVisit->patient->medical_record_no }}
        </p>

        <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-between">
            <p class="text-xs text-emerald-100 truncate max-w-[200px]">{{ $upcomingVisit->patient->clinical_note }}</p>
            <a href="{{ route('patients.index') }}" class="bg-white text-azra-dark font-bold text-xs px-3.5 py-1.5 rounded-lg shadow hover:bg-emerald-50 transition flex items-center space-x-1.5">
                <span>Lihat Pasien</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    </div>
    @endif

    <!-- RINGKASAN HARI INI -->
    <div>
        <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">RINGKASAN HARI INI</h3>
        <div class="grid grid-cols-3 gap-2.5 text-center">
            <div class="bg-white p-3 rounded-xl border border-azra-border shadow-xs">
                <div class="text-xl font-extrabold text-azra-pine">{{ $totalInap }}</div>
                <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Rawat Inap</div>
            </div>
            <div class="bg-white p-3 rounded-xl border border-azra-border shadow-xs">
                <div class="text-xl font-extrabold text-amber-600">{{ $belumVisit }}</div>
                <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Belum Visite</div>
            </div>
            <div class="bg-white p-3 rounded-xl border border-azra-border shadow-xs">
                <div class="text-xl font-extrabold text-slate-800">{{ $poli }}</div>
                <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Poliklinik</div>
            </div>
        </div>
    </div>

    <!-- FITUR CEPAT: AJUKAN CUTI -->
    <div>
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">AKSI CEPAT</h3>
            @if(($pendingLeaveCount ?? 0) > 0)
            <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                {{ $pendingLeaveCount }} Pengajuan Diproses
            </span>
            @endif
        </div>
        <div class="bg-white p-4 rounded-2xl border border-azra-border shadow-sm">
            <div class="flex items-start space-x-3.5">
                <div class="w-11 h-11 rounded-xl bg-azra-mint text-azra-pine flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-bold text-sm text-slate-800">Ajukan Cuti Praktik Dokter</h4>
                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                        Ajukan izin atau cuti dengan cepat, pilih dokter pengganti poli maupun IGD/visite, dan unggah berkas pendukung.
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <a href="{{ route('leaves.create') }}" class="bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs px-4 py-2 rounded-xl shadow-sm transition inline-flex items-center space-x-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Ajukan Cuti Sekarang</span>
                        </a>
                        <a href="{{ route('leaves.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-3.5 py-2 rounded-xl transition inline-flex items-center space-x-1.5">
                            <span>Riwayat Cuti</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
