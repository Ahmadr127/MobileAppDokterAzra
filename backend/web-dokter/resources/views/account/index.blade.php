@extends('layouts.doctor')

@section('title', 'Profil & Pengaturan Akun')
@section('header_title', 'Akun Dokter')

@section('content')
<div class="space-y-5 pb-8">
    <!-- PROFIL DOKTER CARD -->
    <div class="bg-white rounded-2xl p-5 border border-azra-border shadow-sm">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-azra-dark to-azra-pine text-white font-extrabold text-2xl flex items-center justify-center shadow-md relative flex-shrink-0">
                {{ substr($doctor->full_name, 4, 1) }}
                <span class="absolute -bottom-1 -right-1 w-5 h-5 bg-emerald-500 border-2 border-white rounded-full flex items-center justify-center text-[10px] text-white">✓</span>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center space-x-2">
                    <h2 class="text-base font-extrabold text-slate-800 truncate">{{ $doctor->full_name }}</h2>
                </div>
                <p class="text-xs font-semibold text-azra-pine mt-0.5">{{ $doctor->specialty }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">NIP: {{ $doctor->user->username ?? '-' }} • Kode: {{ $doctor->doctor_code }}</p>
            </div>
        </div>

        <div class="mt-4 pt-3.5 border-t border-slate-100 grid grid-cols-2 gap-2 text-center">
            <div class="bg-azra-mint/60 p-2.5 rounded-xl border border-azra-pine/10">
                <span class="text-[10px] font-semibold text-slate-500 uppercase block">Sisa Kuota Cuti</span>
                <span class="text-sm font-extrabold text-azra-pine mt-0.5 block">{{ $doctor->annual_leave_quota }} Hari Kerja</span>
            </div>
            <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                <span class="text-[10px] font-semibold text-slate-500 uppercase block">Status Dokter</span>
                <span class="text-xs font-bold text-emerald-600 mt-1 flex items-center justify-center space-x-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Aktif Bertugas</span>
                </span>
            </div>
        </div>
    </div>

    <!-- PREFERENSI & PENGATURAN -->
    <form action="{{ route('account.update') }}" method="POST" class="space-y-4"
        data-confirm="Apakah Anda yakin ingin menyimpan perubahan pengaturan dan preferensi akun ini?"
        data-confirm-title="Simpan Preferensi Akun"
        data-confirm-btn="Ya, Simpan"
        data-confirm-cancel="Tidak">
        @csrf
        @method('PATCH')

        <!-- TAMPILAN & TEMA -->
        <div class="bg-white p-4 rounded-xl border border-azra-border space-y-2">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Tampilan & Tema</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="border border-azra-border rounded-xl p-3 text-center cursor-pointer has-[:checked]:bg-azra-mint has-[:checked]:border-azra-pine has-[:checked]:text-azra-pine flex items-center justify-center space-x-2 transition">
                    <input type="radio" name="theme_mode" value="light" class="hidden" checked>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="text-xs font-bold">Mode Siang</span>
                </label>
                <label class="border border-azra-border rounded-xl p-3 text-center cursor-pointer has-[:checked]:bg-azra-dark has-[:checked]:text-white flex items-center justify-center space-x-2 transition opacity-75">
                    <input type="radio" name="theme_mode" value="dark" class="hidden">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    <span class="text-xs font-bold">Mode Malam</span>
                </label>
            </div>
        </div>

        <!-- SKALA FONT APLIKASI -->
        <div class="bg-white p-4 rounded-xl border border-azra-border space-y-2">
            <div class="flex justify-between items-center">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Skala Font Aplikasi</label>
                <span class="text-[11px] text-azra-pine font-semibold">Berlaku di seluruh halaman</span>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-1">
                <label class="border border-azra-border rounded-xl p-3 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:border-azra-pine transition">
                    <input type="radio" name="font_scale" value="normal" class="hidden" {{ ($settings->font_scale ?? 'normal') == 'normal' ? 'checked' : '' }}>
                    <span class="text-xs font-bold block">Normal</span>
                    <span class="text-[10px] opacity-80 block mt-0.5">Standar 100%</span>
                </label>
                <label class="border border-azra-border rounded-xl p-3 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:border-azra-pine transition">
                    <input type="radio" name="font_scale" value="large" class="hidden" {{ ($settings->font_scale ?? '') == 'large' ? 'checked' : '' }}>
                    <span class="text-xs font-bold block">Besar</span>
                    <span class="text-[10px] opacity-80 block mt-0.5">+15% Ukuran</span>
                </label>
                <label class="border border-azra-border rounded-xl p-3 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:border-azra-pine transition">
                    <input type="radio" name="font_scale" value="extra_large" class="hidden" {{ ($settings->font_scale ?? '') == 'extra_large' ? 'checked' : '' }}>
                    <span class="text-xs font-bold block">Sangat Besar</span>
                    <span class="text-[10px] opacity-80 block mt-0.5">+30% Ukuran</span>
                </label>
            </div>
        </div>

        <!-- NOTIFIKASI & PENGINGAT VISIT -->
        <div class="bg-white p-4 rounded-xl border border-azra-border space-y-3">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Notifikasi & Pengingat Visite</label>
            <div>
                <span class="text-xs text-slate-600 block mb-1">Peringatan sebelum waktu visite dimulai:</span>
                <div class="grid grid-cols-4 gap-1.5 pt-1">
                    @foreach([15, 30, 45, 60] as $mins)
                    <label class="border border-azra-border rounded-lg p-2 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white transition">
                        <input type="radio" name="reminder_lead_minutes" value="{{ $mins }}" class="hidden" {{ ($settings->reminder_lead_minutes ?? 30) == $mins ? 'checked' : '' }}>
                        <span class="text-xs font-bold">{{ $mins }} Mnt</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 flex items-center justify-between border-t border-slate-100">
                <div>
                    <span class="text-xs text-slate-800 font-bold block">Suara Notifikasi Pengingat</span>
                    <span class="text-[11px] text-slate-500">Bunyikan nada saat ada jadwal visite masuk</span>
                </div>
                <input type="checkbox" name="reminder_sound_enabled" value="1" class="w-5 h-5 text-azra-pine rounded focus:ring-azra-pine" {{ ($settings->reminder_sound_enabled ?? true) ? 'checked' : '' }}>
            </div>
        </div>

        <!-- PRIVASI FINANSIAL (JASMED) -->
        <div class="bg-white p-4 rounded-xl border border-azra-border flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-800">Sembunyikan Nominal Jasmed</p>
                <p class="text-[11px] text-slate-500">Samarkan nominal otomatis menjadi Rp ••••••••</p>
            </div>
            <input type="checkbox" name="hide_jasmed_amount" value="1" class="w-5 h-5 text-azra-pine rounded focus:ring-azra-pine" {{ ($settings->hide_jasmed_amount ?? false) ? 'checked' : '' }}>
        </div>

        <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl text-xs transition shadow-md shadow-azra-pine/20">
            Simpan Perubahan Akun & Preferensi
        </button>
    </form>

    <!-- KELUAR DARI AKUN DOKTER -->
    <div class="pt-2">
        <form action="{{ route('logout') }}" method="POST"
            data-confirm="Apakah Anda yakin ingin keluar dari akun Portal DokterAzra?"
            data-confirm-title="Konfirmasi Keluar Akun"
            data-confirm-btn="Ya, Keluar"
            data-confirm-cancel="Batal"
            data-confirm-type="danger">
            @csrf
            <button type="submit" class="w-full border-2 border-rose-300 text-rose-600 hover:bg-rose-50 font-bold py-3 rounded-xl text-xs transition flex items-center justify-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span>Keluar dari Akun Dokter</span>
            </button>
        </form>
    </div>
</div>
@endsection
