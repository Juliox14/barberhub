<x-account-security-layout title="Autenticación en dos pasos">
    <div class="mx-auto max-w-7xl space-y-6">
        <header>
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">Autenticación en dos pasos</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-barvelio-muted">{{ $required ? 'Esta medida es obligatoria para tu tipo de cuenta.' : 'Puedes activar esta protección opcionalmente.' }}</p>
            <p class="mt-3 text-sm font-medium text-barvelio-muted">Estado: <span class="text-amber-200">{{ $enabled ? 'Activada' : ($pending ? 'Pendiente de confirmación' : 'Desactivada') }}</span></p>
        </header>

        @if (isset($qrCode, $manualSecret))
            <section class="space-y-5 rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6" aria-label="Configuración de la aplicación autenticadora">
                <div>
                    <h2 class="text-lg font-bold text-barvelio-ivory">Vincula tu aplicación autenticadora</h2>
                    <p class="mt-2 text-sm leading-6 text-barvelio-muted">Escanea este código con tu aplicación autenticadora o introduce la clave manualmente.</p>
                </div>
                <div class="w-fit max-w-full overflow-x-auto rounded-md bg-white p-3">{!! $qrCode !!}</div>
                <p class="max-w-3xl break-words text-sm leading-6 text-barvelio-muted">Clave manual: <code class="select-all break-all rounded bg-barvelio-dark px-2 py-1 text-barvelio-gold-soft">{{ $manualSecret }}</code></p>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="max-w-2xl space-y-4">
                    @csrf
                    <div>
                        <label for="code" class="mb-1 block text-sm font-medium text-barvelio-muted">Código de seis dígitos</label>
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="6" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                        <x-input-error :messages="$errors->get('code')" class="mt-2 !text-rose-300" />
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Confirmar activación</button>
                </form>
            </section>
        @elseif (! $enabled)
            <section class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
                <h2 class="text-lg font-bold text-barvelio-ivory">Activa la protección</h2>
                <form method="POST" action="{{ route('two-factor.begin') }}" class="mt-5 max-w-2xl space-y-4">
                    @csrf
                    <div>
                        <label for="current_password" class="mb-1 block text-sm font-medium text-barvelio-muted">Contraseña actual</label>
                        <x-password-field id="current_password">
                            <input id="current_password" name="current_password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" autocomplete="current-password" required class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                        </x-password-field>
                        <x-input-error :messages="$errors->get('current_password')" class="mt-2 !text-rose-300" />
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Iniciar configuración</button>
                </form>
            </section>
        @else
            <section class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
                <h2 class="text-lg font-bold text-barvelio-ivory">Generar nuevos códigos de recuperación</h2>
                <p class="mt-2 text-sm leading-6 text-barvelio-muted">Los códigos anteriores dejarán de funcionar.</p>
                <form method="POST" action="{{ route('two-factor.recovery') }}" class="mt-5 max-w-2xl space-y-4">
                    @csrf
                    <div>
                        <label for="recovery_current_password" class="mb-1 block text-sm font-medium text-barvelio-muted">Contraseña actual</label>
                        <x-password-field id="recovery_current_password">
                            <input id="recovery_current_password" name="current_password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" autocomplete="current-password" required class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                        </x-password-field>
                    </div>
                    <div>
                        <label for="recovery_code" class="mb-1 block text-sm font-medium text-barvelio-muted">Código de autenticación</label>
                        <input id="recovery_code" name="code" type="text" autocomplete="one-time-code" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                    </div>
                    <div>
                        <label for="rotate_recovery_code" class="mb-1 block text-sm font-medium text-barvelio-muted">O un código de recuperación</label>
                        <input id="rotate_recovery_code" name="recovery_code" autocomplete="off" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Regenerar códigos</button>
                </form>
            </section>

            @if (! $required)
                <section class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-barvelio-ivory">Desactivar autenticación en dos pasos</h2>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-5 max-w-2xl space-y-4">
                        @csrf
                        @method('DELETE')
                        <div>
                            <label for="disable_current_password" class="mb-1 block text-sm font-medium text-barvelio-muted">Contraseña actual</label>
                            <x-password-field id="disable_current_password">
                                <input id="disable_current_password" name="current_password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" autocomplete="current-password" required class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                            </x-password-field>
                        </div>
                        <div>
                            <label for="disable_code" class="mb-1 block text-sm font-medium text-barvelio-muted">Código de autenticación o recuperación</label>
                            <input id="disable_code" name="code" type="text" autocomplete="one-time-code" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                        </div>
                        <div>
                            <label for="disable_recovery_code" class="mb-1 block text-sm font-medium text-barvelio-muted">O un código de recuperación</label>
                            <input id="disable_recovery_code" name="recovery_code" autocomplete="off" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                        </div>
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-rose-500/40 px-4 py-2.5 text-sm font-bold text-rose-200 transition hover:border-rose-300 hover:bg-rose-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300">Desactivar</button>
                    </form>
                </section>
            @endif
        @endif
    </div>
</x-account-security-layout>
