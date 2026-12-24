<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundRequisitionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'fund_requisition_id',
        'category',
        'description',
        'quantity',
        'unit_cost',
        'total_amount',
        'approved_amount',
        'item_status',
        'is_disbursed',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'is_disbursed' => 'boolean',
        ];
    }

    public function fundRequisition(): BelongsTo
    {
        return $this->belongsTo(FundRequisition::class);
    }
}
