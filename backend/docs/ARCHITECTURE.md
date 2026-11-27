# Arsitektur dan integritas SmartPOS

Frontend terpisah dari Laravel; satu origin dengan proxy `/api`. `pages/` menangani modul, `components/` menangani UI bersama, `lib/api.ts` menangani sesi, error dan retry idempotent. Data browser hanya digunakan sebagai state cart/presentasi, bukan sumber kebenaran harga atau stok.

Laravel controller memvalidasi input, `Access` memeriksa izin dan cakupan cabang, service menjalankan aturan bisnis, database menyimpan data dan constraints. Modul sengaja tidak memakai external payment SDK karena MVP hanya mencatat pembayaran manual. Redis opsional pada local, cache/rate limit produksi memakai service Redis Compose. Tidak ada dependensi jaringan untuk penyimpanan transaksi. Font web memiliki fallback sistem bila offline.

## Data

```mermaid
erDiagram
  users ||--o{ user_branches : assigned
  branches ||--o{ user_branches : scopes
  categories ||--o{ products : groups
  products ||--o{ product_barcodes : identifies
  products ||--o{ branch_stocks : balances
  branches ||--o{ branch_stocks : holds
  sales ||--|{ sale_items : snapshots
  sales ||--|{ payments : allocations
  sales ||--o{ sale_returns : corrections
  sale_returns ||--|{ return_items : refunds
  sale_items ||--o{ return_items : limits
  purchase_receipts ||--|{ purchase_receipt_items : receives
  branches ||--o{ stock_movements : ledger
  products ||--o{ stock_movements : moves
  users ||--o{ audit_logs : acts
```

Skema tambahan: `api_tokens`, `password_reset_tokens`, `held_carts`, `stock_transfers`, `idempotency_records`, `store_settings`, serta tabel framework jobs/cache/sessions. Role dan izin dipetakan di kode, bukan CRUD tabel role; satu organisasi tersirat pada instance aplikasi. Refund disimpan sebagai header sale_returns dan alokasi return_items; tidak ada transfer uang melalui layanan eksternal.

## Konsistensi

1. `Idempotency::run` membuka transaksi DB dengan retry deadlock terbatas.
2. Unique `(user_id,request_key)` menserialisasi dua retry bersamaan; hash payload menolak pemakaian ulang yang berbeda.
3. Checkout mengurutkan produk lalu `SELECT ... FOR UPDATE` pada saldo cabang. Harga/status dibaca ulang server dan penjualan stok terakhir bersaing pada baris yang sama.
4. Header sale, snapshot item, pembayaran, saldo, movement dan audit disimpan dalam transaksi yang sama. Kegagalan membatalkan semuanya.
5. Mutasi dan dokumen finansial tidak dihapus melalui API. Void/retur merupakan catatan koreksi dengan referensi sumber.
6. Retur mengunci header dan item asal, memvalidasi jumlah kumulatif, membalik saldo sesuai kondisi, dan mencatat nilai refund.
7. Posting receipt/receive transfer mengunci status sumber, sehingga kunci request baru sekalipun tidak dapat posting dua kali.
8. Penyesuaian/opname membandingkan expected_quantity di bawah row lock agar stok terbaru tidak ditimpa form lama.
9. Master memakai status aktif/nonaktif. Snapshot historis nama/SKU/harga/diskon/pajak/HPP tetap ada ketika master berubah.

## HPP dan laporan

HPP penerimaan: `(saldo_lama × avg_lama + qty_masuk × cost_masuk) / saldo_baru`, dibulatkan Rp1. Bila saldo lama nol/negatif, cost incoming menjadi rata-rata baru. Sale menyimpan average_cost cabang pada saat checkout. Retur layak jual membawa unit_cost asal ke perhitungan rata-rata penerimaan. Retur rusak tidak membalik HPP; kerugian barang tetap tercermin pada laba periode asal. Nilai stok kini adalah saldo × average_cost saat ini; bukan snapshot periode historis.

Laporan mengagregasi snapshot item penjualan menurut tanggal sumber dan mengurangkan alokasi retur/void terkait. Neto tidak termasuk pajak. Performa kasir dikaitkan ke pembuat sale; pelaku retur/void dilihat dari audit. Transaksi produk dapat muncul pada beberapa peringkat sehingga hitungan transaksi per produk tidak boleh dijumlahkan. Metode ini adalah keputusan demo yang perlu validasi bisnis.

## Operasional

- Gunakan `.env` terpisah untuk development/staging/production; jangan commit rahasia. `APP_DEBUG=false`, HTTPS, `FRONTEND_URL` dan SMTP harus ditetapkan saat produksi.
- API bearer tidak bergantung pada cookie sehingga permintaan lintas situs tanpa bearer ditolak. React meng-escape teks; API membatasi field yang disimpan; CSV export menetralkan prefix formula dari teks.
- Index branch/product/date, foreign keys, barcode/SKU unique dan idempotency unique disediakan melalui migration.
- User database produksi sebaiknya dibatasi ke database SmartPOS. Jangan membuka port MySQL/Redis ke Internet.
- Backup konsisten memakai `mysqldump --single-transaction --routines --triggers` dengan kredensial melalui `--defaults-extra-file` berizin terbatas; sertakan file environment terpisah secara aman. Simpan backup terenkripsi di lokasi berbeda.
- Uji restore pada database sementara, jalankan migration/status, login, sample receipt, dan rekonsiliasi saldo terhadap SUM(stock_movements.quantity). Bandingkan transaksi dan laporan sebelum mengaktifkan hasil pemulihan.
- Retensi log/token/idempotency, alarm, RPO/RTO dan kapasitas belum disepakati. Jangan menghapus idempotency aktif tanpa batas retry yang disepakati.

## Keterbatasan skala saat ini

Master picker POS/receipt/transfer memuat maksimal 200 produk dan customer picker maksimal 100 pelanggan; tabel utama menggunakan pagination. Implementasi berikut perlu async search pada picker untuk katalog besar. Dashboard periode dibatasi 366 hari dan mengagregasi snapshot dalam memori PHP; gunakan agregasi SQL/queue report untuk volume produksi besar. Import CSV per baris mengikuti rate limit; gunakan batch queue untuk impor ribuan produk. Tidak ada klaim SLA/kinerja produksi sebelum load test.
