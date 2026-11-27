# Product Requirements Document (PRD)

## SmartPOS --- Point of Sales & Retail Management System

**Versi:** 1.0\
**Tanggal:** 11 November 2026\
**Status:** Draft untuk validasi kebutuhan\
**Platform:** Web application responsif\
**Target pengguna:** Pemilik bisnis retail, manajer toko/cabang, kasir,
staf inventori, dan administrator

------------------------------------------------------------------------

## 1. Ringkasan Produk

SmartPOS adalah sistem Point of Sales (POS) berbasis web untuk mengelola
transaksi penjualan dan operasional bisnis retail, baik satu toko maupun
banyak cabang. Sistem mengintegrasikan proses kasir, katalog produk,
persediaan, pemasok, pelanggan, karyawan, retur, serta pelaporan ke
dalam satu aplikasi.

Fokus utama SmartPOS adalah memastikan transaksi dapat dilakukan secara
cepat dan akurat, perubahan stok tercatat secara konsisten, hak akses
setiap pengguna terkontrol, dan pemilik bisnis memperoleh gambaran
kinerja toko secara terpusat.

### 1.1 Masalah yang ingin diselesaikan

1.  Pencatatan transaksi manual rentan terhadap kesalahan input dan
    perhitungan.
2.  Data penjualan dan stok sering terpisah sehingga jumlah persediaan
    tidak mencerminkan transaksi terbaru.
3.  Pemilik kesulitan membandingkan performa penjualan antarperiode,
    kasir, produk, dan cabang.
4.  Pengelolaan retur, pembatalan, dan koreksi stok tidak selalu
    memiliki jejak audit yang memadai.
5.  Pengelolaan beberapa cabang membutuhkan data terpusat dengan batas
    akses yang jelas.

### 1.2 Tujuan produk

-   Mempercepat proses transaksi kasir.
-   Mengurangi kesalahan perhitungan harga, diskon, pajak, dan
    pembayaran.
-   Memperbarui stok secara otomatis berdasarkan transaksi yang sah.
-   Menyediakan visibilitas operasional lintas cabang.
-   Menyajikan laporan penjualan, keuntungan, produk, dan kinerja kasir.
-   Menjaga akuntabilitas melalui otorisasi, histori perubahan, dan
    audit log.

### 1.3 Indikator keberhasilan

  -----------------------------------------------------------------------
  Indikator                           Ukuran keberhasilan yang diusulkan
  ----------------------------------- -----------------------------------
  Kecepatan transaksi                 Alur transaksi normal dapat
                                      diselesaikan tanpa perpindahan
                                      halaman yang tidak perlu

  Akurasi transaksi                   Total item, diskon, pajak,
                                      pembayaran, dan kembalian konsisten

  Konsistensi stok                    Setiap transaksi selesai
                                      menghasilkan mutasi stok yang dapat
                                      ditelusuri

  Keterlacakan                        Transaksi, retur, pembatalan, dan
                                      penyesuaian stok memiliki identitas
                                      pelaku dan waktu

  Kualitas laporan                    Nilai laporan dapat direkonsiliasi
                                      dengan transaksi dan mutasi stok
                                      sumber

  Multi-cabang                        Pengguna berwenang dapat melihat
                                      data sesuai cakupan cabang yang
                                      diberikan
  -----------------------------------------------------------------------

Target numerik untuk waktu respons, kapasitas transaksi, dan
ketersediaan layanan perlu ditetapkan setelah volume operasional dan
infrastruktur dikonfirmasi.

------------------------------------------------------------------------

## 2. Ruang Lingkup

### 2.1 Termasuk dalam cakupan MVP

1.  Autentikasi dan manajemen pengguna.
2.  Role-based access control (RBAC) dan pembatasan data berdasarkan
    cabang.
3.  Manajemen cabang dan konfigurasi toko.
4.  Manajemen produk, kategori, barcode, harga, dan status produk.
5.  Antarmuka kasir/POS.
6.  Keranjang, diskon, pajak, pembayaran, kembalian, dan struk.
7.  Pengelolaan stok dan histori mutasi persediaan.
8.  Pencatatan pemasok dan penerimaan/pembelian stok sederhana.
9.  Manajemen pelanggan.
10. Retur penjualan dan pembatalan dengan otorisasi.
11. Dashboard dan laporan dasar.
12. Audit log aktivitas penting.

### 2.2 Pengembangan lanjutan

-   Integrasi payment gateway dan terminal pembayaran.
-   Integrasi perangkat kasir khusus seperti cash drawer dan printer
    struk melalui mekanisme yang kompatibel dengan browser.
-   Program loyalitas, poin, voucher, dan promosi kompleks.
-   Purchase order dan alur persetujuan pembelian bertingkat.
-   Transfer stok antar-cabang dengan proses pengiriman dan penerimaan.
-   Akuntansi penuh, buku besar, rekonsiliasi bank, dan perpajakan
    lanjutan.
-   Aplikasi mobile native.
-   Mode offline-first dengan sinkronisasi saat koneksi pulih.
-   Integrasi marketplace, e-commerce, dan layanan pihak ketiga.

### 2.3 Di luar cakupan MVP

-   Penggajian dan HRIS lengkap.
-   Manufaktur, resep produksi, dan bill of materials.
-   Manajemen gudang kompleks seperti slotting dan wave picking.
-   Perencanaan permintaan berbasis machine learning.
-   Sistem franchise dan konsolidasi keuangan tingkat korporasi.

------------------------------------------------------------------------

## 3. Persona dan Hak Akses

Sistem menerapkan RBAC. Hak akses tidak hanya ditentukan oleh role,
tetapi juga oleh cakupan data seperti organisasi dan cabang.

  -----------------------------------------------------------------------
  Persona                 Kebutuhan utama         Hak akses utama
  ----------------------- ----------------------- -----------------------
  Owner                   Memantau seluruh bisnis Semua cabang, laporan
                                                  konsolidasi,
                                                  konfigurasi, pengguna,
                                                  dan audit

  Admin                   Mengelola konfigurasi   Master data dan
                          operasional             pengguna sesuai izin
                                                  yang diberikan

  Branch Manager          Mengelola satu atau     Transaksi, stok, kasir,
                          beberapa cabang         dan laporan pada cabang
                                                  yang ditugaskan

  Cashier                 Melayani pelanggan      Membuat transaksi,
                                                  menerima pembayaran,
                                                  melihat transaksi yang
                                                  diizinkan

  Inventory Staff         Mengelola persediaan    Penerimaan,
                                                  penyesuaian, stok
                                                  opname, dan mutasi
                                                  sesuai cabang

  Auditor/Viewer          Memeriksa data tanpa    Melihat laporan,
                          mengubahnya             transaksi, dan audit
                                                  log sesuai cakupan
  -----------------------------------------------------------------------

