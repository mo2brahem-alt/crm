<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectAttachmentRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg,pdf,doc,docx,xls,xlsx,zip,txt', 'max:15360'],
            'category' => ['required', Rule::in(ErpOptions::values('attachment_categories'))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'عنوان المرفق',
            'file' => 'الملف',
            'category' => 'تصنيف الملف',
            'notes' => 'الملاحظات',
        ];
    }
}
