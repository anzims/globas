@props(['address'])

@php($url = $address->mapUrl())

@if ($url !== null)
    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" title="Открыть на Яндекс.Картах" aria-label="Открыть на Яндекс.Картах" {{ $attributes->class(['ml-1 inline-flex align-middle text-gray-400 hover:text-gray-600']) }}><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-3.5" aria-hidden="true"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z" /><circle cx="12" cy="10" r="2.5" /></svg></a>
@endif
