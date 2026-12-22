@extends('layouts.pembeli')

@section('title', 'Jelajahi Tenant')
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Daftar Tenant) --}}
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

        /* Pastikan styling Playful Editorial tetap konsisten saat JS men-toggle state filter & view */
        .editorial-page .filter-pill-btn {
            border: 1.5px solid #303B34;
        }

        .editorial-page .filter-pill-btn[aria-selected="true"] {
            background-color: #FFFFFF;
            color: #103B2C;
            border: 2px solid #103B2C;
            box-shadow: 1.5px 1.5px 0 #103B2C;
        }

        .editorial-page .filter-pill-btn[aria-selected="false"] {
            background-color: #FFFFFF;
            color: #202923;
            border: 1.5px solid #303B34;
            box-shadow: none;
        }

        .editorial-page #btn-view-grid[aria-pressed="true"],
        .editorial-page #btn-view-list[aria-pressed="true"] {
            background-color: #DCE9DF;
            color: #103B2C;
        }

        .editorial-page #btn-view-grid[aria-pressed="false"],
        .editorial-page #btn-view-list[aria-pressed="false"] {
            background-color: transparent;
            color: #67736B;
        }

        /* Border media otomatis menyesuaikan Grid View vs List View tanpa mengubah JS */
        .editorial-page .tenant-card.flex-col .tenant-card-media {
            border-bottom: 1.5px solid #303B34;
            border-right: 0;
        }

        .editorial-page .tenant-card.flex-row .tenant-card-media {
            border-right: 1.5px solid #303B34;
            border-bottom: 0;
        }
    </style>

    <div class="editorial-page">

        {{-- ============================================================ --}}
        {{-- A. Editorial Ticket Header (Ringkas, Bukan Hero Banner)       --}}
        {{-- ============================================================ --}}
        <section class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-4" aria-label="Header Daftar Tenant">
            {{-- Top Monospace Ticket Strip --}}
            <div class="bg-brand-forest text-white px-3.5 py-1.5 border-b-2 border-ui-text flex items-center justify-between gap-2">
                <span class="font-ticket-mono text-[10px] font-bold tracking-widest uppercase text-brand-gold truncate">
                    Sentra Kuliner &middot; D'Kupon
                </span>
                @if(!$tenants->isEmpty())
                    <span id="tenant-counter"
                          class="ticket-stamp shrink-0 font-ticket-mono text-[10px] font-bold bg-brand-gold text-brand-forest px-2 py-0.5 rounded-md leading-none">
                        {{ $tenants->count() }} Tenant
                    </span>
                @endif
            </div>

            {{-- Display Heading & Hand-Drawn Culinary Doodle --}}
            <div class="px-4 py-3.5 flex items-center justify-between gap-3 bg-surface-default">
                <div class="min-w-0">
                    <h1 class="font-display text-2xl font-extrabold text-ui-text tracking-tight leading-none">
                        Jelajahi Tenant
                    </h1>
                    <p class="text-xs text-ui-muted mt-1.5 leading-snug">
                        Pilih stand kuliner untuk melihat dan memesan menu.
                    </p>
                </div>

                {{-- Ilustrasi garis hand-drawn sederhana (dekoratif, tanpa emoji) --}}
                <div class="shrink-0 w-14 h-14 rounded-xl bg-brand-ivory border-2 border-ui-text flex items-center justify-center -rotate-2" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" class="w-11 h-11" fill="none">
                        {{-- Uap hangat --}}
                        <path d="M24 14c-1.5 2.5 1.5 4.5 0 7" stroke="#103B2C" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M32 11c-1.5 2.5 1.5 4.5 0 7" stroke="#C5A46D" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M40 14c-1.5 2.5 1.5 4.5 0 7" stroke="#103B2C" stroke-width="2.5" stroke-linecap="round"/>
                        {{-- Sumpit miring --}}
                        <path d="M19 29l29-6" stroke="#202923" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M22 33l28-4" stroke="#C5A46D" stroke-width="2.5" stroke-linecap="round"/>
                        {{-- Mangkuk --}}
                        <path d="M14 33h36c0 11.5-8 19-18 19s-18-7.5-18-19z" fill="#103B2C" stroke="#202923" stroke-width="2.6" stroke-linejoin="round"/>
                        {{-- Garis aksen emas pada mangkuk --}}
                        <path d="M16.5 39h31" stroke="#C5A46D" stroke-width="2.6" stroke-linecap="round"/>
                        {{-- Kaki mangkuk --}}
                        <path d="M25 52h14v3.5H25z" fill="#C5A46D" stroke="#202923" stroke-width="2.2" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- B. Search Bar Tenant & Makanan                               --}}
        {{-- ============================================================ --}}
        @if(!$tenants->isEmpty() || !empty($search) || ($kategori ?? 'semua') !== 'semua')
            <div class="mb-3.5">
                <form method="GET"
                      action="{{ route('pembeli.index') }}"
                      id="search-form"
                      data-has-server-search="{{ (!empty($search) || ($kategori ?? 'semua') !== 'semua') ? 'true' : 'false' }}"
                      data-reset-url="{{ route('pembeli.index') }}"
                      class="relative flex items-center">
                    <span class="absolute left-3.5 text-ui-text pointer-events-none" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </span>

                    <input type="text"
                           name="q"
                           id="search-input"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari tenant atau makanan..."
                           class="ticket-card-sm w-full pl-10 pr-20 py-2.5 min-h-[44px] bg-surface-default rounded-xl text-base font-medium text-ui-text placeholder:text-ui-muted/75 focus:outline-none focus:ring-2 focus:ring-brand-gold/60 transition-all"
                           aria-label="Cari tenant atau makanan">

                    <button type="button"
                            id="btn-clear-search-input"
                            class="{{ !empty($search) ? '' : 'hidden' }} absolute right-11 min-w-[36px] min-h-[36px] flex items-center justify-center text-ui-muted hover:text-ui-text rounded-full transition-colors"
                            aria-label="Hapus kata pencarian">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>

                    <button type="submit"
                            class="absolute right-1.5 w-9 h-9 rounded-lg bg-transparent hover:bg-brand-ivory text-brand-forest flex items-center justify-center transition-colors"
                            aria-label="Cari">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </button>
                </form>
            </div>

            {{-- ============================================================ --}}
            {{-- C. Filter Kategori & Toggle Grid / List View                 --}}
            {{-- ============================================================ --}}
            <div class="flex items-center justify-between gap-2 pb-3.5 mb-4 border-b-2 border-dashed border-ui-text/25">
                <div class="flex items-center gap-1.5 overflow-x-auto py-0.5 pr-1" role="tablist" aria-label="Filter Kategori Tenant">
                    @foreach(['semua' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman'] as $key => $label)
                        @php $isActiveKat = ($kategori ?? 'semua') === $key; @endphp
                        <button type="button"
                                data-kategori="{{ $key }}"
                                class="filter-pill-btn ticket-card-press min-h-[44px] shrink-0 inline-flex items-center px-3.5 py-2 rounded-xl text-xs bg-surface-default transition-all {{ $isActiveKat ? 'font-bold text-brand-forest' : 'font-semibold text-ui-text hover:bg-brand-ivory' }}"
                                role="tab"
                                aria-selected="{{ $isActiveKat ? 'true' : 'false' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                {{-- Toggle Grid View / List View (Default: Grid View) --}}
                <div class="ticket-card-sm shrink-0 inline-flex items-center bg-surface-default rounded-xl p-0.5" role="group" aria-label="Mode tampilan daftar tenant">
                    <button type="button"
                            id="btn-view-grid"
                            class="min-w-[40px] min-h-[40px] rounded-lg flex items-center justify-center bg-[#DCE9DF] text-brand-forest transition-colors"
                            aria-label="Tampilan Grid"
                            aria-pressed="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
                        </svg>
                    </button>
                    <button type="button"
                            id="btn-view-list"
                            class="min-w-[40px] min-h-[40px] rounded-lg flex items-center justify-center text-ui-muted hover:text-brand-forest transition-colors"
                            aria-label="Tampilan List"
                            aria-pressed="false">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
                            <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        {{-- ============================================================ --}}
        {{-- D. Daftar Tenant (Editorial Ticket Cards)                     --}}
        {{-- ============================================================ --}}
        <section id="daftar-tenant" aria-labelledby="heading-tenant">
            <h2 id="heading-tenant" class="sr-only">Daftar Tenant</h2>

            @if($tenants->isEmpty())
                @if(!empty($search) || ($kategori ?? 'semua') !== 'semua')
                    <div role="status"
                         aria-label="Pencarian tidak ditemukan"
                         class="ticket-card flex flex-col items-center justify-center py-10 px-4 bg-surface-default rounded-2xl text-center">
                        <div class="w-12 h-12 rounded-xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </div>
                        <h3 class="font-display text-sm font-bold text-ui-text">Hasil tidak ditemukan</h3>
                        <p class="text-xs text-ui-muted mt-1 max-w-xs">Tidak ada tenant atau menu yang cocok dengan filter Anda.</p>
                        <a href="{{ route('pembeli.index') }}"
                           class="ticket-card-sm ticket-card-press mt-4 min-h-[44px] inline-flex items-center justify-center bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all">
                            Reset Pencarian &amp; Filter
                        </a>
                    </div>
                @else
                    <div role="status"
                         aria-label="Tidak ada tenant tersedia"
                         class="ticket-card flex flex-col items-center justify-center py-10 px-4 bg-surface-default rounded-2xl text-center">
                        <div class="w-12 h-12 rounded-xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/>
                                <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
                                <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/>
                                <path d="M2 7h20"/>
                            </svg>
                        </div>
                        <h3 class="font-display text-sm font-bold text-ui-text">Belum ada tenant tersedia</h3>
                        <p class="text-xs text-ui-muted mt-1 max-w-xs">Silakan coba lagi nanti.</p>
                    </div>
                @endif
            @else
                <div id="tenant-list-container" class="grid grid-cols-2 gap-3" role="list" aria-label="Daftar tenant Sentra Kuliner">
                    @foreach($tenants as $tenant)
                        @php
                            $buka = $tenant->isBuka();
                            $menuNames = $tenant->menus->pluck('nama_menu')->implode(' ');
                            $categories = $tenant->menus->pluck('kategori')
                                ->filter()
                                ->map(fn ($k) => strtolower(trim((string) $k)))
                                ->unique()
                                ->implode(',');
                        @endphp

                        <a href="{{ route('pembeli.tenant', $tenant->id_tenant) }}"
                           role="listitem"
                           data-status="{{ $buka ? 'buka' : 'tutup' }}"
                           data-search="{{ strtolower($tenant->nama_tenant . ' ' . $menuNames) }}"
                           data-categories="{{ $categories }}"
                           class="tenant-card cursor-pointer ticket-card bg-surface-default rounded-2xl overflow-hidden flex flex-col transition-all duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-forest focus-visible:outline-offset-2 {{ $buka ? 'hover:-translate-y-0.5' : 'opacity-85 hover:opacity-100' }}"
                           aria-label="{{ $tenant->nama_tenant }}, status {{ $buka ? 'buka' : 'tutup' }}">

                            {{-- Cover Foto Tenant --}}
                            <div class="tenant-card-media relative h-28 bg-brand-ivory overflow-hidden shrink-0">
                                <x-pembeli.photo :path="$tenant->foto"
                                                 :fallback="\App\Support\PembeliTenantCover::fallbackFor($tenant->nama_tenant)"
                                                 :alt="$tenant->nama_tenant"
                                                 class="brightness-95" />
                                <div class="tenant-card-overlay absolute inset-0 bg-gradient-to-t from-black/50 via-black/10 to-transparent"></div>

                                {{-- Sticker Status Stamp --}}
                                <div class="absolute top-2 right-2">
                                    @if($buka)
                                        <span class="ticket-stamp inline-flex items-center gap-1 font-ticket-mono text-[10px] font-bold uppercase bg-state-success-bg text-state-success px-2 py-0.5 rounded-md shadow-2xs"
                                              aria-label="Status: Buka">
                                            <span class="w-1.5 h-1.5 rounded-full bg-state-success" aria-hidden="true"></span>
                                            Buka
                                        </span>
                                    @else
                                        <span class="ticket-stamp-alt inline-flex items-center gap-1 font-ticket-mono text-[10px] font-bold uppercase bg-state-danger-bg text-state-danger px-2 py-0.5 rounded-md shadow-2xs"
                                              aria-label="Status: Tutup">
                                            <span class="w-1.5 h-1.5 rounded-full bg-state-danger" aria-hidden="true"></span>
                                            Tutup
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Card Body --}}
                            <div class="tenant-card-body p-3 bg-surface-default flex-1 flex flex-col justify-between gap-2 min-w-0">
                                <div class="min-w-0">
                                    <h3 class="font-display font-bold text-sm text-ui-text leading-tight line-clamp-2">
                                        {{ $tenant->nama_tenant }}
                                    </h3>
                                    @if(filled($tenant->deskripsi))
                                        <p class="text-[11px] sm:text-xs text-ui-muted leading-snug line-clamp-2 mt-1">
                                            {{ $tenant->deskripsi }}
                                        </p>
                                    @endif
                                </div>

                                <div class="ticket-dashed pt-2 space-y-2">
                                    <p class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-brand-forest">
                                        {{ $tenant->menu_tersedia_count }} menu tersedia
                                    </p>

                                    @if($buka)
                                        <span class="ticket-card-sm ticket-card-press w-full min-h-[44px] inline-flex items-center justify-center gap-1 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-3 py-2 rounded-xl transition-all">
                                            <span>Lihat Menu</span>
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                        </span>
                                    @else
                                        <span class="w-full min-h-[44px] inline-flex items-center justify-center gap-1 bg-brand-ivory text-ui-muted border-2 border-dashed border-ui-text/30 text-xs font-semibold px-3 py-2 rounded-xl"
                                              aria-hidden="true">
                                            Sedang Tutup
                                        </span>
                                    @endif
                                </div>
                            </div>

                        </a>
                    @endforeach
                </div>

                {{-- Empty State Dinamis Hasil Filter/Instant Search --}}
                <div id="tenant-filter-empty"
                     role="status"
                     aria-live="polite"
                     class="hidden ticket-card flex flex-col items-center justify-center py-10 px-4 bg-surface-default rounded-2xl text-center mt-1">
                    <div class="w-12 h-12 rounded-xl bg-brand-ivory border-2 border-dashed border-ui-text/40 text-brand-forest flex items-center justify-center mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </div>
                    <h3 class="font-display text-sm font-bold text-ui-text">Tidak ada tenant yang sesuai</h3>
                    <p id="tenant-filter-empty-text" class="text-xs text-ui-muted mt-1 max-w-xs">
                        Coba ubah kata kunci pencarian atau reset filter.
                    </p>
                    <button type="button"
                            id="btn-reset-tenant-filter"
                            class="ticket-card-sm ticket-card-press mt-4 min-h-[44px] inline-flex items-center justify-center bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all">
                        Reset Pencarian &amp; Filter
                    </button>
                </div>
            @endif
        </section>

    </div>

@endsection
