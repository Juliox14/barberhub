<?php

namespace App\Support;

use App\Models\Service;
use Illuminate\Support\Collection;

final class PublicBookingServiceGroups
{
    /**
     * @param  Collection<int, Service>  $services
     * @return list<array{category_id: int|null, name: string, services: Collection<int, Service>}>
     */
    public function group(Collection $services): array
    {
        $groups = [];

        foreach ($services as $service) {
            $categoryId = $service->service_category_id;
            $key = $categoryId === null ? 'uncategorized' : (string) $categoryId;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'category_id' => $categoryId,
                    'sort_order' => $service->category?->sort_order,
                    'name' => $service->category?->name ?? 'Otros servicios',
                    'services' => collect(),
                ];
            }

            $groups[$key]['services']->push($service);
        }

        $groups = array_values($groups);
        usort($groups, static function (array $left, array $right): int {
            if ($left['category_id'] === null || $right['category_id'] === null) {
                return $left['category_id'] === $right['category_id'] ? 0 : ($left['category_id'] === null ? 1 : -1);
            }

            return [$left['sort_order'], $left['category_id']] <=> [$right['sort_order'], $right['category_id']];
        });

        return array_map(static function (array $group): array {
            $group['services'] = $group['services']->sortBy([
                ['name', 'asc'],
                ['id', 'asc'],
            ])->values();
            unset($group['sort_order']);

            return $group;
        }, $groups);
    }
}
