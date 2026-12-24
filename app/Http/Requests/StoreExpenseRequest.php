<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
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
            'fund_disbursement_id' => ['nullable', 'integer', 'exists:fund_disbursements,id'],
            'category' => ['required', 'string', 'max:100'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'expense_date' => ['required', 'date'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ];
    }
}
