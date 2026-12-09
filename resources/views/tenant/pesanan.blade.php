@extends('layouts.tenant')

@section('title', 'Pesanan Masuk')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ui-text">Pesanan Masuk</h1>
            <p class="text-sm text-ui-muted">Terhubung dengan modul pemesanan dan pembayaran KuponGo.</p>
        </div>
        <a href="{{ route('tenant.pesanan') }}"
           class="inline-flex min-h-11 items-center rounded-xl border border-brand-forest px-4 text-sm font-semibold text-brand-forest hover:bg-brand-forest/5">
            Muat Ulang
        </a>
    </div>

    @if($subOrders->isEmpty())
        <div class="rounded-2xl border border-ui-border bg-white p-8 text-center">
            <p class="text-base font-semibold text-ui-text">Belum ada pesanan masuk.</p>
            <p class="mt-1 text-sm text-ui-muted">Pesanan pembeli yang memilih menu dari kedai Anda akan tampil di sini.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($subOrders as $sub)
                @php
                    $payBadge = match ($sub->status_pembayaran) {
                        'sudah_dibayar' => ['Sudah Dibayar', 'bg-state-success-bg text-state-success'],
                        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                        default => ['Menunggu Pembayaran', 'bg-state-warning-bg text-state-warning'],
                    };
                    $kitchenBadge = match ($sub->status_pesanan) {
                        'diproses' => ['Diproses', 'bg-state-info-bg text-state-info'],
                        'siap_disajikan' => ['Siap Disajikan', 'bg-state-warning-bg text-state-warning'],
                        'selesai' => ['Selesai', 'bg-state-success-bg text-state-success'],
                        'dibatalkan' => ['Dibatalkan', 'bg-state-danger-bg text-state-danger'],
                        default => ['Menunggu', 'bg-brand-ivory text-ui-muted'],
                    };
                    $nextStatus = match ($sub->status_pesanan) {
                        'menunggu' => ['diproses', 'Mulai Proses'],
                        'diproses' => ['siap_disajikan', 'Siap Disajikan'],
                        'siap_disajikan' => ['selesai', 'Tandai Selesai'],
                        default => null,
                    };
                @endphp

                <article class="rounded-2xl border border-ui-border bg-white p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-ui-text">{{ $sub->kode_suborder }}</h2>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase bg-brand-ivory text-brand-forest">
                                    {{ $sub->order?->metode_pembayaran ?? '-' }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-ui-muted">
                                Master: <span class="font-mono">{{ $sub->order?->kode_order }}</span>
                                · Meja <strong class="text-ui-text">{{ $sub->order?->meja?->nomor_meja ?? '-' }}</strong>
                                @if($sub->order?->nama_pembeli)
                                    · Pemesan: <strong class="text-ui-text">{{ $sub->order->nama_pembeli }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $payBadge[1] }}">{{ $payBadge[0] }}</span>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $kitchenBadge[1] }}">{{ $kitchenBadge[0] }}</span>
                        </div>
                    </div>

                    <ul class="divide-y divide-ui-border/60 text-sm">
                        @foreach($sub->orderDetails as $detail)
                            <li class="flex items-start justify-between gap-3 py-2">
                                <div>
                                    <span class="font-semibold text-ui-text">{{ $detail->jumlah }}× {{ $detail->nama_menu }}</span>
                                    @if($detail->catatan)
                                        <p class="text-xs text-ui-muted">Catatan: {{ $detail->catatan }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-ui-text">
                                    Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ui-border pt-3">
                        <div>
                            <span class="text-xs text-ui-muted">Subtotal</span>
                            <p class="text-base font-bold tabular-nums text-brand-forest">
                                Rp {{ number_format((float) $sub->subtotal, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($sub->order?->metode_pembayaran === 'tunai' && $sub->status_pembayaran === 'menunggu_pembayaran')
                                <form method="POST" action="{{ route('order-payment.tenant.web.confirm-cash', ['subOrder' => $sub->id_suborder]) }}">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm('Konfirmasi bahwa pembayaran tunai sebesar Rp {{ number_format((float) $sub->subtotal, 0, ',', '.') }} sudah diterima?')"
                                            class="min-h-11 rounded-xl bg-brand-forest px-4 py-2 text-sm font-semibold text-white hover:bg-brand-forest-hover">
                                        Konfirmasi Pembayaran Tunai
                                    </button>
                                </form>
                            @endif

                            @if($sub->status_pembayaran === 'sudah_dibayar' && $nextStatus !== null)
                                <form method="POST" action="{{ route('order-payment.tenant.web.update-status', ['subOrder' => $sub->id_suborder]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="{{ $nextStatus[0] }}">
                                    <button type="submit"
                                            class="min-h-11 rounded-xl border border-brand-forest bg-white px-4 py-2 text-sm font-semibold text-brand-forest hover:bg-brand-forest/5">
                                        {{ $nextStatus[1] }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
