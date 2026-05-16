<?php

namespace App\Http\Requests;

use App\Models\ChangeRequest;
use Closure;
use Illuminate\Validation\Rule;

class UpdateChangeRequestRequest extends StoreChangeRequestRequest
{
    public function rules(): array
    {
        /** @var ChangeRequest $changeRequest */
        $changeRequest = $this->route('change_request');
        $rules = parent::rules();

        $rules['cr_number'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('change_requests', 'cr_number')->ignore($changeRequest->id),
        ];

        $rules['project_id'] = [
            'required',
            'exists:projects,id',
            function (string $attribute, mixed $value, Closure $fail) use ($changeRequest): void {
                if ((int) $value !== (int) $changeRequest->project_id) {
                    $fail('لا يمكن تغيير المشروع المرتبط بطلب التغيير بعد إنشائه.');
                }
            },
        ];

        return $rules;
    }
}
