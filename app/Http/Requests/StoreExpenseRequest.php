<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public const CATEGORIES = [
        Transaction::TYPE_STOCK_PURCHASE,
        Transaction::TYPE_OPERATIONAL,
        Transaction::TYPE_OTHER,
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'item_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
            'date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.string' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori wajib dipilih.',
            'item_name.required' => 'Nama item wajib diisi.',
            'item_name.string' => 'Nama item wajib diisi.',
            'item_name.max' => 'Nama item maksimal 255 karakter.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat minimal 1.',
            'amount.min' => 'Nominal harus berupa angka bulat minimal 1.',
            'amount.max' => 'Nominal terlalu besar.',
        ];
    }
}