@extends('layouts.doctor')

@section('title', 'Formulir Cuti Baru')

@section('content')
<div class="space-y-5 pb-6">
    <!-- Header Navigasi -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center space-x-3">
            <a href="{{ route('leaves.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 transition shadow-2xs" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-800">Formulir Pengajuan Cuti</h2>
                <p class="text-xs text-slate-500">Lengkapi seluruh bagian berikut untuk mengirim pengajuan.</p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
        data-confirm="Apakah Anda yakin data cuti dan dokter pengganti yang dipilih sudah lengkap dan benar?"
        data-confirm-title="Konfirmasi Pengajuan Cuti"
        data-confirm-btn="Ya, Kirim Pengajuan"
        data-confirm-cancel="Periksa Lagi">
        @csrf

        <!-- Step 1: Rentang Tanggal -->
        @php($todayDate = \Carbon\Carbon::now()->format('Y-m-d'))
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center space-x-2">
                    <span class="w-6 h-6 rounded-full bg-azra-mint text-azra-pine text-xs font-extrabold flex items-center justify-center">1</span>
                    <h3 class="text-sm font-bold text-slate-800">Waktu Cuti <span class="text-rose-500">*</span></h3>
                </div>
                <span id="leaveDurationBadge" class="hidden text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-azra-mint text-azra-pine"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="start_date" class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="start_date" required min="{{ $todayDate }}" value="{{ old('start_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="end_date" required min="{{ $todayDate }}" value="{{ old('end_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                </div>
            </div>
        </div>

        <!-- Step 2: Alasan Cuti -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="flex items-center space-x-2">
                <span class="w-6 h-6 rounded-full bg-azra-mint text-azra-pine text-xs font-extrabold flex items-center justify-center">2</span>
                <h3 class="text-sm font-bold text-slate-800">Kategori Alasan <span class="text-rose-500">*</span></h3>
            </div>
            <div>
                <select name="leave_reason_category" id="leave_category" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                    <option value="">-- Pilih Kategori Alasan --</option>
                    <option value="seminar" {{ old('leave_reason_category') == 'seminar' ? 'selected' : '' }}>Seminar / Pelatihan</option>
                    <option value="ibadah" {{ old('leave_reason_category') == 'ibadah' ? 'selected' : '' }}>Ibadah (Umroh / Haji)</option>
                    <option value="liburan" {{ old('leave_reason_category') == 'liburan' ? 'selected' : '' }}>Liburan / Keperluan Pribadi</option>
                    <option value="keluarga" {{ old('leave_reason_category') == 'keluarga' ? 'selected' : '' }}>Keluarga</option>
                    <option value="sakit" {{ old('leave_reason_category') == 'sakit' ? 'selected' : '' }}>Sakit / Rawat</option>
                    <option value="pendidikan" {{ old('leave_reason_category') == 'pendidikan' ? 'selected' : '' }}>Pendidikan / Ujian</option>
                    <option value="lainnya" {{ old('leave_reason_category') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>

            <!-- Alasan Lainnya (Hanya muncul jika Kategori = Lainnya) -->
            <div id="custom_reason_wrapper" style="{{ old('leave_reason_category') === 'lainnya' ? '' : 'display: none;' }}">
                <label for="custom_reason_input" class="block text-xs font-semibold text-slate-600 mb-1">Alasan Lainnya <span class="text-rose-500">*</span></label>
                <textarea name="custom_leave_reason" id="custom_reason_input" rows="2"
                    placeholder="Tuliskan keterangan detail alasan lainnya..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">{{ old('custom_leave_reason') }}</textarea>
            </div>
        </div>

        <!-- Step 3: Dokter Pengganti (Cross-Covering) -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="flex items-center space-x-2">
                <span class="w-6 h-6 rounded-full bg-azra-mint text-azra-pine text-xs font-extrabold flex items-center justify-center">3</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Dokter Pengganti <span class="text-rose-500">*</span></h3>
                </div>
            </div>
            <p class="text-xs text-slate-500">Pilih dokter pengganti berbeda untuk praktik poli dan konsul IGD/visite.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="poli_replacement_select" class="block text-xs font-semibold text-slate-600 mb-1">Pengganti Praktik Poli</label>
                    <select name="poli_replacement_doctor_id" id="poli_replacement_select" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                        <option value="">-- Pilih Dokter Pengganti --</option>
                        @foreach($replacementDoctors as $rd)
                            <option value="{{ $rd->id }}" {{ old('poli_replacement_doctor_id') == $rd->id ? 'selected' : '' }}>
                                {{ $rd->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="igd_replacement_select" class="block text-xs font-semibold text-slate-600 mb-1">Pengganti Konsul IGD & Visite</label>
                    <select name="igd_visite_replacement_doctor_id" id="igd_replacement_select" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                        <option value="">-- Pilih Dokter Pengganti --</option>
                        @foreach($replacementDoctors as $rd)
                            <option value="{{ $rd->id }}" {{ old('igd_visite_replacement_doctor_id') == $rd->id ? 'selected' : '' }}>
                                {{ $rd->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Step 4: Unggah Berkas Bukti (Wajib) -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="flex items-center space-x-2">
                <span class="w-6 h-6 rounded-full bg-azra-mint text-azra-pine text-xs font-extrabold flex items-center justify-center">4</span>
                <h3 class="text-sm font-bold text-slate-800">Unggah Berkas Bukti / Surat <span class="text-rose-500">*</span></h3>
            </div>
            <div class="relative border-2 border-dashed border-azra-pine/35 rounded-xl p-5 bg-azra-mint/15 hover:bg-azra-mint/30 transition text-center cursor-pointer">
                <input type="file" name="attachment" id="attachment_input" accept=".pdf,.jpg,.jpeg,.png" required
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                    onchange="handleFileSelect(this)">

                <div id="upload_prompt" class="space-y-2">
                    <div class="w-10 h-10 mx-auto rounded-full bg-azra-mint flex items-center justify-center text-azra-pine">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-bold text-slate-700">Pilih Berkas atau Tarik ke Sini</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Format PDF, JPG, JPEG, PNG (Maksimal 5 MB)</p>
                    </div>
                </div>

                <div id="file_selected_info" class="hidden mt-3 p-2.5 bg-white rounded-xl border border-slate-200 flex items-center justify-between text-left">
                    <div class="flex items-center space-x-2 truncate">
                        <svg class="w-4 h-4 text-azra-pine shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span id="file_name_display" class="text-xs font-semibold text-slate-700 truncate"></span>
                    </div>
                    <span id="file_size_display" class="text-[11px] text-slate-400 shrink-0 ml-2"></span>
                </div>
            </div>
        </div>

        <button type="submit" id="submitLeaveBtn" disabled
            class="w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm">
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

    // Sinkronisasi kalender realtime & hitung durasi cuti otomatis
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const durationBadge = document.getElementById('leaveDurationBadge');
    const realtimeToday = "{{ \Carbon\Carbon::now()->format('Y-m-d') }}";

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
            const minEnd = startDateInput.value && startDateInput.value > realtimeToday
                ? startDateInput.value
                : realtimeToday;
            endDateInput.min = minEnd;
            if (endDateInput.value && endDateInput.value < minEnd) {
                endDateInput.value = minEnd;
            }
            updateDurationBadge();
        });
        endDateInput.addEventListener('change', updateDurationBadge);
        updateDurationBadge();
    }

    // Sinkronisasi pilihan Dokter Pengganti Poli dan IGD agar tidak bentrok & tidak terisi otomatis
    const poliSelect = document.getElementById('poli_replacement_select');
    const igdSelect = document.getElementById('igd_replacement_select');

    function syncReplacementOptions(sourceSelect, targetSelect) {
        const selectedVal = sourceSelect.value;
        if (selectedVal && targetSelect.value === selectedVal) {
            targetSelect.value = '';
        }
        Array.from(targetSelect.options).forEach(opt => {
            if (!opt.value) return;
            const isTaken = selectedVal !== '' && opt.value === selectedVal;
            opt.disabled = isTaken;
            opt.hidden = isTaken;
        });
    }

    if (poliSelect && igdSelect) {
        poliSelect.addEventListener('change', () => syncReplacementOptions(poliSelect, igdSelect));
        igdSelect.addEventListener('change', () => syncReplacementOptions(igdSelect, poliSelect));
        syncReplacementOptions(poliSelect, igdSelect);
        syncReplacementOptions(igdSelect, poliSelect);
    }

    function handleFileSelect(input) {
        const info = document.getElementById('file_selected_info');
        const nameDisplay = document.getElementById('file_name_display');
        const sizeDisplay = document.getElementById('file_size_display');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            nameDisplay.textContent = file.name;
            sizeDisplay.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            info.classList.remove('hidden');
        } else {
            info.classList.add('hidden');
        }
        validateLeaveFormReady();
    }

    // Aktifkan & ubah warna tombol Kirim menjadi hijau hanya jika seluruh isian & berkas sudah lengkap
    const attachmentInput = document.getElementById('attachment_input');
    const submitLeaveBtn = document.getElementById('submitLeaveBtn');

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
            submitLeaveBtn.className = 'w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer text-sm';
        } else {
            submitLeaveBtn.disabled = true;
            submitLeaveBtn.className = 'w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm';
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
