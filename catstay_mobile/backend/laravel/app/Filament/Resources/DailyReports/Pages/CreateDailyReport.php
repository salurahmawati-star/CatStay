<?php

namespace App\Filament\Resources\DailyReports\Pages;

use App\Filament\Resources\DailyReports\DailyReportResource;
use App\Http\Controllers\Api\DailyReportController;
use App\Models\DailyReport;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CreateDailyReport extends CreateRecord
{
    protected static string $resource =
        DailyReportResource::class;

    protected function handleRecordCreation(
        array $data
    ): Model {
        abort_unless(
            DailyReportResource::canCreate(),
            403
        );

        $bookingId = (int) $data['booking_id'];

        unset($data['booking_id']);

        $request = Request::create(
            '/api/bookings/' . $bookingId . '/reports',
            'POST',
            $data
        );

        $request->setUserResolver(
            fn () => Filament::auth()->user()
        );

        try {
            $response = app(DailyReportController::class)
                ->store($request, $bookingId);

        } catch (ValidationException $exception) {
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $errors['data.' . $field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        $result = $response->getData(true);

        if (
            $response->getStatusCode() !== 201
            || !($result['success'] ?? false)
        ) {
            Notification::make()
                ->title('Laporan gagal dibuat')
                ->body(
                    $result['message']
                    ?? 'Terjadi kesalahan.'
                )
                ->danger()
                ->send();

            $this->halt();
        }

        return DailyReport::findOrFail(
            $result['data']['id']
        );
    }

    public function getTitle(): string
    {
        return 'Tambah Laporan Harian';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Laporan harian berhasil dibuat';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl(
            'view',
            ['record' => $this->record->getKey()]
        );
    }
}
