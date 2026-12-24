<?php

namespace App\Models;

use App\Enums\RequisitionStatus;
use Database\Factories\FundRequisitionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FundRequisition extends Model
{
    /** @use HasFactory<FundRequisitionFactory> */
    use HasFactory;

    protected $fillable = [
        'requisition_number',
        'project_id',
        'requested_by',
        'title',
        'purpose',
        'requested_amount',
        'approved_amount',
        'needed_by_date',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'needed_by_date' => 'date',
            'status' => RequisitionStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(FundRequisitionItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(RequisitionReview::class);
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(FundDisbursement::class);
    }

    public function additionalFundRequests(): HasMany
    {
        return $this->hasMany(AdditionalFundRequest::class);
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
