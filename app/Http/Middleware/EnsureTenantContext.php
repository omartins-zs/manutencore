<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            if ($user->status === UserStatus::INACTIVE) {
                abort(Response::HTTP_FORBIDDEN, 'Usuário inativo.');
            }

            app(TenantContext::class)->setCompanyId($user->company_id);
        }

        return $next($request);
    }
}
