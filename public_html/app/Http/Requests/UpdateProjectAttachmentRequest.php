<?php

namespace App\Http\Requests;

use App\Support\ErpOptions;
use Illuminate\Validation\Rule;

class UpdateProjectAttachmentRequest extends StoreProjectAttachmentRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,pdf,doc,docx,xls,xlsx,zip,txt', 'max:15360'],
            'category' => ['required', Rule::in(ErpOptions::values('attachment_categories'))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
