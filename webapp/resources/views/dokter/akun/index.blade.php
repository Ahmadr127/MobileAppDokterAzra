@extends('tata-letak.dokter')

@section('title', 'Profil & Pengaturan Akun')

@section('content')
<div class="space-y-5 pb-8">
    <!-- PREFERENSI & PENGATURAN -->
    <form action="{{ route('account.update') }}" method="POST" class="space-y-4"
        data-confirm="Apakah Anda yakin ingin menyimpan perubahan pengaturan dan preferensi akun ini?"
        data-confirm-title="Simpan Preferensi Akun"
        data-confirm-btn="Ya, Simpan"
        data-confirm-cancel="Tidak">
        @csrf
        @method('PATCH')

        <!-- SKALA FONT APLIKASI -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs space-y-2.5">
            <div class="flex justify-between items-center gap-2">
                <label class="block text-sm font-bold text-slate-800">Skala Font Aplikasi</label>
                <span class="text-[11px] text-slate-400 font-medium">Berlaku di seluruh halaman</span>
            </div>
            <div class="grid grid-cols-3 gap-1.5 bg-slate-100 p-1 rounded-xl">
                <label class="py-2 px-2 rounded-lg text-center cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-800 has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:font-bold has-[:checked]:shadow-xs transition">
                    <input type="radio" name="font_scale" value="normal" class="hidden" {{ ($settings->font_scale ?? 'normal') == 'normal' ? 'checked' : '' }}>
                    <span>Normal</span>
                </label>
                <label class="py-2 px-2 rounded-lg text-center cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-800 has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:font-bold has-[:checked]:shadow-xs transition">
                    <input type="radio" name="font_scale" value="large" class="hidden" {{ ($settings->font_scale ?? '') == 'large' ? 'checked' : '' }}>
                    <span>Besar</span>
                </label>
                <label class="py-2 px-2 rounded-lg text-center cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-800 has-[:checked]:bg-azra-pine has-[:checked]:text-white has-[:checked]:font-bold has-[:checked]:shadow-xs transition">
                    <input type="radio" name="font_scale" value="extra_large" class="hidden" {{ ($settings->font_scale ?? '') == 'extra_large' ? 'checked' : '' }}>
                    <span>Sangat Besar</span>
                </label>
            </div>
        </div>

        <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl text-sm transition shadow-sm flex items-center justify-center space-x-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>Simpan Perubahan Akun & Preferensi</span>
        </button>
    </form>

    <!-- KELUAR DARI AKUN DOKTER -->
    <div class="pt-1">
        <form action="{{ route('logout') }}" method="POST"
            data-confirm="Apakah Anda yakin ingin keluar dari akun Portal DokterAzra?"
            data-confirm-title="Konfirmasi Keluar Akun"
            data-confirm-btn="Ya, Keluar"
            data-confirm-cancel="Batal"
            data-confirm-type="danger">
            @csrf
            <button type="submit" class="w-full border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold py-3 rounded-xl text-sm transition flex items-center justify-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span>Keluar dari Akun Dokter</span>
            </button>
        </form>
    </div>
</div>
@endsection
