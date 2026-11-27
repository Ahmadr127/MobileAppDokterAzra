@extends('layouts.doctor')

@section('title', 'Beranda')

@section('header_content')
<div class="flex items-center justify-between w-full">
    <div>
        <p class="text-[11px] text-slate-500">Selamat Bertugas,</p>
        <h1 class="text-sm font-bold text-azra-dark">{{ $doctor->full_name }}</h1>
    </div>
    <div class="flex items-center space-x-1">
        <a href="{{ route('settings.edit') }}" class="p-1.5 text-slate-600 hover:text-azra-pine rounded-full hover:bg-azra-mint">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
        </a>
        <a href="{{ route('notifications.index') }}" class="p-1.5 text-slate-600 hover:text-azra-pine rounded-full hover:bg-azra-mint relative">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full"></span>
        </a>
    </div>
</div>
@endsection

@section('content')
<!-- HERO CARD: Jadwal Visite Terdekat (Dark Pine #074033) -->
@if($upcomingVisit)
<div class="bg-azra-dark text-white rounded-2xl p-4 shadow-lg relative overflow-hidden">
    <div class="flex justify-between items-center mb-2.5">
        <div class="flex items-center space-x-1.5 text-xs text-white">
            <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-bold">{{ $upcomingVisit->scheduled_at->format('H:i') }} WIB</span>
        </div>
        <span class="bg-white/15 text-white text-[10px] font-semibold px-2 py-0.5 rounded">
            {{ $upcomingVisit->patient->care_type }}
        </span>
    </div>

    <p class="text-[10px] uppercase font-bold text-emerald-300 tracking-wider">JADWAL VISITE TERDEKAT</p>
    <h2 class="text-lg font-extrabold mt-0.5">{{ $upcomingVisit->patient->full_name }}</h2>
    <p class="text-xs text-slate-200 mt-0.5">
        {{ $upcomingVisit->patient->location_label }} • {{ $upcomingVisit->patient->medical_record_no }}
    </p>

    <div class="mt-3.5 pt-3 border-t border-white/10 flex items-center justify-between">
        <p class="text-xs text-emerald-100 truncate max-w-[180px]">{{ $upcomingVisit->patient->clinical_note }}</p>
        <a href="{{ route('patients.index') }}" class="bg-white text-azra-dark font-bold text-xs px-3.5 py-1.5 rounded-lg shadow hover:bg-emerald-50 transition">
            Lihat Pasien
        </a>
    </div>
</div>
@endif

<!-- RINGKASAN HARI INI -->
<div>
    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">RINGKASAN HARI INI</h3>
    <div class="grid grid-cols-3 gap-2">
        <div class="bg-white p-3 rounded-xl border border-azra-border text-center">
            <div class="text-xl font-extrabold text-azra-pine">{{ $totalInap }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Rawat Inap</div>
        </div>
        <div class="bg-white p-3 rounded-xl border border-azra-border text-center">
            <div class="text-xl font-extrabold text-amber-600">{{ $belumVisit }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Belum Visite</div>
        </div>
        <div class="bg-white p-3 rounded-xl border border-azra-border text-center">
            <div class="text-xl font-extrabold text-slate-800">{{ $poli }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Poliklinik</div>
        </div>
    </div>
</div>

<!-- INFORMASI RUMAH SAKIT AZRA -->
<div class="pt-1">
    <h3 class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">INFORMASI RUMAH SAKIT AZRA</h3>
    <div class="flex space-x-1.5 mb-3">
        <span class="bg-azra-pine text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-sm">Pengumuman</span>
        <span class="bg-white text-slate-600 border border-azra-border text-xs px-3 py-1.5 rounded-full">SOP Medis</span>
        <span class="bg-white text-slate-600 border border-azra-border text-xs px-3 py-1.5 rounded-full">Jadwal Jaga</span>
    </div>

    <div class="space-y-2.5">
        @foreach($announcements as $item)
        <div class="bg-white p-3.5 rounded-xl border border-azra-border">
            <div class="flex items-center justify-between mb-1">
                <span class="bg-azra-mint text-azra-pine text-[10px] font-bold px-2 py-0.5 rounded">
                    {{ $item->category }}
                </span>
                <span class="text-[10px] text-slate-400">{{ $item->published_at->format('d M Y') }}</span>
            </div>
            <h4 class="font-bold text-xs text-slate-800 mt-1">{{ $item->title }}</h4>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $item->summary }}</p>
        </div>
        @endforeach
    </div>
</div>
@endsection
