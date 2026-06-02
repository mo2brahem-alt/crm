<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\Quotation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $schedules = collect($this->input('payment_schedules', []))
            ->map(function ($schedule, int $index) {
                return [
                    'id' => $schedule['id'] ?? null,
                    'title' => $schedule['title'] ?? null,
                    'description' => $schedule['description'] ?? null,
                    'payment_type' => $schedule['payment_type'] ?? null,
                    'amount' => $schedule['amount'] !== '' ? ($schedule['amount'] ?? null) : null,
                    'percentage' => $schedule['percentage'] !== '' ? ($schedule['percentage'] ?? null) : null,
                    'due_date' => $schedule['due_date'] ?: null,
                    'sort_order' => $schedule['sort_order'] ?? ($index + 1),
                    'status' => $schedule['status'] ?? 'draft',
                    'notes' => $schedule['notes'] ?? null,
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'start_date' => $this->start_date ?: null,
            'expected_end_date' => $this->expected_end_date ?: null,
            'currency' => $this->currency ? strtoupper((string) $this->currency) : 'EGP',
            'description' => $this->description ?: null,
            'notes' => $this->notes ?: null,
            'terms' => $this->terms ?: null,
            'payment_terms' => $this->payment_terms ?: null,
            'payment_schedules' => $schedules,
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'quotation_id' => [
                'required',
                'exists:quotations,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $quotation = Quotation::query()->find($value);
                    $currentContractId = $this->route('contract')?->id;

                    if (! $quotation) {
                        return;
                    }

                    if ((int) $quotation->client_id !== $this->integer('client_id')) {
                        $fail('عرض السعر المحدد غير مرتبط بالعميل المختار.');

                        return;
                    }

                    if ($quotation->status !== 'accepted') {
                        $fail('لا يمكن إنشاء عقد إلا من عرض سعر حالته مقبول.');

                        return;
                    }

                    if (
                        $quotation->contracts()
                            ->when($currentContractId, fn ($query) => $query->whereKeyNot($currentContractId))
                            ->exists()
                    ) {
                        $fail('يوجد عقد مرتبط بهذا العرض بالفعل، ويمكنك فتحه وتعديله بدل إنشاء عقد جديد.');
                    }
                },
            ],
            'contract_number' => ['required', 'string', 'max:80', 'unique:contracts,contract_number'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'contract_date' => ['required', 'date'],
            'start_date' => ['nullable', 'date', 'after_or_equal:contract_date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', Rule::in(array_keys(config('erp.project_currencies', [])))],
            'status' => ['required', Rule::in(array_keys(config('erp.contract_statuses', [])))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'payment_schedules' => ['required', 'array', 'min:1'],
            'payment_schedules.*.id' => ['nullable', 'integer'],
            'payment_schedules.*.title' => ['required', 'string', 'max:255'],
            'payment_schedules.*.description' => ['nullable', 'string', 'max:1000'],
            'payment_schedules.*.payment_type' => ['required', Rule::in(array_keys(config('erp.contract_payment_types', [])))],
            'payment_schedules.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payment_schedules.*.percentage' => ['nullable', 'numeric', 'between:0.01,100'],
            'payment_schedules.*.due_date' => ['nullable', 'date', 'after_or_equal:contract_date'],
            'payment_schedules.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'payment_schedules.*.status' => ['required', Rule::in(array_keys(config('erp.contract_payment_schedule_statuses', [])))],
            'payment_schedules.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ($this->input('payment_schedules', []) as $index => $schedule) {
                $amount = (float) ($schedule['amount'] ?? 0);
                $percentage = (float) ($schedule['percentage'] ?? 0);

                if ($amount <= 0 && $percentage <= 0) {
                    $validator->errors()->add(
                        "payment_schedules.{$index}.amount",
                        'يجب إدخال مبلغ الدفعة أو النسبة على الأقل.',
                    );
                }
            }

            if ($this->input('status') === 'active' && ! $this->route('contract')) {
                $validator->errors()->add('status', 'لا يمكن تفعيل العقد مباشرة عند الإنشاء. احفظه أولًا ثم اعتمده ثم فعّله.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'العميل',
            'quotation_id' => 'عرض السعر',
            'contract_number' => 'رقم العقد',
            'title' => 'عنوان العقد',
            'description' => 'الوصف',
            'contract_date' => 'تاريخ العقد',
            'start_date' => 'تاريخ البداية',
            'expected_end_date' => 'تاريخ النهاية المتوقع',
            'total_amount' => 'إجمالي العقد',
            'currency' => 'العملة',
            'status' => 'الحالة',
            'notes' => 'الملاحظات',
            'terms' => 'الشروط والأحكام',
            'payment_terms' => 'شروط الدفع',
            'payment_schedules' => 'دفعات العقد',
            'payment_schedules.*.title' => 'عنوان الدفعة',
            'payment_schedules.*.description' => 'وصف الدفعة',
            'payment_schedules.*.payment_type' => 'نوع الدفعة',
            'payment_schedules.*.amount' => 'مبلغ الدفعة',
            'payment_schedules.*.percentage' => 'نسبة الدفعة',
            'payment_schedules.*.due_date' => 'تاريخ الاستحقاق',
            'payment_schedules.*.sort_order' => 'ترتيب الدفعة',
            'payment_schedules.*.status' => 'حالة الدفعة',
            'payment_schedules.*.notes' => 'ملاحظات الدفعة',
        ];
    }
}
