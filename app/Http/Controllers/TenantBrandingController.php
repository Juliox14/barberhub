<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\Membership;
use App\Support\BarbershopLocation;
use App\Support\BrandingBookingPreview;
use App\Support\TenantBranding;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

final class TenantBrandingController extends Controller
{
    public function edit(Request $request, Barbershop $barbershop, BrandingBookingPreview $preview): View
    {
        $this->authorizeOwner($request, $barbershop);

        return view('tenant.branding-edit', [
            'barbershop' => $barbershop,
            'branding' => TenantBranding::resolve($barbershop),
            'bookingPreview' => $preview->render($barbershop),
        ]);
    }

    public function locationPreview(Request $request, Barbershop $barbershop): JsonResponse
    {
        $this->authorizeOwner($request, $barbershop);
        BarbershopLocation::normalizeCountryCode($request);
        $validated = $request->validate(BarbershopLocation::rules());
        $fields = BarbershopLocation::submittedFields($request, $validated);
        BarbershopLocation::validateFinalCoordinatePair($fields, $barbershop);
        $draft = clone $barbershop;
        $draft->forceFill($fields);

        return response()->json([
            'html' => view('components.barbershop-location', ['barbershop' => $draft, 'preview' => true])->render(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request, Barbershop $barbershop): RedirectResponse
    {
        $this->authorizeOwner($request, $barbershop);
        BarbershopLocation::normalizeCountryCode($request);

        $validated = $request->validate(array_merge([
            'brand_primary_color' => [
                'required',
                'regex:/\A#[0-9A-Fa-f]{6}\z/',
                function (string $attribute, mixed $value, Closure $fail) use ($request, $barbershop): void {
                    $theme = $request->input('booking_theme', $barbershop->booking_theme ?? 'light');
                    if (! is_string($value) || preg_match('/\A#[0-9A-Fa-f]{6}\z/', $value) !== 1) {
                        return;
                    }

                    if (TenantBranding::primaryColorPassesContrast($value, is_string($theme) ? $theme : 'light')) {
                        return;
                    }

                    $fail('El color principal no tiene contraste suficiente para el modo seleccionado. Elige otro color para cumplir WCAG AA.');
                },
            ],
            'booking_theme' => ['sometimes', 'required', 'in:light,dark'],
            'booking_assignment_policy' => ['sometimes', 'required', 'in:lowest_price,least_daily_appointments,stable_order'],
            'brand_accent_color' => ['sometimes', 'nullable', 'regex:/\A#[0-9A-Fa-f]{6}\z/'],
            'brand_description' => ['nullable', 'string', 'max:1000'],
            'booking_heading' => ['sometimes', 'required', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
        ], BarbershopLocation::rules()), [
            'brand_primary_color.required' => 'El color principal es obligatorio.',
            'brand_primary_color.regex' => 'El color principal debe usar el formato #RRGGBB.',
            'booking_theme.in' => 'Selecciona el modo claro o el modo oscuro.',
            'booking_assignment_policy.in' => 'Selecciona una política de asignación válida.',
            'brand_accent_color.regex' => 'El color de acento debe usar el formato #RRGGBB.',
            'brand_description.max' => 'La descripción no puede superar los 1000 caracteres.',
            'booking_heading.max' => 'El título no puede superar los 120 caracteres.',
            'logo' => 'El logo debe ser una imagen PNG, JPEG o WebP válida de máximo 2 MB y 4096 × 4096 px.',
            'cover' => 'La portada debe ser una imagen PNG, JPEG o WebP válida de máximo 5 MB y 4096 × 4096 px.',
        ]);

        $disk = Storage::disk('local');
        $locationFields = BarbershopLocation::submittedFields($request, $validated);
        BarbershopLocation::validateFinalCoordinatePair($locationFields, $barbershop);
        $newPaths = [];
        $oldPaths = [
            'logo' => $barbershop->brand_logo_path,
            'cover' => $barbershop->brand_cover_path,
        ];

        try {
            foreach (['logo', 'cover'] as $asset) {
                if (! isset($validated[$asset])) {
                    continue;
                }

                $storedPath = $validated[$asset]->store('tenant-branding/'.$barbershop->id, 'local');

                if (! is_string($storedPath)) {
                    throw new RuntimeException('No se pudo almacenar el archivo de marca.');
                }

                $newPaths[$asset] = $storedPath;
            }

            $brandingFields = [
                'brand_primary_color' => strtoupper($validated['brand_primary_color']),
                'brand_description' => $validated['brand_description'] ?? null,
                'brand_logo_path' => $newPaths['logo'] ?? $barbershop->brand_logo_path,
                'brand_cover_path' => $newPaths['cover'] ?? $barbershop->brand_cover_path,
                ...$locationFields,
            ];
            if (array_key_exists('brand_accent_color', $validated)) {
                $brandingFields['brand_accent_color'] = $validated['brand_accent_color'] === null
                    ? null
                    : strtoupper($validated['brand_accent_color']);
            }
            if (array_key_exists('booking_heading', $validated)) {
                $brandingFields['booking_heading'] = $validated['booking_heading'];
            }
            if (array_key_exists('booking_theme', $validated)) {
                $brandingFields['booking_theme'] = $validated['booking_theme'];
            }
            if (array_key_exists('booking_assignment_policy', $validated)) {
                $brandingFields['booking_assignment_policy'] = $validated['booking_assignment_policy'];
            }

            $barbershop->update($brandingFields);
        } catch (Throwable $exception) {
            foreach ($newPaths as $newPath) {
                $disk->delete($newPath);
            }

            throw $exception;
        }

        $ownedPrefix = 'tenant-branding/'.$barbershop->id.'/';
        $retainedPaths = array_filter([
            $barbershop->brand_logo_path,
            $barbershop->brand_cover_path,
        ]);

        foreach ($oldPaths as $asset => $oldPath) {
            if (isset($newPaths[$asset])
                && is_string($oldPath)
                && str_starts_with($oldPath, $ownedPrefix)
                && ! in_array($oldPath, $retainedPaths, true)) {
                $disk->delete($oldPath);
            }
        }

        return redirect()
            ->route('tenant.branding.edit', $barbershop)
            ->with('status', 'La identidad de tu barbería se actualizó correctamente.');
    }

    public function asset(Barbershop $barbershop, string $kind): Response
    {
        abort_unless($barbershop->status === Barbershop::STATUS_ACTIVE, 404);

        $path = match ($kind) {
            'logo' => $barbershop->brand_logo_path,
            'cover' => $barbershop->brand_cover_path,
            default => null,
        };

        abort_unless(is_string($path) && str_starts_with($path, 'tenant-branding/'.$barbershop->id.'/'), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $contents = $disk->get($path);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };

        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="brand-'.$kind.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function authorizeOwner(Request $request, Barbershop $barbershop): void
    {
        $user = $request->user();
        abort_unless($user !== null && ! $user->is_platform_admin, 403);

        $isActiveOwner = $user->memberships()
            ->where('barbershop_id', $barbershop->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->where('role', Membership::ROLE_OWNER)
            ->exists();

        abort_unless($isActiveOwner, 403);
    }
}
