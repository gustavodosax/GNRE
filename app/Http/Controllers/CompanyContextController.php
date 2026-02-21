<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanyContextController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $companyId = (int) $validated['company_id'];
        $hasAccess = $user->companies()->where('companies.id', $companyId)->exists();
        if (! $hasAccess) {
            abort(403, 'Empresa nao vinculada ao usuario.');
        }

        $user->forceFill(['current_company_id' => $companyId])->save();

        return back();
    }
}
