# StokAman

Aplikasi web **PHP murni tanpa framework dan tanpa login** untuk manajemen stok barang serta bahan usaha kecil atau kos. Pengguna langsung membuka halaman utama, melihat ringkasan stok, dan mengelola barang lewat formulir serta tabel.

StokAman memakai **Opsi B: penyimpanan JSON (`data.json`)** dengan penguncian berkas `flock`. Tidak ada database MySQL, jadi aplikasi langsung jalan di InfinityFree tanpa membuat database. Karena itu `database.sql` tidak disertakan.

---

## 1. Ringkasan Fitur

| Fitur | Keterangan |
|---|---|
| Tanpa login | `index.php` langsung dapat dibuka. |
| Data contoh bawaan | 6 barang contoh tersedia otomatis saat pertama kali dijalankan. |
| Ringkasan stok | Kartu **Total Barang**, **Stok Menipis**, dan **Stok Aman** dihitung dari data terkini. |
| Tambah barang (Create) | Form `nama_barang`, `kategori`, `jumlah_stok`, `batas_minimum` dengan validasi server. |
| Kategori fleksibel | Pilih kategori umum dari daftar (`datalist`) atau ketik kategori baru. |
| Baca & cari (Read) | Cari berdasarkan nama atau kategori, lalu saring status **Semua**, **Stok Menipis**, atau **Aman**. |
| Edit (Update) | Tombol **Edit** memuat data ke formulir dan menyimpan perubahan. |
| Quick adjust | Tombol **−1** dan **+1** di tiap baris untuk mengubah stok tanpa membuka formulir. Stok tidak pernah di bawah 0. |
| Hapus (Delete) | Tombol **Hapus** dengan konfirmasi sederhana. |
| Reset Data Contoh | Mengembalikan data ke 6 barang contoh awal (dengan konfirmasi). |
| Responsif | Tabel berubah menjadi kartu per barang di layar HP. |
| Pesan jelas | Notifikasi sukses/galat dan pesan galat per kolom; input lama tetap terisi saat validasi gagal. |

Status stok **tidak disimpan** di `data.json`. Status selalu dihitung dari `jumlah_stok` dan `batas_minimum`, sehingga tidak pernah tidak sinkron dengan data.

---

## 2. Struktur File

```text
StokAman/
├── index.php       Halaman utama: ringkasan, formulir tambah/edit, pencarian, filter, tabel, pesan.
├── config.php      Konfigurasi terpusat: nama aplikasi, lokasi data.json, kategori umum, zona waktu.
├── functions.php   Logika bisnis murni, penyimpanan JSON aman, CRUD, reset, utilitas sesi & escape.
├── actions.php     Pemroses POST: create, update, quick adjust, hapus, reset. Redirect + exit (PRG).
├── style.css       Tampilan bersih dan responsif (desktop, tablet, HP).
├── data.json       Penyimpanan data awal berisi 6 barang contoh.
├── .htaccess       (Opsional) Menolak akses HTTP langsung ke data.json di server Apache/InfinityFree.
└── README.md       Panduan ini.
```

Tidak ada berkas JavaScript terpisah. Satu-satunya JavaScript adalah atribut `onsubmit="return confirm(...)"` untuk konfirmasi hapus dan reset. Tanpa JavaScript, tombol tetap berfungsi, hanya tanpa dialog konfirmasi.

---

## 3. Data Contoh Bawaan

| No | Nama Barang | Kategori | Stok | Batas Minimum | Status otomatis |
|---:|---|---|---:|---:|---|
| 1 | Gelas Plastik Cup 16oz | Kemasan | 15 | 25 | Stok Menipis (`15 <= 25`) |
| 2 | Gula Pasir | Bahan Baku | 8 | 5 | Aman (`8 > 5`) |
| 3 | Kopi Bubuk Robusta | Bahan Baku | 5 | 5 | Stok Menipis (`5 <= 5`) |
| 4 | Sabun Cuci Piring | Perlengkapan Kos | 2 | 4 | Stok Menipis (`2 <= 4`) |
| 5 | Air Galon Isi Ulang | Perlengkapan Kos | 6 | 2 | Aman (`6 > 2`) |
| 6 | Tisu Gulung | Perlengkapan Kos | 3 | 3 | Stok Menipis (`3 <= 3`) |

