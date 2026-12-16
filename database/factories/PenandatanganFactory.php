<?php

namespace Database\Factories;

use App\Models\Penandatangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penandatangan>
 */
class PenandatanganFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'posisi' => 'kanan',
            'keterangan_atas' => null,
            'jabatan' => fake()->jobTitle(),
            'nama' => fake()->name(),
            'nip' => fake()->numerify('##################'),
            'is_active' => true,
        ];
    }

    public function kiri(): static
    {
        return $this->state(fn (array $attributes): array => [
            'posisi' => 'kiri',
            'keterangan_atas' => 'Mengetahui,',
        ]);
    }
}
