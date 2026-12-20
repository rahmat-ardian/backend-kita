# 📱 API Documentation — Sofia Laundry Mobile

> **Base URL:** `https://sofialaundry.web.id/api`  
> **Format:** JSON  
> **Auth:** Bearer Token (Laravel Sanctum)  
> **Header wajib (semua endpoint protected):**
> ```
> Authorization: Bearer {token}
> Accept: application/json
> Content-Type: application/json
> ```

---

## 📋 Daftar Isi

1. [Fitur Mobile](#fitur-mobile)
2. [Alur Aplikasi](#alur-aplikasi)
3. [Auth](#auth)
4. [Booking Layanan](#booking-layanan)
5. [Monitoring Transaksi](#monitoring-transaksi)
6. [Profil](#profil)
7. [Response Format](#response-format)
8. [Status & Label Referensi](#status--label-referensi)
9. [Ringkasan Endpoint](#ringkasan-endpoint)

---

## 📱 Fitur Mobile

Aplikasi mobile Sofia Laundry **hanya untuk pelanggan (customer)**.  
Terdapat 2 fitur utama:

### 1. 📦 Booking Layanan
Pelanggan bisa pesan layanan laundry langsung dari HP tanpa perlu datang ke toko.

| Sub-fitur | Deskripsi |
|-----------|-----------|
| Form Booking | Pilih layanan, estimasi berat, tanggal & jam jemput |
| Antar Jemput | Pilih opsi dijemput / diantar / keduanya / antar sendiri |
| Pembayaran DP | Input nominal DP + pilih metode (cash/transfer/QRIS) |
| Upload Bukti | Upload bukti transfer/QRIS saat booking |
| Riwayat Booking | Lihat semua booking yang pernah dibuat |
| Detail Booking | Status booking (pending/confirmed/cancelled) + link ke transaksi |

### 2. 📡 Monitoring Cucian
Pelanggan bisa pantau progress cucian mereka secara realtime.

| Sub-fitur | Deskripsi |
|-----------|-----------|
| Transaksi Aktif | Lihat cucian yang sedang diproses saat ini |
| Status Realtime | Tahap proses: menunggu → dicuci → disetrika → siap diambil |
| Riwayat Transaksi | Semua transaksi yang pernah ada |
| Detail Transaksi | Detail layanan, berat, harga, biaya antar, pewangi |
| Faktur Pembayaran | Lihat faktur setelah pembayaran lunas |

---

## 🔄 Alur Aplikasi

```
[Splash Screen]
      │
      ▼
[Login] ──── POST /api/auth/login
      │
      ▼
[Dashboard] ── GET /api/customer/dashboard
  │       │
  │       └── Transaksi Aktif (tracking)
  │                 └── GET /api/customer/transaksi/{id}
  │
  ├── [Booking] ────────────────────────────────────────
  │       ├── Ambil data form ── GET /api/customer/booking/form
  │       ├── Kirim booking ──── POST /api/customer/booking
  │       ├── Riwayat booking ── GET /api/customer/booking/riwayat
  │       └── Detail booking ─── GET /api/customer/booking/{id}
  │
  ├── [Riwayat Transaksi] ── GET /api/customer/riwayat
  │       └── Detail + Faktur ── GET /api/customer/transaksi/{id}/faktur
  │
  └── [Profil] ── GET /api/auth/me
            └── Update ── PUT /api/auth/profile
```

---

## 🔐 Auth

### `POST /api/auth/login`
Login pelanggan. Tidak butuh token.

**Request:**
```json
{
  "username": "budi01",
  "password": "password123"
}
```

**Response Sukses `200`:**
```json
{
  "success": true,
  "message": "Login berhasil.",
  "token": "1|abc123xyz...",
  "user": {
    "id_user": 5,
    "nama": "Budi Santoso",
    "username": "budi01",
    "role": "customer",
    "pelanggan": {
      "id_pelanggan": 3,
      "nama_pelanggan": "Budi Santoso",
      "no_hp": "08123456789",
      "alamat": "Jl. Merdeka No. 10"
    }
  }
}
```

> Simpan `token` di local storage / secure storage. Gunakan sebagai Bearer token di semua request selanjutnya.

**Response Gagal `401`:**
```json
{
  "success": false,
  "message": "Username atau password salah."
}
```

> **Catatan:** Jika user bukan role `customer`, login tetap berhasil tapi akses ke endpoint `/api/customer/*` akan ditolak (403). Pastikan cek field `role` setelah login dan arahkan hanya jika `role === "customer"`.

---

### `POST /api/auth/logout`
Logout & hapus token aktif.

**Response `200`:**
```json
{
  "success": true,
  "message": "Logout berhasil."
}
```

---

### `GET /api/auth/me`
Ambil data user yang sedang login. Berguna untuk re-hydrate state setelah app restart.

**Response `200`:**
```json
{
  "success": true,
  "user": {
    "id_user": 5,
    "nama": "Budi Santoso",
    "username": "budi01",
    "role": "customer",
    "pelanggan": {
      "id_pelanggan": 3,
      "nama_pelanggan": "Budi Santoso",
      "no_hp": "08123456789",
      "alamat": "Jl. Merdeka No. 10"
    }
  }
}
```

---

## 📦 Booking Layanan

### `GET /api/customer/booking/form`
Ambil data untuk membangun form booking: daftar layanan yang tersedia + harga + tarif antar jemput.  
Panggil endpoint ini saat halaman form booking dibuka.

**Response `200`:**
```json
{
  "success": true,
  "layanans": [
    {
      "id_layanan": 1,
      "nama_layanan": "Cuci Kering",
      "harga_per_kg": 7000.00,
      "keterangan": null
    },
    {
      "id_layanan": 2,
      "nama_layanan": "Cuci Setrika",
      "harga_per_kg": 10000.00,
      "keterangan": "Termasuk setrika rapi"
    }
  ],
  "tarif": {
    "pickup": 10000.00,
    "delivery": 10000.00,
    "both": 18000.00
  }
}
```

> Gunakan `harga_per_kg` untuk kalkulasi estimasi harga di sisi client:  
> `estimasi_subtotal = estimasi_berat × harga_per_kg`

---

### `POST /api/customer/booking`
Kirim booking baru.

**Content-Type:** `multipart/form-data` (jika ada upload bukti) atau `application/json`

**Request:**
```json
{
  "layanans": [
    { "id_layanan": 1, "estimasi_berat": 3.5 },
    { "id_layanan": 2, "estimasi_berat": 2.0 }
  ],
  "tanggal_booking": "2026-09-20",
  "waktu_booking": "09:00",
  "catatan": "Tolong dipisah ya kak",
  "tipe_antar_jemput": "pickup",
  "alamat_jemput": "Jl. Merdeka No. 10, RT 03",
  "alamat_antar": null,
  "metode_bayar": "transfer",
  "dp_bayar": 20000,
  "bukti_pembayaran": "(file — opsional)"
}
```

**Aturan field:**

| Field | Wajib | Keterangan |
|-------|-------|-----------|
| `layanans` | ✅ | Array minimal 1 item |
| `layanans[].id_layanan` | ✅ | ID dari `/booking/form` |
| `layanans[].estimasi_berat` | ✅ | Minimal 0.1 kg |
| `tanggal_booking` | ✅ | Format `YYYY-MM-DD`, tidak boleh masa lalu |
| `waktu_booking` | ❌ | Format `HH:MM` |
| `catatan` | ❌ | Maks 500 karakter |
| `tipe_antar_jemput` | ✅ | `none` / `pickup` / `delivery` / `both` |
| `alamat_jemput` | ⚠️ | Wajib jika tipe `pickup` atau `both` |
| `alamat_antar` | ⚠️ | Wajib jika tipe `delivery` atau `both` |
| `metode_bayar` | ✅ | `cash` / `transfer` / `qris` |
| `dp_bayar` | ❌ | Nominal DP, tidak boleh melebihi total estimasi |
| `bukti_pembayaran` | ❌ | File gambar jpg/jpeg/png/webp, maks 2MB |

**Opsi `tipe_antar_jemput`:**

| Value | Arti | Biaya |
|-------|------|-------|
| `none` | Pelanggan antar sendiri ke toko | Gratis |
| `pickup` | Admin menjemput ke alamat pelanggan | Rp 10.000 |
| `delivery` | Admin mengantarkan ke alamat pelanggan | Rp 10.000 |
| `both` | Jemput + antar (bolak-balik) | Rp 18.000 |

> **Catatan:** Biaya antar jemput ditetapkan oleh admin saat konfirmasi booking, bukan saat pelanggan booking. Tampilkan sebagai estimasi di UI.

**Response Sukses `201`:**
```json
{
  "success": true,
  "message": "Booking berhasil dikirim! Kami akan segera mengkonfirmasi.",
  "data": {
    "id_booking": 12,
    "kode_reservasi": "RSV-0012",
    "tanggal_booking": "2026-09-20",
    "waktu_booking": "09:00",
    "estimasi_berat": 5.5,
    "catatan": "Tolong dipisah ya kak",
    "tipe_antar_jemput": "pickup",
    "alamat_jemput": "Jl. Merdeka No. 10, RT 03",
    "alamat_antar": null,
    "biaya_antar_jemput": 0,
    "dp_bayar": 20000.00,
    "sisa_bayar": 15000.00,
    "status": "pending",
    "metode_bayar": "transfer",
    "bukti_pembayaran": "https://sofialaundry.web.id/storage/bukti-pembayaran/abc.jpg",
    "layanans": [
      {
        "nama_layanan": "Cuci Kering",
        "estimasi_berat": 3.5,
        "estimasi_subtotal": 24500.00
      },
      {
        "nama_layanan": "Cuci Setrika",
        "estimasi_berat": 2.0,
        "estimasi_subtotal": 20000.00
      }
    ],
    "transaksi": null
  }
}
```

**Response Gagal Validasi `422`:**
```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "layanans": ["Pilih minimal satu layanan."],
    "tanggal_booking": ["Tanggal booking tidak boleh di masa lalu."],
    "alamat_jemput": ["Alamat penjemputan wajib diisi."]
  }
}
```

---

### `GET /api/customer/booking/riwayat`
Daftar semua booking milik pelanggan yang login, diurutkan dari terbaru.

**Query Params:** `?page=1`

**Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id_booking": 12,
      "kode_reservasi": "RSV-0012",
      "tanggal_booking": "2026-09-20",
      "waktu_booking": "09:00",
      "estimasi_berat": 5.5,
      "tipe_antar_jemput": "pickup",
      "dp_bayar": 20000.00,
      "sisa_bayar": 15000.00,
      "status": "confirmed",
      "metode_bayar": "transfer",
      "layanans": [ ... ],
      "transaksi": {
        "id_transaksi": 8,
        "status": "proses",
        "status_label": "Sedang Dicuci",
        "pembayaran": {
          "status_bayar": "belum",
          "jumlah_bayar": 20000.00
        }
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 2,
    "per_page": 10,
    "total": 15
  }
}
```

---

### `GET /api/customer/booking/{id}`
Detail satu booking berdasarkan ID.

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "id_booking": 12,
    "kode_reservasi": "RSV-0012",
    "tanggal_booking": "2026-09-20",
    "waktu_booking": "09:00",
    "estimasi_berat": 5.5,
    "catatan": "Tolong dipisah ya kak",
    "tipe_antar_jemput": "pickup",
    "alamat_jemput": "Jl. Merdeka No. 10, RT 03",
    "alamat_antar": null,
    "biaya_antar_jemput": 10000.00,
    "dp_bayar": 20000.00,
    "sisa_bayar": 34500.00,
    "status": "confirmed",
    "metode_bayar": "transfer",
    "bukti_pembayaran": "https://sofialaundry.web.id/storage/bukti-pembayaran/abc.jpg",
    "layanans": [
      {
        "id_layanan": 1,
        "nama_layanan": "Cuci Kering",
        "estimasi_berat": 3.5,
        "estimasi_subtotal": 24500.00
      }
    ],
    "transaksi": {
      "id_transaksi": 8,
      "status": "proses",
      "status_detail": "sedang_dicuci",
      "status_label": "Sedang Dicuci",
      "total_tagihan": 54500.00,
      "pembayaran": {
        "status_bayar": "belum",
        "jumlah_bayar": 20000.00
      }
    }
  }
}
```

---

## 📡 Monitoring Transaksi

### `GET /api/customer/dashboard`
Halaman utama setelah login.  
Berisi: data pelanggan, **transaksi aktif** (cucian yang sedang diproses), dan 5 booking terakhir.

**Response `200`:**
```json
{
  "success": true,
  "pelanggan": {
    "id_pelanggan": 3,
    "nama_pelanggan": "Budi Santoso",
    "no_hp": "08123456789",
    "alamat": "Jl. Merdeka No. 10"
  },
  "transaksi_aktif": {
    "id_transaksi": 8,
    "tanggal_masuk": "2026-09-15 09:00:00",
    "total_berat": 5.5,
    "total_harga": 44500.00,
    "biaya_antar": 10000.00,
    "total_tagihan": 54500.00,
    "tipe_antar": "pickup",
    "status": "proses",
    "status_detail": "sedang_dicuci",
    "status_label": "Sedang Dicuci",
    "catatan_status": null,
    "pembayaran": {
      "status_bayar": "belum",
      "jumlah_bayar": 20000.00,
      "metode_bayar": "transfer",
      "tanggal_bayar": "2026-09-15 09:00:00"
    },
    "pengembalian": null,
    "detail_layanan": [
      { "nama_layanan": "Cuci Kering", "berat": 3.5, "subtotal": 24500.00 },
      { "nama_layanan": "Cuci Setrika", "berat": 2.0, "subtotal": 20000.00 }
    ]
  },
  "transaksis": [ ... ],
  "bookings": [ ... ]
}
```

> `transaksi_aktif` adalah transaksi pertama yang statusnya bukan `diambil`.  
> Jika tidak ada cucian aktif, field ini bernilai `null`.

---

### `GET /api/customer/riwayat`
Semua riwayat transaksi pelanggan, diurutkan dari terbaru (paginated).

**Query Params:** `?page=1`

**Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id_transaksi": 8,
      "tanggal_masuk": "2026-09-15 09:00:00",
      "tanggal_selesai": "2026-09-17 15:00:00",
      "total_berat": 5.5,
      "total_harga": 44500.00,
      "biaya_antar": 10000.00,
      "total_tagihan": 54500.00,
      "tipe_antar": "pickup",
      "status": "diambil",
      "status_detail": "selesai",
      "status_label": "Selesai / Sudah Diambil",
      "catatan_status": null,
      "pembayaran": {
        "status_bayar": "lunas",
        "jumlah_bayar": 54500.00,
        "metode_bayar": "transfer",
        "tanggal_bayar": "2026-09-17 10:30:00"
      },
      "pengembalian": {
        "status": "sudah_diambil",
        "tanggal_pengembalian": "2026-09-17 15:00:00",
        "catatan": null
      },
      "detail_layanan": [ ... ]
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 10,
    "total": 28
  }
}
```

---

### `GET /api/customer/transaksi/{id}`
Detail lengkap satu transaksi beserta semua relasi.  
Gunakan untuk halaman **tracking / detail progress cucian**.

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "id_transaksi": 8,
    "tanggal_masuk": "2026-09-15 09:00:00",
    "tanggal_selesai": null,
    "total_berat": 5.5,
    "total_harga": 44500.00,
    "biaya_antar": 10000.00,
    "total_tagihan": 54500.00,
    "tipe_antar": "pickup",
    "status": "proses",
    "status_detail": "sedang_dicuci",
    "status_label": "Sedang Dicuci",
    "catatan_status": null,
    "pewangi": {
      "nama_barang": "Molto Blue",
      "satuan": "ml"
    },
    "pembayaran": {
      "status_bayar": "belum",
      "jumlah_bayar": 20000.00,
      "metode_bayar": "transfer",
      "tanggal_bayar": "2026-09-15 09:00:00"
    },
    "pengembalian": null,
    "detail_layanan": [
      {
        "nama_layanan": "Cuci Kering",
        "berat": 3.5,
        "subtotal": 24500.00
      },
      {
        "nama_layanan": "Cuci Setrika",
        "berat": 2.0,
        "subtotal": 20000.00
      }
    ]
  }
}
```

**Error `404`:**
```json
{
  "success": false,
  "message": "Transaksi tidak ditemukan."
}
```

> Endpoint ini **hanya mengembalikan transaksi milik pelanggan yang login**. Tidak bisa akses transaksi pelanggan lain meskipun ID-nya diketahui.

---

### `GET /api/customer/transaksi/{id}/faktur`
Faktur pembayaran. Hanya tersedia jika sudah ada data pembayaran.

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "nomor_faktur": "INV-000008-20260917",
    "id_transaksi": 8,
    "tanggal_masuk": "2026-09-15",
    "pelanggan": {
      "nama_pelanggan": "Budi Santoso",
      "no_hp": "08123456789",
      "alamat": "Jl. Merdeka No. 10"
    },
    "detail_layanan": [
      {
        "nama_layanan": "Cuci Kering",
        "berat": 3.5,
        "harga_per_kg": 7000.00,
        "subtotal": 24500.00
      },
      {
        "nama_layanan": "Cuci Setrika",
        "berat": 2.0,
        "harga_per_kg": 10000.00,
        "subtotal": 20000.00
      }
    ],
    "pewangi": "Molto Blue",
    "biaya_antar": 10000.00,
    "tipe_antar": "pickup",
    "total_harga": 44500.00,
    "total_tagihan": 54500.00,
    "metode_bayar": "transfer",
    "jumlah_bayar": 54500.00,
    "status_bayar": "lunas",
    "tanggal_bayar": "2026-09-17 10:30:00",
    "nomor_referensi": "TRF-20260917"
  }
}
```

**Error `422` (belum ada pembayaran):**
```json
{
  "success": false,
  "message": "Belum ada data pembayaran untuk transaksi ini."
}
```

---

## 👤 Profil

### `PUT /api/auth/profile`
Update nama, username, atau password sendiri.

**Request:**
```json
{
  "nama_user": "Budi Santoso",
  "username": "budi01",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

> `password` dan `password_confirmation` **opsional**. Jika tidak dikirim, password tidak berubah.

**Response `200`:**
```json
{
  "success": true,
  "message": "Profil berhasil diperbarui.",
  "user": {
    "id_user": 5,
    "nama": "Budi Santoso",
    "username": "budi01",
    "role": "customer"
  }
}
```

---

## 📐 Response Format

### Sukses
```json
{
  "success": true,
  "message": "...",
  "data": { }
}
```

### Gagal Validasi `422`
```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "field_name": ["Pesan error pertama.", "Pesan error kedua."]
  }
}
```

### Tidak Terautentikasi `401`
```json
{
  "message": "Unauthenticated."
}
```
> Terjadi jika token tidak dikirim atau token expired/dihapus. Arahkan user ke halaman login.

### Akses Ditolak `403`
```json
{
  "success": false,
  "message": "Akses ditolak. Role Anda: customer"
}
```

### Not Found `404`
```json
{
  "success": false,
  "message": "Transaksi tidak ditemukan."
}
```

### Server Error `500`
```json
{
  "success": false,
  "message": "Gagal: ..."
}
```

---

## 🏷️ Status & Label Referensi

### Status Transaksi (`status`)
| Value | Arti | Tampilan di UI |
|-------|------|---------------|
| `proses` | Sedang diproses | 🔵 In Progress |
| `selesai` | Selesai, siap diambil | 🟢 Siap Diambil |
| `diambil` | Sudah diambil | ✅ Selesai |

### Status Detail Proses (`status_detail`)
Urutan progress dari awal hingga selesai:

| # | Value | Label | Warna |
|---|-------|-------|-------|
| 1 | `menunggu` | Menunggu Diproses | Abu-abu |
| 2 | `diterima` | Cucian Diterima | Biru muda |
| 3 | `dijemput` | Dijemput Admin | Biru |
| 4 | `sedang_dicuci` | Sedang Dicuci | Biru |
| 5 | `sedang_dikeringkan` | Sedang Dikeringkan | Kuning |
| 6 | `sedang_disetrika` | Sedang Disetrika | Merah |
| 7 | `sedang_dikemas` | Sedang Dikemas | Ungu |
| 8 | `siap_diambil` | Siap Diambil | Hijau |
| 9 | `selesai` | Selesai / Sudah Diambil | Hitam |

### Status Booking
| Value | Arti | Tampilan di UI |
|-------|------|---------------|
| `pending` | Menunggu konfirmasi admin | 🟡 Menunggu |
| `confirmed` | Dikonfirmasi, transaksi dibuat | 🔵 Dikonfirmasi |
| `cancelled` | Dibatalkan | 🔴 Dibatalkan |
| `completed` | Selesai | ✅ Selesai |

### Status Bayar
| Value | Arti |
|-------|------|
| `lunas` | Sudah lunas |
| `belum` | Belum / baru sebagian (ada DP) |

### Metode Bayar
| Value | Label UI |
|-------|----------|
| `cash` | Bayar di Tempat |
| `transfer` | Transfer Bank |
| `qris` | QRIS |

### Tipe Antar Jemput
| Value | Label UI | Biaya Default |
|-------|----------|--------------|
| `none` | Antar Sendiri | Rp 0 |
| `pickup` | Dijemput Admin | Rp 10.000 |
| `delivery` | Diantar Admin | Rp 10.000 |
| `both` | Jemput & Antar | Rp 18.000 |

---

## 🗂️ Ringkasan Endpoint

Semua endpoint customer menggunakan prefix `/api/customer/`.  
Semua membutuhkan header `Authorization: Bearer {token}`.

| Method | Endpoint | Deskripsi | Auth |
|--------|----------|-----------|------|
| `POST` | `/api/auth/login` | Login | ❌ |
| `POST` | `/api/auth/logout` | Logout | ✅ |
| `GET` | `/api/auth/me` | Data user login | ✅ |
| `PUT` | `/api/auth/profile` | Update profil | ✅ |
| `GET` | `/api/customer/dashboard` | Dashboard + transaksi aktif | ✅ |
| `GET` | `/api/customer/riwayat` | Riwayat semua transaksi | ✅ |
| `GET` | `/api/customer/transaksi/{id}` | Detail & tracking transaksi | ✅ |
| `GET` | `/api/customer/transaksi/{id}/faktur` | Faktur pembayaran | ✅ |
| `GET` | `/api/customer/booking/form` | Data form booking | ✅ |
| `POST` | `/api/customer/booking` | Buat booking baru | ✅ |
| `GET` | `/api/customer/booking/riwayat` | Riwayat booking | ✅ |
| `GET` | `/api/customer/booking/{id}` | Detail booking | ✅ |

**Total: 12 endpoint** — 1 publik, 11 membutuhkan token.

---

*Dokumentasi ini untuk pengembang mobile app Sofia Laundry.*  
*Backend: Laravel 12 · Auth: Laravel Sanctum · Last updated: September 2026*
