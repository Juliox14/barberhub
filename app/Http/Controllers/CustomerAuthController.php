<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\User;
use App\Support\AccountEmail;
use App\Support\CustomerAccountVerification;
use App\Support\CustomerAuthContext;
use App\Support\CustomerJoinIntent;
use App\Support\CustomerJoinService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class CustomerAuthController extends Controller
{
    public function createRegistration(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts): Response
    {
        abort_if($barbershop->status !== Barbershop::STATUS_ACTIVE, 404);
        $contextToken = $request->query->has('context')
            ? $request->query('context')
            : $contexts->issue($barbershop, CustomerAuthContext::REGISTRATION);
        abort_unless(is_string($contextToken), 419);
        $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::REGISTRATION]);

        return response()->view('customer-auth.register', [
            'barbershop' => $barbershop,
            'contextToken' => $contextToken,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function storeRegistration(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts, CustomerAccountVerification $verification): RedirectResponse
    {
        abort_if($barbershop->status !== Barbershop::STATUS_ACTIVE, 404);
        $contextToken = $contexts->tokenFromRequest($request);
        abort_unless($contextToken !== null, 419);
        $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::REGISTRATION]);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => AccountEmail::normalize($request->input('email'))]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);
        $email = AccountEmail::normalize($validated['email']);
        $expectedInvitationEmail = $contexts->expectedRegistrationInvitationEmail($contextToken, $barbershop);
        if ($expectedInvitationEmail !== null && ! hash_equals($expectedInvitationEmail, $email)) {
            return redirect()->route('customer.auth.register', [
                'barbershop' => $barbershop,
                'context' => $contextToken,
            ])->withErrors(['email' => 'Usa el correo indicado en la invitación vigente.'])
                ->withInput(['name' => $validated['name'], 'email' => $email]);
        }

        if (User::query()->where('email', $email)->exists()) {
            return redirect()->route('customer.auth.login', ['barbershop' => $barbershop])
                ->with('status', 'Ya existe una cuenta con ese correo. Inicia sesión para continuar.');
        }

        try {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'role' => 'client',
            ]);
        } catch (QueryException $exception) {
            if (! $this->isEmailUniquenessConflict($exception)) {
                throw $exception;
            }

            return redirect()->route('customer.auth.login', ['barbershop' => $barbershop])
                ->with('status', 'Ya existe una cuenta con ese correo. Inicia sesión para continuar.');
        }

        $contexts->bindUser($contextToken, $barbershop, $user);
        $verification->issue($request, $barbershop, $user, $contextToken);

        return redirect()->route('customer.auth.verification.notice', [
            'barbershop' => $barbershop,
            'context' => $contextToken,
        ])->with('status', 'Si la cuenta necesita verificación, enviaremos un código al correo indicado.');
    }

    public function showJoin(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($barbershop->status !== Barbershop::STATUS_ACTIVE, 404);
        if ($user->customers()->where('barbershop_id', $barbershop->getKey())->exists()) {
            return redirect()->route('customer.profile.show', ['barbershop' => $barbershop]);
        }
        if ($user->email_verified_at === null) {
            $contextToken = $contexts->issue($barbershop, CustomerAuthContext::VERIFICATION);
            $contexts->bindUser($contextToken, $barbershop, $user);
            app(CustomerAccountVerification::class)->issue($request, $barbershop, $user, $contextToken);

            return redirect()->route('customer.auth.verification.notice', [
                'barbershop' => $barbershop,
                'context' => $contextToken,
            ])->with('status', 'Si la cuenta necesita verificación, enviaremos un código al correo asociado.');
        }

        return response()->view('customer-auth.join', [
            'barbershop' => $barbershop,
            'intent' => CustomerJoinIntent::issue($user, $barbershop)->token(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function storeJoin(Request $request, Barbershop $barbershop, CustomerJoinService $join): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($barbershop->status !== Barbershop::STATUS_ACTIVE, 404);
        $validated = $request->validate(['intent' => ['required', 'string', 'max:2048']]);
        try {
            $join->join(CustomerJoinIntent::fromToken($validated['intent']));
        } catch (ValidationException) {
            return back()->withErrors(['join' => 'No pudimos vincular el perfil de cliente. Verifica que tu correo esté confirmado y vuelve a intentarlo.']);
        }

        return redirect()->route('customer.profile.show', ['barbershop' => $barbershop])
            ->with('status', 'Tu perfil de cliente está listo. Conservamos el historial de esta barbería.');
    }

    private function isEmailUniquenessConflict(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return ($state === '23505' && str_contains($message, 'users_email_normalized_unique'))
            || ($state === '23000' && (str_contains($message, 'users_email_normalized_unique') || str_contains($message, 'users.email')));
    }
}
