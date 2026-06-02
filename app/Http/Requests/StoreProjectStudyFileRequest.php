<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectStudyFileRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_client_viewable' => $this->boolean('is_client_viewable'),
            'sort_order' => $this->integer('sort_order') ?: 0,
            'description' => $this->description ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt', 'max:20480'],
            'visibility_type' => ['required', Rule::in(ErpOptions::values('project_study_file_visibility_types'))],
            'is_client_viewable' => [
                'nullable',
                'boolean',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! (bool) $value) {
                        return;
                    }

                    $file = $this->file('file');

                    if (! $file) {
                        return;
                    }

                    $mimeType = $file->getClientMimeType() ?: $file->getMimeType() ?: '';

                    if ($mimeType !== 'application/pdf' && ! str_starts_with($mimeType, 'image/')) {
                        $fail('يمكن إتاحة ملفات PDF والصور فقط للمعاينة الآمنة داخل بوابة العميل.');
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'عنوان ملف الدراسة',
            'description' => 'الوصف',
            'file' => 'ملف الدراسة',
            'visibility_type' => 'نوع الظهور',
            'is_client_viewable' => 'إتاحة الملف للعميل',
            'sort_order' => 'الترتيب',
        ];
    }
}
