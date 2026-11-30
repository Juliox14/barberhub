@props(['disabled' => false, 'tone' => 'dark'])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-barvelio-border rounded-md shadow-sm '.($tone === 'light' ? 'bg-barvelio-ivory text-barvelio-dark placeholder:text-barvelio-border focus:border-barvelio-border focus:ring-barvelio-border [color-scheme:light]' : 'bg-barvelio-dark text-barvelio-ivory placeholder:text-barvelio-subtle focus:border-barvelio-gold focus:ring-barvelio-gold')]) }}>
