<?php

namespace App\Http\Requests\Transaction\Inspection\Goods;

use App\Helper\BetsSpec;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBetsRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        $rules = [
            'inspection_sub_detail' => 'required|exists:inspection_goods_bets,inspection_sub_detail',
            'machine_id' => 'required|exists:machines,id',
            'inspector' => 'required|exists:users,id',
            'length_of_pipe' => 'nullable|numeric|min:0',
            'bets_remark' => 'nullable|string|max:1000',
            'reason' => 'required|string|max:1000',
        ];
        foreach (BetsSpec::MEASUREMENT_FIELDS as $field) {
            $rules[$field] = 'nullable|numeric';
        }

        return $rules;
    }
}
