<x-guest-layout>
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">El registro comienza en una barbería</h1>
        <p class="mt-3 text-sm leading-6 text-barvelio-muted">Las cuentas de cliente son globales y se crean desde la página de la barbería a la que quieres unirte. Así verificamos tu correo antes de vincular cualquier historial.</p>
    </header>

    <div class="rounded-xl border border-barvelio-border bg-barvelio-dark p-4 text-sm leading-6 text-barvelio-muted">
        <p>Abre la página de una barbería y elige «Únete a [barbería]» para continuar.</p>
        <p class="mt-2">¿Ya tienes cuenta? Inicia sesión desde la página de la barbería para acceder a tu perfil.</p>
    </div>

    <p class="mt-7 text-center text-sm text-barvelio-muted"><a class="font-semibold text-barvelio-gold-soft underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('login') }}">Ir al acceso del equipo</a></p>
</x-guest-layout>
