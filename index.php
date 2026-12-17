<?php
declare(strict_types=1);

/**
 * StokAman - halaman utama.
 *
 * Menampilkan ringkasan stok, formulir tambah/edit, pencarian, filter status,
 * tabel barang, serta tombol aksi. Semua proses tulis ditangani actions.php.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

mulaiSesi();

/* --------------------------------------------------------------------------
 * 1. Ambil pesan flash (hasil redirect dari actions.php)
 * -------------------------------------------------------------------------- */
$flash = ambilFlash();
$pesan = null;
$tipePesan = 'sukses';
$errors = [];
$inputLama = [];
$modeEdit = false;
$editId = 0;

if ($flash !== null) {
    $pesan = is_string($flash['pesan'] ?? null) ? $flash['pesan'] : null;
    $tipePesan = ($flash['tipe'] ?? '') === 'error' ? 'error' : 'sukses';
    $errors = is_array($flash['errors'] ?? null) ? $flash['errors'] : [];
    $inputLama = is_array($flash['input'] ?? null) ? $flash['input'] : [];

    if (($flash['mode'] ?? '') === 'edit') {
        $editId = (int) ($flash['edit_id'] ?? 0);
        $modeEdit = $editId > 0;
    }
}

/* --------------------------------------------------------------------------
 * 2. Baca data (seed otomatis bila berkas belum ada atau masih kosong)
 * -------------------------------------------------------------------------- */
try {
    $semuaBarang = bacaData();
} catch (RuntimeException $e) {
    $semuaBarang = [];
    $errors = [];
    $pesan = 'Data belum dapat dibaca: ' . $e->getMessage();
    $tipePesan = 'error';
    $modeEdit = false;
    $editId = 0;
}

/* --------------------------------------------------------------------------
 * 3. Mode edit dari tautan GET index.php?edit=ID (bukan dari galat validasi)
 * -------------------------------------------------------------------------- */
$barangDiedit = null;

if (!$modeEdit && isset($_GET['edit'])) {
    $idDariTautan = ambilIdBarang($_GET['edit']);
    $indeksEdit = $idDariTautan > 0 ? cariIndeksBarang($semuaBarang, $idDariTautan) : null;

    if ($indeksEdit !== null) {
        $modeEdit = true;
        $editId = $idDariTautan;
        $barangDiedit = $semuaBarang[$indeksEdit];
    } else {
        $pesan = 'Barang yang ingin diedit tidak ditemukan.';
        $tipePesan = 'error';
    }
}

/* --------------------------------------------------------------------------
 * 4. Nilai formulir: pertahankan input lama saat validasi gagal
 * -------------------------------------------------------------------------- */
$sumberForm = $inputLama;
if ($modeEdit && $inputLama === [] && is_array($barangDiedit)) {
    $sumberForm = $barangDiedit;
}

$teksForm = static function (array $sumber, string $kunci, string $bawaan = ''): string {
    $nilai = $sumber[$kunci] ?? null;

    return is_scalar($nilai) ? (string) $nilai : $bawaan;
};

$nilaiForm = [
    'nama_barang' => $teksForm($sumberForm, 'nama_barang'),
    'kategori' => $teksForm($sumberForm, 'kategori'),
    'jumlah_stok' => $teksForm($sumberForm, 'jumlah_stok', '0'),
    'batas_minimum' => $teksForm($sumberForm, 'batas_minimum', '0'),
];

/* --------------------------------------------------------------------------
 * 5. Pencarian, filter status, ringkasan, dan daftar yang ditampilkan
 * -------------------------------------------------------------------------- */
$qMentah = $_GET['q'] ?? '';
$q = is_string($qMentah) ? trim($qMentah) : '';

$statusMentah = $_GET['status'] ?? 'semua';
$status = is_string($statusMentah) && in_array($statusMentah, FILTER_STATUS_SAH, true)
    ? $statusMentah
    : 'semua';

$ringkasan = hitungRingkasanStok($semuaBarang);
$barangTampil = filterBarang($semuaBarang, $q, $status);

$jumlahSemua = count($semuaBarang);
$jumlahTampil = count($barangTampil);
$punyaFilter = $q !== '' || $status !== 'semua';
$tidakAdaHasil = $punyaFilter && $jumlahSemua > 0;

$parameterDaftar = [];
if ($q !== '') {
    $parameterDaftar['q'] = $q;
}
if ($status !== 'semua') {
    $parameterDaftar['status'] = $status;
}

