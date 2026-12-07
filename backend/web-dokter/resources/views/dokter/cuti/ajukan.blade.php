@extends('tata-letak.dokter')

@section('title', 'Formulir Cuti Baru')
@section('hide_nav', true)

@section('content')
@php($minLeaveDate = \Carbon\Carbon::tomorrow()->format('Y-m-d'))
<div class="min-h-[calc(100dvh-3.5rem)] flex flex-col gap-3.5">
    <!-- Header Ringkas -->
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center space-x-2.5 min-w-0">
            <a href="{{ route('leaves.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 transition shadow-2xs shrink-0" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="text-base sm:text-lg font-bold text-slate-800 truncate">Formulir Pengajuan Cuti</h2>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-azra-mint text-azra-pine border border-azra-pine/20 tabular-nums">
                Sisa Kuota: {{ $doctor->annual_leave_quota ?? 0 }} Hari
            </span>
            <span id="leaveDurationBadge" class="hidden text-xs font-bold px-2.5 py-1 rounded-full bg-azra-pine text-white"></span>
        </div>
    </div>

    @if($errors->any())
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data" class="flex-1 flex flex-col justify-between gap-4"
        data-confirm="Apakah Anda yakin data cuti dan dokter pengganti sudah benar?"
        data-confirm-title="Konfirmasi Pengajuan Cuti"
        data-confirm-btn="Ya, Kirim"
        data-confirm-cancel="Periksa Lagi">
        @csrf

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3.5">
            <!-- 1. Tanggal Cuti (H+1 Realtime) -->
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="start_date" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                    <input type="date" name="start_date" id="start_date" required min="{{ $minLeaveDate }}" value="{{ old('start_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                    <input type="date" name="end_date" id="end_date" required min="{{ $minLeaveDate }}" value="{{ old('end_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                </div>
            </div>

            <!-- 2. Kategori Alasan -->
            <div>
                <label for="leave_category" class="block text-xs font-bold text-slate-700 mb-1">Kategori Alasan <span class="text-rose-500">*</span></label>
                <select name="leave_reason_category" id="leave_category" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                    <option value="">-</option>
                    <option value="seminar" {{ old('leave_reason_category') == 'seminar' ? 'selected' : '' }}>Seminar</option>
                    <option value="ibadah" {{ old('leave_reason_category') == 'ibadah' ? 'selected' : '' }}>Ibadah</option>
                    <option value="liburan" {{ old('leave_reason_category') == 'liburan' ? 'selected' : '' }}>Liburan</option>
                    <option value="keluarga" {{ old('leave_reason_category') == 'keluarga' ? 'selected' : '' }}>Keluarga</option>
                    <option value="sakit" {{ old('leave_reason_category') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="pendidikan" {{ old('leave_reason_category') == 'pendidikan' ? 'selected' : '' }}>Pendidikan</option>
                    <option value="lainnya" {{ old('leave_reason_category') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>

            <!-- Alasan Lainnya (Kondisional) -->
            <div id="custom_reason_wrapper" style="{{ old('leave_reason_category') === 'lainnya' ? '' : 'display: none;' }}">
                <label for="custom_reason_input" class="block text-xs font-bold text-slate-700 mb-1">Alasan Lainnya <span class="text-rose-500">*</span></label>
                <input type="text" name="custom_leave_reason" id="custom_reason_input" value="{{ old('custom_leave_reason') }}"
                    placeholder="Tuliskan alasan cuti..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
            </div>

            <!-- 3. Dokter Pengganti (Boleh sama untuk Poli & IGD/Visite) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="poli_replacement_select" class="block text-xs font-bold text-slate-700 mb-1">Pengganti Poli <span class="text-rose-500">*</span></label>
                    <select name="poli_replacement_doctor_id" id="poli_replacement_select" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                        <option value="">-</option>
                        @foreach($replacementDoctors as $rd)
                            <option value="{{ $rd->id }}" {{ old('poli_replacement_doctor_id') == $rd->id ? 'selected' : '' }}>
                                {{ $rd->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="igd_replacement_select" class="block text-xs font-bold text-slate-700 mb-1">Pengganti IGD & Visite <span class="text-rose-500">*</span></label>
                    <select name="igd_visite_replacement_doctor_id" id="igd_replacement_select" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                        <option value="">-</option>
                        @foreach($replacementDoctors as $rd)
                            <option value="{{ $rd->id }}" {{ old('igd_visite_replacement_doctor_id') == $rd->id ? 'selected' : '' }}>
                                {{ $rd->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- 4. Unggah Berkas Bukti (Dengan tombol Ganti & Hapus) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Berkas Bukti / Surat <span class="text-rose-500">*</span></label>
                <div class="border border-dashed border-azra-pine/40 rounded-xl px-3.5 py-2.5 bg-azra-mint/15 transition">
                    <input type="file" name="attachment" id="attachment_input" accept=".pdf,.jpg,.jpeg,.png" required
                        class="hidden"
                        onchange="handleFileSelect(this)">

                    <div id="upload_prompt" onclick="document.getElementById('attachment_input').click()" class="flex items-center justify-between gap-2 cursor-pointer">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-azra-mint text-azra-pine flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                </svg>
                            </span>
                            <span class="text-xs font-semibold text-slate-700 truncate">Pilih berkas (PDF/JPG/PNG, maks 5 MB)</span>
                        </div>
                        <span class="text-[11px] font-bold text-azra-pine shrink-0">Unggah</span>
                    </div>

                    <div id="file_selected_info" class="hidden flex items-center justify-between gap-2 text-left">
                        <div class="flex items-center space-x-2 min-w-0">
                            <svg class="w-4 h-4 text-azra-pine shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <div class="min-w-0">
                                <span id="file_name_display" class="text-xs font-semibold text-slate-700 truncate block"></span>
                                <span id="file_size_display" class="text-[10px] text-slate-500 block"></span>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1.5 shrink-0">
                            <button type="button" onclick="replaceAttachmentFile()" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-azra-pine hover:bg-azra-mint/50 text-[11px] font-bold cursor-pointer transition">
                                Ganti
                            </button>
                            <button type="button" onclick="removeAttachmentFile()" class="px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-bold cursor-pointer transition">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" id="submitLeaveBtn" disabled
            class="w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm mt-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
            <span>Kirim Pengajuan Cuti</span>
        </button>
    </form>
</div>

<script>
    const categorySelect = document.getElementById('leave_category');
    const customReasonWrapper = document.getElementById('custom_reason_wrapper');
    const customReasonInput = document.getElementById('custom_reason_input');

    function toggleCustomReason() {
        if (categorySelect.value === 'lainnya') {
            customReasonWrapper.style.display = 'block';
            customReasonInput.setAttribute('required', 'required');
        } else {
            customReasonWrapper.style.display = 'none';
            customReasonInput.removeAttribute('required');
        }
    }

    categorySelect.addEventListener('change', toggleCustomReason);
    toggleCustomReason();

    // Tanggal cuti dimulai dari H+1 realtime & hitung durasi otomatis
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const durationBadge = document.getElementById('leaveDurationBadge');
    const realtimeMinDate = "{{ $minLeaveDate }}";

    function updateDurationBadge() {
        if (!durationBadge || !startDateInput || !endDateInput) return;
        if (startDateInput.value && endDateInput.value && endDateInput.value >= startDateInput.value) {
            const start = new Date(startDateInput.value + 'T00:00:00');
            const end = new Date(endDateInput.value + 'T00:00:00');
            const diffDays = Math.round((end - start) / (1000 * 60 * 60 * 24)) + 1;
            durationBadge.textContent = `Durasi: ${diffDays} Hari`;
            durationBadge.classList.remove('hidden');
        } else {
            durationBadge.classList.add('hidden');
        }
    }

    if (startDateInput && endDateInput) {
        startDateInput.addEventListener('change', () => {
            const minEnd = startDateInput.value && startDateInput.value > realtimeMinDate
                ? startDateInput.value
                : realtimeMinDate;
            endDateInput.min = minEnd;
            if (endDateInput.value && endDateInput.value < minEnd) {
                endDateInput.value = minEnd;
            }
            updateDurationBadge();
        });
        endDateInput.addEventListener('change', updateDurationBadge);
        updateDurationBadge();
    }

    const poliSelect = document.getElementById('poli_replacement_select');
    const igdSelect = document.getElementById('igd_replacement_select');
    const attachmentInput = document.getElementById('attachment_input');
    const submitLeaveBtn = document.getElementById('submitLeaveBtn');

    function handleFileSelect(input) {
        const prompt = document.getElementById('upload_prompt');
        const info = document.getElementById('file_selected_info');
        const nameDisplay = document.getElementById('file_name_display');
        const sizeDisplay = document.getElementById('file_size_display');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            nameDisplay.textContent = file.name;
            sizeDisplay.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            prompt.classList.add('hidden');
            info.classList.remove('hidden');
        } else {
            prompt.classList.remove('hidden');
            info.classList.add('hidden');
        }
        validateLeaveFormReady();
    }

    function replaceAttachmentFile() {
        if (attachmentInput) {
            attachmentInput.click();
        }
    }

    function removeAttachmentFile() {
        if (attachmentInput) {
            attachmentInput.value = '';
            handleFileSelect(attachmentInput);
        }
    }

    function validateLeaveFormReady() {
        if (!submitLeaveBtn) return;

        const hasStart = startDateInput && startDateInput.value.trim() !== '';
        const hasEnd = endDateInput && endDateInput.value.trim() !== '';
        const hasCategory = categorySelect && categorySelect.value.trim() !== '';
        const hasCustomReason = categorySelect.value !== 'lainnya' || (customReasonInput && customReasonInput.value.trim().length > 0);
        const hasPoli = poliSelect && poliSelect.value.trim() !== '';
        const hasIgd = igdSelect && igdSelect.value.trim() !== '';
        const hasFile = attachmentInput && attachmentInput.files && attachmentInput.files.length > 0;

        const isReady = hasStart && hasEnd && hasCategory && hasCustomReason && hasPoli && hasIgd && hasFile;

        if (isReady) {
            submitLeaveBtn.disabled = false;
            submitLeaveBtn.className = 'w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer text-sm mt-auto';
        } else {
            submitLeaveBtn.disabled = true;
            submitLeaveBtn.className = 'w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm mt-auto';
        }
    }

    [startDateInput, endDateInput, categorySelect, customReasonInput, poliSelect, igdSelect, attachmentInput].forEach(el => {
        if (el) {
            el.addEventListener('change', validateLeaveFormReady);
            el.addEventListener('input', validateLeaveFormReady);
        }
    });

    validateLeaveFormReady();
</script>
@endsection
