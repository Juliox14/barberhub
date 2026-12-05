<?php

namespace App\Support;

use App\Models\Barber;
use App\Models\Barbershop;
use Carbon\CarbonImmutable;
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
        $services = $barbershop->services()
            ->where('active', true)
            ->whereHas('barbers', fn ($query) => $query->where('barbershop_id', $barbershop->id)->where('active', true))
            ->with('category')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        foreach ($services as $service) {
            $prices = $barbers->filter(fn (Barber $barber): bool => $barber->services()->whereKey($service->id)->exists())
                ->map(fn (Barber $barber): string => $this->priceResolver->resolve($barbershop, $barber, $service));
            $service->effective_price = $prices->sort(fn (string $left, string $right): int => (float) $left <=> (float) $right)->first();
            $service->price_from = $service->effective_price;
        }

        $today = CarbonImmutable::today($barbershop->timezone);

        return view('public.booking', [
            'barbershop' => $barbershop,
            'branding' => TenantBranding::resolve($barbershop),
            'services' => $services,
            'serviceGroups' => $this->serviceGroups->group($services),
            'barbers' => $barbers,
            'service' => null,
            'barberId' => 'any',
            'anyBarber' => true,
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
