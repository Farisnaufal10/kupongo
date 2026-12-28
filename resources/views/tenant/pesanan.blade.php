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
                                <form method="POST"
                                      action="{{ route('order-payment.tenant.web.confirm-cash', ['subOrder' => $sub->id_suborder]) }}"
                                      data-confirm-cash-form
                                      data-order-code="{{ $sub->kode_suborder }}"
                                      data-payment-amount="Rp {{ number_format((float) $sub->subtotal, 0, ',', '.') }}"
                                      data-payment-method="Tunai">
                                    @csrf
                                    <button type="submit"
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

    {{-- Custom Modal Konfirmasi Pembayaran Tunai --}}
    <div id="cash-confirm-modal"
         class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="cash-confirm-modal-title">
        {{-- Overlay --}}
        <div id="cash-confirm-backdrop"
             class="fixed inset-0 bg-ui-text/50 backdrop-blur-xs transition-opacity"
             aria-hidden="true"></div>

        {{-- Dialog Panel --}}
        <div class="relative z-10 w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border border-ui-border bg-white p-5 sm:p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-ivory border border-brand-gold/40 text-brand-forest" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="12" x="2" y="6" rx="2"/>
                            <circle cx="12" cy="12" r="2"/>
                            <path d="M6 12h.01M18 12h.01"/>
                        </svg>
                    </span>
                    <h2 id="cash-confirm-modal-title" class="text-lg font-bold text-brand-forest leading-snug">
                        Konfirmasi Pembayaran Tunai
                    </h2>
                </div>
                <button type="button"
                        id="cash-confirm-close"
                        class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl text-ui-muted hover:bg-brand-ivory hover:text-ui-text transition-colors"
                        aria-label="Tutup modal">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div class="mt-4 rounded-xl border border-ui-border bg-brand-ivory p-4 space-y-2.5 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-ui-muted">Nomor Pesanan</span>
                    <span id="cash-confirm-order-code" class="font-mono font-bold text-ui-text text-right break-all">-</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-ui-muted">Metode Pembayaran</span>
                    <span id="cash-confirm-method" class="rounded-full bg-white border border-ui-border px-2.5 py-0.5 text-xs font-bold text-brand-forest">Tunai</span>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-ui-border pt-2.5">
                    <span class="font-semibold text-ui-text">Nominal Pembayaran</span>
                    <span id="cash-confirm-amount" class="text-base font-extrabold tabular-nums text-brand-forest">Rp 0</span>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-ui-text">
                Apakah uang tunai tersebut benar-benar sudah Anda terima dari pembeli?
            </p>

            <div class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button type="button"
                        id="cash-confirm-cancel"
                        class="min-h-11 w-full sm:w-auto rounded-xl border border-ui-border bg-white px-4 py-2.5 text-sm font-semibold text-ui-text hover:bg-brand-ivory transition-colors">
                    Batal
                </button>
                <button type="button"
                        id="cash-confirm-submit"
                        class="min-h-11 w-full sm:w-auto rounded-xl bg-brand-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-forest-hover transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                    Ya, Pembayaran Diterima
                </button>
            </div>
        </div>
    </div>
@endsection
