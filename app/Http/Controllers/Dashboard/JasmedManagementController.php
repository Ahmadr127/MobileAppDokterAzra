<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\JasmedItem;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\AuditLog;
use App\Models\Notification;
use Carbon\Carbon;

class JasmedManagementController extends Controller
{
    public function index(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $query = JasmedItem::with('doctor')
            ->orderByDesc('service_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(patient_label) LIKE ?', ["%{$escaped}%"])
                    ->orWhereHas('doctor', fn ($dq) => $dq->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"]));
            });
        }

        $items = $query->get();
        $doctors = Doctor::where('is_active', true)->orderBy('full_name')->get();
        $patients = Patient::orderBy('full_name')->get();

        $allItems = JasmedItem::all();
        $pendingAmount = $allItems->where('status', 'pending')->sum('amount');
        $verifiedAmount = $allItems->where('status', 'terverifikasi')->sum('amount');
        $disbursedAmount = $allItems->where('status', 'cair')->sum('amount');
        $filterCounts = [
            'all' => $allItems->count(),
            'pending' => $allItems->where('status', 'pending')->count(),
            'terverifikasi' => $allItems->where('status', 'terverifikasi')->count(),
            'cair' => $allItems->where('status', 'cair')->count(),
        ];

        $oldJasmedDoctorLabel = old('doctor_id')
            ? Doctor::query()->whereKey((int) old('doctor_id'))->value('full_name')
            : '';
        $oldJasmedPatientLabel = old('patient_id')
            ? Patient::query()->whereKey((int) old('patient_id'))->value('full_name')
            : '';

        return view('dasbor.jasmed.index', compact(
            'items',
            'doctors',
            'patients',
            'search',
            'pendingAmount',
            'verifiedAmount',
            'disbursedAmount',
            'filterCounts',
            'oldJasmedDoctorLabel',
            'oldJasmedPatientLabel'
        ));
    }

    public function searchPatients(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Patient::query()->orderBy('full_name');
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(medical_record_no) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $paginator = $query->paginate($perPage, ['id', 'full_name', 'medical_record_no']);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Patient $p) => [
                'id' => $p->id,
                'label' => $p->full_name,
                'sublabel' => $p->medical_record_no,
            ])->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function searchDoctors(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $perPage = min(max((int) $request->query('per_page', 15), 5), 30);

        $query = Doctor::query()->where('is_active', true)->orderBy('full_name');
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $query->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(specialty) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $paginator = $query->paginate($perPage, ['id', 'full_name', 'specialty']);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Doctor $d) => [
                'id' => $d->id,
                'label' => $d->full_name,
                'sublabel' => $d->specialty,
            ])->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isKeuangan()) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_type' => 'required|string|max:150',
            'patient_id' => 'required|exists:patients,id',
            'amount' => 'required|numeric|min:1000',
            'service_date' => 'required|date|after_or_equal:today',
        ]);

        $patient = Patient::findOrFail($request->patient_id);
        $patientLabel = $patient->location_label
            ? "{$patient->full_name} ({$patient->location_label})"
            : $patient->full_name;

        $serviceDate = Carbon::parse($request->service_date);

        $item = JasmedItem::create([
            'doctor_id' => $request->doctor_id,
            'service_type' => $request->service_type,
            'patient_label' => $patientLabel,
            'amount' => $request->amount,
            'status' => 'pending',
            'service_date' => $serviceDate,
            'period_key' => $serviceDate->format('Y-m'),
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'JASMED_ITEM_CREATED',
            'target_type' => 'JasmedItem',
            'target_id' => $item->id,
            'new_values' => $item->toArray(),
        ]);

        return back()->with('success', 'Tagihan jasa medis baru berhasil ditambahkan.');
    }

    public function verify($id)
    {
        $user = Auth::user();
        if (!$user->isKeuangan()) {
            abort(403, 'Akses ditolak.');
        }

        DB::transaction(function () use ($id, $user) {
            $item = JasmedItem::where('id', $id)->lockForUpdate()->firstOrFail();
            $oldValues = $item->toArray();

            $item->update([
                'status' => 'terverifikasi',
                'verified_at' => Carbon::now(),
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'JASMED_STATUS_VERIFIED',
                'target_type' => 'JasmedItem',
                'target_id' => $item->id,
                'old_values' => $oldValues,
                'new_values' => $item->fresh()->toArray(),
            ]);
        });

        return back()->with('success', 'Status tagihan jasmed berhasil diverifikasi.');
    }

    public function disburse($id)
    {
        $user = Auth::user();
        if (!$user->isKeuangan()) {
            abort(403, 'Akses ditolak.');
        }

        DB::transaction(function () use ($id, $user) {
            $item = JasmedItem::where('id', $id)->lockForUpdate()->firstOrFail();
            $oldValues = $item->toArray();

            $item->update([
                'status' => 'cair',
                'disbursed_at' => Carbon::now(),
            ]);

            AuditLog::create([
                'actor_user_id' => $user->id,
                'action' => 'JASMED_STATUS_DISBURSED',
                'target_type' => 'JasmedItem',
                'target_id' => $item->id,
                'old_values' => $oldValues,
                'new_values' => $item->fresh()->toArray(),
            ]);

            if ($item->doctor?->user_id) {
                Notification::create([
                    'user_id' => $item->doctor->user_id,
                    'category' => 'jasmed',
                    'title' => 'Jasa Medis Telah Dicairkan',
                    'body' => "Honorarium tindakan {$item->service_type} sebesar Rp " . number_format($item->amount, 0, ',', '.') . " telah dicairkan.",
                    'is_read' => false,
                ]);
            }
        });

        return back()->with('success', 'Dana tagihan jasmed telah dicairkan ke payroll dokter.');
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->isKeuangan()) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_type' => 'required|string|max:150',
            'patient_label' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1000',
            'service_date' => 'required|date',
            'status' => 'required|in:pending,terverifikasi,cair',
        ]);

        $item = JasmedItem::findOrFail($id);
        $oldValues = $item->toArray();
        $serviceDate = Carbon::parse($request->service_date);

        $item->update([
            'doctor_id' => $request->doctor_id,
            'service_type' => $request->service_type,
            'patient_label' => $request->patient_label,
            'amount' => $request->amount,
            'service_date' => $serviceDate,
            'period_key' => $serviceDate->format('Y-m'),
            'status' => $request->status,
            'verified_at' => in_array($request->status, ['terverifikasi', 'cair']) ? ($item->verified_at ?? Carbon::now()) : null,
            'disbursed_at' => $request->status === 'cair' ? ($item->disbursed_at ?? Carbon::now()) : null,
        ]);

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'JASMED_ITEM_UPDATED',
            'target_type' => 'JasmedItem',
            'target_id' => $item->id,
            'old_values' => $oldValues,
            'new_values' => $item->fresh()->toArray(),
        ]);

        return back()->with('success', 'Data tagihan jasa medis berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (!Auth::user()->isKeuangan()) {
            abort(403, 'Akses ditolak.');
        }

        $item = JasmedItem::findOrFail($id);
        $oldValues = $item->toArray();
        $item->delete();

        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => 'JASMED_ITEM_DELETED',
            'target_type' => 'JasmedItem',
            'target_id' => $id,
            'old_values' => $oldValues,
        ]);

        return back()->with('success', 'Data tagihan jasa medis berhasil dihapus.');
    }
}
