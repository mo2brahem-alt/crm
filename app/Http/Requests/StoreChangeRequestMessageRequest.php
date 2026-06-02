<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChangeRequestMessageRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isClientPortal = $this->user()?->role === 'client';

        $this->merge([
            'message_type' => $isClientPortal ? 'client_reply' : ($this->message_type ?: 'general'),
        ]);
    }

    public function rules(): array
    {
        $isClientPortal = $this->user()?->role === 'client';

        return [
            'message_type' => $isClientPortal
                ? ['required', Rule::in(['client_reply'])]
                : ['required', Rule::in(['general', 'requirements_request', 'attachments_request'])],
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'message_type' => 'نوع الرسالة',
            'body' => 'الرسالة',
            'attachments' => 'المرفقات',
            'attachments.*' => 'ملف مرفق',
        ];
    }
}
