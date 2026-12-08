<?php

namespace App\Http\Requests\Master\Fitting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFittingRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'id' => 'nullable|integer|exists:master_fittings,id',
            'code' => [
                'required', 'string', 'max:100',
                Rule::unique('master_fittings', 'code')->ignore($this->input('id')),
            ],
            'name' => 'required|string|max:255',
            'measurement_count' => 'required|integer|min:1|max:50',
            'status' => 'required|integer|in:0,1',
        ];
    }
}
