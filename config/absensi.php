<?php

return [
    'jatah_cuti' => (int) env('ABSENSI_JATAH_CUTI', 12),
    'lokasi_kantor' => env('ABSENSI_LOKASI_KANTOR', 'Kantor Pusat'),
    'jam_kerja_default' => env('ABSENSI_JAM_KERJA', '07:30 – 15:30 WIB'),

    /*
     * Geolokasi absen kerja di kantor (WFO).
     * Titik kantor: FKIP JPTK UNS Kampus V, Jl. A. Yani No.200, Pabelan, Kartasura, Sukoharjo
     * (7°33'32.9"S 110°46'27.8"E). Bisa diganti lewat .env.
     */
    'kantor_lat' => (float) env('ABSENSI_KANTOR_LAT', -7.5591389),
    'kantor_lng' => (float) env('ABSENSI_KANTOR_LNG', 110.7743889),
    // Jarak maksimum dari titik kantor agar absen WFO dianggap valid.
    'radius_meter' => (int) env('ABSENSI_RADIUS_METER', 50),
    // Akurasi GPS lebih buruk dari ini (mis. laptop tanpa GPS) dicatat "tidak terverifikasi", tidak ditolak.
    'batas_akurasi_meter' => (int) env('ABSENSI_BATAS_AKURASI_METER', 100),
];
