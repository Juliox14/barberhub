<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Barbershop;
use App\Models\User;
use App\Support\AccountLoginGuard;
use App\Support\CustomerAccountVerification;
use App\Support\CustomerAuthContext;
use App\Support\CustomerDestination;
use App\Support\CustomerInvitationService;
use App\Support\SingleDeviceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CustomerEmailVerificationController extends Controller
{
    public function show(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts): Response
    {
        $contextToken = $contexts->tokenFromRequest($request);
        if ($contextToken === null && $request->user() instanceof User
            && $request->user()->customers()->where('barbershop_id', $barbershop->getKey())->exists()) {
            $contextToken = $contexts->issue($barbershop, CustomerAuthContext::VERIFICATION);
            $contexts->bindUser($contextToken, $barbershop, $request->user());
            app(CustomerAccountVerification::class)->issue($request, $barbershop, $request->user(), $contextToken);
        }
        abort_unless($contextToken !== null, 419);
        $context = $contexts->requireToken($contextToken, $barbershop, [
            CustomerAuthContext::LOGIN,
            CustomerAuthContext::REGISTRATION,
            CustomerAuthContext::VERIFICATION,
        ]);
        $user = User::query()->find($context['user_id']);
        abort_unless($user !== null && is_string($context['email']) && hash_equals($context['email'], $user->email), 419);

        if ($user->email_verified_at !== null) {
            return redirect()->route('customer.auth.login', ['barbershop' => $barbershop])
                ->with('status', 'Tu correo ya está verificado. Inicia sesión para continuar.');
        }

        return response()->view('customer-auth.verify-email', [
            'barbershop' => $barbershop,
            'contextToken' => $contextToken,
            'maskedEmail' => $this->maskEmail($user->email),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts, CustomerAccountVerification $verification): RedirectResponse
    {
        $contextToken = $contexts->tokenFromRequest($request);
        abort_unless($contextToken !== null, 419);
        $context = $contexts->requireToken($contextToken, $barbershop, [
            CustomerAuthContext::LOGIN,
            CustomerAuthContext::REGISTRATION,
            CustomerAuthContext::VERIFICATION,
        ]);
        $user = User::query()->find($context['user_id']);
        if ($user !== null && $context['email'] === $user->email && $user->email_verified_at === null) {
            $verification->issue($request, $barbershop, $user, $contextToken);
        }

        return redirect()->route('customer.auth.verification.notice', [
            'barbershop' => $barbershop,
            'context' => $contextToken,
        ])->with('status', 'Si la cuenta necesita verificación, enviaremos un código al correo asociado.');
    }

    public function verify(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts, CustomerAccountVerification $verification): Response
    {
        $validated = $request->validate([
            '_context' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'size:6', 'regex:/\A[0-9]{6}\z/'],
        ]);
        $contextToken = $validated['_context'];
        try {
            $context = $contexts->requireToken($contextToken, $barbershop, [
                CustomerAuthContext::LOGIN,
                CustomerAuthContext::REGISTRATION,
                CustomerAuthContext::VERIFICATION,
            ]);
        } catch (HttpException) {
            return back()->withErrors(['code' => 'El código no es válido o ya venció.']);
        }
        $user = User::query()->find($context['user_id']);
        if ($user === null || $context['email'] !== $user->email
            || ! $verification->verify($request, $barbershop, $user, $contextToken, $validated['code'])) {
            return back()->withErrors(['code' => 'El código no es válido o ya venció.']);
        }
        $user->refresh();

        if ($context['operation'] === CustomerAuthContext::REGISTRATION) {
            abort_if(Auth::guard('web')->user() !== null && Auth::guard('web')->id() !== $user->getKey(), 419);
            $response = app(AuthenticatedSessionController::class)->finishAuthentication(
                $request,
                $user,
                false,
                app(CustomerInvitationService::class),
                app(SingleDeviceSession::class),
                app(AccountLoginGuard::class),
            );
            if (! $response instanceof RedirectResponse) {
                return response($response)->header('Cache-Control', 'no-store, private');
            }

            return $response;
        }

        if ($request->user()?->getAuthIdentifier() === $user->getKey()) {
            if (in_array($context['operation'], [CustomerAuthContext::LOGIN, CustomerAuthContext::REGISTRATION], true)) {
                $invitationToken = $contexts->invitationIntent($contextToken, $barbershop, $user);
                if ($invitationToken !== null) {
                    return redirect()->route('customer-invitations.show', ['token' => $invitationToken]);
                }
            }

            $destination = CustomerDestination::forBarbershop($user, $barbershop);

            return redirect()->route($destination['route'], $destination['parameters'])
                ->with('status', 'Tu correo quedó verificado.');
        }

        return redirect()->route('customer.auth.login', ['barbershop' => $barbershop])
            ->with('status', 'Tu correo quedó verificado. Inicia sesión para continuar.');
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($local, 0, 1);

        return $visible.str_repeat('•', max(1, mb_strlen($local) - 1)).'@'.$domain;
    }
}
