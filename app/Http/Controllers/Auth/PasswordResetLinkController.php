<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Barbershop;
use App\Models\User;
use App\Support\AccountEmail;
use App\Support\CustomerAuthContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function createCustomer(Barbershop $barbershop, CustomerAuthContext $contexts): Response
    {
        return response()->view('customer-auth.forgot-password', [
            'barbershop' => $barbershop,
            'contextToken' => $contexts->issue($barbershop, CustomerAuthContext::PASSWORD_RESET),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function storeCustomer(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts): RedirectResponse
    {
        $validated = $request->validate([
            '_context' => ['required', 'string', 'size:64'],
            'email' => ['required', 'email'],
        ]);
        $contextToken = $validated['_context'];
        $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::PASSWORD_RESET]);
        $email = AccountEmail::normalize($validated['email']);
        $userQuery = User::query();
        AccountEmail::whereMatches($userQuery, $email);
        $matchedUser = $userQuery->first();
        Password::sendResetLink(['email' => $matchedUser?->email ?? $email], function (User $user, string $token) use ($contexts, $contextToken): void {
            $contexts->rememberPasswordReset($token, $user, $contextToken);
            $user->sendPasswordResetNotification($token);
        });

        return redirect()->route('customer.auth.password.request', ['barbershop' => $barbershop])
            ->with('status', 'Si existe una cuenta asociada, enviaremos instrucciones para restablecer la contraseña.');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);
        $email = AccountEmail::normalize($validated['email']);
        $userQuery = User::query();
        AccountEmail::whereMatches($userQuery, $email);
        $user = $userQuery->first();

        // Pass the stored representation so Laravel's exact provider lookup can find legacy rows.
        $status = Password::sendResetLink([
            'email' => $user?->email ?? $email,
        ]);

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
