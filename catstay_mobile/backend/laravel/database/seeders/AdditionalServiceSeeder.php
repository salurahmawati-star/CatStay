<?php

namespace Database\Seeders;

use App\Models\AdditionalService;
use Illuminate\Database\Seeder;

class AdditionalServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Grooming',
                'description' => 'Perawatan dan kebersihan kucing selama penitipan.',
                'price' => 35000,
                'is_active' => true,
            ],
            [
                'name' => 'Makanan Tambahan',
                'description' => 'Pemberian makanan ekstra selama penitipan.',
                'price' => 15000,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            AdditionalService::updateOrCreate(
                ['name' => $service['name']],
                $service
            );
        }
    }
}
