<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'firstName'      => 'required|string|max:255',
            'lastName'       => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'secondaryPhone' => 'nullable|string|max:20',
            'address'        => 'required|string',
            'district'       => 'nullable|string|max:255',
            'note'           => 'nullable|string',
            'cityId'         => 'nullable|exists:cities,id',
            'default'        => 'nullable|boolean',
        ];
    }
}
