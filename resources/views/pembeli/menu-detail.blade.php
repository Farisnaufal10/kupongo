@extends('layouts.pembeli')

@section('title', $menu->nama_menu . ' — ' . $tenant->nama_tenant)
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Detail Menu) --}}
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
    </style>

    <div class="editorial-page pb-4"
         id="menu-detail-page"
         data-menu-id="{{ $menu->id_menu }}"
         data-menu-nama="{{ $menu->nama_menu }}"
         data-menu-harga="{{ (float) $menu->harga }}"
         data-menu-tersedia="{{ $menu->is_tersedia ? '1' : '0' }}"
         data-tenant-buka="{{ $tenantBuka ? '1' : '0' }}">

        {{-- ============================================================ --}}
        {{-- A. Navigasi Kembali ke Detail Tenant                          --}}
        {{-- ============================================================ --}}
        <div class="mb-3">
            <a href="{{ $backUrl }}"
               id="btn-back-to-tenant"
               data-tenant-id="{{ $tenant->id_tenant }}"
               data-fallback-url="{{ $backUrl }}"
               class="ticket-card-sm ticket-card-press min-h-[44px] max-w-full inline-flex items-center gap-1.5 bg-surface-default text-xs font-bold text-brand-forest hover:bg-brand-ivory transition-all py-2 px-3.5 rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-forest"
               aria-label="Kembali">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span class="truncate">Kembali</span>
            </a>
        </div>

        {{-- ============================================================ --}}
        {{-- B & C. Kartu Utama Detail Menu (Foto + Info + Catatan + Aksi) --}}
        {{-- ============================================================ --}}
        <article class="ticket-card bg-surface-default rounded-2xl overflow-hidden"
                 aria-label="Detail menu {{ $menu->nama_menu }}">

            {{-- Foto Menu Dominan --}}
            <div class="relative h-56 sm:h-64 bg-brand-ivory border-b-[1.5px] border-[#303B34] overflow-hidden">
                <x-pembeli.photo :path="$menu->foto"
                                 fallback="images/pembeli/menu-default.jpg"
                                 :alt="$menu->nama_menu"
                                 loading="eager" />

                @if(!$menu->is_tersedia)
                    <span class="ticket-stamp-alt absolute top-3 left-3 font-ticket-mono text-[10px] font-bold uppercase px-2.5 py-1 rounded-md bg-state-danger-bg text-state-danger"
                          aria-label="Status: Habis">
                        Habis
                    </span>
                @elseif(!$tenantBuka)
                    <span class="ticket-stamp-alt absolute top-3 left-3 font-ticket-mono text-[10px] font-bold uppercase px-2.5 py-1 rounded-md bg-brand-ivory text-ui-muted"
                          aria-label="Status: Tenant Tutup">
                        Tenant Tutup
                    </span>
                @else
                    <span class="ticket-stamp-alt absolute top-3 left-3 font-ticket-mono text-[10px] font-bold uppercase px-2.5 py-1 rounded-md bg-state-success-bg text-state-success"
                          aria-label="Status: Tersedia">
                        Tersedia
                    </span>
                @endif
            </div>

            {{-- Informasi Menu --}}
            <div class="p-4 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-ticket-mono text-[11px] font-bold uppercase tracking-wide text-brand-forest">
                        {{ $tenant->nama_tenant }}
                    </span>
                    @if(filled($menu->kategori))
                        <span class="px-2 py-0.5 rounded-md font-ticket-mono text-[10px] font-bold uppercase bg-[#C5A46D]/15 text-brand-forest border border-ui-text/25">
                            {{ $menu->kategori }}
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="font-display text-xl sm:text-2xl font-extrabold text-ui-text leading-tight">
                        {{ $menu->nama_menu }}
                    </h1>
                    <p class="font-display text-lg sm:text-xl font-extrabold text-brand-forest tabular-nums mt-1">
                        Rp&nbsp;{{ number_format($menu->harga, 0, ',', '.') }}
                    </p>
                </div>

                @if(filled($menu->deskripsi))
                    <p class="text-xs sm:text-sm text-ui-muted leading-relaxed">
                        {{ $menu->deskripsi }}
                    </p>
                @endif

                @if(!$tenantBuka)
                    <div class="flex items-start gap-2.5 bg-state-danger-bg border-[1.5px] border-[#303B34] text-state-danger text-xs font-semibold p-3 rounded-xl"
                         role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <p class="leading-relaxed">Tenant ini sedang tutup. Pemesanan tidak dapat dilakukan saat ini.</p>
                    </div>
                @elseif(!$menu->is_tersedia)
                    <div class="flex items-start gap-2.5 bg-state-danger-bg border-[1.5px] border-[#303B34] text-state-danger text-xs font-semibold p-3 rounded-xl"
                         role="alert">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <p class="leading-relaxed">Menu ini sedang habis dan belum dapat ditambahkan ke keranjang.</p>
                    </div>
                @endif

                {{-- D. Catatan Pesanan --}}
                <div class="ticket-dashed pt-3.5">
                    <label for="menu-detail-catatan" class="block font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted mb-1.5">
                        Catatan Pesanan (Opsional)
                    </label>
                    <input type="text"
                           id="menu-detail-catatan"
                           maxlength="200"
                           placeholder="Contoh: tanpa sambal, es sedikit..."
                           @disabled(!$bisaDipesan)
                           class="w-full min-h-[44px] px-3 py-2 rounded-xl bg-brand-ivory border-[1.5px] border-[#303B34] text-base sm:text-sm text-ui-text placeholder:text-ui-muted/75 focus:outline-none focus:ring-2 focus:ring-brand-gold/60 disabled:opacity-60 disabled:cursor-not-allowed">
                </div>
            </div>

            {{-- E & F. Kontrol Jumlah & Tombol Tambahkan ke Keranjang --}}
            <div class="p-4 bg-brand-ivory border-t-[1.5px] border-[#303B34] space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-ticket-mono text-[11px] font-bold uppercase tracking-wide text-ui-text">
                        Jumlah Pesanan
                    </span>
                    <div class="inline-flex items-center gap-2">
                        <button type="button"
                                id="btn-detail-minus"
                                disabled
                                class="ticket-card-sm ticket-card-press min-w-[44px] min-h-[44px] rounded-xl bg-surface-default text-ui-text font-bold text-base flex items-center justify-center hover:bg-brand-ivory disabled:opacity-45 disabled:cursor-not-allowed transition-all"
                                aria-label="Kurangi jumlah">
                            &minus;
                        </button>
                        <span id="menu-detail-qty"
                              class="font-display text-base font-extrabold text-ui-text tabular-nums min-w-[28px] text-center"
                              aria-live="polite">1</span>
                        <button type="button"
                                id="btn-detail-plus"
                                @disabled(!$bisaDipesan)
                                class="ticket-card-sm ticket-card-press min-w-[44px] min-h-[44px] rounded-xl bg-surface-default text-ui-text font-bold text-base flex items-center justify-center hover:bg-brand-ivory disabled:opacity-45 disabled:cursor-not-allowed transition-all"
                                aria-label="Tambah jumlah">
                            +
                        </button>
                    </div>
                </div>

                @if($bisaDipesan)
                    <button type="button"
                            id="btn-detail-add-to-cart"
                            class="ticket-card-sm ticket-card-press w-full min-h-[48px] rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-sm font-extrabold px-4 py-3 flex items-center justify-center gap-2 transition-all">
                        <span id="btn-detail-add-label">Tambahkan ke Keranjang &middot; Rp&nbsp;{{ number_format($menu->harga, 0, ',', '.') }}</span>
                    </button>
                @elseif(!$tenantBuka)
                    <button type="button"
                            id="btn-detail-add-to-cart"
                            disabled
                            aria-disabled="true"
                            class="w-full min-h-[48px] rounded-xl bg-surface-default text-ui-muted border-[1.5px] border-dashed border-[#303B34]/45 font-display text-sm font-extrabold px-4 py-3 flex items-center justify-center cursor-not-allowed">
                        <span id="btn-detail-add-label">Tenant Sedang Tutup</span>
                    </button>
                @else
                    <button type="button"
                            id="btn-detail-add-to-cart"
                            disabled
                            aria-disabled="true"
                            class="w-full min-h-[48px] rounded-xl bg-surface-default text-ui-muted border-[1.5px] border-dashed border-[#303B34]/45 font-display text-sm font-extrabold px-4 py-3 flex items-center justify-center cursor-not-allowed">
                        <span id="btn-detail-add-label">Menu Sedang Habis</span>
                    </button>
                @endif
            </div>

        </article>

    </div>
@endsection
