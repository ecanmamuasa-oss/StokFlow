<?php
declare(strict_types=1);

/**
 * StokAman - fungsi logika bisnis, penyimpanan JSON, dan CRUD.
 *
 * Bagian 1 : fungsi murni (tanpa I/O).
 * Bagian 2 : utilitas berkas JSON aman (flock) dan operasi CRUD/reset.
 * Bagian 3 : utilitas sesi (flash message) dan tampilan.
 *
 * Fungsi publik yang menerima $file dapat diarahkan ke berkas lain saat pengujian.
 */

/* ==========================================================================
 * BAGIAN 1 - FUNGSI MURNI
 * ========================================================================== */

/**
 * Menentukan status stok barang.
 *
 * Aturan: stok <= batas minimum berstatus "Menipis"; selain itu "Aman".
 */
function tentukanStatusStok(int $stok, int $batasMinimum): string
{
    return $stok <= $batasMinimum ? 'Menipis' : 'Aman';
}

/**
 * Menghitung panjang teks dalam karakter (memakai mbstring bila tersedia).
 */
function panjangTeks(string $teks): int
{
    return function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);
}

/**
 * Mengubah teks menjadi huruf kecil (memakai mbstring bila tersedia).
 */
function kataKeHurufKecil(string $teks): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($teks, 'UTF-8') : strtolower($teks);
}

/**
 * Mengurai bilangan bulat tidak negatif dari input formulir.
 *
 * Menerima int >= 0 atau string berisi digit saja (spasi di tepi diabaikan).
 * Menolak angka negatif, desimal, teks, boolean, null, array, dan nilai kosong.
 * Mengembalikan null bila tidak valid.
 */
function parseBilanganBulatNonNegatif(mixed $nilai): ?int
{
    if (is_int($nilai)) {
        return $nilai >= 0 ? $nilai : null;
    }

    if (!is_string($nilai)) {
        return null;
    }

    $nilai = trim($nilai);
    if ($nilai === '' || preg_match('/^[0-9]+$/', $nilai) !== 1) {
        return null;
    }

    // Buang nol di depan agar "05" tetap diterima sebagai 5.
    $tanpaNolDepan = ltrim($nilai, '0');
    if ($tanpaNolDepan === '') {
        return 0;
    }

    $angka = filter_var($tanpaNolDepan, FILTER_VALIDATE_INT);

    return $angka === false ? null : $angka;
}

/**
 * Memvalidasi input barang dari formulir.
 *
 * Mengembalikan array pesan galat yang dikelompokkan per nama kolom.
 * Array kosong berarti seluruh input valid.
 *
 * Aturan:
 * - nama_barang  : wajib diisi (setelah trim), maksimal 120 karakter.
 * - kategori     : wajib diisi (setelah trim), maksimal 60 karakter.
 * - jumlah_stok  : bilangan bulat minimal 0.
 * - batas_minimum: bilangan bulat minimal 0.
 */
function validasiInputBarang(array $data): array
{
    $galat = [];

    $nama = $data['nama_barang'] ?? null;
    if (!is_string($nama) || trim($nama) === '') {
        $galat['nama_barang'] = 'Nama barang wajib diisi.';
    } elseif (panjangTeks(trim($nama)) > 120) {
        $galat['nama_barang'] = 'Nama barang maksimal 120 karakter.';
    }

    $kategori = $data['kategori'] ?? null;
    if (!is_string($kategori) || trim($kategori) === '') {
        $galat['kategori'] = 'Kategori wajib diisi.';
    } elseif (panjangTeks(trim($kategori)) > 60) {
        $galat['kategori'] = 'Kategori maksimal 60 karakter.';
    }

    if (parseBilanganBulatNonNegatif($data['jumlah_stok'] ?? null) === null) {
        $galat['jumlah_stok'] = 'Jumlah stok wajib berupa bilangan bulat minimal 0.';
    }

    if (parseBilanganBulatNonNegatif($data['batas_minimum'] ?? null) === null) {
        $galat['batas_minimum'] = 'Batas minimum wajib berupa bilangan bulat minimal 0.';
    }

    return $galat;
}

/**
 * Merapikan input yang sudah lolos validasi sebelum disimpan.
 *
 * Teks dipangkas spasi tepinya dan bilangan diubah menjadi int.
 */
function normalisasiInputBarang(array $data): array
{
    return [
        'nama_barang' => trim((string) ($data['nama_barang'] ?? '')),
        'kategori' => trim((string) ($data['kategori'] ?? '')),
        'jumlah_stok' => parseBilanganBulatNonNegatif($data['jumlah_stok'] ?? null) ?? 0,
        'batas_minimum' => parseBilanganBulatNonNegatif($data['batas_minimum'] ?? null) ?? 0,
    ];
}

