<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Http\Controllers\Api\AdminController;
use App\Models\Room;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CreateRoom extends CreateRecord
{
    protected static string $resource = RoomResource::class;

    protected function handleRecordCreation(
        array $data
    ): Model {
        abort_unless(RoomResource::canAccess(), 403);

        $request = Request::create(
            '/admin/rooms',
            'POST',
            $data
        );

        $response = app(AdminController::class)
            ->storeRoom($request);

        return Room::findOrFail(
            $response->getData(true)['data']['id']
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Kamar berhasil ditambahkan';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
