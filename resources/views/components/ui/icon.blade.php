@props(['name', 'label' => null, 'size' => 20])

@php
    $icons = config('dashboard-icons.icons', []);
    $path = $icons[$name] ?? throw new InvalidArgumentException('Unknown dashboard icon: '.$name);
    $sizeClass = match ((int) $size) {
        16 => 'h-4 w-4',
        24 => 'h-6 w-6',
        32 => 'h-8 w-8',
        40 => 'h-10 w-10',
        default => 'h-5 w-5',
    };
    $hasCustomSize = preg_match('/(?:^|\s)(?:[a-z]+:)*(?:h|w|size)-/', (string) $attributes->get('class', '')) === 1;
@endphp

<span
    {{ $attributes->except(['style', 'role', 'aria-label', 'aria-hidden'])->class(['inline-block shrink-0 bg-current', $sizeClass => ! $hasCustomSize]) }}
    data-icon="{{ $name }}"
    style="mask-image: url('{{ asset($path) }}'); -webkit-mask-image: url('{{ asset($path) }}'); mask-size: contain; mask-repeat: no-repeat; mask-position: center;"
    @if ($label)
        role="img" aria-label="{{ $label }}"
    @else
        aria-hidden="true"
    @endif
></span>
