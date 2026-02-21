<?php

namespace App\Livewire;

use App\Models\Company;
use Livewire\Component;

class CompaniesPage extends Component
{
    public string $legalName = '';

    public string $tradeName = '';

    public string $document = '';

    public string $defaultUf = '';

    public function createCompany(): void
    {
        $validated = $this->validate([
            'legalName' => ['required', 'string', 'max:255'],
            'tradeName' => ['nullable', 'string', 'max:255'],
            'document' => ['required', 'string', 'max:20', 'unique:companies,document'],
            'defaultUf' => ['nullable', 'string', 'size:2'],
        ]);

        Company::query()->create([
            'legal_name' => $validated['legalName'],
            'trade_name' => $validated['tradeName'],
            'document' => $validated['document'],
            'default_uf' => strtoupper((string) $validated['defaultUf']),
            'is_active' => true,
        ]);

        $this->reset(['legalName', 'tradeName', 'document', 'defaultUf']);
        session()->flash('company_message', 'Empresa cadastrada com sucesso.');
    }

    public function render()
    {
        return view('livewire.companies-page', [
            'companies' => Company::query()->withCount('users')->orderBy('legal_name')->get(),
        ])->layout('layouts.app', ['title' => 'Empresas']);
    }
}
