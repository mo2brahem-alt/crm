<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends StoreClientRequest
{
    public function rules(): array
    {
        /** @var Client $client */
        $client = $this->route('client');
        $rules = parent::rules();

        $rules['portal_email'] = [
            'nullable',
            'email',
            'max:150',
            'required_with:portal_name,portal_password',
            Rule::unique('users', 'email')->ignore($client->user?->id),
        ];

        return $rules;
    }
}
