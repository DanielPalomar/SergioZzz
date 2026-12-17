@props(['text'])

<button
    type="button"
    class="tg-info-tip"
    data-bs-toggle="tooltip"
    data-bs-placement="top"
    data-bs-title="{{ $text }}"
    title="{{ $text }}"
    aria-label="{{ $text }}"
>i</button>
