<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\CompanyAccount;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quotation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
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
            'claim_id' => $this->claim_id ?: null,
            'contract_id' => $this->contract_id ?: null,
            'contract_payment_schedule_id' => $this->contract_payment_schedule_id ?: null,
            'company_account_id' => $this->company_account_id ?: null,
            'project_id' => $this->project_id ?: null,
            'change_request_id' => $this->change_request_id ?: null,
            'parent_invoice_id' => $this->parent_invoice_id ?: null,
            'due_date' => $this->due_date ?: null,
            'discount' => $this->discount !== '' ? $this->discount : 0,
            'tax' => $this->tax !== '' ? $this->tax : 0,
            'paid_amount' => $this->paid_amount !== '' ? $this->paid_amount : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'claim_id' => [
                'nullable',
                'exists:claims,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $claim = Claim::query()->find($value);

                    if (! $claim || (int) $claim->client_id !== $this->integer('client_id')) {
                        $fail('المطالبة المحددة غير مرتبطة بالعميل المختار.');

                        return;
                    }

                    if (in_array($claim->status, ['draft', 'cancelled'], true)) {
                        $fail('لا يمكن إصدار فاتورة من مطالبة مسودة أو ملغاة.');

                        return;
                    }

                    if (! $claim->company_account_id && ! $this->integer('company_account_id')) {
                        $fail('يجب تحديد حساب شركة للتحصيل قبل إصدار فاتورة من المطالبة.');

                        return;
                    }

                    if ($this->integer('project_id') && (int) $claim->project_id !== $this->integer('project_id')) {
                        $fail('المطالبة المحددة غير مرتبطة بالمشروع المختار.');

                        return;
                    }

                    if ($this->integer('contract_id') && (int) $claim->contract_id !== $this->integer('contract_id')) {
                        $fail('المطالبة المحددة غير مرتبطة بالعقد المختار.');

                        return;
                    }

                    if ($this->integer('contract_payment_schedule_id') && (int) $claim->contract_payment_schedule_id !== $this->integer('contract_payment_schedule_id')) {
                        $fail('المطالبة المحددة غير مرتبطة بدفعة العقد المختارة.');

                        return;
                    }

                    if ($this->integer('change_request_id') && (int) $claim->change_request_id !== $this->integer('change_request_id')) {
                        $fail('المطالبة المحددة غير مرتبطة بطلب التغيير المختار.');
                    }
                },
            ],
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

                    if (! $contract->isApprovedLike()) {
                        $fail('لا يمكن إصدار فاتورة لعقد قبل اعتماده.');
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

                    if (! $account) {
                        return;
                    }

                    $claim = $this->integer('claim_id')
                        ? Claim::query()->find($this->integer('claim_id'))
                        : null;

                    if ($claim?->company_account_id && (int) $claim->company_account_id !== (int) $value) {
                        $fail('حساب التحصيل في الفاتورة يجب أن يطابق حساب التحصيل المحدد في المطالبة.');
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
                        $fail('يجب اختيار المشروع قبل ربط الفاتورة بطلب تغيير.');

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

                    if (! $changeRequest->isApprovedForBilling() || $changeRequest->isRejected()) {
                        $fail('لا يمكن إصدار فاتورة لطلب التغيير قبل اعتماده أو بعد رفضه.');
                    }
                },
            ],
            'parent_invoice_id' => [
                'nullable',
                'exists:invoices,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value) {
                        return;
                    }

                    $invoice = Invoice::query()->find($value);

                    if (! $invoice || (int) $invoice->client_id !== $this->integer('client_id')) {
                        $fail('الفاتورة الأصلية المحددة لا تنتمي إلى العميل المختار.');
                    }
                },
            ],
            'invoice_number' => ['required', 'string', 'max:80', 'unique:invoices,invoice_number'],
            'title' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(ErpOptions::values('invoice_statuses'))],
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
            if (! $this->integer('claim_id') && ! $this->integer('project_id') && ! $this->integer('contract_id') && ! $this->integer('change_request_id')) {
                $validator->errors()->add('project_id', 'يجب ربط الفاتورة بمشروع أو عقد أو طلب تغيير.');
            }

            if ($this->integer('contract_id') && $this->integer('change_request_id')) {
                $validator->errors()->add('contract_id', 'لا يمكن ربط الفاتورة بعقد وطلب تغيير في الوقت نفسه.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'العميل',
            'claim_id' => 'المطالبة',
            'quotation_id' => 'عرض السعر',
            'contract_id' => 'العقد',
            'contract_payment_schedule_id' => 'دفعة العقد',
            'company_account_id' => 'حساب الشركة',
            'project_id' => 'المشروع',
            'change_request_id' => 'طلب التغيير',
            'parent_invoice_id' => 'الفاتورة الأصلية',
            'invoice_number' => 'رقم الفاتورة',
            'title' => 'عنوان الفاتورة',
            'issue_date' => 'تاريخ الإصدار',
            'due_date' => 'تاريخ الاستحقاق',
            'discount' => 'الخصم',
            'tax' => 'الضريبة',
            'paid_amount' => 'المبلغ المدفوع',
            'status' => 'الحالة',
            'notes' => 'الملاحظات',
            'items' => 'البنود',
            'items.*.item_name' => 'اسم البند',
            'items.*.description' => 'وصف البند',
            'items.*.quantity' => 'الكمية',
            'items.*.unit_price' => 'سعر الوحدة',
        ];
    }
}
