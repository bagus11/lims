<?php

namespace App\Http\Requests\Transaction\Inspection\Goods;

use App\Helper\BetsSpec;
use Illuminate\Foundation\Http\FormRequest;

class StoreBetsRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        $rules = [
            'detail_inspection_code_id' => 'required|exists:inspection_goods_details,detail_inspection_code',
            'bets_type' => 'required|in:1,2',
            'product' => 'required|exists:master_product,id',
            'machine_id' => 'required|exists:machines,id',
            'inspector' => 'required|exists:users,id',
            'length_of_pipe' => 'nullable|numeric|min:0',
            'bets_remark' => 'nullable|string|max:1000',
        ];
        foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
            $rules[$field] = 'nullable|numeric';
        }

        return $rules;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
                if ($this->input($field) !== null && $this->input($field) !== '') {
                    return;
                }
            }
            $validator->errors()->add('p1_r1_1', 'Isi minimal satu hasil ukur.');
        });
    }
}