### 3.1 Ketentuan otorisasi

-   Setiap pengguna harus memiliki role aktif dan cakupan cabang.
-   Kasir hanya dapat bertransaksi pada cabang yang ditugaskan.
-   Aksi sensitif seperti void, retur, diskon khusus, dan penyesuaian
    stok dapat memerlukan izin tambahan atau persetujuan manajer.
-   Pengguna tidak boleh menaikkan hak aksesnya sendiri.
-   Perubahan role, cakupan cabang, dan status akun harus tercatat di
    audit log.
-   API wajib memvalidasi otorisasi di sisi server; menyembunyikan
    tombol di frontend tidak dianggap sebagai kontrol keamanan.

------------------------------------------------------------------------

## 4. Alur Bisnis Utama

### 4.1 Alur penjualan

1.  Kasir login dan memilih atau dikunci ke cabang tempat bertugas.
2.  Kasir membuka halaman POS.
3.  Kasir mencari produk atau memindai barcode.
4.  Sistem menambahkan produk ke keranjang dan menampilkan harga serta
    ketersediaan stok.
5.  Kasir mengubah kuantitas atau menghapus item.
6.  Sistem menghitung subtotal, diskon, pajak, dan total akhir.
7.  Kasir memilih metode pembayaran dan memasukkan nominal yang diterima
    bila relevan.
8.  Sistem memvalidasi pembayaran.
9.  Sistem menyimpan transaksi dan item transaksi secara atomik.
10. Sistem mencatat mutasi stok keluar.
11. Sistem menghasilkan nomor transaksi dan struk.
12. Kasir dapat mencetak atau membagikan struk digital sesuai fitur yang
    tersedia.

### 4.2 Alur penerimaan stok

1.  Staf memilih cabang dan pemasok.
2.  Staf memasukkan daftar produk, kuantitas, dan harga beli.
3.  Sistem memvalidasi produk dan kuantitas.
4.  Staf menyimpan penerimaan stok.
5.  Sistem menambah stok dan mencatat mutasi masuk.
6.  Histori penerimaan dapat ditelusuri berdasarkan pemasok, pengguna,
    tanggal, dan cabang.

### 4.3 Alur retur

1.  Pengguna mencari transaksi asli menggunakan nomor transaksi.
2.  Sistem menampilkan item yang masih memenuhi kebijakan retur.
3.  Pengguna memilih item dan kuantitas yang dikembalikan.
4.  Pengguna memilih alasan retur dan metode penyelesaian.
5.  Sistem memvalidasi jumlah retur kumulatif agar tidak melebihi jumlah
    yang dibeli.
6.  Jika disetujui, sistem membuat catatan retur dan mutasi stok sesuai
    kondisi barang.
7.  Sistem mencatat pengembalian dana, kredit toko, atau penyelesaian
    lain sesuai kebijakan bisnis.
8.  Semua langkah tercatat di audit log.

### 4.4 Alur pembatalan/void

1.  Pengguna memilih transaksi yang akan dibatalkan.
2.  Sistem memeriksa status transaksi dan izin pengguna.
3.  Untuk transaksi yang sudah dibayar, pembatalan wajib mengikuti
    kebijakan refund dan tidak menghapus transaksi sumber.
4.  Sistem membuat catatan pembatalan, pembalikan pembayaran bila
    relevan, dan mutasi stok balik.
5.  Sistem menyimpan alasan, pelaku, waktu, dan pemberi persetujuan.

------------------------------------------------------------------------

## 5. Kebutuhan Fungsional

Prioritas: **P0** = wajib untuk MVP; **P1** = penting setelah alur inti
stabil; **P2** = pengembangan lanjutan.

### 5.1 Autentikasi dan akun pengguna

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  AUTH-01           Pengguna dapat    P0                Kredensial valid
                    login menggunakan                   membuka sesi;
                    identitas akun                      kredensial salah
                    dan kata sandi                      ditolak dengan
                                                        pesan aman

  AUTH-02           Pengguna dapat    P0                Sesi/token tidak
                    logout                              lagi dapat
                                                        digunakan setelah
                                                        logout

  AUTH-03           Admin dapat       P0                Akun nonaktif
                    membuat,                            tidak dapat login
                    mengubah,                           
                    menonaktifkan,                      
                    dan mengaktifkan                    
                    akun                                

  AUTH-04           Admin dapat       P0                Akses dibatasi
                    menetapkan role                     sesuai role dan
                    dan cabang                          cabang
                    pengguna                            

  AUTH-05           Sistem            P1                Pengguna dapat
                    menyediakan                         mengatur ulang
                    proses reset kata                   kata sandi
                    sandi                               melalui mekanisme
                                                        verifikasi

  AUTH-06           Sistem mencatat   P1                Catatan tersedia
                    login penting dan                   untuk pemeriksaan
                    kegagalan                           keamanan
                    autentikasi                         
  -----------------------------------------------------------------------

### 5.2 Organisasi dan cabang

  -------------------------------------------------------------------------
  ID                Kebutuhan           Prioritas         Kriteria
                                                          penerimaan
  ----------------- ------------------- ----------------- -----------------
  BR-01             Owner/admin dapat   P0                Cabang memiliki
                    membuat dan                           kode unik, nama,
                    mengubah data                         alamat, dan
                    cabang                                status

  BR-02             Sistem mengaitkan   P0                Data transaksi
                    transaksi dan                         selalu memiliki
                    mutasi stok ke                        referensi cabang
                    cabang                                

  BR-03             Pengguna dapat      P0                Pengguna hanya
                    ditugaskan ke satu                    mengakses cabang
                    atau beberapa                         yang diizinkan
                    cabang                                

  BR-04             Owner dapat melihat P0                Dashboard
                    ringkasan seluruh                     konsolidasi hanya
                    cabang                                tersedia bagi
                                                          role berwenang

  BR-05             Sistem mendukung    P1                Perhitungan dan
                    konfigurasi zona                      tampilan
                    waktu, mata uang,                     mengikuti
                    format struk, dan                     konfigurasi aktif
                    pajak per                             
                    organisasi/cabang                     
  -------------------------------------------------------------------------

