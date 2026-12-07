<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Persetujuan Cuti #{{ $leave->id }} - RS Azra Bogor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased py-8 px-4">
    <div class="max-w-2xl mx-auto space-y-4">
        <div class="no-print flex items-center justify-between gap-2">
            <button type="button" onclick="window.history.back()" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs cursor-pointer hover:bg-slate-50">
                ← Kembali
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-[#82BE42] hover:bg-[#689F2E] text-white font-bold text-xs cursor-pointer shadow">
                Cetak / Simpan PDF
            </button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-10 space-y-6">
            <!-- Kop Surat -->
            <div class="border-b-2 border-[#82BE42] pb-4 flex items-center justify-between gap-4">
                <div>
                    <div class="text-lg font-extrabold text-[#689F2E] tracking-wide">RUMAH SAKIT AZRA BOGOR</div>
                    <div class="text-xs text-slate-500">Jl. Raya Pajajaran No. 219, Bogor · Ekosistem Digital DokterAzra</div>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase">Disetujui Final</span>
            </div>

            <div class="text-center space-y-1">
                <h1 class="text-base font-extrabold uppercase tracking-wider text-slate-900">Ringkasan Surat Persetujuan Cuti Dokter</h1>
                <p class="text-xs font-mono text-slate-500">
                    Nomor: AZRA/CUTI/{{ $leave->submitted_at?->format('Y') ?? now()->format('Y') }}/{{ str_pad((string) $leave->id, 4, '0', STR_PAD_LEFT) }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Nama Dokter</span>
                    <span class="font-bold text-slate-800">{{ $leave->doctor->full_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Kode Dokter / Spesialisasi</span>
                    <span class="font-bold text-slate-800">{{ $leave->doctor->doctor_code ?? '-' }} · {{ $leave->doctor->specialty ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Tanggal Cuti</span>
                    <span class="font-bold text-slate-800">{{ $leave->start_date->format('d M Y') }} s/d {{ $leave->end_date->format('d M Y') }} ({{ $leave->duration_days }} hari)</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Alasan Cuti</span>
                    <span class="font-bold text-slate-800">{{ $leave->custom_leave_reason ?? ucfirst($leave->leave_reason_category) }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Dokter Pengganti Poli</span>
                    <span class="font-bold text-slate-800">{{ $leave->poliReplacementDoctor->full_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Dokter Pengganti IGD & Visite</span>
                    <span class="font-bold text-slate-800">{{ $leave->igdVisiteReplacementDoctor->full_name ?? '-' }}</span>
                </div>
            </div>

            <!-- Blok Persetujuan 2 Tingkat -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-xl border border-slate-200 space-y-1 text-xs">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Persetujuan Tingkat 1 (Manajer)</div>
                    <div class="font-bold text-slate-800">{{ $leave->level1Approver->name ?? 'Manajer RS Azra' }}</div>
                    <div class="text-[11px] text-emerald-700 font-semibold">
                        Disetujui pada {{ $leave->level_1_approved_at?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
                <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 space-y-1 text-xs">
                    <div class="text-[10px] font-bold uppercase text-emerald-700">Persetujuan Final Tingkat 2 (Direktur)</div>
                    <div class="font-bold text-slate-800">{{ $leave->level2Approver->name ?? 'Direktur RS Azra' }}</div>
                    <div class="text-[11px] text-emerald-700 font-semibold">
                        Disetujui pada {{ $leave->level_2_approved_at?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
            </div>

            <div class="text-[11px] text-slate-400 text-center pt-4 border-t border-slate-100">
                Dokumen ini diterbitkan secara elektronik oleh sistem DokterAzra RS Azra Bogor dan sah tanpa tanda tangan basah.
            </div>
        </div>
    </div>
</body>
</html>
