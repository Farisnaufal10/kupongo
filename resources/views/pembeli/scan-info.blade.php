@extends('layouts.pembeli')

@section('title', 'Pindai QR Meja')
@section('hide_nav', true)

@section('content')
    <div class="py-4">
        <section class="bg-surface-default rounded-2xl border border-ui-border p-6 shadow-xs text-center" aria-labelledby="scan-qr-heading">
            <div class="w-16 h-16 rounded-2xl bg-brand-forest/10 text-brand-forest flex items-center justify-center mx-auto mb-4 border border-brand-forest/15" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="5" height="5" x="3" y="3" rx="1"/>
                    <rect width="5" height="5" x="16" y="3" rx="1"/>
                    <rect width="5" height="5" x="3" y="16" rx="1"/>
                    <path d="M21 16h-3a2 2 0 0 0-2 2v3"/>
                    <path d="M21 21v.01"/>
                    <path d="M12 7v3a2 2 0 0 1-2 2H7"/>
                    <path d="M3 12h.01"/>
                    <path d="M12 3h.01"/>
                    <path d="M12 16v.01"/>
                    <path d="M16 12h1"/>
                    <path d="M21 12v.01"/>
                    <path d="M12 21v-1"/>
                </svg>
            </div>

            <span class="inline-block text-[11px] font-bold tracking-wider uppercase text-brand-gold bg-brand-gold/10 px-3 py-1 rounded-full mb-2">
                Sentra Kuliner D'Kupon
            </span>

            <h1 id="scan-qr-heading" class="text-xl font-extrabold text-ui-text tracking-tight">
                Pindai QR Code Meja
            </h1>
            <p class="text-xs text-ui-muted mt-1.5 leading-relaxed max-w-[300px] mx-auto">
                Untuk mulai memesan tanpa login, silakan pindai QR Code resmi KuponGo yang tersedia di meja Anda.
            </p>

            {{-- Langkah Pemesanan --}}
            <ol class="mt-6 text-left space-y-3 bg-brand-ivory/80 rounded-2xl p-4 border border-ui-border/80">
                <li class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-brand-forest text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div>
                        <p class="text-xs font-bold text-ui-text">Temukan QR Code di Meja</p>
                        <p class="text-xs text-ui-muted leading-relaxed">Gunakan kamera ponsel atau aplikasi pemindai QR pada stiker meja.</p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-brand-forest text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div>
                        <p class="text-xs font-bold text-ui-text">Isi Nama Pemesan</p>
                        <p class="text-xs text-ui-muted leading-relaxed">Masukkan nama Anda tanpa perlu mendaftar atau login.</p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-brand-forest text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div>
                        <p class="text-xs font-bold text-ui-text">Pesan Multi-Tenant</p>
                        <p class="text-xs text-ui-muted leading-relaxed">Pilih menu dari berbagai stand kuliner dalam satu keranjang.</p>
                    </div>
                </li>
            </ol>

            {{-- Aksi lanjutan jika ternyata sudah punya sesi meja aktif --}}
            @if($activeMeja)
                <div class="mt-5 pt-4 border-t border-ui-border">
                    @if($namaPembeli !== '')
                        <a href="{{ route('pembeli.index') }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-sm">
                            <span>Lanjut Memesan (Meja {{ $activeMeja->nomor_meja }})</span>
                        </a>
                    @else
                        <a href="{{ route('pembeli.identitas') }}"
                           class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-sm">
                            <span>Isi Nama Pemesan (Meja {{ $activeMeja->nomor_meja }})</span>
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
