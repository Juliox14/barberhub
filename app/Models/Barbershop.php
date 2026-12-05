<?php

namespace App\Models;

use Database\Factories\BarbershopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'status',
    'timezone',
    'brand_primary_color',
    'brand_accent_color',
    'brand_description',
    'booking_heading',
    'booking_theme',
    'brand_logo_path',
    'brand_cover_path',
    'country_code',
    'region',
    'city',
    'street_address',
    'latitude',
    'longitude',
    'google_maps_embed_url',
    'barbers_can_edit_service_prices',
    'booking_assignment_policy',
])]
class Barbershop extends Model
{
    /** @use HasFactory<BarbershopFactory> */
    use HasFactory;

    protected $attributes = [
        'barbers_can_edit_service_prices' => false,
        'booking_heading' => 'Tu próxima cita, a tu manera.',
        'booking_theme' => 'light',
        'booking_assignment_policy' => 'lowest_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'barbers_can_edit_service_prices' => 'boolean',
        ];
    }

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function serviceCategories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class);
    }

    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}