Ringkasan awal: **Total Barang 6**, **Stok Menipis 4**, **Stok Aman 2**.

Data contoh disiapkan otomatis bila `data.json` belum ada atau isinya masih kosong. Jika semua barang dihapus, berkas berisi `[]` dan **tidak** di-seed ulang otomatis (daftar tetap kosong sampai Anda menekan **Reset Data Contoh**).

---

## 4. Menjalankan di Lokal

### Syarat

- PHP **8.0 atau lebih baru** (diuji di PHP 8.x).
- Ekstensi PHP standar: `json` (bawaan), `session` (bawaan). `mbstring` dipakai bila tersedia; bila tidak ada, aplikasi memakai fallback.
- Folder aplikasi dapat ditulis oleh PHP (untuk membuat/menulis `data.json`).

### Cara A - XAMPP / Laragon

1. Salin seluruh folder proyek ke folder web server:
   - Laragon: `C:\laragon\www\StokFlow`
   - XAMPP: `C:\xampp\htdocs\StokFlow`
2. Pastikan Apache (dan PHP 8.x) berjalan. Untuk Laragon, cukup klik **Start All**.
3. Buka browser:
   - Laragon: `http://localhost/StokFlow/`
   - XAMPP: `http://localhost/StokFlow/`
4. Tidak perlu membuat database atau mengimpor SQL.

Jika memakai Linux/macOS dan muncul galat izin tulis, jalankan dari folder aplikasi:

```bash
chmod 664 data.json
chmod 775 .
```

Di Windows, izin tulis folder bawaan biasanya sudah cukup.

### Cara B - Server bawaan PHP (`php -S`)

Dari folder aplikasi:

```bash
php -S localhost:8000
```

Lalu buka `http://localhost:8000` di browser.

Catatan: server bawaan PHP mengabaikan `.htaccess`, sehingga `http://localhost:8000/data.json` dapat diakses langsung saat pengembangan lokal. Ini hanya untuk lokal. Di InfinityFree, `.htaccess` yang disertakan menolak akses langsung ke `data.json`.

### Menghentikan server

Tekan `Ctrl + C` di terminal tempat `php -S` berjalan.

---

## 5. Upload ke InfinityFree

InfinityFree menjalankan PHP 8.x dan mendukung `.htaccess`. Tidak ada database yang perlu dibuat.

1. Daftar/masuk ke akun InfinityFree, lalu buat **hosting account** baru (pilih subdomain gratis atau domain sendiri).
2. Tunggu sampai akun aktif, lalu buka **Control Panel** dan pilih **Online File Manager** (atau gunakan FileZilla/FTP dengan detail FTP dari panel).
3. Masuk ke folder **`htdocs`**. Folder ini adalah akar situs (`http://domainanda/`).
4. Unggah **isi** folder proyek langsung ke dalam `htdocs` (jangan mengunggah folder induknya):
   - `index.php`
   - `config.php`
   - `functions.php`
   - `actions.php`
   - `style.css`
   - `data.json`
   - `.htaccess` (pastikan tampilan file tersembunyi aktif di FTP client/File Manager)
   - `README.md` (opsional, tidak dipakai aplikasi)
5. Jangan menaruh berkas di subfolder seperti `htdocs/StokFlow/` kecuali Anda memang ingin membuka `http://domainanda/StokFlow/`.
6. Pastikan nama berkas persis sama (huruf kecil semua) dan berada dalam satu folder yang sama. `require_once __DIR__ . '/...'` mencari berkas di folder yang sama dengan `index.php`.
7. Buka domain Anda di browser. Enam data contoh langsung tampil.
8. Uji sekali: tambah barang, edit, tekan **+1/−1**, hapus, lalu **Reset Data Contoh**.

### Izin berkas

- Di InfinityFree, berkas PHP dan `data.json` dimiliki oleh akun hosting yang sama dengan PHP, sehingga umumnya langsung dapat ditulis.
- Jika muncul pesan **"Berkas data tidak dapat dibuka. Periksa izin tulis folder aplikasi."**:
  1. Pastikan `data.json` berada di folder yang sama dengan `config.php`.
  2. Lewat File Manager/FTP, atur izin `data.json` menjadi `644` (atau `664` bila perlu) dan folder `htdocs` tetap dapat ditulis.
  3. Muat ulang halaman lalu coba simpan lagi.
