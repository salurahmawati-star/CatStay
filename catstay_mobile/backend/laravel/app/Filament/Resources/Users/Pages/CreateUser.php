<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Http\Controllers\Api\AdminController;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(
        array $data
    ): Model {
        abort_unless(UserResource::canCreate(), 403);

        $request = Request::create(
            '/api/admin/staff',
            'POST',
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'password_confirmation' =>
                    $data['password_confirmation'],
            ]
        );

        $response = app(AdminController::class)
            ->storeStaff($request);

        return User::findOrFail(
            $response->getData(true)['data']['id']
        );
    }

    public function getTitle(): string
    {
        return 'Tambah Petugas';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Akun petugas berhasil dibuat';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
