<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->currentTeam !== null;
    }

    public function rules(): array
    {
        $isEntry = $this->input('type') === StockMovement::TYPE_ENTRY;
        $teamId = $this->user()->current_team_id;

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('team_id', $teamId),
            ],

            'type' => [
                'required',
                Rule::in([
                    StockMovement::TYPE_ENTRY,
                    StockMovement::TYPE_EXIT,
                ]),
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'color_id' => [
                Rule::requiredIf(fn () => ! $this->filled('new_color')),
                'nullable',
                'integer',
                'exists:colors,id',
                Rule::prohibitedIf(fn () => $this->filled('new_color')),
            ],

            'new_color' => [
                Rule::requiredIf(fn () => $isEntry && ! $this->filled('color_id')),
                'nullable',
                'string',
                'max:255',
                'prohibited_unless:type,entry',
                Rule::prohibitedIf(fn () => $this->filled('color_id')),
            ],

            'size_id' => [
                Rule::requiredIf(fn () => ! $this->filled('new_size')),
                'nullable',
                'integer',
                'exists:sizes,id',
                Rule::prohibitedIf(fn () => $this->filled('new_size')),
            ],

            'new_size' => [
                Rule::requiredIf(fn () => $isEntry && ! $this->filled('size_id')),
                'nullable',
                'string',
                'max:255',
                'prohibited_unless:type,entry',
                Rule::prohibitedIf(fn () => $this->filled('size_id')),
            ],

            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'produit',
            'type' => 'type de mouvement',
            'quantity' => 'quantité',
            'color_id' => 'couleur',
            'new_color' => 'nouvelle couleur',
            'size_id' => 'taille',
            'new_size' => 'nouvelle taille',
            'reason' => 'motif',
        ];
    }
}
