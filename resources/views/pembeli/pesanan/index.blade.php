@extends('layouts.pembeli')

@section('title', 'Pesanan Aktif')
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Pesanan Aktif) --}}
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

        .editorial-page .font-display {
            font-family: 'Bricolage Grotesque', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }

        .editorial-page .font-ticket-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        }

        .editorial-page .ticket-card {
            border: 2px solid #202923;
            box-shadow: 3px 3px 0 #202923;
        }

        .editorial-page .ticket-card-sm {
            border: 2px solid #202923;
            box-shadow: 2px 2px 0 #202923;
        }

        .editorial-page .ticket-card-press:active {
            transform: translate(2px, 2px);
            box-shadow: 1px 1px 0 #202923;
        }

        .editorial-page .ticket-stamp {
            border: 1.5px solid #202923;
            transform: rotate(-1.8deg);
        }

        .editorial-page .ticket-dashed {
            border-top: 2px dashed rgba(32, 41, 35, 0.28);
        }

        .editorial-page .ticket-dashed-b {
            border-bottom: 2px dashed rgba(32, 41, 35, 0.28);
        }
    </style>

    <div class="editorial-page pb-4" id="pesanan-aktif-page">

        {{-- ============================================================ --}}
        {{-- 1. Header Halaman Pesanan Aktif + Tombol Riwayat Pesanan      --}}
        {{-- ============================================================ --}}
        <section class="flex items-start justify-between gap-3 mb-4 pb-3 ticket-dashed-b" aria-label="Header Pesanan Aktif">
            <div class="min-w-0">
                <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-widest text-brand-forest bg-brand-gold/25 border border-ui-text/30 px-2 py-0.5 rounded-md inline-block mb-1.5">
                    Pantau Progres
                </span>
                <h1 class="font-display text-2xl font-extrabold text-ui-text leading-tight">
                    Pesanan Aktif
                </h1>
                <p class="text-xs text-ui-muted mt-0.5 leading-snug">
                    Pantau status pembayaran dan dapur tiap stand.
                </p>
            </div>

            <a href="{{ route('pembeli.pesanan.riwayat') }}"
               class="ticket-card-sm ticket-card-press shrink-0 min-h-[42px] inline-flex items-center gap-1.5 rounded-xl bg-surface-default hover:bg-brand-ivory text-brand-forest font-display text-xs font-extrabold px-3 py-2 transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M12 7v5l4 2"/>
                </svg>
                <span>Riwayat Pesanan</span>
                @if($riwayatCount > 0)
                    <span class="font-ticket-mono text-[10px] font-bold bg-brand-forest text-white px-1.5 py-0.5 rounded-md leading-none">
                        {{ $riwayatCount }}
                    </span>
                @endif
            </a>
        </section>

        {{-- ============================================================ --}}
        {{-- 2. Daftar Master Order Aktif / Empty State                    --}}
        {{-- ============================================================ --}}
        @if($orders->isEmpty())
            <section class="ticket-card bg-surface-default rounded-2xl p-6 text-center" aria-label="Belum Ada Pesanan Aktif">
                <div class="ticket-card-sm w-14 h-14 bg-brand-ivory text-brand-forest rounded-2xl flex items-center justify-center mx-auto mb-3.5" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                </div>
                <h2 class="font-display text-lg font-extrabold text-ui-text mb-1">Belum Ada Pesanan Aktif</h2>
                <p class="text-xs text-ui-muted leading-relaxed max-w-[260px] mx-auto mb-5">
                    Pesanan yang sedang menunggu pembayaran atau diproses dapur akan tampil di sini setelah checkout pada sesi ini.
                </p>
                <div class="space-y-2.5">
                    <a href="{{ route('pembeli.index') }}"
                       class="ticket-card-sm ticket-card-press min-h-[46px] flex items-center justify-center w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-sm font-extrabold px-4 py-2.5 transition-all">
                        Jelajahi Tenant
                    </a>
                    @if($riwayatCount > 0)
                        <a href="{{ route('pembeli.pesanan.riwayat') }}"
                           class="ticket-card-sm ticket-card-press min-h-[44px] flex items-center justify-center w-full rounded-xl bg-brand-ivory hover:bg-surface-default text-brand-forest font-display text-xs font-extrabold px-4 py-2.5 transition-all">
                            Lihat Riwayat Pesanan ({{ $riwayatCount }})
                        </a>
                    @endif
                </div>
            </section>
        @else
            <div class="space-y-4">
                @foreach($orders as $order)
                    @php
                        $masterBadge = match ($order->status_pembayaran) {
                            \App\Models\Order::STATUS_SUDAH_DIBAYAR => ['Sudah Dibayar', 'bg-state-success-bg text-state-success'],
                            \App\Models\Order::STATUS_SEBAGIAN_DIBAYAR => ['Sebagian Dibayar', 'bg-state-info-bg text-state-info'],
                            \App\Models\Order::STATUS_DIBATALKAN => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                            \App\Models\Order::STATUS_KEDALUWARSA => ['Kedaluwarsa', 'bg-state-danger-bg text-state-danger'],
                            default => ['Menunggu Pembayaran', 'bg-state-warning-bg text-state-warning'],
                        };
                    @endphp
                    <article class="ticket-card bg-surface-default rounded-2xl overflow-hidden"
                             data-kode-order="{{ $order->kode_order }}"
                             data-order-status-url="{{ route('order-payment.web.order-status-json', ['kodeOrder' => $order->kode_order]) }}"
                             data-order-terminal="0">
                        {{-- Strip Atas Tiket --}}
                        <div class="bg-brand-forest text-white px-3.5 py-1.5 border-b-2 border-ui-text flex items-center justify-between gap-2">
                            <span class="font-ticket-mono text-[10px] font-bold tracking-widest uppercase text-brand-gold truncate">
                                Meja {{ $order->meja?->nomor_meja ?? '-' }}
                            </span>
                            @if($order->waktu_pesan)
                                <span class="font-ticket-mono text-[10px] font-medium text-white/90 shrink-0">
                                    {{ $order->waktu_pesan->format('d M Y · H:i') }}
                                </span>
                            @endif
                        </div>

                        {{-- Informasi Utama Master Order --}}
                        <div class="px-4 py-3.5">
                            <div class="flex items-start justify-between gap-2.5 pb-3 ticket-dashed-b">
                                <div class="min-w-0">
                                    <p class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted">
                                        Kode Order
                                    </p>
                                    <h2 class="font-display text-base font-extrabold text-ui-text tabular-nums leading-tight mt-0.5 break-all">
                                        {{ $order->kode_order }}
                                    </h2>
                                </div>
                                <span data-master-status-badge class="ticket-stamp shrink-0 inline-flex items-center font-ticket-mono text-[10px] font-bold uppercase px-2 py-1 rounded-md leading-tight text-center {{ $masterBadge[1] }}">
                                    {{ $masterBadge[0] }}
                                </span>
                            </div>

                            {{-- Progres Sub-Order per Tenant --}}
                            @if($order->subOrders->isNotEmpty())
                                <div class="pt-3 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted">
                                            Progres per Stand
                                        </span>
                                        <span class="font-ticket-mono text-[10px] font-bold text-brand-forest">
                                            {{ $order->subOrders->count() }} Stand
                                        </span>
                                    </div>

                                    @foreach($order->subOrders as $sub)
                                        @php
                                            $subPayBadge = match ($sub->status_pembayaran) {
                                                \App\Models\SubOrder::STATUS_PEMBAYARAN_SUDAH => ['Lunas', 'bg-state-success-bg text-state-success'],
                                                \App\Models\SubOrder::STATUS_PEMBAYARAN_DIBATALKAN => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                                                default => ['Belum Dibayar', 'bg-state-warning-bg text-state-warning'],
                                            };
                                            $kitchenBadge = match ($sub->status_pesanan) {
                                                \App\Models\SubOrder::STATUS_PESANAN_DIPROSES => ['Diproses', 'bg-state-info-bg text-state-info'],
                                                \App\Models\SubOrder::STATUS_PESANAN_SIAP => ['Siap Disajikan', 'bg-state-warning-bg text-state-warning'],
                                                \App\Models\SubOrder::STATUS_PESANAN_SELESAI => ['Selesai', 'bg-state-success-bg text-state-success'],
                                                \App\Models\SubOrder::STATUS_PESANAN_DIBATALKAN => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                                                default => ['Menunggu Antrean', 'bg-surface-default text-ui-muted'],
                                            };
                                        @endphp
                                        <div class="bg-brand-ivory border-2 border-ui-text/80 rounded-xl p-3" data-kode-suborder="{{ $sub->kode_suborder }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <h3 class="font-display text-sm font-extrabold text-ui-text leading-snug truncate">
                                                        {{ $sub->tenant?->nama_tenant ?? 'Tenant' }}
                                                    </h3>
                                                    <p class="font-ticket-mono text-[10px] font-medium text-ui-muted mt-0.5 break-all">
                                                        {{ $sub->kode_suborder }}
                                                    </p>
                                                </div>
                                                <span class="font-display text-xs font-extrabold text-brand-forest tabular-nums shrink-0">
                                                    Rp&nbsp;{{ number_format((float) $sub->subtotal, 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <div class="mt-2 pt-2 border-t border-dashed border-ui-text/25 flex flex-wrap items-center gap-1.5">
                                                <span data-sub-pay-badge class="px-2 py-0.5 rounded-md border border-ui-text/40 font-ticket-mono text-[10px] font-bold uppercase leading-none {{ $subPayBadge[1] }}">
                                                    {{ $subPayBadge[0] }}
                                                </span>
                                                <span data-sub-kitchen-badge class="px-2 py-0.5 rounded-md border border-dashed border-ui-text/40 font-ticket-mono text-[10px] font-semibold leading-none {{ $kitchenBadge[1] }}">
                                                    {{ $kitchenBadge[0] }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Total & Tombol Detail Status --}}
                            <div class="mt-3.5 pt-3 ticket-dashed flex items-center justify-between gap-3">
                                <div>
                                    <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted block">
                                        Total Pembayaran
                                    </span>
                                    <span class="font-display text-lg font-extrabold text-brand-forest tabular-nums leading-tight">
                                        Rp&nbsp;{{ number_format((float) $order->total_harga, 0, ',', '.') }}
                                    </span>
                                </div>
                                <a href="{{ route('order-payment.web.order-status', ['kodeOrder' => $order->kode_order]) }}"
                                   class="ticket-card-sm ticket-card-press shrink-0 min-h-[44px] inline-flex items-center justify-center rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-xs font-extrabold px-3.5 py-2 transition-all">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

    </div>
@endsection
