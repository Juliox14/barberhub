<?php

namespace App\Http\Middleware;

use App\Models\Barbershop;
use App\Models\User;
use App\Support\CustomerAccountVerification;
use App\Support\CustomerAuthContext;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCustomerEmailVerified
{
    public function __construct(
        private readonly CustomerAuthContext $contexts,
        private readonly CustomerAccountVerification $verification,
        private readonly EnsureEmailIsVerified $staffVerification,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $user->email_verified_at !== null) {
            return $next($request);
        }

        $barbershop = $request->route('barbershop');
        $customerRoute = $barbershop instanceof Barbershop && $request->routeIs('customer.profile.*');
        if (! $customerRoute) {
            return $this->staffVerification->handle($request, $next);
        }

        abort_unless($user->customers()->where('barbershop_id', $barbershop->getKey())->exists(), 404);
        $contextToken = $this->contexts->issue($barbershop, CustomerAuthContext::VERIFICATION);
        $this->contexts->bindUser($contextToken, $barbershop, $user);
        $this->verification->issue($request, $barbershop, $user, $contextToken);

        return redirect()->route('customer.auth.verification.notice', [
            'barbershop' => $barbershop,
            'context' => $contextToken,
        ])->with('status', 'Si la cuenta necesita verificación, enviaremos un código al correo asociado.');
    }
}
