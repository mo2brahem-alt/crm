<?php

namespace App\Http\Requests;

use App\Models\Claim;
use Illuminate\Validation\Rule;

class UpdateClaimRequest extends StoreClaimRequest
{
    public function rules(): array
    {
        /** @var Claim $claim */
        $claim = $this->route('claim');
        $rules = parent::rules();

        $rules['claim_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('claims', 'claim_number')->ignore($claim->id),
        ];

        $rules['parent_claim_id'][] = function (string $attribute, mixed $value, \Closure $fail) use ($claim): void {
            if ((int) $value === (int) $claim->id) {
                $fail('لا يمكن ربط المطالبة بنفسها كمرجع أصلي.');
            }
        };

        $rules['company_account_id'][] = function (string $attribute, mixed $value, \Closure $fail) use ($claim): void {
            $newAccountId = $value ? (int) $value : null;
            $currentAccountId = $claim->company_account_id ? (int) $claim->company_account_id : null;
            $hasReceipts = $claim->receipts()->exists() || $claim->invoices()->whereHas('receipts')->exists();

            if ($hasReceipts && $newAccountId !== $currentAccountId && ! $this->user()?->isAdmin()) {
                $fail('لا يمكن تغيير حساب التحصيل بعد تسجيل إيصالات على المطالبة إلا بواسطة مدير النظام.');
            }
        };

        return $rules;
    }
}
