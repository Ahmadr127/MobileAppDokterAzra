<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Persetujuan Cuti #{{ $leave->id }} - RS Azra Bogor</title>
    <style>
        @page { size: A4 portrait; margin: 16mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; margin: 0; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #094745; padding-bottom: 10px; margin-bottom: 18px; }
        .kop-table td { vertical-align: middle; padding-bottom: 10px; }
        .logo { width: 48px; height: 48px; }
        .rs-name { font-size: 14px; font-weight: bold; color: #094745; letter-spacing: 0.4px; }
        .rs-sub { font-size: 10px; color: #475569; margin-top: 2px; }
        .badge-final { display: inline-block; padding: 4px 10px; border: 1px solid #059669; color: #065f46; background: #ecfdf5; font-size: 9px; font-weight: bold; text-transform: uppercase; border-radius: 4px; }
        .title-block { text-align: center; margin-bottom: 16px; }
        .title-block h1 { font-size: 13px; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin: 0 0 4px 0; color: #0f172a; }
        .title-block .doc-no { font-size: 10px; color: #475569; margin: 0; }
        .intro { margin: 0 0 14px 0; font-size: 11px; color: #334155; }
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .detail-table th, .detail-table td { border: 1px solid #cbd5e1; padding: 7px 10px; font-size: 10.5px; text-align: left; }
        .detail-table th { width: 34%; background: #f8fafc; color: #475569; font-weight: bold; }
        .detail-table td { color: #0f172a; }
        .section-label { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #475569; letter-spacing: 0.5px; margin-bottom: 8px; }
        .approval-table { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px; }
        .approval-box { border: 1px solid #cbd5e1; padding: 10px 12px; vertical-align: top; }
        .approval-role { font-size: 9.5px; font-weight: bold; text-transform: uppercase; color: #475569; margin-bottom: 24px; }
        .approval-actor { font-size: 11px; font-weight: bold; color: #0f172a; border-top: 1px solid #e2e8f0; padding-top: 6px; }
        .approval-time { font-size: 9.5px; color: #475569; margin-top: 2px; }
        .footer-note { margin-top: 26px; padding-top: 10px; border-top: 1px solid #cbd5e1; text-align: center; font-size: 9.5px; color: #64748b; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo.png');
        $logoBase64 = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath)) : null;
        $approvedSteps = $leave->approvals->where('status', 'approved')->values();
    @endphp

    <table class="kop-table">
        <tr>
            @if($logoBase64)
            <td style="width: 56px;">
                <img src="{{ $logoBase64 }}" alt="Logo RS Azra" class="logo">
            </td>
            @endif
            <td>
                <div class="rs-name">RUMAH SAKIT AZRA BOGOR</div>
                <div class="rs-sub">Jl. Raya Pajajaran No. 219, Kota Bogor 16153 · Telp. (0251) 8318456</div>
                <div class="rs-sub">Sistem Informasi &amp; Manajemen Dokter (DokterAzra)</div>
            </td>
            <td style="text-align: right; width: 130px;">
                <span class="badge-final">Disetujui Final</span>
                <div class="rs-sub" style="margin-top: 4px;">{{ $leave->reviewed_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="title-block">
        <h1>Surat Persetujuan Cuti Dokter</h1>
        <p class="doc-no">Nomor: AZRA/CUTI/{{ $leave->submitted_at?->format('Y') ?? now()->format('Y') }}/{{ str_pad((string) $leave->id, 4, '0', STR_PAD_LEFT) }}</p>
    </div>

    <p class="intro">
        Dengan ini menerangkan bahwa pengajuan cuti dokter di bawah ini telah melalui proses peninjauan dan memperoleh persetujuan resmi sesuai ketentuan operasional Rumah Sakit Azra Bogor:
    </p>

    <table class="detail-table">
        <tr>
            <th>Nama Dokter</th>
            <td><strong>{{ $leave->doctor->full_name ?? '-' }}</strong></td>
        </tr>
        <tr>
            <th>Kode Dokter / Spesialisasi</th>
            <td>{{ $leave->doctor->doctor_code ?? '-' }} · {{ $leave->doctor->specialty ?? '-' }}</td>
        </tr>
        <tr>
            <th>Tanggal &amp; Durasi Cuti</th>
            <td><strong>{{ $leave->start_date->translatedFormat('d F Y') }} s/d {{ $leave->end_date->translatedFormat('d F Y') }} ({{ $leave->duration_days }} Hari Kerja)</strong></td>
        </tr>
        <tr>
            <th>Alasan Cuti</th>
            <td>{{ $leave->custom_leave_reason ?? ucfirst($leave->leave_reason_category) }}</td>
        </tr>
        <tr>
            <th>Dokter Pengganti Poli</th>
            <td>{{ $leave->poliReplacementDoctor->full_name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Dokter Pengganti IGD</th>
            <td>{{ $leave->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Dokter Pengganti Visite</th>
            <td>{{ $leave->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}</td>
        </tr>
    </table>

    @if($approvedSteps->isNotEmpty())
        <div class="section-label">Pengesahan &amp; Persetujuan</div>
        <table class="approval-table">
            <tr>
                @foreach($approvedSteps as $step)
                    @php $isFinalStep = $loop->last; @endphp
                    <td class="approval-box" style="width: {{ round(100 / max(1, $approvedSteps->count()), 2) }}%;">
                        <div class="approval-role">
                            {{ $isFinalStep ? 'Persetujuan Final' : 'Persetujuan' }} Tahap {{ $step->step_order }} ({{ $step->role_name }})
                        </div>
                        <div class="approval-actor">{{ $step->actor?->name ?? $step->role_name . ' RS Azra' }}</div>
                        <div class="approval-time">Disetujui secara elektronik pada {{ $step->acted_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <div class="footer-note">
        Dokumen ini diterbitkan secara elektronik oleh sistem DokterAzra RS Azra Bogor dan sah tanpa tanda tangan basah.
    </div>
</body>
</html>
