<?php

namespace Database\Factories;

use App\Models\Jabatan;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departemenList = ['Produk & Desain', 'Teknologi', 'Human Resources', 'Pemasaran', 'Keuangan'];
        $posisiList = ['UI/UX Designer', 'Frontend Developer', 'Backend Developer', 'HR Specialist', 'Content Strategist', 'Finance Officer'];

        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telepon' => '08'.fake()->numerify('##########'),
            'departemen' => fake()->randomElement($departemenList),
            'posisi' => fake()->randomElement($posisiList),
            'tanggal_lahir' => fake()->dateTimeBetween('-40 years', '-20 years')->format('Y-m-d'),
            'jenis_kelamin' => fake()->randomElement(['Perempuan', 'Laki-laki']),
            'alamat' => fake()->streetAddress().', Sukoharjo',
            'password' => static::$password ??= Hash::make('password123'),
            'aktif' => true,
            'jabatan_id' => fn (): int => Jabatan::query()->where('nama', 'karyawan')->value('id')
                ?? Jabatan::query()->create(['nama' => 'karyawan'])->id,
        ];
    }

    public function jabatan(int $jabatanId): static
    {
        return $this->state(fn (): array => [
            'jabatan_id' => $jabatanId,
            'aktif' => true,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'departemen' => 'Human Resources',
            'posisi' => 'Administrator',
            'aktif' => true,
            'jabatan_id' => Jabatan::query()->where('nama', 'admin')->value('id')
                ?? Jabatan::query()->create(['nama' => 'admin'])->id,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (): array => [
            'aktif' => false,
        ]);
    }
}
