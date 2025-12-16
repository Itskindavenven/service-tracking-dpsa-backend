<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Cek apakah user bisa mengelola item untuk proyek ini
        return auth()->user()->can('manage project items');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ];
    }
}
