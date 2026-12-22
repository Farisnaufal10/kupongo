@extends('layouts.pembeli')

@section('title', $tenant->nama_tenant)
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Detail Tenant) --}}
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

    <div class="editorial-page">

        {{-- ============================================================ --}}
        {{-- A. Navigasi Kembali                                           --}}
        {{-- ============================================================ --}}
        <div class="mb-3">
            <a href="{{ route('pembeli.index') }}"
               class="ticket-card-sm ticket-card-press min-h-[44px] inline-flex items-center gap-1.5 bg-surface-default text-xs font-bold text-brand-forest hover:bg-brand-ivory transition-all py-2 px-3.5 rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-forest"
               aria-label="Kembali ke daftar tenant">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                <span>Semua Tenant</span>
            </a>
        </div>

        {{-- ============================================================ --}}
        {{-- B. Editorial Header Profil Tenant                             --}}
        {{-- ============================================================ --}}
        <section class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-4"
                 aria-label="Profil Tenant {{ $tenant->nama_tenant }}">

            {{-- Top Monospace Ticket Strip --}}
            <div class="bg-brand-forest text-white px-3.5 py-1.5 border-b-[1.5px] border-[#303B34] flex items-center justify-between gap-2">
                <span class="font-ticket-mono text-[10px] font-bold tracking-widest uppercase text-brand-gold truncate">
                    Stand Kuliner &middot; D'Kupon
                </span>
                @if($tenantBuka)
                    <span class="ticket-stamp shrink-0 inline-flex items-center gap-1 font-ticket-mono text-[10px] font-bold uppercase bg-state-success-bg text-state-success px-2 py-0.5 rounded-md leading-none"
                          aria-label="Status: Buka">
                        <span class="w-1.5 h-1.5 rounded-full bg-state-success" aria-hidden="true"></span>
                        Buka
                    </span>
                @else
                    <span class="ticket-stamp-alt shrink-0 inline-flex items-center gap-1 font-ticket-mono text-[10px] font-bold uppercase bg-state-danger-bg text-state-danger px-2 py-0.5 rounded-md leading-none"
                          aria-label="Status: Tutup">
                        <span class="w-1.5 h-1.5 rounded-full bg-state-danger" aria-hidden="true"></span>
                        Tutup
                    </span>
                @endif
            </div>

            {{-- Cover Image sebagai Fokus --}}
            <div class="relative h-36 bg-brand-ivory overflow-hidden border-b-[1.5px] border-[#303B34]">
                <x-pembeli.photo :path="$tenant->foto"
                                 :fallback="\App\Support\PembeliTenantCover::fallbackFor($tenant->nama_tenant)"
                                 :alt="$tenant->nama_tenant"
                                 loading="eager"
                                 class="brightness-95" />
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>

                {{-- Nama Tenant Display di Atas Cover --}}
                <div class="absolute bottom-3 left-3.5 right-3.5 text-white">
                    <h1 class="font-display text-xl sm:text-2xl font-extrabold leading-tight drop-shadow-xs line-clamp-2">
                        {{ $tenant->nama_tenant }}
                    </h1>
                </div>
            </div>

            {{-- Info Tambahan & Peringatan Tutup --}}
            <div class="p-3.5 bg-surface-default">
                @if(filled($tenant->deskripsi))
                    <p class="text-xs sm:text-sm text-ui-muted leading-relaxed line-clamp-3 mb-3 pb-3 border-b border-ui-border/60">
                        {{ $tenant->deskripsi }}
                    </p>
                @endif

                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="font-ticket-mono text-[11px] font-bold uppercase tracking-wide text-brand-forest flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-brand-gold shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/></svg>
                        {{ $menus->count() }} Menu Terdaftar
                    </span>
                    <span class="font-ticket-mono text-[10px] font-bold uppercase bg-brand-ivory text-ui-text px-2 py-1 rounded-md border border-ui-text/30">
                        D'Kupon Sentra Kuliner
                    </span>
                </div>

                {{-- Peringatan Tenant Tutup (Wajib untuk test) --}}
                @if(!$tenantBuka)
                    <div class="mt-3 flex items-start gap-2.5 bg-state-danger-bg border-2 border-ui-text text-state-danger text-xs font-semibold p-3 rounded-xl"
                         role="alert"
                         aria-live="polite">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <p class="leading-relaxed">
                            Tenant ini sedang tutup. Pemesanan tidak dapat dilakukan saat ini.
                        </p>
                    </div>
                @endif
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- C. Pencarian Menu Tenant                                      --}}
        {{-- ============================================================ --}}
        @if(!$menus->isEmpty())
            <div class="mb-4">
                <div class="relative flex items-center">
                    <span class="absolute left-3.5 text-ui-text pointer-events-none" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="filter-menu-input"
                           placeholder="Cari hidangan di {{ $tenant->nama_tenant }}..."
                           class="ticket-card-sm w-full pl-10 pr-11 py-2.5 min-h-[44px] bg-surface-default rounded-xl text-base font-medium text-ui-text placeholder:text-ui-muted/75 focus:outline-none focus:ring-2 focus:ring-brand-gold/60 transition-all"
                           aria-label="Cari menu tenant">
                    <button type="button"
                            id="btn-clear-menu-filter"
                            class="hidden absolute right-2 min-w-[36px] min-h-[36px] flex items-center justify-center text-ui-muted hover:text-ui-text rounded-full transition-colors"
                            aria-label="Hapus pencarian menu">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            </div>
        @endif

        {{-- ============================================================ --}}
        {{-- D. Katalog Menu (Editorial Ticket Food Cards)                 --}}
        {{-- ============================================================ --}}
        <section aria-label="Katalog hidangan {{ $tenant->nama_tenant }}">
            <div class="flex items-center justify-between gap-2 pb-2.5 mb-3.5 border-b-2 border-dashed border-ui-text/25 px-0.5">
                <h2 class="font-display text-lg font-extrabold text-ui-text leading-none">Daftar Menu</h2>
                <span class="font-ticket-mono text-[10px] font-bold uppercase text-brand-forest bg-brand-gold/25 border border-ui-text/30 px-2 py-0.5 rounded-md" id="menu-counter">
                    Menampilkan {{ $menus->count() }} menu
                </span>
            </div>

            @if($menus->isEmpty())
                {{-- Empty State (Wajib untuk test) --}}
                <div role="status"
                     aria-label="Tidak ada menu tersedia"
                     class="ticket-card flex flex-col items-center justify-center py-10 px-4 bg-surface-default rounded-2xl text-center">
                    <div class="w-12 h-12 rounded-xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/>
                            <line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>
                        </svg>
                    </div>
                    <h3 class="font-display text-sm font-bold text-ui-text">Belum ada menu tersedia</h3>
                    <p class="text-xs text-ui-muted mt-1 max-w-xs">Silakan coba lagi nanti.</p>
                </div>
            @else
            <div class="grid grid-cols-2 gap-3" role="list" id="menu-list-container" data-tenant-id="{{ $tenant->id_tenant }}" aria-label="Menu {{ $tenant->nama_tenant }}">
                @foreach($menus as $menu)
                    @php
                        $bisaDipesan = $tenantBuka && $menu->is_tersedia;
                        $detailUrl = route('pembeli.menu.detail', ['id_tenant' => $tenant->id_tenant, 'id_menu' => $menu->id_menu]);
                    @endphp

                    {{-- Editorial Menu Card --}}
                    <article role="listitem"
                             data-menu-nama="{{ strtolower($menu->nama_menu) }}"
                             data-menu-detail-url="{{ $detailUrl }}"
                             class="menu-card cursor-pointer ticket-card bg-surface-default rounded-2xl overflow-hidden flex flex-col transition-all duration-150 {{ $bisaDipesan ? 'hover:-translate-y-0.5' : 'opacity-75' }}"
                             aria-label="{{ $menu->nama_menu }}, {{ $menu->is_tersedia ? 'tersedia' : 'habis' }}">

                        {{-- Foto Menu Dominan --}}
                        <a href="{{ $detailUrl }}"
                           class="menu-detail-link relative block h-32 bg-brand-ivory overflow-hidden border-b-[1.5px] border-[#303B34] shrink-0"
                           aria-label="Lihat detail {{ $menu->nama_menu }}">
                            <x-pembeli.photo :path="$menu->foto"
                                             fallback="images/pembeli/menu-default.jpg"
                                             :alt="$menu->nama_menu" />

                            {{-- Badge Ketersediaan Menu (Sticker Stamp) --}}
                            @if(!$menu->is_tersedia)
                                <span class="ticket-stamp-alt absolute top-2 left-2 font-ticket-mono text-[10px] font-bold uppercase bg-state-danger-bg text-state-danger px-2 py-0.5 rounded-md shadow-2xs"
                                      aria-label="Status: Habis">
                                    Habis
                                </span>
                            @elseif(!$tenantBuka)
                                <span class="ticket-stamp-alt absolute top-2 left-2 font-ticket-mono text-[10px] font-bold uppercase bg-brand-ivory text-ui-muted px-2 py-0.5 rounded-md shadow-2xs"
                                      aria-label="Status: Tutup">
                                    Tutup
                                </span>
                            @endif
                        </a>

                        {{-- Konten Menu --}}
                        <div class="p-3 flex-1 flex flex-col justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                @if(filled($menu->kategori))
                                    <span class="inline-block max-w-full mb-1 px-2 py-0.5 rounded-md font-ticket-mono text-[10px] font-bold uppercase bg-brand-gold/15 text-brand-forest border border-ui-text/25 truncate">
                                        {{ $menu->kategori }}
                                    </span>
                                @endif
                                <h3 class="font-display font-bold text-sm text-ui-text leading-tight line-clamp-2">
                                    <a href="{{ $detailUrl }}" class="menu-detail-link hover:text-brand-forest transition-colors">
                                        {{ $menu->nama_menu }}
                                    </a>
                                </h3>
                                    @if(filled($menu->deskripsi))
                                        <p class="text-xs text-ui-muted leading-snug line-clamp-2 mt-1">
                                            {{ $menu->deskripsi }}
                                        </p>
                                    @endif
                                </div>

                                <div class="ticket-dashed pt-2.5 flex flex-col gap-2">
                                    <div class="min-w-0">
                                        <span class="font-display text-sm sm:text-base font-extrabold text-brand-forest tabular-nums leading-tight block">
                                            Rp&nbsp;{{ number_format($menu->harga, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    {{-- Tombol Pesan (+ Pesan / Tutup / Habis, min-h-[44px]) --}}
                                    <div>
                                        @if($bisaDipesan)
                                            <button type="button"
                                                    class="add-to-cart-btn ticket-card-sm ticket-card-press w-full min-h-[44px] inline-flex items-center justify-center gap-1 bg-brand-forest hover:bg-brand-forest-hover active:bg-brand-forest-hover text-white text-xs font-bold px-3 py-2 rounded-xl transition-all"
                                                    data-menu-id="{{ $menu->id_menu }}"
                                                    data-menu-nama="{{ $menu->nama_menu }}"
                                                    data-menu-harga="{{ $menu->harga }}"
                                                    data-tenant-id="{{ $tenant->id_tenant }}"
                                                    aria-label="Tambah {{ $menu->nama_menu }} ke keranjang">
                                                <span>+ Pesan</span>
                                            </button>
                                        @elseif(!$tenantBuka)
                                            <button type="button"
                                                    disabled
                                                    aria-disabled="true"
                                                    class="w-full min-h-[44px] inline-flex items-center justify-center bg-brand-ivory text-ui-muted border-2 border-dashed border-ui-text/30 text-xs font-semibold px-3 py-2 rounded-xl cursor-not-allowed"
                                                    aria-label="Tenant tutup">
                                                Tutup
                                            </button>
                                        @else
                                            <button type="button"
                                                    disabled
                                                    aria-disabled="true"
                                                    class="w-full min-h-[44px] inline-flex items-center justify-center bg-brand-ivory text-ui-muted border-2 border-dashed border-ui-text/30 text-xs font-semibold px-3 py-2 rounded-xl cursor-not-allowed"
                                                    aria-label="Menu habis">
                                                Habis
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                        </article>
                    @endforeach
                </div>

                {{-- Empty State Hasil Pencarian Menu --}}
                <div id="menu-filter-empty"
                     role="status"
                     aria-live="polite"
                     class="hidden ticket-card flex flex-col items-center justify-center py-10 px-4 bg-surface-default rounded-2xl text-center mt-1">
                    <div class="w-12 h-12 rounded-xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </div>
                    <h3 class="font-display text-sm font-bold text-ui-text">Menu tidak ditemukan</h3>
                    <p class="text-xs text-ui-muted mt-1 max-w-xs">Tidak ada hidangan yang cocok dengan kata kunci pencarian Anda.</p>
                    <button type="button"
                            id="btn-reset-menu-filter"
                            class="ticket-card-sm ticket-card-press mt-4 min-h-[44px] inline-flex items-center justify-center bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all">
                        Reset Pencarian Menu
                    </button>
                </div>
            @endif
        </section>

    </div>

@endsection
