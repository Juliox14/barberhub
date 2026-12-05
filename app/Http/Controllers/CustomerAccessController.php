<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CustomerAccessController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($user->customers()->exists(), 404);

        return response()->view('customer-auth.no-membership')->header('Cache-Control', 'no-store, private');
    }

    public function selector(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $customers = $user->customers()->with('barbershop')->get()
            ->filter(fn ($customer): bool => $customer->barbershop !== null)
            ->sortBy(fn ($customer): string => $customer->barbershop->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        abort_unless($customers->count() > 1, 404);

        return response()->view('customer-auth.selector', ['customers' => $customers])
            ->header('Cache-Control', 'no-store, private');
    }
}
