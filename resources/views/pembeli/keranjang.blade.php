@extends('layouts.pembeli')

@section('title', 'Keranjang Belanja')
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Keranjang) --}}
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

        .editorial-page .font-display {
            font-family: 'Bricolage Grotesque', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }

        .editorial-page .font-ticket-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        }

        .editorial-page .ticket-card {
            border: 1.5px solid #303B34;
            box-shadow: 2px 2px 0 #303B34;
        }

        .editorial-page .ticket-card-sm {
            border: 1.5px solid #303B34;
            box-shadow: 1.5px 1.5px 0 #303B34;
        }

        .editorial-page .ticket-card-press:active {
            transform: translate(1.5px, 1.5px);
            box-shadow: 0.5px 0.5px 0 #303B34;
        }

        .editorial-page .ticket-stamp {
            border: 1.5px solid #303B34;
            transform: rotate(-2deg);
        }

        .editorial-page .ticket-stamp-alt {
            border: 1.5px solid #303B34;
            transform: rotate(1.5deg);
        }

        .editorial-page .ticket-dashed {
            border-top: 1.5px dashed rgba(48, 59, 52, 0.28);
        }

        .editorial-page .ticket-dashed-b {
            border-bottom: 1.5px dashed rgba(48, 59, 52, 0.28);
        }

        .editorial-page input[type="radio"]:checked + .pay-method-card {
            border-color: #103B2C;
            background-color: #103B2C;
            color: #FFFFFF;
            box-shadow: 1.5px 1.5px 0 #303B34;
        }

        .editorial-page input[type="radio"]:checked + .pay-method-card .pay-method-sub {
            color: #C5A46D;
        }

        .editorial-page input[type="radio"]:checked + .pay-method-card .pay-method-check {
            background-color: #C5A46D;
            border-color: #202923;
            color: #103B2C;
        }
    </style>

    @php
        $totalItemCount = 0;
        foreach ($groups as $g) {
            foreach ($g['items'] as $it) {
                $totalItemCount += (int) ($it['jumlah'] ?? 0);
            }
        }
    @endphp

    <div class="editorial-page pb-4">

        {{-- ============================================================ --}}
        {{-- A. Editorial Header Halaman Keranjang                         --}}
        {{-- ============================================================ --}}
        <section class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-4" aria-label="Header Keranjang Pesanan">
            <div class="bg-brand-forest text-white px-3.5 py-1.5 border-b-[1.5px] border-[#303B34] flex items-center justify-between gap-2">
                <span class="font-ticket-mono text-[10px] font-bold tracking-widest uppercase text-brand-gold truncate">
                    Nota Pesanan &middot; D'Kupon
                </span>
                @if(!$isEmpty)
                    <span class="ticket-stamp shrink-0 font-ticket-mono text-[10px] font-bold bg-brand-gold text-brand-forest px-2 py-0.5 rounded-md leading-none">
                        {{ count($groups) }} Tenant &middot; {{ $totalItemCount }} Item
                    </span>
                @endif
            </div>

            <div class="px-4 py-3.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="font-display text-2xl font-extrabold text-ui-text tracking-tight leading-none">
                        Keranjang Pesanan
                    </h1>
                    <p class="text-xs text-ui-muted mt-1.5 leading-snug">
                        Periksa pesanan multi-tenant Anda sebelum lanjut bayar.
                    </p>
                </div>

                {{-- Ikon nota kecil dekoratif --}}
                <div class="shrink-0 w-12 h-12 rounded-xl bg-brand-ivory border-2 border-ui-text flex items-center justify-center rotate-2" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-brand-forest" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                        <path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>
                    </svg>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- B. Empty State (Wajib untuk pengujian test)                   --}}
        {{-- ============================================================ --}}
        @if($isEmpty)
            <div role="status"
                 aria-label="Keranjang kosong"
                 class="ticket-card flex flex-col items-center justify-center py-12 px-5 bg-surface-default rounded-2xl text-center my-2">
                <div class="w-16 h-16 rounded-2xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3.5 -rotate-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                </div>
                <span class="ticket-stamp font-ticket-mono text-[10px] font-bold uppercase bg-brand-gold/30 text-brand-forest px-2.5 py-0.5 rounded-md mb-2">
                    Belum Ada Pesanan
                </span>
                <h2 class="font-display text-lg font-extrabold text-ui-text">Keranjang kosong</h2>
                <p class="text-xs text-ui-muted mt-1 max-w-[260px] leading-relaxed">
                    Tambahkan menu dari tenant terlebih dahulu.
                </p>
                <a href="{{ route('pembeli.index') }}"
                   class="ticket-card-sm ticket-card-press mt-5 min-h-[44px] inline-flex items-center justify-center gap-1.5 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-6 py-2.5 rounded-xl transition-all">
                    <span>Pilih Menu</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>
        @else

            {{-- ============================================================ --}}
            {{-- C. Daftar Item Keranjang Terkelompok per Tenant (Nota)        --}}
            {{-- ============================================================ --}}
            <div id="cart-container" class="space-y-4">
                @foreach($groups as $group)
                    {{-- Kartu Nota Grup Tenant --}}
                    <div class="cart-tenant-group ticket-card bg-surface-default rounded-2xl overflow-hidden"
                         data-tenant-id="{{ $group['id_tenant'] }}">

                        {{-- Header Tenant --}}
                        <div class="px-4 py-2.5 bg-brand-ivory border-b-[1.5px] border-[#303B34] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-brand-forest text-brand-gold border border-ui-text flex items-center justify-center shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                                        <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                                        <path d="M2 7h20"/>
                                    </svg>
                                </span>
                                <h2 class="font-display text-sm font-extrabold text-ui-text truncate">
                                    {{ $group['nama_tenant'] }}
                                </h2>
                            </div>
                            <span class="ticket-stamp-alt shrink-0 font-ticket-mono text-[10px] font-bold uppercase text-brand-forest bg-surface-default px-2 py-0.5 rounded-md">
                                Sub-Order
                            </span>
                        </div>

                        {{-- Item Rows dalam Tenant --}}
                        <div class="divide-y-2 divide-dashed divide-ui-text/20">
                            @foreach($group['items'] as $item)
                                <article class="cart-item-row p-4"
                                         data-menu-id="{{ $item['id_menu'] }}"
                                         data-harga="{{ $item['harga'] }}"
                                         aria-label="{{ $item['nama_menu'] }}">

                                    <div class="flex items-start justify-between gap-2.5">
                                        <div class="flex-1 min-w-0">
                                            <h3 class="font-display font-bold text-sm text-ui-text leading-snug line-clamp-2">
                                                {{ $item['nama_menu'] }}
                                            </h3>
                                            <p class="font-ticket-mono text-[11px] text-ui-muted mt-0.5 font-medium">
                                                Rp&nbsp;{{ number_format($item['harga'], 0, ',', '.') }} / item
                                            </p>
                                        </div>

                                        {{-- Tombol Hapus (Min 44x44px touch target) --}}
                                        <button type="button"
                                                class="cart-hapus-btn shrink-0 min-w-[44px] min-h-[44px] rounded-xl border-2 border-ui-border flex items-center justify-center text-ui-muted hover:text-state-danger hover:border-state-danger hover:bg-state-danger-bg transition-colors"
                                                data-menu-id="{{ $item['id_menu'] }}"
                                                aria-label="Hapus {{ $item['nama_menu'] }} dari keranjang">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"/>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                <path d="M10 11v6"/><path d="M14 11v6"/>
                                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                            </svg>
                                        </button>
                                    </div>

                                    {{-- Kontrol Stepper (+/-) dan Subtotal Item --}}
                                    <div class="flex items-center justify-between gap-2 mt-3">
                                        <div class="inline-flex items-center bg-brand-ivory border-2 border-ui-text rounded-xl p-0.5 min-h-[44px]">
                                            <button type="button"
                                                    class="cart-decrease-btn w-9 h-9 rounded-lg flex items-center justify-center text-ui-text hover:bg-surface-default transition-all active:scale-90"
                                                    data-menu-id="{{ $item['id_menu'] }}"
                                                    aria-label="Kurangi jumlah {{ $item['nama_menu'] }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            </button>
                                            <span class="cart-jumlah font-ticket-mono w-9 text-center text-xs sm:text-sm font-bold text-ui-text tabular-nums"
                                                  data-menu-id="{{ $item['id_menu'] }}"
                                                  aria-live="polite">
                                                {{ $item['jumlah'] }}
                                            </span>
                                            <button type="button"
                                                    class="cart-increase-btn w-9 h-9 rounded-lg flex items-center justify-center text-ui-text hover:bg-surface-default transition-all active:scale-90"
                                                    data-menu-id="{{ $item['id_menu'] }}"
                                                    aria-label="Tambah jumlah {{ $item['nama_menu'] }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            </button>
                                        </div>

                                        <div class="text-right">
                                            <span class="font-ticket-mono text-[10px] font-bold uppercase text-ui-muted block">Subtotal</span>
                                            <span class="cart-item-subtotal font-display text-sm sm:text-base font-extrabold text-brand-forest tabular-nums">
                                                Rp&nbsp;{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Catatan Khusus --}}
                                    <div class="mt-3">
                                        <label for="catatan-{{ $item['id_menu'] }}" class="block font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted mb-1">
                                            Catatan untuk Dapur (opsional)
                                        </label>
                                        <input type="text"
                                               id="catatan-{{ $item['id_menu'] }}"
                                               class="cart-catatan w-full min-h-[44px] text-base sm:text-xs text-ui-text bg-brand-ivory/60 border-2 border-ui-border rounded-xl px-3.5 py-2 placeholder:text-ui-muted/65 focus:outline-none focus:border-ui-text transition-colors"
                                               maxlength="200"
                                               placeholder="Contoh: tidak pedas, kuah dipisah..."
                                               value="{{ $item['catatan'] }}"
                                               data-menu-id="{{ $item['id_menu'] }}"
                                               aria-label="Catatan untuk {{ $item['nama_menu'] }}">
                                    </div>

                                </article>
                            @endforeach
                        </div>

                        {{-- Subtotal per Tenant Footer --}}
                        <div class="px-4 py-2.5 bg-brand-ivory border-t-2 border-ui-text flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-ui-muted truncate">Subtotal {{ $group['nama_tenant'] }}</span>
                            <span class="cart-subtotal-tenant font-display text-sm font-extrabold text-ui-text tabular-nums shrink-0">
                                Rp&nbsp;{{ number_format($group['subtotal'], 0, ',', '.') }}
                            </span>
                        </div>

                    </div>
                @endforeach
            </div>

            {{-- ============================================================ --}}
            {{-- D. Ringkasan Total & Checkout (Nota Akhir)                    --}}
            {{-- ============================================================ --}}
            <div id="cart-footer" class="mt-5 space-y-4">
                {{-- Grand Total Receipt Card --}}
                <div class="ticket-card bg-surface-default rounded-2xl overflow-hidden">
                    <div class="bg-brand-gold/25 px-4 py-1.5 border-b-2 border-ui-text flex items-center justify-between">
                        <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-widest text-ui-text">
                            Ringkasan Nota
                        </span>
                        <span class="font-ticket-mono text-[10px] font-bold uppercase text-brand-forest">
                            Dine-in
                        </span>
                    </div>

                    <div class="p-4">
                        <div class="space-y-2 pb-3 ticket-dashed-b">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-ui-muted">Nomor Meja</span>
                                <span class="font-ticket-mono text-xs font-bold text-brand-forest">Meja {{ $mejaContext['nomor_meja'] ?? '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-ui-muted">Nama Pemesan</span>
                                <span class="text-xs font-bold text-ui-text truncate max-w-[200px]">{{ $namaPembeli }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-ui-muted">Metode Pemesanan</span>
                                <span class="text-xs font-bold text-brand-forest">Makan di Tempat (Dine-in)</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-3">
                            <div>
                                <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted block">Total Keseluruhan</span>
                                <span id="cart-grand-total"
                                      class="font-display text-2xl font-extrabold text-brand-forest tabular-nums leading-tight"
                                      aria-live="polite">
                                    Rp&nbsp;{{ number_format($grandTotal, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-brand-ivory border-2 border-ui-text text-brand-forest flex items-center justify-center shrink-0" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="14" x="2" y="5" rx="2"/>
                                    <line x1="2" x2="22" y1="10" y2="10"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Checkout Pembeli (Modul 4) --}}
                <form method="POST" action="{{ route('order-payment.web.checkout') }}" id="form-checkout" class="ticket-card bg-surface-default rounded-2xl p-4 space-y-4">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <div>
                        <span class="block font-display text-sm font-extrabold text-ui-text mb-2">
                            Pilih Metode Pembayaran
                        </span>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_bayar" value="qris" class="peer sr-only" checked>
                                <div class="pay-method-card min-h-[56px] rounded-xl border-2 border-ui-border bg-brand-ivory/40 p-3 text-left transition-all flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="block font-display text-sm font-extrabold leading-tight">QRIS</span>
                                        <span class="pay-method-sub block text-[11px] text-ui-muted mt-0.5 leading-tight">1× bayar semua stand</span>
                                    </div>
                                    <span class="pay-method-check w-5 h-5 rounded-full border-2 border-ui-border bg-white flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    </span>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_bayar" value="tunai" class="peer sr-only">
                                <div class="pay-method-card min-h-[56px] rounded-xl border-2 border-ui-border bg-brand-ivory/40 p-3 text-left transition-all flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="block font-display text-sm font-extrabold leading-tight">Tunai</span>
                                        <span class="pay-method-sub block text-[11px] text-ui-muted mt-0.5 leading-tight">Bayar di kasir tenant</span>
                                    </div>
                                    <span class="pay-method-check w-5 h-5 rounded-full border-2 border-ui-border bg-white flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    </span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="ticket-dashed pt-3 space-y-3">
                        <div>
                            <label for="checkout-no-hp" class="block font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-text mb-1">
                                Nomor WhatsApp <span class="font-normal normal-case text-ui-muted">(opsional)</span>
                            </label>
                            <input id="checkout-no-hp"
                                   type="text"
                                   name="nomor_hp_pembeli"
                                   maxlength="20"
                                   value="{{ old('nomor_hp_pembeli') }}"
                                   placeholder="Contoh: 081234567890"
                                   class="w-full min-h-[44px] rounded-xl border-2 border-ui-border bg-brand-ivory/40 px-3.5 text-base sm:text-xs text-ui-text placeholder:text-ui-muted/65 focus:border-ui-text focus:outline-none">
                        </div>

                        <div>
                            <label for="checkout-catatan" class="block font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-text mb-1">
                                Catatan Pesanan <span class="font-normal normal-case text-ui-muted">(opsional)</span>
                            </label>
                            <textarea id="checkout-catatan"
                                      name="catatan"
                                      rows="2"
                                      maxlength="500"
                                      placeholder="Misal: antar bersamaan jika sudah siap"
                                      class="w-full rounded-xl border-2 border-ui-border bg-brand-ivory/40 px-3.5 py-2.5 text-base sm:text-xs text-ui-text placeholder:text-ui-muted/65 focus:border-ui-text focus:outline-none">{{ old('catatan') }}</textarea>
                        </div>
                    </div>

                    <button type="submit"
                            id="btn-submit-checkout"
                            class="ticket-card-sm ticket-card-press min-h-[48px] w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-sm font-extrabold px-4 py-3 transition-all flex items-center justify-center gap-2">
                        <span>Buat Pesanan &amp; Lanjut Bayar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>

                {{-- Tombol Kosongkan Keranjang --}}
                <div class="flex justify-center pt-1 pb-2">
                    <form method="POST" action="{{ route('pembeli.keranjang.kosongkan') }}" id="form-kosongkan">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="min-h-[44px] inline-flex items-center gap-1.5 text-xs font-bold text-ui-muted hover:text-state-danger border-2 border-dashed border-transparent hover:border-state-danger/40 transition-colors py-2 px-4 rounded-xl hover:bg-state-danger-bg"
                                onclick="return confirm('Apakah Anda yakin ingin mengosongkan seluruh isi keranjang?')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                            <span>Kosongkan Keranjang</span>
                        </button>
                    </form>
                </div>
            </div>

        @endif

    </div>

@endsection
