<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'Standard Room',
                'description' => 'Kamar nyaman untuk satu kucing.',
                'price_per_day' => 50000,
                'capacity' => 10,
                'facilities' => [
                    'Tempat tidur nyaman',
                    'Tempat makan dan minum',
                    'Pembersihan rutin',
                    'Ventilasi udara',
                ],
                'photo' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Deluxe Room',
                'description' => 'Ruangan lebih luas dan nyaman.',
                'price_per_day' => 75000,
                'capacity' => 5,
                'facilities' => [
                    'Ruangan lebih luas',
                    'Tempat tidur nyaman',
                    'Tempat makan dan minum',
                    'AC',
                    'Pembersihan rutin',
                ],
                'photo' => null,
                'is_active' => true,
            ],
            [
                'name' => 'VIP Room',
                'description' => 'Kenyamanan ekstra untuk kucingmu.',
                'price_per_day' => 100000,
                'capacity' => 3,
                'facilities' => [
                    'Ruangan privat dan luas',
                    'Tempat tidur premium',
                    'Tempat makan dan minum',
                    'AC',
                    'Pembersihan rutin',
                    'Area bermain',
                ],
                'photo' => null,
                'is_active' => true,
            ],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['name' => $room['name']],
                $room
            );
        }
    }
}
