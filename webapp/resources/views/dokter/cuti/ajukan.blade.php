@extends('tata-letak.dokter')

@section('title', 'Formulir Cuti Baru')
@section('hide_nav', true)

@section('content')
@php($minLeaveDate = \Carbon\Carbon::today()->format('Y-m-d'))
<div class="min-h-[calc(100dvh-3.5rem)] flex flex-col gap-3.5">
    <!-- Header Ringkas (Sticky saat scroll) -->
    <div class="sticky top-0 z-30 bg-[#F8FAFC]/95 backdrop-blur-xs py-2 -mx-1 px-1 flex items-center justify-between gap-2">
        <div class="flex items-center space-x-2.5 min-w-0">
            <a href="{{ route('leaves.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 transition shadow-2xs shrink-0" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="text-base sm:text-lg font-bold text-slate-800 truncate">Formulir Pengajuan Cuti</h2>
        </div>
    </div>

    <!-- Kartu Informasi Akun Dokter -->
    <div class="bg-white px-3.5 py-2.5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <div class="text-xs sm:text-sm font-bold text-slate-800 truncate">{{ $doctor->full_name }}</div>
            <div class="text-[11px] text-slate-500 truncate">{{ $doctor->specialty ?? 'Dokter RS Azra' }}</div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-bold">
            <span class="px-2.5 py-1 rounded-lg bg-azra-mint/60 text-azra-pine border border-azra-pine/15 tabular-nums">
                Cuti Terpakai: {{ $usedLeaveDays ?? 0 }} Hari
            </span>
            <span class="px-2.5 py-1 rounded-lg bg-slate-50 text-slate-700 border border-slate-200/80 tabular-nums">
                Durasi Cuti: <span id="leaveDurationBadge">-</span>
            </span>
        </div>
    </div>

    @if($errors->any())
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('leaves.store') }}" method="POST" class="flex-1 flex flex-col gap-4 pb-24"
        data-confirm="Apakah Anda yakin data pengajuan cuti sudah benar?"
        data-confirm-title="Konfirmasi Pengajuan Cuti"
        data-confirm-btn="Ya, Kirim"
        data-confirm-cancel="Periksa Lagi">
        @csrf

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <!-- Pilihan Mode Tanggal Cuti -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Pilih Jenis Tanggal Cuti <span class="text-rose-500">*</span>
                </label>
                <input type="hidden" name="date_mode" id="date_mode" value="{{ old('date_mode', 'range') }}">
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="mode_range_btn"
                        class="px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer">
                        Rentang Tanggal
                    </button>
                    <button type="button" id="mode_dates_btn"
                        class="px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer">
                        Pilih Pertanggal
                    </button>
                </div>
            </div>

            <!-- Opsi 1: 1 & 2. Tanggal Mulai & Tanggal Selesai (Berurutan, mulai Hari H) -->
            <div id="range_dates_wrapper" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="relative" data-date-picker="start_date">
                    <label for="start_date_display" class="block text-xs font-bold text-slate-700 mb-1">
                        1. Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="start_date" id="start_date" min="{{ $minLeaveDate }}" value="{{ old('start_date') }}" required>
                    <button type="button" id="start_date_display"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-left flex items-center justify-between gap-2 text-slate-400 hover:border-azra-pine/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine transition cursor-pointer">
                        <span id="start_date_text" class="truncate">dd/mm/yyyy</span>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </button>
                    <div id="start_date_panel" class="hidden absolute left-0 z-40 mt-1.5 w-68 bg-white border border-slate-200 rounded-2xl shadow-xl p-3"></div>
                </div>
                <div id="end_date_wrapper" class="relative opacity-50 transition-opacity" data-date-picker="end_date">
                    <label for="end_date_display" class="block text-xs font-bold text-slate-700 mb-1">
                        2. Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="end_date" id="end_date" min="{{ $minLeaveDate }}" value="{{ old('end_date') }}" required>
                    <button type="button" id="end_date_display" disabled
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-left flex items-center justify-between gap-2 text-slate-400 hover:border-azra-pine/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:hover:border-slate-300 disabled:cursor-not-allowed transition cursor-pointer">
                        <span id="end_date_text" class="truncate">dd/mm/yyyy</span>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </button>
                    <div id="end_date_panel" class="hidden absolute right-0 sm:left-0 z-40 mt-1.5 w-68 bg-white border border-slate-200 rounded-2xl shadow-xl p-3"></div>
                </div>
            </div>

            <!-- Opsi 2: Pilih Pertanggal (Multi-date) -->
            <div id="multi_dates_wrapper" class="hidden space-y-2.5">
                <div class="relative">
                    <label for="multi_dates_display" class="block text-xs font-bold text-slate-700 mb-1">
                        1. Pilih Tanggal Cuti <span class="text-rose-500">*</span>
                        <span class="font-normal text-slate-400">(klik tanggal satu per satu, misal 1, 5, 7)</span>
                    </label>
                    <button type="button" id="multi_dates_display"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-left flex items-center justify-between gap-2 text-slate-400 hover:border-azra-pine/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine transition cursor-pointer">
                        <span id="multi_dates_text" class="truncate">Pilih satu atau beberapa tanggal</span>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </button>
                    <div id="multi_dates_panel" class="hidden absolute left-0 z-40 mt-1.5 w-72 bg-white border border-slate-200 rounded-2xl shadow-xl p-3"></div>
                </div>
                <div id="multi_dates_chips" class="flex flex-wrap gap-1.5"></div>
                <div id="multi_dates_inputs"></div>
            </div>

            <!-- 3. Kategori Alasan -->
            <div id="category_section" class="opacity-50 transition-opacity">
                <label for="leave_category" class="block text-xs font-bold text-slate-700 mb-1">
                    3. Kategori Alasan <span class="text-rose-500">*</span>
                </label>
                <select name="leave_reason_category" id="leave_category" required disabled
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine disabled:bg-slate-200 disabled:border-slate-300 disabled:text-slate-400 disabled:cursor-not-allowed transition">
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
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
            </div>

            <!-- 4. Dokter Pengganti (3 Pilihan Terpisah & Tidak Mandatory) -->
            <div id="replacement_section" class="space-y-3 pt-1 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">4. Dokter Pengganti <span class="text-[11px] font-normal text-slate-400">(Opsional)</span></span>
                </div>
                <div class="grid grid-cols-1 gap-2.5">
                    <x-dokter.doctor-picker
                        id="poli_replacement_select"
                        name="poli_replacement_doctor_id"
                        label="Pengganti Dokter Poli"
                        :required="false"
                        :selected-doctor="$oldPoliDoctor ?? null"
                        :old-value="old('poli_replacement_doctor_id')" />

                    <x-dokter.doctor-picker
                        id="igd_replacement_select"
                        name="igd_replacement_doctor_id"
                        label="Pengganti Dokter IGD"
                        :required="false"
                        :selected-doctor="$oldIgdDoctor ?? null"
                        :old-value="old('igd_replacement_doctor_id')" />

                    <x-dokter.doctor-picker
                        id="visite_replacement_select"
                        name="visite_replacement_doctor_id"
                        label="Pengganti Dokter Visite"
                        :required="false"
                        :selected-doctor="$oldVisiteDoctor ?? null"
                        :old-value="old('visite_replacement_doctor_id')" />
                </div>
            </div>
        </div>

        <div class="fixed bottom-0 left-1/2 -translate-x-1/2 max-w-2xl w-full bg-[#F8FAFC]/95 backdrop-blur-md border-t border-slate-200/80 px-4 sm:px-6 py-3 z-30 shadow-[0_-4px_20px_rgba(15,23,42,0.05)]">
            <button type="submit" id="submitLeaveBtn" disabled
                class="w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M4.01 6.03l7.51 3.22-7.52-1 .01-2.22m7.5 8.72L4 17.97v-2.22l7.51-1M2.01 3L2 10l15 2-15 2 .01 7L23 12 2.01 3z"/></svg>
                <span>Kirim Pengajuan Cuti</span>
            </button>
        </div>
    </form>
