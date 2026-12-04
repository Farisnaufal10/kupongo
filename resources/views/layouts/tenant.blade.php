<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | KuponGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/tenant.js'])
    @endif
</head>
<body class="min-h-screen bg-brand-ivory text-ui-text antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-20 focus:bg-white focus:p-3">Lewati ke konten</a>
    <header class="border-b border-brand-gold/40 bg-brand-forest text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-8">
            <a href="{{ route('tenant.dashboard') }}" class="shrink-0 text-lg font-bold">Kupon<span class="text-brand-gold">Go</span></a>
            <span class="ml-auto truncate text-sm font-semibold">{{ $tenant->nama_tenant }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="min-h-11 rounded-xl border border-white/40 px-4 text-sm font-semibold hover:bg-white/10">Keluar</button>
            </form>
        </div>
    </header>
    <div class="mx-auto max-w-7xl gap-8 px-4 py-5 sm:px-8 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:py-8">
        <aside class="mb-6 lg:mb-0">
            <nav aria-label="Navigasi Tenant" class="grid grid-cols-2 gap-1 rounded-2xl border border-ui-border bg-white p-2 lg:grid-cols-1">
                @foreach ([
                    ['tenant.dashboard', ['tenant.dashboard', 'tenant.profil'], 'Dashboard'],
                    ['tenant.menu.index', ['tenant.menu.*'], 'Kelola Menu'],
                    ['tenant.pesanan', ['tenant.pesanan'], 'Pesanan'],
                    ['tenant.riwayat', ['tenant.riwayat'], 'Riwayat Transaksi'],
                ] as [$route, $patterns, $label])
                    @php($active = request()->routeIs(...$patterns))
                    <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                       @class(['flex min-h-11 items-center rounded-xl px-3 py-2 text-sm font-semibold', 'bg-brand-forest text-white' => $active, 'hover:bg-brand-ivory' => ! $active])>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <main id="konten" tabindex="-1" class="min-w-0 space-y-5">
            @if (session('success'))
                <p role="status" class="rounded-xl bg-state-success-bg p-3 text-sm text-state-success">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-xl bg-state-danger-bg p-3 text-sm text-state-danger">{{ session('error') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
