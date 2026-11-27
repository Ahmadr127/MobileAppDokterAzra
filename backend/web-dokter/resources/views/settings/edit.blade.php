@extends('layouts.doctor')

@section('title', 'Pengaturan & Preferensi')

@section('header_content')
<div class="flex items-center space-x-2">
    <a href="{{ route('home') }}" class="p-1 text-slate-500 hover:text-azra-pine">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
    </a>
    <h1 class="text-sm font-bold text-azra-dark">Pengaturan & Preferensi</h1>
</div>
@endsection

@section('content')
<form action="{{ route('settings.update') }}" method="POST" class="space-y-4">
    @csrf
    @method('PATCH')

    <!-- TAMPILAN & TEMA -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">TAMPILAN & TEMA</label>
        <div class="grid grid-cols-2 gap-2">
            <div class="bg-azra-mint border-2 border-azra-pine rounded-2xl p-3 flex items-center justify-center space-x-2 cursor-pointer shadow-sm">
                <span class="text-azra-pine text-sm font-bold">☀️ Mode Siang</span>
            </div>
            <div class="bg-white border border-azra-border rounded-2xl p-3 flex items-center justify-center space-x-2 cursor-pointer text-slate-500 hover:bg-slate-50">
                <span class="text-xs font-medium">🌙 Mode Malam</span>
            </div>
        </div>
    </div>

    <!-- UKURAN FONT TEKS -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">UKURAN FONT TEKS</label>
        <div class="grid grid-cols-3 gap-2">
            <label class="border border-azra-border rounded-xl p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white bg-white">
                <input type="radio" name="font_scale" value="small" class="hidden" {{ ($settings->font_scale ?? '') == 'small' ? 'checked' : '' }}>
                <span class="text-xs font-semibold">Kecil</span>
            </label>
            <label class="border border-azra-border rounded-xl p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white bg-white">
                <input type="radio" name="font_scale" value="normal" class="hidden" {{ ($settings->font_scale ?? 'normal') == 'normal' ? 'checked' : '' }}>
                <span class="text-xs font-semibold">Normal ●</span>
            </label>
            <label class="border border-azra-border rounded-xl p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white bg-white">
                <input type="radio" name="font_scale" value="large" class="hidden" {{ ($settings->font_scale ?? '') == 'large' ? 'checked' : '' }}>
                <span class="text-xs font-semibold">Besar</span>
            </label>
        </div>
    </div>

    <!-- NOTIFIKASI & PENGINGAT VISIT -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">NOTIFIKASI & PENGINGAT VISIT</label>
        <div class="bg-white p-4 rounded-2xl border border-azra-border space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-800">Suara Notifikasi Pengingat</p>
                    <p class="text-[11px] text-slate-500">Bunyikan pengingat saat jadwal visite</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="reminder_sound_enabled" value="1" class="sr-only peer" {{ ($settings->reminder_sound_enabled ?? true) ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-azra-pine"></div>
                </label>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <p class="text-xs font-bold text-slate-800 mb-2">Waktu Pengingat Selesai</p>
                <div class="grid grid-cols-4 gap-1.5">
                    @foreach([15, 30, 45, 60] as $mins)
                    <label class="border border-azra-border rounded-xl py-2 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white bg-white">
                        <input type="radio" name="reminder_lead_minutes" value="{{ $mins }}" class="hidden" {{ ($settings->reminder_lead_minutes ?? 30) == $mins ? 'checked' : '' }}>
                        <span class="text-xs font-bold">{{ $mins }} Mnt</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- PRIVASI FINANSIAL -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">PRIVASI FINANSIAL (JASMED)</label>
        <div class="bg-white p-4 rounded-2xl border border-azra-border flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-800">Sembunyikan Nominal Jasmed</p>
                <p class="text-[11px] text-slate-500">Samarkan nominal otomatis di ruang publik</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" name="hide_jasmed_amount" value="1" class="sr-only peer" {{ ($settings->hide_jasmed_amount ?? false) ? 'checked' : '' }}>
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-azra-pine"></div>
            </label>
        </div>
    </div>

    <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3 rounded-xl text-xs transition shadow-sm">
        Simpan Pengaturan
    </button>
</form>

<div class="pt-2">
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold py-3 rounded-xl text-xs transition">
            Keluar dari Portal Dokter
        </button>
    </form>
</div>
@endsection