/**
 * Menghitung ringkasan stok dari daftar barang.
 *
 * Mengembalikan total_barang, stok_menipis, dan stok_aman.
 */
function hitungRingkasanStok(array $daftarBarang): array
{
    $ringkasan = [
        'total_barang' => count($daftarBarang),
        'stok_menipis' => 0,
        'stok_aman' => 0,
    ];

    foreach ($daftarBarang as $barang) {
        if (!is_array($barang)) {
            continue;
        }

        $status = tentukanStatusStok(
            (int) ($barang['jumlah_stok'] ?? 0),
            (int) ($barang['batas_minimum'] ?? 0)
        );

        if ($status === 'Menipis') {
            $ringkasan['stok_menipis']++;
        } else {
            $ringkasan['stok_aman']++;
        }
    }

    return $ringkasan;
}

/**
 * Menyesuaikan stok saat ini dengan delta (+/-) dan menjaga batas bawah 0.
 */
function sesuaikanStok(int $stokSaatIni, int $delta): int
{
    return max(0, $stokSaatIni + $delta);
}

/**
 * Menyaring daftar barang berdasarkan kata kunci (nama/kategori) dan status stok.
 *
 * @param string $kataKunci  Pencarian tanpa membedakan huruf besar/kecil.
 * @param string $filterStatus "semua", "menipis", atau "aman".
 */
function filterBarang(array $daftarBarang, string $kataKunci = '', string $filterStatus = 'semua'): array
{
    $kunci = kataKeHurufKecil(trim($kataKunci));

    $statusTarget = match ($filterStatus) {
        'menipis' => 'Menipis',
        'aman' => 'Aman',
        default => null,
    };

    $hasil = [];
    foreach ($daftarBarang as $barang) {
        if (!is_array($barang)) {
            continue;
        }

        $stok = (int) ($barang['jumlah_stok'] ?? 0);
        $batasMinimum = (int) ($barang['batas_minimum'] ?? 0);

        if ($statusTarget !== null && tentukanStatusStok($stok, $batasMinimum) !== $statusTarget) {
            continue;
        }

        if ($kunci !== '') {
            $nama = kataKeHurufKecil((string) ($barang['nama_barang'] ?? ''));
            $kategori = kataKeHurufKecil((string) ($barang['kategori'] ?? ''));

            if (!str_contains($nama, $kunci) && !str_contains($kategori, $kunci)) {
                continue;
            }
        }

        $hasil[] = $barang;
    }

    return $hasil;
}

/**
 * Mengubah nilai ID dari GET/POST menjadi bilangan positif.
 *
 * Mengembalikan 0 bila ID tidak valid.
 */
function ambilIdBarang(mixed $nilai): int
{
    $angka = parseBilanganBulatNonNegatif($nilai);

    return ($angka !== null && $angka > 0) ? $angka : 0;
}

/* ==========================================================================
 * BAGIAN 2 - DATA CONTOH, PENYIMPANAN JSON, DAN CRUD
 * ========================================================================== */

/**
 * Data contoh bawaan untuk usaha kecil/kos (6 barang).
 *
 * Status stok tidak disimpan, tetapi selalu dihitung dari stok dan batas minimum.
 */
function dataContoh(): array
{
    $waktu = date('Y-m-d H:i:s');

    $contoh = [
        ['Gelas Plastik Cup 16oz', 'Kemasan', 15, 25],       // Menipis
        ['Gula Pasir', 'Bahan Baku', 8, 5],                  // Aman
        ['Kopi Bubuk Robusta', 'Bahan Baku', 5, 5],          // Menipis
        ['Sabun Cuci Piring', 'Perlengkapan Kos', 2, 4],     // Menipis
        ['Air Galon Isi Ulang', 'Perlengkapan Kos', 6, 2],   // Aman
        ['Tisu Gulung', 'Perlengkapan Kos', 3, 3],           // Menipis
    ];

    $data = [];
    foreach ($contoh as $indeks => $baris) {
        $data[] = [
            'id' => $indeks + 1,
            'nama_barang' => $baris[0],
            'kategori' => $baris[1],
            'jumlah_stok' => $baris[2],
            'batas_minimum' => $baris[3],
            'diperbarui_pada' => $waktu,
        ];
    }

    return $data;
}

/**
 * Mengubah isi JSON menjadi array daftar barang.
 *
 * Isi kosong dianggap sebagai akses pertama sehingga data contoh dipakai.
 * JSON yang rusak atau bukan daftar dianggap galat agar data tidak hilang diam-diam.
 *
 * @throws RuntimeException
 */
function dekodeData(string $isi): array
{
    if (trim($isi) === '') {
        return dataContoh();
    }

    $data = json_decode($isi, true);

    if (!is_array($data)) {
        throw new RuntimeException('Format berkas data.json tidak valid.');
    }

    $daftar = [];
    foreach ($data as $baris) {
        if (is_array($baris)) {
            $daftar[] = $baris;
        }
    }

    return $daftar;
}

