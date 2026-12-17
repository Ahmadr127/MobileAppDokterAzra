@props([
    'endpoint' => route('dashboard.roles.options'),
    'selectedRoles' => [],
    'inputName' => 'roles[]',
    'onChangeCallback' => null,
    'id' => 'roleSelector',
    'multiple' => true,
])

<div id="{{ $id }}" class="relative"
    data-endpoint="{{ $endpoint }}"
    data-input-name="{{ $inputName }}"
    data-on-change="{{ $onChangeCallback ?? '' }}"
    data-multiple="{{ $multiple ? '1' : '0' }}">

    <!-- Hidden inputs container -->
    <div data-role-hidden-inputs></div>

    <!-- Trigger & Selected Chips Box -->
    <div data-role-trigger tabindex="0" role="combobox" aria-expanded="false" aria-haspopup="listbox"
        class="min-h-[42px] w-full bg-slate-50 border border-slate-200 focus-within:bg-white focus-within:border-azra-pine rounded-xl px-2.5 py-2 flex flex-wrap items-center gap-1.5 cursor-text transition">
        <div data-role-chips class="flex flex-wrap items-center gap-1.5"></div>
        <input type="text" data-role-search autocomplete="off"
            placeholder="Klik atau ketik untuk mencari role..."
            class="flex-1 min-w-[160px] bg-transparent border-0 focus:outline-none text-xs text-slate-700 placeholder:text-slate-400 py-0.5">
        <svg class="w-4 h-4 text-slate-400 shrink-0 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </div>

    <!-- Dropdown Panel -->
    <div data-role-panel class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-30 overflow-hidden">
        <div data-role-list role="listbox" class="max-h-60 overflow-y-auto divide-y divide-slate-100"></div>

        <div data-role-loading class="hidden px-3 py-2.5 text-center text-[11px] text-slate-500 bg-slate-50/70">
            Memuat daftar role...
        </div>

        <div data-role-empty class="hidden px-3 py-4 text-center text-xs text-slate-400">
            Role tidak ditemukan.
        </div>

        <div data-role-load-more-wrap class="hidden border-t border-slate-100 p-2 bg-slate-50/60">
            <button type="button" data-role-load-more
                class="w-full py-1.5 rounded-lg text-[11px] font-bold text-azra-pine hover:bg-azra-mint cursor-pointer transition">
                Muat lebih banyak role
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById(@json($id));
        if (!root || root.dataset.initialized === '1') return;
        root.dataset.initialized = '1';

        const endpoint = root.dataset.endpoint;
        const inputName = root.dataset.inputName;
        const onChangeName = root.dataset.onChange;
        const isMultiple = root.dataset.multiple !== '0';

        const trigger = root.querySelector('[data-role-trigger]');
        const chipsEl = root.querySelector('[data-role-chips]');
        const hiddenEl = root.querySelector('[data-role-hidden-inputs]');
        const searchInput = root.querySelector('[data-role-search]');
        const panel = root.querySelector('[data-role-panel]');
        const listEl = root.querySelector('[data-role-list]');
        const loadingEl = root.querySelector('[data-role-loading]');
        const emptyEl = root.querySelector('[data-role-empty]');
        const loadMoreWrap = root.querySelector('[data-role-load-more-wrap]');
        const loadMoreBtn = root.querySelector('[data-role-load-more]');

        const selectedMap = new Map();
        (@json($selectedRoles)).forEach((r) => {
            selectedMap.set(Number(r.id), {
                id: Number(r.id),
                name: String(r.name),
                display_name: String(r.display_name),
            });
        });

        let isOpen = false;
        let hasFetchedOnce = false;
        let currentQuery = '';
        let currentPage = 1;
        let hasMore = false;
        let isFetching = false;
        let loadedItems = [];
        let debounceTimer = null;
        let abortController = null;

        function notifyChange() {
            if (onChangeName && typeof window[onChangeName] === 'function') {
                window[onChangeName](Array.from(selectedMap.values()));
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        function renderSelected() {
            chipsEl.innerHTML = '';
            hiddenEl.innerHTML = '';

            selectedMap.forEach((role) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = inputName;
                hidden.value = String(role.id);
                hiddenEl.appendChild(hidden);

                const chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-azra-mint text-azra-pine text-[11px] font-bold';
                chip.innerHTML = `
                    <span>${escapeHtml(role.display_name)}</span>
                    <button type="button" aria-label="Hapus role ${escapeHtml(role.display_name)}"
                        class="text-azra-pine/70 hover:text-rose-600 cursor-pointer leading-none">
                        &times;
                    </button>
                `;
                chip.querySelector('button').addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectedMap.delete(role.id);
                    renderSelected();
                    renderList();
                    notifyChange();
                });
                chipsEl.appendChild(chip);
            });
        }

        function renderList() {
            listEl.innerHTML = '';

            if (!isFetching && loadedItems.length === 0) {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }

            loadedItems.forEach((role) => {
                const isSelected = selectedMap.has(Number(role.id));
                const row = document.createElement('button');
                row.type = 'button';
                row.role = 'option';
                row.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                row.className = `w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-2 text-xs cursor-pointer transition ${
                    isSelected ? 'bg-azra-mint/50 text-azra-pine' : 'hover:bg-slate-50 text-slate-700'
                }`;
                row.innerHTML = `
                    <div class="min-w-0">
                        <div class="font-bold truncate">${escapeHtml(role.display_name)} <span class="font-mono font-normal text-[10px] text-slate-400">(${escapeHtml(role.name)})</span></div>
                        ${role.description ? `<div class="text-[10px] text-slate-500 truncate mt-0.5">${escapeHtml(role.description)}</div>` : ''}
                    </div>
                    <span class="shrink-0 w-4 h-4 rounded flex items-center justify-center ${
                        isSelected ? 'bg-azra-pine text-white' : 'border border-slate-300 bg-white'
                    }">
                        ${isSelected ? '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>' : ''}
                    </span>
                `;
                row.addEventListener('click', () => {
                    const id = Number(role.id);
                    if (selectedMap.has(id)) {
                        selectedMap.delete(id);
                    } else {
                        if (!isMultiple) {
                            selectedMap.clear();
                        }
                        selectedMap.set(id, {
                            id,
                            name: String(role.name),
                            display_name: String(role.display_name),
                        });
                    }
                    renderSelected();
                    renderList();
                    notifyChange();
                    if (!isMultiple && selectedMap.size > 0 && typeof closePanel === 'function') {
                        closePanel();
                    } else {
                        searchInput.focus();
                    }
                });
                listEl.appendChild(row);
            });

            loadMoreWrap.classList.toggle('hidden', !hasMore || isFetching);
        }

        async function fetchRoles({ query = '', page = 1, append = false } = {}) {
            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();
            isFetching = true;
            loadingEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
            loadMoreWrap.classList.add('hidden');

            try {
                const url = new URL(endpoint, window.location.origin);
                if (query) url.searchParams.set('q', query);
                url.searchParams.set('page', String(page));
                url.searchParams.set('per_page', '15');

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });
                if (!res.ok) throw new Error('Gagal memuat role');

                const payload = await res.json();
                const items = Array.isArray(payload.data) ? payload.data : [];
                loadedItems = append ? loadedItems.concat(items) : items;
                currentPage = payload.meta?.current_page ?? page;
                hasMore = Boolean(payload.meta?.has_more);
                hasFetchedOnce = true;
            } catch (err) {
                if (err.name === 'AbortError') return;
                loadedItems = append ? loadedItems : [];
                hasMore = false;
            } finally {
                isFetching = false;
                loadingEl.classList.add('hidden');
                renderList();
            }
        }

        function openDropdown() {
            if (isOpen) return;
            isOpen = true;
            panel.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            if (!hasFetchedOnce) {
                fetchRoles({ query: currentQuery, page: 1, append: false });
            }
        }

        function closeDropdown() {
            if (!isOpen) return;
            isOpen = false;
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', () => {
            openDropdown();
            searchInput.focus();
        });

        searchInput.addEventListener('focus', openDropdown);

        searchInput.addEventListener('input', () => {
            openDropdown();
            const q = searchInput.value.trim();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentQuery = q;
                currentPage = 1;
                fetchRoles({ query: currentQuery, page: 1, append: false });
            }, 300);
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDropdown();
                searchInput.blur();
            }
        });

        loadMoreBtn.addEventListener('click', () => {
            if (!hasMore || isFetching) return;
            fetchRoles({ query: currentQuery, page: currentPage + 1, append: true });
        });

        listEl.addEventListener('scroll', () => {
            if (!hasMore || isFetching) return;
            if (listEl.scrollTop + listEl.clientHeight >= listEl.scrollHeight - 24) {
                fetchRoles({ query: currentQuery, page: currentPage + 1, append: true });
            }
        });

        document.addEventListener('click', (e) => {
            if (!root.contains(e.target)) {
                closeDropdown();
            }
        });

        renderSelected();
        notifyChange();
    })();
</script>
