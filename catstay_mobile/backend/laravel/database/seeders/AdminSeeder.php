<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'name' => env(
                'CATSTAY_ADMIN_NAME',
                'Administrator CatStay'
            ),
            'email' => env('CATSTAY_ADMIN_EMAIL'),
            'password' => env('CATSTAY_ADMIN_PASSWORD'),
        ];

        $validated = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:12|max:72',
        ])->validate();

        $existing = User::where(
            'email',
            $validated['email']
        )->first();

        if ($existing) {
            if ($existing->role !== 'admin') {
                throw new RuntimeException(
                    'Email sudah digunakan oleh akun non-admin.'
                );
            }

            $this->command->info(
                'Akun administrator sudah tersedia.'
            );

            return;
        }

        $admin = new User();

        $admin->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $admin->role = 'admin';
        $admin->save();

        $this->command->info(
            'Akun administrator berhasil dibuat.'
        );
    }
}
