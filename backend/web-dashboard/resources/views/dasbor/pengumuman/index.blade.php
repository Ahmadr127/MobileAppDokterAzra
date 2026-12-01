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
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($announcements as $item)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-slate-500">{{ $item->published_at->translatedFormat('d M Y H:i') }} WIB</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-azra-mint text-azra-pine uppercase">{{ $item->category }}</span>
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $item->title }}</td>
                        <td class="py-3 px-4 text-slate-600 max-w-md truncate">{{ $item->summary }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-slate-400">Belum ada pengumuman.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
