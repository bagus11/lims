<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;

class SaveFittingSpecsRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'size_id' => 'required|integer|exists:master_fitting_sizes,id',
            'specs' => 'required|array|min:1',
            'specs.*.symbol_id' => 'required|integer|exists:master_fitting_symbols,id',
            'specs.*.min' => 'nullable|string|max:30',
            'specs.*.toleransi' => 'nullable|string|max:30',
            'specs.*.max' => 'nullable|string|max:30',
        ];
    }
}
