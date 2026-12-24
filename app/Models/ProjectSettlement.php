<?php

namespace App\Models;

use App\Enums\SettlementStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'settlement_number',
        'project_id',
        'prepared_by',
        'approved_by',
        'total_disbursed',
        'total_spent',
        'total_returned',
        'variance_amount',
        'status',
        'closing_notes',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'total_disbursed' => 'decimal:2',
            'total_spent' => 'decimal:2',
            'total_returned' => 'decimal:2',
            'variance_amount' => 'decimal:2',
            'status' => SettlementStatus::class,
            'settled_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('project', fn (Builder $projectQuery): Builder => $projectQuery->visibleTo($user));
    }
}
