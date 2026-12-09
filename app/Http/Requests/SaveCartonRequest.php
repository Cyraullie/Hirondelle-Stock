<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCartonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->currentTeam !== null;
    }

    public function rules(): array
    {
        $carton = $this->route('carton');
        $teamId = $this->user()->current_team_id;

        return [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('cartons', 'code')
                    ->where('team_id', $teamId)
                    ->ignore($carton),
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
