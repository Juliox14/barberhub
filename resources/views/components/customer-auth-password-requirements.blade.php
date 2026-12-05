<div class="bh-auth-password-requirements" data-password-requirements data-tone="dark">
    <ul aria-label="Requisitos de la contraseña">
        @foreach (['length' => '12+ caracteres', 'uppercase' => 'Mayúscula', 'lowercase' => 'Minúscula', 'number' => 'Número', 'symbol' => 'Símbolo'] as $key => $label)
            <li data-password-requirement="{{ $key }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <span>{{ $label }}</span>
                <span class="sr-only" data-requirement-state>Pendiente</span>
            </li>
        @endforeach
    </ul>
</div>
