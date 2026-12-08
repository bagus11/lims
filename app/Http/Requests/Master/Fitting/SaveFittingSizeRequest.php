<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingSizeRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fitting_sizes,id',
            'fitting_id' => 'required|integer|exists:master_fittings,id',
            'size' => [
                'required', 'string', 'max:100',
                Rule::unique('master_fitting_sizes', 'size')
                    ->where('fitting_id', $this->input('fitting_id'))
                    ->ignore($this->input('id')),
            ],
            'status' => 'required|integer|in:0,1',
        ];
    }
}
