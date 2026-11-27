@extends('layouts.doctor')

@section('title', 'Formulir Cuti')

@section('header_content')
<div class="flex items-center space-x-2">
    <a href="{{ route('leaves.index') }}" class="p-1 text-slate-500 hover:text-azra-pine">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
    </a>
    <h1 class="text-sm font-bold text-azra-dark">Formulir Cuti</h1>
</div>
@endsection

@section('content')
<form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf

    <!-- Profil Dokter Card -->
    <div class="bg-white p-3.5 rounded-2xl border border-azra-border flex justify-between items-center">
        <div>
            <p class="text-[10px] text-slate-400 uppercase font-semibold">NAMA DOKTER SPESIALIS</p>
            <p class="font-extrabold text-xs text-slate-800 mt-0.5">{{ $doctor->full_name }}</p>
            <p class="text-[11px] text-slate-500">{{ $doctor->specialty }}</p>
        </div>
        <span class="bg-azra-mint text-azra-pine text-xs font-extrabold px-2.5 py-1 rounded-lg">
            Sisa: {{ $doctor->annual_leave_quota }} Hari
        </span>
    </div>

    <!-- Rentang Tanggal Cuti -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">RENTANG TANGGAL CUTI</label>
        <div class="grid grid-cols-2 gap-2">
            <div class="bg-white p-2.5 rounded-xl border border-azra-border">
                <span class="text-[10px] text-slate-400 block">Tanggal Mulai</span>
                <input type="date" name="start_date" required min="{{ date('Y-m-d') }}" value="{{ old('start_date', date('Y-m-d', strtotime('+3 days'))) }}"
                    class="w-full bg-transparent border-0 p-0 text-xs font-bold text-slate-800 focus:ring-0 mt-0.5">
            </div>
            <div class="bg-white p-2.5 rounded-xl border border-azra-border">
                <span class="text-[10px] text-slate-400 block">Tanggal Selesai</span>
                <input type="date" name="end_date" required min="{{ date('Y-m-d') }}" value="{{ old('end_date', date('Y-m-d', strtotime('+5 days'))) }}"
                    class="w-full bg-transparent border-0 p-0 text-xs font-bold text-slate-800 focus:ring-0 mt-0.5">
            </div>
        </div>
    </div>

    <!-- Alasan Cuti (Chips Selection) -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">ALASAN CUTI</label>
        <div class="flex flex-wrap gap-2" id="categoryChips">
            @foreach(['Ibadah', 'Liburan', 'Seminar', 'Pendidikan', 'Keluarga', 'Sakit', 'Lainnya'] as $cat)
                <label class="cursor-pointer">
                    <input type="radio" name="leave_reason_category" value="{{ strtolower($cat) }}" class="hidden peer" {{ $cat == 'Seminar' ? 'checked' : '' }} onchange="toggleCustomReason(this.value)">
                    <span class="inline-block px-3.5 py-1.5 rounded-full text-xs font-semibold border border-azra-border bg-white text-slate-700 peer-checked:bg-azra-pine peer-checked:text-white peer-checked:border-azra-pine transition">
                        {{ $cat }}
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- Custom Reason Input -->
    <div id="customReasonWrapper" class="hidden">
        <label class="block text-xs font-bold text-slate-700 mb-1">Detail Alasan (Wajib jika Lainnya)</label>
        <input type="text" name="custom_leave_reason" id="customReasonInput"
            placeholder="Tuliskan keterangan detail alasan cuti..."
            class="w-full bg-white border border-azra-border rounded-xl p-3 text-xs focus:ring-2 focus:ring-azra-pine focus:outline-none">
    </div>

    <!-- Dokter Pengganti (Cross-Covering) -->
    <div class="space-y-3 pt-1">
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">DOKTER YANG MENGGANTIKAN</label>
        <div>
            <span class="text-xs text-slate-700 font-semibold">1. Pengganti Praktik Poli:</span>
            <select name="poli_replacement_doctor_id" required class="w-full bg-white border border-azra-border rounded-xl p-2.5 text-xs mt-1">
                @foreach($replacementDoctors as $rd)
                    <option value="{{ $rd->id }}">👤 {{ $rd->full_name }} ({{ $rd->specialty }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="text-xs text-slate-700 font-semibold">2. Pengganti Konsul IGD & Visite:</span>
            <select name="igd_visite_replacement_doctor_id" required class="w-full bg-white border border-azra-border rounded-xl p-2.5 text-xs mt-1">
                @foreach($replacementDoctors as $rd)
                    <option value="{{ $rd->id }}">👤 {{ $rd->full_name }} ({{ $rd->specialty }})</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Upload Lampiran Berkas Bukti -->
    <div>
        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">FOTO FORMULIR PERSETUJUAN / LAMPIRAN RESMI</label>
        <div class="border-2 border-dashed border-azra-border rounded-2xl p-4 bg-white text-center hover:bg-azra-mint/20 transition cursor-pointer relative">
            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full">
            <svg class="w-8 h-8 text-azra-pine mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
            <p class="text-xs font-bold text-slate-700">Unggah Berkas Bukti (PDF, JPG, PNG)</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Maksimal ukuran file 5 MB</p>
        </div>
    </div>

    <!-- Submit Button -->
    <div class="pt-2">
        <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl text-xs transition shadow-md shadow-azra-pine/20">
            Kirim Pengajuan Cuti
        </button>
    </div>
</form>

<script>
    function toggleCustomReason(val) {
        const wrapper = document.getElementById('customReasonWrapper');
        const input = document.getElementById('customReasonInput');
        if (val === 'lainnya') {
            wrapper.classList.remove('hidden');
            input.required = true;
        } else {
            wrapper.classList.add('hidden');
            input.required = false;
        }
    }
</script>
@endsection
