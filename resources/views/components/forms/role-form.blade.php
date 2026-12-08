@props([
    'formAction',
    'permissionsByGroup',
    'role' => null,
    'isSystemRole' => false,
    'selectedPermissionIds' => [],
])

@php
    $isEdit = $role !== null;
    $selectedIds = array_map('intval', (array) old('permissions', $selectedPermissionIds));
@endphp

<x-forms.validation-errors />

<form action="{{ $formAction }}" method="POST" class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-200"
    data-confirm="{{ $isEdit ? 'Apakah Anda yakin ingin menyimpan perubahan role ini?' : 'Apakah Anda yakin ingin menambahkan role baru ini?' }}"
    data-confirm-title="{{ $isEdit ? 'Konfirmasi Ubah Role' : 'Konfirmasi Tambah Role' }}"
    data-confirm-btn="{{ $isEdit ? 'Ya, Simpan Perubahan' : 'Ya, Simpan Role' }}"
    data-confirm-cancel="Tidak">
    @csrf
    @if($isEdit)
        @method('PATCH')
    @endif

    <!-- Bagian 1: Informasi Dasar Role -->
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Informasi Role</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Slug role dibentuk otomatis dari nama tampilan dan dijamin unik.</p>
            </div>
            @if($isEdit)
                <div class="inline-flex items-center gap-1.5 text-[11px]">
                    <span class="text-slate-400">Slug:</span>
                    <span class="px-2 py-0.5 rounded bg-slate-100 font-mono font-semibold text-slate-700">{{ $role->name }}</span>
                    @if($isSystemRole)
                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-bold text-[10px]">Role Sistem</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="roleDisplayName" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Tampilan Role <span class="text-rose-500">*</span></label>
                <input id="roleDisplayName" type="text" name="display_name"
                    value="{{ old('display_name', $role->display_name ?? '') }}" required
                    placeholder="Contoh: Staf Keuangan Unit"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
            <div>
                <label for="roleDescription" class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Singkat</label>
                <input id="roleDescription" type="text" name="description"
                    value="{{ old('description', $role->description ?? '') }}"
                    placeholder="Contoh: Mengelola verifikasi & pencairan jasmed"
                    class="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-azra-pine focus:outline-none rounded-xl px-3 py-2.5 text-xs transition">
            </div>
        </div>
    </div>

    <!-- Bagian 2: Matriks Permission Granular -->
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Hak Akses (Permission)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Centang izin aksi yang boleh dijalankan oleh role ini.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="toggleAllRolePermissions(true)"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine text-[11px] font-bold cursor-pointer transition">
                    Pilih Semua
                </button>
                <button type="button" onclick="toggleAllRolePermissions(false)"
                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 text-[11px] font-bold cursor-pointer transition">
                    Bersihkan
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($permissionsByGroup as $group => $perms)
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-azra-pine">{{ strtoupper(str_replace('_', ' ', $group)) }}</span>
                    <button type="button" onclick="toggleGroupPermissions('{{ $group }}')"
                        class="text-[10px] font-bold text-slate-500 hover:text-azra-pine cursor-pointer transition">
                        Toggle Grup
                    </button>
                </div>
                <div class="p-3.5 space-y-2.5">
                    @foreach($perms as $perm)
                    <label class="flex items-start space-x-2.5 cursor-pointer text-xs">
                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                            data-perm-group="{{ $group }}"
                            {{ in_array((int) $perm->id, $selectedIds, true) ? 'checked' : '' }}
                            class="role-perm-checkbox mt-0.5 rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                        <span class="leading-snug">
                            <span class="font-semibold text-slate-800 font-mono text-[11px]">{{ $perm->name }}</span>
                            <span class="block text-[10px] text-slate-500">{{ $perm->description }}</span>
                        </span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Footer Aksi -->
    <div class="px-5 sm:px-6 py-4 bg-slate-50/70 flex flex-wrap items-center justify-end gap-2">
        <a href="{{ route('dashboard.roles.index') }}"
            class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
            Batal
        </a>
        <button type="submit"
            class="px-5 py-2.5 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs shadow-xs cursor-pointer transition inline-flex items-center space-x-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Role Baru' }}</span>
        </button>
    </div>
</form>

<script>
    function toggleAllRolePermissions(checked) {
        document.querySelectorAll('.role-perm-checkbox').forEach((cb) => {
            cb.checked = checked;
        });
    }

    function toggleGroupPermissions(group) {
        const boxes = Array.from(document.querySelectorAll(`.role-perm-checkbox[data-perm-group="${group}"]`));
        const allChecked = boxes.every((cb) => cb.checked);
        boxes.forEach((cb) => {
            cb.checked = !allChecked;
        });
    }
</script>
