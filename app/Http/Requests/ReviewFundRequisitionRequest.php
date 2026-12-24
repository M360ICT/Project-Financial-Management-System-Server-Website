<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\ReviewDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewFundRequisitionRequest extends FormRequest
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
            'decision' => ['required', Rule::in(ReviewDecision::values())],
            'approved_amount' => ['nullable', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'remarks' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:decision,rejected',
                'required_if:decision,returned_for_revision',
            ],
            'allocation_mode' => ['nullable', 'in:manual,fifo'],
            'item_decisions' => ['nullable', 'array'],
            'item_decisions.*.id' => ['required', 'integer', 'exists:fund_requisition_items,id'],
            'item_decisions.*.selected' => ['required', 'boolean'],
            'item_decisions.*.approved_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'send_payment_now' => ['sometimes', 'boolean'],
            'payment_method' => ['required_if:send_payment_now,true', 'nullable', Rule::in(PaymentMethod::values())],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'payment_details' => ['nullable', 'array'],
            'payment_details.bank_name' => ['nullable', 'string', 'max:120'],
            'payment_details.account_number' => ['nullable', 'string', 'max:80'],
            'payment_details.branch_name' => ['nullable', 'string', 'max:120'],
            'payment_details.routing_number' => ['nullable', 'string', 'max:60'],
            'payment_details.provider_name' => ['nullable', 'string', 'max:80'],
            'payment_details.cheque_number' => ['nullable', 'string', 'max:80'],
            'payment_proof' => ['nullable', 'file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ];
    }
}
