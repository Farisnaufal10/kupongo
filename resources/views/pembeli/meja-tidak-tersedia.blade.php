@extends('layouts.pembeli')

@section('title', 'Meja Tidak Tersedia')
@section('hide_nav', true)

@section('content')
    <div class="py-4">
        <section class="bg-surface-default rounded-2xl border border-ui-border p-6 shadow-xs text-center" aria-labelledby="meja-tidak-tersedia-heading">
            <div class="w-16 h-16 rounded-2xl bg-state-danger-bg text-state-danger flex items-center justify-center mx-auto mb-4 border border-state-danger/20" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="m15 9-6 6"/>
                    <path d="m9 9 6 6"/>
                </svg>
            </div>

            <span class="inline-block text-[11px] font-bold tracking-wider uppercase text-brand-gold bg-brand-gold/10 px-3 py-1 rounded-full mb-2">
                Sentra Kuliner D'Kupon
            </span>

            <h1 id="meja-tidak-tersedia-heading" class="text-xl font-extrabold text-ui-text tracking-tight">
                Meja Tidak Tersedia
            </h1>
            <p class="text-sm text-ui-muted mt-2 leading-relaxed max-w-[300px] mx-auto">
                Silakan menuju meja lain atau hubungi petugas.
            </p>

            @if($activeMeja)
                <div class="mt-6 pt-4 border-t border-ui-border">
                    <p class="text-xs text-ui-muted mb-3">
                        Sesi pemesanan Anda di <strong class="text-ui-text">Meja {{ $activeMeja->nomor_meja }}</strong> masih aktif.
                    </p>
                    @if($namaPembeli !== '')
                        <a href="{{ route('pembeli.index') }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-sm">
                            <span>Kembali ke Meja {{ $activeMeja->nomor_meja }}</span>
                        </a>
                    @else
                        <a href="{{ route('pembeli.identitas') }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-sm">
                            <span>Lanjutkan di Meja {{ $activeMeja->nomor_meja }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
