<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'company_name' => ['required', 'string', 'max:255'],
            'company_document' => ['required', 'string', 'max:20', 'unique:companies,document'],
            'company_uf' => ['nullable', 'string', 'size:2'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'timezone' => 'America/Sao_Paulo',
            'locale' => 'pt_BR',
        ]);

        $company = Company::query()->create([
            'legal_name' => $validated['company_name'],
            'trade_name' => $validated['company_name'],
            'document' => $validated['company_document'],
            'default_uf' => isset($validated['company_uf']) ? strtoupper($validated['company_uf']) : null,
            'is_active' => true,
        ]);

        $user->companies()->syncWithoutDetaching([
            $company->id => ['role' => 'admin', 'is_default' => true],
        ]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
