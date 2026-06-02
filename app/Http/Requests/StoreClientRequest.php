<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasArabicValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    use HasArabicValidation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'portal_name' => ['nullable', 'string', 'max:150', 'required_with:portal_email,portal_password'],
            'portal_email' => ['nullable', 'email', 'max:150', 'unique:users,email', 'required_with:portal_name,portal_password'],
            'portal_password' => ['nullable', 'string', 'min:8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم العميل',
            'company_name' => 'اسم الشركة',
            'logo' => 'صورة العميل',
            'phone' => 'الهاتف',
            'email' => 'البريد الإلكتروني',
            'address' => 'العنوان',
            'contact_person' => 'اسم مسؤول التواصل',
            'notes' => 'الملاحظات',
            'portal_name' => 'اسم حساب العميل',
            'portal_email' => 'بريد حساب العميل',
            'portal_password' => 'كلمة مرور حساب العميل',
        ];
    }
}
