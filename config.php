<?php
declare(strict_types=1);

/**
 * Konfigurasi terpusat StokAman.
 *
 * Aplikasi ini memakai penyimpanan berkas JSON (bukan MySQL), sehingga dapat
 * langsung berjalan di InfinityFree tanpa membuat database terlebih dahulu.
 */

date_default_timezone_set('Asia/Jakarta');

const APP_NAME = 'StokAman';
const APP_TAGLINE = 'Stok tertata, usaha tenang.';

// Lokasi berkas penyimpanan. Folder aplikasi harus dapat ditulis oleh PHP.
const DATA_FILE = __DIR__ . '/data.json';

// Kategori umum yang disarankan pada formulir. Pengguna tetap dapat mengetik kategori baru.
const KATEGORI_UMUM = [
    'Kemasan',
    'Bahan Baku',
    'Perlengkapan Kos',
    'Peralatan Kebersihan',
    'Makanan & Minuman',
    'Lainnya',
];

// Nilai filter status yang sah pada halaman daftar.
const FILTER_STATUS_SAH = ['semua', 'menipis', 'aman'];
