<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Barbershop;
use App\Models\User;
use App\Support\AccountEmail;
use App\Support\CustomerAuthContext;
use App\Support\PasswordRotation;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    public function createCustomer(Request $request, Barbershop $barbershop, string $token, CustomerAuthContext $contexts): Response
    {
        $contextToken = $request->query('context');
        $email = $request->query('email');
        abort_unless(is_string($contextToken) && is_string($email), 404);
        $context = $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::PASSWORD_RESET]);
        $user = User::query()->find($context['user_id']);
        abort_unless($user !== null
            && is_string($context['email'])
            && hash_equals($context['email'], AccountEmail::normalize($email))
            && hash_equals($context['email'], AccountEmail::normalize($user->email))
            && Password::broker()->tokenExists($user, $token), 404);

        return response()->view('customer-auth.reset-password', [
            'barbershop' => $barbershop,
            'contextToken' => $contextToken,
            'email' => $user->email,
            'token' => $token,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function storeCustomer(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts, PasswordRotation $passwordRotation): RedirectResponse
    {
        $validated = $request->validate([
            '_context' => ['required', 'string', 'size:64'],
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'password_confirmation' => ['required', 'string'],
        ]);
        $context = $contexts->requireToken($validated['_context'], $barbershop, [CustomerAuthContext::PASSWORD_RESET]);
        $user = User::query()->find($context['user_id']);
        abort_unless($user !== null
            && is_string($context['email'])
            && hash_equals($context['email'], AccountEmail::normalize($validated['email']))
            && hash_equals($context['email'], AccountEmail::normalize($user->email)), 404);
        $status = Password::reset(
            [
                'email' => $user->email,
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
                'token' => $validated['token'],
            ],
            function (User $resetUser) use ($passwordRotation, $validated, $context): void {
                abort_unless((int) $resetUser->getKey() === $context['user_id']
                    && hash_equals($context['email'], AccountEmail::normalize($resetUser->email)), 404);
                $passwordRotation->reset($resetUser, $validated['password']);
                event(new PasswordReset($resetUser));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('customer.auth.login', ['barbershop' => $barbershop])->with('status', __($status))
            : back()->withInput(['email' => $validated['email']])->withErrors(['email' => __($status)]);
    }

    public function store(Request $request, PasswordRotation $passwordRotation): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'password_confirmation' => ['required', 'string'],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $email = AccountEmail::normalize($validated['email']);
        $userQuery = User::query();
        AccountEmail::whereMatches($userQuery, $email);
        $matchedUser = $userQuery->first();
        $status = Password::reset(
            [
                'email' => $matchedUser?->email ?? $email,
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
                'token' => $validated['token'],
            ],
            function (User $user) use ($validated, $passwordRotation): void {
                $passwordRotation->reset($user, $validated['password']);

                event(new PasswordReset($user));
            },
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
