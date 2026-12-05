<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'article_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'article_number')->ignore($product),
            ],
            'designation' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'article_number' => 'référence fournisseur',
            'designation' => 'désignation',
            'description' => 'description',
        ];
    }
}
