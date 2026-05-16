<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectStageRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'actual_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(ErpOptions::values('stage_statuses'))],
            'progress_percentage' => ['required', 'integer', 'between:0,100'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم المرحلة',
            'description' => 'وصف المرحلة',
            'start_date' => 'تاريخ البداية',
            'expected_end_date' => 'تاريخ النهاية المتوقع',
            'actual_completion_date' => 'تاريخ التنفيذ الفعلي',
            'status' => 'حالة المرحلة',
            'progress_percentage' => 'نسبة الإنجاز',
            'sort_order' => 'الترتيب',
            'notes' => 'الملاحظات',
        ];
    }
}
