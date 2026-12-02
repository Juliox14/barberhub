@props(['barberIndex', 'dayIndex', 'barberName', 'dayLabel'])
@php($cell = "barbers[{$barberIndex}].days[{$dayIndex}]")
<button
    type="button"
    class="weekly-cell"
    :class="{ 'weekly-cell--available': {{ $cell }}.status === 'available', 'weekly-cell--off': {{ $cell }}.status === 'off', 'weekly-cell--pending': {{ $cell }}.status === 'pending', 'weekly-cell--changed': isChanged({{ $cell }}) }"
    :aria-label="@js($barberName.' · '.$dayLabel.': ') + label({{ $cell }}) + (isChanged({{ $cell }}) ? ', sin guardar' : '')"
    :disabled="saving || stale"
    data-slide-over-trigger
    x-on:click="openEditor({{ $cell }}.barber_id, {{ $cell }}.weekday); $dispatch('form-slide-over-open', { id: 'availability-editor' })"
>
    <span x-cloak x-show="isChanged({{ $cell }})" class="weekly-cell-change" aria-hidden="true"></span>
    <template x-if="{{ $cell }}.status === 'available'">
        <span class="weekly-cell-hours"><span x-text="{{ $cell }}.starts_at"></span><span class="weekly-cell-separator" aria-hidden="true">—</span><span x-text="{{ $cell }}.ends_at"></span></span>
    </template>
    <span x-show="{{ $cell }}.status !== 'available'" x-text="label({{ $cell }})"></span>
    <span x-cloak x-show="{{ $cell }}.status === 'available' && !valid({{ $cell }})" class="text-xs">Revisar horario</span>
</button>
