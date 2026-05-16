<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', Rule::in(ErpOptions::values('project_types'))],
            'currency' => ['required', Rule::in(ErpOptions::values('project_currencies'))],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'expected_delivery_date' => ['required', 'date', 'after_or_equal:start_date'],
            'actual_delivery_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(ErpOptions::values('project_statuses'))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'العميل',
            'name' => 'اسم المشروع',
            'type' => 'نوع المشروع',
            'currency' => 'عملة المشروع',
            'description' => 'وصف المشروع',
            'logo' => 'شعار المشروع',
            'price' => 'سعر المشروع',
            'cost' => 'تكلفة المشروع',
            'start_date' => 'تاريخ البداية',
            'expected_delivery_date' => 'تاريخ التسليم المتوقع',
            'actual_delivery_date' => 'تاريخ التسليم الفعلي',
            'status' => 'حالة المشروع',
            'notes' => 'الملاحظات',
        ];
    }
}
