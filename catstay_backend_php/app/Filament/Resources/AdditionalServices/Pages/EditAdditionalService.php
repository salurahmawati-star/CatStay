<?php

namespace App\Filament\Resources\AdditionalServices\Pages;

use App\Filament\Resources\AdditionalServices\AdditionalServiceResource;
use App\Http\Controllers\Api\AdminController;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EditAdditionalService extends EditRecord
{
    protected static string $resource =
        AdditionalServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        abort_unless(
            AdditionalServiceResource::canAccess(),
            403
        );

        $request = Request::create(
            '/admin/additional-services/' . $record->getKey(),
            'PUT',
            $data
        );

        $response = app(AdminController::class)
            ->updateService($request, $record->getKey());

        if ($response->getStatusCode() !== 200) {

            Notification::make()
                ->title('Layanan gagal diperbarui')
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
        return 'Layanan berhasil diperbarui';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
