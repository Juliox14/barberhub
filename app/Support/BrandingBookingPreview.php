<?php

namespace App\Support;

use App\Models\Barber;
use App\Models\Barbershop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\ViewErrorBag;

final class BrandingBookingPreview
{
    public function __construct(
        private PublicBookingServiceGroups $serviceGroups,
        private ServicePriceResolver $priceResolver,
    ) {}

    public function render(Barbershop $barbershop): string
    {
        $barbers = $barbershop->barbers()
            ->where('active', true)
            ->orderBy('display_name')
            ->get();
        /** @var Barber|null $selectedBarber */
        $selectedBarber = null;
        $services = $selectedBarber === null
            ? new Collection
            : $barbershop->services()
                ->where('active', true)
                ->whereHas('barbers', fn ($query) => $query->whereKey($selectedBarber->id))
                ->with('category')
                ->orderBy('name')
                ->orderBy('id')
                ->get();

        if ($selectedBarber !== null) {
            $prices = $this->priceResolver->resolveMany($barbershop, $selectedBarber, $services);

            foreach ($services as $service) {
                $service->effective_price = $prices[$service->id];
            }
        }

        $today = CarbonImmutable::today($barbershop->timezone);

        return view('public.booking', [
            'barbershop' => $barbershop,
            'branding' => TenantBranding::resolve($barbershop),
            'services' => $services,
            'serviceGroups' => $this->serviceGroups->group($services),
            'barbers' => $barbers,
            'service' => null,
            'barberId' => $selectedBarber?->id,
            'date' => $today->format('Y-m-d'),
            'today' => $today->format('Y-m-d'),
            'lastDate' => $today->addDays(90)->format('Y-m-d'),
            'slots' => [],
            'verifiedAccount' => false,
            'preview' => true,
            'errors' => new ViewErrorBag,
        ])->render();
    }
}
