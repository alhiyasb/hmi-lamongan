<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Utama HMI Cabang Lamongan
|--------------------------------------------------------------------------
*/
Route::view('/', 'welcome', [
    'active_period' => null,
    'komisariat_count' => 4,
    'kader_count' => 0,
    'post_count' => 0,
    'document_count' => 0,
    'latest_posts' => collect(),
])->name('home');

Route::view('/sejarah', 'pages.sejarah')->name('sejarah');
Route::view('/visi-misi', 'pages.visi-misi')->name('visi-misi');
Route::view('/pengurus', 'pages.pengurus')->name('pengurus.index');

Route::get('/berita', function () {
    $posts = new LengthAwarePaginator([], 0, 9);
    return view('pages.berita', ['posts' => $posts]);
})->name('berita.index');

Route::get('/agenda', function () {
    $posts = new LengthAwarePaginator([], 0, 9);
    return view('pages.berita', ['posts' => $posts]);
})->name('agenda.index');

Route::view('/kontak', 'pages.kontak')->name('kontak');

/*
|--------------------------------------------------------------------------
| Data & Route Dinamis Komisariat
|--------------------------------------------------------------------------
*/
$dataKomisariat = [
    'mbah-lamong' => [
        'slug' => 'mbah-lamong',
        'nama' => 'Komisariat Mbah Lamong',
        'nama_pendek' => 'Mbah Lamong',
        'kampus' => 'Universitas Islam Lamongan (UNISLA)',
        'deskripsi' => 'Wadah perkaderan mahasiswa Islam di lingkungan Komisariat Mbah Lamong.',
        'sejarah' => 'Tulis sejarah singkat HMI Komisariat Mbah Lamong di sini.',
        'visi' => 'Tulis visi/tujuan HMI Komisariat Mbah Lamong di sini.',
        'misi' => [
            'Misi 1 Komisariat Mbah Lamong',
            'Misi 2 Komisariat Mbah Lamong',
        ],
        'alamat' => 'Lamongan, Jawa Timur',
        'email' => 'mbahlamong@example.com',
        'wa' => '6281234567890',
    ],
    'agrobis' => [
        'slug' => 'agrobis',
        'nama' => 'Komisariat Agrobis',
        'nama_pendek' => 'Agrobis',
        'kampus' => 'Kampus Komisariat Agrobis',
        'deskripsi' => 'Wadah perkaderan mahasiswa Islam di lingkungan Komisariat Agrobis.',
        'sejarah' => 'Tulis sejarah singkat HMI Komisariat Agrobis di sini.',
        'visi' => 'Tulis visi/tujuan HMI Komisariat Agrobis di sini.',
        'misi' => [
            'Misi 1 Komisariat Agrobis',
            'Misi 2 Komisariat Agrobis',
        ],
        'alamat' => 'Lamongan, Jawa Timur',
        'email' => 'agrobis@example.com',
        'wa' => '6281234567890',
    ],
    'bilfath' => [
        'slug' => 'bilfath',
        'nama' => 'Komisariat Bilfath',
        'nama_pendek' => 'Bilfath',
        'kampus' => 'Universitas Billfath',
        'deskripsi' => 'Wadah perkaderan mahasiswa Islam di lingkungan Komisariat Bilfath.',
        'sejarah' => 'Tulis sejarah singkat HMI Komisariat Bilfath di sini.',
        'visi' => 'Tulis visi/tujuan HMI Komisariat Bilfath di sini.',
        'misi' => [
            'Misi 1 Komisariat Bilfath',
            'Misi 2 Komisariat Bilfath',
        ],
        'alamat' => 'Lamongan, Jawa Timur',
        'email' => 'bilfath@example.com',
        'wa' => '6281234567890',
    ],
    'unisda' => [
        'slug' => 'unisda',
        'nama' => 'Komisariat Unisda',
        'nama_pendek' => 'Unisda',
        'kampus' => 'Universitas Islam Darul ‘Ulum (UNISDA)',
        'deskripsi' => 'Wadah perkaderan mahasiswa Islam di lingkungan Komisariat Unisda.',
        'sejarah' => 'Tulis sejarah singkat HMI Komisariat Unisda di sini.',
        'visi' => 'Tulis visi/tujuan HMI Komisariat Unisda di sini.',
        'misi' => [
            'Misi 1 Komisariat Unisda',
            'Misi 2 Komisariat Unisda',
        ],
        'alamat' => 'Lamongan, Jawa Timur',
        'email' => 'unisda@example.com',
        'wa' => '6281234567890',
    ],
];

Route::prefix('komisariat/{slug}')->name('komisariat.')->group(function () use ($dataKomisariat) {
    Route::get('/', function ($slug) use ($dataKomisariat) {
        abort_unless(isset($dataKomisariat[$slug]), 404);
        return view('pages.komisariat.welcome', ['komisariat' => $dataKomisariat[$slug]]);
    })->name('show');

    Route::get('/sejarah', function ($slug) use ($dataKomisariat) {
        abort_unless(isset($dataKomisariat[$slug]), 404);
        return view('pages.komisariat.sejarah', ['komisariat' => $dataKomisariat[$slug]]);
    })->name('sejarah');

    Route::get('/visi-misi', function ($slug) use ($dataKomisariat) {
        abort_unless(isset($dataKomisariat[$slug]), 404);
        return view('pages.komisariat.visi-misi', ['komisariat' => $dataKomisariat[$slug]]);
    })->name('visi-misi');

    Route::get('/pengurus', function ($slug) use ($dataKomisariat) {
        abort_unless(isset($dataKomisariat[$slug]), 404);
        return view('pages.komisariat.pengurus', ['komisariat' => $dataKomisariat[$slug]]);
    })->name('pengurus');

    Route::get('/kontak', function ($slug) use ($dataKomisariat) {
        abort_unless(isset($dataKomisariat[$slug]), 404);
        return view('pages.komisariat.kontak', ['komisariat' => $dataKomisariat[$slug]]);
    })->name('kontak');
});