@props([
    'formAction',
    'roles',
    'workflow' => null,
])

@php
    $isEdit = $workflow !== null;
    $initialSteps = old('steps');
    if ($initialSteps === null) {
        $initialSteps = $isEdit
            ? $workflow->steps->map(fn ($s) => [
                'name' => $s->name,
                'role_id' => $s->role_id,
                'is_required' => $s->is_required ? 1 : 0,
            ])->values()->all()
            : [['name' => '', 'role_id' => '', 'is_required' => 1]];
    }
@endphp

<x-forms.validation-errors />

<form action="{{ $formAction }}" method="POST" class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-200"
    data-confirm="{{ $isEdit ? 'Simpan perubahan template workflow approval ini?' : 'Simpan template workflow approval baru ini?' }}"
    data-confirm-title="{{ $isEdit ? 'Konfirmasi Ubah Workflow' : 'Konfirmasi Tambah Workflow' }}"
    data-confirm-btn="{{ $isEdit ? 'Ya, Simpan Perubahan' : 'Ya, Simpan Workflow' }}"
    data-confirm-cancel="Tidak">
    @csrf
    @if($isEdit)
        @method('PATCH')
    @endif

    <!-- Bagian 1: Informasi Workflow -->
    <div class="p-5 sm:p-6 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Informasi Workflow Approval</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Atur nama, deskripsi, status aktif, serta aturan durasi cuti (opsional).</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="wfName" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Workflow <span class="text-rose-500">*</span></label>
                <input id="wfName" type="text" name="name" value="{{ old('name', $workflow->name ?? '') }}" required
                    placeholder="Contoh: Persetujuan Cuti Dokter Standar"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="wfDescription" class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Singkat</label>
                <input id="wfDescription" type="text" name="description" value="{{ old('description', $workflow->description ?? '') }}"
                    placeholder="Contoh: Alur persetujuan 2 tingkat Manajer dan Direktur"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="wfMinDays" class="block text-xs font-bold text-slate-700 mb-1.5">Minimal Durasi Cuti (Hari, Opsional)</label>
                <input id="wfMinDays" type="number" name="min_duration_days" min="1" max="365"
                    value="{{ old('min_duration_days', $workflow->min_duration_days ?? '') }}"
                    placeholder="Kosongkan jika berlaku semua durasi"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="wfMaxDays" class="block text-xs font-bold text-slate-700 mb-1.5">Maksimal Durasi Cuti (Hari, Opsional)</label>
                <input id="wfMaxDays" type="number" name="max_duration_days" min="1" max="365"
                    value="{{ old('max_duration_days', $workflow->max_duration_days ?? '') }}"
                    placeholder="Kosongkan jika tanpa batas atas"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-6 pt-1 text-xs">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                    {{ old('is_active', $workflow->is_active ?? true) ? 'checked' : '' }}
                    class="rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                <span class="font-semibold text-slate-700">Aktifkan workflow ini</span>
            </label>
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="hidden" name="is_default" value="0">
                <input type="checkbox" name="is_default" value="1"
                    {{ old('is_default', $workflow->is_default ?? false) ? 'checked' : '' }}
                    class="rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                <span class="font-semibold text-slate-700">Jadikan workflow default</span>
            </label>
        </div>
    </div>

    <!-- Bagian 2: Langkah-Langkah Approval Dinamis -->
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Langkah-Langkah Approval</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Susun urutan role penyetuju dari langkah 1 hingga langkah final (pemotong kuota cuti).</p>
            </div>
            <button type="button" onclick="addWorkflowStepRow()"
                class="px-3 py-1.5 rounded-xl bg-azra-mint hover:bg-azra-pine text-azra-pine hover:text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Langkah</span>
            </button>
        </div>

        <div id="workflowStepsContainer" class="space-y-3"></div>
    </div>

    <!-- Footer Aksi -->
    <div class="px-5 sm:px-6 py-4 bg-slate-50/70 flex flex-wrap items-center justify-end gap-2">
        <a href="{{ route('dashboard.workflows.index') }}"
            class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
            Batal
        </a>
        <button type="submit"
            class="px-5 py-2.5 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs shadow-xs cursor-pointer transition inline-flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Workflow' }}</span>
        </button>
    </div>
</form>

<script>
    (function () {
        const roles = @json($roles);
        const container = document.getElementById('workflowStepsContainer');
        let stepsState = @json(array_values($initialSteps));

        function escapeAttr(val) {
            return String(val ?? '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function renderSteps() {
            container.innerHTML = '';
            stepsState.forEach((step, idx) => {
                const row = document.createElement('div');
                row.className = 'p-4 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center gap-3';

                const roleOptions = roles.map((r) => {
                    const selected = Number(step.role_id) === Number(r.id) ? 'selected' : '';
                    return `<option value="${r.id}" ${selected}>${escapeAttr(r.display_name)} (${escapeAttr(r.name)})</option>`;
                }).join('');

                row.innerHTML = `
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="w-7 h-7 rounded-full bg-azra-pine text-white font-extrabold text-xs flex items-center justify-center tabular-nums">${idx + 1}</span>
                    </div>
                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Langkah <span class="text-rose-500">*</span></label>
                            <input type="text" name="steps[${idx}][name]" value="${escapeAttr(step.name)}" required
                                placeholder="Contoh: Manajer / Kepala SMF / Direktur"
                                oninput="updateWorkflowStepField(${idx}, 'name', this.value)"
                                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Role Penyetuju <span class="text-rose-500">*</span></label>
                            <select name="steps[${idx}][role_id]" required
                                onchange="updateWorkflowStepField(${idx}, 'role_id', this.value)"
                                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                                <option value="">- Pilih Role -</option>
                                ${roleOptions}
                            </select>
                        </div>
                    </div>
                    <input type="hidden" name="steps[${idx}][is_required]" value="1">
                    <div class="flex items-center gap-1 shrink-0 self-end sm:self-center">
                        <button type="button" onclick="moveWorkflowStep(${idx}, -1)" ${idx === 0 ? 'disabled' : ''}
                            title="Geser Naik"
                            class="h-8 w-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine disabled:opacity-35 cursor-pointer inline-flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                        </button>
                        <button type="button" onclick="moveWorkflowStep(${idx}, 1)" ${idx === stepsState.length - 1 ? 'disabled' : ''}
                            title="Geser Turun"
                            class="h-8 w-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine disabled:opacity-35 cursor-pointer inline-flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <button type="button" onclick="removeWorkflowStepRow(${idx})" ${stepsState.length <= 1 ? 'disabled' : ''}
                            title="Hapus Langkah"
                            class="h-8 w-8 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 disabled:opacity-35 cursor-pointer inline-flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                `;
                container.appendChild(row);
            });
        }

        window.updateWorkflowStepField = function (idx, field, val) {
            if (stepsState[idx]) stepsState[idx][field] = val;
        };

        window.addWorkflowStepRow = function () {
            stepsState.push({ name: '', role_id: '', is_required: 1 });
            renderSteps();
        };

        window.removeWorkflowStepRow = function (idx) {
            if (stepsState.length <= 1) return;
            stepsState.splice(idx, 1);
            renderSteps();
        };

        window.moveWorkflowStep = function (idx, dir) {
            const target = idx + dir;
            if (target < 0 || target >= stepsState.length) return;
            const tmp = stepsState[idx];
            stepsState[idx] = stepsState[target];
            stepsState[target] = tmp;
            renderSteps();
        };

        renderSteps();
    })();
</script>
