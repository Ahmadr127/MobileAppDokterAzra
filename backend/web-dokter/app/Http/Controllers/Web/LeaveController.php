<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveAttachment;
use Carbon\Carbon;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $query = LeaveRequest::with(['poliReplacementDoctor', 'igdVisiteReplacementDoctor'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $leaves = $query->get();
        $quota = $doctor->annual_leave_quota;

        return view('leaves.index', compact('leaves', 'quota', 'doctor'));
    }

    public function create()
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();
        $replacementDoctors = Doctor::where('is_active', true)
            ->where('id', '!=', $doctor->id)
            ->get();

        return view('leaves.create', compact('doctor', 'replacementDoctors'));
    }

    public function store(Request $request)
    {
        $doctor = Auth::user()->doctor ?? Doctor::first();

        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_reason_category' => 'required|in:ibadah,liburan,seminar,keluarga,sakit,pendidikan,lainnya',
            'custom_leave_reason' => 'required_if:leave_reason_category,lainnya|nullable|min:3',
            'poli_replacement_doctor_id' => 'required|exists:doctors,id|different:doctor_id',
            'igd_visite_replacement_doctor_id' => 'required|exists:doctors,id|different:doctor_id',
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // wajib unggah, max 5 MB
        ]);

        if ($request->poli_replacement_doctor_id == $doctor->id || $request->igd_visite_replacement_doctor_id == $doctor->id) {
            return back()->withErrors(['poli_replacement_doctor_id' => 'Dokter pengganti tidak boleh diri sendiri.'])->withInput();
        }

        if ($request->poli_replacement_doctor_id == $request->igd_visite_replacement_doctor_id) {
            return back()->withErrors(['igd_visite_replacement_doctor_id' => 'Dokter pengganti Praktik Poli dan Konsul IGD & Visite harus berbeda.'])->withInput();
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $durationDays = (int) $startDate->diffInDays($endDate, true) + 1;

        DB::transaction(function () use ($request, $doctor, $startDate, $endDate, $durationDays) {
            $leave = LeaveRequest::create([
                'doctor_id' => $doctor->id,
                'leave_reason_category' => $request->leave_reason_category,
                'custom_leave_reason' => $request->custom_leave_reason,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'duration_days' => $durationDays,
                'poli_replacement_doctor_id' => $request->poli_replacement_doctor_id,
                'igd_visite_replacement_doctor_id' => $request->igd_visite_replacement_doctor_id,
                'status' => 'pending',
                'approval_stage' => 'level_1_review',
                'submitted_at' => Carbon::now(),
            ]);

            // Handle file upload to shared storage
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $originalName = $file->getClientOriginalName();
                $mimeType = $file->getClientMimeType() ?: 'application/octet-stream';
                $fileSize = $file->getSize() ?: 0;

                $filename = time() . '_' . $originalName;
                $storagePath = base_path('../../storage/bukti-cuti');
                if (!file_exists($storagePath)) {
                    @mkdir($storagePath, 0777, true);
                }
                $file->move($storagePath, $filename);

                LeaveAttachment::create([
                    'leave_request_id' => $leave->id,
                    'file_name' => $originalName,
                    'storage_key' => $filename,
                    'mime_type' => $mimeType,
                    'file_size_bytes' => $fileSize,
                    'uploaded_at' => Carbon::now(),
                ]);
            }
        });

        return redirect()->route('leaves.index')->with('success', 'Pengajuan cuti berhasil dikirim ke Manajer (Tinjauan Tingkat 1).');
    }
}