/**
 * Menulis data ke handle berkas yang SUDAH dikunci oleh pemanggil.
 *
 * @param resource $handle Handle berkas yang dapat ditulis.
 * @throws RuntimeException
 */
function tulisIsiData($handle, array $data): void
{
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        throw new RuntimeException('Data tidak dapat diubah menjadi JSON.');
    }

    $isi = $json . PHP_EOL;

    if (!ftruncate($handle, 0) || !rewind($handle)) {
        throw new RuntimeException('Berkas data tidak dapat ditulis ulang.');
    }

    // Tulis sampai seluruh isi selesai untuk mengantisipasi penulisan parsial.
    while ($isi !== '') {
        $ditulis = fwrite($handle, $isi);
        if ($ditulis === false || $ditulis === 0) {
            throw new RuntimeException('Gagal menulis berkas data.');
        }
        $isi = substr($isi, $ditulis);
    }

    fflush($handle);
}

/**
 * Menjalankan operasi baca-ubah-tulis di bawah satu kunci eksklusif (flock).
 *
 * Kunci dilepas otomatis setelah operasi selesai atau gagal. Callback menerima
 * daftar barang secara referensi dan boleh mengubahnya; perubahan ditulis kembali.
 * Parameter $pakaiIsiLama = false dipakai reset agar tetap dapat memulihkan data
 * meskipun isi berkas lama rusak.
 *
 * @param callable $operasi function (array &$data): mixed
 * @return mixed Nilai kembalian dari callback.
 * @throws RuntimeException
 */
function denganKunciData(callable $operasi, string $file = DATA_FILE, bool $pakaiIsiLama = true): mixed
{
    $handle = @fopen($file, 'c+b');
    if ($handle === false) {
        throw new RuntimeException('Berkas data tidak dapat dibuka. Periksa izin tulis folder aplikasi.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Berkas data sedang dipakai. Silakan coba lagi.');
        }

        $isi = stream_get_contents($handle);
        if ($isi === false) {
            throw new RuntimeException('Berkas data tidak dapat dibaca.');
        }

        $data = $pakaiIsiLama ? dekodeData($isi) : [];
        $hasil = $operasi($data);
        tulisIsiData($handle, $data);

        return $hasil;
    } finally {
        @flock($handle, LOCK_UN);
        fclose($handle);
    }
}

/**
 * Membaca daftar barang dengan aman.
 *
 * Bila berkas belum ada atau masih kosong, data contoh langsung disiapkan
 * (seed otomatis pada akses pertama). Daftar kosong "[]" tetap dihormati.
 *
 * @throws RuntimeException
 */
function bacaData(string $file = DATA_FILE): array
{
    return denganKunciData(
        static function (array &$data): array {
            return $data;
        },
        $file
    );
}

/**
 * Menulis seluruh daftar barang ke berkas dengan kunci eksklusif.
 *
 * @throws RuntimeException
 */
function tulisData(array $data, string $file = DATA_FILE): void
{
    denganKunciData(
        static function (array &$tujuan) use ($data): void {
            $tujuan = array_values($data);
        },
        $file
    );
}

/**
 * Mencari posisi barang dalam daftar berdasarkan ID.
 */
function cariIndeksBarang(array $daftarBarang, int $id): ?int
{
    foreach ($daftarBarang as $indeks => $barang) {
        if (is_array($barang) && (int) ($barang['id'] ?? 0) === $id) {
            return $indeks;
        }
    }

    return null;
}

/**
 * Menentukan ID baru, yaitu ID terbesar saat ini ditambah satu.
 */
function idBerikutnya(array $daftarBarang): int
{
    $terbesar = 0;
    foreach ($daftarBarang as $barang) {
        if (is_array($barang)) {
            $terbesar = max($terbesar, (int) ($barang['id'] ?? 0));
        }
    }

    return $terbesar + 1;
}

/**
 * CREATE - menambahkan barang baru setelah lolos validasi.
 *
 * @return array{berhasil: bool, errors: array<string, string>, barang: ?array}
 * @throws RuntimeException
 */
function tambahBarang(array $input, string $file = DATA_FILE): array
{
    $galat = validasiInputBarang($input);
    if ($galat !== []) {
        return ['berhasil' => false, 'errors' => $galat, 'barang' => null];
    }

    $bersih = normalisasiInputBarang($input);

    return denganKunciData(
        static function (array &$data) use ($bersih): array {
            $barang = [
                'id' => idBerikutnya($data),
                'nama_barang' => $bersih['nama_barang'],
                'kategori' => $bersih['kategori'],
                'jumlah_stok' => $bersih['jumlah_stok'],
                'batas_minimum' => $bersih['batas_minimum'],
                'diperbarui_pada' => date('Y-m-d H:i:s'),
            ];
            $data[] = $barang;

            return ['berhasil' => true, 'errors' => [], 'barang' => $barang];
        },
        $file
    );
}

