@extends('layouts.doctor')

@section('title', 'Formulir Cuti Baru')

@section('content')
<div class="space-y-4">
    <div class="flex items-center space-x-2">
        <a href="{{ route('leaves.index') }}" class="text-slate-500 hover:text-azra-pine">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h2 class="text-base font-bold text-slate-800">Formulir Pengajuan Cuti</h2>
    </div>

    @if($errors->any())
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <!-- Profil Singkat -->
        <div class="bg-white p-3.5 rounded-xl border border-azra-border flex justify-between items-center">
            <div>
                <p class="font-bold text-xs text-slate-800">{{ $doctor->full_name }}</p>
                <p class="text-[11px] text-slate-500">{{ $doctor->specialty }}</p>
            </div>
            <span class="bg-azra-mint text-azra-pine text-xs font-bold px-2.5 py-1 rounded">
                Sisa: {{ $doctor->annual_leave_quota }} Hari
            </span>
        </div>

        <!-- Rentang Tanggal -->
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">RENTANG TANGGAL CUTI</label>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <span class="text-[10px] text-slate-500">Tanggal Mulai</span>
                    <input type="date" name="start_date" required min="{{ date('Y-m-d') }}" value="{{ old('start_date', date('Y-m-d', strtotime('+3 days'))) }}"
                        class="w-full bg-white border border-azra-border rounded-lg p-2 text-xs focus:ring-1 focus:ring-azra-pine">
                </div>
                <div>
                    <span class="text-[10px] text-slate-500">Tanggal Selesai</span>
                    <input type="date" name="end_date" required min="{{ date('Y-m-d') }}" value="{{ old('end_date', date('Y-m-d', strtotime('+5 days'))) }}"
                        class="w-full bg-white border border-azra-border rounded-lg p-2 text-xs focus:ring-1 focus:ring-azra-pine">
                </div>
            </div>
        </div>

        <!-- Alasan Cuti -->
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">KATEGORI ALASAN</label>
            <select name="leave_reason_category" id="leave_category" required
                class="w-full bg-white border border-azra-border rounded-lg p-2.5 text-xs focus:ring-1 focus:ring-azra-pine">
                <option value="seminar">Seminar / Konferensi</option>
                <option value="ibadah">Ibadah</option>
                <option value="liburan">Liburan</option>
                <option value="keluarga">Keluarga</option>
                <option value="sakit">Sakit</option>
                <option value="pendidikan">Pendidikan</option>
                <option value="lainnya">Lainnya</option>
            </select>
        </div>

        <!-- Custom Reason (Required if lainnya) -->
        <div id="custom_reason_wrapper">
            <label class="block text-xs font-bold text-slate-700 mb-1">Detail Alasan (Wajib jika Lainnya)</label>
            <input type="text" name="custom_leave_reason" id="custom_reason_input"
                placeholder="Tuliskan keterangan detail alasan cuti..."
                class="w-full bg-white border border-azra-border rounded-lg p-2.5 text-xs focus:ring-1 focus:ring-azra-pine">
        </div>

        <!-- Dokter Pengganti (Cross-Covering) -->
        <div class="space-y-3 pt-1">
            <label class="block text-xs font-bold text-slate-700">DOKTER PENGGANTI (TIDAK BOLEH DIRI SENDIRI)</label>
            <div>
                <span class="text-[11px] text-slate-600 font-medium">1. Pengganti Praktik Poli:</span>
                <select name="poli_replacement_doctor_id" required class="w-full bg-white border border-azra-border rounded-lg p-2 text-xs mt-1">
                    @foreach($replacementDoctors as $rd)
                        <option value="{{ $rd->id }}">{{ $rd->full_name }} ({{ $rd->specialty }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <span class="text-[11px] text-slate-600 font-medium">2. Pengganti Konsul IGD & Visite:</span>
                <select name="igd_visite_replacement_doctor_id" required class="w-full bg-white border border-azra-border rounded-lg p-2 text-xs mt-1">
                    @foreach($replacementDoctors as $rd)
                        <option value="{{ $rd->id }}">{{ $rd->full_name }} ({{ $rd->specialty }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Unggah Berkas Bukti -->
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">UNGGAH BERKAS BUKTI / SURAT (MAKS 5 MB)</label>
            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"
                class="w-full bg-white border border-azra-border rounded-lg p-2 text-xs file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-azra-mint file:text-azra-pine">
            <p class="text-[10px] text-slate-400 mt-1">Format didukung: PDF, JPG, JPEG, PNG (Maksimal 5 MB)</p>
        </div>

        <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3 rounded-xl transition shadow-md shadow-azra-pine/20">
            Kirim Pengajuan Cuti
        </button>
    </form>
</div>
@endsection
