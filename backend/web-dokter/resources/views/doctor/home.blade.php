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

    <!-- STICKY CARD & FILTER: Ringkasan Hari Ini & Filter Informasi RS Azra -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface -mx-4 px-4 pt-1 pb-3 space-y-3 border-b border-azra-border/60 shadow-sm">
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

        <!-- FILTER INFORMASI RUMAH SAKIT AZRA -->
        <div>
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">INFORMASI RUMAH SAKIT AZRA</h3>
            <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none" id="infoTabs">
                <button type="button" onclick="filterInfo('all')" id="tab-all" class="info-tab bg-azra-pine text-white text-xs font-bold px-3.5 py-1.5 rounded-full transition whitespace-nowrap shadow-sm">Semua</button>
                <button type="button" onclick="filterInfo('Pengumuman')" id="tab-Pengumuman" class="info-tab bg-white text-slate-600 border border-azra-border text-xs px-3.5 py-1.5 rounded-full transition whitespace-nowrap">Pengumuman</button>
                <button type="button" onclick="filterInfo('SOP Medis')" id="tab-SOP Medis" class="info-tab bg-white text-slate-600 border border-azra-border text-xs px-3.5 py-1.5 rounded-full transition whitespace-nowrap">SOP Medis</button>
                <button type="button" onclick="filterInfo('Jadwal Jaga')" id="tab-Jadwal Jaga" class="info-tab bg-white text-slate-600 border border-azra-border text-xs px-3.5 py-1.5 rounded-full transition whitespace-nowrap">Jadwal Jaga</button>
            </div>
        </div>
    </div>

    <!-- DAFTAR INFORMASI RUMAH SAKIT AZRA -->
    <div class="space-y-3 pt-1" id="infoCards">
        @foreach($announcements as $item)
        <div class="info-card bg-white p-4 rounded-xl border border-azra-border transition shadow-sm" data-category="{{ $item->category }}">
            <div class="flex items-center justify-between mb-1.5">
                <span class="bg-azra-mint text-azra-pine text-[10px] font-bold px-2 py-0.5 rounded uppercase">
                    {{ $item->category }}
                </span>
                <span class="text-[11px] text-slate-400">{{ $item->published_at->translatedFormat('d M Y') }}</span>
            </div>
            <h4 class="font-bold text-sm text-slate-800">{{ $item->title }}</h4>
            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $item->summary }}</p>
        </div>
        @endforeach
    </div>
</div>

<script>
    function filterInfo(cat) {
        document.querySelectorAll('.info-tab').forEach(tab => {
            tab.classList.remove('bg-azra-pine', 'text-white', 'shadow-sm');
            tab.classList.add('bg-white', 'text-slate-600', 'border', 'border-azra-border');
        });

        const activeTab = document.getElementById('tab-' + cat) || document.getElementById('tab-all');
        if (activeTab) {
            activeTab.classList.remove('bg-white', 'text-slate-600', 'border', 'border-azra-border');
            activeTab.classList.add('bg-azra-pine', 'text-white', 'shadow-sm');
        }

        document.querySelectorAll('.info-card').forEach(card => {
            if (cat === 'all' || card.getAttribute('data-category').toLowerCase() === cat.toLowerCase()) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>
@endsection
