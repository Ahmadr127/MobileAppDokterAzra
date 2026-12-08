<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Persetujuan Cuti #{{ $leave->id }} - RS Azra Bogor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: A4; margin: 16mm; }
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .print-sheet { border: none !important; box-shadow: none !important; border-radius: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased py-8 px-4 font-sans">
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="no-print flex items-center justify-between gap-2">
            <button type="button" onclick="window.history.back()" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs cursor-pointer hover:bg-slate-50 transition">
                ← Kembali
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-[#007774] hover:bg-[#094745] text-white font-bold text-xs cursor-pointer shadow transition">
                Cetak / Simpan PDF
            </button>
        </div>

        <div class="print-sheet bg-white rounded-2xl border border-slate-200 shadow-sm p-8 sm:p-10 space-y-6">
            <!-- Kop Surat Resmi -->
            <div class="border-b-2 border-slate-800 pb-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    @if(file_exists(public_path('images/logo.png')))
                        <img src="{{ asset('images/logo.png') }}" alt="Logo RS Azra" class="w-12 h-12 object-contain shrink-0">
                    @endif
                    <div>
                        <div class="text-base font-extrabold tracking-wide text-slate-900 uppercase">Rumah Sakit Azra Bogor</div>
                        <div class="text-xs text-slate-600">Jl. Raya Pajajaran No. 219, Kota Bogor 16153 · Telp. (0251) 8318456</div>
                        <div class="text-[11px] text-slate-500">Sistem Informasi & Manajemen Dokter (DokterAzra)</div>
                    </div>
                </div>
                <div class="text-right text-[11px] text-slate-600 shrink-0">
                    <div class="font-bold text-slate-800 uppercase">Disetujui Final</div>
                    <div>{{ $leave->reviewed_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y') }}</div>
                </div>
            </div>

            <!-- Judul Surat -->
            <div class="text-center space-y-1 py-1">
                <h1 class="text-sm sm:text-base font-extrabold uppercase tracking-wider text-slate-900 underline underline-offset-4">
                    Surat Persetujuan Cuti Dokter
                </h1>
                <p class="text-xs font-mono text-slate-600">
                    Nomor: AZRA/CUTI/{{ $leave->submitted_at?->format('Y') ?? now()->format('Y') }}/{{ str_pad((string) $leave->id, 4, '0', STR_PAD_LEFT) }}
                </p>
            </div>

            <p class="text-xs sm:text-[13px] text-slate-700 leading-relaxed">
                Dengan ini menerangkan bahwa pengajuan cuti dokter di bawah ini telah melalui proses peninjauan dan memperoleh persetujuan resmi sesuai ketentuan operasional Rumah Sakit Azra Bogor:
            </p>

            <!-- Tabel Rincian Formal -->
            <table class="w-full text-xs border-collapse border border-slate-300">
                <tbody class="divide-y divide-slate-300">
                    <tr>
                        <th class="w-48 bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Nama Dokter</th>
                        <td class="px-3.5 py-2.5 font-bold text-slate-900">{{ $leave->doctor->full_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Kode Dokter / Spesialisasi</th>
                        <td class="px-3.5 py-2.5 text-slate-800">{{ $leave->doctor->doctor_code ?? '-' }} · {{ $leave->doctor->specialty ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Tanggal & Durasi Cuti</th>
                        <td class="px-3.5 py-2.5 font-semibold text-slate-900">
                            {{ $leave->start_date->translatedFormat('d F Y') }} s/d {{ $leave->end_date->translatedFormat('d F Y') }}
                            ({{ $leave->duration_days }} Hari Kerja)
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Alasan Cuti</th>
                        <td class="px-3.5 py-2.5 text-slate-800">{{ $leave->custom_leave_reason ?? ucfirst($leave->leave_reason_category) }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Dokter Pengganti Poli</th>
                        <td class="px-3.5 py-2.5 text-slate-800">{{ $leave->poliReplacementDoctor->full_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 text-left font-semibold text-slate-600 px-3.5 py-2.5 border-r border-slate-300">Dokter Pengganti IGD & Visite</th>
                        <td class="px-3.5 py-2.5 text-slate-800">{{ $leave->igdVisiteReplacementDoctor->full_name ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Blok Persetujuan Resmi (N-Tahap) -->
            @php
                $approvedSteps = $leave->approvals->where('status', 'approved')->values();
            @endphp
            <div class="pt-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-3">Pengesahan & Persetujuan</div>
                <div class="grid grid-cols-1 {{ $approvedSteps->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-4">
                    @foreach($approvedSteps as $step)
                        @php $isFinalStep = $loop->last; @endphp
                        <div class="border border-slate-300 p-4 text-xs space-y-6 break-inside-avoid">
                            <div class="text-[11px] font-bold uppercase text-slate-600">
                                {{ $isFinalStep ? 'Persetujuan Final' : 'Persetujuan' }} Tahap {{ $step->step_order }} ({{ $step->role_name }})
                            </div>
                            <div class="pt-2 border-t border-slate-200">
                                <div class="font-bold text-slate-900">{{ $step->actor?->name ?? $step->role_name . ' RS Azra' }}</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">
                                    Disetujui secara elektronik pada {{ $step->acted_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="text-[10px] text-slate-500 text-center pt-5 border-t border-slate-300">
                Dokumen ini diterbitkan secara elektronik oleh sistem DokterAzra RS Azra Bogor dan sah tanpa tanda tangan basah.
            </div>
        </div>
    </div>
</body>
</html>