$tautanDaftar = 'index.php' . ($parameterDaftar !== [] ? '?' . http_build_query($parameterDaftar) : '') . '#daftar';

$buatTautanFilter = static function (string $statusTarget) use ($q): string {
    $parameter = [];
    if ($q !== '') {
        $parameter['q'] = $q;
    }
    if ($statusTarget !== 'semua') {
        $parameter['status'] = $statusTarget;
    }

    return 'index.php' . ($parameter !== [] ? '?' . http_build_query($parameter) : '') . '#daftar';
};

$namaHalaman = $modeEdit ? 'Edit Barang' : 'Tambah Barang';
$labelFilter = [
    'semua' => 'Semua',
    'menipis' => 'Stok Menipis',
    'aman' => 'Aman',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="StokAman - aplikasi manajemen stok barang dan bahan untuk usaha kecil dan kos.">
    <meta name="theme-color" content="#14633f">
    <title><?= e(APP_NAME) ?> — Manajemen Stok Barang &amp; Bahan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<a class="lewati" href="#konten">Lewati ke konten utama</a>

<div class="wadah">
    <header class="kepala">
        <a class="merek" href="index.php" aria-label="<?= e(APP_NAME) ?> - kembali ke halaman utama">
            <span class="merek-ikon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
            </span>
            <span>
                <span class="merek-nama">Stok<span>Aman</span></span>
                <span class="merek-tagline"><?= e(APP_TAGLINE) ?></span>
            </span>
        </a>

        <div class="kepala-kanan">
            <span class="pil-info">
                <span class="titik-hijau" aria-hidden="true"></span>
                Penyimpanan JSON aktif
            </span>

            <form method="post" action="actions.php" class="form-sebaris" onsubmit="return confirm('Reset semua data ke 6 contoh awal? Data saat ini akan diganti.');">
                <input type="hidden" name="aksi" value="reset">
                <button type="submit" class="tombol tombol-garis tombol-reset">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                    Reset Data Contoh
                </button>
            </form>
        </div>
    </header>

    <main id="konten">
        <?php if ($pesan !== null && $pesan !== ''): ?>
            <div class="notifikasi <?= $tipePesan === 'error' ? 'notifikasi-error' : 'notifikasi-sukses' ?>" role="<?= $tipePesan === 'error' ? 'alert' : 'status' ?>">
                <?php if ($tipePesan === 'error'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 8v4"/>
                        <path d="M12 16h.01"/>
                    </svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <path d="m9 11 3 3L22 4"/>
                    </svg>
                <?php endif; ?>
                <span><?= e($pesan) ?></span>
            </div>
        <?php endif; ?>

        <section class="ringkasan" aria-label="Ringkasan stok">
            <article class="kartu-ringkasan kartu-total">
                <div class="ringkasan-ikon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <rect width="20" height="5" x="2" y="3" rx="1"/>
                        <path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/>
                        <path d="M10 12h4"/>
                    </svg>
                </div>
                <div class="ringkasan-isi">
                    <p class="ringkasan-label">Total Barang</p>
                    <p class="ringkasan-angka"><?= e($ringkasan['total_barang']) ?></p>
                    <p class="ringkasan-ket">Jenis barang tercatat</p>
                </div>
            </article>

            <article class="kartu-ringkasan kartu-menipis">
                <div class="ringkasan-ikon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
                    </svg>
                </div>
                <div class="ringkasan-isi">
                    <p class="ringkasan-label">Stok Menipis</p>
                    <p class="ringkasan-angka"><?= e($ringkasan['stok_menipis']) ?></p>
                    <p class="ringkasan-ket">Perlu segera ditambah</p>
                </div>
            </article>

            <article class="kartu-ringkasan kartu-aman">
                <div class="ringkasan-ikon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <div class="ringkasan-isi">
                    <p class="ringkasan-label">Stok Aman</p>
                    <p class="ringkasan-angka"><?= e($ringkasan['stok_aman']) ?></p>
                    <p class="ringkasan-ket">Stok di atas batas minimum</p>
                </div>
            </article>
        </section>

        <div class="tata-letak">
            <!-- ============================ FORMULIR ============================ -->
            <section class="kartu kartu-form" id="form-barang" aria-labelledby="judul-form">
                <div class="kepala-form">
                    <div>
                        <p class="eyebrow"><?= $modeEdit ? 'Ubah data' : 'Tambah data' ?></p>
                        <h2 id="judul-form"><?= e($namaHalaman) ?></h2>
                        <p class="keterangan">
                            <?= $modeEdit
                                ? 'Perbarui data barang, lalu simpan perubahan.'
                                : 'Catat barang atau bahan baru agar stok selalu terpantau.' ?>
                        </p>
                    </div>
                    <?php if ($modeEdit): ?>
                        <span class="lencana-edit">Mode Edit</span>
                    <?php endif; ?>
                </div>

                <?php if (isset($errors['umum']) && is_string($errors['umum'])): ?>
                    <p class="pesan-galat-umum" role="alert"><?= e($errors['umum']) ?></p>
                <?php endif; ?>

                <form method="post" action="actions.php" novalidate>
                    <input type="hidden" name="aksi" value="<?= $modeEdit ? 'update' : 'create' ?>">
                    <?php if ($modeEdit): ?>
                        <input type="hidden" name="id" value="<?= e($editId) ?>">
                    <?php endif; ?>

                    <div class="grup-isian<?= isset($errors['nama_barang']) ? ' ada-galat' : '' ?>">
                        <label for="nama_barang">Nama Barang <span class="wajib" aria-hidden="true">*</span></label>
                        <input
                            type="text"
                            id="nama_barang"
                            name="nama_barang"
                            maxlength="120"
                            value="<?= e($nilaiForm['nama_barang']) ?>"
                            placeholder="Contoh: Gula Pasir"
                            autocomplete="off"
                            aria-required="true"
                            <?php if (isset($errors['nama_barang'])): ?>aria-invalid="true" aria-describedby="galat-nama_barang"<?php endif; ?>
                        >
                        <?php if (isset($errors['nama_barang']) && is_string($errors['nama_barang'])): ?>
                            <p class="pesan-galat" id="galat-nama_barang"><?= e($errors['nama_barang']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="grup-isian<?= isset($errors['kategori']) ? ' ada-galat' : '' ?>">
                        <label for="kategori">Kategori <span class="wajib" aria-hidden="true">*</span></label>
                        <input
                            type="text"
                            id="kategori"
                            name="kategori"
                            list="daftar-kategori"
                            maxlength="60"
                            value="<?= e($nilaiForm['kategori']) ?>"
                            placeholder="Pilih atau ketik kategori"
                            autocomplete="off"
                            aria-required="true"
                            <?php if (isset($errors['kategori'])): ?>aria-invalid="true" aria-describedby="galat-kategori"<?php endif; ?>
                        >
                        <datalist id="daftar-kategori">
                            <?php foreach (KATEGORI_UMUM as $kategoriUmum): ?>
                                <option value="<?= e($kategoriUmum) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <?php if (isset($errors['kategori']) && is_string($errors['kategori'])): ?>
                            <p class="pesan-galat" id="galat-kategori"><?= e($errors['kategori']) ?></p>
                        <?php else: ?>
                            <p class="petunjuk-isian">Pilih kategori umum dari daftar atau ketik kategori baru.</p>
                        <?php endif; ?>
                    </div>

                    <div class="baris-dua">
                        <div class="grup-isian<?= isset($errors['jumlah_stok']) ? ' ada-galat' : '' ?>">
                            <label for="jumlah_stok">Jumlah Stok <span class="wajib" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                id="jumlah_stok"
                                name="jumlah_stok"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                value="<?= e($nilaiForm['jumlah_stok']) ?>"
                                placeholder="0"
                                autocomplete="off"
                                aria-required="true"
                                <?php if (isset($errors['jumlah_stok'])): ?>aria-invalid="true" aria-describedby="galat-jumlah_stok"<?php endif; ?>
                            >
                            <?php if (isset($errors['jumlah_stok']) && is_string($errors['jumlah_stok'])): ?>
                                <p class="pesan-galat" id="galat-jumlah_stok"><?= e($errors['jumlah_stok']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="grup-isian<?= isset($errors['batas_minimum']) ? ' ada-galat' : '' ?>">
                            <label for="batas_minimum">Batas Minimum <span class="wajib" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                id="batas_minimum"
                                name="batas_minimum"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                value="<?= e($nilaiForm['batas_minimum']) ?>"
                                placeholder="0"
                                autocomplete="off"
                                aria-required="true"
                                <?php if (isset($errors['batas_minimum'])): ?>aria-invalid="true" aria-describedby="galat-batas_minimum"<?php endif; ?>
                            >
                            <?php if (isset($errors['batas_minimum']) && is_string($errors['batas_minimum'])): ?>
                                <p class="pesan-galat" id="galat-batas_minimum"><?= e($errors['batas_minimum']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="catatan-form">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 16v-4"/>
                            <path d="M12 8h.01"/>
                        </svg>
                        <span>Jumlah stok dan batas minimum diisi bilangan bulat 0 atau lebih. Status <strong>Menipis</strong> muncul bila stok &le; batas minimum.</span>
                    </div>

                    <div class="aksi-form">
                        <button type="submit" class="tombol tombol-utama tombol-lebar">
                            <?php if ($modeEdit): ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                    <path d="M17 21v-8H7v8"/>
                                    <path d="M7 3v5h8"/>
                                </svg>
                                Simpan Perubahan
                            <?php else: ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M12 5v14"/>
                                    <path d="M5 12h14"/>
                                </svg>
                                Tambah Barang
                            <?php endif; ?>
                        </button>
                        <?php if ($modeEdit): ?>
                            <a class="tombol tombol-garis" href="<?= e($tautanDaftar) ?>">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <!-- ============================ DAFTAR BARANG ============================ -->
            <section class="kartu kartu-daftar" id="daftar" aria-labelledby="judul-daftar">
                <div class="kepala-kartu">
                    <div>
                        <p class="eyebrow">Inventaris</p>
                        <h2 id="judul-daftar">Daftar Barang</h2>
                        <p class="keterangan">Pantau stok, cari barang, dan lakukan penyesuaian dengan cepat.</p>
                    </div>
                    <span class="hitungan" aria-label="<?= e($jumlahTampil) ?> barang ditampilkan">
                        <?= e($jumlahTampil) ?> barang
                    </span>
                </div>

                <div class="alat-daftar">
                    <form class="form-cari" method="get" action="index.php#daftar" role="search">
                        <?php if ($status !== 'semua'): ?>
                            <input type="hidden" name="status" value="<?= e($status) ?>">
                        <?php endif; ?>
                        <div class="pembungkus-cari">
                            <label class="sr-only" for="q">Cari nama barang atau kategori</label>
                            <svg class="ikon-cari" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <circle cx="11" cy="11" r="8"/>
                                <path d="m21 21-4.3-4.3"/>
                            </svg>
                            <input
                                type="search"
                                id="q"
                                name="q"
                                maxlength="120"
                                value="<?= e($q) ?>"
                                placeholder="Cari nama barang atau kategori..."
                                autocomplete="off"
                            >
                        </div>
                        <button type="submit" class="tombol tombol-utama tombol-cari">Cari</button>
                    </form>

                    <div class="filter" role="group" aria-label="Filter status stok">
                        <?php foreach ($labelFilter as $nilaiFilter => $label): ?>
                            <a
                                class="pil-filter<?= $status === $nilaiFilter ? ' aktif' : '' ?>"
                                href="<?= e($buatTautanFilter($nilaiFilter)) ?>"
                                <?php if ($status === $nilaiFilter): ?>aria-current="true"<?php endif; ?>
                            ><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($tidakAdaHasil): ?>
                    <p class="info-hasil">
                        <span>Menampilkan <strong><?= e($jumlahTampil) ?></strong> dari <?= e($jumlahSemua) ?> barang<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>.</span>
                        <a href="index.php#daftar">Hapus pencarian &amp; filter</a>
                    </p>
                <?php endif; ?>

                <div class="pembungkus-tabel">
                    <table class="tabel-barang">
                        <caption class="sr-only">Daftar barang, jumlah stok, batas minimum, status, dan tombol aksi</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Stok</th>
                                <th scope="col">Batas Min.</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="kolom-aksi">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($barangTampil === []): ?>
                                <tr class="baris-kosong">
                                    <td colspan="6">
                                        <div class="keadaan-kosong">
                                            <div class="keadaan-kosong-ikon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                                                    <path d="m3.3 7 8.7 5 8.7-5"/>
                                                    <path d="M12 22V12"/>
                                                </svg>
                                            </div>
                                            <?php if ($tidakAdaHasil): ?>
                                                <h3>Barang tidak ditemukan</h3>
                                                <p>Tidak ada barang yang cocok dengan pencarian atau filter saat ini. Coba kata kunci lain atau tampilkan semua barang.</p>
                                                <a class="tombol tombol-garis" href="index.php#daftar">Hapus Pencarian &amp; Filter</a>
                                            <?php else: ?>
                                                <h3>Belum ada barang</h3>
                                                <p>Daftar barang masih kosong. Tambahkan barang pertama lewat formulir, atau pulihkan data contoh untuk mulai mencoba.</p>
                                                <a class="tombol tombol-utama" href="#form-barang">Tambah Barang Pertama</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($barangTampil as $barang): ?>
                                    <?php
                                    $idBarang = (int) ($barang['id'] ?? 0);
                                    $namaBarang = (string) ($barang['nama_barang'] ?? '');
                                    $kategoriBarang = (string) ($barang['kategori'] ?? '');
                                    $jumlahStok = (int) ($barang['jumlah_stok'] ?? 0);
                                    $batasMinimum = (int) ($barang['batas_minimum'] ?? 0);
                                    $statusStok = tentukanStatusStok($jumlahStok, $batasMinimum);
                                    $apakahMenipis = $statusStok === 'Menipis';

                                    $parameterEdit = ['edit' => $idBarang];
                                    if ($q !== '') {
                                        $parameterEdit['q'] = $q;
                                    }
                                    if ($status !== 'semua') {
                                        $parameterEdit['status'] = $status;
                                    }
                                    $tautanEdit = 'index.php?' . http_build_query($parameterEdit) . '#form-barang';
                                    ?>
                                    <tr id="barang-<?= e($idBarang) ?>">
                                        <td data-label="Nama Barang">
                                            <span class="nama-barang"><?= e($namaBarang) ?></span>
                                        </td>
                                        <td data-label="Kategori">
                                            <span class="kategori-barang"><?= e($kategoriBarang) ?></span>
                                        </td>
                                        <td data-label="Stok">
                                            <span class="angka-stok<?= $apakahMenipis ? ' menipis' : '' ?>"><?= e($jumlahStok) ?></span>
                                        </td>
                                        <td data-label="Batas Min.">
                                            <span class="angka-batas"><?= e($batasMinimum) ?></span>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge <?= $apakahMenipis ? 'badge-menipis' : 'badge-aman' ?>">
                                                <?= $apakahMenipis ? 'Stok Menipis' : 'Aman' ?>
                                            </span>
                                        </td>
                                        <td data-label="Aksi">
                                            <div class="aksi-grup">
                                                <form method="post" action="actions.php" class="form-sebaris">
                                                    <input type="hidden" name="aksi" value="sesuaikan">
                                                    <input type="hidden" name="id" value="<?= e($idBarang) ?>">
                                                    <input type="hidden" name="delta" value="-1">
                                                    <button
                                                        type="submit"
                                                        class="tombol tombol-mini tombol-kurang"
                                                        aria-label="Kurangi stok <?= e($namaBarang) ?> sebanyak 1"
                                                        title="Kurangi stok 1"
                                                        <?= $jumlahStok <= 0 ? 'disabled' : '' ?>
                                                    >&minus;1</button>
                                                </form>

                                                <form method="post" action="actions.php" class="form-sebaris">
                                                    <input type="hidden" name="aksi" value="sesuaikan">
                                                    <input type="hidden" name="id" value="<?= e($idBarang) ?>">
                                                    <input type="hidden" name="delta" value="1">
                                                    <button
                                                        type="submit"
                                                        class="tombol tombol-mini tombol-tambah"
                                                        aria-label="Tambah stok <?= e($namaBarang) ?> sebanyak 1"
                                                        title="Tambah stok 1"
                                                    >+1</button>
                                                </form>

                                                <a class="tombol tombol-edit" href="<?= e($tautanEdit) ?>" aria-label="Edit barang <?= e($namaBarang) ?>">Edit</a>

                                                <form method="post" action="actions.php" class="form-sebaris" onsubmit="return confirm('Hapus barang ini? Tindakan ini tidak dapat dibatalkan.');">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id" value="<?= e($idBarang) ?>">
                                                    <button
                                                        type="submit"
                                                        class="tombol tombol-hapus"
                                                        aria-label="Hapus barang <?= e($namaBarang) ?>"
                                                    >Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <footer class="kaki">
        <span><strong><?= e(APP_NAME) ?></strong> &middot; Manajemen stok untuk usaha kecil &amp; kos.</span>
        <span>Data tersimpan di <code>data.json</code> &middot; Tanpa login</span>
    </footer>
</div>
</body>
</html>
