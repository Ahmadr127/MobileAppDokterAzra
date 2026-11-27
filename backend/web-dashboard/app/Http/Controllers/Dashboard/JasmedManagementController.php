<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\JasmedItem;
use App\Models\AuditLog;
use App\Models\Notification;
use Carbon\Carbon;

class JasmedManagementController extends Controller
{
    public function index(Request $request)
    {
        $periodKey = $request->input('period', Carbon::now()->format('Y-m'));
        $query = JasmedItem::with('doctor')
            ->where('period_key', $periodKey)
            ->orderByDesc('service_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->get();

        $allItems = JasmedItem::where('period_key', $periodKey)->get();
        $pendingAmount = $allItems->where('status', 'pending')->sum('amount');
        $verifiedAmount = $allItems->where('status', 'terverifikasi')->sum('amount');
        $disbursedAmount = $allItems->where('status', 'cair')->sum('amount');

        return view('dashboard.jasmed.index', compact(
            'items',
            'pendingAmount',
            'verifiedAmount',
            'disbursedAmount',
            'periodKey'
        ));
    }

    public function verify($id)
    {
        $user = Auth::user();
        if (!$user->isKeuangan() && $user->role !== 'super_admin') {
            abort(403, 'Akses khusus Bagian Keuangan.');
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
        if (!$user->isKeuangan() && $user->role !== 'super_admin') {
            abort(403, 'Akses khusus Bagian Keuangan.');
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

            Notification::create([
                'doctor_id' => $item->doctor_id,
                'category' => 'jasmed',
                'title' => 'Jasa Medis Telah Dicairkan',
                'body' => "Honorarium tindakan {$item->service_type} sebesar Rp " . number_format($item->amount, 0, ',', '.') . " telah dicairkan.",
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Dana tagihan jasmed telah dicairkan ke payroll dokter.');
    }
}
