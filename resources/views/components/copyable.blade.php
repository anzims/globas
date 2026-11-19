@props([
    'value' => null,
    'label' => null,
])

@php
    $shown = $value !== null && trim((string) $value) !== '' ? (string) $value : '—';
    $accessibleLabel = trim(($label !== null && $label !== '' ? $label : 'Значение').' '.$shown).' — скопировать';
@endphp

{{--
    Реквизит, который копируется по клику. Без JavaScript остаётся обычным
    текстом: Alpine только добавляет обработчик к инлайновому span, поэтому
    вёрстка не меняется и экспорт в Word/PDF остаётся прежним.
--}}
<span
    role="button"
    tabindex="0"
    aria-label="{{ $accessibleLabel }}"
    x-data="{
        copied: false,
        copy() {
            const text = this.$refs.value.textContent.trim();
            const done = () => {
                this.copied = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.copied = false; }, 1500);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, done);
            } else {
                const field = document.createElement('textarea');
                field.value = text;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                try { document.execCommand('copy'); } catch (e) {}
                field.remove();
                done();
            }
        },
    }"
    x-on:click="copy()"
    x-on:keydown.enter.prevent="copy()"
    x-on:keydown.space.prevent="copy()"
    {{ $attributes->class([
        'relative inline cursor-pointer underline decoration-dotted decoration-black/30 underline-offset-2 hover:decoration-black/60',
    ]) }}
>
    <span x-ref="value">{{ $shown }}</span>
    {{-- Текст подписи появляется только из JS: в статическом HTML его нет,
         поэтому экспорт в Word/PDF не получает лишней строки. --}}
    <span
        role="status"
        x-show="copied"
        x-text="'скопировано'"
        style="display: none"
        class="pointer-events-none absolute -top-5 left-0 whitespace-nowrap rounded bg-gray-800 px-1 py-0.5 text-xs leading-none text-white"
    ></span>
</span>
