<?php

namespace App\Http\Requests;

class PembayaranRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            // Boleh melebihi sisa tagihan: kelebihannya menjadi kembalian
            'uang_diterima' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['uang_diterima' => 'Uang diterima'];
    }
}