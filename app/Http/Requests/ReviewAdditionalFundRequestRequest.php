<?php

namespace App\Http\Requests;

use App\Enums\AdditionalFundStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAdditionalFundRequestRequest extends FormRequest
{
    public function authorize(): bool
        {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([AdditionalFundStatus::Approved->value, AdditionalFundStatus::Rejected->value])],
            'approved_amount' => ['nullable', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'review_notes' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ];
    }
}
