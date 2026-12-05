<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCustomerPreferencesRequest;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Support\ModuleContainment;
use App\Support\PublicBookingManagement;
use App\Support\TenantBranding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CustomerProfileController extends Controller
{
    public function show(Request $request, Barbershop $barbershop, ModuleContainment $containment): Response
    {
        $customer = $this->customerFor($request, $barbershop);
        $completedAppointments = $customer->appointments()
            ->where('barbershop_id', $barbershop->id)
            ->where('status', Appointment::STATUS_COMPLETED);
        $visitCount = (clone $completedAppointments)->count();
        $lastVisitAt = (clone $completedAppointments)->latest('starts_at')->first()?->starts_at;
        $appointments = $completedAppointments
            ->with(['service', 'barber'])
            ->latest('starts_at')
            ->paginate(10)
            ->withQueryString();
        $upcomingAppointments = $customer->appointments()
            ->where('barbershop_id', $barbershop->id)
            ->where('status', Appointment::STATUS_SCHEDULED)
            ->where('starts_at', '>', now())
            ->with(['service', 'barber'])
            ->orderBy('starts_at')
            ->get();
        $nextAppointment = $upcomingAppointments->first();
        $managementAvailable = PublicBookingManagement::isAvailable($barbershop, $containment);
        $manageableUpcomingAppointmentIds = $upcomingAppointments
            ->filter(fn (Appointment $appointment): bool => PublicBookingManagement::isManageable($barbershop, $appointment, $managementAvailable))
            ->modelKeys();
        $preferences = $customer->preference?->preferences ?? [];
        $barbers = $barbershop->barbers()->where('active', true)->orderBy('display_name')->get();
        $services = $barbershop->services()->where('active', true)->orderBy('name')->get();
        $activeServiceIds = $services->modelKeys();
        $activeBarberIds = $barbers->modelKeys();

        return response()->view('customer.profile', [
            'barbershop' => $barbershop,
            'branding' => TenantBranding::resolve($barbershop),
            'customer' => $customer,
            'appointments' => $appointments,
            'visitCount' => $visitCount,
            'lastVisitAt' => $lastVisitAt,
            'nextAppointment' => $nextAppointment,
            'upcomingAppointments' => $upcomingAppointments,
            'managementAvailable' => $managementAvailable,
            'manageableUpcomingAppointmentIds' => $manageableUpcomingAppointmentIds,
            'preferences' => $preferences,
            'barbers' => $barbers,
            'services' => $services,
            'activeServiceIds' => $activeServiceIds,
            'activeBarberIds' => $activeBarberIds,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function updatePreferences(UpdateCustomerPreferencesRequest $request, Barbershop $barbershop): RedirectResponse
    {
        abort_unless($barbershop->status === Barbershop::STATUS_ACTIVE, 404);
        $customer = $this->customerFor($request, $barbershop);
        $validated = $request->validated();
        DB::transaction(function () use ($customer, $validated): void {
            Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $preference = $customer->preference()->lockForUpdate()->firstOrNew();
            $existingPreferences = $preference->preferences ?? [];
            $updatedPreferences = array_merge($existingPreferences, [
                'preferred_barber_id' => isset($validated['preferred_barber_id']) ? (int) $validated['preferred_barber_id'] : null,
                'preferred_service_id' => isset($validated['preferred_service_id']) ? (int) $validated['preferred_service_id'] : null,
                'notes' => $validated['notes'] ?? '',
            ]);

            $preference->preferences = $updatedPreferences;
            $preference->save();
        }, 3);

        return redirect()->route('customer.profile.show', $barbershop)->with('status', 'Tus preferencias se guardaron.');
    }

    private function customerFor(Request $request, Barbershop $barbershop): Customer
    {
        return Customer::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }
}
