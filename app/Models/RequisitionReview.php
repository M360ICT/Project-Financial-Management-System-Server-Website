<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitionReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'fund_requisition_id',
        'reviewer_id',
        'decision',
        'approved_amount',
        'remarks',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
            'approved_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function fundRequisition(): BelongsTo
    {
        return $this->belongsTo(FundRequisition::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
