<?php

namespace App\Support;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

final class CustomerAuthContext
{
    public const LOGIN = 'login';

    public const REGISTRATION = 'registration';

    public const PASSWORD_RESET = 'password_reset';

    public const VERIFICATION = 'verification';

    private const CONTEXT_TTL_MINUTES = 60;

    public function issue(Barbershop $barbershop, string $operation): string
    {
        abort_unless(in_array($operation, [self::LOGIN, self::REGISTRATION, self::PASSWORD_RESET, self::VERIFICATION], true), 400);
        abort_if($operation === self::REGISTRATION && $barbershop->status !== Barbershop::STATUS_ACTIVE, 404);

        $token = Str::random(64);
        Cache::put($this->contextKey($token), [
            'barbershop_id' => (int) $barbershop->getKey(),
            'slug' => $barbershop->slug,
            'operation' => $operation,
            'user_id' => null,
            'email' => null,
            'issued_at' => now()->getTimestamp(),
        ], now()->addMinutes(self::CONTEXT_TTL_MINUTES));

        return $token;
    }

    /** @return array{barbershop_id: int, slug: string, operation: string, user_id: ?int, email: ?string, issued_at: int} */
    public function require(Request $request, Barbershop $barbershop, array $operations, ?User $user = null): array
    {
        $token = $this->tokenFromRequest($request);

        abort_unless($token !== null, 419);

        return $this->requireToken($token, $barbershop, $operations, $user);
    }

    /** @return array{barbershop_id: int, slug: string, operation: string, user_id: ?int, email: ?string, issued_at: int} */
    public function requireToken(string $token, Barbershop $barbershop, array $operations, ?User $user = null): array
    {
        abort_unless(preg_match('/\A[A-Za-z0-9]{64}\z/', $token) === 1, 419);
        $context = Cache::get($this->contextKey($token));

        abort_unless(is_array($context)
            && ($context['barbershop_id'] ?? null) === (int) $barbershop->getKey()
            && ($context['slug'] ?? null) === $barbershop->slug
            && is_string($context['operation'] ?? null)
            && in_array($context['operation'], $operations, true)
            && is_int($context['issued_at'] ?? null)
            && $context['issued_at'] <= now()->getTimestamp()
            && $context['issued_at'] > now()->subMinutes(self::CONTEXT_TTL_MINUTES)->getTimestamp(), 419);

        if ($user !== null) {
            abort_unless(($context['user_id'] ?? null) === (int) $user->getKey()
                && is_string($context['email'] ?? null)
                && hash_equals($context['email'], AccountEmail::normalize($user->email)), 419);
        }

        return [
            'barbershop_id' => (int) $context['barbershop_id'],
            'slug' => $context['slug'],
            'operation' => $context['operation'],
            'user_id' => is_int($context['user_id'] ?? null) ? $context['user_id'] : null,
            'email' => is_string($context['email'] ?? null) ? $context['email'] : null,
            'issued_at' => $context['issued_at'],
        ];
    }

    public function bindUser(string $token, Barbershop $barbershop, User $user): void
    {
        $this->requireToken($token, $barbershop, [self::LOGIN, self::REGISTRATION, self::PASSWORD_RESET, self::VERIFICATION]);
        $context = Cache::get($this->contextKey($token));
        abort_unless(is_array($context), 419);
        $userId = (int) $user->getKey();
        $email = AccountEmail::normalize($user->email);
        abort_unless(($context['user_id'] ?? null) === null
            || (($context['user_id'] ?? null) === $userId && ($context['email'] ?? null) === $email), 419);
        $context['user_id'] = $userId;
        $context['email'] = $email;
        Cache::put($this->contextKey($token), $context, now()->addMinutes(self::CONTEXT_TTL_MINUTES));
    }

    public function tokenFromRequest(Request $request): ?string
    {
        $token = $request->input('_context', $request->query('context'));

        return is_string($token) ? $token : null;
    }

