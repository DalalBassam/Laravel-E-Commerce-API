<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address.name'   => 'required|string|max:255',
            'address.email'  => 'required|email|max:255',
            'address.phone'  => 'required|string|max:20',
            'address.city'   => 'required|string|max:100',
            'address.street' => 'required|string|max:255',
            'address.notes'  => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'address.name.required'   => 'الاسم مطلوب',
            'address.email.required'  => 'البريد الإلكتروني مطلوب',
            'address.email.email'     => 'البريد الإلكتروني غير صحيح',
            'address.phone.required'  => 'رقم الهاتف مطلوب',
            'address.city.required'   => 'المدينة مطلوبة',
            'address.street.required' => 'الشارع مطلوب',
        ];
    }
}