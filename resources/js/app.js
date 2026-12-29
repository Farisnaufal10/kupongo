/**
 * KuponGo — Mobile Redesign JS
 * Menangani interaksi keranjang AJAX, real-time instant search,
 * quick filter pills, toast notifications, dan modal navigasi bawah.
 */

const CSRF = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ---------------------------------------------------------------------------
// 1. Toast Notification Helper
// ---------------------------------------------------------------------------

function showToast(message, type = 'success') {
    document.querySelectorAll('.kg-toast').forEach(el => el.remove());

    const toast = document.createElement('div');
    toast.className = [
        'kg-toast',
        'fixed bottom-20 left-1/2 -translate-x-1/2 z-50',
        'max-w-[340px] w-[calc(100%-2.5rem)]',
        'flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-xl',
        'text-xs font-bold tracking-tight',
        'transition-all duration-300 opacity-0 translate-y-3',
        type === 'success'
            ? 'bg-brand-forest text-white border border-brand-gold/40'
            : 'bg-state-danger text-white border border-white/20',
    ].join(' ');

    const iconWrapper = document.createElement('span');
    iconWrapper.className = `w-6 h-6 rounded-full ${type === 'success' ? 'bg-brand-gold/20 text-brand-gold' : 'bg-white/20 text-white'} flex items-center justify-center shrink-0`;

    const iconSvg = type === 'success'
        ? '<polyline points="20 6 9 17 4 12"/>'
        : '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>';

    iconWrapper.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2.8"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            ${iconSvg}
        </svg>
    `;

    const messageSpan = document.createElement('span');
    messageSpan.className = 'truncate flex-1 leading-tight';
    messageSpan.textContent = String(message ?? '');

    toast.append(iconWrapper, messageSpan);

    document.body.appendChild(toast);

    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-y-3');
        });
    });

    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-3');
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}

// ---------------------------------------------------------------------------
// 2. Badge Keranjang Header & Navigasi Bawah
// ---------------------------------------------------------------------------

function updateCartBadge(count) {
    const badges = [
        document.getElementById('cart-badge'),
        document.getElementById('nav-cart-badge'),
    ];

    badges.forEach(badge => {
        if (!badge) return;
        if (count <= 0) {
            badge.textContent = '';
            badge.classList.add('hidden');
        } else {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.remove('hidden');
        }
    });
}

function formatRupiah(amount) {
    return 'Rp\u00a0' + Number(amount).toLocaleString('id-ID', { minimumFractionDigits: 0 });
}

function handleContextRedirect(res, data) {
    if (res.status === 403 && data?.redirect_url) {
        showToast(data.message ?? 'Sesi meja tidak valid.', 'error');
        setTimeout(() => {
            window.location.href = data.redirect_url;
        }, 900);
        return true;
    }
    return false;
}

function extractErrorMessage(data, fallback = 'Permintaan tidak dapat diproses.') {
    if (data?.errors && typeof data.errors === 'object') {
        const firstField = Object.values(data.errors)[0];
        if (Array.isArray(firstField) && firstField.length > 0) {
            return String(firstField[0]);
        }
    }
    if (typeof data?.message === 'string' && data.message.trim() !== '') {
        return data.message;
    }
    return fallback;
}

async function requestCartJson(url, method, payload = null, timeoutMs = 10000) {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), timeoutMs);

    try {
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF(),
                'Accept': 'application/json',
            },
            signal: controller.signal,
        };

        if (payload !== null) {
            options.body = JSON.stringify(payload);
        }

        const res = await fetch(url, options);
        const contentType = res.headers.get('content-type') ?? '';
        const isJson = contentType.includes('application/json');
        const data = isJson ? await res.json().catch(() => null) : null;

        if (res.status === 403) {
            if (handleContextRedirect(res, data)) {
                return {
                    ok: false,
                    handled: true,
                    status: 403,
                    data,
                    message: data?.message ?? 'Sesi meja tidak valid.',
                };
            }
            return {
                ok: false,
                status: 403,
                data,
                message: extractErrorMessage(data, 'Akses tidak diizinkan.'),
            };
        }

        if (res.status === 419) {
            const expiredMsg = 'Sesi halaman kedaluwarsa. Memuat ulang halaman...';
            showToast(expiredMsg, 'error');
            setTimeout(() => {
                window.location.reload();
            }, 1100);
            return {
                ok: false,
                handled: true,
                status: 419,
                data,
                message: expiredMsg,
            };
        }

        if (res.status === 422) {
            return {
                ok: false,
                status: 422,
                data,
                message: extractErrorMessage(data, 'Data yang dikirim tidak valid.'),
            };
        }

        if (res.status >= 500) {
            return {
                ok: false,
                status: res.status,
                data,
                message: 'Terjadi gangguan pada server. Silakan coba lagi beberapa saat.',
            };
        }

        if (!res.ok || !isJson || !data) {
            return {
                ok: false,
                status: res.status,
                data,
                message: extractErrorMessage(data, 'Gagal memproses permintaan keranjang.'),
            };
        }

        if (data.ok === false) {
            return {
                ok: false,
                status: res.status,
                data,
                message: extractErrorMessage(data, 'Permintaan keranjang gagal.'),
            };
        }

        return {
            ok: true,
            status: res.status,
            data,
            message: data.message ?? 'Berhasil.',
        };
    } catch (err) {
        const isTimeout = err?.name === 'AbortError';
        return {
            ok: false,
            status: 0,
            data: null,
            message: isTimeout
                ? 'Permintaan terlalu lama. Periksa koneksi Anda dan coba lagi.'
                : 'Koneksi bermasalah. Silakan coba lagi.',
        };
    } finally {
        clearTimeout(timeoutId);
    }
}

// ---------------------------------------------------------------------------
// 3. Tambah ke Keranjang AJAX (Tombol .add-to-cart-btn)
// ---------------------------------------------------------------------------

document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.add-to-cart-btn');
    if (!btn || btn.dataset.loading === 'true') return;
    btn.dataset.loading = 'true';

    const idMenu = btn.dataset.menuId;
    const namaMenu = btn.dataset.menuNama ?? 'Menu';
    const originalContent = btn.innerHTML;

    btn.innerHTML = `
        <svg class="w-3.5 h-3.5 animate-spin mx-auto text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
        </svg>
    `;
    btn.disabled = true;

    try {
        const result = await requestCartJson('/keranjang/tambah', 'POST', {
            id_menu: Number(idMenu),
        });

        if (!result.ok) {
            if (!result.handled) {
                showToast(result.message, 'error');
            }
            return;
        }

        updateCartBadge(result.data.cart_count);
        showToast(`${namaMenu} ditambahkan ke keranjang`, 'success');
    } finally {
        btn.innerHTML = originalContent;
        btn.disabled = false;
        delete btn.dataset.loading;
    }
});

// ---------------------------------------------------------------------------
// 4. Interaksi Halaman Keranjang (Stepper, Hapus, Catatan, Kosongkan)
// ---------------------------------------------------------------------------

async function handleCartQuantityChange(btn, delta) {
    if (!btn || btn.dataset.loading === 'true') return;

    const idMenu = Number(btn.dataset.menuId);
    const row = btn.closest('.cart-item-row');
    const jumlahEl = document.querySelector(`.cart-jumlah[data-menu-id="${idMenu}"]`);
    const jumlahSaat = jumlahEl ? Number(jumlahEl.textContent) : 1;

    if (delta > 0 && jumlahSaat >= 99) {
        showToast('Jumlah maksimal per item adalah 99.', 'error');
        return;
    }

    const jumlahBaru = Math.max(0, Math.min(jumlahSaat + delta, 99));
    const stepperBtns = row ? row.querySelectorAll('.cart-decrease-btn, .cart-increase-btn') : [btn];
    const originalContent = btn.innerHTML;

    stepperBtns.forEach(b => {
        b.dataset.loading = 'true';
        b.disabled = true;
    });
    btn.classList.add('opacity-60', 'cursor-wait');
    btn.innerHTML = `
        <svg class="w-3.5 h-3.5 animate-spin text-brand-forest" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
        </svg>
    `;

    try {
        const result = await requestCartJson('/keranjang/jumlah', 'PATCH', {
            id_menu: idMenu,
            jumlah: jumlahBaru,
        });

        if (!result.ok) {
            if (!result.handled) {
                showToast(result.message, 'error');
            }
            return;
        }

        const data = result.data;
        updateCartBadge(data.cart_count);

        if (jumlahBaru <= 0) {
            row?.remove();
            checkAndCleanupEmptyGroups();
            if (data.cart_count === 0) renderDynamicEmptyCart();
            showToast('Item dihapus dari keranjang.', 'success');
        } else {
            if (jumlahEl) jumlahEl.textContent = jumlahBaru;
            refreshItemSubtotal(idMenu, jumlahBaru);
        }

        updateGrandTotalDisplay(data.grand_total);
    } finally {
        btn.innerHTML = originalContent;
        btn.classList.remove('opacity-60', 'cursor-wait');
        stepperBtns.forEach(b => {
            b.disabled = false;
            delete b.dataset.loading;
        });
    }
}

// Kurangi & Tambah Jumlah
document.addEventListener('click', (e) => {
    const decreaseBtn = e.target.closest('.cart-decrease-btn');
    if (decreaseBtn) {
        handleCartQuantityChange(decreaseBtn, -1);
        return;
    }

    const increaseBtn = e.target.closest('.cart-increase-btn');
    if (increaseBtn) {
        handleCartQuantityChange(increaseBtn, 1);
    }
});

// Hapus Item
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.cart-hapus-btn');
    if (!btn || btn.dataset.loading === 'true') return;
    btn.dataset.loading = 'true';

    const idMenu = Number(btn.dataset.menuId);
    const originalContent = btn.innerHTML;
    btn.disabled = true;
    btn.classList.add('opacity-60', 'cursor-wait');
    btn.innerHTML = `
        <svg class="w-4 h-4 animate-spin text-state-danger" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
        </svg>
    `;

    try {
        const result = await requestCartJson('/keranjang/hapus', 'DELETE', {
            id_menu: idMenu,
        });

        if (!result.ok) {
            if (!result.handled) {
                showToast(result.message, 'error');
            }
            return;
        }

        const data = result.data;
        updateCartBadge(data.cart_count);
        document.querySelector(`.cart-item-row[data-menu-id="${idMenu}"]`)?.remove();
        checkAndCleanupEmptyGroups();
        updateGrandTotalDisplay(data.grand_total);
        if (data.is_empty) {
            renderDynamicEmptyCart();
        }
        showToast(data.message ?? 'Item dihapus dari keranjang.', 'success');
    } finally {
        btn.innerHTML = originalContent;
        btn.disabled = false;
        btn.classList.remove('opacity-60', 'cursor-wait');
        delete btn.dataset.loading;
    }
});

// Update Catatan (Autosave saat input blur atau change)
document.addEventListener('change', async (e) => {
    const input = e.target.closest('.cart-catatan');
    if (!input || input.dataset.loading === 'true') return;

    const idMenu = Number(input.dataset.menuId);
    const catatan = input.value;
    const lastSaved = input.dataset.lastSaved ?? input.defaultValue ?? '';

    if (catatan === lastSaved) return;

    input.dataset.loading = 'true';
    input.readOnly = true;
    input.classList.add('opacity-70');

    try {
        const result = await requestCartJson('/keranjang/catatan', 'PATCH', {
            id_menu: idMenu,
            catatan,
        });

        if (!result.ok) {
            if (!result.handled) {
                showToast(result.message, 'error');
            }
            return;
        }

        input.dataset.lastSaved = catatan;
        showToast(result.data?.message ?? 'Catatan disimpan.', 'success');
    } finally {
        input.readOnly = false;
        input.classList.remove('opacity-70');
        delete input.dataset.loading;
    }
});

// Kosongkan Keranjang (Cegah double-submit)
document.addEventListener('submit', (e) => {
    const form = e.target.closest('#form-kosongkan');
    if (!form) return;

    if (form.dataset.submitting === 'true') {
        e.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
        submitBtn.innerHTML = `
            <svg class="w-3.5 h-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
            </svg>
            <span>Mengosongkan...</span>
        `;
    }
});

function refreshItemSubtotal(idMenu, jumlah) {
    const row = document.querySelector(`.cart-item-row[data-menu-id="${idMenu}"]`);
    if (!row) return;

    const harga = Number(row.dataset.harga);
    const subEl = row.querySelector('.cart-item-subtotal');
    if (subEl) subEl.textContent = formatRupiah(harga * jumlah);

    const group = row.closest('.cart-tenant-group');
    if (!group) return;

    let tenantTotal = 0;
    group.querySelectorAll('.cart-item-row').forEach(r => {
        const h = Number(r.dataset.harga);
        const j = Number(r.querySelector('.cart-jumlah')?.textContent ?? 1);
        tenantTotal += h * j;
    });

    const tenantSubEl = group.querySelector('.cart-subtotal-tenant');
    if (tenantSubEl) tenantSubEl.textContent = formatRupiah(tenantTotal);
}

function updateGrandTotalDisplay(amount) {
    const el = document.getElementById('cart-grand-total');
    if (el) el.textContent = formatRupiah(amount);
}

function checkAndCleanupEmptyGroups() {
    document.querySelectorAll('.cart-tenant-group').forEach(group => {
        if (group.querySelectorAll('.cart-item-row').length === 0) {
            group.remove();
        }
    });
}

function renderDynamicEmptyCart() {
    const container = document.getElementById('cart-container');
    if (container) {
        container.innerHTML = `
            <div role="status" aria-label="Keranjang kosong" class="flex flex-col items-center justify-center py-12 px-4 bg-surface-default rounded-3xl border border-ui-border text-center shadow-xs my-3">
                <div class="w-16 h-16 rounded-2xl bg-ui-border/40 text-ui-muted flex items-center justify-center mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-ui-text">Keranjang kosong</h3>
                <p class="text-xs text-ui-muted mt-1 max-w-[240px]">Tambahkan menu dari tenant terlebih dahulu.</p>
                <a href="/menu" class="mt-5 min-h-[44px] inline-flex items-center gap-2 bg-brand-forest hover:bg-brand-forest-hover text-white text-xs font-bold px-5 py-2.5 rounded-full transition-all shadow-md">
                    <span>Pilih Menu</span>
                </a>
            </div>
        `;
    }
    document.getElementById('cart-footer')?.remove();
}

// ---------------------------------------------------------------------------
// 5. Instant Search & Quick Filter Chips
// ---------------------------------------------------------------------------

const searchForm = document.getElementById('search-form');
const searchInput = document.getElementById('search-input');
const clearSearchBtn = document.getElementById('btn-clear-search-input');

function getActiveTenantFilter() {
    const activePill = document.querySelector('.filter-pill-btn[aria-selected="true"]');
    return activePill?.dataset.kategori ?? 'semua';
}

function setActiveTenantFilterPill(filterValue) {
    document.querySelectorAll('.filter-pill-btn').forEach(btn => {
        const isActive = btn.dataset.kategori === filterValue;
        btn.classList.add('bg-surface-default');
        btn.classList.toggle('text-brand-forest', isActive);
        btn.classList.toggle('font-bold', isActive);
        btn.classList.toggle('text-ui-text', !isActive);
        btn.classList.toggle('font-semibold', !isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
}

function applyTenantFilters() {
    const query = (searchInput?.value ?? '').toLowerCase().trim();
    const activeKategori = getActiveTenantFilter();

    if (clearSearchBtn) {
        const hasServerSearch = searchForm?.dataset.hasServerSearch === 'true';
        clearSearchBtn.classList.toggle('hidden', query === '' && !hasServerSearch);
    }

    const tenantCards = document.querySelectorAll('.tenant-card');
    let visibleTenants = 0;

    tenantCards.forEach(card => {
        const searchText = (card.dataset.search ?? '').toLowerCase();
        const categories = (card.dataset.categories ?? '').split(',').filter(Boolean);
        const matchesQuery = query === '' || searchText.includes(query);
        const matchesKategori = activeKategori === 'semua' || categories.includes(activeKategori);
        const isVisible = matchesQuery && matchesKategori;

        card.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleTenants++;
    });

    const tenantCounter = document.getElementById('tenant-counter');
    if (tenantCounter) {
        tenantCounter.textContent = `${visibleTenants} Tenant`;
    }

    const tenantEmptyEl = document.getElementById('tenant-filter-empty');
    const tenantEmptyText = document.getElementById('tenant-filter-empty-text');
    if (tenantEmptyEl) {
        const showEmpty = tenantCards.length > 0 && visibleTenants === 0;
        tenantEmptyEl.classList.toggle('hidden', !showEmpty);

        if (showEmpty && tenantEmptyText) {
            if (query !== '' && activeKategori !== 'semua') {
                tenantEmptyText.textContent = `Tidak ada tenant kategori ${activeKategori} yang cocok dengan pencarian Anda.`;
            } else if (activeKategori !== 'semua') {
                tenantEmptyText.textContent = `Saat ini tidak ada tenant dengan menu kategori ${activeKategori}.`;
            } else {
                tenantEmptyText.textContent = 'Tidak ada tenant yang cocok dengan kata kunci pencarian Anda.';
            }
        }
    }
}

// Toggle Grid View / List View (Default: Grid View)
const btnViewGrid = document.getElementById('btn-view-grid');
const btnViewList = document.getElementById('btn-view-list');
const tenantListContainer = document.getElementById('tenant-list-container');

function setTenantViewMode(mode) {
    if (!tenantListContainer || !btnViewGrid || !btnViewList) return;
    const isList = mode === 'list';

    tenantListContainer.classList.toggle('grid-cols-2', !isList);
    tenantListContainer.classList.toggle('grid-cols-1', isList);

    document.querySelectorAll('.tenant-card').forEach(card => {
        card.classList.toggle('flex-col', !isList);
        card.classList.toggle('flex-row', isList);

        const media = card.querySelector('.tenant-card-media');
        if (media) {
            media.classList.toggle('h-28', !isList);
            media.classList.toggle('w-28', isList);
            media.classList.toggle('h-auto', isList);
            media.classList.toggle('min-h-[118px]', isList);
        }
    });

    btnViewGrid.classList.toggle('bg-[#DCE9DF]', !isList);
    btnViewGrid.classList.toggle('text-brand-forest', !isList);
    btnViewGrid.classList.toggle('text-ui-muted', isList);
    btnViewGrid.setAttribute('aria-pressed', !isList ? 'true' : 'false');

    btnViewList.classList.toggle('bg-[#DCE9DF]', isList);
    btnViewList.classList.toggle('text-brand-forest', isList);
    btnViewList.classList.toggle('text-ui-muted', !isList);
    btnViewList.setAttribute('aria-pressed', isList ? 'true' : 'false');
}

btnViewGrid?.addEventListener('click', () => setTenantViewMode('grid'));
btnViewList?.addEventListener('click', () => setTenantViewMode('list'));

function resetTenantSearchAndFilter() {
    if (searchForm?.dataset.hasServerSearch === 'true' && searchForm.dataset.resetUrl) {
        window.location.href = searchForm.dataset.resetUrl;
        return;
    }

    if (searchInput) {
        searchInput.value = '';
    }
    setActiveTenantFilterPill('semua');
    applyTenantFilters();
}

if (searchInput) {
    searchInput.addEventListener('input', applyTenantFilters);
}

if (clearSearchBtn) {
    clearSearchBtn.addEventListener('click', () => {
        if (searchForm?.dataset.hasServerSearch === 'true' && searchForm.dataset.resetUrl) {
            window.location.href = searchForm.dataset.resetUrl;
            return;
        }
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        applyTenantFilters();
    });
}

document.addEventListener('click', (e) => {
    const pill = e.target.closest('.filter-pill-btn');
    if (pill) {
        setActiveTenantFilterPill(pill.dataset.kategori ?? 'semua');
        applyTenantFilters();
        return;
    }

    if (e.target.closest('#btn-reset-tenant-filter')) {
        resetTenantSearchAndFilter();
    }
});

// Real-time filter di tenant page
const filterMenuInput = document.getElementById('filter-menu-input');
const clearMenuFilterBtn = document.getElementById('btn-clear-menu-filter');

function applyMenuFilter() {
    const query = (filterMenuInput?.value ?? '').toLowerCase().trim();
    const menuCards = document.querySelectorAll('.menu-card');
    let visibleCount = 0;

    if (clearMenuFilterBtn) {
        clearMenuFilterBtn.classList.toggle('hidden', query === '');
    }

    menuCards.forEach(card => {
        const nama = (card.dataset.menuNama ?? '').toLowerCase();
        const isVisible = query === '' || nama.includes(query);
        card.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
    });

    const counter = document.getElementById('menu-counter');
    if (counter) {
        counter.textContent = `Menampilkan ${visibleCount} menu`;
    }

    const menuEmptyEl = document.getElementById('menu-filter-empty');
    if (menuEmptyEl) {
        menuEmptyEl.classList.toggle('hidden', !(menuCards.length > 0 && visibleCount === 0));
    }
}

if (filterMenuInput) {
    filterMenuInput.addEventListener('input', applyMenuFilter);
}

clearMenuFilterBtn?.addEventListener('click', () => {
    if (filterMenuInput) {
        filterMenuInput.value = '';
        filterMenuInput.focus();
    }
    applyMenuFilter();
});

document.getElementById('btn-reset-menu-filter')?.addEventListener('click', () => {
    if (filterMenuInput) {
        filterMenuInput.value = '';
        filterMenuInput.focus();
    }
    applyMenuFilter();
});

// ---------------------------------------------------------------------------
// 6. Sinkronisasi Status Pesanan Tenant -> Pembeli (AJAX Polling 5 Detik)
// ---------------------------------------------------------------------------

const ORDER_POLL_INTERVAL_MS = 5000;
const ORDER_POLL_TIMEOUT_MS = 8000;

const ORDER_BADGE_CLASSES = [
    'bg-state-success-bg', 'text-state-success',
    'bg-state-info-bg', 'text-state-info',
    'bg-state-warning-bg', 'text-state-warning',
    'bg-state-danger-bg', 'text-state-danger',
    'bg-surface-default', 'text-ui-muted',
];

const ORDER_MASTER_STATUS_MAP = {
    sudah_dibayar: ['Sudah Dibayar', ['bg-state-success-bg', 'text-state-success']],
    sebagian_dibayar: ['Sebagian Dibayar', ['bg-state-info-bg', 'text-state-info']],
    dibatalkan: ['Dibatalkan', ['bg-state-danger-bg', 'text-state-danger']],
    kedaluwarsa: ['Kedaluwarsa', ['bg-state-danger-bg', 'text-state-danger']],
    menunggu_pembayaran: ['Menunggu Pembayaran', ['bg-state-warning-bg', 'text-state-warning']],
};

const ORDER_SUB_PAY_STATUS_MAP = {
    sudah_dibayar: ['Lunas', ['bg-state-success-bg', 'text-state-success']],
    dibatalkan: ['Dibatalkan', ['bg-state-danger-bg', 'text-state-danger']],
    menunggu_pembayaran: ['Belum Dibayar', ['bg-state-warning-bg', 'text-state-warning']],
};

const ORDER_SUB_KITCHEN_STATUS_MAP = {
    diproses: ['Diproses', ['bg-state-info-bg', 'text-state-info']],
    siap_disajikan: ['Siap Disajikan', ['bg-state-warning-bg', 'text-state-warning']],
    selesai: ['Selesai', ['bg-state-success-bg', 'text-state-success']],
    dibatalkan: ['Dibatalkan', ['bg-state-danger-bg', 'text-state-danger']],
    menunggu: ['Menunggu Antrean', ['bg-surface-default', 'text-ui-muted']],
};

function applyOrderBadge(el, statusMap, statusKey, fallbackKey) {
    if (!el) return;
    const entry = statusMap[statusKey] || statusMap[fallbackKey];
    if (!entry) return;

    const [label, nextClasses] = entry;
    if (el.textContent.trim() !== label) {
        el.textContent = label;
    }
    el.classList.remove(...ORDER_BADGE_CLASSES);
    el.classList.add(...nextClasses);
}

function applyOrderContainerStatus(container, data, subCardAttr) {
    if (!container || !data || data.ok !== true) return null;

    const masterStatus = typeof data.status_pembayaran === 'string'
        ? data.status_pembayaran
        : 'menunggu_pembayaran';

    applyOrderBadge(
        container.querySelector('[data-master-status-badge]'),
        ORDER_MASTER_STATUS_MAP,
        masterStatus,
        'menunggu_pembayaran'
    );

    const subOrders = Array.isArray(data.sub_orders) ? data.sub_orders : [];
    const subCards = Array.from(container.querySelectorAll(`[${subCardAttr}]`));

    subOrders.forEach((sub) => {
        if (!sub || typeof sub.kode_suborder !== 'string' || sub.kode_suborder === '') return;

        const card = subCards.find((el) => el.getAttribute(subCardAttr) === sub.kode_suborder);
        if (!card) return;

        applyOrderBadge(
            card.querySelector('[data-sub-pay-badge]'),
            ORDER_SUB_PAY_STATUS_MAP,
            sub.status_pembayaran,
            'menunggu_pembayaran'
        );
        applyOrderBadge(
            card.querySelector('[data-sub-kitchen-badge]'),
            ORDER_SUB_KITCHEN_STATUS_MAP,
            sub.status_pesanan,
            'menunggu'
        );
    });

    if (data.is_terminal === true) {
        container.dataset.orderTerminal = '1';
    }

    return { masterStatus, subOrders, isTerminal: data.is_terminal === true };
}

async function fetchOrderStatusJson(statusUrl) {
    if (!statusUrl) {
        return { authError: false, data: null };
    }

    const controller = new AbortController();
    const timeoutId = window.setTimeout(() => controller.abort(), ORDER_POLL_TIMEOUT_MS);

    try {
        const response = await fetch(statusUrl, {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            signal: controller.signal,
        });

        if (response.status === 401 || response.status === 403 || response.status === 419) {
            return { authError: true, data: null };
        }

        if (!response.ok) {
            return { authError: false, data: null };
        }

        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            return { authError: false, data: null };
        }

        const data = await response.json();
        return { authError: false, data };
    } catch {
        // Biarkan error jaringan/timeout sementara tanpa merusak tampilan halaman.
        return { authError: false, data: null };
    } finally {
        window.clearTimeout(timeoutId);
    }
}

// 6A. Polling pada halaman Detail Status Pesanan (/pembeli/pesanan/{kodeOrder})
const orderStatusPage = document.getElementById('order-status-page');

if (orderStatusPage) {
    const statusUrl = orderStatusPage.dataset.orderStatusUrl || '';
    let pollTimerId = null;
    let isFetchingStatus = false;
    let pollingStopped = orderStatusPage.dataset.orderTerminal === '1';

    function stopOrderPolling() {
        pollingStopped = true;
        if (pollTimerId !== null) {
            window.clearInterval(pollTimerId);
            pollTimerId = null;
        }
    }

    function syncPaymentPanels(masterStatus, subOrders) {
        const qrisPanel = orderStatusPage.querySelector('[data-qris-panel]');
        if (qrisPanel && masterStatus !== 'menunggu_pembayaran') {
            qrisPanel.classList.add('hidden');
        }

        const tunaiPanel = orderStatusPage.querySelector('[data-tunai-panel]');
        if (tunaiPanel) {
            const hasUnpaidSubOrder = Array.isArray(subOrders) && subOrders.some(
                (sub) => sub && sub.status_pembayaran === 'menunggu_pembayaran'
            );
            const isClosed = masterStatus === 'dibatalkan' || masterStatus === 'kedaluwarsa';
            const allPaid = masterStatus === 'sudah_dibayar' && !hasUnpaidSubOrder;

            if (isClosed || allPaid) {
                tunaiPanel.classList.add('hidden');
            }
        }
    }

    async function fetchOrderStatus() {
        if (pollingStopped || isFetchingStatus || document.hidden || statusUrl === '') {
            return;
        }

        isFetchingStatus = true;
        try {
            const result = await fetchOrderStatusJson(statusUrl);
            if (result.authError) {
                stopOrderPolling();
                return;
            }

            const applied = applyOrderContainerStatus(orderStatusPage, result.data, 'data-suborder-kode');
            if (!applied) return;

            syncPaymentPanels(applied.masterStatus, applied.subOrders);
            if (applied.isTerminal) {
                stopOrderPolling();
            }
        } finally {
            isFetchingStatus = false;
        }
    }

    function startOrderPolling() {
        if (pollingStopped || statusUrl === '' || pollTimerId !== null) {
            return;
        }
        pollTimerId = window.setInterval(fetchOrderStatus, ORDER_POLL_INTERVAL_MS);
    }

    if (!pollingStopped && statusUrl !== '') {
        startOrderPolling();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                if (pollTimerId !== null) {
                    window.clearInterval(pollTimerId);
                    pollTimerId = null;
                }
            } else if (!pollingStopped) {
                fetchOrderStatus();
                startOrderPolling();
            }
        });
    }
}

// 6B. Polling pada halaman Daftar Pesanan Aktif (/pesanan)
const pesananAktifPage = document.getElementById('pesanan-aktif-page');

if (pesananAktifPage) {
    const batchStatusUrl = (pesananAktifPage.dataset.batchStatusUrl || '').trim();
    const orderCards = Array.from(pesananAktifPage.querySelectorAll('article[data-kode-order][data-order-status-url]'));
    let activePollTimerId = null;
    let isFetchingActiveOrders = false;
    let activePollingStopped = orderCards.length === 0;

    function getPendingOrderCards() {
        return orderCards.filter(
            (card) => card.dataset.orderTerminal !== '1' && (card.dataset.orderStatusUrl || '') !== ''
        );
    }

    function stopActiveOrdersPolling() {
        activePollingStopped = true;
        if (activePollTimerId !== null) {
            window.clearInterval(activePollTimerId);
            activePollTimerId = null;
        }
    }

    async function fetchActiveOrdersStatus() {
        if (activePollingStopped || isFetchingActiveOrders || document.hidden) {
            return;
        }

        const pendingCards = getPendingOrderCards();
        if (pendingCards.length === 0) {
            stopActiveOrdersPolling();
            return;
        }

        isFetchingActiveOrders = true;
        try {
            let shouldStopAll = false;

            if (batchStatusUrl !== '') {
                const codes = pendingCards
                    .map((card) => (card.dataset.kodeOrder || '').trim())
                    .filter((code) => code !== '');

                if (codes.length > 0) {
                    const separator = batchStatusUrl.includes('?') ? '&' : '?';
                    const requestUrl = `${batchStatusUrl}${separator}codes=${encodeURIComponent(codes.join(','))}`;
                    const result = await fetchOrderStatusJson(requestUrl);

                    if (result.authError) {
                        shouldStopAll = true;
                    } else if (result.ok && result.data?.orders) {
                        pendingCards.forEach((card) => {
                            const kode = (card.dataset.kodeOrder || '').trim();
                            const orderData = result.data.orders[kode];
                            if (orderData) {
                                applyOrderContainerStatus(card, orderData, 'data-kode-suborder');
                            }
                        });
                    }
                }
            } else {
                const results = await Promise.allSettled(
                    pendingCards.map((card) => fetchOrderStatusJson(card.dataset.orderStatusUrl || ''))
                );

                results.forEach((settled, idx) => {
                    if (settled.status !== 'fulfilled') return;
                    const result = settled.value;
                    if (result.authError) {
                        shouldStopAll = true;
                        return;
                    }
                    applyOrderContainerStatus(pendingCards[idx], result.data, 'data-kode-suborder');
                });
            }

            if (shouldStopAll || getPendingOrderCards().length === 0) {
                stopActiveOrdersPolling();
            }
        } finally {
            isFetchingActiveOrders = false;
        }
    }

    function startActiveOrdersPolling() {
        if (activePollingStopped || activePollTimerId !== null) {
            return;
        }
        if (getPendingOrderCards().length === 0) {
            stopActiveOrdersPolling();
            return;
        }
        activePollTimerId = window.setInterval(fetchActiveOrdersStatus, ORDER_POLL_INTERVAL_MS);
    }

    if (!activePollingStopped) {
        startActiveOrdersPolling();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                if (activePollTimerId !== null) {
                    window.clearInterval(activePollTimerId);
                    activePollTimerId = null;
                }
            } else if (!activePollingStopped) {
                fetchActiveOrdersStatus();
                startActiveOrdersPolling();
            }
        });
    }
}

// ---------------------------------------------------------------------------
// 7. Navigasi Kartu Menu & Halaman Detail Menu (/menu/tenant/{id}/menu/{id})
// ---------------------------------------------------------------------------

const pembeliScrollContainer = document.getElementById('pembeli-scroll-container');
const isMobileAppShellActive = () => (
    Boolean(pembeliScrollContainer)
    && window.getComputedStyle(pembeliScrollContainer).overflowY === 'auto'
);

if (document.getElementById('pembeli-app-shell')) {
    document.addEventListener('focusout', (e) => {
        if (e.target instanceof Element && e.target.matches('input, textarea, select') && isMobileAppShellActive()) {
            window.setTimeout(() => {
                if (window.scrollY !== 0 || window.scrollX !== 0) {
                    window.scrollTo(0, 0);
                }
            }, 60);
        }
    });
}

const tenantMenuListContainer = document.getElementById('menu-list-container');

if (tenantMenuListContainer) {
    const tenantId = tenantMenuListContainer.dataset.tenantId || '';
    const stateStorageKey = tenantId ? `kupongo_tenant_state_${tenantId}` : '';

    // Pulihkan filter pencarian & posisi scroll saat kembali dari Detail Menu
    if (stateStorageKey) {
        try {
            const rawState = window.sessionStorage.getItem(stateStorageKey);
            if (rawState) {
                window.sessionStorage.removeItem(stateStorageKey);
                const parsedState = JSON.parse(rawState);
                if (parsedState && typeof parsedState === 'object') {
                    if (typeof parsedState.query === 'string' && filterMenuInput && parsedState.query !== '') {
                        filterMenuInput.value = parsedState.query;
                        applyMenuFilter();
                    }
                    if (typeof parsedState.scrollY === 'number' && parsedState.scrollY > 0) {
                        window.requestAnimationFrame(() => {
                            if (isMobileAppShellActive()) {
                                pembeliScrollContainer.scrollTo({ top: parsedState.scrollY, behavior: 'instant' });
                            } else {
                                window.scrollTo({ top: parsedState.scrollY, behavior: 'instant' });
                            }
                        });
                    }
                }
            }
        } catch {
            // Abaikan error sessionStorage pada mode private browser
        }
    }

    function saveTenantMenuListState() {
        if (!stateStorageKey) return;
        try {
            window.sessionStorage.setItem(stateStorageKey, JSON.stringify({
                scrollY: isMobileAppShellActive() ? pembeliScrollContainer.scrollTop : window.scrollY,
                query: filterMenuInput?.value ?? '',
            }));
        } catch {
            // Abaikan error sessionStorage
        }
    }

    tenantMenuListContainer.addEventListener('click', (e) => {
        if (e.target.closest('.add-to-cart-btn') || e.target.closest('button:disabled')) {
            return;
        }

        const link = e.target.closest('.menu-detail-link');
        if (link) {
            saveTenantMenuListState();
            return;
        }

        const card = e.target.closest('.menu-card[data-menu-detail-url]');
        if (card) {
            saveTenantMenuListState();
            const targetUrl = card.dataset.menuDetailUrl;
            if (targetUrl) {
                window.location.href = targetUrl;
            }
        }
    });
}

const menuDetailPage = document.getElementById('menu-detail-page');

if (menuDetailPage) {
    const idMenu = Number(menuDetailPage.dataset.menuId || 0);
    const namaMenu = menuDetailPage.dataset.menuNama || 'Menu';
    const hargaMenu = Number(menuDetailPage.dataset.menuHarga || 0);
    const menuTersedia = menuDetailPage.dataset.menuTersedia === '1';
    const tenantBuka = menuDetailPage.dataset.tenantBuka === '1';
    const bisaPesan = menuTersedia && tenantBuka;

    const btnBackToTenant = document.getElementById('btn-back-to-tenant');
    const catatanEl = document.getElementById('menu-detail-catatan');
    const qtyEl = document.getElementById('menu-detail-qty');
    const btnMinus = document.getElementById('btn-detail-minus');
    const btnPlus = document.getElementById('btn-detail-plus');
    const btnAdd = document.getElementById('btn-detail-add-to-cart');
    const btnAddLabel = document.getElementById('btn-detail-add-label');

    let selectedQty = 1;

    function syncDetailPageQuantity() {
        selectedQty = Math.max(1, Math.min(99, selectedQty));
        if (qtyEl) qtyEl.textContent = String(selectedQty);
        if (btnMinus) btnMinus.disabled = !bisaPesan || selectedQty <= 1;
        if (btnPlus) btnPlus.disabled = !bisaPesan || selectedQty >= 99;

        if (bisaPesan && btnAddLabel) {
            btnAddLabel.textContent = `Tambahkan ke Keranjang \u00b7 ${formatRupiah(hargaMenu * selectedQty)}`;
        }
    }

    syncDetailPageQuantity();

    btnBackToTenant?.addEventListener('click', (e) => {
        const tenantId = btnBackToTenant.dataset.tenantId || '';
        const expectedPrefix = `${window.location.origin}/menu/tenant/${tenantId}`;
        if (tenantId && document.referrer && document.referrer.startsWith(expectedPrefix)) {
            e.preventDefault();
            window.history.back();
        }
    });

    btnMinus?.addEventListener('click', () => {
        if (bisaPesan && selectedQty > 1) {
            selectedQty -= 1;
            syncDetailPageQuantity();
        }
    });

    btnPlus?.addEventListener('click', () => {
        if (bisaPesan && selectedQty < 99) {
            selectedQty += 1;
            syncDetailPageQuantity();
        }
    });

    btnAdd?.addEventListener('click', async () => {
        if (!bisaPesan || btnAdd.dataset.loading === 'true') return;

        btnAdd.dataset.loading = 'true';
        btnAdd.disabled = true;
        const previousLabel = btnAddLabel ? btnAddLabel.textContent : 'Tambahkan ke Keranjang';
        if (btnAddLabel) btnAddLabel.textContent = 'Menambahkan...';

        try {
            const catatan = (catatanEl?.value ?? '').trim();
            const payload = {
                id_menu: idMenu,
                jumlah: selectedQty,
            };
            if (catatan !== '') {
                payload.catatan = catatan;
            }

            const result = await requestCartJson('/keranjang/tambah', 'POST', payload);
            if (!result.ok) {
                if (!result.handled) {
                    showToast(result.message, 'error');
                }
                return;
            }

            updateCartBadge(result.data.cart_count);
            showToast(`${selectedQty}\u00d7 ${namaMenu} ditambahkan ke keranjang`, 'success');
        } finally {
            delete btnAdd.dataset.loading;
            btnAdd.disabled = !bisaPesan;
            if (btnAddLabel) btnAddLabel.textContent = previousLabel;
            syncDetailPageQuantity();
        }
    });
}

// ---------------------------------------------------------------------------
// 7. Selective Navigation Prefetch (Hanya saat interaksi pointer/touch)
// ---------------------------------------------------------------------------

(() => {
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    if (conn && (conn.saveData || conn.effectiveType === '2g' || conn.effectiveType === 'slow-2g')) {
        return;
    }

    const prefetchedUrls = new Set();
    let hoverTimer = null;

    function queuePrefetch(rawUrl) {
        if (!rawUrl || prefetchedUrls.size >= 10) return;

        let targetUrl;
        try {
            targetUrl = new URL(rawUrl, window.location.origin);
        } catch {
            return;
        }

        if (targetUrl.origin !== window.location.origin || targetUrl.href === window.location.href) {
            return;
        }

        if (prefetchedUrls.has(targetUrl.href)) {
            return;
        }

        prefetchedUrls.add(targetUrl.href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = targetUrl.href;
        document.head.appendChild(link);
    }

    function extractPrefetchTarget(el) {
        if (el?.closest?.('button, .add-to-cart-btn')) {
            return null;
        }

        const anchor = el?.closest?.('a.tenant-card[href], a.menu-detail-link[href]');
        if (anchor) return anchor.getAttribute('href');

        const menuCard = el?.closest?.('.menu-card[data-menu-detail-url]');
        if (menuCard) return menuCard.dataset.menuDetailUrl || null;

        return null;
    }

    document.addEventListener('pointerover', (e) => {
        if (e.pointerType === 'touch') return;
        const url = extractPrefetchTarget(e.target);
        if (!url) return;
        window.clearTimeout(hoverTimer);
        hoverTimer = window.setTimeout(() => queuePrefetch(url), 65);
    }, { passive: true });

    document.addEventListener('pointerout', () => {
        window.clearTimeout(hoverTimer);
    }, { passive: true });

    document.addEventListener('touchstart', (e) => {
        const url = extractPrefetchTarget(e.target);
        if (url) queuePrefetch(url);
    }, { passive: true });
})();
