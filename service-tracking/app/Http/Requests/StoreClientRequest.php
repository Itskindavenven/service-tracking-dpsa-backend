<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->can('create client');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'required|string|email|max:255|unique:clients,email',
            'phone_number' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'npwp'          => 'nullable|string|max:50',
        ];
    }
}
