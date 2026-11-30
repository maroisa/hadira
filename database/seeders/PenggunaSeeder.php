<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $idAdmin = Jabatan::query()->firstOrCreate(['nama' => 'admin'])->id;
        $idManager = Jabatan::query()->firstOrCreate(['nama' => 'manager'])->id;
        $idKaryawan = Jabatan::query()->firstOrCreate(['nama' => 'karyawan'])->id;
        $sandiDefault = Hash::make('password123');

        $daftarPengguna = [
            [
                'nama' => 'Ade Amanah',
                'email' => 'admin@hadira.id',
                'telepon' => '081110002000',
                'departemen' => 'Sumber Daya Manusia',
                'posisi' => 'Administrator',
                'tanggal_lahir' => '1996-04-10',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. A. Yani No. 157, Kartasura, Sukoharjo',
                'aktif' => true,
                'jabatan_id' => $idAdmin,
            ],
            [
                'nama' => 'Hendra Wijaya',
                'email' => 'manager@hadira.id',
                'telepon' => '081110002001',
                'departemen' => 'Operasional',
                'posisi' => 'Manajer Operasional',
                'tanggal_lahir' => '1990-08-21',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Slamet Riyadi No. 8, Surakarta',
                'aktif' => true,
                'jabatan_id' => $idManager,
            ],
            [
                'nama' => 'Ayu Lestari',
                'email' => 'ayu.lestari@hadira.id',
                'telepon' => '081234567890',
                'departemen' => 'Produk & Desain',
                'posisi' => 'UI/UX Designer',
                'tanggal_lahir' => '1998-05-15',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. Melati No. 24, Pabelan, Kartasura',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Budi Santoso',
                'email' => 'budi.santoso@hadira.id',
                'telepon' => '081298765431',
                'departemen' => 'Teknologi',
                'posisi' => 'Frontend Developer',
                'tanggal_lahir' => '1997-11-03',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Pakel No. 15, Gumpang, Kartasura',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Citra Anindya',
                'email' => 'citra.anindya@hadira.id',
                'telepon' => '081298765432',
                'departemen' => 'Sumber Daya Manusia',
                'posisi' => 'HR Specialist',
                'tanggal_lahir' => '1996-02-19',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. Garuda Mas No. 7, Pabelan, Kartasura',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Dimas Pratama',
                'email' => 'dimas.pratama@hadira.id',
                'telepon' => '081298765433',
                'departemen' => 'Pemasaran',
                'posisi' => 'Content Strategist',
                'tanggal_lahir' => '1999-07-12',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Adi Sucipto No. 41, Colomadu, Karanganyar',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Nadia Putri',
                'email' => 'nadia.putri@hadira.id',
                'telepon' => '081298765434',
                'departemen' => 'Keuangan',
                'posisi' => 'Finance Officer',
                'tanggal_lahir' => '1995-09-28',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. Menco Raya No. 12, Gonilan, Kartasura',
                'aktif' => false,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Rizky Ramadhan',
                'email' => 'rizky.ramadhan@hadira.id',
                'telepon' => '081298765435',
                'departemen' => 'Teknologi',
                'posisi' => 'Backend Developer',
                'tanggal_lahir' => '1997-01-25',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Veteran No. 19, Surakarta',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Salsa Nabila',
                'email' => 'salsa.nabila@hadira.id',
                'telepon' => '081298765436',
                'departemen' => 'Produk & Desain',
                'posisi' => 'Product Designer',
                'tanggal_lahir' => '1999-03-14',
                'jenis_kelamin' => 'Perempuan',
                'alamat' => 'Jl. Tanuragan No. 5, Pabelan, Kartasura',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
            [
                'nama' => 'Fajar Nugraha',
                'email' => 'fajar.nugraha@hadira.id',
                'telepon' => '081298765437',
                'departemen' => 'Pemasaran',
                'posisi' => 'Marketing Executive',
                'tanggal_lahir' => '1998-12-08',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Solo-Baki No. 33, Grogol, Sukoharjo',
                'aktif' => true,
                'jabatan_id' => $idKaryawan,
            ],
        ];

        foreach ($daftarPengguna as $data) {
            Pengguna::query()->updateOrCreate(
                ['email' => $data['email']],
                $data + ['password' => $sandiDefault],
            );
        }
    }
}
