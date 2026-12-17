<?php
declare(strict_types=1);

/**
 * StokAman - pemroses aksi formulir (POST) dengan pola Post/Redirect/Get.
 *
 * Aksi yang didukung:
 * - create    : tambah barang baru
 * - update    : simpan perubahan barang (Edit)
 * - sesuaikan : quick adjust stok -1 / +1
 * - hapus     : hapus barang
 * - reset     : pulihkan 6 data contoh
 *
 * Semua aksi mengakhiri request dengan redirect ke index.php lalu exit,
 * sehingga refresh halaman tidak mengirim ulang data.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

mulaiSesi();

/**
 * Mengambil nilai teks dari array POST dengan aman (array/non-teks menjadi string kosong).
 */
function nilaiPost(array $sumber, string $kunci, string $bawaan = ''): string
{
    $nilai = $sumber[$kunci] ?? $bawaan;

    return is_scalar($nilai) ? (string) $nilai : $bawaan;
}

/**
 * Menyimpan pesan galat validasi beserta input lama agar formulir tidak kosong.
 */
function flashGalatInput(string $pesan, array $galat, array $input, int $editId = 0): void
{
    aturFlash([
        'tipe' => 'error',
        'pesan' => $pesan,
        'errors' => $galat,
        'input' => [
            'nama_barang' => $input['nama_barang'] ?? '',
            'kategori' => $input['kategori'] ?? '',
            'jumlah_stok' => $input['jumlah_stok'] ?? '',
            'batas_minimum' => $input['batas_minimum'] ?? '',
        ],
        'mode' => $editId > 0 ? 'edit' : 'create',
        'edit_id' => $editId,
    ]);
}

// Selain POST, tidak ada aksi yang dijalankan. Langsung kembali ke halaman utama.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    aturFlash([
        'tipe' => 'error',
        'pesan' => 'Permintaan tidak dikenali. Gunakan tombol yang tersedia di halaman utama.',
    ]);
    header('Location: index.php');
    exit;
}

$aksi = nilaiPost($_POST, 'aksi');

try {
    switch ($aksi) {
        case 'create':
            $input = [
                'nama_barang' => $_POST['nama_barang'] ?? '',
                'kategori' => $_POST['kategori'] ?? '',
                'jumlah_stok' => $_POST['jumlah_stok'] ?? '',
                'batas_minimum' => $_POST['batas_minimum'] ?? '',
            ];

            $hasil = tambahBarang($input);

            if (!$hasil['berhasil']) {
                flashGalatInput(
                    'Barang belum ditambahkan. Periksa kembali isian yang ditandai.',
                    $hasil['errors'],
                    $input
                );
                break;
            }

            aturFlash([
                'tipe' => 'sukses',
                'pesan' => 'Barang "' . $hasil['barang']['nama_barang'] . '" berhasil ditambahkan.',
            ]);
            break;

        case 'update':
            $id = ambilIdBarang($_POST['id'] ?? null);
            $input = [
                'nama_barang' => $_POST['nama_barang'] ?? '',
                'kategori' => $_POST['kategori'] ?? '',
                'jumlah_stok' => $_POST['jumlah_stok'] ?? '',
                'batas_minimum' => $_POST['batas_minimum'] ?? '',
            ];

            if ($id === 0) {
                aturFlash([
                    'tipe' => 'error',
                    'pesan' => 'Barang yang ingin diubah tidak valid.',
                ]);
                break;
            }

            $hasil = ubahBarang($id, $input);

            if (!$hasil['berhasil']) {
                if (isset($hasil['errors']['umum'])) {
                    // Barang sudah tidak ada: tampilkan galat umum tanpa mode edit.
                    aturFlash([
                        'tipe' => 'error',
                        'pesan' => $hasil['errors']['umum'],
                    ]);
                } else {
                    flashGalatInput(
                        'Perubahan belum disimpan. Periksa kembali isian yang ditandai.',
                        $hasil['errors'],
                        $input,
                        $id
                    );
                }
                break;
            }

            aturFlash([
                'tipe' => 'sukses',
                'pesan' => 'Perubahan pada "' . $hasil['barang']['nama_barang'] . '" berhasil disimpan.',
            ]);
            break;

        case 'sesuaikan':
            $id = ambilIdBarang($_POST['id'] ?? null);
            $delta = null;
            $deltaMentah = $_POST['delta'] ?? null;

            // Quick adjust hanya mengizinkan -1 atau +1; delta lain ditolak.
            if (is_string($deltaMentah) || is_int($deltaMentah)) {
                $teksDelta = trim((string) $deltaMentah);
                if ($teksDelta === '-1') {
                    $delta = -1;
                } elseif ($teksDelta === '1' || $teksDelta === '+1') {
                    $delta = 1;
                }
            }

            if ($id === 0 || $delta === null) {
                aturFlash([
                    'tipe' => 'error',
                    'pesan' => 'Penyesuaian stok tidak valid.',
                ]);
                break;
            }

            $hasil = sesuaikanStokBarang($id, $delta);

            if (!$hasil['berhasil']) {
                aturFlash([
                    'tipe' => 'error',
                    'pesan' => $hasil['errors']['umum'] ?? 'Stok gagal disesuaikan.',
                ]);
                break;
            }

            $barang = $hasil['barang'];
            aturFlash([
                'tipe' => 'sukses',
                'pesan' => 'Stok "' . $barang['nama_barang'] . '" sekarang ' . $barang['jumlah_stok'] . '.',
            ]);
            break;

        case 'hapus':
            $id = ambilIdBarang($_POST['id'] ?? null);

            if ($id === 0) {
                aturFlash([
                    'tipe' => 'error',
                    'pesan' => 'Barang yang ingin dihapus tidak valid.',
                ]);
                break;
            }

            $hasil = hapusBarang($id);

            if (!$hasil['berhasil']) {
                aturFlash([
                    'tipe' => 'error',
                    'pesan' => $hasil['errors']['umum'] ?? 'Barang gagal dihapus.',
                ]);
                break;
            }

            aturFlash([
                'tipe' => 'sukses',
                'pesan' => 'Barang "' . $hasil['barang']['nama_barang'] . '" berhasil dihapus.',
            ]);
            break;

        case 'reset':
            resetDataContoh();
            aturFlash([
                'tipe' => 'sukses',
                'pesan' => 'Data contoh berhasil dipulihkan. Enam barang awal sudah tersedia kembali.',
            ]);
            break;

        default:
            aturFlash([
                'tipe' => 'error',
                'pesan' => 'Aksi tidak dikenali.',
            ]);
            break;
    }
} catch (RuntimeException $e) {
    aturFlash([
        'tipe' => 'error',
        'pesan' => 'Gagal memproses data: ' . $e->getMessage(),
    ]);
}

header('Location: index.php');
exit;
