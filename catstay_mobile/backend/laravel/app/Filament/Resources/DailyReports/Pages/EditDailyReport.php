<?php

namespace App\Filament\Resources\DailyReports\Pages;

use App\Filament\Resources\DailyReports\DailyReportResource;
use App\Http\Controllers\Api\DailyReportController;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EditDailyReport extends EditRecord
{
    protected static string $resource =
        DailyReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('Lihat Laporan'),
        ];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        abort_unless(
            DailyReportResource::canEdit($record),
            403
        );

        unset($data['booking_id']);

        $request = Request::create(
            '/api/bookings/' . $record->booking_id
                . '/reports/' . $record->id,
            'PUT',
            $data
        );

        $request->setUserResolver(
            fn () => Filament::auth()->user()
        );

        try {
            $response = app(DailyReportController::class)
                ->update(
                    $request,
                    $record->booking_id,
                    $record->id
                );

        } catch (ValidationException $exception) {
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $errors['data.' . $field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        $result = $response->getData(true);

        if (
            $response->getStatusCode() !== 200
            || !($result['success'] ?? false)
        ) {
            Notification::make()
                ->title('Laporan gagal diperbarui')
                ->body(
                    $result['message']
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
        return 'Edit Laporan Harian';
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Laporan harian berhasil diperbarui';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl(
            'view',
            ['record' => $this->record->getKey()]
        );
    }
}
