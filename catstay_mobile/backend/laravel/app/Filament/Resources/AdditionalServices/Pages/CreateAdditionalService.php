<?php

namespace App\Filament\Resources\AdditionalServices\Pages;

use App\Filament\Resources\AdditionalServices\AdditionalServiceResource;
use App\Http\Controllers\Api\AdminController;
use App\Models\AdditionalService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CreateAdditionalService extends CreateRecord
{
    protected static string $resource =
        AdditionalServiceResource::class;

    protected function handleRecordCreation(
        array $data
    ): Model {
        abort_unless(
            AdditionalServiceResource::canAccess(),
            403
        );

        $request = Request::create(
            '/admin/additional-services',
            'POST',
            $data
        );

        $response = app(AdminController::class)
            ->storeService($request);

        return AdditionalService::findOrFail(
            $response->getData(true)['data']['id']
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Layanan berhasil ditambahkan';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
