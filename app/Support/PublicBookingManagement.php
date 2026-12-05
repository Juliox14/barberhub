<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Barbershop;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

final class PublicBookingManagement
{
    public static function isAvailable(Barbershop $barbershop, ModuleContainment $containment): bool
    {
        return $barbershop->status === Barbershop::STATUS_ACTIVE
            && ! $containment->isSuspended($barbershop, 'appointments');
    }

    public static function isManageable(Barbershop $barbershop, Appointment $appointment, bool $managementAvailable): bool
    {
        if (! $managementAvailable
            || $appointment->barbershop_id !== $barbershop->id
            || $appointment->status !== Appointment::STATUS_SCHEDULED) {
            return false;
        }

        $startsAt = Carbon::parse($appointment->getRawOriginal('starts_at'), 'UTC')->shiftTimezone($barbershop->timezone);

        return $startsAt->greaterThanOrEqualTo(now($barbershop->timezone)->addHours(12));
    }

    public static function url(Barbershop $barbershop, Appointment $appointment): string
    {
        return URL::signedRoute('public.booking.management', [
            'barbershop' => $barbershop,
            'appointment' => $appointment,
        ]);
    }
}
