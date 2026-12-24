<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFundReturnRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'return_method' => ['required', Rule::in(PaymentMethod::returnValues())],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'reason' => ['required', 'string', 'max:2000'],
            'returned_at' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ];
    }
}
