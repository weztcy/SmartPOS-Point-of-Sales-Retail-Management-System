# SmartPOS REST API

Base URL lokal: `http://127.0.0.1:8000/api`. Frontend menggunakan `/api` melalui proxy Vite atau Nginx. Semua respons API berbentuk JSON, kecuali ekspor CSV. Request memiliki `Accept: application/json`, `Content-Type: application/json`, dan, setelah login, `Authorization: Bearer <token>`.

Sesi 12 jam, token acak hanya disimpan sebagai SHA-256 pada database. Token frontend berada di sessionStorage, tidak dikirim sebagai cookie. Logout, perubahan akun/role/cabang, password reset dan perubahan kata sandi mencabut sesi. CSRF berbasis cookie tidak digunakan; seluruh perubahan memerlukan bearer yang valid. Produksi harus memakai HTTPS. Password menggunakan Laravel bcrypt.

## Otorisasi

Role tetap: owner, admin, manager, cashier, inventory, auditor. Mapping izin ada di `app/Support/Access.php`; pengguna tidak dapat mengubah role sendiri. Owner mengakses semua cabang. Peran lain dibatasi `user_branches`; mengirim branch_id atau ID transaksi di luar scope ditolak server. Admin tidak dapat menciptakan/mengubah owner/admin. User yang memiliki penugasan di luar scope admin tidak dapat diambil alih oleh admin tersebut.

Master produk/kategori/pelanggan/pemasok bersifat bersama dalam **satu organisasi**. Data pengguna disaring menurut cakupan cabang; stok, transaksi, receipt, transfer, laporan dan audit cabang memakai scope server. Sistem ini belum merupakan SaaS multi-tenant.

## Konvensi

- Nominal: integer rupiah, kuantitas: integer positif; zero price diizinkan. Harga master dipercaya dari database, bukan frontend.
- `tax_rate`: basis points; 1100 berarti 11%. Waktu disimpan UTC, tanggal laporan ditafsirkan menurut timezone cabang atau Asia/Jakarta untuk konsolidasi.
- List Laravel paginator: `{data, current_page, last_page, from, to, total, ...}`. `page`, `per_page` produk/master (maksimal 200); transaksi 30, mutasi/audit/receipt/transfer 50, stok 100.
- `branch_id=all` berarti gabungan cabang yang diizinkan, tidak memberikan akses ekstra.
- Error: 401 sesi, 403 izin/scope, 404 tidak ditemukan, 409 konflik idempotensi/saldo berubah, 422 validasi, 429 rate limit.
- Login dibatasi 5 kegagalan per email/IP/menit; batas endpoint umum 240 request/menit. Forgot/reset mempunyai rate limit tambahan.

## Endpoint

| Method | Path | Izin / fungsi |
|---|---|---|
| GET | /health | Health publik |
| POST | /auth/login | email, password → token + user + permissions |
| POST | /auth/forgot-password | Email, respons generik; token dikirim melalui transport mail |
| POST | /auth/reset-password | email, token, password, password_confirmation |
| GET | /auth/me | Identitas sesi |
| POST | /auth/logout | Cabut token saat ini |
| POST | /auth/password | current_password, password, password_confirmation; cabut semua sesi |
| GET | /products | catalog.read; search nama/SKU/barcode, category_id, active, branch_id |
| POST / PUT | /products[/{id}] | catalog.write; name, sku, category_id, unit, price, cost, min_stock, active, barcodes[], emoji, description, image_url, variant |
| GET / POST / PUT | /categories[/{id}] | catalog.read / catalog.write; name, active, icon opsional |
| GET / POST / PUT | /branches[/{id}] | catalog.read / branches.write; code, name, address, phone, timezone, tax_rate, negative_stock, active |
| GET / POST / PUT | /users[/{id}] | users.write; name, email, role, branch_ids[], active, password (wajib saat create) |
| GET / POST / PUT | /suppliers[/{id}] | inventory.read / people.write; name, phone, email, address, active |
| GET / POST / PUT | /customers[/{id}] | sales.read / customers.write atau people.write; field kontak sama |
| GET | /customers/{id}/history | sales.read; transaksi pelanggan dalam scope, 30 per page |
| GET / PUT | /settings | Sesi / settings.write; name, receipt_footer, return_days, cashier_discount_limit |
| GET / POST | /sales | sales.read / sales.write; list search nomor, status, branch_id, from, to |
| GET | /sales/{id} | Detail snapshot item, payments, branch, cashier, returns, settings; cost disembunyikan bila tanpa izin |
| POST | /sales/{id}/returns | sales.reverse; reason, method, items[{sale_item_id,quantity,condition}] |
| POST | /sales/{id}/void | sales.reverse; reason, method; transaksi dengan retur parsial tidak dapat void |
| GET / POST | /held-carts | sales.write; scope pemilik dan cabang, name, cart{items[],discount,customer_id,note} |
| DELETE | /held-carts/{id} | Hapus hold milik sendiri sesudah frontend memulihkan cart |
| GET | /inventory/reconciliation | inventory.read; pemeriksaan saldo/chain ledger/sale-payment/receipt/return dalam scope |
| GET | /inventory/stocks | inventory.read; search, branch_id, low=true |
| GET | /inventory/movements | inventory.read; branch_id, product_id, type, from, to |
| POST | /inventory/adjustments | inventory.write; branch_id,product_id,quantity akhir,expected_quantity,reason,type adjustment/stocktake |
| GET / POST | /purchase-receipts | inventory.read+cost.read / inventory.write |
| GET | /purchase-receipts/{id} | Detail item dan header pada scope cabang |
| POST | /purchase-receipts/{id}/post | inventory.write; lock draft, posting tepat sekali |
| GET / POST | /inventory/transfers | inventory.read / inventory.write |
| POST | /inventory/transfers/{id}/receive | inventory.write pada cabang tujuan; penerimaan sekali |
| GET | /reports/sales | reports.read; from,to,branch_id,category_id,product_id,user_id |
| GET | /reports/cashiers | reports.read; identitas kasir minimal dalam scope |
| GET | /reports/sales/export | reports.read; filter sama → CSV penjualan per hari |
| GET | /audit-logs | audit.read; branch_id,user_id,action,entity,from,to; tidak ada mutasi log |

