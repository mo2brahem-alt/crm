<?php

namespace App\Http\Requests;

use App\Models\Quotation;
use Illuminate\Validation\Rule;

class UpdateQuotationRequest extends StoreQuotationRequest
{
    public function rules(): array
    {
        /** @var Quotation $quotation */
        $quotation = $this->route('quotation');
        $rules = parent::rules();

        $rules['quotation_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('quotations', 'quotation_number')->ignore($quotation->id),
        ];

        $rules['parent_quotation_id'][] = function (string $attribute, mixed $value, \Closure $fail) use ($quotation): void {
            if ((int) $value === (int) $quotation->id) {
                $fail('لا يمكن ربط عرض السعر بنفسه كمرجع أصلي.');
            }
        };

        return $rules;
    }
}
