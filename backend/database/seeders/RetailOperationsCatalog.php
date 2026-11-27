<?php

namespace Database\Seeders;

final class RetailOperationsCatalog
{
    // Assortments follow distributor routes and typical small-format retail pack sizes.
    public const DEPARTMENTS = [
        ['Makanan & Snack', 'SNK', '🍪', 72, ['PT Rasa Pangan Distribusi', 'CV Madani Jajanan Utama'], 'Jajanan rak dan isi pantry.', [
            'Taro Net Seaweed 65g' => 9800, 'Malkist Roma Abon 135g' => 11900,
            'Kusuka Keripik Singkong Balado 180g' => 18400, 'Nabati Richeese Wafer 145g' => 14900,
            'Dua Kelinci Kacang Panggang 100g' => 12400, 'Pocky Cookies & Cream 38g' => 10500,
            'Mie Sedaap Goreng 90g' => 3500, 'Pop Mie Kuah Baso 75g' => 6200,
            'Nissin Wafers Cokelat 110g' => 10200, 'Better Sandwich Biscuit 110g' => 11300,
        ]],
        ['Minuman', 'DRK', '🥤', 73, ['PT Arus Tirta Niaga', 'CV Mitra Minuman Lestari'], 'Minuman siap konsumsi dan stok kulkas.', [
            'Le Minerale Air Mineral 600ml' => 4200, 'Teh Botol Sosro Original 450ml' => 6800,
            'Hydro Coco Original 250ml' => 8900, 'Ultra Milk Cokelat 250ml' => 7800,
            'Kratingdaeng Original 150ml' => 8500, 'You C1000 Lemon 140ml' => 9700,
            'Kopi ABC Susu Renteng 10s' => 14500, 'Nescafé Ice Black 220ml' => 10500,
            'Milo UHT Cokelat 180ml' => 6900, 'Floridina Orange 350ml' => 4900,
        ]],
        ['Sembako', 'BSC', '🍚', 85, ['PT Lumbung Sari Perkasa', 'UD Sumber Beras Jaya'], 'Stok dapur harian.', [
            'Beras Setra Ramos 2kg' => 37600, 'Beras Rojo Lele 5kg' => 79900,
            'Minyak Goreng Sania 1L' => 21700, 'Minyak Goreng Fortune 2L' => 41300,
            'Gula Pasir Rose Brand 1kg' => 18100, 'Tepung Terigu Cakra Kembar 1kg' => 15900,
            'Bihun Jagung Padamu 320g' => 12600, 'Mi Telur Cap 3 Ayam 200g' => 8700,
            'Sagu Tani 500g' => 14300, 'Santan Kara 65ml' => 4600,
        ]],
        ['Perawatan Diri', 'PCL', '🧴', 76, ['PT Rawat Karya Mandiri', 'CV Sahabat Kosmetika'], 'Kebutuhan mandi dan perawatan harian.', [
            'Lifebuoy Sabun Batang Total 10 75g' => 5900, 'Dettol Body Wash Original 300ml' => 30300,
            'Dove Shampoo Hair Fall 160ml' => 29800, 'Clear Shampoo Cool Sport 170ml' => 28900,
            'Closeup Ever Fresh 160g' => 15200, 'Listerine Cool Mint 250ml' => 27600,
            'Vaseline Healthy Bright 200ml' => 29900, 'Nivea Men Deodorant 50ml' => 28400,
            'Softex Daun Sirih 23cm 18s' => 21500, 'Biore Pore Pack 4s' => 17600,
        ]],
        ['Rumah Tangga', 'HOM', '🧽', 77, ['PT Cipta Rapi Logistik', 'CV Kemas Rumah Niaga'], 'Kelengkapan dapur dan kebersihan rumah.', [
            'Tisu Nice Facial 250s' => 12900, 'Tisu Dapur Paseo 2 Roll' => 23500,
            'Aluminium Foil 30cm × 7,6m' => 30500, 'Klip Plastik Zipper 15 × 20cm 25s' => 11500,
            'Lap Mikrofiber 30 × 30cm' => 9900, 'Sarung Tangan Karet Ukuran M' => 18500,
            'Sikat Botol Gagang Panjang' => 14800, 'Cup Saus Bening 30ml 25s' => 10200,
        ]],
        ['Produk Segar', 'FRS', '🥬', 70, ['CV Kebun Lereng Pagi', 'UD Panen Rukun Sentosa'], 'Disortir sebelum masuk rak. Penjualan per kemasan.', [
            'Bayam Hijau 250g' => 6500, 'Kangkung 250g' => 6100, 'Brokoli Lokal 300g' => 16400,
            'Jamur Tiram 200g' => 9600, 'Jeruk Peras Lokal 1kg' => 23800, 'Pepaya California 1kg' => 18900,
            'Kentang Dieng 500g' => 15000, 'Bawang Merah Brebes 250g' => 10800,
            'Cabai Rawit Merah 100g' => 11500, 'Telur Ayam Kampung 6 Butir' => 23600,
        ]],
        ['Produk Beku', 'FRZ', '🧊', 76, ['PT Dingin Rantai Pangan', 'CV Beku Selaras Mandiri'], 'Simpan di lemari beku. Periksa kondisi segel saat penerimaan.', [
            'Fiesta Chicken Nugget 500g' => 56700, 'So Good Chicken Stick 400g' => 46900,
            'Belfoods Sosis Ayam 375g' => 29900, 'Kanzler Singles Keju 65g' => 9100,
            'Cedea Fish Roll 250g' => 24300, 'Minaku Edamame 500g' => 33500,
            'Golden Farm Shoestring 500g' => 39800, 'Kulit Pangsit Beku 250g' => 13600,
            'Dimsum Ayam Kukus 10s' => 31900, 'Jagung Pipil Beku 450g' => 25900,
        ]],
        ['Bumbu & Saus', 'SPC', '🌶️', 75, ['CV Racik Pangan Nusantara', 'UD Dapur Wangi Sejahtera'], 'Pelengkap masak dan bumbu praktis.', [
            'Royco Kaldu Ayam 94g' => 9800, 'Masako Kaldu Sapi 100g' => 9500,
            'Bumbu Racik Sayur Asem 33g' => 4200, 'Saus Tiram Saori 133ml' => 14700,
            'Sambal Bawang Bu Rudy 150g' => 39700, 'Kecap Asin ABC 133ml' => 10800,
            'Sasa Saus Sambal 340ml' => 15000, 'Ladaku Merica Bubuk 35g' => 11300,
            'BonCabe Level 15 45g' => 12900, 'Bumbu Rendang Bamboe 35g' => 8400,
        ]],
        ['Susu, Keju & Yogurt', 'CHL', '🥛', 78, ['PT Rantai Susu Andalan', 'CV Pangan Dingin Madani'], 'Rangkaian susu dan olahan dairy. Cek instruksi suhu pada kemasan.', [
            'Greenfields Susu Full Cream 950ml' => 27900, 'Greenfields Yogurt Plain 125g' => 10100,
            'Cimory Yogurt Drink Blueberry 250ml' => 11500, 'Biokul Yogurt Plain 450g' => 29400,
            'Dancow Full Cream 400g' => 58100, 'Prochiz Gold Cheddar 160g' => 22900,
            'Anchor Unsalted Butter 227g' => 60400, 'Diamond Susu UHT Low Fat 1L' => 22600,
            'Frisian Flag Kental Manis Cokelat 370g' => 15100,
        ]],
        ['Roti & Sarapan', 'BRD', '🍞', 70, ['CV Roti Harian Pertiwi', 'UD Pagi Gandum Selaras'], 'Isian sarapan dan pilihan bekal.', [
            'Sari Roti Tawar Gandum 350g' => 22400, 'Sari Roti Sobek Cokelat Keju 200g' => 19500,
            'Sari Roti Isi Cokelat 55g' => 6400, 'Roti Burger Wijen 4s' => 15400,
            'Nutella Hazelnut Spread 200g' => 43400, 'Skippy Peanut Butter Creamy 170g' => 43100,
            'Quaker Instant Oatmeal 200g' => 17300, 'Koko Krunch 150g' => 21800,
            'Selai Nanas Morin 170g' => 21900,
        ]],
        ['Makanan Kaleng & Kering', 'CAN', '🥫', 77, ['PT Persada Boga Grosir', 'CV Pangan Simpan Sentosa'], 'Bahan simpan suhu ruang dan lauk praktis.', [
            'ABC Sardines Saus Tomat 155g' => 11600, 'Ayam Brand Tuna In Water 185g' => 29900,
            'Pronas Kornet Sapi 198g' => 36300, 'Del Monte Jagung Manis 425g' => 23300,
            'La Fonte Spaghetti 450g' => 21900, 'La Fonte Macaroni 225g' => 11700,
            'Kacang Hijau Kupas 250g' => 15400, 'Kismis Golden 100g' => 14700,
            'Nori Panggang Original 4,5g' => 6900,
        ]],
        ['Kopi, Teh & Seduh', 'BVR', '☕', 74, ['PT Seduh Arunika Niaga', 'CV Warung Kopi Lestari'], 'Produk seduh untuk rumah dan kantor.', [
            'Kapal Api Special Mix Renteng 10s' => 17900, 'Kapal Api Bubuk Special 165g' => 22600,
            'Torabika Creamy Latte 5s' => 13100, 'Indocafé Coffeemix 10s' => 19500,
            'Nescafé Classic Refill 45g' => 34500, 'Teh Tong Tji Jasmine 25s' => 12900,
            'Teh Poci Vanila 25s' => 12200, 'Jahe Merah Instan 5s' => 15400,
            'Cokelat Bubuk Van Houten 90g' => 34900,
        ]],
        ['Detergen & Pembersih', 'CLN', '🫧', 76, ['PT Karya Bersih Grosir', 'CV Beres Sehari Niaga'], 'Perawatan cucian, lantai, dan peralatan dapur.', [
            'Attack Jaz1 Semerbak Cinta 700g' => 19900, 'So Klin Liquid Violet 750ml' => 20500,
            'Molto Ultra Pure 720ml' => 21800, 'Downy Mystique Refill 600ml' => 26300,
            'Mama Lemon Jeruk Nipis 680ml' => 14800, 'Super Pell Lemon 770ml' => 17700,
            'Vixal Pembersih Porselen 500ml' => 15900, 'Mr. Muscle Pembersih Kaca 500ml' => 19900,
            'SOS Disinfectant Spray 300ml' => 28700,
        ]],
        ['Ibu & Anak', 'KID', '🍼', 82, ['PT Tumbuh Ceria Distribusi', 'CV Bunda Rukun Medika'], 'Perlengkapan keluarga dan kebutuhan bayi.', [
            'Sweety Silver Pants M 28s' => 68900, 'MamyPoko Royal Soft L 20s' => 74900,
            'Merries Good Skin XL 24s' => 72900, 'Cussons Baby Wipes Mild & Gentle 50s' => 16900,
            'Zwitsal Baby Bath Natural 450ml' => 28900, 'My Baby Minyak Telon Plus 90ml' => 29300,
            'Pigeon Liquid Cleanser Refill 450ml' => 38300, 'Promina Bubur Tim Ayam Wortel 100g' => 15800,
            'Milna Biskuit Bayi Pisang 130g' => 21600,
        ]],
        ['Perlengkapan Hewan', 'PET', '🐾', 78, ['CV Fauna Pangan Mandiri', 'UD Sahabat Satwa Niaga'], 'Pakan dan perlengkapan kucing rumahan.', [
            'Whiskas Pouch Tuna 80g' => 8400, 'Whiskas Dry Ocean Fish 480g' => 38200,
            'Me-O Adult Tuna 450g' => 35200, 'Felibite Dry Cat Food 500g' => 27900,
            'Bolt Wet Food Salmon 85g' => 6600, 'Cat Choize Pouch Chicken 85g' => 6900,
            'Pasir Kucing Bentonit Lemon 5L' => 37500, 'Sekop Pasir Kucing PP' => 11900,
        ]],
    ];

