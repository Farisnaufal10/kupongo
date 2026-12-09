# Kontrak Modul Pemesanan & Pembayaran (Modul 4)

Dokumen ini adalah kontrak resmi dari **Anggota 4 (`feature/order-payment`)** untuk integrasi dengan **Anggota 1 (Pembeli)**, **Anggota 2 (Tenant)**, dan **Anggota 3 (Pengelola)**.

Seluruh implementasi mengacu pada `docs/ERD-KuponGo.md` tanpa mengubah migrasi inti, CSS global, atau modul anggota lain.

---

## 1. Ringkasan Endpoint & Kontrak

| Method | URI | Nama Route | Akses | Fungsi |
|---|---|---|---|---|
| `POST` | `/order-payment/checkout` | `order-payment.checkout` | Publik / Sesi Pembeli | Checkout atomik 1 master order + N sub-order per tenant |
| `GET` | `/order-payment/orders/{kodeOrder}` | `order-payment.orders.show` | Publik | Kontrak status master order, sub-order per tenant, dan payment |
| `POST` | `/order-payment/orders/{kodeOrder}/qris/retry` | `order-payment.qris.retry` | Publik | Membuat ulang transaksi QRIS sandbox bila sebelumnya gagal |
| `GET` | `/order-payment/tenant/sub-orders` | `order-payment.tenant.sub-orders.index` | `auth`, `role:tenant`, `tenant.owner` | Daftar antrean sub-order & status pembayaran tenant |
| `POST` | `/order-payment/tenant/sub-orders/{subOrder}/confirm-cash` | `order-payment.tenant.sub-orders.confirm-cash` | `auth`, `role:tenant`, `tenant.owner` | Konfirmasi pembayaran tunai per sub-order + konsolidasi master |
| `POST` | `/order-payment/webhooks/qris` | `order-payment.webhooks.qris` | `qris.webhook` (CSRF exempt) | Webhook callback QRIS sandbox (verifikasi signature + idempotent) |

---

## 2. Kontrak Checkout (`POST /order-payment/checkout`)

### Request JSON
```json
{
  "id_meja": 1,
  "metode_bayar": "tunai",
  "nama_pembeli": "Budi Santoso",
  "nomor_hp_pembeli": "08123456789",
  "catatan": "Antar bersamaan",
  "idempotency_key": "chk-20261209-uuid",
  "items": [
    { "id_menu": 1, "qty": 2, "catatan": "Tanpa sambal" },
    { "id_menu": 2, "qty": 1, "catatan": "Less sugar" }
  ]
}
```
- Jika `id_meja` / `items` tidak dikirim oleh browser Pembeli, controller dapat membaca meja aktif dari `MejaQrService` dan isi keranjang dari `CartService` lalu mengosongkan keranjang setelah checkout berhasil.
- **Keamanan nominal:** seluruh harga diambil ulang dari kolom `menu.harga` di database dalam `DB::transaction()` (`lockForUpdate`), dan disimpan sebagai snapshot pada `order_details` (`nama_menu`, `harga_satuan`, `subtotal`). Input harga dari browser diabaikan.

### Respons Sukses (`201 Created`, atau `200 OK` untuk replay idempoten)
```json
{
  "ok": true,
  "idempotent_replay": false,
  "message": "Pesanan berhasil dibuat dan diteruskan ke tenant terkait.",
  "data": {
    "id_order": 10,
    "kode_order": "ORD-20261209-AB12CD34",
    "id_meja": 1,
    "nomor_meja": "M-01",
    "nama_pembeli": "Budi Santoso",
    "metode_pembayaran": "tunai",
    "total_harga": "90000.00",
    "status_pembayaran": "menunggu_pembayaran",
    "waktu_pesan": "2026-12-09T06:45:00+07:00",
    "sub_orders": [
      {
        "id_suborder": 21,
        "kode_suborder": "SUB-ORD-20261209-AB12CD34-T1",
        "id_tenant": 1,
        "nama_tenant": "Soto Betawi D'Kupon",
        "subtotal": "70000.00",
        "status_pembayaran": "menunggu_pembayaran",
        "status_pesanan": "menunggu",
        "items": [
          {
            "id_detail": 31,
            "id_menu": 1,
            "nama_menu": "Soto Betawi Daging",
            "harga_satuan": "35000.00",
            "jumlah": 2,
            "subtotal": "70000.00",
            "catatan": "Tanpa sambal"
          }
        ]
      }
    ],
    "payments": [],
    "qris": null
  }
}
```

---

## 3. Kontrak Pembayaran Tunai (`CashPaymentService` & `/order-payment/tenant/sub-orders/{subOrder}/confirm-cash`)

- Hanya akun Tenant pemilik `sub_order` (`tenant.owner` + pengecekan eksplisit di `CashPaymentService`) yang boleh mengonfirmasi.
- Validasi:
  - Order utama harus bertipe `tunai` dan belum `dibatalkan`/`kedaluwarsa`.
  - `jumlah_bayar` (bila dikirim) harus persis sama dengan `sub_orders.subtotal`.
  - Mencegah konfirmasi ganda (`409` jika sudah lunas; atau mengembalikan replay idempoten jika `idempotency_key` sama).
- Konsolidasi atomik master `orders.status_pembayaran`:
  - Belum ada sub-order lunas → `menunggu_pembayaran`
  - Sebagian sub-order lunas → `sebagian_dibayar`
  - Seluruh sub-order aktif lunas → `sudah_dibayar`
- Status pengerjaan dapur (`sub_orders.status_pesanan`) tetap terpisah dan tidak ditimpa.

---

## 4. Kontrak QRIS Sandbox & Webhook

- Interface: `App\Contracts\OrderPayment\QrisGatewayInterface`
- Implementasi sandbox default: `App\Services\OrderPayment\Gateways\FakeQrisGateway`
- Konfigurasi: `config/qris.php` (`QRIS_DRIVER`, `QRIS_WEBHOOK_SECRET`, `QRIS_EXPIRY_MINUTES`, `QRIS_MERCHANT_NAME`) — tidak ada secret yang ditanam di repository.
- Verifikasi webhook: header `X-Qris-Signature` (HMAC-SHA256 atas raw request body) atau `X-Callback-Token` yang dicocokkan menggunakan `hash_equals` terhadap `config('qris.webhook_secret')`.
- Webhook bersikap idempoten dan memvalidasi kecocokan nominal sebelum memperbarui `payments`, seluruh `sub_orders`, dan `orders` dalam satu transaksi database.
- **Status provider QRIS:** menggunakan `FakeQrisGateway` untuk sandbox & automated testing; implementasi gateway provider nyata tinggal menambahkan driver baru yang mengimplementasikan `QrisGatewayInterface` serta mengisi `QRIS_DRIVER` dan `QRIS_WEBHOOK_SECRET` di `.env`.
