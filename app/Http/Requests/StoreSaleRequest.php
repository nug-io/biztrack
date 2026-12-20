<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'item_name' => ['required', 'string', 'max:255'],
            'cost_price' => ['required', 'integer', 'min:0', 'max:999999999999999'],
            'selling_price' => ['required', 'integer', 'min:1', 'max:999999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
            'date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'item_name.required' => 'Nama barang wajib diisi.',
            'item_name.string' => 'Nama barang wajib diisi.',
            'item_name.max' => 'Nama barang maksimal 255 karakter.',
            'cost_price.required' => 'Harga beli wajib diisi.',
            'cost_price.integer' => 'Harga beli harus berupa angka bulat minimal 0.',
            'cost_price.min' => 'Harga beli harus berupa angka bulat minimal 0.',
            'cost_price.max' => 'Harga beli terlalu besar.',
            'selling_price.required' => 'Harga jual wajib diisi.',
            'selling_price.integer' => 'Harga jual harus berupa angka bulat minimal 1.',
            'selling_price.min' => 'Harga jual harus berupa angka bulat minimal 1.',
            'selling_price.max' => 'Harga jual terlalu besar.',
        ];
    }
}
