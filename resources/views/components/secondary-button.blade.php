<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-barvelio-surface border border-barvelio-border rounded-md font-semibold text-xs text-barvelio-ivory uppercase tracking-widest shadow-sm hover:bg-barvelio-surface-muted focus:outline-none focus:ring-2 focus:ring-barvelio-gold focus:ring-offset-2 focus:ring-offset-barvelio-dark disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
