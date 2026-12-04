@extends('layouts.tenant')

@php($title = $menu->exists ? 'Edit Menu' : 'Tambah Menu')

@section('title', $title)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ $title }}</h1>
        <a href="{{ route('tenant.menu.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-forest underline">Kembali ke menu</a>
    </div>
    <form method="POST" action="{{ $menu->exists ? route('tenant.menu.update', $menu) : route('tenant.menu.store') }}"
          enctype="multipart/form-data" class="max-w-2xl space-y-5 rounded-2xl border border-ui-border bg-white p-5 sm:p-6">
        @csrf
        @if ($menu->exists)
            @method('PUT')
        @endif

        @foreach ([
            'nama_menu' => ['Nama menu', 'text', ['maxlength' => 150, 'required' => true]],
            'kategori' => ['Kategori', 'text', ['maxlength' => 50]],
            'harga' => ['Harga (Rp)', 'number', ['min' => 0, 'max' => '9999999999.99', 'step' => '0.01', 'required' => true]],
        ] as $name => [$label, $type, $attributes])
            <div>
                <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $menu->{$name}) }}"
                       @foreach ($attributes as $attribute => $value) {{ $attribute }}="{{ $value }}" @endforeach
                       @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                       class="mt-1 min-h-11 w-full rounded-xl border border-ui-border px-3 py-2">
                @error($name)<p id="{{ $name }}-error" class="mt-1 text-sm text-state-danger">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <div>
            <label for="deskripsi" class="block text-sm font-semibold">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="5000"
                      @error('deskripsi') aria-invalid="true" aria-describedby="deskripsi-error" @enderror
                      class="mt-1 w-full rounded-xl border border-ui-border px-3 py-2">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
            @error('deskripsi')<p id="deskripsi-error" class="text-sm text-state-danger">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="foto" class="block text-sm font-semibold">Foto menu</label>
            @if ($menu->foto)
                <x-tenant.menu-photo :menu="$menu" class="mt-2 size-24" />
                <label class="flex min-h-11 items-center gap-2 text-sm">
                    <input name="hapus_foto" type="checkbox" value="1" @checked(old('hapus_foto'))> Hapus foto saat ini
                </label>
                @error('hapus_foto')<p class="text-sm text-state-danger">{{ $message }}</p>@enderror
            @endif
            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="foto-help @error('foto') foto-error @enderror" @error('foto') aria-invalid="true" @enderror
                   class="mt-1 min-h-11 w-full text-sm file:mr-3 file:min-h-11 file:rounded-xl file:border-0 file:bg-brand-ivory file:px-3">
            <p id="foto-help" class="text-sm text-ui-muted">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
            @error('foto')<p id="foto-error" class="text-sm text-state-danger">{{ $message }}</p>@enderror
        </div>

        <button class="min-h-11 rounded-xl bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-forest-hover">Simpan Menu</button>
    </form>
@endsection
