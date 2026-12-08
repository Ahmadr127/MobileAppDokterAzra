<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ApprovalWorkflow;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WorkflowManagementController extends Controller
{
    public function index()
    {
        $workflows = ApprovalWorkflow::withCount('steps')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('dasbor.workflow.index', compact('workflows'));
    }

    public function show(int $id)
    {
        $workflow = ApprovalWorkflow::with('steps.role')->findOrFail($id);

        return view('dasbor.workflow.detail', compact('workflow'));
    }

    public function create()
    {
        $roles = Role::orderBy('display_name')->get(['id', 'name', 'display_name']);

        return view('dasbor.workflow.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateWorkflow($request);

        $workflow = DB::transaction(function () use ($validated) {
            $isDefault = (bool) ($validated['is_default'] ?? false);
            $isActive = $isDefault ? true : (bool) ($validated['is_active'] ?? true);

            if ($isDefault) {
                ApprovalWorkflow::where('is_default', true)->update(['is_default' => false]);
            }

            $workflow = ApprovalWorkflow::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $isActive,
                'is_default' => $isDefault,
                'min_duration_days' => $validated['min_duration_days'] ?? null,
                'max_duration_days' => $validated['max_duration_days'] ?? null,
            ]);

            $this->syncSteps($workflow, $validated['steps']);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'WORKFLOW_CREATED',
                'target_type' => 'ApprovalWorkflow',
                'target_id' => $workflow->id,
                'new_values' => $workflow->load('steps')->toArray(),
            ]);

            return $workflow;
        });

        return redirect()->route('dashboard.workflows.show', $workflow->id)
            ->with('success', "Workflow \"{$workflow->name}\" berhasil ditambahkan.");
    }

    public function edit(int $id)
    {
        $workflow = ApprovalWorkflow::with('steps.role')->findOrFail($id);
        $roles = Role::orderBy('display_name')->get(['id', 'name', 'display_name']);

        return view('dasbor.workflow.edit', compact('workflow', 'roles'));
    }

    public function update(Request $request, int $id)
    {
        $workflow = ApprovalWorkflow::with('steps')->findOrFail($id);
        $validated = $this->validateWorkflow($request);

        $isDefault = (bool) ($validated['is_default'] ?? $workflow->is_default);
        $isActive = $isDefault ? true : (bool) ($validated['is_active'] ?? false);

        if ($workflow->is_default && !$isDefault) {
            $hasAnotherDefault = ApprovalWorkflow::where('id', '!=', $workflow->id)
                ->where('is_default', true)
                ->exists();
            if (!$hasAnotherDefault) {
                return back()->withInput()->withErrors([
                    'is_default' => 'Sistem wajib memiliki minimal 1 workflow default aktif. Tetapkan workflow lain sebagai default terlebih dahulu.',
                ]);
            }
        }

        $oldValues = $workflow->toArray();

        DB::transaction(function () use ($workflow, $validated, $isDefault, $isActive, $oldValues) {
            if ($isDefault) {
                ApprovalWorkflow::where('id', '!=', $workflow->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $workflow->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $isActive,
                'is_default' => $isDefault,
                'min_duration_days' => $validated['min_duration_days'] ?? null,
                'max_duration_days' => $validated['max_duration_days'] ?? null,
            ]);

            $this->syncSteps($workflow, $validated['steps']);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'WORKFLOW_UPDATED',
                'target_type' => 'ApprovalWorkflow',
                'target_id' => $workflow->id,
                'old_values' => $oldValues,
                'new_values' => $workflow->fresh('steps')->toArray(),
            ]);
        });

        return redirect()->route('dashboard.workflows.show', $workflow->id)
            ->with('success', "Workflow \"{$workflow->name}\" berhasil diperbarui.");
    }

    public function setDefault(int $id)
    {
        $workflow = ApprovalWorkflow::withCount('steps')->findOrFail($id);

        if ($workflow->steps_count < 1) {
            return back()->withErrors(['workflow' => 'Workflow tanpa langkah persetujuan tidak dapat dijadikan default.']);
        }

        DB::transaction(function () use ($workflow) {
            ApprovalWorkflow::where('is_default', true)->update(['is_default' => false]);
            $workflow->update([
                'is_default' => true,
                'is_active' => true,
            ]);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'WORKFLOW_SET_DEFAULT',
                'target_type' => 'ApprovalWorkflow',
                'target_id' => $workflow->id,
                'new_values' => ['is_default' => true, 'is_active' => true],
            ]);
        });

        return back()->with('success', "Workflow \"{$workflow->name}\" berhasil ditetapkan sebagai default.");
    }

    public function destroy(int $id)
    {
        $workflow = ApprovalWorkflow::findOrFail($id);

        if ($workflow->is_default) {
            return back()->withErrors(['workflow' => 'Workflow default tidak dapat dihapus. Jadikan workflow lain sebagai default terlebih dahulu.']);
        }

        $oldValues = $workflow->load('steps')->toArray();

        DB::transaction(function () use ($workflow, $oldValues) {
            $workflowId = $workflow->id;
            $workflow->delete();

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'WORKFLOW_DELETED',
                'target_type' => 'ApprovalWorkflow',
                'target_id' => $workflowId,
                'old_values' => $oldValues,
            ]);
        });

        return redirect()->route('dashboard.workflows.index')
            ->with('success', "Workflow \"{$workflow->name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateWorkflow(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'min_duration_days' => 'nullable|integer|min:1|max:365',
            'max_duration_days' => 'nullable|integer|min:1|max:365|gte:min_duration_days',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'required|string|max:100',
            'steps.*.role_id' => 'required|integer|exists:roles,id',
            'steps.*.is_required' => 'nullable|boolean',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function syncSteps(ApprovalWorkflow $workflow, array $steps): void
    {
        $workflow->steps()->delete();

        $order = 1;
        foreach (array_values($steps) as $step) {
            $workflow->steps()->create([
                'step_order' => $order++,
                'name' => trim((string) $step['name']),
                'role_id' => (int) $step['role_id'],
                'is_required' => (bool) ($step['is_required'] ?? true),
            ]);
        }
    }
}
