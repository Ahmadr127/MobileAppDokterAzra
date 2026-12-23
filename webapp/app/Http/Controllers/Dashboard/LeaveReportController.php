<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Services\SimpleXlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveReportController extends Controller
{
    public function index(Request $request)
    {
        return view('dasbor.laporan-cuti.index', $this->buildReportData($request));
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);
        $filePeriod = $data['filePeriod'];

        $pdf = Pdf::loadView('pdf.laporan-cuti', $data)
            ->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"laporan-cuti-dokter-{$filePeriod}.pdf\"",
        ]);
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildReportData($request);
        $filePeriod = $data['filePeriod'];

        $detailRows = [[
            'No',
            'Nama Dokter',
            'KSM',
            'Tanggal Cuti',
            'Durasi (Hari)',
            'Kategori Alasan',
            'Alasan Tambahan',
            'Pengganti Poli',
            'Pengganti IGD',
            'Pengganti Visite',
            'Status',
            'Tanggal Pengajuan',
        ]];

        foreach ($data['leaves']->values() as $idx => $leave) {
            /** @var LeaveRequest $leave */
            $detailRows[] = [
                $idx + 1,
                $leave->doctor?->full_name ?? '-',
                $leave->doctor?->ksm_name ?? '-',
                $leave->formattedDateLabel(),
                (int) $leave->duration_days,
                strtoupper((string) $leave->leave_reason_category),
                $leave->custom_leave_reason ?? '-',
                $leave->poliReplacementDoctor?->full_name ?? '-',
                $leave->effectiveIgdReplacementDoctor()?->full_name ?? '-',
                $leave->effectiveVisiteReplacementDoctor()?->full_name ?? '-',
                strtoupper((string) $leave->status),
                $leave->submitted_at?->format('Y-m-d H:i') ?? '-',
            ];
        }

        $summaryRows = [[
            'No',
            'Nama Dokter',
            'Spesialisasi',
            'Total Cuti (Hari)',
        ]];

        foreach ($data['doctorSummaries'] as $idx => $row) {
            $summaryRows[] = [
                $idx + 1,
                $row['doctor_name'],
                $row['specialty'],
                (int) $row['approved_days'],
            ];
        }

        $xlsx = SimpleXlsxWriter::build([
            ['name' => 'Detail Cuti Dokter', 'rows' => $detailRows],
            ['name' => 'Ringkasan Dokter', 'rows' => $summaryRows],
        ]);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"laporan-cuti-dokter-{$filePeriod}.xlsx\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $rawStart = trim((string) $request->query('period_start', ''));
        $rawEnd = trim((string) $request->query('period_end', ''));
        $rawPeriod = trim((string) $request->query('period', 'all'));

        $periodStart = preg_match('/^\d{4}-\d{2}$/', $rawStart) ? $rawStart : '';
        $periodEnd = preg_match('/^\d{4}-\d{2}$/', $rawEnd) ? $rawEnd : '';

        if ($periodStart === '' && $periodEnd === '' && preg_match('/^\d{4}-\d{2}$/', $rawPeriod)) {
            $periodStart = $rawPeriod;
            $periodEnd = $rawPeriod;
        }

        if ($periodStart !== '' && $periodEnd !== '' && $periodStart > $periodEnd) {
            [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
        }

        $period = ($periodStart === '' && $periodEnd === '')
            ? 'all'
            : ($periodStart === $periodEnd ? $periodStart : "{$periodStart}_{$periodEnd}");
        $statusFilter = trim((string) $request->query('status', ''));
        $ksmFilter = trim((string) $request->query('ksm', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $ksmOptions = Doctor::query()
            ->whereNotNull('ksm_name')
            ->where('ksm_name', '!=', '')
            ->distinct()
            ->orderBy('ksm_name')
            ->pluck('ksm_name');

        $query = LeaveRequest::with([
            'doctor',
            'poliReplacementDoctor',
            'igdReplacementDoctor',
            'visiteReplacementDoctor',
            'igdVisiteReplacementDoctor',
            'approvals.role',
            'approvals.actor',
        ])->orderByDesc('submitted_at');

        if ($periodStart !== '' && $periodEnd !== '') {
            $rangeStart = Carbon::createFromFormat('Y-m', $periodStart)->startOfMonth()->toDateString();
            $rangeEnd = Carbon::createFromFormat('Y-m', $periodEnd)->endOfMonth()->toDateString();
            $query->whereDate('start_date', '<=', $rangeEnd)
                ->whereDate('end_date', '>=', $rangeStart);
        } elseif ($periodStart !== '') {
            $rangeStart = Carbon::createFromFormat('Y-m', $periodStart)->startOfMonth()->toDateString();
            $query->whereDate('end_date', '>=', $rangeStart);
        } elseif ($periodEnd !== '') {
            $rangeEnd = Carbon::createFromFormat('Y-m', $periodEnd)->endOfMonth()->toDateString();
            $query->whereDate('start_date', '<=', $rangeEnd);
        }

        if (in_array($statusFilter, ['pending', 'disetujui', 'ditolak', 'dibatalkan'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($ksmFilter !== '') {
            $query->whereHas('doctor', fn ($dq) => $dq->where('ksm_name', $ksmFilter));
        }

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->whereHas('doctor', fn ($dq) => $dq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]));
        }

        $leaves = $query->get();

        $totalRequests = $leaves->count();
        $approvedRequests = $leaves->where('status', 'disetujui')->count();
        $pendingRequests = $leaves->where('status', 'pending')->count();
        $rejectedRequests = $leaves->where('status', 'ditolak')->count();
        $cancelledRequests = $leaves->where('status', 'dibatalkan')->count();
        $totalApprovedDays = (int) $leaves->where('status', 'disetujui')->sum('duration_days');

        $doctorSummaries = $leaves->groupBy('doctor_id')->map(function ($items) {
            $doctor = $items->first()?->doctor;

            return [
                'doctor_name' => $doctor?->full_name ?? '-',
                'specialty' => $doctor?->specialty ?? '-',
                'total_requests' => $items->count(),
                'approved_count' => $items->where('status', 'disetujui')->count(),
                'pending_count' => $items->where('status', 'pending')->count(),
                'rejected_count' => $items->where('status', 'ditolak')->count(),
                'cancelled_count' => $items->where('status', 'dibatalkan')->count(),
                'approved_days' => (int) $items->where('status', 'disetujui')->sum('duration_days'),
            ];
        })->sortByDesc('approved_days')->values();

        if ($periodStart === '' && $periodEnd === '') {
            $periodLabel = 'Semua Periode';
            $filePeriod = 'semua-periode';
        } elseif ($periodStart !== '' && $periodEnd !== '') {
            $startLabel = Carbon::createFromFormat('Y-m', $periodStart)->translatedFormat('F Y');
            $endLabel = Carbon::createFromFormat('Y-m', $periodEnd)->translatedFormat('F Y');
            $periodLabel = $periodStart === $periodEnd ? $startLabel : "{$startLabel} - {$endLabel}";
            $filePeriod = $periodStart === $periodEnd ? $periodStart : "{$periodStart}-sd-{$periodEnd}";
        } elseif ($periodStart !== '') {
            $periodLabel = 'Mulai ' . Carbon::createFromFormat('Y-m', $periodStart)->translatedFormat('F Y');
            $filePeriod = "mulai-{$periodStart}";
        } else {
            $periodLabel = 'Sampai ' . Carbon::createFromFormat('Y-m', $periodEnd)->translatedFormat('F Y');
            $filePeriod = "sampai-{$periodEnd}";
        }

        return compact(
            'leaves',
            'period',
            'periodStart',
            'periodEnd',
            'periodLabel',
            'filePeriod',
            'statusFilter',
            'ksmFilter',
            'ksmOptions',
            'search',
            'totalRequests',
            'approvedRequests',
            'pendingRequests',
            'rejectedRequests',
            'cancelledRequests',
            'totalApprovedDays',
            'doctorSummaries'
        );
    }
}
