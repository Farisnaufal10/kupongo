@extends('layouts.pembeli')

@section('title', 'Status Pesanan ' . $order['kode_order'])

@section('content')
@php
    $masterStatus = $order['status_pembayaran'];
    $masterBadge = match ($masterStatus) {
        'sudah_dibayar' => ['Sudah Dibayar', 'bg-state-success-bg text-state-success'],
        'sebagian_dibayar' => ['Sebagian Dibayar', 'bg-state-info-bg text-state-info'],
        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
        'kedaluwarsa' => ['Kedaluwarsa', 'bg-state-danger-bg text-state-danger'],
        default => ['Menunggu Pembayaran', 'bg-state-warning-bg text-state-warning'],
    };
@endphp

    <div class="mb-4 flex items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-ui-muted">Pelacakan Pesanan</p>
            <h1 class="text-xl font-bold text-ui-text tabular-nums">{{ $order['kode_order'] }}</h1>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $masterBadge[1] }}">
            {{ $masterBadge[0] }}
        </span>
    </div>

    {{-- Ringkasan Master Order --}}
    <section class="bg-surface-default rounded-3xl border border-ui-border p-4 shadow-sm mb-4 space-y-2.5">
        <div class="flex items-center justify-between text-xs">
            <span class="text-ui-muted">Meja</span>
            <span class="font-bold text-brand-forest">Meja {{ $order['nomor_meja'] ?? '-' }}</span>
        </div>
        @if(!empty($order['nama_pembeli']))
            <div class="flex items-center justify-between text-xs">
                <span class="text-ui-muted">Nama Pemesan</span>
                <span class="font-semibold text-ui-text">{{ $order['nama_pembeli'] }}</span>
            </div>
        @endif
        <div class="flex items-center justify-between text-xs">
            <span class="text-ui-muted">Metode Pembayaran</span>
            <span class="font-bold uppercase text-brand-forest">{{ $order['metode_pembayaran'] }}</span>
        </div>
        @if(!empty($order['catatan']))
            <div class="flex items-start justify-between gap-4 text-xs">
                <span class="text-ui-muted shrink-0">Catatan</span>
                <span class="text-ui-text text-right">{{ $order['catatan'] }}</span>
            </div>
        @endif
        <div class="pt-2.5 border-t border-ui-border flex items-center justify-between">
            <span class="text-xs font-semibold text-ui-muted">Total Pembayaran</span>
            <span class="text-lg font-extrabold text-brand-forest tabular-nums">
                Rp&nbsp;{{ number_format((float) $order['total_harga'], 0, ',', '.') }}
            </span>
        </div>
    </section>

    {{-- Panel Pembayaran QRIS / Tunai --}}
    @if($order['metode_pembayaran'] === 'qris' && $masterStatus === 'menunggu_pembayaran')
        <section class="bg-surface-default rounded-3xl border border-ui-border p-5 shadow-sm mb-4 text-center">
            <h2 class="text-sm font-bold text-ui-text mb-1">Pembayaran QRIS Sandbox</h2>
            <p class="text-xs text-ui-muted mb-4">
                Pindai QRIS berikut untuk melunasi seluruh pesanan stand sekaligus.
            </p>

            @if($qrSvg)
                <div class="inline-flex p-3 rounded-2xl border border-ui-border bg-white mb-3">
                    {!! $qrSvg !!}
                </div>
            @endif

            @if(!empty($order['qris']['transaction_id']))
                <p class="text-[11px] font-mono text-ui-muted mb-4">
                    ID Transaksi: {{ $order['qris']['transaction_id'] }}
                </p>
            @endif

            @if(($order['qris']['status_pembayaran'] ?? '') === 'gagal')
                <form method="POST" action="{{ route('order-payment.web.qris-retry', ['kodeOrder' => $order['kode_order']]) }}">
                    @csrf
                    <button type="submit"
                            class="min-h-[44px] w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-4 py-2.5 transition-colors">
                        Buat Ulang Transaksi QRIS
                    </button>
                </form>
            @elseif($canSimulateQris)
                <form method="POST" action="{{ route('order-payment.web.qris-simulate', ['kodeOrder' => $order['kode_order']]) }}">
                    @csrf
                    <button type="submit"
                            class="min-h-[44px] w-full rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-4 py-2.5 transition-colors">
                        Simulasikan Pembayaran QRIS Berhasil (Sandbox)
                    </button>
                </form>
            @endif
        </section>
    @elseif($order['metode_pembayaran'] === 'tunai' && in_array($masterStatus, ['menunggu_pembayaran', 'sebagian_dibayar'], true))
        <section class="bg-state-warning-bg border border-state-warning/25 rounded-2xl p-4 mb-4 text-xs text-state-warning leading-relaxed">
            <strong class="block font-bold mb-1">Instruksi Pembayaran Tunai</strong>
            Silakan lakukan pembayaran tunai langsung ke kasir masing-masing tenant sesuai subtotal di bawah ini. Status akan berubah menjadi <em>Sudah Dibayar</em> setelah kasir tenant mengonfirmasi.
        </section>
    @endif

    {{-- Rincian Sub-Order per Tenant --}}
    <div class="space-y-3 mb-6">
        <h2 class="text-sm font-bold text-ui-text">Rincian Pesanan per Stand</h2>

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
                    default => ['Menunggu Antrean', 'bg-brand-ivory text-ui-muted'],
                };
            @endphp
            <article class="bg-surface-default rounded-2xl border border-ui-border p-4 shadow-xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-ui-text">{{ $sub['nama_tenant'] ?? 'Tenant' }}</h3>
                        <p class="text-[11px] font-mono text-ui-muted">{{ $sub['kode_suborder'] }}</p>
                    </div>
                    <div class="flex flex-wrap justify-end gap-1.5">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $subPayBadge[1] }}">
                            {{ $subPayBadge[0] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $kitchenBadge[1] }}">
                            {{ $kitchenBadge[0] }}
                        </span>
                    </div>
                </div>

                <ul class="divide-y divide-ui-border/60 text-xs">
                    @foreach($sub['items'] as $item)
                        <li class="py-2 flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-ui-text">{{ $item['jumlah'] }}× {{ $item['nama_menu'] }}</p>
                                @if(!empty($item['catatan']))
                                    <p class="text-[11px] text-ui-muted">Catatan: {{ $item['catatan'] }}</p>
                                @endif
                            </div>
                            <span class="font-semibold text-ui-text tabular-nums shrink-0">
                                Rp&nbsp;{{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="pt-2 border-t border-ui-border/70 flex items-center justify-between text-xs">
                    <span class="text-ui-muted font-medium">Subtotal Stand</span>
                    <span class="font-bold text-brand-forest tabular-nums">
                        Rp&nbsp;{{ number_format((float) $sub['subtotal'], 0, ',', '.') }}
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Aksi Navigasi --}}
    <div class="grid grid-cols-2 gap-3 pb-4">
        <a href="{{ route('order-payment.web.order-status', ['kodeOrder' => $order['kode_order']]) }}"
           class="min-h-[44px] flex items-center justify-center rounded-xl border border-brand-forest text-brand-forest text-xs font-bold px-4 py-2.5 hover:bg-brand-forest/5 transition-colors">
            Muat Ulang Status
        </a>
        <a href="{{ route('pembeli.index') }}"
           class="min-h-[44px] flex items-center justify-center rounded-xl bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-4 py-2.5 transition-colors">
            Pesan Lagi
        </a>
    </div>
@endsection
