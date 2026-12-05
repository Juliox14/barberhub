<?php

namespace App\Support;

use App\Models\Barbershop;
use App\Models\User;
use App\Notifications\CustomerAccountEmailCode as CustomerAccountEmailCodeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

final class CustomerAccountVerification
{
    private const PURPOSE = 'customer-account-email-verification';

    private const TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_SECONDS = 300;

    public function __construct(private readonly CustomerAuthContext $contexts) {}

    public function issue(Request $request, Barbershop $barbershop, User $user, string $contextToken): bool
    {
        $user = $user->fresh();
        if ($user === null || $user->email_verified_at !== null) {
            return false;
        }

        $this->contexts->bindUser($contextToken, $barbershop, $user);
        $context = $this->contexts->requireToken($contextToken, $barbershop, [
            CustomerAuthContext::LOGIN,
            CustomerAuthContext::REGISTRATION,
            CustomerAuthContext::VERIFICATION,
        ], $user);
        $email = AccountEmail::normalize($user->email);
        $cooldownKey = $this->key('cooldown', $user->getKey().'|'.$email);
        $emailKey = $this->key('issue-email', $email);
        $ipKey = $this->key('issue-ip', (string) $request->ip());

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)
            || RateLimiter::tooManyAttempts($emailKey, 10)
            || RateLimiter::tooManyAttempts($ipKey, 20)) {
            return false;
        }

        RateLimiter::hit($cooldownKey, self::RESEND_SECONDS);
        RateLimiter::hit($emailKey, 60);
        RateLimiter::hit($ipKey, 60);

        $code = (string) random_int(100000, 999999);
        $challengeKey = $this->challengeKey($contextToken, $user);
        Cache::put($challengeKey, [
            'purpose' => self::PURPOSE,
            'user_id' => (int) $user->getKey(),
            'barbershop_id' => $context['barbershop_id'],
            'operation' => $context['operation'],
            'email' => $email,
            'context_hash' => hash_hmac('sha256', $contextToken, (string) config('app.key')),
            'code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ], self::TTL_MINUTES * 60);

        try {
            $user->notify(new CustomerAccountEmailCodeNotification($code, $barbershop->name));
        } catch (Throwable) {
            Cache::forget($challengeKey);

            return false;
        }

        return true;
    }

    public function verify(Request $request, Barbershop $barbershop, User $user, string $contextToken, string $code): bool
    {
        $user = $user->fresh();
        if ($user === null || $user->email_verified_at !== null || preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            return false;
        }

        try {
            $context = $this->contexts->requireToken($contextToken, $barbershop, [
                CustomerAuthContext::LOGIN,
                CustomerAuthContext::REGISTRATION,
                CustomerAuthContext::VERIFICATION,
            ], $user);
        } catch (HttpException) {
            return false;
        }

        $email = AccountEmail::normalize($user->email);
        $verifyEmailKey = $this->key('verify-email', $user->getKey().'|'.$email);
        $verifyIpKey = $this->key('verify-ip', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($verifyEmailKey, 30) || RateLimiter::tooManyAttempts($verifyIpKey, 60)) {
            return false;
        }
        RateLimiter::hit($verifyEmailKey, 60);
        RateLimiter::hit($verifyIpKey, 60);

        $challengeKey = $this->challengeKey($contextToken, $user);
        $lock = Cache::lock($challengeKey.':lock', 5);

        return $lock->block(2, function () use ($challengeKey, $context, $user, $email, $contextToken, $code): bool {
            $challenge = Cache::get($challengeKey);
            if (! is_array($challenge)
                || ($challenge['purpose'] ?? null) !== self::PURPOSE
                || ($challenge['user_id'] ?? null) !== (int) $user->getKey()
                || ($challenge['barbershop_id'] ?? null) !== $context['barbershop_id']
                || ($challenge['operation'] ?? null) !== $context['operation']
                || ($challenge['email'] ?? null) !== $email
                || ($challenge['context_hash'] ?? null) !== hash_hmac('sha256', $contextToken, (string) config('app.key'))
                || ! is_string($challenge['code_hash'] ?? null)
                || ! is_int($challenge['attempts'] ?? null)
                || ! is_int($challenge['expires_at'] ?? null)
                || $challenge['expires_at'] <= now()->getTimestamp()
                || $challenge['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($challengeKey);

                return false;
            }

            $providedHash = hash_hmac('sha256', $code, (string) config('app.key'));
            if (! hash_equals($challenge['code_hash'], $providedHash)) {
                $challenge['attempts']++;
                if ($challenge['attempts'] >= self::MAX_ATTEMPTS) {
                    Cache::forget($challengeKey);
                } else {
                    Cache::put($challengeKey, $challenge, max(1, $challenge['expires_at'] - now()->getTimestamp()));
                }

                return false;
            }

            return DB::transaction(function () use ($user, $email, $challengeKey): bool {
                $lockedUser = User::query()->lockForUpdate()->find($user->getKey());
                if ($lockedUser === null
                    || ! hash_equals(AccountEmail::normalize($lockedUser->email), $email)
                    || $lockedUser->email_verified_at !== null) {
                    Cache::forget($challengeKey);

                    return false;
                }

                $lockedUser->forceFill(['email_verified_at' => now()])->save();
                Cache::forget($challengeKey);

                return true;
            });
        });
    }

    private function challengeKey(string $contextToken, User $user): string
    {
        return $this->key('challenge', $user->getKey().'|'.$contextToken);
    }

    private function key(string $purpose, string $value): string
    {
        return 'customer-account-verification:'.$purpose.':'.hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
