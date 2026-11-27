@extends('layouts.doctor')

@section('title', 'Pengaturan & Preferensi')

@section('content')
<div class="space-y-5">
    <h2 class="text-base font-bold text-slate-800">Pengaturan & Preferensi Dokter</h2>

    <form action="{{ route('settings.update') }}" method="POST" class="space-y-4"
        data-confirm="Simpan pengaturan preferensi dokter?"
        data-confirm-title="Simpan Pengaturan"
        data-confirm-btn="Ya, Simpan"
        data-confirm-cancel="Tidak">
        @csrf
        @method('PATCH')

        <!-- UKURAN FONT -->
        <div class="bg-white p-4 rounded-xl border border-azra-border space-y-2">
            <label class="block text-xs font-bold text-slate-700">SKALA FONT APLIKASI</label>
            <div class="grid grid-cols-3 gap-2">
                <label class="border border-azra-border rounded-lg p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white">
                    <input type="radio" name="font_scale" value="normal" class="hidden" {{ ($settings->font_scale ?? 'normal') == 'normal' ? 'checked' : '' }}>
                    <span class="text-xs font-medium">Normal</span>
                </label>
                <label class="border border-azra-border rounded-lg p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white">
                    <input type="radio" name="font_scale" value="large" class="hidden" {{ ($settings->font_scale ?? '') == 'large' ? 'checked' : '' }}>
                    <span class="text-xs font-medium">Besar</span>
                </label>
                <label class="border border-azra-border rounded-lg p-2.5 text-center cursor-pointer has-[:checked]:bg-azra-pine has-[:checked]:text-white">
                    <input type="radio" name="font_scale" value="extra_large" class="hidden" {{ ($settings->font_scale ?? '') == 'extra_large' ? 'checked' : '' }}>
                    <span class="text-xs font-medium">Sangat Besar</span>
                </label>
            </div>
        </div>

        <!-- NOTIFIKASI & PENGINGAT -->
        <div class="bg-white p-4 rounded-xl border border-azra-border space-y-3">
            <label class="block text-xs font-bold text-slate-700">PENGINGAT JADWAL VISITE</label>
            <div>
                <span class="text-xs text-slate-600 block mb-1">Peringatan sebelum waktu visite:</span>
                <select name="reminder_lead_minutes" class="w-full bg-azra-input border-0 rounded-lg p-2.5 text-xs">
                    <option value="15" {{ ($settings->reminder_lead_minutes ?? 30) == 15 ? 'selected' : '' }}>15 Menit Sebelumnya</option>
                    <option value="30" {{ ($settings->reminder_lead_minutes ?? 30) == 30 ? 'selected' : '' }}>30 Menit Sebelumnya</option>
                    <option value="45" {{ ($settings->reminder_lead_minutes ?? 30) == 45 ? 'selected' : '' }}>45 Menit Sebelumnya</option>
                    <option value="60" {{ ($settings->reminder_lead_minutes ?? 30) == 60 ? 'selected' : '' }}>60 Menit Sebelumnya</option>
                </select>
            </div>

            <div class="pt-2 flex items-center justify-between border-t border-slate-100">
                <span class="text-xs text-slate-700 font-medium">Suara Notifikasi Pengingat</span>
                <input type="checkbox" name="reminder_sound_enabled" value="1" class="w-4 h-4 text-azra-pine rounded focus:ring-azra-pine" {{ ($settings->reminder_sound_enabled ?? true) ? 'checked' : '' }}>
            </div>
        </div>

        <!-- PRIVASI JASMED -->
        <div class="bg-white p-4 rounded-xl border border-azra-border flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-800">Sembunyikan Nominal Jasmed</p>
                <p class="text-[11px] text-slate-500">Samarkan angka nominal secara bawaan</p>
            </div>
            <input type="checkbox" name="hide_jasmed_amount" value="1" class="w-4 h-4 text-azra-pine rounded focus:ring-azra-pine" {{ ($settings->hide_jasmed_amount ?? false) ? 'checked' : '' }}>
        </div>

        <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-2.5 rounded-xl text-xs transition shadow-sm">
            Simpan Pengaturan
        </button>
    </form>

    <div class="pt-4">
        <form action="{{ route('logout') }}" method="POST"
            data-confirm="Apakah Anda yakin ingin keluar dari akun DokterAzra?"
            data-confirm-title="Konfirmasi Keluar Akun"
            data-confirm-btn="Ya, Keluar"
            data-confirm-cancel="Batal"
            data-confirm-type="danger">
            @csrf
            <button type="submit" class="w-full border border-rose-400 text-rose-600 hover:bg-rose-50 font-bold py-2.5 rounded-xl text-xs transition">
                Keluar dari Akun Dokter
            </button>
        </form>
    </div>
</div>
@endsection
