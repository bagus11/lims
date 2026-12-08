<?php

namespace App\Http\Requests\Transaction\Inspection\Fitting;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFittingEntryRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'inspection_sub_detail' => 'required|string',
            // alasan wajib: entry yang sudah tercatat hanya boleh berubah
            // dengan jejak kenapa diubah
            'reason' => 'required|string|min:3',
            'qty' => 'nullable|string|max:50',
            'standard' => 'nullable|string|max:100',
            'no_pp' => 'nullable|string|max:100',
            'customer' => 'nullable|string|max:255',
            'inspector' => 'required|integer|exists:users,id',
            'time' => 'nullable|date_format:H:i,H:i:s',
            'remark' => 'nullable|string',
            'values' => 'required|array|min:1',
            'values.*.symbol_id' => 'required|integer|exists:master_fitting_symbols,id',
            'values.*.sample_no' => 'required|integer|min:1|max:50',
            'values.*.value' => 'nullable|numeric',
        ];
    }
}
