@extends('layouts.tenant')

@section('title', 'Kelola Menu')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Kelola Menu</h1>
        <a href="{{ route('tenant.menu.create') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-forest-hover">Tambah Menu</a>
    </div>

    @forelse ($menus as $menu)
        <article class="grid gap-4 rounded-2xl border border-ui-border bg-white p-4 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,auto)_auto] sm:items-center">
            <div class="flex min-w-0 items-start gap-3">
                <x-tenant.menu-photo :menu="$menu" class="size-16 shrink-0" />
                <div class="min-w-0 wrap-break-word">
                    <h2 class="font-bold">{{ $menu->nama_menu }}</h2>
                    @if ($menu->kategori)
                        <p class="text-sm text-ui-muted">{{ $menu->kategori }}</p>
                    @endif
                    <p class="text-sm">Rp {{ number_format((float) $menu->harga, str_ends_with($menu->harga, '.00') ? 0 : 2, ',', '.') }}</p>
                </div>
            </div>
            <x-tenant.switch :url="route('tenant.menu.availability', $menu)" field="is_tersedia"
                :checked="$menu->is_tersedia" :label="'Ketersediaan '.$menu->nama_menu"
                on="Tersedia" off="Tidak tersedia" />
            <div class="flex gap-2">
                <a href="{{ route('tenant.menu.edit', $menu) }}" aria-label="Edit {{ $menu->nama_menu }}" class="inline-flex min-h-11 items-center rounded-xl border border-ui-border px-3 text-sm font-semibold text-brand-forest hover:bg-brand-ivory">Edit</a>
                <form method="POST" action="{{ route('tenant.menu.destroy', $menu) }}" data-confirm-delete="{{ $menu->nama_menu }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" disabled aria-label="Hapus {{ $menu->nama_menu }}" class="min-h-11 rounded-xl px-3 text-sm font-semibold text-state-danger hover:bg-state-danger-bg disabled:opacity-50">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <p class="rounded-2xl border border-ui-border bg-white p-5 text-sm text-ui-muted">Belum ada menu di katalog Anda.</p>
    @endforelse

    @if ($menus->hasPages())
        <nav aria-label="Halaman menu" class="flex flex-wrap items-center gap-4 text-sm">
            @if ($menus->previousPageUrl())
                <a class="inline-flex min-h-11 items-center font-semibold text-brand-forest underline" href="{{ $menus->previousPageUrl() }}">Sebelumnya</a>
            @endif
            <span>Halaman {{ $menus->currentPage() }} dari {{ $menus->lastPage() }}</span>
            @if ($menus->nextPageUrl())
                <a class="inline-flex min-h-11 items-center font-semibold text-brand-forest underline" href="{{ $menus->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @endif
@endsection