### 5.3 Manajemen produk dan kategori

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  PROD-01           Admin dapat       P0                Produk aktif
                    menambah,                           dapat dipilih
                    melihat,                            pada POS; produk
                    mengubah, dan                       nonaktif tidak
                    menonaktifkan                       dapat dijual
                    produk                              

  PROD-02           Produk memiliki   P0                Sistem menolak
                    SKU/kode internal                   SKU duplikat
                    yang unik                           dalam ruang
                                                        lingkup yang
                                                        ditetapkan

  PROD-03           Produk dapat      P0                Pemindaian
                    memiliki satu                       barcode menemukan
                    atau lebih                          produk yang tepat
                    barcode                             

  PROD-04           Produk memiliki   P0                Data wajib
                    nama, kategori,                     divalidasi
                    satuan, harga                       sebelum disimpan
                    jual, dan status                    

  PROD-05           Admin dapat       P0                Produk dapat
                    mengelola                           difilter
                    kategori produk                     berdasarkan
                                                        kategori

  PROD-06           Sistem mendukung  P0                Harga beli
                    harga beli dan                      dibatasi untuk
                    harga jual                          role berwenang

  PROD-07           Sistem mendukung  P1                Gambar tampil
                    gambar dan                          pada detail
                    deskripsi produk                    produk dan/atau
                                                        POS

  PROD-08           Sistem mendukung  P1                Setiap variasi
                    variasi produk                      dapat memiliki
                    seperti ukuran                      SKU/barcode dan
                    atau warna                          stok tersendiri

  PROD-09           Sistem mendukung  P1                Baris tidak valid
                    impor dan ekspor                    dilaporkan tanpa
                    master produk                       merusak data
                                                        valid yang telah
                                                        diproses
  -----------------------------------------------------------------------

### 5.4 Antarmuka kasir/POS

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  POS-01            Kasir dapat       P0                Hasil relevan
                    mencari produk                      tampil dan dapat
                    berdasarkan nama,                   ditambahkan ke
                    SKU, atau barcode                   keranjang

  POS-02            Kasir dapat       P0                Barcode terbaca
                    menggunakan                         dan produk
                    barcode scanner                     ditemukan tanpa
                    yang berperilaku                    input manual
                    sebagai input                       tambahan
                    keyboard                            

  POS-03            Kasir dapat       P0                Total dihitung
                    menambah,                           ulang setiap kali
                    mengurangi,                         keranjang berubah
                    mengubah                            
                    kuantitas, dan                      
                    menghapus item                      

  POS-04            Sistem            P0                Informasi stok
                    menampilkan stok                    berasal dari
                    tersedia saat                       cabang aktif
                    produk dipilih                      

  POS-05            Sistem mencegah   P0                Checkout ditolak
                    penjualan                           jika stok tidak
                    melebihi stok                       mencukupi
                    jika kebijakan                      
                    stok negatif                        
                    tidak diaktifkan                    

  POS-06            Kasir dapat       P0                Diskon
                    menerapkan diskon                   tervalidasi dan
                    item atau                           tercatat pada
                    transaksi sesuai                    detail transaksi
                    izin                                

  POS-07            Sistem menghitung P0                Pajak dihitung
                    pajak berdasarkan                   konsisten dan
                    konfigurasi                         ditampilkan
                                                        secara transparan

  POS-08            Kasir dapat       P1                Keranjang
                    menahan dan                         tersimpan
                    melanjutkan                         sementara dan
                    transaksi                           dapat dipulihkan
                    (hold/resume)                       oleh pengguna
                                                        berwenang

  POS-09            Kasir dapat       P1                Transaksi
                    menambahkan                         tersimpan dengan
                    pelanggan ke                        referensi
                    transaksi                           pelanggan

  POS-10            Sistem            P0                Nilai rincian
                    menampilkan                         sesuai dengan
                    ringkasan                           aturan pembulatan
                    subtotal, diskon,                   yang ditetapkan
                    pajak, dan total                    

  POS-11            Sistem mencegah   P0                Satu permintaan
                    checkout ganda                      checkout hanya
                    akibat klik                         menghasilkan satu
                    berulang atau                       transaksi
                    retry jaringan                      

  POS-12            Kasir dapat       P1                Catatan tersimpan
                    menambahkan                         pada transaksi
                    catatan transaksi                   
  -----------------------------------------------------------------------

### 5.5 Pembayaran dan struk

  -----------------------------------------------------------------------------
  ID                Kebutuhan               Prioritas         Kriteria
                                                              penerimaan
  ----------------- ----------------------- ----------------- -----------------
  PAY-01            Sistem mendukung        P0                Nominal diterima
                    pembayaran tunai                          divalidasi dan
                                                              kembalian
                                                              dihitung

  PAY-02            Sistem mendukung        P0                Metode dan
                    pembayaran non-tunai                      referensi
                    yang dicatat manual                       pembayaran dapat
                                                              disimpan

  PAY-03            Sistem mendukung        P1                Total alokasi
                    pembayaran                                pembayaran harus
                    gabungan/multi-tender                     sama dengan total
                                                              tagihan

  PAY-04            Sistem memvalidasi      P0                Transaksi tidak
                    pembayaran sebelum                        berstatus paid
                    transaksi diselesaikan                    jika pembayaran
                                                              belum mencukupi

  PAY-05            Sistem menghasilkan     P0                Nomor transaksi
                    nomor transaksi unik                      tidak duplikat
                                                              dan dapat dicari

  PAY-06            Sistem menghasilkan     P0                Struk memuat
                    struk digital                             identitas toko,
                                                              nomor transaksi,
                                                              waktu, item,
                                                              total,
                                                              pembayaran, dan
                                                              kembalian

  PAY-07            Struk dapat dicetak     P1                Tata letak struk
                    atau disimpan sebagai                     terbaca pada
                    PDF melalui browser                       ukuran kertas
                                                              yang didukung

  PAY-08            Sistem menyimpan status P0                Riwayat
                    pembayaran dan                            pembayaran dapat
                    referensi pembayaran                      ditelusuri

  PAY-09            Sistem dapat mengirim   P2                Pengiriman hanya
                    struk melalui kanal                       dilakukan setelah
                    eksternal                                 integrasi dan
                                                              persetujuan kanal
                                                              tersedia
  -----------------------------------------------------------------------------

