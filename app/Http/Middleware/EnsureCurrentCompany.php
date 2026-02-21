<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentCompany
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->current_company_id === null) {
            $companyId = $user->companies()->value('companies.id');
            if ($companyId) {
                $user->forceFill(['current_company_id' => $companyId])->save();
            }
        }

        return $next($request);
    }
}
