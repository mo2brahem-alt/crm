<?php

namespace App\Http\Requests;

use App\Models\PaymentReceipt;
use Illuminate\Validation\Rule;

class UpdatePaymentReceiptRequest extends StorePaymentReceiptRequest
{
    public function rules(): array
    {
        /** @var PaymentReceipt $receipt */
        $receipt = $this->route('paymentReceipt');
        $rules = parent::rules();

        $rules['receipt_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('payment_receipts', 'receipt_number')->ignore($receipt->id),
        ];

        return $rules;
    }
}
