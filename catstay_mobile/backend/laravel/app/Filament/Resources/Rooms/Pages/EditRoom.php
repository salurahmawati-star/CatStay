<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Http\Controllers\Api\AdminController;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        abort_unless(RoomResource::canAccess(), 403);

        $request = Request::create(
            '/admin/rooms/' . $record->getKey(),
            'PUT',
            $data
        );

        $response = app(AdminController::class)
            ->updateRoom($request, $record->getKey());

        if ($response->getStatusCode() !== 200) {

            Notification::make()
                ->title('Kamar gagal diperbarui')
                ->body(
                    $response->getData(true)['message']
                    ?? 'Terjadi kesalahan.'
                )
                ->danger()
                ->send();

            $this->halt();
        }

        return $record->refresh();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Kamar berhasil diperbarui';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
