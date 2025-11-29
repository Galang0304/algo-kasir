# ALGO KASIR (Cafe POS)

Sistem kasir untuk Cafe Algo: kelola produk & kategori, stok, gambar, transaksi cepat, cetak struk WITA, histori, ekspor CSV, analisis laba & margin.

## ✨ Fitur
- Login admin & proteksi halaman (session).
- Produk: kategori, harga jual & beli (cost), stok, HOT flag, upload gambar.
- Soft delete: produk yang sudah dipakai transaksi diarsipkan (`is_active=0`).
- Keranjang: tambah qty, validasi input uang sebelum checkout, hitung kembalian otomatis.
- Struk: format Indonesia (WITA) via helper `indo_datetime_parts()`.
- Histori: filter range tanggal (from/to), ringkasan total & revenue, link struk.
- CSV Export: histori ke CSV (delimiter `;` agar mudah di Excel Indonesia).
- Analitik: revenue hari/7 hari/bulan, laba, margin, COGS, chart 7 hari, TOP produk profit.
- Notifikasi flash: sukses/error setelah operasi admin.
- Dynamic path: `asset_url()`, `page_url()` untuk adaptasi hosting root/subfolder.
- Sidebar collapsible + state tersimpan (localStorage).

## 🗃️ Database (ringkas)
Tabel: `categories`, `products`, `orders`, `order_items`, `users`.

Kolom utama `products`:
```
id | category_id | name | price | cost | stock | is_hot | image | is_active
```
`is_active` = soft delete arsip.

Foreign key: `order_items.product_id` → `products.id`, `order_items.order_id` → `orders.id`.

## 🚀 Instalasi Lokal (XAMPP)
1. Clone repo:
   ```bash
   git clone https://github.com/Galang0304/algo-kasir.git
   cd algo-kasir/kasir
   ```
2. Buat DB `kasir_db` (utf8mb4) via phpMyAdmin.
3. Import `schema.sql`.
4. Pastikan kredensial di `config.php` sudah sesuai (localhost, root kosong).
5. Kunjungi `http://localhost/kasir/init_db.php` untuk seed (user admin).
6. Login di `http://localhost/kasir/login.php`.

## 🧪 Tes Manual Cepat
- Tambah produk → flash sukses.
- Edit produk → harga berubah di POS.
- Tambah stok → stok meningkat + flash.
- Hapus produk yang pernah dijual → terarsip, tidak error FK.
- Checkout tanpa uang → tertolak (validasi).
- Cetak struk → format WITA benar.
- Export CSV → buka Excel dengan kolom benar.
- Collapse sidebar → state tetap setelah refresh.

## 📂 Struktur
- `config.php` : DB, timezone, helper path, flash, auth.
- `index.php` : POS / keranjang / checkout.
- `admin.php` : Kelola produk (gambar, stok, edit, soft delete).
- `categories.php` : CRUD kategori.
- `history.php` : Histori + filter + CSV.
- `analytics.php` : KPI + chart + profit.
- `receipt.php` : Struk printable.
- `success.php` : Ringkasan setelah checkout.
- `assets/style.css` / `assets/app.js` : UI & interaksi.

## 🕒 Timezone
`date_default_timezone_set('Asia/Makassar')` + `SET time_zone = '+08:00'` di MySQL session untuk konsistensi WITA.

## 🔐 Keamanan Disarankan
- Ganti password admin default setelah seed.
- Matikan `display_errors` di produksi.
- Backup DB rutin (`mysqldump` + cron).
- Validasi ukuran file upload (bisa ditambah).
- Gunakan `.env` (dapat ditambah loader) untuk kredensial hosting.

## 🌐 Hosting Rekomendasi
Shared lokal: Niagahoster / Domainesia / IDCloudHost (PHP 8, SSL gratis). Jika butuh skala lebih: VPS (DigitalOcean, IDCloudHost) + panel (RunCloud / Ploi).

## 🔄 Soft Delete Perilaku
Menghapus produk yang dipakai transaksi → ubah `is_active=0`. Produk hilang dari POS & Admin, histori tetap utuh.

## 🧩 Ide Fitur Lanjutan
- Restore produk arsip.
- Multi role (kasir vs admin).
- Diskon / promo.
- Multi outlet.
- API & mobile client.
- Otomatis backup ke cloud.

## 👤 Author
Andi Arya Galang  
Email: andiariegalang@gmail.com

Silakan buat issue atau pull request untuk perbaikan/fitur baru.

© 2025 Andi Arya Galang