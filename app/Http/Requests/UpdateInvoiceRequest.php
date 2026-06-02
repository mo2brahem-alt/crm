<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    public function rules(): array
    {
        /** @var Invoice $invoice */
        $invoice = $this->route('invoice');
        $rules = parent::rules();

        $rules['invoice_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('invoices', 'invoice_number')->ignore($invoice->id),
        ];

        $rules['parent_invoice_id'][] = function (string $attribute, mixed $value, \Closure $fail) use ($invoice): void {
            if ((int) $value === (int) $invoice->id) {
                $fail('لا يمكن ربط الفاتورة بنفسها كمرجع أصلي.');
            }
        };

        $rules['company_account_id'][] = function (string $attribute, mixed $value, \Closure $fail) use ($invoice): void {
            $newAccountId = $value ? (int) $value : null;
            $currentAccountId = $invoice->company_account_id ? (int) $invoice->company_account_id : null;

            if ($invoice->receipts()->exists() && $newAccountId !== $currentAccountId && ! $this->user()?->isAdmin()) {
                $fail('لا يمكن تغيير حساب التحصيل بعد تسجيل إيصالات على الفاتورة إلا بواسطة مدير النظام.');
            }
        };

        return $rules;
    }
}
