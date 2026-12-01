@extends('tata-letak.dasbor')

@section('title', 'Pengumuman RS')
@section('page_title', 'Manajemen Pengumuman & Kebijakan RS Azra')

@section('content')
<div class="space-y-6">
    <!-- Form Penerbitan Pengumuman -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-sm text-slate-800 mb-4">Terbitkan Pengumuman Baru ke Dokter</h3>
        <form action="{{ route('dashboard.announcements.store') }}" method="POST" class="space-y-4"
            data-confirm="Apakah Anda yakin ingin mempublikasikan pengumuman ini kepada seluruh dokter RS Azra?"
            data-confirm-title="Konfirmasi Publikasi Pengumuman"
            data-confirm-btn="Ya, Publikasikan"
            data-confirm-cancel="Tidak">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pengumuman</label>
                    <input type="text" name="title" required placeholder="Contoh: Pembaruan Alur Pelayanan Pasien Rujukan BPJS di IGD"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs focus:ring-1 focus:ring-azra-pine">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                        <option value="Operasional">Operasional</option>
                        <option value="Kebijakan Medis">Kebijakan Medis</option>
                        <option value="Pendidikan">Pendidikan & Pelatihan</option>
                        <option value="Darurat">Darurat</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan / Isi Pengumuman</label>
                <textarea name="summary" required rows="3" placeholder="Tuliskan isi informasi pengumuman untuk seluruh dokter..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs"></textarea>
            </div>
            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow cursor-pointer inline-flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                <span>Publikasikan Pengumuman</span>
            </button>
        </form>
    </div>

    <!-- Table Daftar Pengumuman -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Pengumuman Aktif</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Tanggal Rilis</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Judul Pengumuman</th>
                        <th class="py-3 px-4">Ringkasan</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($announcements as $item)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $item->published_at->translatedFormat('d M Y H:i') }} WIB</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-azra-mint text-azra-pine uppercase">{{ $item->category }}</span>
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $item->title }}</td>
                        <td class="py-3 px-4 text-slate-600 max-w-md truncate">{{ $item->summary }}</td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button type="button"
                                    onclick="openEditAnnouncementModal('{{ $item->id }}', {{ json_encode($item->title) }}, {{ json_encode($item->category) }}, {{ json_encode($item->summary) }})"
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] inline-flex items-center space-x-1 cursor-pointer transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Ubah</span>
                                </button>
                                <form action="{{ route('dashboard.announcements.destroy', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus pengumuman '{{ $item->title }}'?"
                                    data-confirm-title="Konfirmasi Hapus Pengumuman"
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
                        <td colspan="5" class="py-6 text-center text-slate-400">Belum ada pengumuman.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ubah Pengumuman -->
<div id="editAnnouncementModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Ubah Pengumuman RS</h3>
        <p class="text-xs text-slate-500 mt-1">Perbarui informasi pengumuman untuk seluruh dokter RS Azra.</p>

        <form id="editAnnouncementForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menyimpan perubahan pada pengumuman ini?"
            data-confirm-title="Konfirmasi Ubah Pengumuman"
            data-confirm-btn="Ya, Simpan"
            data-confirm-cancel="Tidak">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Pengumuman</label>
                <input type="text" name="title" id="editAnnouncementTitle" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs focus:ring-1 focus:ring-azra-pine">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                <select name="category" id="editAnnouncementCategory" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                    <option value="Operasional">Operasional</option>
                    <option value="Kebijakan Medis">Kebijakan Medis</option>
                    <option value="Pendidikan">Pendidikan & Pelatihan</option>
                    <option value="Darurat">Darurat</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan / Isi Pengumuman</label>
                <textarea name="summary" id="editAnnouncementSummary" required rows="3"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditAnnouncementModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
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

<script>
    function openEditAnnouncementModal(id, title, category, summary) {
        const form = document.getElementById('editAnnouncementForm');
        form.action = `/dasbor/pengumuman/${id}`;
        document.getElementById('editAnnouncementTitle').value = title;
        document.getElementById('editAnnouncementCategory').value = category;
        document.getElementById('editAnnouncementSummary').value = summary;
        document.getElementById('editAnnouncementModal').classList.remove('hidden');
    }
    function closeEditAnnouncementModal() {
        document.getElementById('editAnnouncementModal').classList.add('hidden');
    }
</script>
@endsection
