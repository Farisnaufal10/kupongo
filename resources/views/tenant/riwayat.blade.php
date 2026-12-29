@extends('layouts.tenant')

@section('title', 'Riwayat Transaksi')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ui-text">Riwayat Transaksi</h1>
        <p class="text-sm text-ui-muted">Ringkasan transaksi terhubung dengan modul pembayaran KuponGo.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-ui-border bg-white p-5">
            <p class="text-xs font-medium text-ui-muted">Total Transaksi Lunas</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-brand-forest">{{ $totalTransaksiLunas }}</p>
        </div>
        <div class="rounded-2xl border border-ui-border bg-white p-5">
            <p class="text-xs font-medium text-ui-muted">Total Pendapatan Valid</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-brand-forest">
                Rp {{ number_format($totalOmzet, 0, ',', '.') }}
            </p>
        </div>
    </div>

    @if($riwayat->isEmpty())
        <div class="rounded-2xl border border-ui-border bg-white p-8 text-center">
            <p class="text-base font-semibold text-ui-text">Belum ada riwayat transaksi lunas.</p>
            <p class="mt-1 text-sm text-ui-muted">Transaksi QRIS atau tunai yang sudah dikonfirmasi akan tercatat di sini.</p>
        </div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-ui-border bg-white">
            <table class="min-w-full divide-y divide-ui-border text-sm">
                <thead class="bg-brand-ivory text-left text-xs font-semibold text-ui-muted">
                    <tr>
                        <th class="px-4 py-3">Kode Sub-Order</th>
                        <th class="px-4 py-3">Meja / Pembeli</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ui-border">
                    @foreach($riwayat as $row)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-ui-text">{{ $row->kode_suborder }}</td>
                            <td class="px-4 py-3 text-xs text-ui-text">
                                Meja {{ $row->order?->meja?->nomor_meja ?? '-' }}
                                @if($row->order?->nama_pembeli)
                                    · {{ $row->order->nama_pembeli }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold uppercase text-brand-forest">
                                {{ $row->order?->metode_pembayaran ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-state-success-bg px-2.5 py-0.5 text-xs font-bold text-state-success">
                                    Sudah Dibayar
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-ui-text">
                                Rp {{ number_format((float) $row->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($riwayat->hasPages())
            <nav aria-label="Halaman riwayat transaksi" class="flex flex-wrap items-center gap-4 text-sm">
                @if ($riwayat->previousPageUrl())
                    <a class="inline-flex min-h-11 items-center font-semibold text-brand-forest underline" href="{{ $riwayat->previousPageUrl() }}">Sebelumnya</a>
                @endif
                <span>Halaman {{ $riwayat->currentPage() }} dari {{ $riwayat->lastPage() }}</span>
                @if ($riwayat->nextPageUrl())
                    <a class="inline-flex min-h-11 items-center font-semibold text-brand-forest underline" href="{{ $riwayat->nextPageUrl() }}">Berikutnya</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
