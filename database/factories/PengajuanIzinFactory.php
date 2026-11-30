<?php

namespace Database\Factories;

use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengajuanIzin>
 */
class PengajuanIzinFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggal = today()->addDays(fake()->numberBetween(1, 10))->toDateString();

        return [
            'pengguna_id' => Pengguna::factory(),
            'jenis' => 'Izin',
            'tanggal_mulai' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'alasan' => fake()->sentence(4),
            'status' => PengajuanIzin::MENUNGGU,
        ];
    }

    public function jenis(string $jenis): static
    {
        return $this->state(fn (): array => ['jenis' => $jenis]);
    }

    public function rentang(string $mulai, string $selesai): static
    {
        return $this->state(fn (): array => [
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);
    }

    public function disetujui(): static
    {
        return $this->state(fn (): array => [
            'status' => PengajuanIzin::DISETUJUI,
            'diproses_pada' => now(),
        ]);
    }
}
