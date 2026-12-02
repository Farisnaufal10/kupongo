@extends('layouts.pembeli')

@section('title', 'Identitas Pemesan')
@section('hide_nav', true)

@section('content')
    <div class="py-4">
        {{-- Kartu Konteks Meja Terverifikasi --}}
        <div class="bg-brand-forest text-white rounded-2xl p-5 mb-5 shadow-md relative overflow-hidden">
            <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full bg-brand-gold/15 pointer-events-none" aria-hidden="true"></div>

            <div class="relative z-10 flex items-center justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-brand-gold mb-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        QR Meja Terverifikasi
                    </span>
                    <h1 class="text-xl font-extrabold tracking-tight text-white">
                        Meja {{ $meja->nomor_meja }}
                    </h1>
                    <p class="text-xs text-white/80 mt-0.5">
                        Sentra Kuliner D'Kupon
                        @if($meja->kapasitas)
                            &middot; Kapasitas {{ $meja->kapasitas }} kursi
                        @endif
                    </p>
                </div>

                <div class="w-12 h-12 rounded-xl bg-white/10 border border-brand-gold/30 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-brand-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="5" height="5" x="3" y="3" rx="1"/>
                        <rect width="5" height="5" x="16" y="3" rx="1"/>
                        <rect width="5" height="5" x="3" y="16" rx="1"/>
                        <path d="M21 16h-3a2 2 0 0 0-2 2v3"/>
                        <path d="M21 21v.01"/>
                        <path d="M12 7v3a2 2 0 0 1-2 2H7"/>
                        <path d="M3 12h.01"/>
                        <path d="M12 3h.01"/>
                        <path d="M12 16v.01"/>
                        <path d="M16 12h1"/>
                        <path d="M21 12v.01"/>
                        <path d="M12 21v-1"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Form Input Nama Pelanggan --}}
        <section class="bg-surface-default rounded-2xl border border-ui-border p-5 shadow-xs" aria-labelledby="identitas-heading">
            <h2 id="identitas-heading" class="text-lg font-bold text-ui-text tracking-tight">
                Masukkan Nama Anda
            </h2>
            <p class="text-xs text-ui-muted mt-1 leading-relaxed">
                Nama Anda akan dicantumkan pada pesanan agar mudah dipanggil dan diantar ke <span class="font-semibold text-brand-forest">Meja {{ $meja->nomor_meja }}</span>.
            </p>

            <form method="POST" action="{{ route('pembeli.identitas.store') }}" class="mt-5 space-y-4" novalidate>
                @csrf

                <div>
                    <label for="nama_pembeli" class="block text-xs font-bold text-ui-text mb-1.5">
                        Nama Pemesan <span class="text-state-danger" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                           id="nama_pembeli"
                           name="nama_pembeli"
                           value="{{ old('nama_pembeli', $namaPembeli) }}"
                           required
                           minlength="2"
                           maxlength="100"
                           autocomplete="name"
                           autofocus
                           placeholder="Contoh: Budi Santoso"
                           class="w-full min-h-[48px] px-3.5 py-2.5 bg-brand-ivory/40 border {{ $errors->has('nama_pembeli') ? 'border-state-danger focus:ring-state-danger/20 focus:border-state-danger' : 'border-ui-border focus:ring-brand-forest/20 focus:border-brand-forest' }} rounded-xl text-sm font-medium text-ui-text placeholder:text-ui-muted/70 focus:outline-none focus:ring-2 transition-all"
                           aria-describedby="nama-helper @error('nama_pembeli') nama-error @enderror">

                    <p id="nama-helper" class="text-xs text-ui-muted mt-1.5">
                        Minimal 2 karakter, maksimal 100 karakter. Tanpa perlu membuat akun.
                    </p>

                    @error('nama_pembeli')
                        <p id="nama-error" role="alert" class="text-xs font-semibold text-state-danger mt-1.5 flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full min-h-[48px] bg-brand-forest hover:bg-brand-forest-hover text-white text-sm font-bold px-5 py-3 rounded-xl transition-all shadow-sm active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-forest flex items-center justify-center gap-2">
                    <span>Lanjut Pilih Menu</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                    </svg>
                </button>
            </form>
        </section>

        <p class="text-center text-xs text-ui-muted mt-4 px-2 leading-relaxed">
            Salah nomor meja? Pindai ulang stiker QR Code yang tertera di meja Anda.
        </p>
    </div>
@endsection