### 5.6 Persediaan dan mutasi stok

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  INV-01            Sistem menyimpan  P0                Saldo stok dapat
                    stok per produk                     dibaca
                    dan cabang                          berdasarkan
                                                        cabang

  INV-02            Penjualan yang    P0                Mutasi stok
                    berhasil                            keluar terhubung
                    mengurangi stok                     dengan transaksi
                    secara otomatis                     

  INV-03            Retur barang      P0                Mutasi stok masuk
                    layak jual dapat                    terhubung dengan
                    menambah stok                       retur

  INV-04            Barang retur      P0                Kondisi barang
                    rusak/tidak layak                   dan lokasi stok
                    jual tidak                          tercatat
                    menambah stok                       
                    tersedia                            

  INV-05            Staf dapat        P0                Penyesuaian
                    melakukan                           mencatat stok
                    penyesuaian stok                    sebelum/sesudah
                    dengan alasan                       dan pelaku

  INV-06            Sistem            P0                Mutasi dapat
                    menyediakan                         difilter
                    histori mutasi                      berdasarkan
                    stok                                produk, cabang,
                                                        jenis, dan
                                                        periode

  INV-07            Sistem            P1                Produk di bawah
                    menyediakan                         ambang batas
                    peringatan stok                     ditandai
                    minimum                             

  INV-08            Staf dapat        P1                Selisih stok
                    melakukan stok                      fisik dan sistem
                    opname                              menghasilkan
                                                        usulan
                                                        penyesuaian

  INV-09            Sistem mendukung  P1                Pengiriman dan
                    transfer stok                       penerimaan
                    antar-cabang                        tercatat sebagai
                                                        tahapan terpisah

  INV-10            Sistem mendukung  P1                Kebijakan
                    kebijakan stok                      diterapkan
                    negatif yang                        konsisten pada
                    dapat                               proses checkout
                    dikonfigurasi                       
  -----------------------------------------------------------------------

### 5.7 Pemasok dan pembelian/penerimaan barang

  ----------------------------------------------------------------------------
  ID                Kebutuhan              Prioritas         Kriteria
                                                             penerimaan
  ----------------- ---------------------- ----------------- -----------------
  SUP-01            Admin dapat mengelola  P0                Data pemasok
                    data pemasok                             dapat dibuat,
                                                             diubah, dicari,
                                                             dan dinonaktifkan

  PUR-01            Staf dapat mencatat    P0                Dokumen memuat
                    penerimaan/pembelian                     pemasok, cabang,
                    barang                                   tanggal, item,
                                                             kuantitas, dan
                                                             harga beli

  PUR-02            Penerimaan yang        P0                Mutasi stok masuk
                    dikonfirmasi menambah                    memiliki
                    stok                                     referensi dokumen
                                                             penerimaan

  PUR-03            Sistem mencegah        P0                Pengiriman ulang
                    dokumen penerimaan                       permintaan tidak
                    diproses ganda                           menggandakan stok

  PUR-04            Sistem menyimpan       P1                Dokumen draft
                    status draft dan                         tidak memengaruhi
                    posted                                   stok sampai
                                                             diposting
  ----------------------------------------------------------------------------

### 5.8 Pelanggan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  CUST-01           Kasir/admin dapat P1                Data pelanggan
                    membuat dan                         dapat dicari saat
                    mengubah data                       transaksi
                    pelanggan                           

  CUST-02           Sistem menyimpan  P1                Histori hanya
                    identitas kontak                    dapat dilihat
                    dan histori                         oleh role
                    pembelian                           berwenang
                    pelanggan                           

  CUST-03           Sistem dapat      P0                Penjualan tetap
                    mengaitkan                          dapat dilakukan
                    transaksi dengan                    tanpa data
                    pelanggan                           pelanggan
                    umum/guest                          

  CUST-04           Sistem mencegah   P2                Potensi duplikasi
                    duplikasi                           ditandai untuk
                    pelanggan                           pemeriksaan
                    berdasarkan                         
                    aturan identitas                    
                    yang ditetapkan                     
  -----------------------------------------------------------------------

### 5.9 Retur, refund, dan pembatalan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  RET-01            Pengguna          P0                Pencarian
                    berwenang dapat                     berdasarkan nomor
                    mencari transaksi                   transaksi
                    untuk diproses                      berhasil
                    retur                               

  RET-02            Sistem membatasi  P0                Retur berlebih
                    kuantitas retur                     ditolak
                    terhadap sisa                       
                    kuantitas yang                      
                    belum diretur                       

  RET-03            Retur wajib       P0                Data alasan dan
                    memiliki alasan                     identitas
                    dan pelaku                          pengguna
                                                        tersimpan

  RET-04            Sistem membedakan P0                Dampak stok
                    barang layak jual                   mengikuti kondisi
                    dan tidak layak                     barang
                    jual                                

  RET-05            Sistem mencatat   P0                Nilai dan metode
                    refund atau                         penyelesaian
                    bentuk                              dapat ditelusuri
                    penyelesaian lain                   

  RET-06            Void transaksi    P0                Kasir tanpa izin
                    membutuhkan izin                    tidak dapat
                    yang sesuai                         melakukan void

  RET-07            Transaksi yang    P0                Koreksi dilakukan
                    telah diposting                     melalui
                    tidak dihapus                       void/reversal
                    permanen                            dengan jejak
                                                        audit

  RET-08            Sistem mendukung  P1                Persetujuan dan
                    persetujuan                         pemberi
                    manajer untuk                       persetujuan
                    tindakan sensitif                   tercatat
  -----------------------------------------------------------------------

