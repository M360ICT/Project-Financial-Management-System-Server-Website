<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFundDisbursementRequest extends FormRequest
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
        $maxKb = (int) config('portal.attachment_max_kb', 10240);
        $allowedMimes = implode(',', config('portal.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']));

        return [
            'fund_requisition_id' => ['nullable', 'integer', 'exists:fund_requisitions,id'],
            'selected_item_ids' => ['nullable', 'array'],
            'selected_item_ids.*' => ['integer', 'exists:fund_requisition_items,id'],
            'recipient_user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'disbursed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ];
    }
}
