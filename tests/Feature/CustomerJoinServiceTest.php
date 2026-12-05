<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerPreference;
use App\Models\User;
use App\Support\CustomerJoinIntent;
use App\Support\CustomerJoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerJoinServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_link_is_returned_before_other_email_matches_without_mutation(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => '  Customer@Example.com  ']);
        $linked = Customer::factory()->for($barbershop)->create([
            'user_id' => $user->id,
            'name' => 'Legacy Name',
            'email' => 'legacy@example.net',
            'phone' => '555-0100',
        ]);
        CustomerPreference::factory()->for($linked)->create(['preferences' => ['notes' => 'keep']]);
        $firstAmbiguousMatch = Customer::factory()->for($barbershop)->create(['email' => 'customer@example.com']);
        $secondAmbiguousMatch = Customer::factory()->for($barbershop)->create(['email' => ' CUSTOMER@example.com ']);
        $firstAmbiguousSnapshot = $this->customerAttributes($firstAmbiguousMatch);
        $secondAmbiguousSnapshot = $this->customerAttributes($secondAmbiguousMatch);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        $this->actingAs($user);

        $result = app(CustomerJoinService::class)->join($intent);

        $this->assertSame($linked->id, $result->id);
        $this->assertSame('Legacy Name', $linked->fresh()->name);
        $this->assertSame('legacy@example.net', $linked->fresh()->email);
        $this->assertSame('555-0100', $linked->fresh()->phone);
        $this->assertSame(['notes' => 'keep'], $linked->preference()->firstOrFail()->preferences);
        $this->assertSame($firstAmbiguousSnapshot, $this->customerAttributes($firstAmbiguousMatch->fresh()));
        $this->assertSame($secondAmbiguousSnapshot, $this->customerAttributes($secondAmbiguousMatch->fresh()));
        $this->assertSame(3, $barbershop->customers()->count());
    }

    public function test_new_link_rejects_multiple_email_matches_and_logs_no_private_email_or_intent(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => 'person@example.com']);
        Customer::factory()->for($barbershop)->create(['email' => ' person@example.com ']);
        Customer::factory()->for($barbershop)->create(['email' => 'PERSON@example.com']);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        $this->actingAs($user);
        Log::shouldReceive('warning')->once()->with('customer_join.ambiguous_email_match',
            \Mockery::on(fn (array $context): bool => $context['barbershop_id'] === $barbershop->id
                && $context['candidate_count'] === 2
                && ! array_key_exists('email', $context)
                && ! array_key_exists('intent', $context)));

        try {
            app(CustomerJoinService::class)->join($intent);
            $this->fail('Expected ambiguous email matches to be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame('ambiguous_customer_match', $exception->errors()['join'][0]);
        }

        $this->assertSame(2, $barbershop->customers()->count());
    }

    public function test_new_link_refuses_a_single_customer_owned_by_another_account(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => 'person@example.com']);
        $otherUser = User::factory()->create();
        Customer::factory()->for($barbershop)->create([
            'user_id' => $otherUser->id,
            'email' => 'person@example.com',
        ]);
        $this->actingAs($user);
        $intent = CustomerJoinIntent::issue($user, $barbershop);

        try {
            app(CustomerJoinService::class)->join($intent);
            $this->fail('Expected a customer owned by another account to be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame('customer_already_linked', $exception->errors()['join'][0]);
        }

        $this->assertSame($otherUser->id, Customer::query()->firstOrFail()->user_id);
    }

    public function test_no_email_match_creates_a_new_customer_from_persisted_identity(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['name' => 'Persisted Name', 'email' => ' New.User+tag@example.com ']);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        $this->actingAs($user);

        $customer = app(CustomerJoinService::class)->join($intent);

        $this->assertSame($user->id, $customer->user_id);
        $this->assertSame('Persisted Name', $customer->name);
        $this->assertSame('new.user+tag@example.com', $customer->email);
        $this->assertNull($customer->phone);
        $this->assertSame(1, $barbershop->customers()->count());
    }

    public function test_email_matching_preserves_dots_and_plus_suffix_and_stays_in_the_intent_tenant(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => 'First.Last+tag@example.com']);
        $matchingCustomer = Customer::factory()->for($barbershop)->create([
            'email' => ' FIRST.LAST+TAG@Example.com ',
            'name' => 'First Last historical',
        ]);
        $foreignTenantCustomer = Customer::factory()->for($otherBarbershop)->create([
            'email' => 'first.last+tag@example.com',
        ]);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        $matchingSnapshot = $this->customerAttributes($matchingCustomer);
        $foreignSnapshot = $this->customerAttributes($foreignTenantCustomer);
        $this->actingAs($user);

        $result = app(CustomerJoinService::class)->join($intent);

        $this->assertSame($matchingCustomer->id, $result->id);
        $this->assertSame($user->id, $matchingCustomer->fresh()->user_id);
        $this->assertSame($matchingSnapshot['name'], $matchingCustomer->fresh()->name);
        $this->assertSame($matchingSnapshot['email'], $matchingCustomer->fresh()->email);
        $this->assertSame($foreignSnapshot, $this->customerAttributes($foreignTenantCustomer->fresh()));
        $this->assertSame(1, $otherBarbershop->customers()->whereNull('user_id')->count());
    }

    public function test_another_account_cannot_replay_an_intent_and_no_tenant_rows_change(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $otherAccount = User::factory()->create(['email' => 'other@example.com']);
        $candidate = Customer::factory()->for($barbershop)->create(['email' => 'owner@example.com']);
        $otherCandidate = Customer::factory()->for($otherBarbershop)->create(['email' => 'owner@example.com']);
        $candidateSnapshot = $this->customerAttributes($candidate);
        $otherCandidateSnapshot = $this->customerAttributes($otherCandidate);
        $intent = CustomerJoinIntent::issue($owner, $barbershop);
        $this->actingAs($otherAccount);

        $this->assertJoinFailure('invalid_intent', fn () => app(CustomerJoinService::class)->join($intent));

        $this->assertSame($candidateSnapshot, $this->customerAttributes($candidate->fresh()));
        $this->assertSame($otherCandidateSnapshot, $this->customerAttributes($otherCandidate->fresh()));
        $this->assertSame(1, $barbershop->customers()->whereNull('user_id')->count());
        $this->assertSame(1, $otherBarbershop->customers()->whereNull('user_id')->count());
    }

    public function test_new_link_changes_only_user_id_and_is_idempotent_on_replay(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => ' PERSON@Example.com ']);
        $customer = Customer::factory()->for($barbershop)->create([
            'name' => 'Historical Name',
            'phone' => '555-0101',
            'email' => 'person@example.com',
        ]);
        CustomerPreference::factory()->for($customer)->create(['preferences' => ['notes' => 'preserve']]);
        $before = $customer->fresh()->getAttributes();
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        $this->actingAs($user);

        $first = app(CustomerJoinService::class)->join($intent);
        $second = app(CustomerJoinService::class)->join(CustomerJoinIntent::fromToken($intent->token()));

        $this->assertSame($customer->id, $first->id);
        $this->assertSame($customer->id, $second->id);
        $this->assertSame($before['name'], $customer->fresh()->name);
        $this->assertSame($before['phone'], $customer->fresh()->phone);
        $this->assertSame($before['email'], $customer->fresh()->email);
        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertSame(['notes' => 'preserve'], $customer->preference()->firstOrFail()->preferences);
        $this->assertSame(1, $barbershop->customers()->count());
    }

    public function test_join_requires_an_authenticated_guard_identity(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => 'person@example.com']);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        auth()->logout();

        $this->assertJoinFailure('authentication_required', fn () => app(CustomerJoinService::class)->join($intent));
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_join_rejects_unverified_stale_identity_inactive_shop_and_tampered_or_expired_intent(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email' => 'person@example.com']);
        $this->actingAs($user);
        $intent = CustomerJoinIntent::issue($user, $barbershop);
        User::query()->whereKey($user->id)->update(['email_verified_at' => null]);

        $this->assertJoinFailure('email_not_verified', fn () => app(CustomerJoinService::class)->join($intent));

        User::query()->whereKey($user->id)->update(['email_verified_at' => now()]);
        $barbershop->update(['status' => Barbershop::STATUS_INACTIVE]);
        $this->assertJoinFailure('barbershop_inactive', fn () => app(CustomerJoinService::class)->join($intent));

        $barbershop->update(['status' => Barbershop::STATUS_ACTIVE]);
        $token = $intent->token();
        $this->assertJoinFailure('invalid_intent', fn () => app(CustomerJoinService::class)->join(CustomerJoinIntent::fromToken($token.'tampered')));
        $expired = CustomerJoinIntent::issue($user, $barbershop);
        $this->travel(16)->minutes();
        $this->assertJoinFailure('invalid_intent', fn () => app(CustomerJoinService::class)->join($expired));
        $this->travelBack();

        $changedIntent = CustomerJoinIntent::issue($user, $barbershop);
        User::query()->whereKey($user->id)->update(['email' => 'changed@example.com']);
        $this->assertJoinFailure('invalid_intent', fn () => app(CustomerJoinService::class)->join($changedIntent));
        $this->assertDatabaseCount('customers', 0);
    }

    private function customerAttributes(Customer $customer): array
    {
        $attributes = $customer->getAttributes();
        ksort($attributes);

        return $attributes;
    }

    private function assertJoinFailure(string $failure, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Expected customer join failure: '.$failure);
        } catch (ValidationException $exception) {
            $this->assertSame($failure, $exception->errors()['join'][0]);
        }
    }
}
