<?php

namespace App\Support;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final class ServicePriceResolver
{
    public function resolve(Barbershop $barbershop, Barber $barber, Service $service): string
    {
        $this->validateBarberShop($barbershop, $barber);
        $this->validateServiceShop($barbershop, $service);
        $assignedService = $barber->services()->whereKey($service->id)->first();

        if ($assignedService === null) {
            $this->throwServiceNotAssigned();
        }

        return $this->effectivePrice($barbershop, $assignedService);
    }

    /**
     * @param  Collection<int, Service>  $services
     * @return array<int, string>
     */
    public function resolveMany(Barbershop $barbershop, Barber $barber, Collection $services): array
    {
        $this->validateBarberShop($barbershop, $barber);

        foreach ($services as $service) {
            $this->validateServiceShop($barbershop, $service);
        }

        if ($services->isEmpty()) {
            return [];
        }

        $assignedServices = $barber->services()
            ->whereKey($services->modelKeys())
            ->get()
            ->keyBy('id');
        $prices = [];

        foreach ($services as $service) {
            $assignedService = $assignedServices->get($service->id);

            if ($assignedService === null) {
                $this->throwServiceNotAssigned();
            }

            $prices[$service->id] = $this->effectivePrice($barbershop, $assignedService);
        }

        return $prices;
    }

    private function validateBarberShop(Barbershop $barbershop, Barber $barber): void
    {
        if ($barber->barbershop_id !== $barbershop->id) {
            throw ValidationException::withMessages([
                'barber' => ['Selecciona un barbero activo de esta barbería.'],
            ]);
        }
    }

    private function validateServiceShop(Barbershop $barbershop, Service $service): void
    {
        if ($service->barbershop_id !== $barbershop->id) {
            throw ValidationException::withMessages([
                'service' => ['Selecciona un servicio activo de esta barbería.'],
            ]);
        }
    }

    private function throwServiceNotAssigned(): never
    {
        throw ValidationException::withMessages([
            'service' => ['El barbero seleccionado no ofrece este servicio.'],
        ]);
    }

    private function effectivePrice(Barbershop $barbershop, Service $assignedService): string
    {
        $price = $barbershop->barbers_can_edit_service_prices && $assignedService->pivot->price_override !== null
            ? $assignedService->pivot->price_override
            : $assignedService->price;

        return number_format((float) $price, 2, '.', '');
    }
}
