@extends('tata-letak.dokter')

@section('title', 'Formulir Cuti Baru')
@section('hide_nav', true)

@section('content')
@php($minLeaveDate = \Carbon\Carbon::today()->format('Y-m-d'))
<div class="min-h-[calc(100dvh-3.5rem)] flex flex-col gap-3.5">
    <!-- Header Ringkas -->
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center space-x-2.5 min-w-0">
            <a href="{{ route('leaves.index') }}" class="p-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 transition shadow-2xs shrink-0" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="text-base sm:text-lg font-bold text-slate-800 truncate">Formulir Pengajuan Cuti</h2>
        </div>
    </div>

    <!-- Kartu Informasi Akun Dokter -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-full bg-azra-mint text-azra-pine flex items-center justify-center font-bold text-sm shrink-0">
                {{ mb_strtoupper(mb_substr(preg_replace('/^(drg?\.?\s+)/i', '', $doctor->full_name), 0, 1)) ?: 'D' }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-slate-800 truncate">{{ $doctor->full_name }}</div>
                <div class="text-[11px] text-slate-500 truncate">
                    {{ $doctor->specialty ?? 'Dokter RS Azra' }}
                    @if(auth()->user()?->username)
                        <span class="mx-1 text-slate-300">&bull;</span>
                        <span class="font-mono text-slate-400">{{ auth()->user()->username }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2.5 pt-2.5 border-t border-slate-100">
            <div class="bg-azra-mint/50 border border-azra-pine/15 rounded-xl px-3 py-2">
                <div class="text-[10px] font-bold uppercase tracking-wider text-azra-pine/80">Cuti Terpakai</div>
                <div class="text-sm font-extrabold text-azra-pine tabular-nums mt-0.5">{{ $usedLeaveDays ?? 0 }} Hari</div>
            </div>
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Durasi Cuti</div>
                <div id="leaveDurationBadge" class="text-sm font-extrabold text-slate-800 tabular-nums mt-0.5">-</div>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('leaves.store') }}" method="POST" class="flex-1 flex flex-col justify-between gap-4"
        data-confirm="Apakah Anda yakin data pengajuan cuti sudah benar?"
        data-confirm-title="Konfirmasi Pengajuan Cuti"
        data-confirm-btn="Ya, Kirim"
        data-confirm-cancel="Periksa Lagi">
        @csrf

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4">
            <!-- 1 & 2. Tanggal Mulai & Tanggal Selesai (Berurutan, mulai Hari H) -->
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="start_date" class="block text-xs font-bold text-slate-700 mb-1">
                        1. Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="start_date" id="start_date" required min="{{ $minLeaveDate }}" value="{{ old('start_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine">
                </div>
                <div id="end_date_wrapper">
                    <label for="end_date" class="block text-xs font-bold text-slate-700 mb-1">
                        2. Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" name="end_date" id="end_date" required min="{{ $minLeaveDate }}" value="{{ old('end_date') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                </div>
            </div>

            <div id="dateOverlapWarning" class="hidden p-2.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-[11px] font-semibold"></div>

            @if(!empty($blockedLeaveRanges) && count($blockedLeaveRanges) > 0)
                <div class="p-2.5 bg-amber-50/70 border border-amber-200/80 rounded-xl text-[11px] text-amber-800 space-y-1">
                    <div class="font-bold">Tanggal cuti yang sudah diajukan (tidak dapat dipilih ulang):</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($blockedLeaveRanges as $range)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-amber-200 text-[10px] font-semibold text-amber-900">
                                {{ $range['label'] }} ({{ $range['status'] }})
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- 3. Kategori Alasan -->
            <div id="category_section">
                <label for="leave_category" class="block text-xs font-bold text-slate-700 mb-1">
                    3. Kategori Alasan <span class="text-rose-500">*</span>
                </label>
                <select name="leave_reason_category" id="leave_category" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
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

        <button type="submit" id="submitLeaveBtn" disabled
            class="w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm mt-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
            <span>Kirim Pengajuan Cuti</span>
        </button>
    </form>
</div>

<script>
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const categorySelect = document.getElementById('leave_category');
    const customReasonWrapper = document.getElementById('custom_reason_wrapper');
    const customReasonInput = document.getElementById('custom_reason_input');
    const replacementSection = document.getElementById('replacement_section');
    const durationBadge = document.getElementById('leaveDurationBadge');
    const dateOverlapWarning = document.getElementById('dateOverlapWarning');
    const submitLeaveBtn = document.getElementById('submitLeaveBtn');

    const realtimeMinDate = "{{ $minLeaveDate }}";
    const blockedLeaveRanges = @json($blockedLeaveRanges ?? []);
    const pickerIds = ['poli_replacement_select', 'igd_replacement_select', 'visite_replacement_select'];

    function findOverlapForSingleDate(dateStr) {
        if (!dateStr) return null;
        return blockedLeaveRanges.find((r) => dateStr >= r.start && dateStr <= r.end) || null;
    }

    function findOverlapForRange(startStr, endStr) {
        if (!startStr || !endStr) return null;
        return blockedLeaveRanges.find((r) => r.start <= endStr && r.end >= startStr) || null;
    }

    function showOverlapWarning(message) {
        if (!dateOverlapWarning) return;
        if (message) {
            dateOverlapWarning.textContent = message;
            dateOverlapWarning.classList.remove('hidden');
        } else {
            dateOverlapWarning.textContent = '';
            dateOverlapWarning.classList.add('hidden');
        }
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
        if (!durationBadge || !startDateInput || !endDateInput) return;
        if (startDateInput.value && endDateInput.value && endDateInput.value >= startDateInput.value) {
            const start = new Date(startDateInput.value + 'T00:00:00');
            const end = new Date(endDateInput.value + 'T00:00:00');
            const diffDays = Math.round((end - start) / (1000 * 60 * 60 * 24)) + 1;
            durationBadge.textContent = `${diffDays} Hari`;
        } else {
            durationBadge.textContent = '-';
        }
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
            if (searchEl) searchEl.disabled = disabled;
            if (toggleEl) toggleEl.disabled = disabled;
            if (clearEl) clearEl.disabled = disabled;
            if (disabled && panelEl) panelEl.classList.add('hidden');
        });
    }

    function syncSequentialFlow() {
        const startVal = startDateInput?.value.trim() || '';
        const hasValidStart = startVal !== '' && startVal >= realtimeMinDate && !findOverlapForSingleDate(startVal);

        // Step 2: Tanggal Selesai aktif hanya jika Tanggal Mulai valid
        if (endDateInput) {
            endDateInput.disabled = !hasValidStart;
            if (!hasValidStart) {
                endDateInput.value = '';
                endDateInput.min = realtimeMinDate;
            } else {
                endDateInput.min = startVal;
                if (endDateInput.value && endDateInput.value < startVal) {
                    endDateInput.value = '';
                }
            }
        }

        const endVal = endDateInput?.value.trim() || '';
        const hasValidDates = hasValidStart
            && endVal !== ''
            && endVal >= startVal
            && !findOverlapForRange(startVal, endVal);

        // Step 3: Kategori Alasan aktif hanya jika Tanggal Mulai & Selesai valid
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
                submitLeaveBtn.className = 'w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer text-sm mt-auto';
            } else {
                submitLeaveBtn.disabled = true;
                submitLeaveBtn.className = 'w-full bg-slate-300 text-slate-500 cursor-not-allowed font-bold py-3.5 rounded-xl transition flex items-center justify-center space-x-2 text-sm mt-auto';
            }
        }
    }

    if (startDateInput) {
        startDateInput.addEventListener('change', () => {
            const val = startDateInput.value.trim();
            if (val) {
                const overlap = findOverlapForSingleDate(val);
                if (overlap) {
                    showOverlapWarning(`Tanggal ${val} sudah diajukan pada cuti (${overlap.label}). Silakan pilih tanggal lain.`);
                    startDateInput.value = '';
                } else {
                    showOverlapWarning('');
                }
            } else {
                showOverlapWarning('');
            }
            syncSequentialFlow();
        });
    }

    if (endDateInput) {
        endDateInput.addEventListener('change', () => {
            const startVal = startDateInput?.value.trim() || '';
            const endVal = endDateInput.value.trim();
            if (startVal && endVal) {
                const overlap = findOverlapForRange(startVal, endVal);
                if (overlap) {
                    showOverlapWarning(`Rentang tanggal bertabrakan dengan pengajuan cuti (${overlap.label}). Silakan pilih tanggal lain.`);
                    endDateInput.value = '';
                } else {
                    showOverlapWarning('');
                }
            }
            syncSequentialFlow();
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', syncSequentialFlow);
    }
    if (customReasonInput) {
        customReasonInput.addEventListener('input', syncSequentialFlow);
        customReasonInput.addEventListener('change', syncSequentialFlow);
    }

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
