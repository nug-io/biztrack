<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        $usernameFormat = 'Username 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.';

        return [
            'username.required' => 'Username wajib diisi.',
            'username.string' => $usernameFormat,
            'username.min' => $usernameFormat,
            'username.max' => $usernameFormat,
            'username.regex' => $usernameFormat,
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Password minimal 8 karakter.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}