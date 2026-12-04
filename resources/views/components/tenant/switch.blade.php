@props(['url', 'field', 'checked', 'label', 'on', 'off', 'onValue' => true, 'offValue' => false])

<div data-tenant-switch data-url="{{ $url }}" data-field="{{ $field }}"
     data-on-value="{{ json_encode($onValue) }}" data-off-value="{{ json_encode($offValue) }}"
     data-on-label="{{ $on }}" data-off-label="{{ $off }}" data-csrf="{{ csrf_token() }}">
    <label class="inline-flex min-h-11 cursor-pointer items-center gap-3">
        <input type="checkbox" role="switch" aria-label="{{ $label }}" @checked($checked) disabled
               class="peer sr-only">
        <span aria-hidden="true"
              class="relative h-6 w-11 shrink-0 rounded-full bg-ui-muted after:absolute after:left-1 after:top-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-brand-forest peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-forest peer-focus-visible:ring-offset-2 peer-disabled:opacity-50"></span>
        <span data-switch-label class="text-sm font-semibold">{{ $checked ? $on : $off }}</span>
    </label>
    <p data-switch-feedback role="status" class="text-sm empty:hidden"></p>
</div>
