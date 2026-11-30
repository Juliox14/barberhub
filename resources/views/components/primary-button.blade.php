<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-barvelio-gold border border-barvelio-gold rounded-md font-semibold text-xs text-barvelio-dark uppercase tracking-widest hover:bg-barvelio-gold-soft focus:bg-barvelio-gold-soft active:bg-barvelio-gold-dark focus:outline-none focus:ring-2 focus:ring-barvelio-gold focus:ring-offset-2 focus:ring-offset-barvelio-surface transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
