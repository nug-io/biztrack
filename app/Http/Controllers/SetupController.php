<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect('/login');
        }

        return view('auth.setup');
    }

    public function store(SetupRequest $request): RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect('/login');
        }

        $username = $request->validated('username');

        $user = User::create([
            'name' => $username,
            'username' => $username,
            'password' => Hash::make($request->validated('password')),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/')->with('success', 'Akun berhasil dibuat.');
    }
}