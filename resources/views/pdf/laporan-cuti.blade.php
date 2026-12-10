<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Cuti Dokter ({{ $periodLabel }}) - RS Azra Bogor</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.4; margin: 0; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #094745; margin-bottom: 12px; }
        .kop-table td { vertical-align: middle; padding-bottom: 8px; }
        .logo { width: 42px; height: 42px; }
        .rs-name { font-size: 13px; font-weight: bold; color: #094745; }
        .rs-sub { font-size: 9px; color: #475569; margin-top: 2px; }
        .meta-bar { margin-bottom: 12px; font-size: 10px; color: #334155; }
        .meta-title { font-size: 12px; font-weight: bold; text-transform: uppercase; color: #0f172a; margin-bottom: 3px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-table td { width: 20%; border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .section-title { font-size: 10.5px; font-weight: bold; text-transform: uppercase; color: #094745; margin: 12px 0 6px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 9.5px; text-align: left; vertical-align: top; }
        table.data th { background: #f1f5f9; color: #334155; font-weight: bold; text-transform: uppercase; font-size: 8.5px; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .footer-note { margin-top: 14px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 8.5px; color: #64748b; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo.png');
        $logoBase64 = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath)) : null;
    @endphp

    <table class="kop-table">
        <tr>
            @if($logoBase64)
            <td style="width: 50px;">
                <img src="{{ $logoBase64 }}" alt="Logo RS Azra" class="logo">
            </td>
            @endif
            <td>
                <div class="rs-name">RUMAH SAKIT AZRA BOGOR</div>
                <div class="rs-sub">Jl. Raya Pajajaran No. 219, Kota Bogor 16153 · Telp. (0251) 8318456</div>
            </td>
            <td style="text-align: right; font-size: 9px; color: #475569;">
                <div style="font-weight: bold; color: #0f172a; text-transform: uppercase;">Laporan Resmi</div>
                <div>Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
            </td>
        </tr>
    </table>

    <div class="meta-bar">
        <div class="meta-title">Laporan Cuti Dokter Per Periode</div>
        <div>
            Periode: <strong>{{ $periodLabel }}</strong>
            @if($statusFilter)
                · Status: <strong>{{ $statusFilter === 'pending' ? 'Proses' : ucfirst($statusFilter) }}</strong>
            @endif
            @if($search)
                · Pencarian: <strong>"{{ $search }}"</strong>
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Pengajuan</div>
                <div class="kpi-val">{{ $totalRequests }}</div>
            </td>
            <td>
                <div class="kpi-label">Disetujui</div>
                <div class="kpi-val">{{ $approvedRequests }}</div>
            </td>
            <td>
                <div class="kpi-label">Hari Terpakai</div>
                <div class="kpi-val">{{ $totalApprovedDays }} Hari</div>
            </td>
            <td>
                <div class="kpi-label">Proses / Ditolak</div>
                <div class="kpi-val">{{ $pendingRequests }} / {{ $rejectedRequests }}</div>
            </td>
            <td>
                <div class="kpi-label">Dibatalkan</div>
                <div class="kpi-val">{{ $cancelledRequests }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rekapitulasi Per Dokter</div>
    <table class="data">
        <thead>
            <tr>
                <th>Dokter</th>
                <th class="text-center" style="width: 55px;">Total</th>
                <th class="text-center" style="width: 55px;">Disetujui</th>
                <th class="text-center" style="width: 50px;">Proses</th>
                <th class="text-center" style="width: 50px;">Ditolak</th>
                <th class="text-right" style="width: 75px;">Hari Disetujui</th>
            </tr>
        </thead>
        <tbody>
            @forelse($doctorSummaries as $row)
            <tr>
                <td>
                    <strong>{{ $row['doctor_name'] }}</strong><br>
                    <span style="color: #64748b; font-size: 8.5px;">{{ $row['specialty'] }}</span>
                </td>
                <td class="text-center">{{ $row['total_requests'] }}</td>
                <td class="text-center">{{ $row['approved_count'] }}</td>
                <td class="text-center">{{ $row['pending_count'] }}</td>
                <td class="text-center">{{ $row['rejected_count'] }}</td>
                <td class="text-right"><strong>{{ $row['approved_days'] }} Hari</strong></td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center" style="color: #64748b; padding: 12px;">Tidak ada data cuti pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Rincian Pengajuan Cuti</div>
    <table class="data">
        <thead>
            <tr>
                <th>Dokter</th>
                <th style="width: 115px;">Tanggal &amp; Durasi</th>
                <th style="width: 95px;">Alasan</th>
                <th>Dokter Pengganti</th>
                <th style="width: 65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($leaves as $item)
            <tr>
                <td>
                    <strong>{{ $item->doctor->full_name ?? '-' }}</strong><br>
                    <span style="color: #64748b; font-size: 8.5px;">{{ $item->doctor->specialty ?? '-' }}</span>
                </td>
                <td>
                    {{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}<br>
                    <strong>{{ $item->duration_days }} Hari</strong>
                </td>
                <td>
                    {{ strtoupper($item->leave_reason_category) }}
                    @if($item->custom_leave_reason)
                        <br><span style="color: #64748b;">{{ $item->custom_leave_reason }}</span>
                    @endif
                </td>
                <td>
                    Poli: {{ $item->poliReplacementDoctor->full_name ?? '-' }}<br>
                    IGD: {{ $item->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}<br>
                    Visite: {{ $item->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}
                </td>
                <td>
                    <strong>{{ $item->status === 'pending' ? 'Proses' : ucfirst($item->status) }}</strong>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center" style="color: #64748b; padding: 12px;">Tidak ada rincian pengajuan cuti pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen internal RS Azra Bogor — dihasilkan oleh Sistem Portal DokterAzra · Dicetak oleh: {{ Auth::user()?->name ?? '-' }}
    </div>
</body>
</html>
