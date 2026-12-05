<?php

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberAvailability;
use App\Models\Barbershop;
use App\Models\BusinessHour;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Notifications\CustomerAccountEmailCode;
use App\Notifications\GuestBookingEmailCode;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';

$state = getenv('BARVEL_BROWSER_STATE_DIR');
if (getenv('APP_ENV') !== 'testing' || ! is_string($state) || ! is_file($state.'/browser-test-state') || getenv('DB_DATABASE') !== $state.'/database.sqlite') {
    throw new RuntimeException('Browser fixtures require an isolated test database.');
}

if (PHP_SAPI === 'cli-server') {
    $asset = realpath(__DIR__.'/../../public'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($asset !== false && str_starts_with($asset, realpath(__DIR__.'/../../public').DIRECTORY_SEPARATOR) && is_file($asset)) {
        return false;
    }
}

$app = require __DIR__.'/../../bootstrap/app.php';
if (getenv('BARVEL_BROWSER_AUTH_MODALS') === '1') {
    $app->useStoragePath($state.'/storage');
}
$app->make(Kernel::class)->bootstrap();
$dashboardClock = $state.'/dashboard-clock';
if (in_array('--seed', $argv ?? [], true) && is_file($dashboardClock)) {
    unlink($dashboardClock);
}
if (is_file($dashboardClock)) {
    $testNow = trim(file_get_contents($dashboardClock));
    Carbon\Carbon::setTestNow($testNow);
    CarbonImmutable::setTestNow($testNow);
}
$app->make(Vite::class)->useHotFile($state.'/hot');
config(['view.compiled' => $state.'/views']);
if (getenv('BARVEL_BROWSER_AUTH_MODALS') === '1') {
    Event::listen(NotificationSent::class, function ($event) use ($state): void {
        if ($event->notification instanceof CustomerAccountEmailCode
            || $event->notification instanceof GuestBookingEmailCode) {
            file_put_contents($state.'/booking-auth-mail.json', json_encode(['code' => $event->notification->code]));
        }
    });
}

if (in_array('--seed', $argv ?? [], true)) {
    $exitCode = Artisan::call('migrate:fresh', ['--force' => true]);
    if ($exitCode !== 0) {
        throw new RuntimeException(Artisan::output());
    }
    $owner = User::factory()->create(['name' => 'Browser test owner', 'email' => 'weekly@example.test', 'password' => Hash::make('Browser-test-password!42')]);
    $shop = Barbershop::factory()->create(['name' => 'Browser test shop', 'slug' => 'weekly-browser-test']);
    Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
    if (in_array('--booking-auth', $argv ?? [], true)) {
        $shop->update(['brand_primary_color' => '#243C84']);
        User::factory()->create(['name' => 'Cliente de prueba', 'email' => 'booking-client@example.test', 'password' => Hash::make('Browser-test-password!42')]);
    }
    foreach (range(1, 6) as $weekday) {
        BusinessHour::factory()->for($shop)->create(['weekday' => $weekday, 'opens_at' => $weekday === 6 ? '10:00' : '09:00', 'closes_at' => $weekday === 6 ? '16:00' : '18:00']);
    }
    BusinessHour::factory()->for($shop)->closed()->create(['weekday' => 0]);
    $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);
    foreach (['First test barber', 'Second test barber'] as $name) {
        $barber = Barber::factory()->for($shop)->create(['display_name' => $name]);
        $barber->services()->syncWithoutDetaching([$service->id]);
        if (in_array('--booking-personalization', $argv ?? [], true) && $name === 'Second test barber') {
            $secondBarberService = Service::factory()->for($shop)->create(['name' => 'Second barber only service', 'price' => 85, 'duration_minutes' => 45]);
            $barber->services()->syncWithoutDetaching([$secondBarberService->id]);
        }
        if ($name === 'First test barber') {
            BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '18:00']);
            BarberAvailability::factory()->for($barber)->create(['weekday' => 2, 'active' => false]);
            $start = now()->next('Monday')->setTime(9, 0);
            Appointment::factory()->for($shop)->for($barber)->for($service)->create(['starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => Appointment::STATUS_SCHEDULED]);
        }
    }
    Barber::factory()->for($shop)->create(['display_name' => 'Inactive test barber', 'active' => false]);
    echo 'Isolated weekly browser fixtures ready.'.PHP_EOL;
    exit;
}

$app->handleRequest(Request::capture());
