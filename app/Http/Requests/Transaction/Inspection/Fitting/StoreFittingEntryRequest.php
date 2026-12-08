<?php

namespace App\Http\Requests\Transaction\Inspection\Fitting;

use Illuminate\Foundation\Http\FormRequest;

class StoreFittingEntryRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'detail_inspection_code_id' => 'required|string',
            'fitting_id' => 'required|integer|exists:master_fittings,id',
            // ukuran boleh kosong: sebagian jenis baru belum punya daftar ukuran
            'size_id' => 'nullable|integer|exists:master_fitting_sizes,id',
            'size_text' => 'nullable|string|max:100',
            'qty' => 'nullable|string|max:50',
            'standard' => 'nullable|string|max:100',
            'no_pp' => 'nullable|string|max:100',
            'customer' => 'nullable|string|max:255',
            'inspector' => 'required|integer|exists:users,id',
            'time' => 'nullable|date_format:H:i,H:i:s',
            'machine_id' => 'nullable|integer',
            'remark' => 'nullable|string',
            'values' => 'required|array|min:1',
            'values.*.symbol_id' => 'required|integer|exists:master_fitting_symbols,id',
            'values.*.sample_no' => 'required|integer|min:1|max:50',
            'values.*.value' => 'nullable|numeric',
        ];
    }
}
