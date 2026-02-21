<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $companyId = $user->current_company_id;
        if (! $companyId) {
            abort(403, 'Usuario sem empresa ativa.');
        }

        $role = $user->companies()
            ->where('companies.id', $companyId)
            ->value('company_user.role');

        if (! $role || ! in_array($role, $roles, true)) {
            abort(403, 'Sem permissao para esta operacao.');
        }

        return $next($request);
    }
}
