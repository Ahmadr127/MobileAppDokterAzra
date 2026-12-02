@extends('tata-letak.dasbor')

@section('title', 'Persetujuan Cuti Dokter')
@section('page_title', 'Antrean & Persetujuan Cuti Dokter RS Azra')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Metrics (Tetap diam saat menggulir ke bawah) -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-4 border-b border-slate-200/70">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Antrean Tingkat 1 (Manajer)</span>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 mt-1">{{ $pendingL1Count }}</div>
                <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:mt-1 truncate">Verifikasi administratif & bukti</p>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Antrean Tingkat 2 (Direktur)</span>
                <div class="text-xl sm:text-2xl font-extrabold text-blue-600 mt-1">{{ $pendingL2Count }}</div>
                <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:mt-1 truncate">Persetujuan final & potong kuota</p>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Cuti Disetujui</span>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-1">{{ $approvedCount }}</div>
                <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:mt-1 truncate">Telah disetujui bulan ini</p>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Cuti Ditolak</span>
                <div class="text-xl sm:text-2xl font-extrabold text-rose-600 mt-1">{{ $rejectedCount }}</div>
                <p class="text-[10px] sm:text-[11px] text-slate-400 mt-0.5 sm:mt-1 truncate">Tidak memenuhi syarat</p>
            </div>
        </div>
    </div>

    <!-- Table Container -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Pengajuan Cuti Dokter</h3>
            <div class="flex space-x-2 overflow-x-auto pb-1 sm:pb-0">
                <a href="{{ route('dashboard.leaves.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ !request('stage') ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Semua</a>
                <a href="{{ route('dashboard.leaves.index', ['stage' => 'level_1_review']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ request('stage') == 'level_1_review' ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Tinjauan L1 (Manajer)</a>
                <a href="{{ route('dashboard.leaves.index', ['stage' => 'level_2_review']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap {{ request('stage') == 'level_2_review' ? 'bg-azra-dark text-white' : 'bg-white border text-slate-600' }}">Tinjauan L2 (Direktur)</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Dokter Pemohon</th>
                        <th class="py-3.5 px-4">Rentang & Durasi</th>
                        <th class="py-3.5 px-4">Alasan Cuti</th>
                        <th class="py-3.5 px-4">Dokter Pengganti</th>
                        <th class="py-3.5 px-4">Bukti Lampiran</th>
                        <th class="py-3.5 px-4">Tahap / Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaves as $item)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $item->doctor->full_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $item->doctor->specialty }} • Sisa: {{ $item->doctor->annual_leave_quota }} Hari</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-800">{{ $item->start_date->translatedFormat('d M') }} - {{ $item->end_date->translatedFormat('d M Y') }}</div>
                            <div class="text-[11px] text-emerald-600 font-bold">{{ $item->duration_days }} Hari Kerja</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px] uppercase">{{ $item->leave_reason_category }}</span>
                            <div class="text-[11px] text-slate-600 mt-1 max-w-[180px] truncate">{{ $item->custom_leave_reason ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="text-[11px]"><span class="font-bold text-slate-600">Poli:</span> {{ $item->poliReplacementDoctor->full_name ?? '-' }}</div>
                            <div class="text-[11px]"><span class="font-bold text-slate-600">IGD:</span> {{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($item->attachments->count() > 0)
                                <a href="{{ route('dashboard.leaves.attachment', $item->id) }}" target="_blank" class="text-azra-pine hover:underline font-bold flex items-center space-x-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <span>Unduh ({{ $item->attachments->first()->file_name }})</span>
                                </a>
                            @else
                                <span class="text-slate-400 italic">Tidak ada berkas</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($item->status == 'pending')
                                <span class="px-2 py-1 bg-amber-100 text-amber-800 rounded font-bold text-[10px] uppercase">
                                    {{ $item->approval_stage == 'level_1_review' ? 'Tinjauan Manajer (L1)' : 'Tinjauan Direktur (L2)' }}
                                </span>
                            @elseif($item->status == 'disetujui')
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-800 rounded font-bold text-[10px] uppercase">Disetujui</span>
                            @else
                                <span class="px-2 py-1 bg-rose-100 text-rose-800 rounded font-bold text-[10px] uppercase">Ditolak</span>
                            @endif
                            @if($item->reviewer_note)
                                <div class="text-[10px] text-slate-400 mt-1 truncate max-w-[140px] italic">"{{ $item->reviewer_note }}"</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                @if($item->status == 'pending')
                                    @if($item->approval_stage == 'level_1_review' && Auth::user()?->isApproverL1())
                                        <!-- Aksi Manajer Tingkat 1 -->
                                        <form action="{{ route('dashboard.leaves.approve-l1', $item->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin menyetujui (Tingkat 1 Manajer) pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                            data-confirm-title="Konfirmasi Persetujuan Manajer (L1)"
                                            data-confirm-btn="Ya, Setujui L1"
                                            data-confirm-cancel="Tidak">
                                            @csrf
                                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-2.5 py-1.5 rounded-lg text-[11px] shadow cursor-pointer inline-flex items-center space-x-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <span>Setujui L1</span>
                                            </button>
                                        </form>
                                        <button onclick="openRejectModal('{{ $item->id }}', '1')" class="border border-rose-400 text-rose-600 hover:bg-rose-50 font-bold px-2.5 py-1.5 rounded-lg text-[11px] cursor-pointer inline-flex items-center space-x-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            <span>Tolak</span>
                                        </button>
                                    @elseif($item->approval_stage == 'level_2_review' && Auth::user()?->isApproverL2())
                                        <!-- Aksi Direktur Tingkat 2 Final -->
                                        <form action="{{ route('dashboard.leaves.approve-l2', $item->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin menyetujui FINAL (Tingkat 2 Direktur) pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                            data-confirm-title="Konfirmasi Persetujuan Final (L2)"
                                            data-confirm-btn="Ya, Setujui Final"
                                            data-confirm-cancel="Tidak">
                                            @csrf
                                            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-2.5 py-1.5 rounded-lg text-[11px] shadow cursor-pointer inline-flex items-center space-x-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                <span>Setujui Final (L2)</span>
                                            </button>
                                        </form>
                                        <button onclick="openRejectModal('{{ $item->id }}', '2')" class="border border-rose-400 text-rose-600 hover:bg-rose-50 font-bold px-2.5 py-1.5 rounded-lg text-[11px] cursor-pointer inline-flex items-center space-x-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            <span>Tolak</span>
                                        </button>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Menunggu hak akses peran</span>
                                    @endif
                                @endif

                                <!-- Tombol Ubah & Hapus -->
                                <button type="button"
                                    onclick="openEditLeaveModal('{{ $item->id }}', '{{ $item->start_date->format('Y-m-d') }}', '{{ $item->end_date->format('Y-m-d') }}', {{ json_encode($item->leave_reason_category) }}, {{ json_encode($item->custom_leave_reason ?? '') }}, '{{ $item->poli_replacement_doctor_id }}', '{{ $item->igd_visite_replacement_doctor_id }}', {{ json_encode($item->reviewer_note ?? '') }})"
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Ubah</span>
                                </button>
                                <form action="{{ route('dashboard.leaves.destroy', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus data pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                    data-confirm-title="Konfirmasi Hapus Cuti"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400 text-xs">Tidak ada data cuti dalam antrean.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Penolakan Cuti Wajib Catatan -->
<div id="rejectModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Alasan Penolakan Pengajuan Cuti</h3>
        <p class="text-xs text-slate-500 mt-1">Catatan penolakan wajib diisi untuk menginformasikan alasan ke dokter pemohon.</p>

        <form id="rejectForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menolak pengajuan cuti ini dengan catatan alasan tersebut?"
            data-confirm-title="Konfirmasi Penolakan Cuti"
            data-confirm-btn="Ya, Tolak Cuti"
            data-confirm-cancel="Tidak"
            data-confirm-danger="true">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penolakan (Wajib)</label>
                <textarea name="reviewer_note" required rows="3" placeholder="Contoh: Jadwal berbenturan dengan akreditasi atau kuota dokter pengganti tidak mencukupi..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batal</span>
                </button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Konfirmasi Tolak Cuti</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(leaveId, level) {
        const form = document.getElementById('rejectForm');
        form.action = `/dasbor/cuti/${leaveId}/tolak-l${level}`;
        document.getElementById('rejectModal').classList.remove('hidden');
    }
    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }

    function openEditLeaveModal(id, startDate, endDate, category, customReason, poliId, igdId, note) {
        const form = document.getElementById('editLeaveForm');
        form.action = `/dasbor/cuti/${id}`;
        document.getElementById('editLeaveStart').value = startDate;
        document.getElementById('editLeaveEnd').value = endDate;
        document.getElementById('editLeaveCategory').value = category;
        document.getElementById('editLeaveCustomReason').value = customReason;
        document.getElementById('editLeavePoli').value = poliId;
        document.getElementById('editLeaveIgd').value = igdId;
        document.getElementById('editLeaveNote').value = note;
        document.getElementById('editLeaveModal').classList.remove('hidden');
    }
    function closeEditLeaveModal() {
        document.getElementById('editLeaveModal').classList.add('hidden');
    }
</script>

<!-- Modal Ubah Data Cuti -->
<div id="editLeaveModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] overflow-y-auto">
        <h3 class="font-bold text-base text-slate-800">Ubah Pengajuan Cuti Dokter</h3>
        <p class="text-xs text-slate-500 mt-1">Sesuaikan rentang tanggal, kategori alasan, dokter pengganti, atau catatan.</p>

        <form id="editLeaveForm" method="POST" class="mt-4 space-y-3.5"
            data-confirm="Apakah Anda yakin ingin menyimpan perubahan pada data cuti ini?"
            data-confirm-title="Konfirmasi Ubah Data Cuti"
            data-confirm-btn="Ya, Simpan"
            data-confirm-cancel="Tidak">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="editLeaveStart" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="editLeaveEnd" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Alasan</label>
                <select name="leave_reason_category" id="editLeaveCategory" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="seminar">Seminar / Pelatihan</option>
                    <option value="ibadah">Ibadah (Umroh / Haji)</option>
                    <option value="liburan">Liburan / Keperluan Pribadi</option>
                    <option value="keluarga">Keluarga</option>
                    <option value="sakit">Sakit / Rawat</option>
                    <option value="pendidikan">Pendidikan / Ujian</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Lainnya (Jika Kategori = Lainnya)</label>
                <input type="text" name="custom_leave_reason" id="editLeaveCustomReason" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pengganti Poli</label>
                    <select name="poli_replacement_doctor_id" id="editLeavePoli" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pengganti IGD & Visite</label>
                    <select name="igd_visite_replacement_doctor_id" id="editLeaveIgd" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                        @foreach($doctors as $doc)
                            <option value="{{ $doc->id }}">{{ $doc->full_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Peninjau</label>
                <textarea name="reviewer_note" id="editLeaveNote" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditLeaveModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batal</span>
                </button>
                <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white rounded-xl text-xs font-bold shadow cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
