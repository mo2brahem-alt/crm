<?php

namespace App\Http\Requests;

use App\Models\ProjectStudyFile;

class UpdateProjectStudyFileRequest extends StoreProjectStudyFileRequest
{
    public function rules(): array
    {
        /** @var ProjectStudyFile $studyFile */
        $studyFile = $this->route('projectStudyFile');
        $rules = parent::rules();
        $rules['file'][0] = 'nullable';

        $rules['is_client_viewable'][] = function (string $attribute, mixed $value, \Closure $fail) use ($studyFile): void {
            if (! (bool) $value) {
                return;
            }

            $mimeType = $this->file('file')?->getClientMimeType()
                ?: $this->file('file')?->getMimeType()
                ?: $studyFile->mime_type;

            if ($mimeType !== 'application/pdf' && ! str_starts_with((string) $mimeType, 'image/')) {
                $fail('يمكن إتاحة ملفات PDF والصور فقط للمعاينة الآمنة داخل بوابة العميل.');
            }
        };

        return $rules;
    }
}
