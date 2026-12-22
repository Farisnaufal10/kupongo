<?php

namespace App\Support;

/**
 * Menyediakan pemetaan gambar cover lokal berbasis produk untuk masing-masing Tenant
 * pada Modul Pembeli ketika kolom tenants.foto masih kosong atau file belum tersedia.
 *
 * Foto yang diunggah langsung melalui dashboard Pengelola/Tenant selalu diprioritaskan
 * oleh komponen <x-pembeli.photo>.
 */
class PembeliTenantCover
{
    public const DEFAULT_FALLBACK = 'images/pembeli/tenant-banner.jpg';

    /**
     * @var array<string, string>
     */
    private const TENANT_COVERS = [
        "soto betawi d'kupon" => 'images/pembeli/tenants/soto-betawi-dkupon.svg',
        "kopi & es d'kupon" => 'images/pembeli/tenants/kopi-es-dkupon.svg',
        'ayam geprek nusantara' => 'images/pembeli/tenants/ayam-geprek-nusantara.svg',
        'mie ayam pak jaya' => 'images/pembeli/tenants/mie-ayam-pak-jaya.svg',
        'rice bowl corner' => 'images/pembeli/tenants/rice-bowl-corner.svg',
        'martabak manis 88' => 'images/pembeli/tenants/martabak-manis-88.svg',
        'fresh juice bar' => 'images/pembeli/tenants/fresh-juice-bar.svg',
        'dimsum house' => 'images/pembeli/tenants/dimsum-house.svg',
    ];

    public static function fallbackFor(?string $namaTenant): string
    {
        $normalized = strtolower(trim((string) $namaTenant));
        $candidate = self::TENANT_COVERS[$normalized] ?? null;

        if ($candidate !== null && is_file(public_path($candidate))) {
            return $candidate;
        }

        return self::DEFAULT_FALLBACK;
    }
}
