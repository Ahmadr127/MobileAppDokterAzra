<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalWorkflow extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'is_default',
        'min_duration_days',
        'max_duration_days',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'min_duration_days' => 'integer',
        'max_duration_days' => 'integer',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalWorkflowStep::class, 'workflow_id')
            ->orderBy('step_order');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'workflow_id');
    }

    public function matchesDuration(int $durationDays): bool
    {
        if ($this->min_duration_days === null && $this->max_duration_days === null) {
            return false;
        }

        if ($this->min_duration_days !== null && $durationDays < $this->min_duration_days) {
            return false;
        }

        if ($this->max_duration_days !== null && $durationDays > $this->max_duration_days) {
            return false;
        }

        return true;
    }

    public function durationRuleLabel(): string
    {
        if ($this->min_duration_days !== null && $this->max_duration_days !== null) {
            return "{$this->min_duration_days} – {$this->max_duration_days} hari";
        }
        if ($this->min_duration_days !== null) {
            return ">= {$this->min_duration_days} hari";
        }
        if ($this->max_duration_days !== null) {
            return "<= {$this->max_duration_days} hari";
        }

        return 'Semua durasi';
    }
}
