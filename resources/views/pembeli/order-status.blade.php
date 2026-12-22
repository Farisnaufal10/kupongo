@extends('layouts.pembeli')

@section('title', 'Status Pesanan ' . $order['kode_order'])
@section('header_left_brand', true)

@section('content')
    {{-- Scoped Playful Editorial / Retro Culinary styles (khusus halaman Status Pesanan) --}}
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
            transform: rotate(-2deg);
        }

        .editorial-page .ticket-stamp-alt {
            border: 1.5px solid #202923;
            transform: rotate(1.5deg);
        }

        .editorial-page .ticket-dashed {
            border-top: 2px dashed rgba(32, 41, 35, 0.28);
        }

        .editorial-page .ticket-dashed-b {
            border-bottom: 2px dashed rgba(32, 41, 35, 0.28);
        }
    </style>

@php
    $masterStatus = $order['status_pembayaran'];
    $masterBadge = match ($masterStatus) {
        'sudah_dibayar' => ['Sudah Dibayar', 'bg-state-success-bg text-state-success'],
        'sebagian_dibayar' => ['Sebagian Dibayar', 'bg-state-info-bg text-state-info'],
        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
        'kedaluwarsa' => ['Kedaluwarsa', 'bg-state-danger-bg text-state-danger'],
        default => ['Menunggu Pembayaran', 'bg-state-warning-bg text-state-warning'],
    };
    $isOrderTerminal = in_array($masterStatus, ['dibatalkan', 'kedaluwarsa'], true)
        || (
            ! empty($order['sub_orders'])
            && ! in_array($masterStatus, ['menunggu_pembayaran', 'sebagian_dibayar'], true)
            && collect($order['sub_orders'])->every(fn ($sub) => in_array($sub['status_pesanan'], ['selesai', 'dibatalkan'], true))
        );