- Jika `data.json` tidak sengaja terhapus, aplikasi akan membuatnya lagi dengan data contoh pada akses berikutnya (selama folder dapat ditulis).

### Pembaruan aplikasi

Saat memperbarui berkas PHP/CSS di hosting, **jangan menimpa `data.json`** kecuali Anda memang ingin mengembalikan data ke contoh awal. Cadangkan `data.json` terlebih dahulu lewat File Manager/FTP.

---

## 6. Aturan Bisnis Utama

| Aturan | Keterangan |
|---|---|
| Status stok | Stok `<=` batas minimum → **Stok Menipis**; stok `>` batas minimum → **Aman**. Status tidak disimpan, selalu dihitung dari data. |
| Validasi nama barang | Wajib diisi (spasi tepi dipangkas dulu), maksimal 120 karakter. |
| Validasi kategori | Wajib diisi (spasi tepi dipangkas dulu), maksimal 60 karakter. Pilih kategori umum atau ketik kategori baru. |
| Validasi angka | `jumlah_stok` dan `batas_minimum` wajib bilangan bulat minimal 0. Negatif, desimal, dan teks ditolak. |
| Ringkasan | Total Barang = jumlah semua barang; Stok Menipis dan Stok Aman dihitung dari status tiap barang. |
| Quick adjust | `-1` mengurangi 1 dan `+1` menambah 1. Stok tidak pernah di bawah 0. Tombol `-1` nonaktif saat stok 0. |
| Pencarian | Cocokkan kata kunci pada nama atau kategori, tanpa membedakan huruf besar/kecil. |
| Filter | `Semua`, `Stok Menipis`, atau `Aman`; dapat digabung dengan pencarian. |

Alur penyimpanan: formulir mengirim **POST** ke `actions.php` → server memvalidasi lalu menyimpan ke `data.json` → server membalas redirect ke `index.php` → halaman menampilkan pesan sukses atau galat. Dengan pola redirect ini, refresh (F5) tidak menggandakan data.

---

## 7. Pengujian Black Box (UTS)

Pengujian dilakukan dari sisi pengguna lewat HTTP terhadap aplikasi yang berjalan (`php -S 127.0.0.1:8791`), tanpa melihat isi kode internal. Setiap skenario diperiksa dari halaman, pesan, dan tabel yang tampil di layar.

- **Hasil akhir:** 39 dari 39 skenario **Lulus**.
- **Lingkungan:** PHP 8.5.3 di Windows dengan server bawaan PHP; `data.json` berisi 6 data contoh sebelum pengujian.
- **Log server:** tidak ada warning, notice, deprecated, fatal error, atau respons HTTP 500.
- Setelah pengujian, `data.json` dikembalikan ke 6 data contoh awal dan skrip uji sementara dihapus.

Cara menguji manual di browser: buka `http://localhost:8000` (lihat bagian 4), lalu jalankan langkah pada kolom **Langkah Uji** satu per satu dan bandingkan dengan kolom **Hasil yang Diharapkan**.

### 7.1 Tabel Hasil Pengujian Black Box

