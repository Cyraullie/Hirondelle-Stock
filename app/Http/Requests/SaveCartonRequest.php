<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCartonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carton = $this->route('carton');

        return [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('cartons', 'code')->ignore($carton),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'code du carton',
        ];
    }
}