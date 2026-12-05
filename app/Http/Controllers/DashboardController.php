<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CustomerDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $destination = CustomerDestination::forUser($user);

        abort_if($destination === null, 403, 'No hay un destino disponible para esta cuenta.');

        return redirect()->route($destination['route'], $destination['parameters']);
    }
}