    public const BRANCHES = [
        ['JKS', 'Jakarta Tebet', 'Jl. Tebet Barat Dalam Raya Blok C, Jakarta Selatan', '021'],
        ['BKS', 'Bekasi Grand Galaxy', 'Ruko Grand Galaxy, Jl. Boulevard Raya Blok RGG, Bekasi', '021'],
        ['TGR', 'Tangerang Bintaro', 'Ruko Bintaro Sektor 7, Jl. Boulevard Niaga, Tangerang Selatan', '021'],
        ['SMG', 'Semarang Banyumanik', 'Jl. Setiabudi Blok K, Banyumanik, Semarang', '024'],
    ];

    public const FIRST_NAMES = [
        'Adel', 'Adit', 'Aisyah', 'Ajeng', 'Aldo', 'Amalia', 'Anwar', 'Arini', 'Arman', 'Astrid',
        'Aulia', 'Bagas', 'Bella', 'Bima', 'Chandra', 'Cindy', 'Damar', 'Desi', 'Dewangga', 'Dimas',
        'Dinda', 'Dwi', 'Erna', 'Eva', 'Fani', 'Felix', 'Firman', 'Gilang', 'Hadi', 'Helena',
        'Ika', 'Indra', 'Ira', 'Irwan', 'Joko', 'Kania', 'Karina', 'Laila', 'Leo', 'Lina',
        'Lukman', 'Manda', 'Maria', 'Mega', 'Mira', 'Nadya', 'Nanda', 'Niken', 'Nurul', 'Oki',
        'Pandu', 'Prita', 'Raka', 'Ratih', 'Rendra', 'Retno', 'Rima', 'Rizal', 'Salma', 'Sari',
        'Selvi', 'Sinta', 'Siska', 'Sofi', 'Surya', 'Tara', 'Teguh', 'Tiara', 'Vina', 'Yusuf',
    ];