| No | Fitur/Skenario | Langkah Uji | Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---:|---|---|---|---|---|---|
| 1 | Akses awal tanpa login | Buka `index.php` langsung tanpa login | URL: `index.php` | Halaman tampil (HTTP 200), 6 data contoh langsung muncul, ringkasan Total Barang 6, Stok Menipis 4, Stok Aman 2, tidak ada form login | HTTP 200; 6 baris tampil; ringkasan Total 6 / Menipis 4 / Aman 2; tidak ada form login. | Lulus |
| 2 | Data contoh awal sesuai spesifikasi | Buka `index.php`, periksa isi 6 baris tabel | URL: `index.php` | 6 barang contoh tampil lengkap dengan kategori, stok, batas minimum, dan badge status yang benar | Keenam data contoh cocok (nama, kategori, stok, batas minimum, badge status). | Lulus |
| 3 | Cari berdasarkan nama barang | Isi kolom cari `kopi` lalu klik Cari | `q=kopi` | Hanya barang yang namanya mengandung "kopi" yang tampil, jumlah tampil 1 barang | Hanya "Kopi Bubuk Robusta" tampil; hitungan "1 barang". | Lulus |
| 4 | Cari berdasarkan kategori (tanpa membedakan huruf besar/kecil) | Ketik `KOS` di kolom cari lalu klik Cari | `q=KOS` | 3 barang berkategori "Perlengkapan Kos" tampil | 3 barang tampil (Sabun Cuci Piring, Air Galon Isi Ulang, Tisu Gulung); hitungan "3 barang". | Lulus |
| 5 | Cari nama tanpa membedakan huruf besar/kecil | Ketik `GULA` di kolom cari lalu klik Cari | `q=GULA` | 1 barang "Gula Pasir" tampil | "Gula Pasir" tampil; hitungan "1 barang". | Lulus |
| 6 | Filter Stok Menipis | Klik filter `Stok Menipis` | `status=menipis` | Hanya 4 barang berstatus Stok Menipis tampil; pil filter Stok Menipis aktif | 4 barang berbadge "Stok Menipis" tampil; pil "Stok Menipis" aktif; ringkasan tetap 6 / 4 / 2. | Lulus |
| 7 | Filter Aman | Klik filter `Aman` | `status=aman` | Hanya 2 barang berstatus Aman tampil; pil filter Aman aktif | 2 barang berbadge "Aman" tampil (Gula Pasir, Air Galon Isi Ulang); pil "Aman" aktif. | Lulus |
| 8 | Filter Semua | Klik filter `Semua` | `status=semua` | Keenam barang tampil kembali; pil filter Semua aktif | 6 barang tampil; pil "Semua" aktif. | Lulus |
| 9 | Kombinasi pencarian + filter tanpa hasil | Ketik `kopi` lalu pilih filter `Aman` | `q=kopi&status=aman` | Tidak ada barang tampil; muncul pesan "Barang tidak ditemukan" dan info "Menampilkan 0 dari 6 barang untuk pencarian "kopi"" | 0 barang tampil; muncul "Barang tidak ditemukan" dan "Menampilkan 0 dari 6 barang untuk pencarian "kopi"."; ringkasan tetap 6 / 4 / 2. | Lulus |
| 10 | Pencarian kata kunci yang tidak ada | Ketik `sepatu` di kolom cari lalu klik Cari | `q=sepatu` | Tidak ada barang tampil; muncul pesan "Barang tidak ditemukan", hitungan 0 barang, dan tautan hapus pencarian | 0 barang tampil; "Barang tidak ditemukan"; hitungan "0 barang"; info "Menampilkan 0 dari 6 barang untuk pencarian "sepatu"." + tautan hapus pencarian. | Lulus |
| 11 | Filter dengan nilai tidak sah | Buka `index.php?status=acak` | `status=acak` | Nilai filter tidak dikenal diabaikan; semua 6 barang tampil dan filter Semua aktif | Filter tidak sah diabaikan; 6 barang tampil; pil "Semua" aktif. | Lulus |
| 12 | Tambah barang valid | Isi form lengkap lalu klik `Tambah Barang` | nama_barang=`Teh Celup`; kategori=`Bahan Baku`; jumlah_stok=`10`; batas_minimum=`4` | Redirect 302 ke index.php, pesan sukses, barang baru tampil sebagai baris id 7 berbadge Aman, jumlah 7 barang, ringkasan 7 / 4 / 3 | Redirect 302 ke index.php; pesan sukses tampil; "Teh Celup" jadi baris id 7 (badge Aman); 7 barang; ringkasan 7 / 4 / 3. | Lulus |
| 13 | Tambah barang tidak valid - semua kolom kosong | Kosongkan semua kolom lalu klik `Tambah Barang` | nama_barang=``; kategori=``; jumlah_stok=``; batas_minimum=`` | Ditolak: redirect + pesan galat, 4 pesan galat per kolom, input tetap kosong, jumlah data tidak berubah (7 barang) | Ditolak; pesan error + 4 galat per kolom tampil; input tetap kosong; data tetap 7 barang (7 / 4 / 3). | Lulus |
| 14 | Tambah barang tidak valid - stok negatif dan batas teks | Isi nama & kategori benar, stok `-3`, batas minimum `abc`, lalu klik `Tambah Barang` | nama_barang=`Sabun Mandi`; kategori=`Perlengkapan Kos`; jumlah_stok=`-3`; batas_minimum=`abc` | Ditolak: galat pada jumlah_stok dan batas_minimum; input lama (Sabun Mandi, Perlengkapan Kos, -3, abc) tetap terisi; data tetap 7 barang | Ditolak; galat pada jumlah_stok (-3) dan batas_minimum (abc); input lama tetap terisi; data tetap 7 barang. | Lulus |
| 15 | Tambah barang tidak valid - stok desimal | Isi stok `1.5`, batas minimum `3`, lalu klik `Tambah Barang` | nama_barang=`Gula Merah`; kategori=`Bahan Baku`; jumlah_stok=`1.5`; batas_minimum=`3` | Ditolak: galat hanya pada jumlah_stok; input lama (Gula Merah, Bahan Baku, 1.5, 3) tetap terisi; data tetap 7 barang | Ditolak; galat pada jumlah_stok (1.5); input lama tetap terisi; data tetap 7 barang. | Lulus |
| 16 | Tambah barang tidak valid - melebihi batas karakter | Isi nama 121 karakter dan kategori 61 karakter lalu klik `Tambah Barang` | nama_barang = 121 huruf `A`; kategori = 61 huruf `K`; jumlah_stok=`5`; batas_minimum=`2` | Ditolak: galat "Nama barang maksimal 120 karakter." dan "Kategori maksimal 60 karakter."; input panjang tetap terisi; data tetap 7 barang | Ditolak; galat batas karakter nama & kategori tampil; input panjang tetap terisi; data tetap 7 barang. | Lulus |
| 17 | Tambah barang valid - tepat di batas karakter | Isi nama tepat 120 karakter dan kategori tepat 60 karakter lalu klik `Tambah Barang` | nama_barang = 120 huruf `N`; kategori = 60 huruf `K`; jumlah_stok=`7`; batas_minimum=`3` | Diterima sebagai barang id 8 (badge Aman); 8 barang; ringkasan 8 / 4 / 4 | Diterima: nama 120 karakter dan kategori 60 karakter tersimpan sebagai baris id 8; 8 barang; ringkasan 8 / 4 / 4. | Lulus |
| 18 | Buka mode Edit | Klik tombol `Edit` pada baris "Teh Celup" (id 7) | URL: `index.php?edit=7` | Form berubah ke mode Edit: judul "Edit Barang", aksi update, id 7, nilai Teh Celup / Bahan Baku / 10 / 4, tombol "Simpan Perubahan" | Form mode Edit tampil: judul "Edit Barang", aksi update, id 7, nilai Teh Celup / Bahan Baku / 10 / 4, tombol "Simpan Perubahan"; daftar tetap 8 barang. | Lulus |
| 19 | Simpan perubahan Edit valid | Ubah data di form Edit lalu klik `Simpan Perubahan` | id=`7`; nama_barang=`Teh Celup Premium`; kategori=`Minuman`; jumlah_stok=`20`; batas_minimum=`5` | Pesan sukses; baris id 7 berubah menjadi Teh Celup Premium / Minuman / 20 / 5 (badge Aman); jumlah tetap 8; ringkasan 8 / 4 / 4 | Pesan sukses tampil; baris id 7 menjadi Teh Celup Premium / Minuman / 20 / 5 (badge Aman); jumlah tetap 8; ringkasan 8 / 4 / 4. | Lulus |
| 20 | Simpan perubahan Edit tidak valid | Kosongkan nama dan isi stok `-1` pada form Edit lalu klik `Simpan Perubahan` | id=`7`; nama_barang=``; kategori=`Minuman`; jumlah_stok=`-1`; batas_minimum=`5` | Ditolak: tetap mode Edit (id 7), galat nama_barang & jumlah_stok, input terakhir tetap tampil, data id 7 tidak berubah (Teh Celup Premium, stok 20) | Ditolak; tetap mode Edit (id 7); galat nama_barang & jumlah_stok; input terakhir tetap tampil; data id 7 tetap Teh Celup Premium / Minuman / 20 / 5. | Lulus |
| 21 | Edit barang yang tidak ada | Kirim form Edit dengan id `999` | id=`999`; nama_barang=`Hantu`; kategori=`Lainnya`; jumlah_stok=`1`; batas_minimum=`1` | Ditolak dengan pesan "Barang tidak ditemukan. Mungkin sudah dihapus."; data tetap 8 barang | Ditolak dengan pesan "Barang tidak ditemukan. Mungkin sudah dihapus."; data tetap 8 barang. | Lulus |
| 22 | Batas status - stok sama dengan batas minimum | Edit id 7 lalu simpan stok `5` dengan batas minimum `5` | id=`7`; jumlah_stok=`5`; batas_minimum=`5` | Baris id 7 menampilkan badge "Stok Menipis" (5 <= 5); ringkasan 8 / 5 / 3 | Stok 5 dengan batas 5 menampilkan badge "Stok Menipis"; ringkasan 8 / 5 / 3. | Lulus |
| 23 | Batas status - stok di atas batas minimum | Edit id 7 lalu simpan stok `6` dengan batas minimum `5` | id=`7`; jumlah_stok=`6`; batas_minimum=`5` | Baris id 7 menampilkan badge "Aman" (6 > 5); ringkasan 8 / 4 / 4 | Stok 6 dengan batas 5 menampilkan badge "Aman"; ringkasan 8 / 4 / 4. | Lulus |
| 24 | Quick adjust +1 | Klik tombol `+1` pada baris id 7 (stok 6) | aksi=`sesuaikan`; id=`7`; delta=`1` | Stok id 7 naik 1 menjadi 7; pesan "sekarang 7"; ringkasan tetap 8 / 4 / 4 | Satu klik +1: stok id 7 naik dari 6 menjadi 7; pesan "sekarang 7"; ringkasan tetap 8 / 4 / 4. | Lulus |
| 25 | Quick adjust -1 | Klik tombol `-1` pada baris id 7 (stok 7) | aksi=`sesuaikan`; id=`7`; delta=`-1` | Stok id 7 turun 1 menjadi 6; pesan "sekarang 6" | Satu klik -1: stok id 7 turun dari 7 menjadi 6; pesan "sekarang 6". | Lulus |
| 26 | Tombol -1 nonaktif saat stok 0 | Tambah barang baru dengan stok `0` lalu periksa tombol `-1` pada barisnya | nama_barang=`Stok Nol`; kategori=`Lainnya`; jumlah_stok=`0`; batas_minimum=`1` | Barang id 9 tampil dengan stok 0 dan badge "Stok Menipis"; tombol `-1` pada barisnya nonaktif (disabled); tombol `-1` baris lain tetap aktif; ringkasan 9 / 5 / 4 | Barang "Stok Nol" (id 9) tampil dengan stok 0; tombol -1 pada barisnya disabled; tombol -1 baris lain (stok 8) tetap aktif; ringkasan 9 / 5 / 4. | Lulus |
| 27 | Stok tidak pernah negatif | Kirim penekanan `-1` untuk barang berstok 0 (id 9) | aksi=`sesuaikan`; id=`9`; delta=`-1` | Stok id 9 tetap 0, pesan "sekarang 0", tombol `-1` tetap nonaktif, data tidak menjadi negatif | Stok id 9 tetap 0 (tidak negatif); pesan "sekarang 0"; tombol -1 tetap disabled; data tetap 9 barang. | Lulus |
| 28 | Quick adjust menolak delta di luar -1/+1 (delta 5) | Kirim penyesuaian stok dengan delta `5` untuk id 2 | aksi=`sesuaikan`; id=`2`; delta=`5` | Ditolak dengan pesan "Penyesuaian stok tidak valid."; stok id 2 tetap 8 | Ditolak dengan pesan "Penyesuaian stok tidak valid."; stok id 2 tetap 8; data tetap 9 barang. | Lulus |
| 29 | Quick adjust menolak delta di luar -1/+1 (delta -5) | Kirim penyesuaian stok dengan delta `-5` untuk id 2 | aksi=`sesuaikan`; id=`2`; delta=`-5` | Ditolak dengan pesan "Penyesuaian stok tidak valid."; stok id 2 tetap 8 | Ditolak dengan pesan "Penyesuaian stok tidak valid."; stok id 2 tetap 8; data tetap 9 barang. | Lulus |
| 30 | Hapus barang | Klik `Hapus` pada baris "Air Galon Isi Ulang" (id 5) lalu setujui konfirmasi | aksi=`hapus`; id=`5` | Dialog konfirmasi terpasang; redirect + pesan sukses; baris id 5 hilang; jumlah 8 barang; ringkasan 8 / 5 / 3 | Konfirmasi hapus terpasang; pesan sukses tampil; baris "Air Galon Isi Ulang" (id 5) hilang; jumlah 8 barang; ringkasan 8 / 5 / 3. | Lulus |
| 31 | Hapus barang yang tidak ada | Kirim aksi hapus dengan id `999` | aksi=`hapus`; id=`999` | Ditolak dengan pesan "Barang tidak ditemukan. Mungkin sudah dihapus."; data tetap 8 barang | Ditolak dengan pesan "Barang tidak ditemukan. Mungkin sudah dihapus."; data tetap 8 barang. | Lulus |
| 32 | Reset Data Contoh | Klik `Reset Data Contoh` lalu setujui konfirmasi | aksi=`reset` | Dialog konfirmasi terpasang; pesan sukses; 6 data contoh awal kembali (id 1-6); ringkasan 6 / 4 / 2 | Konfirmasi reset terpasang; pesan sukses tampil; 6 data contoh awal kembali (id 1-6); ringkasan 6 / 4 / 2. | Lulus |
| 33 | Daftar kosong setelah semua barang dihapus | Hapus keenam barang satu per satu | aksi=`hapus`; id=`1` sampai `6` | Setiap penghapusan mengurangi jumlah baris; setelah semua terhapus muncul keadaan kosong "Belum ada barang", hitungan "0 barang", ringkasan 0 / 0 / 0 | 6 barang terhapus satu per satu; daftar kosong dengan pesan "Belum ada barang"; hitungan "0 barang"; ringkasan 0 / 0 / 0. | Lulus |
| 34 | Reset Data Contoh saat daftar kosong | Klik `Reset Data Contoh` saat daftar kosong | aksi=`reset` | 6 data contoh kembali tampil; ringkasan 6 / 4 / 2 | 6 data contoh kembali tampil; ringkasan 6 / 4 / 2. | Lulus |
| 35 | Refresh (F5) setelah POST tidak menggandakan data (PRG) | Tambah barang lewat POST, lalu muat ulang `index.php` dua kali | nama_barang=`Barang PRG`; kategori=`Lainnya`; jumlah_stok=`3`; batas_minimum=`1`; lalu GET `index.php` 2x | POST dijawab 302 ke index.php tanpa body; dua kali GET ulang tetap 7 barang dan hanya 1 baris "Barang PRG"; ringkasan 7 / 4 / 3 | POST dijawab 302 Location: index.php tanpa body; dua kali GET ulang tetap 7 barang; hanya 1 baris "Barang PRG"; ringkasan 7 / 4 / 3. | Lulus |
| 36 | Input berisi tag script tampil aman sebagai teks (XSS) | Tambah barang dengan nama berisi `<script>alert("xss")</script>` dan kategori berisi `<b>`, lalu buka `index.php` | nama_barang=`<script>alert("xss")</script>`; kategori=`Uji <b>Tebal</b>`; jumlah_stok=`5`; batas_minimum=`2` | Tag ditampilkan sebagai teks biasa (ter-escape); tidak ada tag `<script>` atau `<b>` dari input yang ikut dirender | Tidak ada tag `<script>` / `<b>` mentah di HTML; teks ter-escape muncul 6 kali (pesan, form, baris); nama dan kategori tampil apa adanya sebagai teks; 8 barang. | Lulus |
| 37 | Akses GET langsung ke actions.php ditolak | Hapus 1 barang (jadi 5 barang), lalu buka `actions.php?aksi=reset` dan `actions.php` lewat GET | GET `actions.php?aksi=reset`; GET `actions.php` | Setiap GET dijawab 302 ke index.php lalu menampilkan pesan error "Permintaan tidak dikenali..."; data tidak berubah (tetap 5 barang, tidak ter-reset) | Kedua GET dijawab 302 Location: index.php tanpa body; muncul pesan "Permintaan tidak dikenali. Gunakan tombol yang tersedia di halaman utama."; data tetap 5 barang (GET ?aksi=reset tidak mereset). | Lulus |
| 38 | Aksi POST tidak dikenal ditolak | Kirim POST ke `actions.php` dengan aksi `hapus_semua` | aksi=`hapus_semua` | Ditolak dengan pesan "Aksi tidak dikenali."; data tetap 6 barang | Ditolak dengan pesan "Aksi tidak dikenali."; data tetap 6 barang; ringkasan 6 / 4 / 2. | Lulus |
| 39 | Input berbentuk array ditolak dengan aman | Kirim POST tambah barang dengan kolom dikirim sebagai array (`nama_barang[]`, dst.) | nama_barang[]=`x`; kategori[]=`y`; jumlah_stok[]=`3`; batas_minimum[]=`2` | Ditolak dengan 4 pesan galat per kolom; tidak ada warning/fatal PHP; data tetap 6 barang | Ditolak; 4 pesan galat per kolom tampil; tidak ada warning/fatal PHP; data tetap 6 barang. | Lulus |

