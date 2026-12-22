<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id'              => 'required_without:guest_address|exists:addresses,id',
            'guest_address'           => 'required_without:address_id|array',
            'guest_address.firstName' => 'required_with:guest_address|string|max:255',
            'guest_address.lastName'  => 'required_with:guest_address|string|max:255',
            'guest_address.phone'     => 'required_with:guest_address|string|max:20',
            'guest_address.address'   => 'required_with:guest_address|string',
            'guest_address.district'  => 'nullable|string|max:255',
            'guest_address.cityId'    => 'nullable|exists:cities,id',
            'payment_method'          => 'required|in:cash,click',
            'delivery_fee'            => 'required|numeric|min:0',
            'notes'                   => 'nullable|string',
            'save_address'            => 'boolean',
        ];
    }


}