/**
 * UPDATE - mengubah data barang berdasarkan ID setelah lolos validasi.
 *
 * @return array{berhasil: bool, errors: array<string, string>, barang: ?array}
 * @throws RuntimeException
 */
function ubahBarang(int $id, array $input, string $file = DATA_FILE): array
{
    $galat = validasiInputBarang($input);
    if ($galat !== []) {
        return ['berhasil' => false, 'errors' => $galat, 'barang' => null];
    }

    $perubahan = normalisasiInputBarang($input);

    return denganKunciData(
        static function (array &$data) use ($id, $perubahan): array {
            $indeks = cariIndeksBarang($data, $id);
            if ($indeks === null) {
                return [
                    'berhasil' => false,
                    'errors' => ['umum' => 'Barang tidak ditemukan. Mungkin sudah dihapus.'],
                    'barang' => null,
                ];
            }

            $data[$indeks] = array_merge($data[$indeks], $perubahan, [
                'diperbarui_pada' => date('Y-m-d H:i:s'),
            ]);

            return ['berhasil' => true, 'errors' => [], 'barang' => $data[$indeks]];
        },
        $file
    );
}

/**
 * UPDATE cepat - menambah atau mengurangi stok satu barang sebanyak $delta.
 *
 * Stok tidak pernah turun di bawah 0 (memakai sesuaikanStok).
 *
 * @return array{berhasil: bool, errors: array<string, string>, barang: ?array}
 * @throws RuntimeException
 */
function sesuaikanStokBarang(int $id, int $delta, string $file = DATA_FILE): array
{
    return denganKunciData(
        static function (array &$data) use ($id, $delta): array {
            $indeks = cariIndeksBarang($data, $id);
            if ($indeks === null) {
                return [
                    'berhasil' => false,
                    'errors' => ['umum' => 'Barang tidak ditemukan. Mungkin sudah dihapus.'],
                    'barang' => null,
                ];
            }

            $stokLama = (int) ($data[$indeks]['jumlah_stok'] ?? 0);
            $data[$indeks]['jumlah_stok'] = sesuaikanStok($stokLama, $delta);
            $data[$indeks]['diperbarui_pada'] = date('Y-m-d H:i:s');

            return ['berhasil' => true, 'errors' => [], 'barang' => $data[$indeks]];
        },
        $file
    );
}

/**
 * DELETE - menghapus barang berdasarkan ID.
 *
 * @return array{berhasil: bool, errors: array<string, string>, barang: ?array}
 * @throws RuntimeException
 */
function hapusBarang(int $id, string $file = DATA_FILE): array
{
    return denganKunciData(
        static function (array &$data) use ($id): array {
            $indeks = cariIndeksBarang($data, $id);
            if ($indeks === null) {
                return [
                    'berhasil' => false,
                    'errors' => ['umum' => 'Barang tidak ditemukan. Mungkin sudah dihapus.'],
                    'barang' => null,
                ];
            }

            $dihapus = $data[$indeks];
            array_splice($data, $indeks, 1);

            return ['berhasil' => true, 'errors' => [], 'barang' => $dihapus];
        },
        $file
    );
}

/**
 * RESET - mengganti seluruh data dengan 6 data contoh awal.
 *
 * Isi lama tidak perlu dibaca, sehingga reset tetap berfungsi sebagai pemulihan
 * ketika berkas data.json rusak. Berkas tetap ditulis di bawah kunci eksklusif.
 *
 * @return array Daftar data contoh yang baru disimpan.
 * @throws RuntimeException
 */
function resetDataContoh(string $file = DATA_FILE): array
{
    return denganKunciData(
        static function (array &$data): array {
            $data = dataContoh();

            return $data;
        },
        $file,
        false
    );
}

/* ==========================================================================
 * BAGIAN 3 - SESI, PESAN FLASH, DAN TAMPILAN
 * ========================================================================== */

/**
 * Memulai sesi PHP sekali saja untuk menyimpan pesan flash.
 */
function mulaiSesi(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
}

/**
 * Menyimpan pesan flash yang akan ditampilkan sekali pada halaman berikutnya.
 */
function aturFlash(array $flash): void
{
    mulaiSesi();
    $_SESSION['flash'] = $flash;
}

/**
 * Mengambil lalu menghapus pesan flash dari sesi.
 */
function ambilFlash(): ?array
{
    mulaiSesi();

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

/**
 * Meng-escape teks untuk output HTML (mencegah XSS).
 */
function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
