<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdditionalFundRequestRequest extends FormRequest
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
            'fund_requisition_id' => ['nullable', 'integer', 'exists:fund_requisitions,id'],
            'requested_amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'justification' => ['required', 'string', 'max:3000'],
        ];
    }
}
