<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\CompanyAccount;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Project;
use App\Models\Quotation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClaimRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'quotation_id' => $this->quotation_id ?: null,
            'contract_id' => $this->contract_id ?: null,
            'contract_payment_schedule_id' => $this->contract_payment_schedule_id ?: null,
            'company_account_id' => $this->company_account_id ?: null,
            'project_id' => $this->project_id ?: null,
            'change_request_id' => $this->change_request_id ?: null,
            'parent_claim_id' => $this->parent_claim_id ?: null,
            'due_date' => $this->due_date ?: null,
            'discount' => $this->discount !== '' ? $this->discount : 0,
            'tax' => $this->tax !== '' ? $this->tax : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'quotation_id' => [
                'nullable',
                'exists:quotations,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $quotation = Quotation::query()->find($value);

                    if (! $quotation || (int) $quotation->client_id !== $this->integer('client_id')) {
                        $fail('عرض السعر المحدد غير مرتبط بالعميل المختار.');
                    }
                },
            ],
            'contract_id' => [
                'nullable',
                'exists:contracts,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $contract = Contract::query()->find($value);

                    if (! $contract || (int) $contract->client_id !== $this->integer('client_id')) {
                        $fail('العقد المحدد غير مرتبط بالعميل المختار.');

                        return;
                    }

                    if ($this->integer('quotation_id') && (int) $contract->quotation_id !== $this->integer('quotation_id')) {
                        $fail('العقد المحدد غير مرتبط بعرض السعر المختار.');

                        return;
                    }

                    if (! $contract->isApprovedLike() && (string) $this->input('status', 'draft') !== 'draft') {
                        $fail('لا يمكن اعتماد مطالبة لعقد قبل اعتماده. يمكنك حفظها كمسودة فقط.');
                    }
                },
            ],
            'contract_payment_schedule_id' => [
                'nullable',
                'exists:contract_payment_schedules,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $schedule = ContractPaymentSchedule::query()->find($value);

                    if (! $schedule || (int) $schedule->contract_id !== $this->integer('contract_id')) {
                        $fail('دفعة العقد المحددة غير مرتبطة بالعقد المختار.');
                    }
                },
            ],
            'company_account_id' => [
                'nullable',
                'exists:company_accounts,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $account = CompanyAccount::query()->find($value);
                    $currentClaim = $this->route('claim');
                    $isCurrentSelection = $currentClaim && (int) $currentClaim->company_account_id === (int) $value;

                    if (! $account) {
                        $fail('حساب الشركة المحدد غير موجود.');

                        return;
                    }

                    if (! $isCurrentSelection && ! $account->isActive()) {
                        $fail('لا يمكن استخدام حساب شركة غير نشط داخل المطالبة.');

                        return;
                    }

                    $currency = $this->documentCurrency($currentClaim);

                    if ($currency && $account->currency !== $currency) {
                        $fail('عملة حساب الشركة المحدد لا تطابق عملة المطالبة.');
                    }
                },
            ],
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
                        $fail('يجب اختيار المشروع قبل ربط المطالبة بطلب تغيير.');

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

                        return;
                    }

                    if (! $changeRequest->allowsClaimStatus((string) $this->input('status', 'draft'))) {
                        $fail('لا يمكن إصدار مطالبة نهائية لهذا الطلب قبل اعتماده أو بعد رفضه. يمكنك حفظها كمسودة فقط.');
                    }
                },
            ],
            'parent_claim_id' => [
                'nullable',
                'exists:claims,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $parent = Claim::query()->find($value);

                    if (! $parent || (int) $parent->client_id !== $this->integer('client_id')) {
                        $fail('المطالبة الأصلية المحددة لا تنتمي إلى العميل المختار.');
                    }
                },
            ],
            'claim_number' => ['required', 'string', 'max:80', 'unique:claims,claim_number'],
            'title' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(ErpOptions::values('claim_statuses'))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:160'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->integer('project_id') && ! $this->integer('contract_id') && ! $this->integer('change_request_id')) {
                $validator->errors()->add('project_id', 'يجب ربط المطالبة بمشروع أو عقد أو طلب تغيير.');
            }

            if ($this->integer('contract_id') && $this->integer('change_request_id')) {
                $validator->errors()->add('contract_id', 'لا يمكن ربط المطالبة بعقد وطلب تغيير في الوقت نفسه.');
            }

            if (! in_array((string) $this->input('status'), ['draft', 'cancelled'], true) && ! $this->integer('company_account_id')) {
                $validator->errors()->add('company_account_id', 'يجب اختيار حساب شركة للمطالبة قبل إصدارها أو اعتمادها.');
            }

            $currentClaim = $this->route('claim');
            $currentPaidAmount = round((float) ($currentClaim?->paid_amount ?? 0), 2);

            if (
                in_array((string) $this->input('status'), ['paid', 'partially_paid'], true)
                && $currentPaidAmount <= 0
            ) {
                $validator->errors()->add('status', 'لا يمكن تحويل المطالبة إلى مدفوعة أو مدفوعة جزئيًا يدويًا دون تحصيل فعلي موثق.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'العميل',
            'quotation_id' => 'عرض السعر',
            'contract_id' => 'العقد',
            'contract_payment_schedule_id' => 'دفعة العقد',
            'company_account_id' => 'حساب الشركة',
            'project_id' => 'المشروع',
            'change_request_id' => 'طلب التغيير',
            'parent_claim_id' => 'المطالبة الأصلية',
            'claim_number' => 'رقم المطالبة',
            'title' => 'عنوان المطالبة',
            'issue_date' => 'تاريخ الإصدار',
            'due_date' => 'تاريخ الاستحقاق',
            'discount' => 'الخصم',
            'tax' => 'الضريبة',
            'status' => 'الحالة',
            'notes' => 'الملاحظات',
            'items' => 'البنود',
            'items.*.item_name' => 'اسم البند',
            'items.*.description' => 'وصف البند',
            'items.*.quantity' => 'الكمية',
            'items.*.unit_price' => 'سعر الوحدة',
        ];
    }

    private function documentCurrency(?Claim $claim = null): ?string
    {
        $contractId = $this->integer('contract_id') ?: $claim?->contract_id;
        $quotationId = $this->integer('quotation_id') ?: $claim?->quotation_id;
        $projectId = $this->integer('project_id') ?: $claim?->project_id;
        $changeRequestId = $this->integer('change_request_id') ?: $claim?->change_request_id;

        if ($contractId) {
            $currency = Contract::query()->whereKey($contractId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($quotationId) {
            $currency = Quotation::query()->whereKey($quotationId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($projectId) {
            $currency = Project::query()->whereKey($projectId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($changeRequestId) {
            $currency = ChangeRequest::query()
                ->with('project:id,currency')
                ->find($changeRequestId)?->project?->currency;

            if ($currency) {
                return $currency;
            }
        }

        return $claim?->currency;
    }
}
