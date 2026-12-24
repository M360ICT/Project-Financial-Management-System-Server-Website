<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFundRequisitionRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:180'],
            'purpose' => ['required', 'string', 'max:5000'],
            'needed_by_date' => ['nullable', 'date'],
            'request_type' => ['required', 'in:total,category'],
            'requested_amount' => ['required_if:request_type,total', 'nullable', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'items' => ['required_if:request_type,category', 'array', 'min:1'],
            'items.*.category' => ['required', 'string', 'max:100'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'save_as_draft' => ['sometimes', 'boolean'],
            'attachment' => ['nullable', 'file', "max:{$maxKb}", "mimes:{$allowedMimes}"],
        ];
    }
}
