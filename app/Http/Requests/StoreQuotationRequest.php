<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\Quotation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuotationRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'project_id' => $this->project_id ?: null,
            'change_request_id' => $this->change_request_id ?: null,
            'parent_quotation_id' => $this->parent_quotation_id ?: null,
            'currency' => $this->currency ? strtoupper((string) $this->currency) : 'EGP',
            'title' => $this->title ?: null,
            'description' => $this->description ?: null,
            'valid_until' => $this->valid_until ?: null,
            'discount' => $this->discount !== '' ? $this->discount : 0,
            'tax' => $this->tax !== '' ? $this->tax : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'project_id' => [
                'nullable',
                'exists:projects,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $matchesClient = Project::query()
                        ->whereKey($value)
                        ->where('client_id', $this->integer('client_id'))
                        ->exists();

                    if (! $matchesClient) {
                        $fail('المشروع المحدد غير مرتبط بالعميل المختار.');
                    }
                },
            ],
            'change_request_id' => [
                'nullable',
                'exists:change_requests,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    if (! $this->integer('project_id')) {
                        $fail('يجب اختيار المشروع قبل ربط عرض السعر بطلب تغيير.');

                        return;
                    }

                    $changeRequest = ChangeRequest::query()
                        ->with('project:id,client_id')
                        ->find($value);

                    if (! $changeRequest || (int) $changeRequest->project_id !== $this->integer('project_id')) {
                        $fail('طلب التغيير المحدد غير مرتبط بالمشروع المختار.');

                        return;
                    }

                    if ((int) $changeRequest->project?->client_id !== $this->integer('client_id')) {
                        $fail('طلب التغيير المحدد غير مرتبط بالعميل المختار.');
                    }
                },
            ],
            'parent_quotation_id' => [
                'nullable',
                'exists:quotations,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $quotation = Quotation::query()->find($value);

                    if (! $quotation || (int) $quotation->client_id !== $this->integer('client_id')) {
                        $fail('عرض السعر الأصلي المحدد لا ينتمي إلى العميل المختار.');

                        return;
                    }

                    if ($this->integer('project_id') && (int) $quotation->project_id !== $this->integer('project_id')) {
                        $fail('عرض السعر الأصلي المحدد لا ينتمي إلى المشروع المختار.');
                    }
                },
            ],
            'quotation_number' => ['required', 'string', 'max:80', 'unique:quotations,quotation_number'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'currency' => ['required', Rule::in(ErpOptions::values('project_currencies'))],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(ErpOptions::values('quotation_statuses'))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'string'],
            'execution_period' => ['nullable', 'string', 'max:255'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:160'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'العميل',
            'project_id' => 'المشروع',
            'change_request_id' => 'طلب التغيير',
            'parent_quotation_id' => 'عرض السعر الأصلي',
            'quotation_number' => 'رقم عرض السعر',
            'title' => 'عنوان عرض السعر',
            'description' => 'وصف عرض السعر',
            'issue_date' => 'تاريخ الإصدار',
            'valid_until' => 'تاريخ انتهاء الصلاحية',
            'currency' => 'العملة',
            'discount' => 'الخصم',
            'tax' => 'الضريبة',
            'status' => 'الحالة',
            'notes' => 'الملاحظات',
            'terms' => 'الشروط والأحكام',
            'execution_period' => 'مدة التنفيذ',
            'payment_terms' => 'شروط الدفع',
            'items' => 'البنود',
            'items.*.item_name' => 'اسم البند',
            'items.*.description' => 'وصف البند',
            'items.*.quantity' => 'الكمية',
            'items.*.unit_price' => 'سعر الوحدة',
        ];
    }
}