    public const LAST_NAMES = [
        'Adinata', 'Agustina', 'Alamsyah', 'Anggraini', 'Ardana', 'Ariani', 'Atmaja', 'Ayuningrum',
        'Budiman', 'Darmawan', 'Dewanti', 'Erviana', 'Fauziah', 'Firmansyah', 'Gunawan', 'Halim',
        'Hartono', 'Hasibuan', 'Hidayat', 'Iskandar', 'Jauhari', 'Kurniadi', 'Kurniawati', 'Kusnadi',
        'Lazuardi', 'Mahendra', 'Maheswari', 'Margareta', 'Martadinata', 'Marzuki', 'Maulida', 'Mulyadi',
        'Natalia', 'Ningrum', 'Nuraini', 'Pangaribuan', 'Paramita', 'Permatasari', 'Prabowo', 'Pradipta',
        'Prameswari', 'Pranata', 'Prasetya', 'Purnama', 'Puspitasari', 'Rahardjo', 'Rahayu', 'Ramadhani',
        'Ramli', 'Ratnasari', 'Rosdiana', 'Safira', 'Santosa', 'Saputro', 'Setiadi', 'Silalahi',
        'Siregar', 'Sofyan', 'Suherman', 'Sukma', 'Susanto', 'Tanuwijaya', 'Utami', 'Wahyudi',
        'Widodo', 'Wirawan', 'Wulandari', 'Yuliani', 'Yunita', 'Zulkarnain',
    ];
}
