<?php

namespace App\Livewire;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class UsersPage extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public ?int $companyId = null;

    public string $role = 'operator';

    public function mount(): void
    {
        $this->companyId = Company::query()->value('id');
    }

    public function createUser(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'companyId' => ['required', 'exists:companies,id'],
            'role' => ['required', 'in:admin,operator,reader'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'current_company_id' => $validated['companyId'],
            'timezone' => 'America/Sao_Paulo',
            'locale' => 'pt_BR',
        ]);

        $user->companies()->syncWithoutDetaching([
            (int) $validated['companyId'] => [
                'role' => $validated['role'],
                'is_default' => true,
            ],
        ]);

        $this->reset(['name', 'email', 'password']);
        $this->role = 'operator';
        session()->flash('user_message', 'Usuario criado com sucesso.');
    }

    public function render()
    {
        return view('livewire.users-page', [
            'users' => User::query()->with(['companies:id,legal_name', 'currentCompany:id,legal_name'])->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('legal_name')->get(['id', 'legal_name']),
        ])->layout('layouts.app', ['title' => 'Usuarios']);
    }
}
