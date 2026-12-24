<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', config('portal.attachment_allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png', 'webp']));
        $maxKb = (int) config('portal.attachment_max_kb', 10240);

        return [
            'file' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ];
    }
}