    public function attachInvitationIntent(string $contextToken, string $invitationToken): void
    {
        abort_unless(preg_match('/\\A[A-Za-z0-9]{64}\\z/', $invitationToken) === 1, 419);
        $context = Cache::get($this->contextKey($contextToken));
        abort_unless(is_array($context)
            && in_array($context['operation'] ?? null, [self::LOGIN, self::REGISTRATION], true), 419);
        $invitation = app(CustomerInvitationService::class)->activeInvitation($invitationToken);
        abort_unless($invitation !== null
            && (int) $invitation->barbershop_id === (int) ($context['barbershop_id'] ?? 0)
            && (! is_string($context['email'] ?? null)
                || hash_equals($context['email'], AccountEmail::normalize($invitation->email))), 419);
        $context['invitation_token'] = $invitationToken;
        $context['expected_invitation_email'] = AccountEmail::normalize($invitation->email);
        Cache::put($this->contextKey($contextToken), $context, now()->addMinutes(self::CONTEXT_TTL_MINUTES));
    }

    public function expectedRegistrationInvitationEmail(string $contextToken, Barbershop $barbershop): ?string
    {
        $this->requireToken($contextToken, $barbershop, [self::REGISTRATION]);
        $stored = Cache::get($this->contextKey($contextToken));
        $token = is_array($stored) ? ($stored['invitation_token'] ?? null) : null;
        if (! is_string($token)) {
            return null;
        }

        abort_unless(preg_match('/\\A[A-Za-z0-9]{64}\\z/', $token) === 1, 419);
        $invitation = app(CustomerInvitationService::class)->activeInvitation($token);
        abort_unless($invitation !== null && (int) $invitation->barbershop_id === (int) $barbershop->getKey(), 410);
        $expectedEmail = AccountEmail::normalize($invitation->email);
        abort_unless(is_string($stored['expected_invitation_email'] ?? null)
            && hash_equals($stored['expected_invitation_email'], $expectedEmail), 410);

        return $expectedEmail;
    }

    public function hasInvitationIntent(string $contextToken, Barbershop $barbershop, User $user): bool
    {
        $this->requireToken($contextToken, $barbershop, [self::LOGIN, self::REGISTRATION], $user);
        $stored = Cache::get($this->contextKey($contextToken));
        $token = is_array($stored) ? ($stored['invitation_token'] ?? null) : null;

        return is_string($token) && preg_match('/\\A[A-Za-z0-9]{64}\\z/', $token) === 1;
    }

    public function invitationIntent(string $contextToken, Barbershop $barbershop, User $user): ?string
    {
        $context = $this->requireToken($contextToken, $barbershop, [self::LOGIN, self::REGISTRATION], $user);
        $stored = Cache::get($this->contextKey($contextToken));
        $token = is_array($stored) ? ($stored['invitation_token'] ?? null) : null;
        if (! is_string($token) || preg_match('/\\A[A-Za-z0-9]{64}\\z/', $token) !== 1) {
            return null;
        }
        $invitation = app(CustomerInvitationService::class)->activeInvitation($token);

        return $invitation !== null
            && (int) $invitation->barbershop_id === (int) $barbershop->getKey()
            && hash_equals(AccountEmail::normalize($user->email), AccountEmail::normalize($invitation->email))
            ? $token
            : null;
    }

    public function rememberPasswordReset(string $token, User $user, string $contextToken): void
    {
        $barbershop = $this->barbershopForToken($contextToken);
        $this->bindUser($contextToken, $barbershop, $user);
        $context = $this->requireToken($contextToken, $barbershop, [self::PASSWORD_RESET], $user);

        Cache::put($this->resetTokenKey($token, $user), $contextToken, now()->addMinutes(self::CONTEXT_TTL_MINUTES));
    }

    public function barbershopForToken(string $token): Barbershop
    {
        $context = Cache::get($this->contextKey($token));
        abort_unless(is_array($context) && is_int($context['barbershop_id'] ?? null), 419);

        return Barbershop::query()->findOrFail($context['barbershop_id']);
    }

    public function passwordResetUrl(User $user, string $token): string
    {
        $contextToken = Cache::get($this->resetTokenKey($token, $user));
        if (! is_string($contextToken)) {
            return route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);
        }

        $context = Cache::get($this->contextKey($contextToken));
        if (! is_array($context) || ($context['operation'] ?? null) !== self::PASSWORD_RESET) {
            return route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);
        }

        return URL::route('customer.auth.password.reset', [
            'barbershop' => $context['slug'],
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
            'context' => $contextToken,
        ]);
    }

    private function contextKey(string $token): string
    {
        return 'customer-auth:context:'.hash_hmac('sha256', $token, (string) config('app.key'));
    }

    private function resetTokenKey(string $token, User $user): string
    {
        return 'customer-auth:reset:'.hash_hmac('sha256', $user->getKey().'|'.$token, (string) config('app.key'));
    }
}
