@props(['code', 'logo' => null, 'name' => '', 'size' => 'h-11 w-11'])
@php $fallback = 'hsl('.(crc32((string) $code) % 360).', 55%, 45%)'; @endphp
<div {{ $attributes->merge(['class' => $size.' rounded-xl bg-white border border-[#A8C6E7]/50 flex items-center justify-center overflow-hidden shrink-0']) }}>
    @if($logo)
        <img src="{{ $logo }}" alt="Logo {{ $name }}" loading="lazy" class="max-h-full max-w-full object-contain p-1"
             onerror="this.replaceWith(Object.assign(document.createElement('span'), {textContent: '{{ $code }}', className: 'font-bold text-sm', style: 'color: {{ $fallback }}'}))">
    @else
        <span class="font-bold text-sm" style="color: {{ $fallback }}">{{ $code }}</span>
    @endif
</div>
