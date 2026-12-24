<?php

namespace App\Models;

use App\Enums\FundReturnStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FundReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_number',
        'project_id',
        'returned_by',
        'received_by',
        'amount',
        'return_method',
        'reference_number',
        'reason',
        'status',
        'returned_at',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'return_method' => PaymentMethod::class,
            'status' => FundReturnStatus::class,
            'returned_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('project', fn (Builder $projectQuery): Builder => $projectQuery->visibleTo($user));
    }
}
