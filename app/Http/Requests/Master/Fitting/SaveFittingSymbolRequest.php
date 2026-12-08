<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingSymbolRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fitting_symbols,id',
            'fitting_id' => 'required|integer|exists:master_fittings,id',
            'symbol' => [
                'required', 'string', 'max:50',
                Rule::unique('master_fitting_symbols', 'symbol')
                    ->where('fitting_id', $this->input('fitting_id'))
                    ->ignore($this->input('id')),
            ],
            'order' => 'required|integer|min:1|max:99',
            'uom' => 'nullable|string|max:20',
            'status' => 'required|integer|in:0,1',
        ];
    }
}