### 5.10 Dashboard dan laporan

  -----------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria
                                                        penerimaan
  ----------------- ----------------- ----------------- -----------------
  REP-01            Dashboard         P0                Data mengikuti
                    menampilkan                         zona waktu dan
                    ringkasan                           cabang yang
                    penjualan hari                      dipilih
                    ini                                 

  REP-02            Owner dapat       P0                Perbandingan
                    membandingkan                       hanya mencakup
                    performa                            cabang yang dapat
                    antar-cabang                        diakses

  REP-03            Sistem            P0                Filter periode
                    menyediakan                         dan cabang
                    laporan penjualan                   berfungsi
                    harian, mingguan,                   
                    dan bulanan                         

  REP-04            Sistem            P0                Peringkat
                    menyediakan                         dihitung dari
                    laporan produk                      kuantitas atau
                    terlaris                            nilai penjualan
                                                        dengan definisi
                                                        yang jelas

  REP-05            Sistem            P1                Laporan memuat
                    menyediakan                         jumlah transaksi,
                    laporan performa                    nilai penjualan,
                    kasir                               dan metrik yang
                                                        disepakati

  REP-06            Sistem            P1                Perhitungan
                    menyediakan                         memakai harga
                    laporan                             pokok yang
                    keuntungan kotor                    ditetapkan dan
                                                        aturan
                                                        retur/diskon

  REP-07            Sistem            P1                Nilai stok sesuai
                    menyediakan                         saldo persediaan
                    laporan stok dan                    per cabang
                    stok minimum                        

  REP-08            Laporan dapat     P1                Ekspor mengikuti
                    diekspor ke                         filter dan hak
                    CSV/XLSX/PDF                        akses pengguna

  REP-09            Laporan           P0                Kombinasi filter
                    menyediakan                         menghasilkan data
                    filter tanggal,                     yang konsisten
                    cabang, kategori,                   
                    produk, dan kasir                   
                    sesuai konteks                      
  -----------------------------------------------------------------------

**Definisi metrik yang wajib disepakati:**

-   **Penjualan bruto:** nilai item sebelum diskon dan pengembalian,
    sesuai kebijakan pelaporan.
-   **Diskon:** potongan pada item atau transaksi.
-   **Penjualan neto:** penjualan setelah diskon dan retur sesuai aturan
    akuntansi yang ditetapkan.
-   **Pajak:** dicatat terpisah agar tidak otomatis dianggap sebagai
    pendapatan.
-   **Harga pokok penjualan (HPP/COGS):** membutuhkan metode penilaian
    persediaan yang disepakati.
-   **Laba kotor:** penjualan neto dikurangi HPP; belum dikurangi biaya
    operasional.
-   **Performa kasir:** harus mendefinisikan apakah transaksi void/retur
    dihitung pada kasir pembuat transaksi atau pelaku tindakan.

### 5.11 Audit log

  ------------------------------------------------------------------------------
  ID                Kebutuhan         Prioritas         Kriteria penerimaan
  ----------------- ----------------- ----------------- ------------------------
  AUD-01            Sistem mencatat   P1                Waktu dan identitas
                    aktivitas login                     pengguna tercatat
                    dan logout yang                     
                    relevan                             

  AUD-02            Sistem mencatat   P0                Nilai sebelum/sesudah
                    perubahan master                    tersedia untuk perubahan
                    produk, harga,                      penting
                    pengguna, role,                     
                    dan cabang                          

  AUD-03            Sistem mencatat   P0                Alasan, pelaku, waktu,
                    void, retur,                        dan referensi dokumen
                    refund, dan                         tersedia
                    penyesuaian stok                    

  AUD-04            Audit log tidak   P0                Endpoint aplikasi tidak
                    dapat diubah oleh                   menyediakan
                    pengguna                            pengubahan/penghapusan
                    operasional                         log

  AUD-05            Admin/auditor     P1                Filter pengguna, aksi,
                    dapat memfilter                     entitas, cabang, dan
                    audit log                           periode berfungsi
  ------------------------------------------------------------------------------

------------------------------------------------------------------------

## 6. Aturan Bisnis

1.  Setiap transaksi memiliki satu cabang, satu pembuat transaksi, waktu
    transaksi, dan nomor transaksi unik.
2.  Harga produk yang digunakan dalam transaksi disimpan sebagai
    snapshot. Perubahan harga master tidak mengubah transaksi historis.
3.  Detail transaksi menyimpan snapshot nama/SKU produk, harga satuan,
    kuantitas, diskon, pajak, dan total baris.
4.  Transaksi dan mutasi stok harus diproses dalam satu unit transaksi
    database agar tidak terjadi transaksi dibayar tanpa mutasi stok atau
    sebaliknya.
5.  Checkout harus menggunakan idempotency key atau mekanisme setara
    untuk mencegah duplikasi akibat retry.
6.  Stok tidak boleh berubah hanya karena item dimasukkan ke keranjang.
    Perubahan stok terjadi ketika transaksi dikonfirmasi sesuai
    kebijakan bisnis.
7.  Sistem harus menangani dua kasir yang membeli stok terakhir secara
    bersamaan melalui penguncian atau kontrol konkurensi di database.
8.  Transaksi yang telah selesai tidak boleh dihapus permanen.
9.  Void, retur, refund, dan penyesuaian stok harus menghasilkan catatan
    pembalik/koreksi, bukan menghilangkan histori sumber.
10. Retur parsial diperbolehkan selama jumlah kumulatif retur tidak
    melebihi jumlah yang dibeli.
11. Pengembalian barang ke stok bergantung pada kondisi barang dan
    keputusan pemeriksaan.
12. Diskon di atas ambang batas tertentu dapat memerlukan persetujuan
    manajer.
13. Pembulatan nominal, urutan penerapan diskon dan pajak, serta apakah
    harga sudah termasuk pajak harus menjadi konfigurasi eksplisit.
14. Nilai keuntungan hanya dapat ditampilkan jika metode HPP dan data
    harga beli memadai.
15. Seluruh waktu disimpan secara konsisten di server dan ditampilkan
    mengikuti zona waktu organisasi/cabang.
16. Semua query data bisnis harus menerapkan pembatasan organisasi dan
    cabang dari konteks pengguna.

------------------------------------------------------------------------

## 7. Kebutuhan Non-Fungsional

### 7.1 Performa

-   Halaman POS harus memprioritaskan pencarian produk, pembaruan
    keranjang, dan checkout.
-   Operasi umum harus memberikan umpan balik yang jelas ketika sedang
    diproses.
-   Daftar dan laporan menggunakan pagination, filter server-side, dan
    indeks database yang sesuai.
