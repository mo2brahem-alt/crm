<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\Claim;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectPaymentRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'project_stage_id' => $this->project_stage_id ?: null,
            'claim_id' => $this->claim_id ?: null,
            'percentage' => $this->percentage !== '' ? $this->percentage : null,
            'due_date' => $this->due_date ?: null,
            'paid_date' => $this->paid_date ?: null,
            'paid_amount' => $this->paid_amount !== '' ? $this->paid_amount : 0,
        ]);
    }

    public function rules(): array
    {
        $projectId = $this->route('project')?->id ?: $this->route('projectPayment')?->project_id;

        return [
            'project_stage_id' => [
                'nullable',
                Rule::exists('project_stages', 'id')->where(fn ($query) => $query->where('project_id', $projectId)),
            ],
            'claim_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($projectId): void {
                    if (! $value || ! $projectId) {
                        return;
                    }

                    $claim = Claim::query()
                        ->with([
                            'quotation:id,project_id',
                            'contract.quotation:id,project_id',
                            'changeRequest:id,project_id',
                        ])
                        ->find($value);

                    if (! $claim) {
                        $fail('المطالبة المحددة غير موجودة.');

                        return;
                    }

                    $claimProjectId = $claim->project_id
                        ?: $claim->quotation?->project_id
                        ?: $claim->contract?->quotation?->project_id
                        ?: $claim->changeRequest?->project_id;

                    if ((int) $claimProjectId !== (int) $projectId) {
                        $fail('لا يمكن ربط هذه الدفعة إلا بمطالبة تابعة لنفس المشروع.');
                    }
                },
            ],
            'title' => ['required', 'string', 'max:180'],
            'payment_type' => ['required', Rule::in(ErpOptions::values('payment_types'))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'paid_date' => ['nullable', 'date'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'status' => ['required', Rule::in(ErpOptions::values('payment_statuses'))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'project_stage_id' => 'المرحلة المرتبطة',
            'claim_id' => 'المطالبة المرتبطة',
            'title' => 'عنوان الدفعة',
            'payment_type' => 'نوع الدفعة',
            'amount' => 'مبلغ الدفعة',
            'percentage' => 'نسبة الدفعة',
            'due_date' => 'تاريخ الاستحقاق',
            'paid_date' => 'تاريخ السداد الفعلي',
            'paid_amount' => 'المبلغ المدفوع',
            'status' => 'حالة الدفعة',
            'notes' => 'الملاحظات',
        ];
    }
}