Ringkasan: **39 skenario, 39 Lulus, 0 Gagal.**

Catatan:

- Dialog konfirmasi hapus dan reset memakai `confirm()` bawaan browser (atribut `onsubmit`). Pengujian HTTP memverifikasi atribut konfirmasi terpasang dan aksi POST yang dikirim setelah pengguna menyetujui.
- Pengujian dilakukan lewat HTTP, bukan dengan mengeklik langsung di jendela browser. Tampilan visual (warna, jarak, tata letak responsif) tidak diperiksa oleh skrip; periksa tampilan secukupnya saat mencoba manual di browser.
- Perlindungan `.htaccess` untuk `data.json` tidak aktif di server bawaan PHP (`php -S`), jadi tidak termasuk tabel di atas. Perlindungan ini hanya berlaku di Apache/InfinityFree.

---

## 8. Keamanan & Kualitas Kode

- **Escape output:** semua nilai dinamis yang dicetak ke HTML melewati `e($nilai)` yang memanggil `htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8')`.
- **Validasi server:** seluruh input CREATE dan UPDATE divalidasi `validasiInputBarang()`; quick adjust hanya menerima `delta` `-1` atau `1`; ID harus bilangan bulat positif.
- **Post/Redirect/Get:** `actions.php` tidak merender HTML; ia menyimpan pesan flash di sesi lalu redirect dan `exit`.
- **Penyimpanan aman:** baca-ubah-tulis berjalan di bawah `flock(LOCK_EX)`, penulisan memakai `ftruncate` + `fwrite` sampai selesai + `fflush`. Tidak ada query SQL, jadi tidak ada risiko SQL injection.
- **Data rusak tidak ditimpa diam-diam:** JSON yang tidak valid memunculkan galat, bukan langsung diganti data contoh.
- **Tanpa warning PHP 8.x:** akses array memakai `??`, input non-teks ditolak dengan aman, dan output tidak bergantung pada indeks yang belum tentu ada.
- **Perlindungan data.json:** `.htaccess` menolak akses HTTP langsung ke `data.json` di Apache/InfinityFree. Ini bukan pengganti autentikasi: siapa pun yang tahu URL aplikasi tetap dapat membuka dan mengubah data, sesuai rancangan tanpa login. Gunakan di alamat yang tidak dipublikasikan bila data bersifat sensitif.

