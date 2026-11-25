@props(['status', 'label' => null])
<span data-status-badge {{ $attributes->merge(['class' => \App\Support\StatusStyle::classes($status)]) }}>{{ $label ?? $status }}</span>