-   Redis dapat digunakan untuk cache data yang aman di-cache, rate
    limiting, dan pekerjaan asynchronous; Redis bukan sumber kebenaran
    stok atau transaksi.

### 7.2 Keamanan

-   Password disimpan menggunakan algoritma hashing yang
    direkomendasikan Laravel.
-   Semua komunikasi produksi menggunakan HTTPS.
-   Validasi dan otorisasi dilakukan di backend.
-   Terapkan proteksi CSRF sesuai pola autentikasi, validasi input,
    escaping output, dan rate limiting.
-   Rahasia aplikasi tidak disimpan dalam source code atau image Docker.
-   Data sensitif hanya dapat diakses oleh role yang berwenang.
-   Perubahan sensitif dan tindakan finansial tercatat di audit log.
-   Terapkan kebijakan backup dan uji pemulihan secara berkala.

### 7.3 Reliabilitas dan integritas data

-   Checkout, pembayaran internal, dan mutasi stok menggunakan database
    transaction.
-   Gunakan foreign key, unique constraint, dan validasi domain.
-   Operasi yang dapat diulang harus idempotent.
-   Kegagalan satu proses tidak boleh meninggalkan status transaksi yang
    ambigu.
-   Sediakan mekanisme rekonsiliasi untuk mendeteksi ketidaksesuaian
    transaksi dan stok.

### 7.4 Skalabilitas

-   Sistem mendukung pertumbuhan jumlah produk, transaksi, pengguna, dan
    cabang.
-   Query laporan berat dapat dipisahkan dari jalur transaksi real-time.
-   Pekerjaan ekspor dan notifikasi dapat diproses melalui queue.
-   Struktur data harus memastikan isolasi organisasi/cabang.

### 7.5 Usability dan aksesibilitas

-   Antarmuka POS harus dapat digunakan dengan keyboard dan barcode
    scanner.
-   Tombol tindakan utama mudah dijangkau dan status proses terlihat
    jelas.
-   Form memiliki validasi dan pesan kesalahan yang dapat
    ditindaklanjuti.
-   Layout responsif untuk desktop, tablet, dan ukuran layar kasir yang
    umum.
-   Warna tidak menjadi satu-satunya penanda status.

### 7.6 Kompatibilitas

-   Mendukung browser modern berbasis Chromium, Firefox, dan Safari
    versi yang masih didukung.
-   Perangkat barcode scanner yang bertindak sebagai keyboard didukung
    sebagai baseline.
-   Kompatibilitas printer struk, cash drawer, dan perangkat khusus
    perlu diuji pada perangkat target.

------------------------------------------------------------------------

## 8. Struktur Halaman dan Navigasi

### 8.1 Area umum

-   Login
-   Lupa/reset kata sandi
-   Profil pengguna
-   Notifikasi sistem

### 8.2 Dashboard

-   Ringkasan KPI
-   Grafik tren penjualan
-   Perbandingan cabang
-   Produk terlaris
-   Peringatan stok minimum
-   Aktivitas operasional terbaru

### 8.3 POS

-   Pencarian/pemindaian produk
-   Kategori dan daftar produk
-   Keranjang belanja
-   Diskon dan pajak
-   Pemilihan pelanggan
-   Pembayaran
-   Konfirmasi dan struk
-   Transaksi tertahan

### 8.4 Master data

-   Produk
-   Kategori
-   Barcode/SKU
-   Pemasok
-   Pelanggan
-   Karyawan/pengguna
-   Role dan izin
-   Cabang

### 8.5 Persediaan

-   Ringkasan stok
-   Mutasi stok
-   Penerimaan barang
-   Penyesuaian stok
-   Stok opname
-   Transfer antar-cabang
-   Peringatan stok minimum

### 8.6 Penjualan

-   Daftar transaksi
-   Detail transaksi
-   Retur
-   Void/pembatalan
-   Refund

### 8.7 Laporan

-   Penjualan
-   Keuntungan kotor
-   Produk terlaris
-   Performa kasir
-   Persediaan
-   Perbandingan cabang

### 8.8 Pengaturan dan audit

-   Profil toko
-   Pengaturan pajak dan diskon
-   Nomor transaksi
-   Format struk
-   Audit log

------------------------------------------------------------------------

## 9. Model Data Konseptual

Entitas inti yang disarankan:

  -----------------------------------------------------------------------
  Entitas                             Atribut penting / tanggung jawab
  ----------------------------------- -----------------------------------
  organizations                       Identitas pemilik/tenant dan
                                      konfigurasi tingkat organisasi

  branches                            Kode, nama, alamat, status, zona
                                      waktu

  users                               Identitas akun, kredensial, status

  roles                               Nama role dan deskripsi

  permissions                         Daftar izin granular

  user_branch_assignments             Relasi pengguna dengan cabang

  role_permissions                    Relasi role dengan izin

  categories                          Kategori produk

  products                            SKU, nama, satuan, harga, kategori,
                                      status

  product_barcodes                    Satu atau beberapa barcode per
                                      produk/variasi

  product_variants                    Variasi produk bila digunakan

  branch_stocks                       Saldo stok per produk/variasi dan
                                      cabang

  stock_movements                     Mutasi masuk/keluar/penyesuaian
                                      dengan referensi sumber

  suppliers                           Data pemasok

  purchase_receipts                   Dokumen penerimaan/pembelian

  purchase_receipt_items              Rincian produk, kuantitas, dan
                                      harga beli

  customers                           Data pelanggan

  sales                               Header transaksi penjualan

  sale_items                          Snapshot item transaksi

  payments                            Satu atau beberapa pembayaran per
                                      transaksi

  returns                             Header retur dan status

  return_items                        Item dan kuantitas retur

  refunds                             Catatan pengembalian
                                      dana/penyelesaian

  cash_sessions                       Sesi kasir/laci kas jika
                                      pengelolaan kas diterapkan

  audit_logs                          Aktor, aksi, entitas, nilai
                                      sebelum/sesudah, waktu

  idempotency_records                 Kunci dan hasil permintaan yang
                                      harus idempotent
  -----------------------------------------------------------------------

### 9.1 Relasi dan prinsip desain