## Checkout atomik & idempotensi

**Wajib** `Idempotency-Key` sepanjang 8–120 karakter pada POST sales, returns, void, receipt, post receipt, adjustment, transfer dan receive transfer. Gunakan UUID baru untuk aksi baru; gunakan **kunci yang sama dan body sama** ketika retry akibat timeout. Server menyimpan hash method+path+payload dan hasil dalam transaksi yang sama. Kunci terikat actor. Body berbeda dengan kunci sama → 409. Tidak ada penggandaan pembayaran/stok saat retry.

```http
POST /api/sales
Authorization: Bearer <token>
Idempotency-Key: 599218c7-1e93-4b14-95df-513cde7dcbd9
Content-Type: application/json

{
  "branch_id": 1,
  "customer_id": null,
  "discount": 1000,
  "note": "Contoh transaksi",
  "items": [{"product_id": 2, "quantity": 2, "discount": 0}],
  "payments": [{"method": "cash", "amount": 6660, "received": 10000}]
}
```

Untuk demo Indomie Rp3.500 dengan pajak 11%: 7.000 − 1.000 + 660 = 6.660. Contoh diskon ini memerlukan role berwenang bila melewati batas kasir. `payments[].amount` adalah alokasi tagihan, `received` adalah uang diterima. Jumlah alokasi harus tepat total. Metode `cash`, `qris`, `debit`, `transfer`; non-tunai wajib `reference`, received harus tepat alokasi. Kembalian hanya berasal dari tunai. Multi-tender memiliki maksimal 5 alokasi.

Retur:

```json
{"reason":"Kemasan rusak saat dibuka","method":"cash","items":[{"sale_item_id":42,"quantity":1,"condition":"damaged"}]}
```

Kondisi `resellable` menambah stok, `damaged` tidak. Metode penyelesaian mendukung `store_credit` sebagai catatan kredit manual. Refund per item dihitung sebagai selisih pembulatan kumulatif alokasi neto/pajak sehingga retur penuh mengembalikan tepat total, termasuk ketika retur dibagi menjadi beberapa request.

Penerimaan:

```json
{"branch_id":1,"supplier_id":1,"status":"draft","note":"Invoice pemasok A","items":[{"product_id":2,"quantity":24,"cost":2400}]}
```

Transfer:

```json
{"branch_id":1,"to_branch_id":2,"product_id":2,"quantity":12}
```

Import CSV frontend membaca maksimal 1.000 baris/2 MB, lalu mengirim setiap baris melalui endpoint produk yang sama. Setiap produk valid disimpan dan diaudit; kesalahan tidak merusak baris valid. Export mengambil semua halaman sesuai filter. Batas rate limit tetap berlaku untuk impor besar; proses impor skala besar via queue belum tersedia.
