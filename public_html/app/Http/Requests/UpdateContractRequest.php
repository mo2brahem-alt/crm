<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateContractRequest extends StoreContractRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $contract = $this->route('contract');

        $rules['contract_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('contracts', 'contract_number')->ignore($contract),
        ];

        return $rules;
    }

    public function withValidator($validator): void
    {
        parent::withValidator($validator);

        $validator->after(function ($validator): void {
            $contract = $this->route('contract');

            if (
                $contract
                && $this->input('status') === 'active'
                && ! in_array($contract->status, ['approved', 'active', 'completed'], true)
            ) {
                $validator->errors()->add('status', 'لا يمكن تفعيل العقد قبل اعتماده.');
            }
        });
    }
}
