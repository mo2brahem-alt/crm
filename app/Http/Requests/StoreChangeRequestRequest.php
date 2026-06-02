<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChangeRequestRequest extends FormRequest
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
            'cost' => ($this->cost !== null && $this->cost !== '') ? $this->cost : 0,
            'selling_price' => ($this->selling_price !== null && $this->selling_price !== '') ? $this->selling_price : 0,
            'progress_percentage' => ($this->progress_percentage !== null && $this->progress_percentage !== '') ? $this->progress_percentage : 0,
            'estimated_delivery_date' => $this->estimated_delivery_date ?: null,
            'actual_delivery_date' => $this->actual_delivery_date ?: null,
            'requested_by' => $isClientPortal ? 'client' : $this->requested_by,
            'status' => $isClientPortal ? 'new' : $this->status,
            'request_date' => $this->request_date ?: now()->toDateString(),
            'reopen_project' => $this->boolean('reopen_project'),
        ]);
    }

    public function rules(): array
    {
        $isClientPortal = $this->user()?->role === 'client';

        return [
            'project_id' => ['required', 'exists:projects,id'],
            'cr_number' => $isClientPortal
                ? ['nullable', 'string', 'max:80']
                : ['required', 'string', 'max:80', 'unique:change_requests,cr_number'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'request_type' => ['required', Rule::in(ErpOptions::values('change_request_request_types'))],
            'requested_by' => ['nullable', Rule::in(ErpOptions::values('change_request_requested_by'))],
            'request_date' => ['required', 'date'],
            'execution_context' => ['required', Rule::in(ErpOptions::values('change_request_execution_contexts'))],
            'cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'estimated_delivery_date' => ['nullable', 'date', 'after_or_equal:request_date'],
            'actual_delivery_date' => ['nullable', 'date', 'after_or_equal:request_date'],
            'status' => ['nullable', Rule::in(ErpOptions::values('change_request_statuses'))],
            'progress_percentage' => ['nullable', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'reopen_project' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,svg,pdf,doc,docx,xls,xlsx,csv,txt,zip', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'project_id' => 'المشروع',
            'cr_number' => 'رقم طلب التغيير',
            'title' => 'عنوان الطلب',
            'description' => 'الوصف',
            'request_type' => 'نوع الطلب',
            'requested_by' => 'مقدم الطلب',
            'request_date' => 'تاريخ الطلب',
            'execution_context' => 'سياق التنفيذ',
            'cost' => 'التكلفة',
            'selling_price' => 'سعر البيع',
            'estimated_delivery_date' => 'تاريخ التسليم المتوقع',
            'actual_delivery_date' => 'تاريخ التسليم الفعلي',
            'status' => 'الحالة',
            'progress_percentage' => 'نسبة الإنجاز',
            'notes' => 'الملاحظات',
            'attachments' => 'المرفقات',
            'attachments.*' => 'ملف مرفق',
        ];
    }
}
