<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Models\CompanyAccount;
use App\Models\PaymentReceipt;
use App\Models\ProjectPayment;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentReceiptRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company_account_id' => $this->company_account_id ?: null,
            'reference_number' => $this->reference_number ?: null,
            'received_by' => $this->received_by ?: null,
            'notes' => $this->notes ?: null,
        ]);
    }

    public function rules(): array
    {
        $payment = $this->resolvedPayment();
        $receipt = $this->resolvedReceipt();

        return [
            'receipt_number' => ['required', 'string', 'max:80', 'unique:payment_receipts,receipt_number'],
            'receipt_date' => ['required', 'date'],
            'amount_received' => [
                'required',
                'numeric',
                'min:0.01',
                function (string $attribute, mixed $value, \Closure $fail) use ($payment, $receipt): void {
                    if (! $payment) {
                        return;
                    }

                    $available = (float) $payment->remaining_amount;

                    if ($receipt) {
                        $available += (float) $receipt->amount_received;
                    }

                    if ((float) $value > $available) {
                        $fail('قيمة الإيصال أكبر من المبلغ المتبقي على الدفعة.');
                    }
                },
            ],
            'company_account_id' => [
                'required',
                'exists:company_accounts,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($payment, $receipt): void {
                    $account = CompanyAccount::query()->find($value);

                    if (! $account) {
                        $fail('حساب الشركة المحدد غير موجود.');

                        return;
                    }

                    $currentAccountId = (int) ($receipt?->company_account_id ?? 0);
                    $isCurrentSelection = $currentAccountId > 0 && $currentAccountId === (int) $value;

                    if (! $isCurrentSelection && ! $account->isActive()) {
                        $fail('لا يمكن تسجيل التحصيل على حساب شركة غير نشط.');

                        return;
                    }

                    $currency = $payment?->currency ?: $payment?->project?->currency ?: 'EGP';

                    if ($account->currency !== $currency) {
                        $fail('عملة حساب الشركة المحدد لا تطابق عملة الدفعة أو المطالبة المرتبطة.');

                        return;
                    }

                    $claimAccountId = (int) ($payment?->claim?->company_account_id ?? 0);

                    if ($claimAccountId > 0 && $claimAccountId !== (int) $value) {
                        $fail('يجب أن يتم التحصيل على نفس الحساب المحدد في المطالبة المرتبطة.');
                    }
                },
            ],
            'payment_method' => ['required', Rule::in(ErpOptions::values('payment_methods'))],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'received_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'receipt_number' => 'رقم الإيصال',
            'receipt_date' => 'تاريخ الإيصال',
            'amount_received' => 'المبلغ المستلم',
            'company_account_id' => 'حساب الشركة',
            'payment_method' => 'طريقة الدفع',
            'reference_number' => 'مرجع التحويل',
            'received_by' => 'اسم المستلم',
            'notes' => 'الملاحظات',
        ];
    }

    protected function resolvedPayment(): ?ProjectPayment
    {
        /** @var ProjectPayment|null $payment */
        $payment = $this->route('projectPayment');

        if ($payment) {
            return $payment->loadMissing(['project', 'claim']);
        }

        $receipt = $this->resolvedReceipt();

        return $receipt?->payment?->loadMissing(['project', 'claim']);
    }

    protected function resolvedReceipt(): ?PaymentReceipt
    {
        /** @var PaymentReceipt|null $receipt */
        $receipt = $this->route('paymentReceipt');

        return $receipt?->loadMissing(['payment.project', 'payment.claim']);
    }
}
