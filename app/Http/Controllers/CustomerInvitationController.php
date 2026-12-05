<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountEmail;
use App\Support\CustomerAccountVerification;
use App\Support\CustomerAuthContext;
use App\Support\CustomerInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CustomerInvitationController extends Controller
{
    public function show(Request $request, string $token, CustomerInvitationService $invitations, CustomerAuthContext $contexts): View|RedirectResponse
    {
        $invitation = $invitations->activeInvitation($token);

        if ($invitation === null) {
            throw new HttpException(410, 'La invitación venció o ya fue utilizada.');
        }

        $user = $request->user();
        if ($user instanceof User) {
            if (! hash_equals(AccountEmail::normalize($invitation->email), AccountEmail::normalize($user->email))) {
                return view('customer-invitations.show', [
                    'invitation' => $invitation,
                    'token' => $token,
                    'wrongAccount' => true,
                ]);
            }

            if ($invitation->customer->user_id !== null && $invitation->customer->user_id !== $user->id) {
                throw new HttpException(409, 'Esta ficha de cliente ya está vinculada a otra cuenta.');
            }

            if ($user->email_verified_at === null) {
                $contextToken = $contexts->issue($invitation->barbershop, CustomerAuthContext::LOGIN);
                $contexts->bindUser($contextToken, $invitation->barbershop, $user);
                $contexts->attachInvitationIntent($contextToken, $token);
                app(CustomerAccountVerification::class)->issue($request, $invitation->barbershop, $user, $contextToken);

                return redirect()->route('customer.auth.verification.notice', [
                    'barbershop' => $invitation->barbershop,
                    'context' => $contextToken,
                ])->with('status', 'Verifica tu correo para continuar con la invitación.');
            }

            return view('customer-invitations.show', [
                'invitation' => $invitation,
                'token' => $token,
                'wrongAccount' => false,
            ]);
        }

        if ($invitation->customer->user_id !== null) {
            throw new HttpException(409, 'Esta ficha de cliente ya está vinculada a otra cuenta.');
        }

        $account = AccountEmail::whereMatches(User::query(), $invitation->email)->first();
        $operation = $account === null ? CustomerAuthContext::REGISTRATION : CustomerAuthContext::LOGIN;
        $contextToken = $contexts->issue($invitation->barbershop, $operation);
        $contexts->attachInvitationIntent($contextToken, $token);

        return redirect()->route(
            $account === null ? 'customer.auth.register' : 'customer.auth.login',
            ['barbershop' => $invitation->barbershop, 'context' => $contextToken],
        );
    }

    public function register(Request $request, string $token, CustomerInvitationService $invitations, CustomerAuthContext $contexts): RedirectResponse
    {
        $invitation = $invitations->activeInvitation($token);

        if ($invitation === null) {
            throw new HttpException(410, 'La invitación venció o ya fue utilizada.');
        }

        if ($request->user() instanceof User) {
            return redirect()->route('customer-invitations.show', ['token' => $token]);
        }

        $account = AccountEmail::whereMatches(User::query(), $invitation->email)->first();
        $operation = $account === null ? CustomerAuthContext::REGISTRATION : CustomerAuthContext::LOGIN;
        $contextToken = $contexts->issue($invitation->barbershop, $operation);
        $contexts->attachInvitationIntent($contextToken, $token);

        return redirect()->route(
            $account === null ? 'customer.auth.register' : 'customer.auth.login',
            ['barbershop' => $invitation->barbershop, 'context' => $contextToken],
        );
    }

    public function accept(Request $request, string $token, CustomerInvitationService $invitations): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $invitation = $invitations->accept($token, $user);
        } catch (ValidationException) {
            return back()->withErrors([
                'invitation' => 'No pudimos confirmar la vinculación. Verifica tu identidad y vuelve a intentarlo.',
            ]);
        }

        return redirect()->route('customer.profile.show', ['barbershop' => $invitation->barbershop])
            ->with('status', 'Tu cuenta quedó vinculada con el historial de '.$invitation->customer->name.'.');
    }
}