-   Organisasi memiliki banyak cabang dan pengguna.
-   Produk merupakan master organisasi; stok disimpan per cabang.
-   Penjualan memiliki banyak sale_items dan payments.
-   Setiap sale_item menyimpan snapshot harga dan informasi produk saat
    transaksi.
-   Stock movement memiliki referensi ke sumber seperti sale, return,
    purchase receipt, atau adjustment.
-   Retur selalu merujuk transaksi dan item penjualan asal.
-   Audit log menyimpan identitas aktor dan referensi entitas.
-   Gunakan soft delete untuk master data yang perlu dipertahankan dalam
    histori; jangan gunakan soft delete sebagai pengganti pembalikan
    transaksi finansial.
-   Saldo stok dapat disimpan sebagai nilai terdenormalisasi untuk
    performa, tetapi harus dapat direkonsiliasi terhadap ledger
    stock_movements.

------------------------------------------------------------------------

## 10. Arsitektur Teknis Tingkat Tinggi

### 10.1 Teknologi

  -----------------------------------------------------------------------
  Lapisan                 Teknologi               Tanggung jawab
  ----------------------- ----------------------- -----------------------
  Frontend                React.js, TypeScript,   UI kasir, dashboard,
                          Bootstrap               master data, laporan

  Backend                 PHP, Laravel            REST API, validasi,
                                                  otorisasi, aturan
                                                  bisnis

  Database                MySQL                   Sumber kebenaran
                                                  transaksi, stok, dan
                                                  master data

  Cache/Queue             Redis                   Cache, queue, rate
                                                  limiting, data
                                                  sementara

  Container               Docker, Docker Compose  Lingkungan pengembangan
                                                  dan deployment
                                                  terkontainerisasi
  -----------------------------------------------------------------------

### 10.2 Prinsip arsitektur

-   Frontend berkomunikasi dengan backend melalui API yang
    terdokumentasi.
-   Backend menjadi satu-satunya tempat penerapan aturan bisnis dan
    otorisasi.
-   MySQL menjadi sumber kebenaran untuk transaksi, pembayaran yang
    dicatat sistem, dan stok.
-   Redis digunakan untuk optimasi dan pemrosesan asynchronous, bukan
    sebagai penyimpanan utama transaksi.
-   Proses checkout menggunakan transaksi database dan kontrol
    konkurensi.
-   Pekerjaan non-kritis seperti ekspor laporan dapat diproses melalui
    queue.
-   Pisahkan konfigurasi environment development, staging, dan
    production.

### 10.3 Modul backend yang disarankan

1.  Authentication & Authorization
2.  Organization & Branch
3.  User & Role Management
4.  Product Catalog
5.  POS & Sales
6.  Payment
7.  Inventory
8.  Supplier & Purchasing
9.  Customer
10. Return & Refund
11. Reporting
12. Audit & Activity Log
13. System Configuration

### 10.4 Contoh kelompok endpoint API

Endpoint berikut merupakan rancangan awal, bukan kontrak final.

  Method     Endpoint                       Fungsi
  ---------- ------------------------------ -----------------------
  POST       `/api/auth/login`              Login
  POST       `/api/auth/logout`             Logout
  GET/POST   `/api/branches`                Daftar/buat cabang
  GET/POST   `/api/products`                Daftar/buat produk
  GET        `/api/products/search`         Pencarian produk POS
  GET        `/api/inventory/stocks`        Saldo stok
  GET/POST   `/api/sales`                   Daftar/buat transaksi
  GET        `/api/sales/{id}`              Detail transaksi
  POST       `/api/sales/{id}/void`         Void dengan otorisasi
  POST       `/api/sales/{id}/returns`      Membuat retur
  POST       `/api/purchase-receipts`       Mencatat penerimaan
  POST       `/api/inventory/adjustments`   Penyesuaian stok
  GET        `/api/reports/sales`           Laporan penjualan
  GET        `/api/reports/profit`          Laporan keuntungan
  GET        `/api/audit-logs`              Audit log

------------------------------------------------------------------------

## 11. Kriteria Penerimaan End-to-End

MVP dianggap memenuhi alur inti apabila skenario berikut berhasil diuji:

1.  **Penjualan tunai berhasil:** kasir memilih produk, memasukkan
    kuantitas, menerima uang, memperoleh kembalian, dan sistem menyimpan
    transaksi serta mengurangi stok tepat satu kali.
2.  **Barcode:** pemindaian barcode menambahkan produk yang sesuai ke
    keranjang.
3.  **Stok tidak cukup:** checkout ditolak jika stok tidak mencukupi dan
    kebijakan stok negatif tidak aktif.
4.  **Checkout ganda:** klik berulang atau pengiriman ulang request
    tidak membuat transaksi dan mutasi stok ganda.
5.  **Diskon dan pajak:** nilai akhir sesuai aturan konfigurasi dan
    rincian tampil pada struk.
6.  **Retur parsial:** sebagian kuantitas dapat diretur; retur
    berikutnya tidak dapat melebihi sisa kuantitas.
7.  **Retur barang rusak:** barang tidak masuk ke stok tersedia.
8.  **Void:** pengguna tanpa izin ditolak; pengguna berwenang dapat
    melakukan void dengan alasan dan jejak audit.
9.  **Penerimaan barang:** stok bertambah setelah dokumen penerimaan
    diposting.
10. **Isolasi cabang:** kasir cabang A tidak dapat melihat atau mengubah
    data cabang B tanpa izin.
11. **Laporan:** total penjualan pada laporan dapat direkonsiliasi
    dengan transaksi dalam filter periode dan cabang yang sama.
12. **Audit:** perubahan harga, retur, void, dan penyesuaian stok dapat
    ditelusuri ke pengguna dan waktu.

------------------------------------------------------------------------

