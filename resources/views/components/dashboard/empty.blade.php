@props(['icon', 'title', 'description', 'actionUrl' => null, 'actionLabel' => null])

<div {{ $attributes->class(['flex flex-col items-center justify-center gap-2 px-4 py-5 text-center']) }}>
    <span class="mb-1 flex h-12 w-12 items-center justify-center rounded-xl bg-barvelio-surface-muted text-barvelio-gold-soft" aria-hidden="true">
        <x-ui.icon :name="$icon" class="h-8 w-8" />
    </span>
    <h3 class="text-sm font-semibold text-barvelio-ivory">{{ $title }}</h3>
    <p class="max-w-xl text-sm leading-5 text-barvelio-muted">{{ $description }}</p>
    @if ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="mt-1 inline-flex min-h-11 items-center rounded-lg border border-barvelio-border px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">{{ $actionLabel }}</a>
    @endif
</div>
