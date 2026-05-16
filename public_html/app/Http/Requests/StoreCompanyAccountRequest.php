<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use App\Support\ErpOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyAccountRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'account_number' => $this->account_number ?: null,
            'iban' => $this->iban ?: null,
            'bank_name' => $this->bank_name ?: null,
            'notes' => $this->notes ?: null,
            'opening_balance' => $this->opening_balance !== '' ? $this->opening_balance : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'account_type' => ['required', Rule::in(ErpOptions::values('company_account_types'))],
            'account_number' => ['nullable', 'string', 'max:120'],
            'iban' => ['nullable', 'string', 'max:120'],
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', Rule::in(ErpOptions::values('project_currencies'))],
            'opening_balance' => ['required', 'numeric'],
            'status' => ['required', Rule::in(ErpOptions::values('company_account_statuses'))],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم الحساب',
            'account_type' => 'نوع الحساب',
            'account_number' => 'رقم الحساب',
            'iban' => 'IBAN',
            'beneficiary_name' => 'اسم المستفيد',
            'bank_name' => 'اسم البنك أو الجهة',
            'currency' => 'العملة',
            'opening_balance' => 'الرصيد الافتتاحي',
            'status' => 'الحالة',
            'notes' => 'الملاحظات',
        ];
    }
}