## 12. Risiko, Ketergantungan, dan Mitigasi

  -----------------------------------------------------------------------
  Risiko/ketergantungan   Dampak                  Mitigasi
  ----------------------- ----------------------- -----------------------
  Definisi pajak belum    Total transaksi dan     Tetapkan aturan pajak,
  ditetapkan              laporan tidak konsisten inklusivitas harga, dan
                                                  pembulatan sebelum
                                                  implementasi

  Metode HPP belum        Laporan keuntungan      Pilih metode penilaian
  dipilih                 tidak akurat            persediaan dan
                                                  definisikan perhitungan
                                                  retur

  Konflik stok saat       Overselling atau saldo  Gunakan locking/atomic
  transaksi bersamaan     stok salah              update dan uji
                                                  konkurensi

  Perangkat printer       Struk tidak tercetak    Tetapkan perangkat
  berbeda-beda            konsisten               target dan lakukan uji
                                                  kompatibilitas

  Koneksi internet        Kasir tidak dapat       MVP memerlukan koneksi;
  terputus                menyelesaikan transaksi rancang offline mode
                                                  sebagai fase terpisah

  Hak akses terlalu luas  Kebocoran data atau     Terapkan least
                          penyalahgunaan          privilege dan pengujian
                                                  otorisasi per endpoint

  Koreksi transaksi       Sulit audit dan         Gunakan reversal/void
  menghapus histori       rekonsiliasi            dan ledger yang tidak
                                                  dihapus

  Data awal tidak bersih  Produk/barcode/stok     Sediakan template impor
                          tidak akurat            dan validasi sebelum
                                                  migrasi
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 13. Rencana Rilis

### Fase 1 --- Fondasi dan master data

-   Autentikasi dan RBAC.
-   Organisasi, cabang, dan penugasan pengguna.
-   Produk, kategori, SKU, barcode.
-   Pemasok dan pelanggan dasar.
-   Konfigurasi toko.

**Exit criteria:** pengguna dan master data dapat dikelola dengan
pembatasan cabang yang benar.

### Fase 2 --- POS dan transaksi

-   Pencarian produk dan barcode.
-   Keranjang, kuantitas, diskon, pajak.
-   Pembayaran tunai dan non-tunai tercatat manual.
-   Nomor transaksi dan struk.
-   Idempotensi dan konsistensi transaksi.

**Exit criteria:** alur penjualan end-to-end lolos uji fungsional dan
konkurensi dasar.

### Fase 3 --- Inventori dan kontrol operasional

-   Mutasi stok otomatis.
-   Penerimaan barang.
-   Penyesuaian stok.
-   Retur, refund, dan void.
-   Audit log.

**Exit criteria:** perubahan stok dan koreksi transaksi dapat ditelusuri
dan direkonsiliasi.

### Fase 4 --- Dashboard dan laporan

-   Dashboard harian.
-   Laporan penjualan.
-   Produk terlaris.
-   Perbandingan cabang.
-   Laporan performa kasir.
-   Laporan keuntungan setelah metode HPP disetujui.

**Exit criteria:** angka laporan tervalidasi terhadap data transaksi
sumber.

### Fase 5 --- Pengembangan lanjutan

-   Transfer stok antar-cabang.
-   Stok opname lanjutan.
-   Pembayaran terintegrasi.
-   Program loyalitas.
-   Integrasi kanal penjualan.
-   Offline-first bila kebutuhan bisnis mengharuskan.

------------------------------------------------------------------------

## 14. Pertanyaan Terbuka yang Harus Diputuskan

Keputusan berikut memengaruhi desain data dan aturan bisnis sehingga
perlu diselesaikan sebelum implementasi modul terkait.

1.  Apakah SmartPOS digunakan oleh satu perusahaan/organisasi atau akan
    menjadi SaaS multi-tenant untuk banyak pemilik bisnis?
2.  Apakah satu produk memiliki harga yang sama di semua cabang atau
    harga dapat berbeda per cabang?
3.  Apakah stok negatif diperbolehkan dalam kondisi tertentu?
4.  Metode HPP apa yang digunakan: FIFO, average cost, atau metode lain?
5.  Bagaimana aturan pajak, service charge, pembulatan, dan harga
    termasuk pajak?
6.  Apakah pembayaran non-tunai hanya dicatat manual atau harus
    terintegrasi dengan payment gateway/EDC?
7.  Apakah kasir wajib membuka dan menutup sesi kas/laci kas dengan
    rekonsiliasi uang tunai?
8.  Bagaimana kebijakan retur: batas waktu, barang yang dapat diretur,
    biaya, dan metode refund?
9.  Apakah transfer stok antar-cabang wajib masuk MVP?
10. Perangkat printer struk apa yang menjadi target: printer jaringan,
    USB, Bluetooth, atau cetak melalui browser?
11. Apakah sistem harus tetap beroperasi saat internet terputus? Jika
    ya, cabang mana dan berapa lama toleransi offline?
12. Berapa perkiraan jumlah cabang, produk aktif, transaksi per hari,
    dan pengguna bersamaan?

------------------------------------------------------------------------

## 15. Asumsi MVP

Untuk menjaga ruang lingkup awal tetap terukur, PRD ini menggunakan
asumsi berikut sampai ada keputusan berbeda:

-   Sistem digunakan melalui browser dan memerlukan koneksi internet
    aktif.
-   Satu organisasi dapat memiliki banyak cabang.
-   Master produk dikelola terpusat, sedangkan stok dicatat per cabang.
-   Harga jual dapat dimulai dari harga organisasi; dukungan harga
    khusus cabang dapat ditambahkan.
-   Barcode scanner bekerja sebagai perangkat input keyboard.
-   Pembayaran tunai dan pencatatan pembayaran non-tunai manual tersedia
    pada MVP.
-   Integrasi payment gateway dan mode offline tidak termasuk MVP.
-   Laporan keuntungan memerlukan keputusan metode HPP sebelum dapat
    dinyatakan akurat.
-   Transaksi dan mutasi stok tidak boleh dihapus permanen.

------------------------------------------------------------------------

## 16. Definisi Selesai (Definition of Done)

Sebuah fitur dinyatakan selesai apabila:

-   Kebutuhan fungsional dan kriteria penerimaannya terpenuhi.
-   Validasi input dan otorisasi backend telah diterapkan.
-   Kondisi sukses, gagal, dan edge case utama telah diuji.
-   Perubahan data penting tercatat pada audit log.
-   Tidak ada inkonsistensi transaksi dan stok pada pengujian terkait.
-   API dan perubahan skema database terdokumentasi.
-   Antarmuka menampilkan loading, empty state, success state, dan error
    state yang sesuai.
-   Pengujian regresi untuk alur POS dan inventori lulus.
-   Konfigurasi deployment dan environment variable terdokumentasi.

------------------------------------------------------------------------

**Akhir dokumen --- SmartPOS PRD v1.0**
