<x-guest-layout>
    @if ($existingAccount)
        <header class="mb-8">
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Confirmar vinculación</h1>
            <p class="mt-2 text-sm leading-6 text-barvelio-muted">La barbería {{ $invitation->barbershop->name }} quiere vincular la ficha de cliente de {{ $invitation->customer->name }} con tu cuenta.</p>
        </header>

        <div class="space-y-4 rounded-xl border border-barvelio-border bg-barvelio-dark p-5">
            <p class="text-sm leading-6 text-barvelio-muted">Al confirmar, tu cuenta tendrá acceso a esta ficha y se conservarán las citas que ya están asociadas. Esta acción no combinará fichas de otras barberías.</p>
            <p class="text-sm text-barvelio-muted">Invitación dirigida a <span class="font-semibold text-barvelio-ivory">{{ $invitation->email }}</span>. Vence el {{ $invitation->expires_at->format('d/m/Y H:i') }}.</p>
        </div>

        <form method="POST" action="{{ route('customer-invitations.accept', $token) }}" class="mt-6">
            @csrf
            <button type="submit" class="flex min-h-12 w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
                Confirmar vinculación
            </button>
        </form>
    @else
        <header class="mb-8">
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Completa tu cuenta</h1>
            <p class="mt-2 text-sm leading-6 text-barvelio-muted">{{ $invitation->barbershop->name }} te invita a guardar tus datos y vincularlos con tu historial de cliente.</p>
        </header>

        <div class="mb-6 rounded-xl border border-barvelio-border bg-barvelio-dark p-5">
            <p class="text-sm leading-6 text-barvelio-muted">Tus citas existentes se conservarán. Revisa o actualiza tu nombre y teléfono antes de crear la cuenta.</p>
            <p class="mt-3 text-sm text-barvelio-muted">Correo de la invitación <span class="ml-1 font-semibold text-barvelio-ivory">{{ $invitation->email }}</span></p>
            <p class="mt-1 text-xs text-barvelio-muted">Este correo no se puede cambiar desde el enlace. La invitación vence el {{ $invitation->expires_at->format('d/m/Y H:i') }}.</p>
        </div>

        <form method="POST" action="{{ route('customer-invitations.register', $token) }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-barvelio-ivory">Nombre completo</label>
                <input id="name" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="text" name="name" value="{{ old('name', $invitation->customer->name) }}" required autocomplete="name" />
                @error('name')
                    <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-semibold text-barvelio-ivory">Teléfono</label>
                <input id="phone" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="tel" name="phone" value="{{ old('phone', $invitation->customer->phone) }}" autocomplete="tel" />
                @error('phone')
                    <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-barvelio-ivory">Contraseña</label>
                <x-password-field id="password" class="mt-2">
                    <input id="password" class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark pl-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25 pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password" required autocomplete="new-password" />
                </x-password-field>
                <x-password-requirements />
                @error('password')
                    <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-barvelio-ivory">Confirmar contraseña</label>
                <x-password-field id="password_confirmation" class="mt-2">
                    <input id="password_confirmation" class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark pl-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25 pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
                </x-password-field>
            </div>

            <button type="submit" class="flex min-h-12 w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
                Crear cuenta y vincular
            </button>
        </form>
    @endif
</x-guest-layout>
