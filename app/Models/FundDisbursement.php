<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\FundDisbursementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FundDisbursement extends Model
{
    /** @use HasFactory<FundDisbursementFactory> */
    use HasFactory;

    protected $fillable = [
        'disbursement_number',
        'project_id',
        'fund_requisition_id',
        'fund_requisition_item_ids',
        'disbursed_by',
        'recipient_user_id',
        'received_by',
        'amount',
        'payment_method',
        'reference_number',
        'payment_details',
        'disbursed_at',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'fund_requisition_item_ids' => 'array',
            'payment_details' => 'array',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'disbursed_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function fundRequisition(): BelongsTo
    {
        return $this->belongsTo(FundRequisition::class);
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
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
