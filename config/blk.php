<?php

return [
    'address' => 'Jl. Basuki Rahmat No. 203, Muktisari, Tegal Besar, Kec. Kaliwates, Kabupaten Jember, Jawa Timur 68131',
    'phone' => '(0331) 336021',
    'wa' => '6281259064446',
    'wa_label' => '0812-5906-4446',
    'email' => 'uptblkjember1980@gmail.com',

    /*
    | Titik presensi hadir bila sesi presensi tidak menetapkan koordinat sendiri.
    | Ganti lewat .env (BLK_LATITUDE, BLK_LONGITUDE, BLK_RADIUS_METER) bila lokasi
    | pelatihan atau demo berbeda.
    */
    'presensi' => [
        'latitude' => (float) env('BLK_LATITUDE', -8.1763),
        'longitude' => (float) env('BLK_LONGITUDE', 113.7007),
        'radius_meter' => (int) env('BLK_RADIUS_METER', 100),
    ],

    /*
    | Link unduh aplikasi mobile siKarir di halaman /register.
    | Isi SIKARIR_APK_URL (mis. link Google Drive atau Play Store), atau taruh
    | file APK (nama bebas) di public/download/. Bila ada beberapa APK, yang
    | terbaru dipakai. Bila keduanya kosong, tombol unduh disembunyikan.
    */
    'aplikasi' => [
        'apk_url' => env('SIKARIR_APK_URL'),
        'apk_dir' => 'download',
    ],
];
