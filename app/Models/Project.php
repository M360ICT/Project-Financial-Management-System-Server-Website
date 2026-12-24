<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'client_name',
        'description',
        'allocated_budget',
        'currency',
        'status',
        'start_date',
        'end_date',
        'created_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'allocated_budget' => 'decimal:2',
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    public function projectAssignments(): HasMany
    {
        return $this->assignments();
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class)->where('is_active', true);
    }

    public function accountants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_assignments')
            ->withPivot(['assigned_by', 'assignment_role', 'is_active', 'assigned_at', 'revoked_at'])
            ->withTimestamps();
    }

    public function activeAccountants(): BelongsToMany
    {
        return $this->accountants()->wherePivot('is_active', true);
    }

    public function fundRequisitions(): HasMany
    {
        return $this->hasMany(FundRequisition::class);
    }

    public function fundDisbursements(): HasMany
    {
        return $this->hasMany(FundDisbursement::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function expenseAttachments(): HasMany
    {
        return $this->hasMany(ExpenseAttachment::class);
    }

    public function additionalFundRequests(): HasMany
    {
        return $this->hasMany(AdditionalFundRequest::class);
    }

    public function fundReturns(): HasMany
    {
        return $this->hasMany(FundReturn::class);
    }

    public function settlement(): HasOne
    {
        return $this->hasOne(ProjectSettlement::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('assignments', function (Builder $subQuery) use ($user): void {
            $subQuery->where('user_id', $user->id)
                ->where('is_active', true);
        });
    }
}
