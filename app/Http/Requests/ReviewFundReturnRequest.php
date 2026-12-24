<?php

namespace App\Http\Requests;

use App\Enums\FundReturnStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewFundReturnRequest extends FormRequest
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
            'status' => ['required', Rule::in([FundReturnStatus::Acknowledged->value, FundReturnStatus::Rejected->value])],
        ];
    }
}
