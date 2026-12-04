@props(['menu'])

@if ($menu->foto)
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($menu->foto) }}"
         alt="Foto {{ $menu->nama_menu }}" loading="lazy"
         {{ $attributes->class('rounded-xl bg-brand-ivory object-cover') }}>
@else
    <div aria-hidden="true" {{ $attributes->class('grid place-items-center rounded-xl bg-brand-ivory text-xs text-ui-muted') }}>Tanpa foto</div>
@endif
