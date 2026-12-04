@extends('layouts.tenant')

@section('title', 'Dashboard Tenant')

@section('content')
    <h1 class="text-2xl font-bold">Dashboard Tenant</h1>
    <section class="rounded-2xl border border-ui-border bg-white p-5 sm:p-6">
        <h2 class="text-lg font-bold">{{ $tenant->nama_tenant }}</h2>
        @if ($tenant->deskripsi)
            <p class="mt-1 text-sm text-ui-muted">{{ $tenant->deskripsi }}</p>
        @endif
        <div class="mt-5 border-t border-ui-border pt-4">
            <h3 class="font-semibold">Status operasional toko</h3>
            <x-tenant.switch :url="route('tenant.status')" field="status_operasional"
                :checked="$tenant->isBuka()" label="Toko buka" on="Buka" off="Tutup" on-value="buka" off-value="tutup" />
        </div>
    </section>
@endsection
