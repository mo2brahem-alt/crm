<?php

namespace App\Http\Requests\Concerns;

trait HasArabicValidation
{
    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'string' => 'حقل :attribute يجب أن يكون نصًا.',
            'email' => 'صيغة :attribute غير صحيحة.',
            'unique' => 'قيمة :attribute مستخدمة بالفعل.',
            'exists' => ':attribute المحدد غير موجود.',
            'in' => 'القيمة المختارة في :attribute غير صالحة.',
            'numeric' => 'حقل :attribute يجب أن يكون رقمًا.',
            'integer' => 'حقل :attribute يجب أن يكون رقمًا صحيحًا.',
            'min.numeric' => 'قيمة :attribute يجب ألا تقل عن :min.',
            'max.string' => 'حقل :attribute يجب ألا يتجاوز :max حرفًا.',
            'max.file' => 'حجم :attribute يجب ألا يتجاوز :max كيلوبايت.',
            'between.numeric' => 'قيمة :attribute يجب أن تكون بين :min و :max.',
            'date' => 'حقل :attribute يجب أن يكون تاريخًا صحيحًا.',
            'after_or_equal' => 'حقل :attribute يجب أن يكون بعد أو مساويًا لـ :date.',
            'nullable' => 'حقل :attribute غير صالح.',
            'boolean' => 'قيمة :attribute غير صحيحة.',
            'file' => 'حقل :attribute يجب أن يكون ملفًا صالحًا.',
            'image' => 'حقل :attribute يجب أن يكون صورة صالحة.',
            'mimes' => 'صيغة ملف :attribute غير مدعومة.',
        ];
    }
}