@endphp

    <div class="editorial-page pb-4"
         id="order-status-page"
         data-order-status-url="{{ route('order-payment.web.order-status-json', ['kodeOrder' => $order['kode_order']]) }}"
         data-order-terminal="{{ $isOrderTerminal ? '1' : '0' }}">

        {{-- ============================================================ --}}
        {{-- 1. Editorial Header Pelacakan Pesanan                         --}}
        {{-- ============================================================ --}}
        <section class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-4" aria-label="Header Pelacakan Pesanan">
            <div class="bg-brand-forest text-white px-3.5 py-1.5 border-b-2 border-ui-text flex items-center justify-between gap-2">
                <span class="font-ticket-mono text-[10px] font-bold tracking-widest uppercase text-brand-gold truncate">
                    Pelacakan Pesanan &middot; D'Kupon
                </span>
                <span class="font-ticket-mono text-[10px] font-bold uppercase text-white/85 shrink-0">
                    Tiket Resmi
                </span>
            </div>

            <div class="px-4 py-3.5 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted">
                        Kode Pesanan
                    </p>
                    <h1 class="font-display text-lg sm:text-xl font-extrabold text-ui-text tabular-nums leading-tight mt-0.5 break-all">
                        {{ $order['kode_order'] }}
                    </h1>
                </div>
                <span data-master-status-badge class="ticket-stamp shrink-0 inline-flex items-center font-ticket-mono text-[10px] font-bold uppercase px-2.5 py-1 rounded-md leading-tight text-center {{ $masterBadge[1] }}">
                    {{ $masterBadge[0] }}
                </span>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- 2. Ringkasan Master Order (Nota Pesanan)                      --}}
        {{-- ============================================================ --}}
        <section class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-4" aria-label="Ringkasan Pesanan">
            <div class="bg-brand-gold/25 px-4 py-1.5 border-b-2 border-ui-text flex items-center justify-between gap-2">
                <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-widest text-ui-text">
                    Ringkasan Nota
                </span>
                <span class="font-ticket-mono text-[10px] font-bold uppercase text-brand-forest">
                    {{ strtoupper($order['metode_pembayaran']) }}
                </span>
            </div>

            <div class="p-4">
                <div class="space-y-2.5 pb-3 ticket-dashed-b">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-ui-muted font-medium">Meja</span>
                        <span class="font-ticket-mono font-bold text-brand-forest">Meja {{ $order['nomor_meja'] ?? '-' }}</span>
                    </div>
                    @if(!empty($order['nama_pembeli']))
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-ui-muted font-medium">Nama Pemesan</span>
                            <span class="font-bold text-ui-text truncate max-w-[200px]">{{ $order['nama_pembeli'] }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-ui-muted font-medium">Metode Pembayaran</span>
                        <span class="font-ticket-mono font-bold uppercase text-brand-forest">{{ $order['metode_pembayaran'] }}</span>
                    </div>
                    @if(!empty($order['catatan']))
                        <div class="flex items-start justify-between gap-4 text-xs">
                            <span class="text-ui-muted font-medium shrink-0">Catatan</span>
                            <span class="text-ui-text text-right">{{ $order['catatan'] }}</span>
                        </div>
                    @endif
                </div>

                <div class="pt-3 flex items-center justify-between gap-3">
                    <div>
                        <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted block">Total Pembayaran</span>
                        <span class="font-display text-2xl font-extrabold text-brand-forest tabular-nums leading-tight">
                            Rp&nbsp;{{ number_format((float) $order['total_harga'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-brand-ivory border-2 border-ui-text text-brand-forest flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                            <path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- 3 & 4. Panel Pembayaran QRIS / Instruksi Tunai                --}}
        {{-- ============================================================ --}}
        @if($order['metode_pembayaran'] === 'qris' && $masterStatus === 'menunggu_pembayaran')
            <section data-qris-panel class="ticket-card bg-surface-default rounded-2xl overflow-hidden mb-5 text-center" aria-label="Pembayaran QRIS Sandbox">
                <div class="bg-brand-forest text-white px-4 py-2 border-b-2 border-ui-text flex items-center justify-between gap-2">
                    <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-widest text-brand-gold">
                        Kode Pembayaran
                    </span>
                    <span class="ticket-stamp-alt font-ticket-mono text-[10px] font-bold uppercase bg-surface-default text-brand-forest px-2 py-0.5 rounded-md leading-none">
                        QRIS Sandbox
                    </span>
                </div>

                <div class="p-5">
                    <h2 class="font-display text-lg font-extrabold text-ui-text mb-1">Pembayaran QRIS Sandbox</h2>
                    <p class="text-xs text-ui-muted mb-4 leading-relaxed max-w-[280px] mx-auto">
                        Pindai QRIS berikut untuk melunasi seluruh pesanan stand sekaligus.
                    </p>

                    @if($qrSvg)
                        <div class="ticket-card-sm inline-flex p-3 rounded-2xl bg-white mb-3">
                            {!! $qrSvg !!}
                        </div>
                    @endif

                    @if(!empty($order['qris']['transaction_id']))
                        <p class="font-ticket-mono text-[11px] font-medium text-ui-muted mb-4 break-all bg-brand-ivory border border-dashed border-ui-text/30 rounded-lg px-2.5 py-1.5 inline-block max-w-full">
                            ID Transaksi: {{ $order['qris']['transaction_id'] }}
                        </p>
                    @endif

                    <div class="ticket-dashed pt-4">
                        @if(($order['qris']['status_pembayaran'] ?? '') === 'gagal')
                            <form method="POST" action="{{ route('order-payment.web.qris-retry', ['kodeOrder' => $order['kode_order']]) }}">
                                @csrf
                                <button type="submit"
                                        class="ticket-card-sm ticket-card-press min-h-[48px] w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-sm font-extrabold px-4 py-3 transition-all">
                                    Buat Ulang Transaksi QRIS
                                </button>
                            </form>
                        @elseif($canSimulateQris)
                            <form method="POST" action="{{ route('order-payment.web.qris-simulate', ['kodeOrder' => $order['kode_order']]) }}">
                                @csrf
                                <button type="submit"
                                        class="ticket-card-sm ticket-card-press min-h-[48px] w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-sm font-extrabold px-4 py-3 transition-all">
                                    Simulasikan Pembayaran QRIS Berhasil (Sandbox)
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        @elseif($order['metode_pembayaran'] === 'tunai' && in_array($masterStatus, ['menunggu_pembayaran', 'sebagian_dibayar'], true))
            <section data-tunai-panel class="ticket-card bg-state-warning-bg rounded-2xl p-4 mb-5 flex items-start gap-3 text-xs text-state-warning" aria-label="Instruksi Pembayaran Tunai">
                <span class="shrink-0 w-9 h-9 rounded-xl bg-surface-default border-2 border-ui-text text-state-warning flex items-center justify-center mt-0.5" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="12" x="2" y="6" rx="2"/>
                        <circle cx="12" cy="12" r="2"/>
                        <path d="M6 12h.01M18 12h.01"/>
                    </svg>
                </span>
                <div class="leading-relaxed min-w-0">
                    <strong class="block font-display text-sm font-extrabold text-ui-text mb-1">Instruksi Pembayaran Tunai</strong>
                    <p>
                        Silakan lakukan pembayaran tunai langsung ke kasir masing-masing tenant sesuai subtotal di bawah ini. Status akan berubah menjadi <em>Sudah Dibayar</em> setelah kasir tenant mengonfirmasi.
                    </p>
                </div>
            </section>
        @endif

        {{-- ============================================================ --}}
        {{-- 5. Rincian Sub-Order per Tenant (Kartu Tiket)                 --}}
        {{-- ============================================================ --}}
        <div class="space-y-3.5 mb-6">
            <div class="flex items-center justify-between gap-2 pb-2 border-b-2 border-dashed border-ui-text/25 px-0.5">
                <h2 class="font-display text-lg font-extrabold text-ui-text leading-none">Rincian Pesanan per Stand</h2>
                <span class="font-ticket-mono text-[10px] font-bold uppercase text-brand-forest bg-brand-gold/25 border border-ui-text/30 px-2 py-0.5 rounded-md shrink-0">
                    {{ count($order['sub_orders']) }} Stand
                </span>
            </div>

            @foreach($order['sub_orders'] as $sub)
                @php
                    $subPayBadge = match ($sub['status_pembayaran']) {
                        'sudah_dibayar' => ['Lunas', 'bg-state-success-bg text-state-success'],
                        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                        default => ['Belum Dibayar', 'bg-state-warning-bg text-state-warning'],
                    };
                    $kitchenBadge = match ($sub['status_pesanan']) {
                        'diproses' => ['Diproses', 'bg-state-info-bg text-state-info'],
                        'siap_disajikan' => ['Siap Disajikan', 'bg-state-warning-bg text-state-warning'],
                        'selesai' => ['Selesai', 'bg-state-success-bg text-state-success'],
                        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                        default => ['Menunggu Antrean', 'bg-surface-default text-ui-muted'],
                    };
                @endphp
                <article class="ticket-card bg-surface-default rounded-2xl overflow-hidden" data-suborder-kode="{{ $sub['kode_suborder'] }}">
                    {{-- Header Sub-Order Stand --}}
                    <div class="px-4 py-3 bg-brand-ivory border-b-2 border-ui-text flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-display text-sm font-extrabold text-ui-text leading-snug truncate">
                                {{ $sub['nama_tenant'] ?? 'Tenant' }}
                            </h3>
                            <p class="font-ticket-mono text-[10px] font-medium text-ui-muted mt-0.5 break-all">
                                {{ $sub['kode_suborder'] }}
                            </p>
                        </div>
                        <div class="flex flex-col items-end gap-1.5 shrink-0">
                            <span data-sub-pay-badge class="ticket-stamp px-2 py-0.5 rounded-md font-ticket-mono text-[10px] font-bold uppercase leading-none {{ $subPayBadge[1] }}">
                                {{ $subPayBadge[0] }}
                            </span>
                            <span data-sub-kitchen-badge class="px-2 py-0.5 rounded-md border border-dashed border-ui-text/35 font-ticket-mono text-[10px] font-semibold leading-none {{ $kitchenBadge[1] }}">
                                {{ $kitchenBadge[0] }}
                            </span>
                        </div>
                    </div>

                    {{-- Daftar Item --}}
                    <div class="px-4 py-1">
                        <ul class="divide-y-2 divide-dashed divide-ui-text/20 text-xs">
                            @foreach($sub['items'] as $item)
                                <li class="py-2.5 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-bold text-ui-text leading-snug">
                                            <span class="font-ticket-mono text-brand-forest mr-1">{{ $item['jumlah'] }}×</span>{{ $item['nama_menu'] }}
                                        </p>
                                        @if(!empty($item['catatan']))
                                            <p class="text-[11px] text-ui-muted mt-0.5">Catatan: {{ $item['catatan'] }}</p>
                                        @endif
                                    </div>
                                    <span class="font-display font-bold text-ui-text tabular-nums shrink-0">
                                        Rp&nbsp;{{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Subtotal Stand --}}
                    <div class="px-4 py-2.5 bg-brand-ivory ticket-dashed flex items-center justify-between gap-2 text-xs">
                        <span class="font-ticket-mono text-[10px] font-bold uppercase tracking-wide text-ui-muted">Subtotal Stand</span>
                        <span class="font-display text-sm font-extrabold text-brand-forest tabular-nums">
                            Rp&nbsp;{{ number_format((float) $sub['subtotal'], 0, ',', '.') }}
                        </span>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- ============================================================ --}}
        {{-- 6. Tombol Tindakan                                            --}}
        {{-- ============================================================ --}}
        <div class="grid grid-cols-2 gap-3 pb-2">
            <a href="{{ route('order-payment.web.order-status', ['kodeOrder' => $order['kode_order']]) }}"
               class="ticket-card-sm ticket-card-press min-h-[46px] flex items-center justify-center rounded-xl bg-surface-default text-brand-forest font-display text-xs sm:text-sm font-bold px-3 py-2.5 hover:bg-brand-ivory transition-all text-center">
                Muat Ulang Status
            </a>
            <a href="{{ route('pembeli.index') }}"
               class="ticket-card-sm ticket-card-press min-h-[46px] flex items-center justify-center rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white font-display text-xs sm:text-sm font-bold px-3 py-2.5 transition-all text-center">
                Pesan Lagi
            </a>
        </div>

    </div>
@endsection
