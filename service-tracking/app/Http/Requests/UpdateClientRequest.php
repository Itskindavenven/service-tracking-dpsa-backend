<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->can('edit client');
    }

    public function rules(): array
    {
        $clientId = $this->route('client')->id;
        return [
            'name' => 'sometimes|required|string|max:255',
            'company_name' => 'sometimes|nullable|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:clients,email,' . $clientId,
            'phone_number' => 'sometimes|nullable|string|max:255',
            'address' => 'sometimes|nullable|string',
            'npwp'          => 'nullable|string|max:50',
        ];
    }
}