</div>

<script>
    const dateModeInput = document.getElementById('date_mode');
    const modeRangeBtn = document.getElementById('mode_range_btn');
    const modeDatesBtn = document.getElementById('mode_dates_btn');
    const rangeDatesWrapper = document.getElementById('range_dates_wrapper');
    const multiDatesWrapper = document.getElementById('multi_dates_wrapper');
    const multiDatesDisplay = document.getElementById('multi_dates_display');
    const multiDatesText = document.getElementById('multi_dates_text');
    const multiDatesPanel = document.getElementById('multi_dates_panel');
    const multiDatesChips = document.getElementById('multi_dates_chips');
    const multiDatesInputs = document.getElementById('multi_dates_inputs');
    let selectedDatesList = (@json(old('selected_dates', [])) || []).filter(Boolean).sort();

    const startDateInput = document.getElementById('start_date');
    const startDateDisplay = document.getElementById('start_date_display');
    const startDateText = document.getElementById('start_date_text');
    const startDatePanel = document.getElementById('start_date_panel');
    const endDateInput = document.getElementById('end_date');
    const endDateDisplay = document.getElementById('end_date_display');
    const endDateText = document.getElementById('end_date_text');
    const endDatePanel = document.getElementById('end_date_panel');
    const categorySelect = document.getElementById('leave_category');
    const customReasonWrapper = document.getElementById('custom_reason_wrapper');
    const customReasonInput = document.getElementById('custom_reason_input');
    const replacementSection = document.getElementById('replacement_section');
    const durationBadge = document.getElementById('leaveDurationBadge');
    const submitLeaveBtn = document.getElementById('submitLeaveBtn');

    const realtimeMinDate = "{{ $minLeaveDate }}";
    const blockedLeaveRanges = @json($blockedLeaveRanges ?? []);
    const pickerIds = ['poli_replacement_select', 'igd_replacement_select', 'visite_replacement_select'];
    const monthNamesId = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const shortMonthNamesId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const dayNamesId = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    function toYmd(year, monthZeroBased, day) {
        return `${year}-${String(monthZeroBased + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    function formatDisplayDate(ymd) {
        if (!ymd) return 'dd/mm/yyyy';
        const [y, m, d] = ymd.split('-');
        const monthIdx = parseInt(m, 10) - 1;
        const dayNum = parseInt(d, 10);
        if (Number.isNaN(monthIdx) || Number.isNaN(dayNum) || !shortMonthNamesId[monthIdx]) return `${d}/${m}/${y}`;
        return `${dayNum} ${shortMonthNamesId[monthIdx]} ${y}`;
    }

    function isDateBlocked(dateStr) {
        return blockedLeaveRanges.some((r) => {
            if (Array.isArray(r.dates) && r.dates.length > 0) {
                return r.dates.includes(dateStr);
            }
            return dateStr >= r.start && dateStr <= r.end;
        });
    }

    function getMaxEndDateForStart(startStr) {
        if (!startStr) return null;
        let nextBlockedStart = null;
        blockedLeaveRanges.forEach((r) => {
            const dates = (Array.isArray(r.dates) && r.dates.length > 0) ? r.dates : [r.start];
            dates.forEach((dStr) => {
                if (dStr > startStr && (!nextBlockedStart || dStr < nextBlockedStart)) {
                    nextBlockedStart = dStr;
                }
            });
        });
        if (!nextBlockedStart) return null;
        const d = new Date(nextBlockedStart + 'T00:00:00');
        d.setDate(d.getDate() - 1);
        return toYmd(d.getFullYear(), d.getMonth(), d.getDate());
    }

    function findOverlapForRange(startStr, endStr) {
        if (!startStr || !endStr) return null;
        return blockedLeaveRanges.find((r) => {
            if (Array.isArray(r.dates) && r.dates.length > 0) {
                return r.dates.some((d) => d >= startStr && d <= endStr);
            }
            return r.start <= endStr && r.end >= startStr;
        }) || null;
    }

    function syncDateButtonText(inputEl, displayEl, textEl) {
        if (!inputEl || !displayEl || !textEl) return;
        const val = inputEl.value.trim();
        textEl.textContent = val ? formatDisplayDate(val) : 'dd/mm/yyyy';
        displayEl.classList.toggle('text-slate-800', Boolean(val));
        displayEl.classList.toggle('font-medium', Boolean(val));
        displayEl.classList.toggle('text-slate-400', !val);
    }

    function initCalendarPicker(type) {
        const inputEl = type === 'start' ? startDateInput : endDateInput;
        const displayEl = type === 'start' ? startDateDisplay : endDateDisplay;
        const textEl = type === 'start' ? startDateText : endDateText;
        const panelEl = type === 'start' ? startDatePanel : endDatePanel;
        const otherPanelEl = type === 'start' ? endDatePanel : startDatePanel;
        if (!inputEl || !displayEl || !textEl || !panelEl) return;

        const baseDate = new Date((inputEl.value || realtimeMinDate) + 'T00:00:00');
        let viewYear = baseDate.getFullYear();
        let viewMonth = baseDate.getMonth();

        function closeCalendar() {
            panelEl.classList.add('hidden');
        }

        function renderCalendar() {
            const minDate = type === 'start'
                ? realtimeMinDate
                : (startDateInput?.value.trim() || realtimeMinDate);
            const maxDate = type === 'end'
                ? getMaxEndDateForStart(startDateInput?.value.trim() || '')
                : null;
            const selectedVal = inputEl.value.trim();

            const firstDayOfMonth = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

            const minParts = minDate.split('-').map(Number);
            const isPrevDisabled = viewYear < minParts[0] || (viewYear === minParts[0] && viewMonth <= (minParts[1] - 1));

            let html = `
                <div class="flex items-center justify-between mb-2.5">
                    <button type="button" data-cal-prev ${isPrevDisabled ? 'disabled' : ''}
                        class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <span class="text-xs font-bold text-slate-800">${monthNamesId[viewMonth]} ${viewYear}</span>
                    <button type="button" data-cal-next
                        class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400 mb-1">
                    ${dayNamesId.map((d) => `<div>${d}</div>`).join('')}
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs">
            `;

            for (let i = 0; i < firstDayOfMonth; i++) {
                html += '<div></div>';
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const ymd = toYmd(viewYear, viewMonth, day);
                const disabledByMin = ymd < minDate;
                const disabledByMax = maxDate !== null && ymd > maxDate;
                const disabledByLeave = isDateBlocked(ymd);
                const isDisabled = disabledByMin || disabledByMax || disabledByLeave;
                const isSelected = ymd === selectedVal;

                let btnClass = 'h-8 w-full rounded-lg text-xs font-semibold transition flex items-center justify-center ';
                if (isSelected) {
                    btnClass += 'bg-azra-pine text-white shadow-2xs cursor-pointer';
                } else if (disabledByLeave) {
                    btnClass += 'bg-slate-100 text-slate-300 line-through cursor-not-allowed';
                } else if (isDisabled) {
                    btnClass += 'text-slate-300 cursor-not-allowed';
                } else {
                    btnClass += 'text-slate-700 hover:bg-azra-mint hover:text-azra-pine cursor-pointer';
                }

                html += `<button type="button" data-cal-date="${ymd}" ${isDisabled ? 'disabled' : ''} class="${btnClass}">${day}</button>`;
            }

            html += '</div>';
            panelEl.innerHTML = html;

            panelEl.querySelector('[data-cal-prev]')?.addEventListener('click', (e) => {
                e.stopPropagation();
                if (viewMonth === 0) {
                    viewMonth = 11;
                    viewYear -= 1;
                } else {
                    viewMonth -= 1;
                }
                renderCalendar();
            });

            panelEl.querySelector('[data-cal-next]')?.addEventListener('click', (e) => {
                e.stopPropagation();
                if (viewMonth === 11) {
                    viewMonth = 0;
                    viewYear += 1;
                } else {
                    viewMonth += 1;
                }
                renderCalendar();
            });

            panelEl.querySelectorAll('[data-cal-date]:not([disabled])').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    inputEl.value = btn.getAttribute('data-cal-date') || '';
                    syncDateButtonText(inputEl, displayEl, textEl);
                    closeCalendar();
                    syncSequentialFlow();
                });
            });
        }

        displayEl.addEventListener('click', (e) => {
            e.stopPropagation();
            if (displayEl.disabled) return;
            otherPanelEl?.classList.add('hidden');
            const isHidden = panelEl.classList.contains('hidden');
            if (isHidden) {
                const refDateStr = inputEl.value || (type === 'end' ? startDateInput?.value : '') || realtimeMinDate;
                const refDate = new Date(refDateStr + 'T00:00:00');
                viewYear = refDate.getFullYear();
                viewMonth = refDate.getMonth();
                renderCalendar();
                panelEl.classList.remove('hidden');
            } else {
                closeCalendar();
            }
        });

        document.addEventListener('click', (e) => {
            if (!panelEl.contains(e.target) && !displayEl.contains(e.target)) {
                closeCalendar();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeCalendar();
        });
    }

    function toggleCustomReason() {
        if (categorySelect.value === 'lainnya') {
            customReasonWrapper.style.display = 'block';
            customReasonInput.setAttribute('required', 'required');
        } else {
            customReasonWrapper.style.display = 'none';
            customReasonInput.removeAttribute('required');
        }
    }

    function updateDurationBadge() {
        if (!durationBadge) return;
        const mode = dateModeInput?.value || 'range';
        if (mode === 'dates') {
            durationBadge.textContent = selectedDatesList.length > 0 ? `${selectedDatesList.length} Hari` : '-';
            return;
        }
        if (startDateInput && endDateInput && startDateInput.value && endDateInput.value && endDateInput.value >= startDateInput.value) {
            const start = new Date(startDateInput.value + 'T00:00:00');
            const end = new Date(endDateInput.value + 'T00:00:00');
            const diffDays = Math.round((end - start) / (1000 * 60 * 60 * 24)) + 1;
            durationBadge.textContent = `${diffDays} Hari`;
        } else {
            durationBadge.textContent = '-';
        }
    }

    function syncMultiDatesUI() {
        if (!multiDatesChips || !multiDatesInputs || !multiDatesText || !multiDatesDisplay) return;
        selectedDatesList = Array.from(new Set(selectedDatesList)).sort();
        multiDatesInputs.innerHTML = selectedDatesList
            .map((d) => `<input type="hidden" name="selected_dates[]" value="${d}">`)
            .join('');

        if (selectedDatesList.length === 0) {
            multiDatesText.textContent = 'Pilih satu atau beberapa tanggal';
            multiDatesDisplay.classList.add('text-slate-400');
            multiDatesDisplay.classList.remove('text-slate-800', 'font-medium');
            multiDatesChips.innerHTML = '';
        } else {
            multiDatesText.textContent = `${selectedDatesList.length} tanggal dipilih`;
            multiDatesDisplay.classList.remove('text-slate-400');
            multiDatesDisplay.classList.add('text-slate-800', 'font-medium');
            multiDatesChips.innerHTML = selectedDatesList.map((d) => `
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-azra-mint text-azra-pine text-[11px] font-bold">
                    ${formatDisplayDate(d)}
                    <button type="button" data-remove-date="${d}" class="hover:text-rose-600 cursor-pointer">&times;</button>
                </span>
            `).join('');
            multiDatesChips.querySelectorAll('[data-remove-date]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-remove-date');
                    selectedDatesList = selectedDatesList.filter((x) => x !== target);
                    syncMultiDatesUI();
                    syncSequentialFlow();
                });
            });
        }
    }

    function initMultiDatePicker() {
        if (!multiDatesDisplay || !multiDatesPanel) return;
        const base = new Date((selectedDatesList[0] || realtimeMinDate) + 'T00:00:00');
        let viewYear = base.getFullYear();
        let viewMonth = base.getMonth();

        function renderMultiCalendar() {
            const firstDayOfMonth = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const minParts = realtimeMinDate.split('-').map(Number);
            const isPrevDisabled = viewYear < minParts[0] || (viewYear === minParts[0] && viewMonth <= (minParts[1] - 1));

            let html = `
                <div class="flex items-center justify-between mb-2.5">
                    <button type="button" data-mcal-prev ${isPrevDisabled ? 'disabled' : ''}
                        class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <span class="text-xs font-bold text-slate-800">${monthNamesId[viewMonth]} ${viewYear}</span>
                    <button type="button" data-mcal-next
                        class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400 mb-1">
                    ${dayNamesId.map((d) => `<div>${d}</div>`).join('')}
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs">
            `;
            for (let i = 0; i < firstDayOfMonth; i++) html += '<div></div>';

            for (let day = 1; day <= daysInMonth; day++) {
                const ymd = toYmd(viewYear, viewMonth, day);
                const disabledByMin = ymd < realtimeMinDate;
                const disabledByLeave = isDateBlocked(ymd);
                const isDisabled = disabledByMin || disabledByLeave;
                const isSelected = selectedDatesList.includes(ymd);

                let btnClass = 'h-8 w-full rounded-lg text-xs font-semibold transition flex items-center justify-center ';
                if (isSelected) {
                    btnClass += 'bg-azra-pine text-white shadow-2xs cursor-pointer';
                } else if (disabledByLeave) {
                    btnClass += 'bg-slate-100 text-slate-300 line-through cursor-not-allowed';
                } else if (isDisabled) {
                    btnClass += 'text-slate-300 cursor-not-allowed';
                } else {
                    btnClass += 'text-slate-700 hover:bg-azra-mint hover:text-azra-pine cursor-pointer';
                }
                html += `<button type="button" data-mcal-date="${ymd}" ${isDisabled ? 'disabled' : ''} class="${btnClass}">${day}</button>`;
            }
            html += '</div><div class="mt-2 pt-2 border-t border-slate-100 flex justify-end"><button type="button" data-mcal-done class="px-3 py-1 bg-azra-pine text-white text-[11px] font-bold rounded-lg cursor-pointer">Selesai</button></div>';
            multiDatesPanel.innerHTML = html;

            multiDatesPanel.querySelector('[data-mcal-prev]')?.addEventListener('click', (e) => {
                e.stopPropagation();
                if (viewMonth === 0) { viewMonth = 11; viewYear -= 1; } else { viewMonth -= 1; }
                renderMultiCalendar();
            });
            multiDatesPanel.querySelector('[data-mcal-next]')?.addEventListener('click', (e) => {
                e.stopPropagation();
                if (viewMonth === 11) { viewMonth = 0; viewYear += 1; } else { viewMonth += 1; }
                renderMultiCalendar();
            });
            multiDatesPanel.querySelector('[data-mcal-done]')?.addEventListener('click', (e) => {
                e.stopPropagation();
                multiDatesPanel.classList.add('hidden');
            });
            multiDatesPanel.querySelectorAll('[data-mcal-date]:not([disabled])').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const d = btn.getAttribute('data-mcal-date');
                    if (!d) return;
                    if (selectedDatesList.includes(d)) {
                        selectedDatesList = selectedDatesList.filter((x) => x !== d);
                    } else {
                        selectedDatesList.push(d);
                    }
                    syncMultiDatesUI();
                    renderMultiCalendar();
                    syncSequentialFlow();
                });
            });
        }

        multiDatesDisplay.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = multiDatesPanel.classList.contains('hidden');
            if (isHidden) {
                renderMultiCalendar();
                multiDatesPanel.classList.remove('hidden');
            } else {
                multiDatesPanel.classList.add('hidden');
            }
        });

        document.addEventListener('click', (e) => {
            if (!multiDatesPanel.contains(e.target) && !multiDatesDisplay.contains(e.target)) {
                multiDatesPanel.classList.add('hidden');
            }
        });
    }

    function setPickersDisabled(disabled) {
        if (replacementSection) {
            replacementSection.classList.toggle('opacity-50', disabled);
        }
        pickerIds.forEach((id) => {
            const searchEl = document.getElementById(`${id}_search`);
            const toggleEl = document.getElementById(`${id}_toggle`);
            const clearEl = document.getElementById(`${id}_clear`);
            const panelEl = document.getElementById(`${id}_panel`);
            if (searchEl) {
                searchEl.disabled = disabled;
                searchEl.classList.toggle('bg-slate-200', disabled);
                searchEl.classList.toggle('border-slate-300', disabled);
                searchEl.classList.toggle('cursor-not-allowed', disabled);
                searchEl.classList.toggle('bg-slate-50', !disabled);
                searchEl.classList.toggle('border-slate-200', !disabled);
            }
            if (toggleEl) toggleEl.disabled = disabled;
            if (clearEl) clearEl.disabled = disabled;
            if (disabled && panelEl) panelEl.classList.add('hidden');
        });
    }

    function setDateMode(mode) {
        if (!dateModeInput) return;
        dateModeInput.value = mode;
        const isDates = mode === 'dates';
        if (modeRangeBtn) {
            modeRangeBtn.className = `px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer ${!isDates ? 'bg-azra-pine text-white border-azra-pine' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'}`;
        }
        if (modeDatesBtn) {
            modeDatesBtn.className = `px-3 py-2 rounded-xl border text-xs font-bold transition cursor-pointer ${isDates ? 'bg-azra-pine text-white border-azra-pine' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'}`;
        }
        rangeDatesWrapper?.classList.toggle('hidden', isDates);
        multiDatesWrapper?.classList.toggle('hidden', !isDates);
        if (startDateInput) startDateInput.required = !isDates;
        if (endDateInput) endDateInput.required = !isDates;
        syncMultiDatesUI();
        syncSequentialFlow();
    }

    modeRangeBtn?.addEventListener('click', () => setDateMode('range'));
    modeDatesBtn?.addEventListener('click', () => setDateMode('dates'));

    function syncSequentialFlow() {
        const mode = dateModeInput?.value || 'range';
        const endDateWrapper = document.getElementById('end_date_wrapper');
        const categorySection = document.getElementById('category_section');
        let hasValidDates = false;

        if (mode === 'dates') {
            hasValidDates = selectedDatesList.length > 0 && selectedDatesList.every((d) => d >= realtimeMinDate && !isDateBlocked(d));
        } else {
            const startVal = startDateInput?.value.trim() || '';
            const hasValidStart = startVal !== '' && startVal >= realtimeMinDate && !isDateBlocked(startVal);
            syncDateButtonText(startDateInput, startDateDisplay, startDateText);

            if (endDateWrapper) {
                endDateWrapper.classList.toggle('opacity-50', !hasValidStart);
            }
            if (endDateInput && endDateDisplay) {
                endDateDisplay.disabled = !hasValidStart;
                if (!hasValidStart) {
                    endDateInput.value = '';
                    endDateInput.min = realtimeMinDate;
                    endDatePanel?.classList.add('hidden');
                } else {
                    endDateInput.min = startVal;
                    if (endDateInput.value && (endDateInput.value < startVal || findOverlapForRange(startVal, endDateInput.value))) {
                        endDateInput.value = '';
                    }
                }
                syncDateButtonText(endDateInput, endDateDisplay, endDateText);
            }

            const endVal = endDateInput?.value.trim() || '';
            hasValidDates = hasValidStart
                && endVal !== ''
                && endVal >= startVal
                && !findOverlapForRange(startVal, endVal);
        }

        // Step 3: Kategori Alasan aktif hanya jika Tanggal Mulai & Selesai valid
        if (categorySection) {
            categorySection.classList.toggle('opacity-50', !hasValidDates);
        }
        if (categorySelect) {
            categorySelect.disabled = !hasValidDates;
            if (!hasValidDates) {
                categorySelect.value = '';
            }
        }
        if (customReasonInput) {
            customReasonInput.disabled = !hasValidDates;
        }
        toggleCustomReason();

        const hasCategory = hasValidDates && categorySelect && categorySelect.value.trim() !== '';
        const hasCustomReason = categorySelect?.value !== 'lainnya' || (customReasonInput && customReasonInput.value.trim().length >= 3);
        const hasValidReason = hasCategory && hasCustomReason;

        // Step 4: Pengganti Dokter (opsional) aktif hanya jika Langkah 1-3 sudah terisi
        setPickersDisabled(!hasValidReason);

        updateDurationBadge();

        // Tombol Submit aktif jika Langkah 1-3 sudah valid (pengganti dokter tidak wajib)
        if (submitLeaveBtn) {
            if (hasValidReason) {
                submitLeaveBtn.disabled = false;
                submitLeaveBtn.className = 'w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer text-sm';
            } else {
                submitLeaveBtn.disabled = true;
                submitLeaveBtn.className = 'w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm';
            }
        }
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', syncSequentialFlow);
    }
    if (customReasonInput) {
        customReasonInput.addEventListener('input', syncSequentialFlow);
        customReasonInput.addEventListener('change', syncSequentialFlow);
    }

    initCalendarPicker('start');
    initCalendarPicker('end');
    initMultiDatePicker();
    setDateMode(dateModeInput?.value || 'range');

    const replacementDoctorsUrl = "{{ route('leaves.replacement-doctors') }}";

    function initDoctorPicker(id) {
        const wrapper = document.querySelector(`[data-doctor-picker="${id}"]`);
        const hiddenInput = document.getElementById(id);
        const searchInput = document.getElementById(`${id}_search`);
        const toggleBtn = document.getElementById(`${id}_toggle`);
        const clearBtn = document.getElementById(`${id}_clear`);
        const panel = document.getElementById(`${id}_panel`);
        const spinner = document.getElementById(`${id}_spinner`);
        const listEl = document.getElementById(`${id}_list`);
        const footerEl = document.getElementById(`${id}_footer`);
        if (!wrapper || !hiddenInput || !panel || !searchInput || !listEl) return;

        let currentPage = 1;
        let hasMore = false;
        let isLoading = false;
        let loadedOnce = false;
        let currentQuery = '';
        let selectedName = searchInput.value.trim();
        let debounceTimer = null;
        let abortController = null;

        function updateClearVisibility() {
            if (!clearBtn) return;
            const hasText = searchInput.value.trim() !== '';
            const spinnerActive = spinner && !spinner.classList.contains('hidden');
            clearBtn.classList.toggle('hidden', !hasText || spinnerActive);
        }

        function closePanel() {
            panel.classList.add('hidden');
            searchInput.setAttribute('aria-expanded', 'false');
        }

        function openPanel() {
            if (searchInput.disabled) return;
            document.querySelectorAll('[data-doctor-picker]').forEach((el) => {
                if (el !== wrapper) {
                    const otherId = el.getAttribute('data-doctor-picker');
                    document.getElementById(`${otherId}_panel`)?.classList.add('hidden');
                    document.getElementById(`${otherId}_search`)?.setAttribute('aria-expanded', 'false');
                }
            });
            panel.classList.remove('hidden');
            searchInput.setAttribute('aria-expanded', 'true');
            if (!loadedOnce) {
                const initialQuery = hiddenInput.value ? '' : searchInput.value.trim();
                currentQuery = initialQuery;
                fetchDoctors(currentQuery, 1, false);
            }
        }

        function setSelected(doc) {
            hiddenInput.value = doc ? String(doc.id) : '';
            selectedName = doc ? doc.full_name : '';
            searchInput.value = selectedName;
            searchInput.classList.toggle('font-medium', Boolean(doc));
            updateClearVisibility();
            hiddenInput.dispatchEvent(new Event('change'));
            closePanel();
        }

        function renderEmpty(message) {
            listEl.innerHTML = `<div class="px-3 py-4 text-center text-slate-400">${message}</div>`;
        }

        function appendDoctors(items, append) {
            if (!append) listEl.innerHTML = '';
            if (!append && items.length === 0) {
                renderEmpty('Dokter tidak ditemukan.');
                return;
            }
            const selectedId = hiddenInput.value;
            const frag = document.createDocumentFragment();
            items.forEach((doc) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                const isSelected = String(doc.id) === selectedId;
                btn.className = `w-full px-3 py-2 text-left hover:bg-azra-mint/40 transition flex flex-col cursor-pointer ${isSelected ? 'bg-azra-mint/60 text-azra-pine font-bold' : 'text-slate-700'}`;

                const nameSpan = document.createElement('span');
                nameSpan.className = 'font-semibold truncate';
                nameSpan.textContent = doc.full_name;

                const specSpan = document.createElement('span');
                specSpan.className = 'text-[10px] text-slate-400 truncate';
                specSpan.textContent = doc.specialty || '-';

                btn.appendChild(nameSpan);
                btn.appendChild(specSpan);
                btn.addEventListener('click', () => setSelected(doc));
                frag.appendChild(btn);
            });
            listEl.appendChild(frag);
        }

        async function fetchDoctors(query, page, append) {
            if (isLoading && append) return;
            if (!append && abortController) abortController.abort();
            abortController = new AbortController();
            isLoading = true;

            if (spinner) spinner.classList.remove('hidden');
            updateClearVisibility();
            if (append && footerEl) footerEl.classList.remove('hidden');
            if (!append && !loadedOnce) renderEmpty('Memuat daftar dokter...');

            try {
                const url = new URL(replacementDoctorsUrl, window.location.origin);
                if (query) url.searchParams.set('q', query);
                url.searchParams.set('page', String(page));

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });
                const payload = await res.json();
                loadedOnce = true;
                currentPage = payload.current_page ?? page;
                hasMore = Boolean(payload.has_more);
                appendDoctors(payload.data ?? [], append);
            } catch (err) {
                if (err.name !== 'AbortError' && !append) {
                    renderEmpty('Gagal memuat data dokter.');
                }
            } finally {
                isLoading = false;
                if (spinner) spinner.classList.add('hidden');
                if (footerEl) footerEl.classList.add('hidden');
                updateClearVisibility();
            }
        }

        searchInput.addEventListener('focus', openPanel);
        searchInput.addEventListener('click', openPanel);

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                if (searchInput.disabled) return;
                if (panel.classList.contains('hidden')) {
                    openPanel();
                    searchInput.focus();
                } else {
                    closePanel();
                }
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (searchInput.disabled) return;
                setSelected(null);
                currentQuery = '';
                fetchDoctors('', 1, false);
                openPanel();
                searchInput.focus();
            });
        }

        searchInput.addEventListener('input', () => {
            if (searchInput.disabled) return;
            const val = searchInput.value.trim();
            if (hiddenInput.value && val !== selectedName) {
                hiddenInput.value = '';
                selectedName = '';
                searchInput.classList.remove('font-medium');
                hiddenInput.dispatchEvent(new Event('change'));
            }
            updateClearVisibility();
            if (panel.classList.contains('hidden')) {
                panel.classList.remove('hidden');
                searchInput.setAttribute('aria-expanded', 'true');
            }
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentQuery = val;
                fetchDoctors(currentQuery, 1, false);
            }, 300);
        });

        listEl.addEventListener('scroll', () => {
            if (!hasMore || isLoading) return;
            if (listEl.scrollTop + listEl.clientHeight >= listEl.scrollHeight - 24) {
                fetchDoctors(currentQuery, currentPage + 1, true);
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target)) closePanel();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePanel();
        });
    }

    pickerIds.forEach(initDoctorPicker);
    syncSequentialFlow();
</script>
@endsection
