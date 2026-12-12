<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Http\Controllers\Api\AdminController;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        abort_unless(
            UserResource::canEdit($record),
            403
        );

        $request = Request::create(
            '/api/admin/users/' . $record->getKey() . '/role',
            'PUT',
            [
                'role' => $data['role'],
            ]
        );

        $response = app(AdminController::class)
            ->updateRole(
                $request,
                $record->getKey()
            );

        if ($response->getStatusCode() !== 200) {
            Notification::make()
                ->title('Role gagal diperbarui')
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

    public function getTitle(): string
    {
        return 'Kelola Role Pengguna';
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Role pengguna berhasil diperbarui';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
