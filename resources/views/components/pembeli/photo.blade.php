@props([
    'path' => null,
    'fallback' => 'images/pembeli/menu-default.jpg',
    'alt' => '',
    'loading' => 'lazy',
])

@php
    $fallbackUrl = asset($fallback);
    $imageUrl = $fallbackUrl;

    if (is_string($path)) {
        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');

        $isSafeRelativePath = $cleanPath !== ''
            && ! str_contains($cleanPath, '..')
            && ! str_contains($cleanPath, "\0")
            && ! preg_match('#^(?:[a-z][a-z0-9+\-.]*:|//)#i', $cleanPath)
            && preg_match('#^[a-zA-Z0-9/_\-.]+\.(?:jpg|jpeg|png|webp|gif)$#i', $cleanPath);

        if ($isSafeRelativePath) {
            $imageUrl = asset('storage/' . $cleanPath);
        }
    }
@endphp

<img src="{{ $imageUrl }}"
     alt="{{ $alt }}"
     loading="{{ $loading }}"
     decoding="async"
     @if($loading === 'eager') fetchpriority="high" @endif
     data-fallback-src="{{ $fallbackUrl }}"
     onerror="if (!this.dataset.fallbackApplied) { this.dataset.fallbackApplied = '1'; this.src = this.dataset.fallbackSrc; }"
     {{ $attributes->class('w-full h-full object-cover object-center') }}>
