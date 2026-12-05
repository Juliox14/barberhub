<?php

namespace App\Support;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class CustomerJoinService
{
    public function join(CustomerJoinIntent $intent): Customer
    {
        $requestUser = Auth::guard()->user();

        if (! ($requestUser instanceof User)) {
            $this->fail('authentication_required');
        }

        $barbershopId = $intent->barbershopId();

        if ($barbershopId === null) {
            $this->fail('invalid_intent');
        }

        try {
            return DB::transaction(function () use ($intent, $requestUser, $barbershopId): Customer {
                // Serialize joins and guest-booking customer resolution at their shared tenant lock.
                $barbershop = Barbershop::query()
                    ->whereKey($barbershopId)
                    ->lockForUpdate()
                    ->first();

                if ($barbershop === null || $barbershop->status !== Barbershop::STATUS_ACTIVE) {
                    $this->fail('barbershop_inactive');
                }

                $user = User::query()
                    ->whereKey($requestUser->getAuthIdentifier())
                    ->lockForUpdate()
                    ->first();

                if ($user === null) {
                    $this->fail('authentication_required');
                }

                if ($user->email_verified_at === null) {
                    $this->fail('email_not_verified');
                }

                if (! $intent->isValidFor($user, $barbershop)) {
                    $this->fail('invalid_intent');
                }

                $alreadyLinked = Customer::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($alreadyLinked !== null) {
                    return $alreadyLinked;
                }

                $email = CustomerEmail::normalize($user->email);
                $matches = CustomerEmail::whereMatches(
                    Customer::query()->where('barbershop_id', $barbershop->id),
                    $email,
                )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($matches->count() > 1) {
                    Log::warning('customer_join.ambiguous_email_match', [
                        'barbershop_id' => $barbershop->id,
                        'candidate_count' => $matches->count(),
                    ]);
                    $this->fail('ambiguous_customer_match');
                }

                if ($matches->count() === 1) {
                    $customer = $matches->first();

                    if ($customer->user_id !== null) {
                        $this->fail('customer_already_linked');
                    }

                    $customer->user_id = $user->id;
                    $customer->save();

                    return $customer;
                }

                return $barbershop->customers()->create([
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $email,
                    'phone' => null,
                ]);
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (! $this->isCustomerIdentityCollision($exception)) {
                throw $exception;
            }

            $this->fail('customer_link_conflict');
        }
    }

    private function isCustomerIdentityCollision(QueryException $exception): bool
    {
        return $exception->getCode() === '23505'
            && str_contains($exception->getMessage(), 'customers_barbershop_id_user_id_unique');
    }

    private function fail(string $failure): never
    {
        throw ValidationException::withMessages(['join' => [$failure]]);
    }
}