### Batasan yang disengaja

- Tidak ada login, hak akses, atau riwayat perubahan (sesuai permintaan).
- Penyimpanan JSON cocok untuk satu usaha kecil dengan sedikit pengguna bersamaan. Untuk banyak pengguna serentak atau data besar, pertimbangkan database.
- Zona waktu aplikasi diatur ke `Asia/Jakarta` di `config.php`.

---

## 9. Pemecahan Masalah Singkat

| Gejala | Penyebab & solusi |
|---|---|
| "Berkas data tidak dapat dibuka..." | Folder/berkas tidak dapat ditulis PHP. Periksa keberadaan dan izin `data.json` serta folder aplikasi. |
| "Format berkas data.json tidak valid." | Isi JSON rusak (misalnya akibat disunting manual). Klik **Reset Data Contoh** untuk memulihkan 6 data contoh; reset tidak perlu membaca isi lama yang rusak. Jika tombol tidak tersedia, ganti isi `data.json` dengan `[]` lalu muat ulang halaman. |
| Halaman tampil tanpa gaya | `style.css` belum terunggah atau berada di folder berbeda dari `index.php`. |
| Perubahan hilang setelah upload ulang | `data.json` lama tertimpa berkas contoh saat upload. Cadangkan dan unggah ulang `data.json` yang terbaru. |
| Tombol simpan tidak bereaksi | Pastikan `actions.php` terunggah dan nama berkas sama persis. |
