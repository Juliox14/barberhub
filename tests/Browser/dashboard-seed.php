<?php

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';

$state = getenv('BARVEL_BROWSER_STATE_DIR');
if (getenv('APP_ENV') !== 'testing' || ! is_string($state) || ! is_file($state.'/browser-test-state') || getenv('DB_DATABASE') !== $state.'/database.sqlite') {
    throw new RuntimeException('Dashboard fixtures require an isolated browser-test database.');
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (in_array('--seed', $argv ?? [], true)) {
    $barbershop = Barbershop::query()->where('slug', 'weekly-browser-test')->firstOrFail();
    $service = Service::query()->firstOrCreate(
        ['barbershop_id' => $barbershop->id, 'name' => 'Dashboard test service'],
        ['description' => null, 'price' => '45.00', 'duration_minutes' => 30, 'active' => true],
    );
    $owner = User::query()->where('email', 'weekly@example.test')->firstOrFail();
    $ownerBarber = Barber::query()->firstOrCreate(
        ['barbershop_id' => $barbershop->id, 'user_id' => $owner->id],
        ['display_name' => 'Owner barber profile', 'active' => true],
    );
    $ownerBarber->services()->syncWithoutDetaching([$service->id]);

    $barberUser = User::query()->firstOrCreate(
        ['email' => 'dashboard.barber@example.test'],
        ['name' => 'Browser dashboard barber', 'email_verified_at' => now(), 'password' => Hash::make('Browser-test-password!42')],
    );
    Membership::query()->firstOrCreate(
        ['user_id' => $barberUser->id, 'barbershop_id' => $barbershop->id],
        ['role' => Membership::ROLE_BARBER, 'status' => Membership::STATUS_ACTIVE],
    );
    $barber = Barber::query()->firstOrCreate(
        ['barbershop_id' => $barbershop->id, 'user_id' => $barberUser->id],
        ['display_name' => 'Browser dashboard barber', 'active' => true],
    );
    $barber->services()->syncWithoutDetaching([$service->id]);

    foreach ([[$ownerBarber, 'Owner next customer'], [$barber, 'Personal next customer']] as [$assignedBarber, $customerName]) {
        $customer = Customer::query()->firstOrCreate(
            ['barbershop_id' => $barbershop->id, 'name' => $customerName],
        );
        Appointment::query()->firstOrCreate(
            [
                'barbershop_id' => $barbershop->id,
                'barber_id' => $assignedBarber->id,
                'starts_at' => now($barbershop->timezone)->addHours(2)->startOfHour()->format('Y-m-d H:i:s'),
            ],
            [
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'ends_at' => now($barbershop->timezone)->addHours(2)->startOfHour()->addMinutes(30)->format('Y-m-d H:i:s'),
                'status' => Appointment::STATUS_SCHEDULED,
                'price' => '45.00',
            ],
        );
    }

    echo 'Isolated role-dashboard browser fixtures ready.'.PHP_EOL;
}
