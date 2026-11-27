# Frontend SmartPOS

React 19 + TypeScript + Bootstrap 5, Vite, Lucide, Recharts. Jalankan `npm ci`, `npm run dev` atau `npm run build`. Default port 5173; API diproxy ke 127.0.0.1:8000. Konfigurasi berada di `vite.config.ts`; Nginx produksi di `nginx.conf`.

- `src/pages/`: modul produk dan operasional.
- `src/components/`: form, dialog yang mengunci fokus, status, pagination, receipt, recovery.
- `src/lib/`: API bearer, scope workspace, fetch state, CSV parser dan formatter.
- `src/styles.css`: theme dan breakpoint desktop/tablet/mobile, print layout.

Navigasi memakai hash route agar URL halaman tetap tersedia tanpa server routing tambahan. API tetap merupakan sumber kebenaran. Semua daftar mempunyai loading/error/empty state; form menampilkan error validasi server. Peran dan scope diverifikasi ulang backend meskipun navigasi sudah disaring frontend.

Shortcut F2 memfokuskan pencarian POS; barcode scanner keyboard dengan Enter melakukan pencarian server dan menambah item. Cart lokal dipisahkan per user/cabang. Held cart server tidak mereservasi stok. Saat melanjutkan hold, produk/harga diperiksa ulang; saat checkout stok dan harga divalidasi kembali server.

Frontend menyimpan token sesi dalam sessionStorage selama tab aktif. Explicit mutation idempotency key dipertahankan bila respons hilang melalui koneksi, sehingga retry tidak menggandakan transaksi. Jangan menyimpan data pelanggan nyata dalam screenshot/demo publik.

Print receipt / PDF menggunakan dialog cetak browser. Pemilihan printer fisik dan ukuran kertas harus diuji pada perangkat target. Halaman laporan dapat dicetak dan CSV diunduh melalui API berotorisasi.
